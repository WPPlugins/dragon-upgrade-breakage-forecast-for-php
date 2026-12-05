<?php
/**
 * Files not checked, per package, with the reason. Composer's generated
 * platform check is left out of the list and gets a one-line note instead.
 *
 * @package DragonPhpCompatibilityChecker
 *
 * @var array $dragonphpcompatibilitychecker_data Screen data from Admin::screen_data().
 */

defined( 'ABSPATH' ) || exit;

$dragonphpcompatibilitychecker_reasons = array(
	'too_large'    => __( 'The file is too large to read safely.', 'dragon-upgrade-breakage-forecast-for-php' ),
	'memory'       => __( 'Reading the file would use too much memory.', 'dragon-upgrade-breakage-forecast-for-php' ),
	'unreadable'   => __( 'The file or folder could not be read.', 'dragon-upgrade-breakage-forecast-for-php' ),
	'too_complex'  => __( 'The file is too complex to check in one go.', 'dragon-upgrade-breakage-forecast-for-php' ),
	'error'        => __( 'Checking the file stopped with an error.', 'dragon-upgrade-breakage-forecast-for-php' ),
	'missing'      => __( 'The folder was not found when the scan reached it.', 'dragon-upgrade-breakage-forecast-for-php' ),
	'changing'     => __( 'The plugin or theme kept changing while it was being checked; scan again once updates have finished.', 'dragon-upgrade-breakage-forecast-for-php' ),
	'index_failed' => __( 'The list of its classes and functions could not be saved in the database, so its code was not checked. Scan again; if this repeats, the list may be larger than the database accepts (the MySQL max_allowed_packet setting).', 'dragon-upgrade-breakage-forecast-for-php' ),
);

$dragonphpcompatibilitychecker_with_skips = array();
$dragonphpcompatibilitychecker_generated  = false;
foreach ( array_merge( (array) $dragonphpcompatibilitychecker_data['packages'], (array) $dragonphpcompatibilitychecker_data['inactive'] ) as $dragonphpcompatibilitychecker_pkg ) {
	if ( empty( $dragonphpcompatibilitychecker_pkg['skipped'] ) || ! is_array( $dragonphpcompatibilitychecker_pkg['skipped'] ) ) {
		continue;
	}
	$dragonphpcompatibilitychecker_files = array_diff( $dragonphpcompatibilitychecker_pkg['skipped'], array( 'generated' ) );
	if ( count( $dragonphpcompatibilitychecker_files ) < count( $dragonphpcompatibilitychecker_pkg['skipped'] ) ) {
		$dragonphpcompatibilitychecker_generated = true;
	}
	if ( array() !== $dragonphpcompatibilitychecker_files ) {
		$dragonphpcompatibilitychecker_pkg['skipped'] = $dragonphpcompatibilitychecker_files;
		$dragonphpcompatibilitychecker_with_skips[]   = $dragonphpcompatibilitychecker_pkg;
	}
}

$dragonphpcompatibilitychecker_generated_note = __( 'Composer\'s generated platform check was skipped; it only checks the PHP version.', 'dragon-upgrade-breakage-forecast-for-php' );

if ( array() === $dragonphpcompatibilitychecker_with_skips ) {
	if ( $dragonphpcompatibilitychecker_generated ) {
		?>
		<p class="description dpcc-generated-note"><?php echo esc_html( $dragonphpcompatibilitychecker_generated_note ); ?></p>
		<?php
	}
	return;
}
?>
<div class="dragon-card dpcc-unchecked">
	<h2><?php esc_html_e( 'Files not checked', 'dragon-upgrade-breakage-forecast-for-php' ); ?></h2>
	<?php foreach ( $dragonphpcompatibilitychecker_with_skips as $dragonphpcompatibilitychecker_pkg ) : ?>
		<?php if ( '' !== (string) ( $dragonphpcompatibilitychecker_pkg['whole_skip'] ?? '' ) ) : ?>
			<p>
				<?php
				echo esc_html(
					sprintf(
						/* translators: 1: plugin or theme name, 2: why it was not checked. */
						__( '%1$s was not checked. %2$s', 'dragon-upgrade-breakage-forecast-for-php' ),
						(string) ( $dragonphpcompatibilitychecker_pkg['name'] ?? $dragonphpcompatibilitychecker_pkg['key'] ),
						$dragonphpcompatibilitychecker_reasons[ (string) $dragonphpcompatibilitychecker_pkg['whole_skip'] ] ?? $dragonphpcompatibilitychecker_reasons['unreadable']
					)
				);
				?>
			</p>
			<?php continue; ?>
		<?php endif; ?>
		<details>
			<summary>
				<?php
				echo esc_html(
					sprintf(
						/* translators: 1: plugin or theme name, 2: number of files not checked. */
						_n( '%1$s: %2$s file not checked', '%1$s: %2$s files not checked', count( $dragonphpcompatibilitychecker_pkg['skipped'] ), 'dragon-upgrade-breakage-forecast-for-php' ),
						(string) ( $dragonphpcompatibilitychecker_pkg['name'] ?? $dragonphpcompatibilitychecker_pkg['key'] ),
						number_format_i18n( count( $dragonphpcompatibilitychecker_pkg['skipped'] ) )
					)
				);
				?>
			</summary>
			<ul>
				<?php foreach ( $dragonphpcompatibilitychecker_pkg['skipped'] as $dragonphpcompatibilitychecker_path => $dragonphpcompatibilitychecker_reason ) : ?>
					<li>
						<?php if ( '' !== (string) $dragonphpcompatibilitychecker_path ) : ?>
							<code><?php echo esc_html( (string) $dragonphpcompatibilitychecker_path ); ?></code>
						<?php endif; ?>
						<?php echo esc_html( $dragonphpcompatibilitychecker_reasons[ (string) $dragonphpcompatibilitychecker_reason ] ?? $dragonphpcompatibilitychecker_reasons['unreadable'] ); ?>
					</li>
				<?php endforeach; ?>
			</ul>
		</details>
	<?php endforeach; ?>
	<?php if ( $dragonphpcompatibilitychecker_generated ) : ?>
		<p class="description dpcc-generated-note"><?php echo esc_html( $dragonphpcompatibilitychecker_generated_note ); ?></p>
	<?php endif; ?>
</div>
