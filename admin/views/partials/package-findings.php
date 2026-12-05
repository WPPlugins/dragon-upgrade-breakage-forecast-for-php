<?php
/**
 * One package's findings: an explanation per rule, then the first page of
 * findings. admin.js appends further pages to the tbody.
 *
 * @package DragonPhpCompatibilityChecker
 *
 * @var array  $dragonphpcompatibilitychecker_data  Screen data from Admin::screen_data().
 * @var string $dragonphpcompatibilitychecker_key   Package key.
 * @var int    $dragonphpcompatibilitychecker_total Findings stored for the package.
 */

use DragonPhpCompatibilityChecker\Admin;
use DragonPhpCompatibilityChecker\Findings_Store;

defined( 'ABSPATH' ) || exit;

$dragonphpcompatibilitychecker_rules = Admin::group_by_rule(
	Findings_Store::by_rule( $dragonphpcompatibilitychecker_key, 1, Admin::PER_PAGE ),
	(string) ( $dragonphpcompatibilitychecker_data['state']['target'] ?? '' )
);
?>
<?php foreach ( $dragonphpcompatibilitychecker_rules as $dragonphpcompatibilitychecker_rule ) : ?>
	<?php $dragonphpcompatibilitychecker_first = (array) ( $dragonphpcompatibilitychecker_rule['findings'][0] ?? array() ); ?>
	<div class="dragon-finding <?php echo 'break' === $dragonphpcompatibilitychecker_rule['severity'] ? 'dragon-finding--critical' : 'dragon-finding--warning'; ?>" data-group="<?php echo esc_attr( (string) $dragonphpcompatibilitychecker_rule['key'] ); ?>">
		<strong><?php echo esc_html( (string) $dragonphpcompatibilitychecker_rule['title'] ); ?></strong>
		<?php if ( in_array( (string) $dragonphpcompatibilitychecker_rule['rule'], Admin::PER_DETAIL_RULES, true ) && '' !== (string) ( $dragonphpcompatibilitychecker_first['detail'] ?? '' ) ) : ?>
			<code><?php echo esc_html( (string) $dragonphpcompatibilitychecker_first['detail'] ); ?></code>
		<?php endif; ?>
		<?php if ( '' !== (string) ( $dragonphpcompatibilitychecker_first['message'] ?? '' ) ) : ?>
			<p><code><?php echo esc_html( (string) $dragonphpcompatibilitychecker_first['message'] ); ?></code></p>
		<?php endif; ?>
		<?php if ( '' !== (string) $dragonphpcompatibilitychecker_rule['explanation'] ) : ?>
			<p><?php echo esc_html( (string) $dragonphpcompatibilitychecker_rule['explanation'] ); ?></p>
		<?php endif; ?>
		<?php if ( '' !== (string) $dragonphpcompatibilitychecker_rule['fix'] ) : ?>
			<p>
				<?php
				/* translators: %s: how to fix the problem. */
				echo esc_html( sprintf( __( 'Fix: %s', 'dragon-upgrade-breakage-forecast-for-php' ), (string) $dragonphpcompatibilitychecker_rule['fix'] ) );
				?>
			</p>
		<?php endif; ?>
		<?php if ( '' !== (string) $dragonphpcompatibilitychecker_rule['url'] ) : ?>
			<p><a href="<?php echo esc_url( (string) $dragonphpcompatibilitychecker_rule['url'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Read about it in the PHP manual', 'dragon-upgrade-breakage-forecast-for-php' ); ?></a></p>
		<?php endif; ?>
	</div>
<?php endforeach; ?>
<table class="widefat dpcc-findings">
	<thead>
		<tr>
			<th scope="col"><?php esc_html_e( 'File', 'dragon-upgrade-breakage-forecast-for-php' ); ?></th>
			<th scope="col"><?php esc_html_e( 'Line', 'dragon-upgrade-breakage-forecast-for-php' ); ?></th>
			<th scope="col"><?php esc_html_e( 'Problem', 'dragon-upgrade-breakage-forecast-for-php' ); ?></th>
			<th scope="col"><?php esc_html_e( 'Detail', 'dragon-upgrade-breakage-forecast-for-php' ); ?></th>
		</tr>
	</thead>
	<tbody data-findings-for="<?php echo esc_attr( $dragonphpcompatibilitychecker_key ); ?>">
		<?php foreach ( $dragonphpcompatibilitychecker_rules as $dragonphpcompatibilitychecker_rule ) : ?>
			<?php foreach ( (array) $dragonphpcompatibilitychecker_rule['findings'] as $dragonphpcompatibilitychecker_finding ) : ?>
				<tr>
					<td><?php echo esc_html( (string) $dragonphpcompatibilitychecker_finding['file'] ); ?></td>
					<td><?php echo esc_html( (string) $dragonphpcompatibilitychecker_finding['line'] ); ?></td>
					<td><?php echo esc_html( (string) $dragonphpcompatibilitychecker_rule['title'] ); ?></td>
					<td><?php echo esc_html( (string) $dragonphpcompatibilitychecker_finding['detail'] ); ?></td>
				</tr>
			<?php endforeach; ?>
		<?php endforeach; ?>
	</tbody>
</table>
<?php if ( $dragonphpcompatibilitychecker_total > Admin::PER_PAGE ) : ?>
	<button type="button" class="button dpcc-more" data-package="<?php echo esc_attr( $dragonphpcompatibilitychecker_key ); ?>" data-page="2"><?php esc_html_e( 'Show more findings', 'dragon-upgrade-breakage-forecast-for-php' ); ?></button>
<?php endif; ?>
