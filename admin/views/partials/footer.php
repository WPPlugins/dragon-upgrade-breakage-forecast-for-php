<?php
/**
 * Footer: the delete-on-uninstall setting and the Dragon family note.
 *
 * @package DragonPhpCompatibilityChecker
 *
 * @var array $dragonphpcompatibilitychecker_data Screen data from Admin::screen_data().
 */

defined( 'ABSPATH' ) || exit;
?>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="dpcc-settings">
	<input type="hidden" name="action" value="dragonphpcompatibilitychecker_settings" />
	<?php wp_nonce_field( 'dragonphpcompatibilitychecker_settings' ); ?>
	<p>
		<label>
			<input type="checkbox" name="delete_data" value="1" <?php checked( ! empty( $dragonphpcompatibilitychecker_data['delete_data'] ) ); ?> />
			<?php esc_html_e( 'Delete all data when the plugin is uninstalled', 'dragon-upgrade-breakage-forecast-for-php' ); ?>
		</label>
		<button type="submit" class="button"><?php esc_html_e( 'Save', 'dragon-upgrade-breakage-forecast-for-php' ); ?></button>
		<?php if ( 'saved' === $dragonphpcompatibilitychecker_data['settings_notice'] ) : ?>
			<span class="dpcc-settings-notice" role="status"><?php esc_html_e( 'Saved.', 'dragon-upgrade-breakage-forecast-for-php' ); ?></span>
		<?php elseif ( 'failed' === $dragonphpcompatibilitychecker_data['settings_notice'] ) : ?>
			<span class="dpcc-settings-notice" role="alert"><?php esc_html_e( 'The setting could not be saved.', 'dragon-upgrade-breakage-forecast-for-php' ); ?></span>
		<?php endif; ?>
	</p>
</form>
<p class="dragon-family-note"><?php esc_html_e( 'Part of the Dragon Core plugin family.', 'dragon-upgrade-breakage-forecast-for-php' ); ?> <a href="https://dragoncore.ltd/plugins?utm_source=plugin&amp;utm_medium=footer&amp;utm_campaign=dragon-upgrade-breakage-forecast-for-php"><?php esc_html_e( 'See all plugins', 'dragon-upgrade-breakage-forecast-for-php' ); ?></a></p>
