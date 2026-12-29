<?php
/**
 * Safe CSV & JSON audit report exporter.
 *
 * Neutralizes spreadsheet formula injection (CWE-1236) in CSV exports.
 *
 * @package OrhanTekten\WCDraftMediaCleaner
 * @author  Orhan Tekten (https://orhantekten.com/)
 * @link    https://github.com/orhantekten/wc-draft-media-cleaner
 */

namespace OrhanTekten\WCDraftMediaCleaner;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Report_Exporter {

	/**
	 * Build a JSON string of the scan report.
	 *
	 * @param array $report Report array returned by Scanner::scan().
	 * @return string
	 */
	public function to_json( array $report ) {
		return wp_json_encode( $report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE );
	}

	/**
	 * Build a formula-injection-safe CSV string of media items in the scan report.
	 *
	 * @param array $report Report array returned by Scanner::scan().
	 * @return string
	 */
	public function to_csv( array $report ) {
		// In-memory php://temp stream (never writes files to disk).
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		$handle = fopen( 'php://temp', 'r+' );
		if ( false === $handle ) {
			return '';
		}

		// UTF-8 BOM for clean Turkish character rendering in Excel.
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
		fwrite( $handle, "\xEF\xBB\xBF" );

		fputcsv(
			$handle,
			array(
				'attachment_id',
				'filename',
				'status',
				'dimensions',
				'size_bytes',
				'size_human',
				'owner_products',
				'protection_reasons',
			)
		);

		$media = isset( $report['media'] ) && is_array( $report['media'] ) ? $report['media'] : array();
		foreach ( $media as $item ) {
			$owners = array();
			if ( ! empty( $item['owners'] ) && is_array( $item['owners'] ) ) {
				foreach ( $item['owners'] as $owner ) {
					$owners[] = '#' . absint( $owner['id'] ) . ' ' . (string) $owner['title'];
				}
			}

			$reasons = array();
			if ( ! empty( $item['reasons'] ) && is_array( $item['reasons'] ) ) {
				foreach ( $item['reasons'] as $reason ) {
					$reasons[] = '[' . (string) $reason['source'] . '] ' . (string) $reason['detail'];
				}
			}

			fputcsv(
				$handle,
				array(
					absint( $item['id'] ),
					$this->csv_safe( (string) $item['filename'] ),
					$this->csv_safe( (string) $item['status'] ),
					$this->csv_safe( (string) $item['dimensions'] ),
					absint( $item['size_bytes'] ),
					$this->csv_safe( (string) $item['size_human'] ),
					$this->csv_safe( implode( ' | ', $owners ) ),
					$this->csv_safe( implode( ' | ', $reasons ) ),
				)
			);
		}

		rewind( $handle );
		$csv = stream_get_contents( $handle );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		fclose( $handle );

		return is_string( $csv ) ? $csv : '';
	}

	/**
	 * Neutralize leading characters that spreadsheet apps interpret as formulas.
	 *
	 * @param string $value Raw cell text.
	 * @return string
	 */
	private function csv_safe( $value ) {
		$value = str_replace( array( "\r", "\n" ), ' ', $value );
		if ( '' !== $value && preg_match( '/^\s*[=+\-@\t]/', $value ) ) {
			return "'" . $value;
		}
		return $value;
	}
}
