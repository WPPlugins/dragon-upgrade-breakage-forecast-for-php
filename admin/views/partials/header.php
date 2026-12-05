<?php
/**
 * Header card: the running PHP version, the target choice and the Start button.
 *
 * @package DragonPhpCompatibilityChecker
 *
 * @var array $dragonphpcompatibilitychecker_data Screen data from Admin::screen_data().
 */

defined( 'ABSPATH' ) || exit;

$dragonphpcompatibilitychecker_status  = (string) $dragonphpcompatibilitychecker_data['status'];
$dragonphpcompatibilitychecker_busy    = in_array( $dragonphpcompatibilitychecker_status, array( 'running', 'paused' ), true );
$dragonphpcompatibilitychecker_chosen  = is_array( $dragonphpcompatibilitychecker_data['state'] ) ? (string) ( $dragonphpcompatibilitychecker_data['state']['target'] ?? '' ) : '';
$dragonphpcompatibilitychecker_targets = (array) $dragonphpcompatibilitychecker_data['targets'];
if ( ! in_array( $dragonphpcompatibilitychecker_chosen, $dragonphpcompatibilitychecker_targets, true ) ) {
	$dragonphpcompatibilitychecker_chosen = (string) ( $dragonphpcompatibilitychecker_targets[0] ?? '' );
}
?>
<div class="dragon-card dpcc-header">
	<p>
		<?php
		/* translators: %s: PHP version this site runs, for example 8.2.15. */
		echo esc_html( sprintf( __( 'Your site runs PHP %s.', 'dragon-upgrade-breakage-forecast-for-php' ), (string) $dragonphpcompatibilitychecker_data['php_version'] ) );
		?>
		<?php if ( ! empty( $dragonphpcompatibilitychecker_data['already_newest'] ) ) : ?>
			<?php esc_html_e( 'That is already the newest PHP version this checker knows, so there is no newer version to check against.', 'dragon-upgrade-breakage-forecast-for-php' ); ?>
		<?php else : ?>
			<label for="dpcc-target"><?php esc_html_e( 'Check readiness for', 'dragon-upgrade-breakage-forecast-for-php' ); ?></label>
			<select id="dpcc-target">
				<?php foreach ( $dragonphpcompatibilitychecker_targets as $dragonphpcompatibilitychecker_target ) : ?>
					<option value="<?php echo esc_attr( (string) $dragonphpcompatibilitychecker_target ); ?>" <?php selected( (string) $dragonphpcompatibilitychecker_target, $dragonphpcompatibilitychecker_chosen ); ?>>
						<?php
						/* translators: %s: PHP version, for example 8.4. */
						echo esc_html( sprintf( __( 'PHP %s', 'dragon-upgrade-breakage-forecast-for-php' ), (string) $dragonphpcompatibilitychecker_target ) );
						?>
					</option>
				<?php endforeach; ?>
			</select>
			<button type="button" class="button button-primary dpcc-start" id="dpcc-start" <?php echo $dragonphpcompatibilitychecker_busy ? 'hidden' : ''; ?>>
				<?php
				if ( ! empty( $dragonphpcompatibilitychecker_data['finished'] ) ) {
					esc_html_e( 'Scan again', 'dragon-upgrade-breakage-forecast-for-php' );
				} else {
					esc_html_e( 'Start scan', 'dragon-upgrade-breakage-forecast-for-php' );
				}
				?>
			</button>
		<?php endif; ?>
	</p>
	<p class="description">
		<?php esc_html_e( 'The scan covers plugins, must-use plugins and themes. It reads their code and never runs it.', 'dragon-upgrade-breakage-forecast-for-php' ); ?>
		<?php esc_html_e( 'WordPress itself is not checked: WordPress tests its own code against each PHP version.', 'dragon-upgrade-breakage-forecast-for-php' ); ?>
		<a href="https://make.wordpress.org/hosting/handbook/compatibility/" target="_blank" rel="noopener"><?php esc_html_e( 'WordPress PHP compatibility', 'dragon-upgrade-breakage-forecast-for-php' ); ?></a>
	</p>
	<p id="dpcc-message" role="status" hidden></p>
</div>
