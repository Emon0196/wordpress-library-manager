<?php
/**
 * REST API Controller Class
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Library_Manager_API extends WP_REST_Controller {

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->namespace = 'library/v1';
		$this->rest_base = 'books';

		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register routes.
	 */
	public function register_routes() {
		register_rest_route( $this->namespace, '/' . $this->rest_base, array(
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_items' ),
				'permission_callback' => '__return_true', // Publicly readable
			),
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'create_item' ),
				'permission_callback' => array( $this, 'permissions_check' ),
				'args'                => $this->get_endpoint_args_for_item_schema( WP_REST_Server::CREATABLE ),
			),
		) );

		register_rest_route( $this->namespace, '/' . $this->rest_base . '/(?P<id>[\d]+)', array(
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_item' ),
				'permission_callback' => '__return_true',
			),
			array(
				'methods'             => WP_REST_Server::EDITABLE,
				'callback'            => array( $this, 'update_item' ),
				'permission_callback' => array( $this, 'permissions_check' ),
				'args'                => $this->get_endpoint_args_for_item_schema( WP_REST_Server::EDITABLE ),
			),
			array(
				'methods'             => WP_REST_Server::DELETABLE,
				'callback'            => array( $this, 'delete_item' ),
				'permission_callback' => array( $this, 'permissions_check' ),
			),
		) );
	}

	/**
	 * Check permissions.
	 */
	public function permissions_check( $request ) {
		return current_user_can( 'edit_posts' );
	}

	/**
	 * Get items (books).
	 */
	public function get_items( $request ) {
		global $wpdb;
		$table_name = Library_Manager_DB::get_table_name();

		$params = $request->get_params();
		$per_page = isset( $params['per_page'] ) ? intval( $params['per_page'] ) : 10;
		$page = isset( $params['page'] ) ? intval( $params['page'] ) : 1;
		$offset = ( $page - 1 ) * $per_page;

		$where = array();
		$values = array();

		if ( ! empty( $params['status'] ) ) {
			$where[] = 'status = %s';
			$values[] = sanitize_text_field( $params['status'] );
		}

		if ( ! empty( $params['author'] ) ) {
			$where[] = 'author LIKE %s';
			$values[] = '%' . $wpdb->esc_like( sanitize_text_field( $params['author'] ) ) . '%';
		}
		

		if ( ! empty( $params['year'] ) ) {
			$where[] = 'publication_year = %d';
			$values[] = intval( $params['year'] );
		}

		if ( ! empty( $params['search'] ) ) {
			$search_term = '%' . $wpdb->esc_like( sanitize_text_field( $params['search'] ) ) . '%';
			$where[] = '(title LIKE %s OR author LIKE %s)';
			$values[] = $search_term;
			$values[] = $search_term;
		}

		$where_sql = '';
		if ( ! empty( $where ) ) {
			$where_sql = 'WHERE ' . implode( ' AND ', $where );
		}

		// Count total items
		$total_query = "SELECT COUNT(*) FROM $table_name $where_sql";
		if ( ! empty( $values ) ) {
			$total = $wpdb->get_var( $wpdb->prepare( $total_query, $values ) );
		} else {
			$total = $wpdb->get_var( $total_query );
		}

		// Fetch items
		$query = "SELECT * FROM $table_name $where_sql ORDER BY created_at DESC LIMIT %d OFFSET %d";
		// Append limit/offset to values
		$values[] = $per_page;
		$values[] = $offset;

		$results = $wpdb->get_results( $wpdb->prepare( $query, $values ) );

		$data = array();
		foreach ( $results as $row ) {
			$data[] = $this->prepare_item_for_response( $row, $request );
		}

		$response = rest_ensure_response( $data );
		$response->header( 'X-WP-Total', (int) $total );
		$response->header( 'X-WP-TotalPages', (int) ceil( $total / $per_page ) );

		return $response;
	}

	/**
	 * Get single item.
	 */
	public function get_item( $request ) {
		global $wpdb;
		$table_name = Library_Manager_DB::get_table_name();
		$id = (int) $request['id'];

		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table_name WHERE id = %d", $id ) );

		if ( ! $row ) {
			return new WP_Error( 'not_found', 'Book not found', array( 'status' => 404 ) );
		}

		return rest_ensure_response( $this->prepare_item_for_response( $row, $request ) );
	}

	/**
	 * Create item.
	 */
	public function create_item( $request ) {
		global $wpdb;
		$table_name = Library_Manager_DB::get_table_name();

		$data = array(
			'title'            => sanitize_text_field( $request['title'] ),
			'description'      => sanitize_textarea_field( $request['description'] ),
			'author'           => sanitize_text_field( $request['author'] ),
			'publication_year' => intval( $request['publication_year'] ),
			'status'           => sanitize_text_field( $request['status'] ),
		);
		
		// Validation handled by schema mostly, but double check defaults
		if ( empty( $data['status'] ) ) {
			$data['status'] = 'available';
		}

		$format = array( '%s', '%s', '%s', '%d', '%s' );

		$inserted = $wpdb->insert( $table_name, $data, $format );

		if ( ! $inserted ) {
			return new WP_Error( 'db_error', 'Could not insert book', array( 'status' => 500 ) );
		}

		$id = $wpdb->insert_id;
		$request['id'] = $id;

		$book = $this->get_item( $request );
		$response = rest_ensure_response( $book );
		$response->set_status( 201 );

		return $response;
	}

	/**
	 * Update item.
	 */
	public function update_item( $request ) {
		global $wpdb;
		$table_name = Library_Manager_DB::get_table_name();
		$id = (int) $request['id'];

		// Check if exists
		$exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $table_name WHERE id = %d", $id ) );
		if ( ! $exists ) {
			return new WP_Error( 'not_found', 'Book not found', array( 'status' => 404 ) );
		}

		$data = array();
		$format = array();

		if ( isset( $request['title'] ) ) {
			$data['title'] = sanitize_text_field( $request['title'] );
			$format[] = '%s';
		}
		if ( isset( $request['description'] ) ) {
			$data['description'] = sanitize_textarea_field( $request['description'] );
			$format[] = '%s';
		}
		if ( isset( $request['author'] ) ) {
			$data['author'] = sanitize_text_field( $request['author'] );
			$format[] = '%s';
		}
		if ( isset( $request['publication_year'] ) ) {
			$data['publication_year'] = intval( $request['publication_year'] );
			$format[] = '%d';
		}
		if ( isset( $request['status'] ) ) {
			$data['status'] = sanitize_text_field( $request['status'] );
			$format[] = '%s';
		}

		if ( ! empty( $data ) ) {
			$wpdb->update( $table_name, $data, array( 'id' => $id ), $format, array( '%d' ) );
		}

		return $this->get_item( $request );
	}

	/**
	 * Delete item.
	 */
	public function delete_item( $request ) {
		global $wpdb;
		$table_name = Library_Manager_DB::get_table_name();
		$id = (int) $request['id'];

		$deleted = $wpdb->delete( $table_name, array( 'id' => $id ), array( '%d' ) );

		if ( ! $deleted ) {
			return new WP_Error( 'not_found', 'Book not found or already deleted', array( 'status' => 404 ) );
		}

		return new WP_REST_Response( null, 204 );
	}

	/**
	 * Prepare item for response.
	 */
	public function prepare_item_for_response( $item, $request ) {
		return array(
			'id'               => (int) $item->id,
			'title'            => $item->title,
			'description'      => $item->description,
			'author'           => $item->author,
			'publication_year' => (int) $item->publication_year,
			'status'           => $item->status,
			'created_at'       => $item->created_at,
		);
	}

	/**
	 * Get schema.
	 */
	public function get_item_schema() {
		return array(
			'$schema'    => 'http://json-schema.org/draft-04/schema#',
			'title'      => 'book',
			'type'       => 'object',
			'properties' => array(
				'title' => array(
					'type'     => 'string',
					'required' => true,
				),
				'description' => array(
					'type' => 'string',
				),
				'author' => array(
					'type' => 'string',
				),
				'publication_year' => array(
					'type' => 'integer',
				),
				'status' => array(
					'type' => 'string',
					'enum' => array( 'available', 'borrowed', 'unavailable' ),
				),
			),
		);
	}
}
