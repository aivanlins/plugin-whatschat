<?php

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

/**
 * Remove opções (options).
 */
delete_option( 'whatschat_license_data' );
delete_option( 'whatschat_instance_id' );

/**
 * Remove CPTs e seus metadados.
 * Apaga definitivamente (force delete).
 */
$post_types = array( 'whatschat_contact', 'whatschat_form', 'whatschat_lead' );

foreach ( $post_types as $post_type ) {
	$posts = get_posts(
		array(
			'post_type'      => $post_type,
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
		)
	);

	if ( ! empty( $posts ) ) {
		foreach ( $posts as $post_id ) {
			wp_delete_post( $post_id, true );
		}
	}
}

/**
 * Remove tabelas do plugin.
 */
$settings_table = $wpdb->prefix . 'whatschat_settings';
$leads_table    = $wpdb->prefix . 'whatschat_leads_data';

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$wpdb->query( "DROP TABLE IF EXISTS {$settings_table}" );

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$wpdb->query( "DROP TABLE IF EXISTS {$leads_table}" );