<?php
/**
 * Plugin Name: Library Manager
 * Description: Stores books in a custom database table, exposes a secure REST API, and provides a React-based admin interface.
 * Version: 1.0.0
 * Author: Antigravity
 * Text Domain: library-manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'LIBRARY_MANAGER_VERSION', '1.0.0' );
define( 'LIBRARY_MANAGER_PATH', plugin_dir_path( __FILE__ ) );
define( 'LIBRARY_MANAGER_URL', plugin_dir_url( __FILE__ ) );

/**
 * Class Library_Manager
 */
class Library_Manager {

	/**
	 * Instance of the class.
	 *
	 * @var Library_Manager
	 */
	private static $instance = null;

	/**
	 * Get the instance of the class.
	 *
	 * @return Library_Manager
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->includes();
		$this->init_hooks();
	}

	/**
	 * Include necessary files.
	 */
	private function includes() {
		require_once LIBRARY_MANAGER_PATH . 'includes/class-library-db.php';
		require_once LIBRARY_MANAGER_PATH . 'includes/class-library-api.php';
		require_once LIBRARY_MANAGER_PATH . 'includes/class-library-cli.php';
		require_once LIBRARY_MANAGER_PATH . 'admin/class-library-admin.php';
	}

	/**
	 * Initialize hooks.
	 */
	private function init_hooks() {
		register_activation_hook( __FILE__, array( 'Library_Manager_DB', 'activate' ) );
		
		// Initialize classes
		new Library_Manager_API();
		new Library_Manager_Admin();
	}

}

// Initialize the plugin
function library_manager() {
	return Library_Manager::get_instance();
}

library_manager();
