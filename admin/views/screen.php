<?php
/**
 * Tools > Upgrade Breakage Forecast for PHP: the whole screen.
 *
 * The screen has one Start button, #dpcc-start, in the header card. It reads
 * "Scan again" once a scan has finished; admin.js binds it by id.
 *
 * @package DragonPhpCompatibilityChecker
 *
 * @var array $dragonphpcompatibilitychecker_data Screen data from Admin::screen_data().
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="wrap dragon-ui">
	<h1 class="dragon-title"><span class="dragon-mark" aria-hidden="true"></span><?php esc_html_e( 'Dragon Upgrade Breakage Forecast for PHP', 'dragon-upgrade-breakage-forecast-for-php' ); ?></h1>

	<?php require __DIR__ . '/partials/header.php'; ?>
	<?php require __DIR__ . '/partials/progress.php'; ?>

	<?php if ( ! empty( $dragonphpcompatibilitychecker_data['finished'] ) ) : ?>
		<?php require __DIR__ . '/partials/verdict.php'; ?>
		<?php require __DIR__ . '/partials/what-first.php'; ?>
		<?php require __DIR__ . '/partials/packages.php'; ?>
		<?php require __DIR__ . '/partials/unchecked.php'; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="dpcc-export">
			<input type="hidden" name="action" value="dragonphpcompatibilitychecker_export" />
			<?php wp_nonce_field( 'dragonphpcompatibilitychecker_export' ); ?>
			<button type="submit" class="button"><?php esc_html_e( 'Export findings as CSV', 'dragon-upgrade-breakage-forecast-for-php' ); ?></button>
		</form>
	<?php elseif ( 'none' === $dragonphpcompatibilitychecker_data['status'] ) : ?>
		<div class="dragon-empty">
			<?php if ( ! empty( $dragonphpcompatibilitychecker_data['state_unreadable'] ) ) : ?>
				<p><?php esc_html_e( 'The last scan result could not be read. Start a new scan to check this site again.', 'dragon-upgrade-breakage-forecast-for-php' ); ?></p>
			<?php else : ?>
				<p><strong><?php esc_html_e( 'No scan yet', 'dragon-upgrade-breakage-forecast-for-php' ); ?></strong></p>
				<p><?php esc_html_e( 'A scan reads the PHP files of every plugin and theme on this site and lists the code that will stop working, or start writing deprecation notices, on the PHP version you choose. Each finding comes with an explanation, a suggested fix and a link to the PHP manual. Nothing on the site changes while it runs.', 'dragon-upgrade-breakage-forecast-for-php' ); ?></p>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<?php require __DIR__ . '/partials/footer.php'; ?>
</div>
