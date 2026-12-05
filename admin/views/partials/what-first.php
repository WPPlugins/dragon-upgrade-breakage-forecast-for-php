<?php
/**
 * "What to do first": packages that will break, with their next step.
 *
 * @package DragonPhpCompatibilityChecker
 *
 * @var array $dragonphpcompatibilitychecker_data Screen data from Admin::screen_data().
 */

use DragonPhpCompatibilityChecker\Verdicts;

defined( 'ABSPATH' ) || exit;

$dragonphpcompatibilitychecker_first_active   = array();
$dragonphpcompatibilitychecker_first_inactive = array();
foreach ( (array) $dragonphpcompatibilitychecker_data['what_first'] as $dragonphpcompatibilitychecker_item ) {
	if ( empty( $dragonphpcompatibilitychecker_item['inactive'] ) ) {
		$dragonphpcompatibilitychecker_first_active[] = $dragonphpcompatibilitychecker_item;
	} else {
		$dragonphpcompatibilitychecker_first_inactive[] = $dragonphpcompatibilitychecker_item;
	}
}

if ( array() === $dragonphpcompatibilitychecker_first_active && array() === $dragonphpcompatibilitychecker_first_inactive ) {
	return;
}
?>
<div class="dragon-card dpcc-what-first">
	<?php if ( array() !== $dragonphpcompatibilitychecker_first_active ) : ?>
		<h2><?php esc_html_e( 'What to do first', 'dragon-upgrade-breakage-forecast-for-php' ); ?></h2>
	<?php endif; ?>
	<?php foreach ( array( $dragonphpcompatibilitychecker_first_active, $dragonphpcompatibilitychecker_first_inactive ) as $dragonphpcompatibilitychecker_n => $dragonphpcompatibilitychecker_items ) : ?>
		<?php if ( array() === $dragonphpcompatibilitychecker_items ) : ?>
			<?php continue; ?>
		<?php endif; ?>
		<?php if ( 1 === $dragonphpcompatibilitychecker_n && array() === $dragonphpcompatibilitychecker_first_active ) : ?>
			<?php // Only inactive plugins and themes break: their heading leads the card. ?>
			<h2><?php esc_html_e( 'Inactive, not counted: delete or check before activating', 'dragon-upgrade-breakage-forecast-for-php' ); ?></h2>
		<?php elseif ( 1 === $dragonphpcompatibilitychecker_n ) : ?>
			<h3><?php esc_html_e( 'Inactive, not counted: delete or check before activating', 'dragon-upgrade-breakage-forecast-for-php' ); ?></h3>
		<?php endif; ?>
		<ol>
			<?php foreach ( $dragonphpcompatibilitychecker_items as $dragonphpcompatibilitychecker_item ) : ?>
				<?php
				$dragonphpcompatibilitychecker_pkg  = (array) ( $dragonphpcompatibilitychecker_item['package'] ?? array() );
				$dragonphpcompatibilitychecker_step = (string) ( $dragonphpcompatibilitychecker_item['step'] ?? '' );
				$dragonphpcompatibilitychecker_new  = (string) ( $dragonphpcompatibilitychecker_pkg['new_version'] ?? '' );
				?>
				<li>
					<strong><?php echo esc_html( (string) ( $dragonphpcompatibilitychecker_pkg['name'] ?? '' ) ); ?></strong>
					<span class="dragon-pill <?php echo esc_attr( Verdicts::pill_class( Verdicts::BREAK ) ); ?>"><?php echo esc_html( Verdicts::label( Verdicts::BREAK ) ); ?></span>
					<?php echo esc_html( Verdicts::step_text( $dragonphpcompatibilitychecker_step ) ); ?>
					<?php if ( 'update' === $dragonphpcompatibilitychecker_step && '' !== $dragonphpcompatibilitychecker_new ) : ?>
						<?php
						/* translators: %s: version number of the available update. */
						echo esc_html( sprintf( __( '(version %s)', 'dragon-upgrade-breakage-forecast-for-php' ), $dragonphpcompatibilitychecker_new ) );
						?>
					<?php elseif ( in_array( $dragonphpcompatibilitychecker_step, array( 'update_needs_php', 'update_after_switch' ), true ) && '' !== $dragonphpcompatibilitychecker_new ) : ?>
						<?php
						/* translators: 1: version number of the update, 2: PHP version it needs, for example 8.3. */
						echo esc_html( sprintf( __( '(version %1$s needs PHP %2$s)', 'dragon-upgrade-breakage-forecast-for-php' ), $dragonphpcompatibilitychecker_new, (string) ( $dragonphpcompatibilitychecker_pkg['update_requires_php'] ?? '' ) ) );
						?>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ol>
	<?php endforeach; ?>
</div>
