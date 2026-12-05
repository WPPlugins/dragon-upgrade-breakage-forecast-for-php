<?php
/**
 * Findings table.
 *
 * @package DragonPhpCompatibilityChecker
 */

namespace DragonPhpCompatibilityChecker;

use DragonPhpCompatibilityChecker\Engine\Finding;

defined( 'ABSPATH' ) || exit;

/**
 * One table, `{prefix}dpcc_findings`, holding every finding of the latest scan.
 * All SQL goes through $wpdb->prepare() with %i for the table name (WP 6.2+).
 */
final class Findings_Store {

	const TRANSIENT = 'dragonphpcompatibilitychecker_table_checked';
	const MAX_BYTES = 191;

	/**
	 * Full table name.
	 *
	 * @return string
	 */
	public static function table(): string {
		global $wpdb;

		return $wpdb->prefix . 'dpcc_findings';
	}

	/**
	 * Creates or updates the table and confirms it exists.
	 *
	 * The answer is cached in a transient for a day once the table is seen.
	 *
	 * @return bool Whether the table exists.
	 */
	public static function ensure_table(): bool {
		global $wpdb;

		if ( false !== get_transient( self::TRANSIENT ) ) {
			return true;
		}

		$table = self::table();
		$sql   = "CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			package varchar(191) NOT NULL,
			file varchar(191) NOT NULL,
			line int(10) unsigned NOT NULL DEFAULT 0,
			rule varchar(64) NOT NULL,
			severity varchar(16) NOT NULL,
			detail varchar(191) NOT NULL DEFAULT '',
			php_version varchar(8) NOT NULL DEFAULT '',
			PRIMARY KEY  (id),
			KEY package_severity (package(100), severity),
			KEY rule (rule)
		) {$wpdb->get_charset_collate()};";

		if ( ! function_exists( 'dbDelta' ) ) {
			require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		}
		dbDelta( $sql );

		// dbDelta reports what it tried, not what happened: look for the table.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Schema check.
		$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );
		if ( ! is_string( $found ) || strtolower( $found ) !== strtolower( $table ) ) {
			return false;
		}

		set_transient( self::TRANSIENT, 1, DAY_IN_SECONDS );

		return true;
	}

	/**
	 * Removes every row.
	 *
	 * @return bool Whether the rows are gone.
	 */
	public static function truncate(): bool {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table.
		$result = $wpdb->query( $wpdb->prepare( 'TRUNCATE TABLE %i', self::table() ) );
		if ( false !== $result ) {
			return true;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table.
		return false !== $wpdb->query( $wpdb->prepare( 'DELETE FROM %i', self::table() ) );
	}

	/**
	 * Deletes every finding of one package.
	 *
	 * @param string $package Package key.
	 * @return bool False when the delete failed.
	 */
	public static function delete_package( string $package ): bool {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table.
		return false !== $wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE package = %s', self::table(), self::clip( $package ) ) );
	}

	/**
	 * Inserts a file's findings with one multi-row statement.
	 *
	 * @param string    $package  Package key.
	 * @param string    $file     Path relative to the package root.
	 * @param Finding[] $findings Findings.
	 * @return bool False when the insert failed; true otherwise, also for no findings.
	 */
	public static function insert_many( string $package, string $file, array $findings ): bool {
		global $wpdb;

		if ( array() === $findings ) {
			return true;
		}

		$package = self::clip( $package );
		$file    = self::clip( $file );
		$rows    = array();
		$args    = array( self::table() );
		foreach ( $findings as $finding ) {
			$rows[] = '(%s,%s,%d,%s,%s,%s,%s)';
			$args[] = $package;
			$args[] = $file;
			$args[] = (int) $finding->line;
			$args[] = self::clip( (string) $finding->rule, 64 );
			$args[] = self::clip( (string) $finding->severity, 16 );
			$args[] = self::clip( (string) $finding->detail );
			$args[] = self::clip( (string) $finding->php_version, 8 );
		}

		$sql = 'INSERT INTO %i (package, file, line, rule, severity, detail, php_version) VALUES ' . implode( ',', $rows );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- Own table; placeholders built above.
		return false !== $wpdb->query( $wpdb->prepare( $sql, $args ) );
	}

	/**
	 * Finding counts for a package.
	 *
	 * @param string $package Package key.
	 * @return array array( 'break' => n, 'deprecated' => n )
	 */
	public static function counts( string $package ): array {
		global $wpdb;

		$out = array(
			'break'      => 0,
			'deprecated' => 0,
		);
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table.
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT severity, COUNT(*) AS n FROM %i WHERE package = %s GROUP BY severity', self::table(), $package ), ARRAY_A );
		foreach ( is_array( $rows ) ? $rows : array() as $row ) {
			if ( isset( $out[ $row['severity'] ] ) ) {
				$out[ $row['severity'] ] = (int) $row['n'];
			}
		}

		return $out;
	}

	/**
	 * One page of a package's findings, breaks first, then by rule, file, line.
	 *
	 * @param string $package  Package key.
	 * @param int    $page     Page number, from 1.
	 * @param int    $per_page Rows per page.
	 * @return array Rows.
	 */
	public static function by_rule( string $package, int $page, int $per_page = 100 ): array {
		global $wpdb;

		$per_page = max( 1, $per_page );
		$offset   = ( max( 1, $page ) - 1 ) * $per_page;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT package, file, line, rule, severity, detail, php_version FROM %i WHERE package = %s ORDER BY FIELD(severity,'break','deprecated'), rule, file, line, id LIMIT %d OFFSET %d", self::table(), $package, $per_page, $offset ), ARRAY_A );

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Rows across all packages, for CSV export.
	 *
	 * @param int $offset Rows to skip.
	 * @param int $limit  Rows to return.
	 * @return array Rows.
	 */
	public static function all_rows( int $offset, int $limit ): array {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT package, file, line, rule, severity, detail, php_version FROM %i ORDER BY package, FIELD(severity,'break','deprecated'), rule, file, line, id LIMIT %d OFFSET %d", self::table(), max( 0, $limit ), max( 0, $offset ) ), ARRAY_A );

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Counts for every package in one query.
	 *
	 * @return array package key => array( 'break' => n, 'deprecated' => n )
	 */
	public static function package_counts_all(): array {
		global $wpdb;

		$out = array();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table.
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT package, severity, COUNT(*) AS n FROM %i GROUP BY package, severity', self::table() ), ARRAY_A );
		foreach ( is_array( $rows ) ? $rows : array() as $row ) {
			$key = (string) $row['package'];
			if ( ! isset( $out[ $key ] ) ) {
				$out[ $key ] = array(
					'break'      => 0,
					'deprecated' => 0,
				);
			}
			if ( isset( $out[ $key ][ $row['severity'] ] ) ) {
				$out[ $key ][ $row['severity'] ] = (int) $row['n'];
			}
		}

		return $out;
	}

	/**
	 * Clips text to a column width on a character boundary.
	 *
	 * @param string $text  Text.
	 * @param int    $bytes Column width in bytes.
	 * @return string
	 */
	private static function clip( string $text, int $bytes = self::MAX_BYTES ): string {
		if ( strlen( $text ) <= $bytes ) {
			return $text;
		}

		return Engine\Finding::clip_bytes( $text, $bytes );
	}
}
