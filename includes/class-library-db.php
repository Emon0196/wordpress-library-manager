<?php
/**
 * Database Handler Class
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Library_Manager_DB {

	/**
	 * Table name
	 *
	 * @var string
	 */
	public static $table_name = 'library_books';

	/**
	 * Get full table name with prefix
	 *
	 * @return string
	 */
	public static function get_table_name() {
		global $wpdb;
		return $wpdb->prefix . self::$table_name;
	}

	/**
	 * Create database table on activation
	 */
	public static function activate() {
		global $wpdb;

		$table_name = self::get_table_name();
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE $table_name (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			title varchar(255) NOT NULL,
			description longtext,
			author varchar(255),
			publication_year int(11),
			status enum('available','borrowed','unavailable') DEFAULT 'available',
			created_at datetime DEFAULT CURRENT_TIMESTAMP,
			updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			PRIMARY KEY  (id)
		) $charset_collate;";

		require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
		dbDelta( $sql );
	}
}
