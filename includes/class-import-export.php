<?php
/**
 * Import/Export Handler
 *
 * Handles CSV import/export for bulk subscriber management.
 *
 * @package WP_Listmonk_Bridge
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Import/Export Class
 */
class HC_Import_Export {

	/**
	 * API instance
	 *
	 * @var HC_Listmonk_API
	 */
	private $api;

	/**
	 * Constructor
	 */
	public function __construct() {
		$this->api = HC_Listmonk_API::instance();

		// AJAX handlers
		add_action( 'wp_ajax_HC_import_csv', array( $this, 'ajax_import_csv' ) );
		add_action( 'wp_ajax_HC_export_csv', array( $this, 'ajax_export_csv' ) );
	}

	/**
	 * Import subscribers from CSV
	 *
	 * @param string $file_path Path to CSV file.
	 * @param array  $list_ids  List IDs to subscribe to.
	 * @param array  $options   Import options.
	 * @return array Import results.
	 */
	public function import_from_csv( $file_path, $list_ids = array(), $options = array() ) {
		$defaults = array(
			'skip_duplicates' => true,
			'update_existing' => false,
			'batch_size'      => 50,
		);

		$options = wp_parse_args( $options, $defaults );

		// Open CSV file
		$handle = fopen( $file_path, 'r' );
		if ( ! $handle ) {
			return array(
				'success' => false,
				'error'   => __( 'Could not open CSV file', 'hashconnect' ),
			);
		}

		// Read header row
		$headers = fgetcsv( $handle );
		if ( ! $headers ) {
			fclose( $handle );
			return array(
				'success' => false,
				'error'   => __( 'Invalid CSV format - no headers found', 'hashconnect' ),
			);
		}

		// Normalize headers
		$headers = array_map( 'strtolower', $headers );
		$headers = array_map( 'trim', $headers );

		// Find email column
		$email_column = array_search( 'email', $headers, true );
		if ( false === $email_column ) {
			fclose( $handle );
			return array(
				'success' => false,
				'error'   => __( 'Email column not found in CSV', 'hashconnect' ),
			);
		}

		$name_column = array_search( 'name', $headers, true );

		// Process rows
		$results = array(
			'success'    => 0,
			'failed'     => 0,
			'skipped'    => 0,
			'updated'    => 0,
			'total_rows' => 0,
			'errors'     => array(),
		);

		$batch = array();
		$row_number = 1;

		while ( ( $row = fgetcsv( $handle ) ) !== false ) {
			$row_number++;
			$results['total_rows']++;

			// Get email
			$email = isset( $row[ $email_column ] ) ? sanitize_email( trim( $row[ $email_column ] ) ) : '';

			if ( empty( $email ) || ! is_email( $email ) ) {
				$results['failed']++;
				$results['errors'][] = sprintf(
					/* translators: %d: Row number */
					__( 'Row %d: Invalid email address', 'hashconnect' ),
					$row_number
				);
				continue;
			}

			// Get name
			$name = false !== $name_column && isset( $row[ $name_column ] ) ? sanitize_text_field( trim( $row[ $name_column ] ) ) : '';

			// Check for existing subscriber
			$existing = $this->api->get_subscriber_by_email( $email );

			if ( ! is_wp_error( $existing ) ) {
				// Subscriber exists
				if ( $options['skip_duplicates'] && ! $options['update_existing'] ) {
					$results['skipped']++;
					continue;
				}

				if ( $options['update_existing'] ) {
					// Update existing subscriber
					$update_data = array();
					if ( ! empty( $name ) ) {
						$update_data['name'] = $name;
					}

					if ( ! empty( $list_ids ) ) {
						$this->api->update_subscriber_lists( $existing['id'], $list_ids );
					}

					if ( ! empty( $update_data ) ) {
						$this->api->update_subscriber( $existing['id'], $update_data );
					}

					$results['updated']++;
					continue;
				}

				$results['skipped']++;
				continue;
			}

			// Create new subscriber
			$subscriber_data = array(
				'email'                      => $email,
				'name'                       => $name,
				'status'                     => 'enabled',
				'lists'                      => $list_ids,
				'preconfirm_subscriptions'   => true,
			);

			$response = $this->api->create_subscriber( $subscriber_data );

			if ( is_wp_error( $response ) ) {
				$results['failed']++;
				$results['errors'][] = sprintf(
					/* translators: 1: Row number, 2: Error message */
					__( 'Row %1$d (%2$s): %3$s', 'hashconnect' ),
					$row_number,
					$email,
					$response->get_error_message()
				);
			} else {
				$results['success']++;
			}

			// Rate limiting - pause every batch
			if ( $results['success'] % $options['batch_size'] === 0 ) {
				sleep( 1 ); // Pause for 1 second
			}
		}

		fclose( $handle );

		WPLM()->log( sprintf(
			'CSV Import completed: %d success, %d failed, %d skipped, %d updated',
			$results['success'],
			$results['failed'],
			$results['skipped'],
			$results['updated']
		) );

		return $results;
	}

	/**
	 * Export subscribers to CSV
	 *
	 * @param array $args Export arguments.
	 * @return string|WP_Error Path to exported CSV file or error.
	 */
	public function export_to_csv( $args = array() ) {
		$defaults = array(
			'list_id'    => '',
			'query'      => '',
			'per_page'   => 1000,
			'include_fields' => array( 'email', 'name', 'status', 'lists' ),
		);

		$args = wp_parse_args( $args, $defaults );

		// Get subscribers
		$page = 1;
		$all_subscribers = array();

		do {
			$response = $this->api->get_subscribers(
				array(
					'page'     => $page,
					'per_page' => $args['per_page'],
					'list_id'  => $args['list_id'],
					'query'    => $args['query'],
				)
			);

			if ( is_wp_error( $response ) ) {
				return $response;
			}

			if ( isset( $response['results'] ) && ! empty( $response['results'] ) ) {
				$all_subscribers = array_merge( $all_subscribers, $response['results'] );
			}

			$page++;

			// Check if there are more pages
			$has_more = isset( $response['total'] ) && ( count( $all_subscribers ) < $response['total'] );

		} while ( $has_more );

		if ( empty( $all_subscribers ) ) {
			return new WP_Error(
				'HC_no_subscribers',
				__( 'No subscribers found to export', 'hashconnect' )
			);
		}

		// Create CSV file
		$upload_dir = wp_upload_dir();
		$file_name  = 'listmonk-export-' . gmdate( 'Y-m-d-His' ) . '.csv';
		$file_path  = $upload_dir['path'] . '/' . $file_name;

		$handle = fopen( $file_path, 'w' );
		if ( ! $handle ) {
			return new WP_Error(
				'HC_file_error',
				__( 'Could not create CSV file', 'hashconnect' )
			);
		}

		// Write headers
		fputcsv( $handle, $args['include_fields'] );

		// Write subscriber data
		foreach ( $all_subscribers as $subscriber ) {
			$row = array();

			foreach ( $args['include_fields'] as $field ) {
				if ( 'lists' === $field ) {
					// Extract list names
					$list_names = array();
					if ( isset( $subscriber['lists'] ) ) {
						foreach ( $subscriber['lists'] as $list ) {
							$list_names[] = $list['name'];
						}
					}
					$row[] = implode( ', ', $list_names );
				} else {
					$row[] = isset( $subscriber[ $field ] ) ? $subscriber[ $field ] : '';
				}
			}

			fputcsv( $handle, $row );
		}

		fclose( $handle );

		WPLM()->log( sprintf( 'Exported %d subscribers to CSV', count( $all_subscribers ) ) );

		return $file_path;
	}

	// =====================================================
	// AJAX HANDLERS
	// =====================================================

	/**
	 * AJAX: Import CSV
	 */
	public function ajax_import_csv() {
		check_ajax_referer( 'HC_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized', 'hashconnect' ) ) );
		}

		// Check file upload
		if ( empty( $_FILES['csv_file'] ) ) {
			wp_send_json_error( array( 'message' => __( 'No file uploaded', 'hashconnect' ) ) );
		}

		$file = $_FILES['csv_file'];

		// Validate file type
		$file_type = wp_check_filetype( $file['name'] );
		if ( ! in_array( $file_type['ext'], array( 'csv' ), true ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid file type. Please upload a CSV file.', 'hashconnect' ) ) );
		}

		// Get list IDs
		$list_ids = isset( $_POST['list_ids'] ) ? array_map( 'intval', $_POST['list_ids'] ) : array();

		// Import options
		$options = array(
			'skip_duplicates' => isset( $_POST['skip_duplicates'] ),
			'update_existing' => isset( $_POST['update_existing'] ),
		);

		// Perform import
		$results = $this->import_from_csv( $file['tmp_name'], $list_ids, $options );

		wp_send_json_success( $results );
	}

	/**
	 * AJAX: Export CSV
	 */
	public function ajax_export_csv() {
		check_ajax_referer( 'HC_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized', 'hashconnect' ) ) );
		}

		$list_id = isset( $_POST['list_id'] ) ? intval( $_POST['list_id'] ) : '';

		$file_path = $this->export_to_csv( array( 'list_id' => $list_id ) );

		if ( is_wp_error( $file_path ) ) {
			wp_send_json_error( array( 'message' => $file_path->get_error_message() ) );
		}

		$upload_dir = wp_upload_dir();
		$file_url   = str_replace( $upload_dir['path'], $upload_dir['url'], $file_path );

		wp_send_json_success(
			array(
				'message'  => __( 'Export completed successfully', 'hashconnect' ),
				'file_url' => $file_url,
			)
		);
	}
}

// Initialize
new HC_Import_Export();
