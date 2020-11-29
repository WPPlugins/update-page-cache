<?php
/*
Plugin Name: Update Page Cache
Description: Update Page Cache flushes and generates again the page cache. Compatible with W3 Total Cache, WP Fastest Cache, WP Super Cache, WP Optimize.
Text Domain: up-cache
Author: Jose Mortellaro
Author URI: https://josemortellaro.com/
Domain Path: /languages/
Version: 0.0.3
*/
/*  This program is free software; you can redistribute it and/or modify
    it under the terms of the GNU General Public License as published by
    the Free Software Foundation; either version 2 of the License, or
    (at your option) any later version.
    This program is distributed in the hope that it will be useful,
    but WITHOUT ANY WARRANTY; without even the implied warranty of
    MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
    GNU General Public License for more details.
*/
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

define( 'UPC_VERSION','0.0.3' );
define( 'EOS_UPC_PLUGIN_DIR', untrailingslashit( dirname( __FILE__ ) ) );
define( 'EOS_UPC_PLUGIN_URL',untrailingslashit( plugins_url( '', __FILE__ ) ) );
if( defined( 'DOING_AJAX' ) && DOING_AJAX && isset( $_REQUEST['action'] ) && 'eos_upc_update_cache' === $_REQUEST['action'] ){
	require EOS_UPC_PLUGIN_DIR.'/admin/upc-ajax.php';
}
if( is_admin() && isset( $_GET['post'] ) && absint( $_GET['post'] ) === intval( $_GET['post'] ) ){
	add_action( 'admin_head','eos_up_cache_enqueue_script' );
	//Add inine script
	function eos_up_cache_enqueue_script(){
		if( !isset( $_GET['action']  ) || 'edit' !== $_GET['action'] ) return;
		?><style id="upc-css" type="text/css">#wp-admin-bar-eos-up-cache .dashicons:before{display:inline-block;margin-top:-11px;font-size:22px}#wp-admin-bar-eos-up-cache.upc-in-progress .dashicons:before{font-size:10px;padding:6px;background-size:22px 22px;background-position:center center;background-repeat:no-repeat;background-image:url(<?php echo EOS_UPC_PLUGIN_URL.'/assets/img/ajax-loader.gif'; ?>)}</style><?php
		wp_enqueue_script( 'upc-admin',EOS_UPC_PLUGIN_URL.'/assets/js/upc-admin.js',array(),UPC_VERSION,true );
		wp_localize_script( 'upc-admin','upc_js',array( 
			'nonce' => wp_create_nonce( '_up_cache_nonce','_up_cache_nonce' ),
			'post_id' => absint( $_GET['post'] ),
			'ajax_url' => admin_url( 'admin-ajax.php' ),
			'ajax_loader' => EOS_UPC_PLUGIN_URL.'/assets/img/ajax-loader.gif'
		) );
	}
	
	add_action( 'admin_notices','eos_up_cache_admin_notices' );
	//Notification about the cache clearing attempt
	function eos_up_cache_admin_notices(){
		if( !eos_up_cache_check_supported_plugin() ){
			?>
			<div style="padding:20px" class="notice notice-warning is-dismissible"><?php esc_html__( 'You have no caching plugin that is supported by Update Page Cache.','eos-up-cache' ); ?></div>
			<?php			
		}
	}
	
	add_action( 'admin_bar_menu','eos_up_cache_top_bar_button',40 );
	// Add button to admin top bar
	function eos_up_cache_top_bar_button( $wp_admin_bar ){
		if( eos_up_cache_check_supported_plugin() && isset( $_GET['post'] ) && isset( $_GET['action'] ) && 'edit' === $_GET['action'] && current_user_can( 'edit_others_posts' ) ){
			$wp_admin_bar->add_menu( array(
				'id'    => 'eos-up-cache',
				'title' => '<span style="cursor:pointer" title="'.esc_attr__( 'Clear and regenerate the cache for this page','eos-up-cache' ).'"><span class="dashicons dashicons-update" style="font-family:dashicons"></span> '.esc_html__( 'Update page cache','eos-up-cache' ).'</span>'
			));
		}
	}
}

//Clear post cache in case of supported caching plugin.
function eos_up_cache_flush_cache_by_id( $post_id ){
	$return = false;
	if( function_exists( 'w3tc_pgcache_flush_post' ) ){
		w3tc_pgcache_flush_post( $post_id );
		$return = true;
	}
	if( function_exists( 'wp_cache_post_change' ) ){
		wp_cache_post_change( $post_id );
		$return = true;
	}
	if( function_exists( 'wpfc_clear_post_cache_by_id' ) ){
		wpfc_clear_post_cache_by_id( $post_id );
		$return = true;
	}
	if( class_exists( 'WPO_Page_Cache' ) ){
		WPO_Page_Cache::delete_single_post_cache( $post_id );
		$return = true;
	}
	return $return;
}

//Check if a supported caching plugin is active
function eos_up_cache_check_supported_plugin(){
	return function_exists( 'w3tc_pgcache_flush_post' )
		|| function_exists( 'wp_cache_post_change' )
		|| function_exists( 'wpfc_clear_post_cache_by_id' )
		|| function_exists( 'wpfc_clear_post_cache_by_id' )
		|| class_exists( 'WPO_Page_Cache' );
}