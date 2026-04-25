<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WhatsChat_DB {

	public static function get_settings_table() {
		global $wpdb;
		return $wpdb->prefix . 'whatschat_settings';
	}

	public static function get_leads_table() {
		global $wpdb;
		return $wpdb->prefix . 'whatschat_leads_data';
	}

	public static function create_tables() {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();
		$settings_table  = self::get_settings_table();
		$leads_table     = self::get_leads_table();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange
		$sql_settings = "CREATE TABLE {$settings_table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			settings_key VARCHAR(100) NOT NULL,
			settings_value LONGTEXT NOT NULL,
			updated_at DATETIME NOT NULL,
			PRIMARY KEY (id),
			UNIQUE KEY settings_key (settings_key)
		) {$charset_collate};";

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange
		$sql_leads = "CREATE TABLE {$leads_table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			lead_title VARCHAR(255) NOT NULL,
			form_data LONGTEXT NOT NULL,
			message LONGTEXT NOT NULL,
			current_url TEXT NULL,
			current_title VARCHAR(255) NULL,
			user_ip VARCHAR(100) NULL,
			product_data LONGTEXT NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY (id)
		) {$charset_collate};";

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		dbDelta( $sql_settings );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		dbDelta( $sql_leads );
	}

	public static function maybe_seed_defaults() {
		$defaults = WhatsChat_Settings::defaults();

		foreach ( $defaults as $key => $value ) {
			$existing = self::get_section( $key );
			if ( empty( $existing ) ) {
				self::save_section( $key, $value );
			}
		}
	}

	public static function get_section( $section ) {
		global $wpdb;

		$table = self::get_settings_table();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $wpdb->get_row(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.QuotedSimplePlaceholder
				"SELECT settings_value FROM {$table} WHERE settings_key = %s LIMIT 1",
				$section
			),
			ARRAY_A
		);

		if ( ! $row || empty( $row['settings_value'] ) ) {
			return array();
		}

		$decoded = json_decode( $row['settings_value'], true );
		return is_array( $decoded ) ? $decoded : array();
	}

	public static function save_section( $section, $data ) {
		global $wpdb;

		$table = self::get_settings_table();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->replace(
			$table,
			array(
				'settings_key'   => $section,
				'settings_value' => wp_json_encode( $data ),
				'updated_at'     => current_time( 'mysql' ),
			),
			array(
				'%s',
				'%s',
				'%s',
			)
		);
	}

	public static function get_all_settings() {
		$defaults = WhatsChat_Settings::defaults();
		$result   = array();

		foreach ( $defaults as $section => $section_defaults ) {
			$saved            = self::get_section( $section );
			$result[$section] = whatschat_recursive_parse_args( $saved, $section_defaults );
		}

		return $result;
	}

	public static function insert_lead( $data ) {
		global $wpdb;

		$table = self::get_leads_table();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$wpdb->insert(
			$table,
			array(
				'lead_title'    => $data['lead_title'] ?? '',
				'form_data'     => wp_json_encode( $data['form_data'] ?? array() ),
				'message'       => $data['message'] ?? '',
				'current_url'   => $data['current_url'] ?? '',
				'current_title' => $data['current_title'] ?? '',
				'user_ip'       => $data['user_ip'] ?? '',
				'product_data'  => wp_json_encode( $data['product_data'] ?? array() ),
				'created_at'    => current_time( 'mysql' ),
			),
			array(
				'%s',
				'%s',
				'%s',
				'%s',
				'%s',
				'%s',
				'%s',
				'%s',
			)
		);

		return $wpdb->insert_id;
	}
}