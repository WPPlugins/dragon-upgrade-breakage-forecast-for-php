<?php
/**
 * Plugin Name: Dragon Upgrade Breakage Forecast for PHP
 * Description: Check your plugins and themes for code that breaks on PHP 8.1 to 8.6 before you upgrade. Precise, local, no account.
 * Version: 1.1.0
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Author: Dragon Core
 * Author URI: https://dragoncore.ltd
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: dragon-upgrade-breakage-forecast-for-php
 * Domain Path: /languages
 *
 * @package DragonPhpCompatibilityChecker
 */

namespace DragonPhpCompatibilityChecker;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'DRAGONPHPCOMPATIBILITYCHECKER_VERSION', '1.1.0' );
define( 'DRAGONPHPCOMPATIBILITYCHECKER_PLUGIN_FILE', __FILE__ );
define( 'DRAGONPHPCOMPATIBILITYCHECKER_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'DRAGONPHPCOMPATIBILITYCHECKER_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'DRAGONPHPCOMPATIBILITYCHECKER_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

// Engine core.
require_once DRAGONPHPCOMPATIBILITYCHECKER_PLUGIN_DIR . 'includes/engine/class-token.php';
require_once DRAGONPHPCOMPATIBILITYCHECKER_PLUGIN_DIR . 'includes/engine/class-token-stream.php';
require_once DRAGONPHPCOMPATIBILITYCHECKER_PLUGIN_DIR . 'includes/engine/class-name-resolver.php';
require_once DRAGONPHPCOMPATIBILITYCHECKER_PLUGIN_DIR . 'includes/engine/class-scope-tracker.php';
require_once DRAGONPHPCOMPATIBILITYCHECKER_PLUGIN_DIR . 'includes/engine/class-guard-detector.php';
require_once DRAGONPHPCOMPATIBILITYCHECKER_PLUGIN_DIR . 'includes/engine/class-package-index.php';
require_once DRAGONPHPCOMPATIBILITYCHECKER_PLUGIN_DIR . 'includes/engine/class-finding.php';
require_once DRAGONPHPCOMPATIBILITYCHECKER_PLUGIN_DIR . 'includes/engine/class-context.php';
require_once DRAGONPHPCOMPATIBILITYCHECKER_PLUGIN_DIR . 'includes/engine/class-rule.php';
require_once DRAGONPHPCOMPATIBILITYCHECKER_PLUGIN_DIR . 'includes/engine/class-rule-tables.php';
require_once DRAGONPHPCOMPATIBILITYCHECKER_PLUGIN_DIR . 'includes/engine/class-rule-registry.php';
require_once DRAGONPHPCOMPATIBILITYCHECKER_PLUGIN_DIR . 'includes/engine/class-file-scanner.php';
require_once DRAGONPHPCOMPATIBILITYCHECKER_PLUGIN_DIR . 'includes/engine/class-php-messages.php';

// Engine rules. Each abstract base sits in the same file as its subclasses.
require_once DRAGONPHPCOMPATIBILITYCHECKER_PLUGIN_DIR . 'includes/engine/rules/class-arity-rule.php';
require_once DRAGONPHPCOMPATIBILITYCHECKER_PLUGIN_DIR . 'includes/engine/rules/class-call-shape-rules.php';
require_once DRAGONPHPCOMPATIBILITYCHECKER_PLUGIN_DIR . 'includes/engine/rules/class-class-contract-rules.php';
require_once DRAGONPHPCOMPATIBILITYCHECKER_PLUGIN_DIR . 'includes/engine/rules/class-constant-rule.php';
require_once DRAGONPHPCOMPATIBILITYCHECKER_PLUGIN_DIR . 'includes/engine/rules/class-declaration-rules.php';
require_once DRAGONPHPCOMPATIBILITYCHECKER_PLUGIN_DIR . 'includes/engine/rules/class-function-call-rule.php';
require_once DRAGONPHPCOMPATIBILITYCHECKER_PLUGIN_DIR . 'includes/engine/rules/class-signature-rules.php';
require_once DRAGONPHPCOMPATIBILITYCHECKER_PLUGIN_DIR . 'includes/engine/rules/class-token-pattern-rules.php';

// Plugin.
require_once DRAGONPHPCOMPATIBILITYCHECKER_PLUGIN_DIR . 'includes/class-paths.php';
require_once DRAGONPHPCOMPATIBILITYCHECKER_PLUGIN_DIR . 'includes/class-package-finder.php';
require_once DRAGONPHPCOMPATIBILITYCHECKER_PLUGIN_DIR . 'includes/class-file-lister.php';
require_once DRAGONPHPCOMPATIBILITYCHECKER_PLUGIN_DIR . 'includes/class-update-info.php';
require_once DRAGONPHPCOMPATIBILITYCHECKER_PLUGIN_DIR . 'includes/class-option-cache.php';
require_once DRAGONPHPCOMPATIBILITYCHECKER_PLUGIN_DIR . 'includes/class-scan-state.php';
require_once DRAGONPHPCOMPATIBILITYCHECKER_PLUGIN_DIR . 'includes/class-lock.php';
require_once DRAGONPHPCOMPATIBILITYCHECKER_PLUGIN_DIR . 'includes/class-findings-store.php';
require_once DRAGONPHPCOMPATIBILITYCHECKER_PLUGIN_DIR . 'includes/class-installer.php';
require_once DRAGONPHPCOMPATIBILITYCHECKER_PLUGIN_DIR . 'includes/class-scan-job.php';
require_once DRAGONPHPCOMPATIBILITYCHECKER_PLUGIN_DIR . 'includes/class-verdicts.php';
require_once DRAGONPHPCOMPATIBILITYCHECKER_PLUGIN_DIR . 'includes/class-explanations.php';
require_once DRAGONPHPCOMPATIBILITYCHECKER_PLUGIN_DIR . 'includes/class-admin.php';
require_once DRAGONPHPCOMPATIBILITYCHECKER_PLUGIN_DIR . 'includes/class-cli-runner.php';
require_once DRAGONPHPCOMPATIBILITYCHECKER_PLUGIN_DIR . 'includes/class-cli.php';
require_once DRAGONPHPCOMPATIBILITYCHECKER_PLUGIN_DIR . 'includes/class-site-health.php';
require_once DRAGONPHPCOMPATIBILITYCHECKER_PLUGIN_DIR . 'includes/class-review-prompt.php';
require_once DRAGONPHPCOMPATIBILITYCHECKER_PLUGIN_DIR . 'includes/class-plugin.php';

/**
 * Activation: creates the findings table and records the versions.
 */
function dragonphpcompatibilitychecker_activate(): void {
	Installer::activate();
}
register_activation_hook( __FILE__, __NAMESPACE__ . '\dragonphpcompatibilitychecker_activate' );

/**
 * Boot.
 */
function dragonphpcompatibilitychecker_init(): void {
	Plugin::instance();
}
add_action( 'plugins_loaded', __NAMESPACE__ . '\dragonphpcompatibilitychecker_init' );
