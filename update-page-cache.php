<?php
/*
Plugin Name: Update Page Cache
Description: Update Page Cache flushes and generates again the page cache. Compatible with W3 Total Cache, WP Fastest Cache, WP Super Cache, WP Optimize.
Text Domain: up-cache
Author: Jose Mortellaro
Author URI: https://josemortellaro.com/
Domain Path: /languages/
Version: 0.0.2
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
if( is_admin() && isset( $_GET['post'] ) && absint( $_GET['post'] ) === intval( $_GET['post'] ) ){
	add_action( 'admin_init','eos_up_cache_admin_init' );
	//Actions on admin init
	function eos_up_cache_admin_init(){
		if( isset( $_GET['_up_cache_nonce'] ) && current_user_can( 'edit_posts' ) && wp_verify_nonce( esc_attr( $_GET['_up_cache_nonce'] ),'eos_up_cache_nonce' ) ){
			$flushed = eos_up_cache_flush_cache_by_id( intval( $_GET['post'] ) );
			$response = wp_remote_get( get_permalink( intval( $_GET['post'] ) ) );
			if( !is_wp_error( $response ) && $flushed ){
				set_site_transient( 'eos_up_cache_'.sanitize_key( $_GET['post'] ),'true',30 );
			}
			else{
				set_site_transient( 'eos_up_cache_'.sanitize_key( $_GET['post'] ),'false',30 );
			}
		}
	}
	
	add_action( 'admin_head','eos_up_cache_inline_script' );
	//Add inine script
	function eos_up_cache_inline_script(){
		if( !isset( $_GET['_up_cache_nonce']  ) ) return;
		?>
		<script>
		(function(){
			eos_up_cache_update_url();
		})();
		function eos_up_cache_update_url(){
			var search = '',protocol = window.location.protocol,pathname = window.location.pathname,searchA = window.location.search.split('&');
			for(q in searchA){
				if(searchA[q].indexOf('_up_cache_nonce') > -1){
					searchA[q] = '';
				}
			}
			href = protocol + pathname + searchA.join('&');
			setTimeout(function(){
				window.history.pushState({},document.title,href.substring(0,href.length - 1));
			},500);
		}
		</script>
		<?php
	}
	
	add_action( 'admin_notices','eos_up_cache_admin_notices' );
	//Notification about the cache clearing attempt
	function eos_up_cache_admin_notices(){
		$transient = get_site_transient( 'eos_up_cache_'.sanitize_key( $_GET['post'] ) );
		if( $transient ){
			if( 'true' === $transient ){
				?>
				<div style="padding:20px" class="notice notice-success is-dismissible"><?php printf( esc_html__( 'Cache updated for the post ID %s','eos-up-cache' ),$_GET['post'] ); ?></div>
				<?php
			}
			elseif( 'false' === $transient ){
				?>
				<div style="padding:20px" class="notice notice-error is-dismissible"><?php printf( esc_html__( 'Something went wrong trying to update the cache for the post ID %s','eos-up-cache' ),$_GET['post'] ); ?></div>
				<?php
			}
			delete_site_transient( 'eos_up_cache_'.sanitize_key( $_GET['post'] ) );
		}
		if( !eos_up_cache_check_supported_plugin() ){
			?>
			<div style="padding:20px" class="notice notice-warning is-dismissible"><?php esc_html__( 'You have no caching plugin that is supported by Update Page Cache.','eos-up-cache' ); ?></div>
			<?php			
		}
	}
	
	add_action( 'admin_bar_menu','eos_up_cache_top_bar_button',40 );
	// Add button to admin top bar
	function eos_up_cache_top_bar_button( $wp_admin_bar ){
		if( eos_up_cache_check_supported_plugin() && isset( $_GET['post'] ) && isset( $_GET['action'] ) && 'edit' === $_GET['action'] ){
			$wp_admin_bar->add_menu( array(
				'id'    => 'eos-up-cache',
				'title' => '<span title="'.esc_attr__( 'Clear and regenerate the cache for this page','eos-up-cache' ).'"><span class="dashicons dashicons-update" style="font-family:dashicons"></span> '.esc_html__( 'Update page cache','eos-up-cache' ).'</span>',
				'href' => esc_url( wp_nonce_url( add_query_arg( $_GET,admin_url( 'post.php' ) ),'eos_up_cache_nonce','_up_cache_nonce' ) )
			));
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
}