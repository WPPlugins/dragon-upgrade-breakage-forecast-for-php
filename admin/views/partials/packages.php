<?php
/**
 * Packages table: active packages worst first, inactive ones in a collapsed
 * section underneath. Each row expands to its findings.
 *
 * @package DragonPhpCompatibilityChecker
 *
 * @var array $dragonphpcompatibilitychecker_data Screen data from Admin::screen_data().
 */

use DragonPhpCompatibilityChecker\Verdicts;

defined( 'ABSPATH' ) || exit;

$dragonphpcompatibilitychecker_sev_map     = array(
	Verdicts::BREAK              => 'dragon-sev--broken',
	Verdicts::DEPRECATED         => 'dragon-sev--warning',
	Verdicts::DEPRECATED_PARTIAL => 'dragon-sev--warning',
	Verdicts::CLEAN_PARTIAL      => 'dragon-sev--warning',
	Verdicts::CLEAN              => 'dragon-sev--ok',
);
$dragonphpcompatibilitychecker_type_labels = array(
	'plugin' => __( 'Plugin', 'dragon-upgrade-breakage-forecast-for-php' ),
	'theme'  => __( 'Theme', 'dragon-upgrade-breakage-forecast-for-php' ),
	'mu'     => __( 'Must-use plugins', 'dragon-upgrade-breakage-forecast-for-php' ),
);
$dragonphpcompatibilitychecker_tables      = array(
	'active'   => (array) $dragonphpcompatibilitychecker_data['packages'],
	'inactive' => (array) $dragonphpcompatibilitychecker_data['inactive'],
);
?>
<div class="dragon-card dpcc-packages">
	<h2><?php esc_html_e( 'Plugins and themes', 'dragon-upgrade-breakage-forecast-for-php' ); ?></h2>
	<?php foreach ( $dragonphpcompatibilitychecker_tables as $dragonphpcompatibilitychecker_group => $dragonphpcompatibilitychecker_rows ) : ?>
		<?php if ( 'inactive' === $dragonphpcompatibilitychecker_group ) : ?>
			<?php if ( array() === $dragonphpcompatibilitychecker_rows ) : ?>
				<?php continue; ?>
			<?php endif; ?>
			<details class="dragon-inactive">
			<summary>
				<?php
				echo esc_html(
					sprintf(
						/* translators: %s: number of inactive plugins and themes. */
						_n( '%s inactive plugin or theme, not counted in the verdict', '%s inactive plugins and themes, not counted in the verdict', count( $dragonphpcompatibilitychecker_rows ), 'dragon-upgrade-breakage-forecast-for-php' ),
						number_format_i18n( count( $dragonphpcompatibilitychecker_rows ) )
					)
				);
				?>
			</summary>
		<?php elseif ( array() === $dragonphpcompatibilitychecker_rows ) : ?>
			<p><?php esc_html_e( 'No active plugins or themes were found.', 'dragon-upgrade-breakage-forecast-for-php' ); ?></p>
			<?php continue; ?>
		<?php endif; ?>
		<table class="wp-list-table widefat striped dpcc-packages-table">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Name', 'dragon-upgrade-breakage-forecast-for-php' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Type', 'dragon-upgrade-breakage-forecast-for-php' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Status', 'dragon-upgrade-breakage-forecast-for-php' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Verdict', 'dragon-upgrade-breakage-forecast-for-php' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Will break', 'dragon-upgrade-breakage-forecast-for-php' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Deprecated', 'dragon-upgrade-breakage-forecast-for-php' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Files checked', 'dragon-upgrade-breakage-forecast-for-php' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Update', 'dragon-upgrade-breakage-forecast-for-php' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $dragonphpcompatibilitychecker_rows as $dragonphpcompatibilitychecker_pkg ) : ?>
					<?php
					$dragonphpcompatibilitychecker_verdict = (string) $dragonphpcompatibilitychecker_pkg['display_verdict'];
					$dragonphpcompatibilitychecker_key     = (string) $dragonphpcompatibilitychecker_pkg['key'];
					$dragonphpcompatibilitychecker_type    = (string) ( $dragonphpcompatibilitychecker_pkg['type'] ?? '' );
					$dragonphpcompatibilitychecker_counts  = (array) ( $dragonphpcompatibilitychecker_data['package_counts'][ $dragonphpcompatibilitychecker_key ] ?? array() );
					$dragonphpcompatibilitychecker_total   = (int) ( $dragonphpcompatibilitychecker_counts['break'] ?? 0 ) + (int) ( $dragonphpcompatibilitychecker_counts['deprecated'] ?? 0 );
					$dragonphpcompatibilitychecker_sev     = isset( $dragonphpcompatibilitychecker_sev_map[ $dragonphpcompatibilitychecker_verdict ] ) ? $dragonphpcompatibilitychecker_sev_map[ $dragonphpcompatibilitychecker_verdict ] : '';
					?>
					<tr class="<?php echo esc_attr( $dragonphpcompatibilitychecker_sev ); ?>">
						<td><strong><?php echo esc_html( (string) ( $dragonphpcompatibilitychecker_pkg['name'] ?? $dragonphpcompatibilitychecker_key ) ); ?></strong></td>
						<td><?php echo esc_html( $dragonphpcompatibilitychecker_type_labels[ $dragonphpcompatibilitychecker_type ] ?? $dragonphpcompatibilitychecker_type ); ?></td>
						<td>
							<?php
							if ( 'mu' === $dragonphpcompatibilitychecker_type ) {
								esc_html_e( 'Must-use', 'dragon-upgrade-breakage-forecast-for-php' );
							} elseif ( ! empty( $dragonphpcompatibilitychecker_pkg['active'] ) ) {
								esc_html_e( 'Active', 'dragon-upgrade-breakage-forecast-for-php' );
							} else {
								esc_html_e( 'Inactive', 'dragon-upgrade-breakage-forecast-for-php' );
							}
							?>
						</td>
						<td><span class="dragon-pill <?php echo esc_attr( Verdicts::pill_class( $dragonphpcompatibilitychecker_verdict ) ); ?>"><?php echo esc_html( Verdicts::label( $dragonphpcompatibilitychecker_verdict ) ); ?></span></td>
						<td><?php echo esc_html( number_format_i18n( (int) ( $dragonphpcompatibilitychecker_pkg['breaks'] ?? 0 ) ) ); ?></td>
						<td><?php echo esc_html( number_format_i18n( (int) ( $dragonphpcompatibilitychecker_pkg['deprecated'] ?? 0 ) ) ); ?></td>
						<td>
							<?php if ( null === $dragonphpcompatibilitychecker_pkg['files_checked'] ) : ?>
								<?php esc_html_e( 'Not checked', 'dragon-upgrade-breakage-forecast-for-php' ); ?>
							<?php else : ?>
								<?php echo esc_html( number_format_i18n( (int) $dragonphpcompatibilitychecker_pkg['files_checked'] ) ); ?>
							<?php endif; ?>
							<?php if ( (int) $dragonphpcompatibilitychecker_pkg['files_skipped'] > 0 ) : ?>
								<br /><span class="description">
								<?php
								echo esc_html(
									sprintf(
										/* translators: %s: number of files that were not checked. */
										_n( '%s skipped', '%s skipped', (int) $dragonphpcompatibilitychecker_pkg['files_skipped'], 'dragon-upgrade-breakage-forecast-for-php' ),
										number_format_i18n( (int) $dragonphpcompatibilitychecker_pkg['files_skipped'] )
									)
								);
								?>
								</span>
							<?php endif; ?>
						</td>
						<td>
							<?php
							if ( '' !== (string) ( $dragonphpcompatibilitychecker_pkg['update_requires_php'] ?? '' ) && '' !== (string) ( $dragonphpcompatibilitychecker_pkg['new_version'] ?? '' ) ) {
								// Core lists the update but will not install it on this PHP.
								/* translators: 1: version number of the update, 2: PHP version it needs, for example 8.3. */
								echo esc_html( sprintf( __( 'Version %1$s needs PHP %2$s', 'dragon-upgrade-breakage-forecast-for-php' ), (string) $dragonphpcompatibilitychecker_pkg['new_version'], (string) $dragonphpcompatibilitychecker_pkg['update_requires_php'] ) );
							} elseif ( '' !== (string) ( $dragonphpcompatibilitychecker_pkg['update_requires_php'] ?? '' ) ) {
								/* translators: %s: PHP version the update needs, for example 8.3. */
								echo esc_html( sprintf( __( 'Needs PHP %s', 'dragon-upgrade-breakage-forecast-for-php' ), (string) $dragonphpcompatibilitychecker_pkg['update_requires_php'] ) );
							} elseif ( true === ( $dragonphpcompatibilitychecker_pkg['update_available'] ?? null ) && '' !== (string) ( $dragonphpcompatibilitychecker_pkg['new_version'] ?? '' ) ) {
								/* translators: %s: version number of the available update. */
								echo esc_html( sprintf( __( 'Version %s available', 'dragon-upgrade-breakage-forecast-for-php' ), (string) $dragonphpcompatibilitychecker_pkg['new_version'] ) );
							} elseif ( true === ( $dragonphpcompatibilitychecker_pkg['update_available'] ?? null ) ) {
								esc_html_e( 'Available', 'dragon-upgrade-breakage-forecast-for-php' );
							} elseif ( false === ( $dragonphpcompatibilitychecker_pkg['from_wporg'] ?? null ) ) {
								esc_html_e( 'Not from WordPress.org', 'dragon-upgrade-breakage-forecast-for-php' );
							} elseif ( false === ( $dragonphpcompatibilitychecker_pkg['update_available'] ?? null ) ) {
								esc_html_e( 'None', 'dragon-upgrade-breakage-forecast-for-php' );
							} else {
								// WordPress has not checked for updates yet.
								esc_html_e( 'Unknown', 'dragon-upgrade-breakage-forecast-for-php' );
							}
							?>
						</td>
					</tr>
					<?php if ( $dragonphpcompatibilitychecker_total > 0 ) : ?>
						<tr class="dpcc-findings-row">
							<td colspan="8">
								<details>
									<summary>
										<?php
										echo esc_html(
											sprintf(
												/* translators: %s: number of findings. */
												_n( '%s finding', '%s findings', $dragonphpcompatibilitychecker_total, 'dragon-upgrade-breakage-forecast-for-php' ),
												number_format_i18n( $dragonphpcompatibilitychecker_total )
											)
										);
										?>
									</summary>
									<?php require __DIR__ . '/package-findings.php'; ?>
								</details>
							</td>
						</tr>
					<?php endif; ?>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php if ( 'inactive' === $dragonphpcompatibilitychecker_group ) : ?>
			</details>
		<?php endif; ?>
	<?php endforeach; ?>
</div>
