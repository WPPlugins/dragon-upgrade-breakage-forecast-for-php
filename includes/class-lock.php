<?php
/**
 * Tick lock.
 *
 * @package DragonPhpCompatibilityChecker
 */

namespace DragonPhpCompatibilityChecker;

defined( 'ABSPATH' ) || exit;

/**
 * Keeps two requests from running a scan tick, or changing the scan's status,
 * at once. The lock is a row in the options table holding the Unix time it
 * was taken; a lock older than STALE seconds is taken over.
 *
 * Every step is one SQL statement on the row, never get_option() or
 * add_option(): those answer from the request's option cache, which keeps
 * showing a lock another request has released, and add_option() writes with
 * ON DUPLICATE KEY UPDATE, so two requests could both "add" it. INSERT IGNORE
 * adds the row only when no row has the name; a takeover is an UPDATE that
 * matches only the value read, so of two requests taking over the same stale
 * lock one changes the row and the other changes nothing. The value works as
 * the holder's token: release() deletes the row only while it still holds the
 * value this request wrote. After each write the option's cache entry is
 * dropped, so nothing stale lingers for get_option() callers.
 */
final class Lock {

	const OPTION = 'dragonphpcompatibilitychecker_lock';
	const STALE  = 600;

	/**
	 * The value this request wrote when it took the lock, or null.
	 *
	 * @var string|null
	 */
	private static $held = null;

	/**
	 * Tries to take the lock.
	 *
	 * @param int $now Unix time.
	 * @return bool Whether the caller now holds it.
	 */
	public static function acquire( int $now ): bool {
		global $wpdb;

		$value = (string) $now;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- An atomic lock: the option cache must not answer.
		$inserted = $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO %i (option_name, option_value, autoload) VALUES (%s, %s, 'no')", $wpdb->options, self::OPTION, $value ) );
		Option_Cache::forget( self::OPTION );
		if ( 1 === $inserted ) {
			self::$held = $value;
			return true;
		}

		$stored = self::stored();
		if ( null === $stored ) {
			// Released between the two statements: the caller tries again later.
			return false;
		}
		$since = self::parse( $stored );
		if ( null !== $since && $now - $since <= self::STALE ) {
			return false;
		}

		// A stale or unreadable lock, taken over only while it still holds the value read above.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- An atomic lock: the option cache must not answer.
		$taken = $wpdb->query( $wpdb->prepare( 'UPDATE %i SET option_value = %s WHERE option_name = %s AND option_value = %s', $wpdb->options, $value, self::OPTION, $stored ) );
		Option_Cache::forget( self::OPTION );
		if ( 1 === $taken ) {
			self::$held = $value;
			return true;
		}

		return false;
	}

	/**
	 * Releases the lock this request holds. A lock another request took over
	 * after STALE is left alone.
	 */
	public static function release(): void {
		global $wpdb;

		if ( null === self::$held ) {
			return;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- An atomic lock: the option cache must not answer.
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE option_name = %s AND option_value = %s', $wpdb->options, self::OPTION, self::$held ) );
		self::$held = null;
		Option_Cache::forget( self::OPTION );
	}

	/**
	 * The stored lock value.
	 *
	 * @return string|null Null when no lock row exists.
	 */
	private static function stored(): ?string {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- An atomic lock: the option cache must not answer.
		$stored = $wpdb->get_var( $wpdb->prepare( 'SELECT option_value FROM %i WHERE option_name = %s LIMIT 1', $wpdb->options, self::OPTION ) );

		return null === $stored ? null : (string) $stored;
	}

	/**
	 * A stored lock value as a Unix time.
	 *
	 * @param string $stored Stored value.
	 * @return int|null Null unless it is a whole number.
	 */
	private static function parse( string $stored ): ?int {
		return 1 === preg_match( '/^[0-9]{1,19}$/D', $stored ) ? (int) $stored : null;
	}
}
