<?php
/**
 * What the WP-CLI commands do.
 *
 * @package DragonPhpCompatibilityChecker
 */

namespace DragonPhpCompatibilityChecker;

defined( 'ABSPATH' ) || exit;

/**
 * Runs the scan and report commands and returns their exit codes. Kept out of
 * the command class, because WP-CLI publishes every public method of that
 * class as a subcommand.
 *
 * Exit codes: 0 nothing found that will break (clean, or deprecations only;
 * the Skipped column lists files not checked), 1 not ready (something will
 * break), 2 the scan failed, was stopped, or nothing was checked.
 */
final class Cli_Runner {

	const EXIT_READY     = 0;
	const EXIT_NOT_READY = 1;
	const EXIT_FAILED    = 2;
	const FORMATS        = array( 'table', 'json', 'csv' );
	const PER_PAGE       = 100;

	/**
	 * Runs a scan, prints the result and returns the exit code.
	 *
	 * @param array      $assoc    Command flags.
	 * @param array|null $packages Package records, or null to scan every plugin and theme.
	 * @return int Exit code.
	 */
	public function scan( array $assoc, ?array $packages = null ): int {
		$format = $this->format( $assoc );
		if ( null === $format ) {
			return $this->fail( 'Unknown format. Use table, json or csv.' );
		}

		$from = $this->from( $assoc );
		if ( null === $from ) {
			return $this->fail( 'Use --from=<version> with a PHP version from ' . Scan_Job::FROM_MIN . ' to ' . Scan_Job::FROM_MAX . ', such as 7.4.' );
		}

		$target  = isset( $assoc['target'] ) && is_string( $assoc['target'] ) ? $assoc['target'] : '';
		$allowed = Scan_Job::targets_for( $from );
		if ( ! in_array( $target, $allowed, true ) ) {
			return $this->fail(
				sprintf(
					'Choose a --target above the PHP version the scan checks from (%s). Available: %s.',
					$from,
					array() === $allowed ? 'none' : implode( ', ', $allowed )
				)
			);
		}

		$state = Scan_Job::start( $target, 'cli', $packages, $from );
		if ( $state instanceof \WP_Error ) {
			return $this->fail( $state->get_error_message() );
		}

		$verbose  = 'table' === $format;
		$named    = 0;
		$last     = '';
		$announce = static function ( Scan_State $current ) use ( &$named, &$last, $verbose ): void {
			if ( ! $verbose ) {
				return;
			}
			$progress = $current->progress();
			$total    = (int) $progress['packages_total'];
			$at       = null === $progress['package_number'] ? $total + 1 : (int) $progress['package_number'];
			$records  = $current->packages();
			// One tick can finish several small packages, so each one finished is named.
			while ( $named < $at - 1 ) {
				++$named;
				\WP_CLI::log( sprintf( 'Checked %s (package %d of %d)', (string) ( $records[ $named - 1 ]['name'] ?? '' ), $named, $total ) );
			}
			$line = self::progress_line( $progress );
			if ( '' !== $line && $line !== $last ) {
				\WP_CLI::log( $line );
				$last = $line;
			}
		};
		$announce( $state );

		$final = Scan_Job::run_to_completion( $announce );
		if ( null === $final ) {
			return $this->fail( 'The scan result could not be read.' );
		}

		return $this->print_result( $final, $format, ! empty( $assoc['include-inactive'] ), $verbose );
	}

	/**
	 * The progress line for the package being handled: its own files done in
	 * this pass and its place in the scan, never the site's totals.
	 *
	 * @param array $progress Progress from Scan_State::progress().
	 * @return string Empty when no package is being handled.
	 */
	public static function progress_line( array $progress ): string {
		$name = (string) ( $progress['current_package'] ?? '' );
		if ( '' === $name ) {
			return '';
		}
		$place = sprintf( '(package %d of %d)', (int) ( $progress['package_number'] ?? 0 ), (int) ( $progress['packages_total'] ?? 0 ) );
		$count = $progress['package_file_count'] ?? null;
		if ( null === $count ) {
			return sprintf( 'Reading %s %s', $name, $place );
		}

		return sprintf(
			'%s %s: %s of %s %s %s',
			'index' === ( $progress['phase'] ?? '' ) ? 'Reading' : 'Checking',
			$name,
			number_format( (int) ( $progress['package_files_done'] ?? 0 ) ),
			number_format( (int) $count ),
			1 === (int) $count ? 'file' : 'files',
			$place
		);
	}

	/**
	 * Prints the last result and returns the exit code.
	 *
	 * @param array $assoc Command flags.
	 * @return int Exit code.
	 */
	public function report( array $assoc ): int {
		$format = $this->format( $assoc );
		if ( null === $format ) {
			return $this->fail( 'Unknown format. Use table, json or csv.' );
		}

		$state = Scan_State::load();
		if ( null === $state ) {
			return $this->fail( 'There is no scan result yet. Run: wp upgrade-breakage-forecast-for-php scan --target=<version>' );
		}

		if ( isset( $assoc['package'] ) ) {
			return $this->print_findings( $state, (string) $assoc['package'], $format );
		}

		return $this->print_result( $state, $format, ! empty( $assoc['include-inactive'] ), 'table' === $format );
	}

	/**
	 * The PHP version the scan checks from: --from when given, else the site
	 * PHP recorded by a web request, else the CLI's own PHP with a warning.
	 *
	 * @param array $assoc Command flags.
	 * @return string|null Major.minor; null when --from is not a valid version.
	 */
	private function from( array $assoc ): ?string {
		if ( isset( $assoc['from'] ) ) {
			$from = is_string( $assoc['from'] ) ? trim( $assoc['from'] ) : '';
			return Scan_Job::valid_from( $from ) ? $from : null;
		}

		$recorded = Scan_Job::recorded_site_php();
		if ( null !== $recorded ) {
			return $recorded;
		}

		\WP_CLI::warning( "The site's PHP version is not known yet; open Tools > Upgrade Breakage Forecast for PHP once, or pass --from. Checking from the CLI's PHP " . Scan_Job::current_php() . '.' );
		return Scan_Job::current_php();
	}

	/**
	 * Validated output format.
	 *
	 * @param array $assoc Command flags.
	 * @return string|null Null when unknown.
	 */
	private function format( array $assoc ): ?string {
		$format = isset( $assoc['format'] ) ? $assoc['format'] : 'table';

		return is_string( $format ) && in_array( $format, self::FORMATS, true ) ? $format : null;
	}

	/**
	 * Reports an error without halting (the command method halts) and returns the failure code.
	 *
	 * @param string $message Message.
	 * @return int
	 */
	private function fail( string $message ): int {
		\WP_CLI::error( $message, false );

		return self::EXIT_FAILED;
	}

	/**
	 * Prints the verdict and the packages table for a state; returns its exit code.
	 *
	 * @param Scan_State $state            Scan state.
	 * @param string     $format           Output format.
	 * @param bool       $include_inactive Whether inactive packages are listed.
	 * @param bool       $headline         Whether to print the verdict lines (table output only).
	 * @return int Exit code.
	 */
	private function print_result( Scan_State $state, string $format, bool $include_inactive, bool $headline ): int {
		if ( 'done' !== $state->status() ) {
			$message = '' !== $state->error() ? $state->error() : 'The scan did not finish (status: ' . $state->status() . ').';
			return $this->fail( $message );
		}

		$site = Verdicts::site( $state );
		if ( $headline ) {
			\WP_CLI::line( $site['headline'] );
			\WP_CLI::line( $site['detail'] );
			foreach ( $site['notes'] ?? array() as $note ) {
				\WP_CLI::line( $note );
			}
			\WP_CLI::line( sprintf( 'Checked the changes from PHP %s to %s.', $state->current_php(), $state->target() ) );
		}

		$items = array();
		foreach ( $state->packages() as $record ) {
			if ( empty( $record['active'] ) && ! $include_inactive ) {
				continue;
			}
			$items[] = $this->row( $record );
		}

		\WP_CLI\Utils\format_items( $format, $items, array( 'Package', 'Key', 'Type', 'Active', 'Verdict', 'Breaks', 'Deprecations', 'Files', 'Skipped', 'Update' ) );

		return $this->exit_code( $site['verdict'] );
	}

	/**
	 * One table row for a package record.
	 *
	 * @param array $record Package record.
	 * @return array
	 */
	private function row( array $record ): array {
		$update = 'unknown';
		$needs  = (string) ( $record['update_requires_php'] ?? '' );
		if ( true === ( $record['update_available'] ?? null ) ) {
			$update = 'yes' . ( ! empty( $record['new_version'] ) ? ' (' . $record['new_version'] . ')' : '' );
		} elseif ( '' !== $needs ) {
			// Core lists the update but will not install it on the site's PHP.
			$update = 'no (' . ( ! empty( $record['new_version'] ) ? $record['new_version'] . ' ' : '' ) . 'needs PHP ' . $needs . ')';
		} elseif ( false === ( $record['update_available'] ?? null ) ) {
			$update = 'no';
		}

		$verdict = isset( $record['verdict'] ) && is_string( $record['verdict'] ) ? Verdicts::label( $record['verdict'] ) : 'Not checked';
		$skips   = is_array( $record['skipped'] ?? null ) ? $record['skipped'] : array();
		$whole   = isset( $skips[''] ) && is_string( $skips[''] );
		// A package given up on as a whole has no file count to report.
		$skipped = $whole ? 'whole package (' . $skips[''] . ')' : Verdicts::not_checked( $skips );
		// Files checked, the number the screen shows: every file not skipped.
		$files = $whole || null === ( $record['file_count'] ?? null ) ? 0 : max( 0, (int) $record['file_count'] - count( $skips ) );

		return array(
			'Package'      => (string) ( $record['name'] ?? '' ),
			'Key'          => (string) ( $record['key'] ?? '' ),
			'Type'         => (string) ( $record['type'] ?? '' ),
			'Active'       => empty( $record['active'] ) ? 'no' : 'yes',
			'Verdict'      => $verdict,
			'Breaks'       => (int) ( $record['breaks'] ?? 0 ),
			'Deprecations' => (int) ( $record['deprecated'] ?? 0 ),
			'Files'        => $files,
			'Skipped'      => $skipped,
			'Update'       => $update,
		);
	}

	/**
	 * Prints one package's findings.
	 *
	 * @param Scan_State $state  Scan state.
	 * @param string     $asked  Package key, or a name only one package has.
	 * @param string     $format Output format.
	 * @return int Exit code.
	 */
	private function print_findings( Scan_State $state, string $asked, string $format ): int {
		$key   = '';
		$named = array();
		foreach ( $state->packages() as $record ) {
			if ( ! isset( $record['key'] ) ) {
				continue;
			}
			if ( (string) $record['key'] === $asked ) {
				$key = $asked;
				break;
			}
			if ( 0 === strcasecmp( (string) ( $record['name'] ?? '' ), $asked ) ) {
				$named[] = (string) $record['key'];
			}
		}
		if ( '' === $key && count( $named ) > 1 ) {
			return $this->fail( sprintf( 'More than one package is named %s: %s. Pass its key with --package.', $asked, implode( ', ', $named ) ) );
		}
		if ( '' === $key && 1 === count( $named ) ) {
			$key = $named[0];
		}
		if ( '' === $key ) {
			return $this->fail( sprintf( 'No package with the key or name %s in the last scan. The Key column of wp upgrade-breakage-forecast-for-php report lists the keys.', $asked ) );
		}

		$items = array();
		$page  = 1;
		do {
			$rows = Findings_Store::by_rule( $key, $page, self::PER_PAGE );
			foreach ( $rows as $row ) {
				$rule      = (string) ( $row['rule'] ?? '' );
				$detail    = (string) ( $row['detail'] ?? '' );
				$version   = (string) ( $row['php_version'] ?? '' );
				$described = Explanations::describe( $rule, $detail, $version, $state->target() );
				$message   = (string) ( $described['message'] ?? '' );
				$items[]   = array(
					'File'     => (string) ( $row['file'] ?? '' ),
					'Line'     => (int) ( $row['line'] ?? 0 ),
					'Rule'     => $rule,
					'Severity' => (string) ( $row['severity'] ?? '' ),
					'Version'  => $version,
					'Detail'   => $detail,
					'Message'  => $message,
				);
			}
			++$page;
			$more = count( $rows ) >= self::PER_PAGE;
		} while ( $more && $page < 10000 );

		\WP_CLI\Utils\format_items( $format, $items, array( 'File', 'Line', 'Rule', 'Severity', 'Version', 'Detail', 'Message' ) );

		return self::EXIT_READY;
	}

	/**
	 * Exit code for a site verdict.
	 *
	 * @param string $verdict Site verdict.
	 * @return int
	 */
	private function exit_code( string $verdict ): int {
		if ( Verdicts::BREAK === $verdict ) {
			return self::EXIT_NOT_READY;
		}
		if ( in_array( $verdict, array( Verdicts::CLEAN, Verdicts::CLEAN_PARTIAL, Verdicts::DEPRECATED, Verdicts::DEPRECATED_PARTIAL ), true ) ) {
			return self::EXIT_READY;
		}

		return self::EXIT_FAILED;
	}
}
