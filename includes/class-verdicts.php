<?php
/**
 * Plain-language verdicts: per package, for the site, and what to do first.
 *
 * @package DragonPhpCompatibilityChecker
 */

namespace DragonPhpCompatibilityChecker;

defined( 'ABSPATH' ) || exit;

/**
 * Turns finding counts into verdicts and the wording shown for them.
 */
final class Verdicts {

	const BREAK              = 'break';
	const DEPRECATED         = 'deprecated';
	const DEPRECATED_PARTIAL = 'deprecated_partial';
	const CLEAN              = 'clean';
	const CLEAN_PARTIAL      = 'clean_partial';
	const UNCHECKED          = 'unchecked';
	const NOT_FINISHED       = 'not_finished';

	/**
	 * Package verdicts a finished package can carry.
	 */
	const FINISHED = array( self::BREAK, self::DEPRECATED, self::DEPRECATED_PARTIAL, self::CLEAN, self::CLEAN_PARTIAL );

	/**
	 * Verdict for one package. A package with no PHP files has nothing to
	 * check and is clean; one whose files were all skipped is unchecked.
	 * Findings outrank skipped files, and the partial forms say that some
	 * files were not checked.
	 *
	 * @param int $breaks        Findings that will break.
	 * @param int $deprecated    Deprecation findings.
	 * @param int $files_checked Files that were read and scanned.
	 * @param int $files_skipped Files that could not be checked.
	 * @return string One of the verdict constants.
	 */
	public static function package( int $breaks, int $deprecated, int $files_checked, int $files_skipped ): string {
		if ( $breaks > 0 ) {
			return self::BREAK;
		}
		if ( $deprecated > 0 ) {
			return $files_skipped > 0 ? self::DEPRECATED_PARTIAL : self::DEPRECATED;
		}
		if ( 0 === $files_checked && $files_skipped > 0 ) {
			return self::UNCHECKED;
		}
		if ( $files_skipped > 0 ) {
			return self::CLEAN_PARTIAL;
		}
		return self::CLEAN;
	}

	/**
	 * Files that could not be checked among a package's skipped files.
	 * Composer's generated platform_check.php (reason 'generated') does not
	 * count: it only compares the PHP version, so skipping it hides nothing.
	 *
	 * @param array $skipped Skipped files, path => reason.
	 * @return int
	 */
	public static function not_checked( array $skipped ): int {
		return count( $skipped ) - count( array_keys( $skipped, 'generated', true ) );
	}

	/**
	 * Verdict for the site, over active packages only.
	 *
	 * Code that will break is reported whatever the scan status. Otherwise a
	 * scan that did not finish (cancelled, failed, still running or paused)
	 * is NOT_FINISHED, never ready. A finished scan is UNCHECKED when no file
	 * of an active package was checked although some could not be, and
	 * partial (CLEAN_PARTIAL or DEPRECATED_PARTIAL) when files could not be
	 * checked or an active package has no finished verdict (given up as a
	 * whole, every file skipped, or never reached); those packages are named
	 * in the detail. A package with no PHP files counts as checked.
	 *
	 * The detail is one line; notes (finished verdicts only) are further
	 * full sentences shown after it: the files not checked when plugins or
	 * themes were not checked either, how many files need more memory, and
	 * the network cap.
	 *
	 * @param Scan_State $state Scan state.
	 * @return array{verdict:string, headline:string, detail:string, skipped:int, notes?:string[], unchecked_packages?:int}
	 */
	public static function site( Scan_State $state ): array {
		$target      = $state->target();
		$active      = 0;
		$finished    = 0;
		$with_breaks = 0;
		$with_depr   = 0;
		$checked     = 0;
		$skipped     = 0;
		$memory      = 0;
		$unchecked   = array();

		foreach ( $state->packages() as $record ) {
			if ( empty( $record['active'] ) ) {
				continue;
			}
			++$active;
			$breaks  = (int) ( $record['breaks'] ?? 0 );
			$depr    = (int) ( $record['deprecated'] ?? 0 );
			$skips   = is_array( $record['skipped'] ?? null ) ? $record['skipped'] : array();
			$whole   = isset( $skips[''] );
			$verdict = $record['verdict'] ?? null;

			if ( ! $whole ) {
				$skipped += self::not_checked( $skips );
				$memory  += count( array_keys( $skips, 'memory', true ) );
				if ( null !== ( $record['file_count'] ?? null ) ) {
					$checked += max( 0, (int) $record['file_count'] - count( $skips ) );
				}
			}
			if ( $breaks > 0 ) {
				++$with_breaks;
			} elseif ( $depr > 0 ) {
				++$with_depr;
			}
			if ( in_array( $verdict, self::FINISHED, true ) ) {
				++$finished;
			} else {
				$unchecked[] = (string) ( $record['name'] ?? $record['key'] ?? '' );
			}
		}

		if ( 0 === $active ) {
			return array(
				'verdict'  => self::UNCHECKED,
				'headline' => __( 'Nothing was checked', 'dragon-upgrade-breakage-forecast-for-php' ),
				'detail'   => __( 'There are no active plugins or themes to check', 'dragon-upgrade-breakage-forecast-for-php' ),
				'skipped'  => 0,
			);
		}

		if ( $with_breaks > 0 ) {
			return array(
				'verdict'  => self::BREAK,
				/* translators: %s: PHP version */
				'headline' => sprintf( __( 'Not ready for PHP %s', 'dragon-upgrade-breakage-forecast-for-php' ), $target ),
				'detail'   => sprintf(
					/* translators: %s: number of active plugins or themes */
					_n( '%s active plugin or theme will break', '%s active plugins or themes will break', $with_breaks, 'dragon-upgrade-breakage-forecast-for-php' ),
					number_format_i18n( $with_breaks )
				),
				'skipped'  => $skipped,
			);
		}

		if ( 'done' !== $state->status() ) {
			return array(
				'verdict'  => self::NOT_FINISHED,
				'headline' => sprintf(
					/* translators: 1: number of active plugins and themes checked, 2: number of active plugins and themes */
					_n( 'Scan not finished: %1$s of %2$s active plugin or theme checked', 'Scan not finished: %1$s of %2$s active plugins and themes checked', $active, 'dragon-upgrade-breakage-forecast-for-php' ),
					number_format_i18n( $finished ),
					number_format_i18n( $active )
				),
				'detail'   => __( 'Scan again to check every active plugin and theme', 'dragon-upgrade-breakage-forecast-for-php' ),
				'skipped'  => $skipped,
			);
		}

		// Active packages with no PHP files leave nothing to check; that is not
		// "nothing checked" unless files were skipped or a package was not checked.
		if ( 0 === $checked && ( $skipped > 0 || array() !== $unchecked ) ) {
			return array(
				'verdict'  => self::UNCHECKED,
				'headline' => __( 'Nothing was checked', 'dragon-upgrade-breakage-forecast-for-php' ),
				'detail'   => __( 'No file of the active plugins and themes could be checked', 'dragon-upgrade-breakage-forecast-for-php' ),
				'skipped'  => $skipped,
			);
		}

		$partial = $skipped > 0 || array() !== $unchecked;
		if ( $with_depr > 0 ) {
			$verdict = $partial ? self::DEPRECATED_PARTIAL : self::DEPRECATED;
		} else {
			$verdict = $partial ? self::CLEAN_PARTIAL : self::CLEAN;
		}

		$notes = array();
		if ( array() !== $unchecked ) {
			$detail = sprintf(
				/* translators: 1: number of plugins or themes, 2: their names, as a list */
				_n( '%1$s plugin or theme was not checked: %2$s', '%1$s plugins or themes were not checked: %2$s', count( $unchecked ), 'dragon-upgrade-breakage-forecast-for-php' ),
				number_format_i18n( count( $unchecked ) ),
				implode( wp_get_list_item_separator(), $unchecked )
			);
			if ( $skipped > 0 ) {
				$notes[] = sprintf(
					/* translators: %s: number of files */
					_n( '%s file could not be checked.', '%s files could not be checked.', $skipped, 'dragon-upgrade-breakage-forecast-for-php' ),
					number_format_i18n( $skipped )
				);
			}
		} elseif ( $skipped > 0 ) {
			$detail = sprintf(
				/* translators: %s: number of files */
				_n( '%s file could not be checked', '%s files could not be checked', $skipped, 'dragon-upgrade-breakage-forecast-for-php' ),
				number_format_i18n( $skipped )
			);
		} elseif ( $with_depr > 0 ) {
			$detail = sprintf(
				/* translators: %s: number of active plugins or themes */
				_n( '%s active plugin or theme has deprecation notices', '%s active plugins or themes have deprecation notices', $with_depr, 'dragon-upgrade-breakage-forecast-for-php' ),
				number_format_i18n( $with_depr )
			);
		} else {
			$detail = __( 'Every active plugin and theme was checked', 'dragon-upgrade-breakage-forecast-for-php' );
		}

		if ( $memory > 0 ) {
			$notes[] = sprintf(
				/* translators: %s: number of files */
				_n( '%s file needs more memory: raising memory_limit to 256M lets the checker read it.', '%s files need more memory: raising memory_limit to 256M lets the checker read them.', $memory, 'dragon-upgrade-breakage-forecast-for-php' ),
				number_format_i18n( $memory )
			);
		}

		if ( Package_Finder::sites_capped() ) {
			$notes[] = sprintf(
				/* translators: %s: number of sites */
				_n( 'Only the first %s site of the network was read to find which plugins and themes are active.', 'Only the first %s sites of the network were read to find which plugins and themes are active.', Package_Finder::MAX_SITES, 'dragon-upgrade-breakage-forecast-for-php' ),
				number_format_i18n( Package_Finder::MAX_SITES )
			);
		}

		return array(
			'verdict'            => $verdict,
			'headline'           => self::site_headline( $verdict, $target ),
			'detail'             => $detail,
			'notes'              => $notes,
			'skipped'            => $skipped,
			'unchecked_packages' => count( $unchecked ),
		);
	}

	/**
	 * Headline for a site verdict.
	 *
	 * @param string $verdict Site verdict constant.
	 * @param string $target  Target PHP version.
	 * @return string
	 */
	public static function site_headline( string $verdict, string $target ): string {
		switch ( $verdict ) {
			case self::BREAK:
				/* translators: %s: PHP version */
				return sprintf( __( 'Not ready for PHP %s', 'dragon-upgrade-breakage-forecast-for-php' ), $target );
			case self::DEPRECATED:
				/* translators: %s: PHP version */
				return sprintf( __( 'Ready for PHP %s, with deprecation notices to clean up', 'dragon-upgrade-breakage-forecast-for-php' ), $target );
			case self::DEPRECATED_PARTIAL:
				/* translators: %s: PHP version */
				return sprintf( __( 'Nothing found that will break on PHP %s; deprecation notices to clean up', 'dragon-upgrade-breakage-forecast-for-php' ), $target );
			case self::CLEAN_PARTIAL:
				/* translators: %s: PHP version */
				return sprintf( __( 'Nothing found that will break on PHP %s', 'dragon-upgrade-breakage-forecast-for-php' ), $target );
			case self::CLEAN:
				/* translators: %s: PHP version */
				return sprintf( __( 'Ready for PHP %s', 'dragon-upgrade-breakage-forecast-for-php' ), $target );
		}
		return __( 'Nothing was checked', 'dragon-upgrade-breakage-forecast-for-php' );
	}

	/**
	 * Packages with breaks, worst first: active ones, then inactive ones.
	 *
	 * @param Scan_State $state Scan state.
	 * @return array<int, array{package:array, step:string, inactive:bool}>
	 */
	public static function what_to_do_first( Scan_State $state ): array {
		$active   = array();
		$inactive = array();
		foreach ( $state->packages() as $record ) {
			if ( (int) ( $record['breaks'] ?? 0 ) <= 0 ) {
				continue;
			}
			if ( empty( $record['active'] ) ) {
				$inactive[] = $record;
			} else {
				$active[] = $record;
			}
		}

		$sort = static function ( array $a, array $b ): int {
			$by_breaks = (int) $b['breaks'] <=> (int) $a['breaks'];
			if ( 0 !== $by_breaks ) {
				return $by_breaks;
			}
			return strcasecmp( (string) ( $a['name'] ?? '' ), (string) ( $b['name'] ?? '' ) );
		};
		usort( $active, $sort );
		usort( $inactive, $sort );

		$out = array();
		foreach ( $active as $record ) {
			$out[] = array(
				'package'  => $record,
				'step'     => self::step_for( $record, $state->target() ),
				'inactive' => false,
			);
		}
		foreach ( $inactive as $record ) {
			$out[] = array(
				'package'  => $record,
				'step'     => self::step_for( $record, $state->target() ),
				'inactive' => true,
			);
		}
		return $out;
	}

	/**
	 * Next step for one package record.
	 *
	 * @param array $record Package record.
	 * @param string $target PHP version the scan checked for.
	 * @return string 'update', 'update_after_switch', 'update_needs_php', 'custom' or 'contact'.
	 */
	private static function step_for( array $record, string $target = '' ): string {
		if ( true === ( $record['update_available'] ?? null ) ) {
			return 'update';
		}
		$needs = (string) ( $record['update_requires_php'] ?? '' );
		if ( '' !== $needs ) {
			// The update installs once the site runs the PHP this scan checked for.
			$needs_minor = preg_match( '/^([0-9]+\.[0-9]+)/', $needs, $m ) ? $m[1] : $needs;
			return '' !== $target && version_compare( $needs_minor, $target, '<=' ) ? 'update_after_switch' : 'update_needs_php';
		}
		if ( false === ( $record['from_wporg'] ?? null ) ) {
			return 'custom';
		}
		return 'contact';
	}

	/**
	 * Translated pill text for a verdict.
	 *
	 * @param string $verdict         Verdict constant.
	 * @param bool   $whole_unchecked True when a whole active plugin or theme was not checked.
	 * @return string
	 */
	public static function label( string $verdict, bool $whole_unchecked = false ): string {
		if ( $whole_unchecked && in_array( $verdict, array( self::CLEAN_PARTIAL, self::DEPRECATED_PARTIAL ), true ) ) {
			return __( 'Not everything was checked', 'dragon-upgrade-breakage-forecast-for-php' );
		}
		switch ( $verdict ) {
			case self::BREAK:
				return __( 'Will break', 'dragon-upgrade-breakage-forecast-for-php' );
			case self::DEPRECATED:
				return __( 'Deprecations', 'dragon-upgrade-breakage-forecast-for-php' );
			case self::CLEAN:
				return __( 'Ready', 'dragon-upgrade-breakage-forecast-for-php' );
			case self::CLEAN_PARTIAL:
				return __( 'No problems found, some files not checked', 'dragon-upgrade-breakage-forecast-for-php' );
			case self::DEPRECATED_PARTIAL:
				return __( 'Deprecations, some files not checked', 'dragon-upgrade-breakage-forecast-for-php' );
			case self::NOT_FINISHED:
				return __( 'Not finished', 'dragon-upgrade-breakage-forecast-for-php' );
		}
		return __( 'Not checked', 'dragon-upgrade-breakage-forecast-for-php' );
	}

	/**
	 * Dragon UI pill class for a verdict.
	 *
	 * @param string $verdict Verdict constant.
	 * @return string
	 */
	public static function pill_class( string $verdict ): string {
		switch ( $verdict ) {
			case self::BREAK:
				return 'dragon-pill--broken';
			case self::DEPRECATED:
			case self::DEPRECATED_PARTIAL:
				return 'dragon-pill--warning';
			case self::CLEAN:
				return 'dragon-pill--ok';
		}
		return 'dragon-pill--muted';
	}

	/**
	 * Translated next-step text.
	 *
	 * @param string $step 'update', 'custom' or 'contact'.
	 * @return string
	 */
	public static function step_text( string $step ): string {
		switch ( $step ) {
			case 'update':
				return __( 'An update is available: update, then scan again', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'update_after_switch':
				return __( 'Its update needs the newer PHP: update right after you switch, then scan again', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'update_needs_php':
				return __( 'The update needs a newer PHP than this site runs: contact the author with the findings below', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'custom':
				return __( 'Not from WordPress.org: ask whoever maintains it', 'dragon-upgrade-breakage-forecast-for-php' );
		}
		return __( 'Contact the author with the findings below', 'dragon-upgrade-breakage-forecast-for-php' );
	}
}
