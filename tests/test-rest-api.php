<?php
/**
 * REST API Tests
 */

class Library_Manager_REST_API_Test extends WP_UnitTestCase {

	protected $server;
	protected $namespaced_route = '/library/v1/books';

	public function setUp() {
		parent::setUp();
		global $wp_rest_server;
		$this->server = $wp_rest_server = new WP_REST_Server;
		do_action( 'rest_api_init' );
	}

	public function test_get_items() {
		$request = new WP_REST_Request( 'GET', $this->namespaced_route );
		$response = $this->server->dispatch( $request );
		$this->assertEquals( 200, $response->get_status() );
	}

	public function test_create_item() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		$request = new WP_REST_Request( 'POST', $this->namespaced_route );
		$request->set_param( 'title', 'Test Book' );
		$request->set_param( 'author', 'Test Author' );
		$request->set_param( 'publication_year', 2021 );
		$request->set_param( 'status', 'available' );

		$response = $this->server->dispatch( $request );
		$this->assertEquals( 201, $response->get_status() );
		
		$data = $response->get_data();
		$this->assertEquals( 'Test Book', $data['title'] );
	}

	public function test_create_item_no_permission() {
		wp_set_current_user( 0 );

		$request = new WP_REST_Request( 'POST', $this->namespaced_route );
		$request->set_param( 'title', 'Fail Book' );
		
		$response = $this->server->dispatch( $request );
		$this->assertEquals( 401, $response->get_status() );
	}

	public function test_update_item() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		// Create first
		$request = new WP_REST_Request( 'POST', $this->namespaced_route );
		$request->set_param( 'title', 'Original Title' );
		$request->set_param( 'author', 'Author' );
		$request->set_param( 'publication_year', 2020 );
		$response = $this->server->dispatch( $request );
		$data = $response->get_data();
		$id = $data['id'];

		// Update
		$request = new WP_REST_Request( 'PUT', $this->namespaced_route . '/' . $id );
		$request->set_param( 'title', 'Updated Title' );
		$response = $this->server->dispatch( $request );
		
		$this->assertEquals( 200, $response->get_status() );
		$this->assertEquals( 'Updated Title', $response->get_data()['title'] );
	}
}
