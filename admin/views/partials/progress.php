<?php
/**
 * Progress card, shown while a scan runs or is paused. admin.js fills it.
 *
 * @package DragonPhpCompatibilityChecker
 *
 * @var array $dragonphpcompatibilitychecker_data Screen data from Admin::screen_data().
 */

defined( 'ABSPATH' ) || exit;

$dragonphpcompatibilitychecker_running = 'running' === $dragonphpcompatibilitychecker_data['status'];
$dragonphpcompatibilitychecker_paused  = 'paused' === $dragonphpcompatibilitychecker_data['status'];
?>
<div class="dragon-card" id="dpcc-progress" <?php echo $dragonphpcompatibilitychecker_running || $dragonphpcompatibilitychecker_paused ? '' : 'hidden'; ?>>
	<h2><?php esc_html_e( 'Scanning', 'dragon-upgrade-breakage-forecast-for-php' ); ?></h2>
	<div class="dpcc-bar"><div id="dpcc-progress-bar"></div></div>
	<p id="dpcc-progress-text" aria-live="polite"></p>
	<p>
		<button type="button" class="button" id="dpcc-pause" <?php echo $dragonphpcompatibilitychecker_running ? '' : 'hidden'; ?>><?php esc_html_e( 'Pause', 'dragon-upgrade-breakage-forecast-for-php' ); ?></button>
		<button type="button" class="button" id="dpcc-resume" <?php echo $dragonphpcompatibilitychecker_paused ? '' : 'hidden'; ?>><?php esc_html_e( 'Resume', 'dragon-upgrade-breakage-forecast-for-php' ); ?></button>
		<button type="button" class="button" id="dpcc-cancel" <?php echo $dragonphpcompatibilitychecker_running || $dragonphpcompatibilitychecker_paused ? '' : 'hidden'; ?>><?php esc_html_e( 'Cancel', 'dragon-upgrade-breakage-forecast-for-php' ); ?></button>
	</p>
</div>
