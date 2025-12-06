<?php
/**
 * WP-CLI Commands for Library Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {

    class Library_Manager_CLI {

        /**
         * Import books from a JSON file.
         *
         * ## OPTIONS
         *
         * <file>
         * : The path to the JSON file to import.
         *
         * ## EXAMPLES
         *
         *     wp library import sample.json
         *
         * @when after_wp_load
         */
        public function import( $args, $assoc_args ) {
            list( $file ) = $args;

            if ( ! file_exists( $file ) ) {
                WP_CLI::error( "File not found: $file" );
            }

            $json_content = file_get_contents( $file );
            $books = json_decode( $json_content, true );

            if ( ! is_array( $books ) ) {
                WP_CLI::error( "Invalid JSON format." );
            }

            global $wpdb;
            $table_name = Library_Manager_DB::get_table_name();
            $count = 0;

            $progress = \WP_CLI\Utils\make_progress_bar( 'Importing books', count( $books ) );

            foreach ( $books as $book ) {
                $data = array(
                    'title'            => isset( $book['title'] ) ? sanitize_text_field( $book['title'] ) : '',
                    'description'      => isset( $book['description'] ) ? sanitize_textarea_field( $book['description'] ) : '',
                    'author'           => isset( $book['author'] ) ? sanitize_text_field( $book['author'] ) : '',
                    'publication_year' => isset( $book['publication_year'] ) ? intval( $book['publication_year'] ) : 0,
                    'status'           => isset( $book['status'] ) ? sanitize_text_field( $book['status'] ) : 'available',
                );

                if ( empty( $data['title'] ) ) {
                    $progress->tick();
                    continue;
                }

                $inserted = $wpdb->insert(
                    $table_name,
                    $data,
                    array( '%s', '%s', '%s', '%d', '%s' )
                );

                if ( $inserted ) {
                    $count++;
                }

                $progress->tick();
            }

            $progress->finish();
            WP_CLI::success( "Imported $count books from $file." );
        }
    }

    WP_CLI::add_command( 'library import', array( 'Library_Manager_CLI', 'import' ) );
}
