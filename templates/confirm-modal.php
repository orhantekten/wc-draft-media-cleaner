<?php
/**
 * Accessible confirmation modal requiring backup check and typed SİL / DELETE keyword.
 *
 * @package OrhanTekten\WCDraftMediaCleaner
 * @author  Orhan Tekten (https://orhantekten.com)
 *
 * @var string $keyword  Locale confirmation keyword ('SİL' or 'DELETE').
 * @var array  $settings Plugin settings.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div id="wcdmc-modal" class="wcdmc-modal" hidden role="dialog" aria-modal="true" aria-labelledby="wcdmc-modal-title">
	<div class="wcdmc-modal-backdrop" data-close-modal></div>
	<div class="wcdmc-modal-dialog">
		<div class="wcdmc-modal-header">
			<h2 id="wcdmc-modal-title"><?php esc_html_e( 'Confirm Cleanup Operation', 'wc-draft-media-cleaner' ); ?></h2>
			<button type="button" class="wcdmc-modal-close" data-close-modal aria-label="<?php esc_attr_e( 'Close', 'wc-draft-media-cleaner' ); ?>">&times;</button>
		</div>

		<div class="wcdmc-modal-body">
			<p class="wcdmc-modal-summary" id="wcdmc-modal-summary"></p>

			<fieldset class="wcdmc-mode-select">
				<legend><?php esc_html_e( 'Cleanup Mode', 'wc-draft-media-cleaner' ); ?></legend>
				<label>
					<input type="radio" name="wcdmc_mode" value="trash" <?php checked( $settings['default_delete_mode'], 'trash' ); ?>>
					<span><?php esc_html_e( 'Safe mode: Move selected products to Trash and keep all images', 'wc-draft-media-cleaner' ); ?></span>
				</label>
				<label>
					<input type="radio" name="wcdmc_mode" value="permanent" <?php checked( $settings['default_delete_mode'], 'permanent' ); ?>>
					<span><?php esc_html_e( 'Permanent delete: Remove selected products and strictly unused images', 'wc-draft-media-cleaner' ); ?></span>
				</label>
			</fieldset>

			<label class="wcdmc-backup-check">
				<input type="checkbox" id="wcdmc-backup-checkbox">
				<span><?php esc_html_e( 'I have a recent backup of my WordPress database and wp-content/uploads folder.', 'wc-draft-media-cleaner' ); ?></span>
			</label>

			<div class="wcdmc-keyword-field">
				<label for="wcdmc-keyword-input">
					<?php
					printf(
						/* translators: %s: confirmation keyword (SİL or DELETE) */
						esc_html__( 'Type %s to confirm this action:', 'wc-draft-media-cleaner' ),
						'<strong>' . esc_html( $keyword ) . '</strong>'
					);
					?>
				</label>
				<input
					type="text"
					id="wcdmc-keyword-input"
					autocomplete="off"
					spellcheck="false"
					placeholder="<?php echo esc_attr( $keyword ); ?>"
				>
			</div>
			<div id="wcdmc-modal-progress" class="wcdmc-modal-progress" hidden role="status" aria-live="polite">
				<span class="wcdmc-spinner" aria-hidden="true"></span>
				<div>
					<strong><?php esc_html_e( 'Please wait, cleanup is in progress...', 'wc-draft-media-cleaner' ); ?></strong>
					<p><?php esc_html_e( 'Do not close or refresh this window until the operation finishes.', 'wc-draft-media-cleaner' ); ?></p>
				</div>
			</div>

			<div id="wcdmc-modal-error" class="wcdmc-modal-error" hidden role="alert"></div>
		</div>

		<div class="wcdmc-modal-footer">
			<button type="button" class="button" id="wcdmc-modal-cancel" data-close-modal><?php esc_html_e( 'Cancel', 'wc-draft-media-cleaner' ); ?></button>
			<button type="button" class="button wcdmc-btn-danger-solid" id="wcdmc-confirm-execute" disabled>
				<span class="wcdmc-btn-spinner" aria-hidden="true" hidden></span>
				<span id="wcdmc-confirm-execute-label"><?php esc_html_e( 'Confirm Cleanup', 'wc-draft-media-cleaner' ); ?></span>
			</button>
		</div>
	</div>
</div>
