<?php
/**
 * Fresh reads of options that other requests write.
 *
 * @package DragonPhpCompatibilityChecker
 */

namespace DragonPhpCompatibilityChecker;

defined( 'ABSPATH' ) || exit;

/**
 * WordPress keeps every option it reads, and every option it found missing
 * (notoptions), in the object cache for the rest of the request. The scan
 * state, its index and the site PHP are written by other requests while one
 * runs: a tick from the screen, a Pause from another click, a WP-CLI scan
 * that ticks in one long request. Before such an option is read or written,
 * forget() drops this request's copy, so get_option(), add_option() and
 * update_option() work on the stored row. These options are never
 * autoloaded, so they are not in the alloptions cache.
 */
final class Option_Cache {

	/**
	 * Drops the cached value and the cached absence of an option.
	 *
	 * @param string $name Option name.
	 */
	public static function forget( string $name ): void {
		wp_cache_delete( $name, 'options' );

		$notoptions = wp_cache_get( 'notoptions', 'options' );
		if ( is_array( $notoptions ) && isset( $notoptions[ $name ] ) ) {
			unset( $notoptions[ $name ] );
			wp_cache_set( 'notoptions', $notoptions, 'options' );
		}
	}

	/**
	 * Reads an option from the database rather than this request's cache.
	 *
	 * @param string $name    Option name.
	 * @param mixed  $fallback Value when the option does not exist.
	 * @return mixed
	 */
	public static function fresh( string $name, $fallback = false ) {
		self::forget( $name );

		return get_option( $name, $fallback );
	}
}
