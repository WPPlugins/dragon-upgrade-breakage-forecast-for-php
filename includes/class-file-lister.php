<?php
/**
 * Lists the PHP files of a package. Never reads file contents.
 *
 * @package DragonPhpCompatibilityChecker
 */

namespace DragonPhpCompatibilityChecker;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Recursive PHP file lister.
 */
final class File_Lister {
	const MAX_DEPTH = 32;
	const SKIP_DIRS = array( 'node_modules' );
	const MAX_KEY   = 191;
	const KEEP      = 150;

	/**
	 * List PHP files under a root.
	 *
	 * @param string      $root      Absolute directory.
	 * @param string|null $only_file Single file (basename) to return instead of walking.
	 * @return string[] Relative paths, sorted, forward slashes.
	 */
	public static function list( string $root, ?string $only_file = null ): array {
		$root = rtrim( str_replace( '\\', '/', $root ), '/' );

		if ( null !== $only_file ) {
			$path = $root . '/' . $only_file;
			if ( 'php' === strtolower( pathinfo( $only_file, PATHINFO_EXTENSION ) ) && is_file( $path ) && ! is_link( $path ) ) {
				return array( $only_file );
			}
			return array();
		}

		if ( '' === $root || ! is_dir( $root ) ) {
			return array();
		}

		$files = array();
		self::walk( $root, '', 0, $files );
		usort( $files, 'strcmp' );
		return $files;
	}

	/**
	 * Adds the PHP files under one directory to $files, recursing into
	 * subdirectories up to MAX_DEPTH folders below the root. Symbolic links
	 * and node_modules folders are skipped. A subdirectory that cannot be
	 * read is added as its relative path with a trailing slash: the scan
	 * cannot read it as a file, so it records it as unreadable instead of
	 * the package losing every file.
	 *
	 * @param string   $dir      Absolute directory.
	 * @param string   $relative Its path relative to the root, '' for the root, else ending in '/'.
	 * @param int      $depth    Folders between the root and $dir.
	 * @param string[] $files    Relative paths found so far (by reference).
	 * @return void
	 */
	private static function walk( string $dir, string $relative, int $depth, array &$files ): void {
		$entries = is_readable( $dir ) ? scandir( $dir ) : false;
		// A folder without the search (x) bit lists its names but every stat fails, so its files would silently vanish.
		if ( false === $entries || ( '' !== $relative && ! is_executable( $dir ) ) ) {
			if ( '' !== $relative ) {
				$files[] = $relative;
			}
			return;
		}
		foreach ( $entries as $name ) {
			if ( '.' === $name || '..' === $name ) {
				continue;
			}
			$path = $dir . '/' . $name;
			if ( is_link( $path ) ) {
				continue;
			}
			if ( is_dir( $path ) ) {
				if ( $depth < self::MAX_DEPTH && ! in_array( $name, self::SKIP_DIRS, true ) ) {
					self::walk( $path, $relative . $name . '/', $depth + 1, $files );
				}
				continue;
			}
			if ( 'php' === strtolower( pathinfo( $name, PATHINFO_EXTENSION ) ) && is_file( $path ) ) {
				$files[] = $relative . $name;
			}
		}
	}

	/**
	 * A storable key for a relative path: at most 191 bytes, cut on a
	 * character boundary so the database accepts it.
	 *
	 * @param string $relative Relative path.
	 * @return string
	 */
	public static function relative_key( string $relative ): string {
		if ( strlen( $relative ) <= self::MAX_KEY ) {
			return $relative;
		}
		$extension = (string) pathinfo( $relative, PATHINFO_EXTENSION );
		$suffix    = '' === $extension ? '' : '.' . $extension;
		if ( strlen( $suffix ) > 20 ) {
			$suffix = '';
		}
		return Engine\Finding::clip_bytes( $relative, self::KEEP ) . '~' . substr( sha1( $relative ), 0, 8 ) . $suffix;
	}
}
