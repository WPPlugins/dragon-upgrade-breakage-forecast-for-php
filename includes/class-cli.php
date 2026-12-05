<?php
/**
 * WP-CLI commands.
 *
 * @package DragonPhpCompatibilityChecker
 */

namespace DragonPhpCompatibilityChecker;

defined( 'ABSPATH' ) || exit;

/**
 * Checks whether the active plugins and themes will work on a newer PHP version.
 *
 * Exit codes: 0 nothing found that will break (clean, or deprecations only;
 * the Skipped column lists what was not checked), 1 not ready (something
 * will break), 2 the scan failed, was stopped, or nothing was checked.
 */
class CLI {

	/**
	 * Scans every plugin and theme for code that breaks on a newer PHP version.
	 *
	 * ## OPTIONS
	 *
	 * --target=<version>
	 * : PHP version to check against, such as 8.4. Must be above the version the scan checks from.
	 *
	 * [--from=<version>]
	 * : PHP version the site runs, such as 7.4, from 7.0 to 8.5. The scan checks what changes from this version to the target. Default: the version the site's own web requests run, recorded whenever Tools > Upgrade Breakage Forecast for PHP is opened; if it was never opened, the CLI's PHP version, with a warning.
	 *
	 * [--format=<format>]
	 * : Output format of the packages table.
	 * ---
	 * default: table
	 * options:
	 *   - table
	 *   - json
	 *   - csv
	 * ---
	 *
	 * [--include-inactive]
	 * : Also list inactive plugins and themes in the table. They are always scanned.
	 *
	 * ## EXAMPLES
	 *
	 *     wp upgrade-breakage-forecast-for-php scan --target=8.4
	 *     wp upgrade-breakage-forecast-for-php scan --from=7.4 --target=8.3
	 *     wp upgrade-breakage-forecast-for-php scan --target=8.4 --format=json --include-inactive
	 *
	 * @when after_wp_load
	 *
	 * @param array $args       Positional args (unused).
	 * @param array $assoc_args Flags.
	 */
	public function scan( $args, $assoc_args ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- WP-CLI signature.
		\WP_CLI::halt( ( new Cli_Runner() )->scan( (array) $assoc_args ) );
	}

	/**
	 * Prints the result of the last scan without scanning again.
	 *
	 * ## OPTIONS
	 *
	 * [--format=<format>]
	 * : Output format.
	 * ---
	 * default: table
	 * options:
	 *   - table
	 *   - json
	 *   - csv
	 * ---
	 *
	 * [--package=<key>]
	 * : Print the findings of one package instead of the packages: its key from the Key column, such as plugin:akismet, or its name when no other package has that name.
	 *
	 * [--include-inactive]
	 * : Also list inactive plugins and themes in the table.
	 *
	 * ## EXAMPLES
	 *
	 *     wp upgrade-breakage-forecast-for-php report
	 *     wp upgrade-breakage-forecast-for-php report --package=plugin:akismet --format=csv
	 *
	 * @when after_wp_load
	 *
	 * @param array $args       Positional args (unused).
	 * @param array $assoc_args Flags.
	 */
	public function report( $args, $assoc_args ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- WP-CLI signature.
		\WP_CLI::halt( ( new Cli_Runner() )->report( (array) $assoc_args ) );
	}
}
