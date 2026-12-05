<?php
/**
 * Activation and upgrades.
 *
 * @package DragonPhpCompatibilityChecker
 */

namespace DragonPhpCompatibilityChecker;

defined( 'ABSPATH' ) || exit;

/**
 * Creates the findings table and records the installed versions. No cron.
 *
 * The table is created on activation and, after that, only when a scan
 * starts (Scan_Job::start() calls Findings_Store::ensure_table()). The
 * plugins_loaded check only stamps the versions, so a network-activated
 * plugin does not create a table on each site's first request.
 */
final class Installer {

	const DB_VERSION = '1';

	const DB_VERSION_OPTION = 'dragonphpcompatibilitychecker_db_version';
	const VERSION_OPTION    = 'dragonphpcompatibilitychecker_version';

	/**
	 * Set for ten minutes after a failed install or version stamp, so a
	 * database that refuses it is not asked again on every request.
	 */
	const FAILED_TRANSIENT = 'dragonphpcompatibilitychecker_table_failed';

	/**
	 * Activation routine: creates the table and stamps the versions. Safe to
	 * run repeatedly.
	 */
	public static function activate(): void {
		if ( Findings_Store::ensure_table() ) {
			self::stamp();
		}
	}

	/**
	 * Runs on plugins_loaded: when the stored versions differ from the
	 * running ones, clears the cached table check, so the next scan start
	 * runs dbDelta for any schema change, and stamps the versions. After a
	 * failed stamp it waits ten minutes before it tries again.
	 */
	public static function maybe_upgrade(): void {
		if ( DRAGONPHPCOMPATIBILITYCHECKER_VERSION === get_option( self::VERSION_OPTION, '' )
			&& self::DB_VERSION === get_option( self::DB_VERSION_OPTION, '' ) ) {
			return;
		}

		if ( false !== get_transient( self::FAILED_TRANSIENT ) ) {
			return;
		}

		delete_transient( Findings_Store::TRANSIENT );
		if ( ! self::stamp() ) {
			set_transient( self::FAILED_TRANSIENT, 1, 10 * MINUTE_IN_SECONDS );
		}
	}

	/**
	 * Stamps the versions, reading each stamp back, so a failed step is
	 * retried. A complete stamp clears the failure marker.
	 *
	 * @return bool Whether both stamps are stored.
	 */
	private static function stamp(): bool {
		update_option( self::DB_VERSION_OPTION, self::DB_VERSION );
		update_option( self::VERSION_OPTION, DRAGONPHPCOMPATIBILITYCHECKER_VERSION );

		$complete = self::DB_VERSION === get_option( self::DB_VERSION_OPTION, '' )
			&& DRAGONPHPCOMPATIBILITYCHECKER_VERSION === get_option( self::VERSION_OPTION, '' );
		if ( $complete ) {
			delete_transient( self::FAILED_TRANSIENT );
		}

		return $complete;
	}
}
