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
	 * @param array $package Package record.
	 * @return array{update_available:?bool, from_wporg:?bool, new_version:?string}
	 */
	public static function for_package( array $package ): array {
		$none = array(
			'update_available' => null,
			'from_wporg'       => null,
			'new_version'      => null,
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
			$entry   = (array) $response[ $id ];
			$version = isset( $entry['new_version'] ) && is_string( $entry['new_version'] ) ? $entry['new_version'] : null;
			return array(
				'update_available' => true,
				'from_wporg'       => true,
				'new_version'      => $version,
			);
		}

		return array(
			'update_available' => false,
			'from_wporg'       => isset( $no_update[ $id ] ),
			'new_version'      => null,
		);
	}
}
