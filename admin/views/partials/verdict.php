<?php
/**
 * Verdict banner for the last finished scan.
 *
 * @package DragonPhpCompatibilityChecker
 *
 * @var array $dragonphpcompatibilitychecker_data Screen data from Admin::screen_data().
 */

use DragonPhpCompatibilityChecker\Verdicts;

defined( 'ABSPATH' ) || exit;

$dragonphpcompatibilitychecker_site    = is_array( $dragonphpcompatibilitychecker_data['site'] ) ? $dragonphpcompatibilitychecker_data['site'] : array();
$dragonphpcompatibilitychecker_verdict = (string) ( $dragonphpcompatibilitychecker_site['verdict'] ?? Verdicts::UNCHECKED );
$dragonphpcompatibilitychecker_state   = (array) $dragonphpcompatibilitychecker_data['state'];
$dragonphpcompatibilitychecker_status  = (string) $dragonphpcompatibilitychecker_data['status'];
$dragonphpcompatibilitychecker_stale   = (string) ( $dragonphpcompatibilitychecker_data['stale_php'] ?? '' );
$dragonphpcompatibilitychecker_from    = sprintf(
	/* translators: 1: PHP version the scan checked from, 2: PHP version it checked for. */
	__( 'Checked the changes from PHP %1$s to %2$s.', 'dragon-upgrade-breakage-forecast-for-php' ),
	(string) ( $dragonphpcompatibilitychecker_state['current_php'] ?? '' ),
	(string) ( $dragonphpcompatibilitychecker_state['target'] ?? '' )
);
?>
<?php if ( '' !== $dragonphpcompatibilitychecker_stale ) : ?>
<div class="dragon-card dpcc-verdict dpcc-verdict--stale">
	<p><span class="dragon-pill dragon-pill--muted"><?php esc_html_e( 'Out of date', 'dragon-upgrade-breakage-forecast-for-php' ); ?></span></p>
	<h2>
		<?php
		/* translators: %s: PHP version the site runs now, for example 8.2. */
		echo esc_html( sprintf( __( 'Your site now runs PHP %s; scan again', 'dragon-upgrade-breakage-forecast-for-php' ), $dragonphpcompatibilitychecker_stale ) );
		?>
	</h2>
	<p class="dpcc-from"><?php echo esc_html( $dragonphpcompatibilitychecker_from ); ?></p>
	<p><?php esc_html_e( 'The findings below are from that scan.', 'dragon-upgrade-breakage-forecast-for-php' ); ?></p>
</div>
	<?php
	return;
endif;
?>
<div class="dragon-card dpcc-verdict">
	<p>
		<span class="dragon-pill <?php echo esc_attr( Verdicts::pill_class( $dragonphpcompatibilitychecker_verdict ) ); ?>"><?php echo esc_html( Verdicts::label( $dragonphpcompatibilitychecker_verdict, (int) ( $dragonphpcompatibilitychecker_site['unchecked_packages'] ?? 0 ) > 0 ) ); ?></span>
		<?php if ( 'cancelled' === $dragonphpcompatibilitychecker_status ) : ?>
			<span class="dragon-pill dragon-pill--muted"><?php esc_html_e( 'Cancelled', 'dragon-upgrade-breakage-forecast-for-php' ); ?></span>
		<?php elseif ( 'failed' === $dragonphpcompatibilitychecker_status ) : ?>
			<span class="dragon-pill dragon-pill--muted"><?php esc_html_e( 'Failed', 'dragon-upgrade-breakage-forecast-for-php' ); ?></span>
		<?php endif; ?>
	</p>
	<h2><?php echo esc_html( (string) ( $dragonphpcompatibilitychecker_site['headline'] ?? '' ) ); ?></h2>
	<p><?php echo esc_html( (string) ( $dragonphpcompatibilitychecker_site['detail'] ?? '' ) ); ?></p>
	<?php foreach ( (array) ( $dragonphpcompatibilitychecker_site['notes'] ?? array() ) as $dragonphpcompatibilitychecker_note ) : ?>
		<p><?php echo esc_html( (string) $dragonphpcompatibilitychecker_note ); ?></p>
	<?php endforeach; ?>
	<p class="dpcc-from"><?php echo esc_html( $dragonphpcompatibilitychecker_from ); ?></p>
	<?php if ( in_array( $dragonphpcompatibilitychecker_status, array( 'cancelled', 'failed' ), true ) ) : ?>
		<p>
			<?php esc_html_e( 'The scan did not finish, so this verdict covers only what was checked.', 'dragon-upgrade-breakage-forecast-for-php' ); ?>
			<?php if ( '' !== (string) ( $dragonphpcompatibilitychecker_state['error'] ?? '' ) ) : ?>
				<?php echo esc_html( (string) $dragonphpcompatibilitychecker_state['error'] ); ?>
			<?php endif; ?>
		</p>
	<?php endif; ?>
	<p class="description">
		<?php
		if ( (int) ( $dragonphpcompatibilitychecker_state['updated_at'] ?? 0 ) > 0 ) {
			echo esc_html(
				sprintf(
					/* translators: 1: date and time of the scan, 2: PHP version, for example 8.4. */
					__( 'Scanned %1$s for PHP %2$s.', 'dragon-upgrade-breakage-forecast-for-php' ),
					(string) wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $dragonphpcompatibilitychecker_state['updated_at'] ),
					(string) ( $dragonphpcompatibilitychecker_state['target'] ?? '' )
				)
			);
		} else {
			/* translators: %s: PHP version, for example 8.4. */
			echo esc_html( sprintf( __( 'Scanned for PHP %s.', 'dragon-upgrade-breakage-forecast-for-php' ), (string) ( $dragonphpcompatibilitychecker_state['target'] ?? '' ) ) );
		}
		?>
	</p>
</div>
