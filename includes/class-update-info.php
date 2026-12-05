<?php
/**
 * Update availability read from core's cached update transients.
 *
 * @package DragonPhpCompatibilityChecker
 */

namespace DragonPhpCompatibilityChecker;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads update_plugins / update_themes; makes no requests.
 */
final class Update_Info {
	/**
	 * Update state of a package.
	 *
	 * Core keeps an update in the transient's response list even when it
	 * needs a newer PHP than the site runs, and refuses to install it. Such an
	 * update is not available: update_available is false, new_version names
	 * it and update_requires_php holds the PHP it needs.
	 *
	 * @param array  $package  Package record.
	 * @param string $site_php PHP version the site runs: the full version
	 *                         (8.2.30) when known, else major.minor (8.2);
	 *                         empty when unknown, which makes no claim.
	 * @return array{update_available:?bool, from_wporg:?bool, new_version:?string, update_requires_php:?string}
	 */
	public static function for_package( array $package, string $site_php = '' ): array {
		$none = array(
			'update_available'    => null,
			'from_wporg'          => null,
			'new_version'         => null,
			'update_requires_php' => null,
		);

		$type = isset( $package['type'] ) ? $package['type'] : '';
		if ( 'plugin' === $type ) {
			$id        = isset( $package['basename'] ) ? (string) $package['basename'] : '';
			$transient = get_site_transient( 'update_plugins' );
		} elseif ( 'theme' === $type ) {
			$id        = isset( $package['key'] ) ? (string) preg_replace( '/^theme:/', '', $package['key'] ) : '';
			$transient = get_site_transient( 'update_themes' );
		} else {
			return $none;
		}

		if ( '' === $id || empty( $transient ) ) {
			return $none;
		}

		$transient = (array) $transient;
		$response  = isset( $transient['response'] ) ? (array) $transient['response'] : array();
		$no_update = isset( $transient['no_update'] ) ? (array) $transient['no_update'] : array();

		if ( isset( $response[ $id ] ) ) {
			// Plugin entries are objects, theme entries arrays.
			$entry    = (array) $response[ $id ];
			$version  = isset( $entry['new_version'] ) && is_string( $entry['new_version'] ) ? $entry['new_version'] : null;
			$requires = isset( $entry['requires_php'] ) && is_string( $entry['requires_php'] ) ? trim( $entry['requires_php'] ) : '';
			$blocked  = ! self::php_meets( $site_php, $requires );
			return array(
				'update_available'    => ! $blocked,
				'from_wporg'          => true,
				'new_version'         => $version,
				'update_requires_php' => $blocked ? $requires : null,
			);
		}

		return array(
			'update_available'    => false,
			'from_wporg'          => isset( $no_update[ $id ] ),
			'new_version'         => null,
			'update_requires_php' => null,
		);
	}

	/**
	 * Whether the site's PHP meets an update's requires_php, as core's
	 * is_php_version_compatible() decides: an empty requirement is met. When
	 * only the site's major.minor is known, the requirement is compared at
	 * major.minor too, so a patch-level requirement in the same minor
	 * version is not claimed to fail.
	 *
	 * @param string $site_php PHP version the site runs, full or major.minor; empty when unknown.
	 * @param string $required The update's requires_php.
	 * @return bool
	 */
	private static function php_meets( string $site_php, string $required ): bool {
		if ( '' === $required || '' === $site_php ) {
			return true;
		}
		if ( 1 === preg_match( '/^[0-9]+\.[0-9]+$/D', $site_php ) && 1 === preg_match( '/^([0-9]+\.[0-9]+)\./', $required, $m ) ) {
			$required = $m[1];
		}
		return version_compare( $site_php, $required, '>=' );
	}
}
