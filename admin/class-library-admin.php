<?php
/**
 * Admin Class
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Library_Manager_Admin {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_menu_page' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
	}

	/**
	 * Add menu page.
	 */
	public function add_menu_page() {
		add_menu_page(
			'Library Manager',
			'Library Manager',
			'manage_options',
			'library-manager',
			array( $this, 'render_admin_page' ),
			'dashicons-book',
			30
		);
	}

	/**
	 * Render admin page.
	 */
	public function render_admin_page() {
		echo '<div id="library-manager-app"></div>';
	}

	/**
	 * Enqueue scripts.
	 */
	public function enqueue_scripts( $hook ) {
		if ( 'toplevel_page_library-manager' !== $hook ) {
			return;
		}

		$asset_file = include( LIBRARY_MANAGER_PATH . 'build/index.asset.php' );

		wp_enqueue_script(
			'library-manager-app',
			LIBRARY_MANAGER_URL . 'build/index.js',
			$asset_file['dependencies'],
			$asset_file['version'],
			true
		);

		wp_localize_script( 'library-manager-app', 'libraryManagerSettings', array(
			'root'  => esc_url_raw( rest_url( 'library/v1/books' ) ),
			'nonce' => wp_create_nonce( 'wp_rest' ),
		) );

		wp_enqueue_style(
			'library-manager-style',
			LIBRARY_MANAGER_URL . 'build/index.css',
			array( 'wp-components' ),
			$asset_file['version']
		);
	}
}
