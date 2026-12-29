<?php
/**
 * Nonce & capability secured AJAX endpoints.
 *
 * Handles read-only rescanning, previewing a selected product set,
 * executing verified cleanup, exporting CSV/JSON reports, and clearing logs.
 *
 * @package OrhanTekten\WCDraftMediaCleaner
 * @author  Orhan Tekten (https://orhantekten.com/)
 * @link    https://github.com/orhantekten/wc-draft-media-cleaner
 */

namespace OrhanTekten\WCDraftMediaCleaner;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Ajax {

	/**
	 * Scanner instance.
	 *
	 * @var Scanner
	 */
	private $scanner;

	/**
	 * Cleaner instance.
	 *
	 * @var Cleaner
	 */
	private $cleaner;

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Report exporter instance.
	 *
	 * @var Report_Exporter
	 */
	private $exporter;

	/**
	 * Constructor.
	 *
	 * @param Scanner         $scanner  Scanner dependency.
	 * @param Cleaner         $cleaner  Cleaner dependency.
	 * @param Logger          $logger   Logger dependency.
	 * @param Report_Exporter $exporter Report exporter dependency.
	 */
	public function __construct( Scanner $scanner, Cleaner $cleaner, Logger $logger, Report_Exporter $exporter ) {
		$this->scanner  = $scanner;
		$this->cleaner  = $cleaner;
		$this->logger   = $logger;
		$this->exporter = $exporter;

		add_action( 'wp_ajax_wcdmc_scan', array( $this, 'handle_scan' ) );
		add_action( 'wp_ajax_wcdmc_execute_cleanup', array( $this, 'handle_execute_cleanup' ) );
		add_action( 'wp_ajax_wcdmc_export_report', array( $this, 'handle_export_report' ) );
		add_action( 'wp_ajax_wcdmc_clear_logs', array( $this, 'handle_clear_logs' ) );
	}

	/**
	 * Enforce HTTP method, nonce, and capability checks for every AJAX action.
	 *
	 * @param bool $require_post Whether the endpoint must only accept POST requests.
	 */
	private function authorize( $require_post = false ) {
		if ( $require_post ) {
			$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : '';
			if ( 'POST' !== $method ) {
				wp_send_json_error(
					array( 'message' => __( 'Invalid request method.', 'wc-draft-media-cleaner' ) ),
					405
				);
			}
		}

		check_ajax_referer( 'wcdmc_ajax_nonce', 'nonce' );

		if ( ! Plugin::current_user_can_manage() ) {
			wp_send_json_error(
				array( 'message' => __( 'Permission denied.', 'wc-draft-media-cleaner' ) ),
				403
			);
		}
	}

	/**
	 * Read-only scan / re-scan endpoint.
	 */
	public function handle_scan() {
		$this->authorize( true );

		$settings   = Plugin::get_settings();
		$batch_size = isset( $_POST['batch_size'] ) ? absint( wp_unslash( $_POST['batch_size'] ) ) : (int) $settings['batch_size'];
		$offset     = isset( $_POST['offset'] ) ? absint( wp_unslash( $_POST['offset'] ) ) : 0;
		$batch_size = max( 1, min( 100, $batch_size ) );

		$selected = null;
		if ( ! empty( $_POST['product_ids'] ) && is_array( $_POST['product_ids'] ) ) {
			$selected = array_slice( array_map( 'absint', wp_unslash( $_POST['product_ids'] ) ), 0, 200 );
		}

		$report = $this->scanner->scan( $selected, $batch_size, $offset );
		wp_send_json_success( $report );
	}

	/**
	 * Execute verified cleanup endpoint (requires backup check + SİL/DELETE keyword).
	 */
	public function handle_execute_cleanup() {
		$this->authorize( true );

		$raw_ids        = isset( $_POST['product_ids'] ) && is_array( $_POST['product_ids'] ) ? wp_unslash( $_POST['product_ids'] ) : array();
		$product_ids    = array_slice( array_map( 'absint', $raw_ids ), 0, 200 );
		$mode           = isset( $_POST['mode'] ) ? sanitize_key( wp_unslash( $_POST['mode'] ) ) : 'trash';
		$backup_checked = isset( $_POST['backup_confirmed'] ) && '1' === wp_unslash( $_POST['backup_confirmed'] );
		$keyword        = isset( $_POST['confirm_keyword'] ) ? sanitize_text_field( wp_unslash( $_POST['confirm_keyword'] ) ) : '';

		$result = $this->cleaner->execute( $product_ids, $mode, $backup_checked, $keyword );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error(
				array(
					'code'    => $result->get_error_code(),
					'message' => $result->get_error_message(),
				),
				400
			);
		}

		$settings   = Plugin::get_settings();
		$next_batch = $this->scanner->scan( null, (int) $settings['batch_size'], 0 );

		wp_send_json_success(
			array(
				'result' => $result,
				'report' => $next_batch,
			)
		);
	}

	/**
	 * Export last cached scan report as CSV or JSON.
	 */
	public function handle_export_report() {
		$this->authorize();

		$format = isset( $_GET['format'] ) ? sanitize_key( wp_unslash( $_GET['format'] ) ) : 'csv';
		$report = get_transient( 'wcdmc_last_scan_report' );

		if ( ! is_array( $report ) ) {
			$settings = Plugin::get_settings();
			$report   = $this->scanner->scan( null, (int) $settings['batch_size'], 0 );
		}

		$date = gmdate( 'Y-m-d-His' );
		if ( 'json' === $format ) {
			nocache_headers();
			header( 'X-Content-Type-Options: nosniff' );
			header( 'Content-Type: application/json; charset=utf-8' );
			header( 'Content-Disposition: attachment; filename="wcdmc-report-' . $date . '.json"' );
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo $this->exporter->to_json( $report );
			exit;
		}

		nocache_headers();
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="wcdmc-report-' . $date . '.csv"' );
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo $this->exporter->to_csv( $report );
		exit;
	}

	/**
	 * Clear audit log entries.
	 */
	public function handle_clear_logs() {
		$this->authorize( true );
		$this->logger->clear();
		wp_send_json_success( array( 'message' => __( 'Audit log cleared.', 'wc-draft-media-cleaner' ) ) );
	}
}
