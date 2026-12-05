<?php
/**
 * Resumable scan state kept between ticks.
 *
 * @package DragonPhpCompatibilityChecker
 */

namespace DragonPhpCompatibilityChecker;

defined( 'ABSPATH' ) || exit;

/**
 * The scan in progress: which packages, how far along, and what was skipped.
 *
 * The state is a small array in one non-autoloaded option. The package index
 * of the package currently being scanned can be large, so it lives in its own
 * option (INDEX_OPTION, also not autoloaded) and is deleted when the package
 * finishes; index() and set_index() read and write that option. The MD5 of
 * the serialized index is kept beside it (INDEX_SUM_OPTION), so a write can
 * be checked, and the index read back on a later tick compared, without a
 * second copy of the index in memory.
 *
 * current_php is the PHP version the scan checks from (the site's PHP);
 * runner_php is the PHP that started it, which every tick must still run on.
 * They differ for a WP-CLI scan whose CLI PHP is not the site's.
 *
 * Other requests change these options while a scan runs (a Pause, a tick of
 * another tab, a WP-CLI scan), so every read and write goes past this
 * request's option cache (Option_Cache::forget()).
 */
final class Scan_State {

	const OPTION           = 'dragonphpcompatibilitychecker_scan';
	const INDEX_OPTION     = 'dragonphpcompatibilitychecker_index';
	const INDEX_SUM_OPTION = 'dragonphpcompatibilitychecker_index_sum';

	/**
	 * State fields.
	 *
	 * @var array
	 */
	private $data;

	/**
	 * Wraps a validated array.
	 *
	 * @param array $data State array.
	 */
	private function __construct( array $data ) {
		$this->data = $data;
	}

	/**
	 * Starts a new scan over the given package records.
	 *
	 * @param string $target      Target PHP version, e.g. 8.3.
	 * @param string $current_php PHP version the scan checks from (the site's).
	 * @param array  $packages    Records from Package_Finder (extra keys are kept).
	 * @param string $initiator   Who started it: admin, cron or cli.
	 * @param string $runner_php  PHP version running the scan; empty means $current_php.
	 * @return Scan_State
	 */
	public static function create( string $target, string $current_php, array $packages, string $initiator, string $runner_php = '' ): Scan_State {
		$records = array();
		foreach ( array_values( $packages ) as $record ) {
			$record    = is_array( $record ) ? $record : array();
			$records[] = array_merge(
				$record,
				array(
					'file_count' => null,
					'files_done' => 0,
					'phase'      => 'index',
					'breaks'     => 0,
					'deprecated' => 0,
					'skipped'    => array(),
					'verdict'    => null,
					'restarted'  => false,
				)
			);
		}

		$now = time();

		return new self(
			array(
				'id'          => (string) wp_generate_password( 16, false ),
				'status'      => 'running',
				'target'      => $target,
				'current_php' => $current_php,
				'runner_php'  => '' === $runner_php ? $current_php : $runner_php,
				'initiator'   => $initiator,
				'packages'    => $records,
				'cursor'      => array(
					'package' => 0,
					'file'    => 0,
					'phase'   => 'index',
				),
				'error'       => '',
				'started_at'  => $now,
				'updated_at'  => $now,
			)
		);
	}

	/**
	 * Loads the stored state.
	 *
	 * @return Scan_State|null Null when none is stored or it is unreadable.
	 */
	public static function load(): ?Scan_State {
		$stored = Option_Cache::fresh( self::OPTION, false );

		return is_array( $stored ) ? self::from_array( $stored ) : null;
	}

	/**
	 * Builds a state from stored data.
	 *
	 * @param array $a Stored array.
	 * @return Scan_State|null Null unless the required fields have the right types.
	 */
	public static function from_array( array $a ): ?Scan_State {
		foreach ( array( 'id', 'status', 'target', 'current_php' ) as $key ) {
			if ( ! isset( $a[ $key ] ) || ! is_string( $a[ $key ] ) ) {
				return null;
			}
		}
		if ( '' === $a['id'] || ! isset( $a['packages'] ) || ! is_array( $a['packages'] ) || ! isset( $a['cursor'] ) || ! is_array( $a['cursor'] ) ) {
			return null;
		}

		$cursor = $a['cursor'];
		$phase  = isset( $cursor['phase'] ) && is_string( $cursor['phase'] ) ? $cursor['phase'] : 'index';

		return new self(
			array(
				'id'          => $a['id'],
				'status'      => $a['status'],
				'target'      => $a['target'],
				'current_php' => $a['current_php'],
				'runner_php'  => isset( $a['runner_php'] ) && is_string( $a['runner_php'] ) && '' !== $a['runner_php'] ? $a['runner_php'] : $a['current_php'],
				'initiator'   => isset( $a['initiator'] ) && is_string( $a['initiator'] ) ? $a['initiator'] : '',
				'packages'    => array_values( $a['packages'] ),
				'cursor'      => array(
					'package' => isset( $cursor['package'] ) ? (int) $cursor['package'] : 0,
					'file'    => isset( $cursor['file'] ) ? (int) $cursor['file'] : 0,
					'phase'   => $phase,
				),
				'error'       => isset( $a['error'] ) && is_string( $a['error'] ) ? $a['error'] : '',
				'started_at'  => isset( $a['started_at'] ) ? (int) $a['started_at'] : 0,
				'updated_at'  => isset( $a['updated_at'] ) ? (int) $a['updated_at'] : 0,
			)
		);
	}

	/**
	 * The state as a plain array.
	 *
	 * @return array
	 */
	public function to_array(): array {
		return $this->data;
	}

	/**
	 * Stores the state.
	 *
	 * update_option() returns false when the value is unchanged, so success is
	 * decided by reading the option back.
	 *
	 * @return bool Whether the stored value now equals this state.
	 */
	public function save(): bool {
		Option_Cache::forget( self::OPTION );
		if ( ! add_option( self::OPTION, $this->data, '', 'no' ) ) {
			update_option( self::OPTION, $this->data, false );
		}

		return Option_Cache::fresh( self::OPTION, false ) === $this->data;
	}

	/**
	 * Scan id.
	 *
	 * @return string
	 */
	public function id(): string {
		return $this->data['id'];
	}

	/**
	 * Status: running, done, cancelled or failed.
	 *
	 * @return string
	 */
	public function status(): string {
		return $this->data['status'];
	}

	/**
	 * Sets the status.
	 *
	 * @param string $s Status.
	 */
	public function set_status( string $s ): void {
		$this->data['status'] = $s;
	}

	/**
	 * Target PHP version.
	 *
	 * @return string
	 */
	public function target(): string {
		return $this->data['target'];
	}

	/**
	 * PHP version the scan checks from: the site's PHP when it started.
	 *
	 * @return string
	 */
	public function current_php(): string {
		return $this->data['current_php'];
	}

	/**
	 * PHP version running the scan.
	 *
	 * @return string
	 */
	public function runner_php(): string {
		return $this->data['runner_php'];
	}

	/**
	 * Who started the scan.
	 *
	 * @return string
	 */
	public function initiator(): string {
		return $this->data['initiator'];
	}

	/**
	 * Hands the scan to another runner: who ticks it now and on which PHP.
	 *
	 * @param string $initiator  screen or cli.
	 * @param string $runner_php PHP version that ticks it from now on.
	 */
	public function adopt( string $initiator, string $runner_php ): void {
		$this->data['initiator']  = $initiator;
		$this->data['runner_php'] = $runner_php;
	}

	/**
	 * Starts a package again from its first file: its counts, skipped files
	 * and verdict are cleared and the cursor goes to its index pass. Its
	 * stored findings and index are the caller's to delete.
	 *
	 * @param int $package Package index.
	 */
	public function restart_package( int $package ): void {
		if ( ! isset( $this->data['packages'][ $package ] ) ) {
			return;
		}
		$this->data['packages'][ $package ] = array_merge(
			$this->data['packages'][ $package ],
			array(
				'breaks'     => 0,
				'deprecated' => 0,
				'skipped'    => array(),
				'verdict'    => null,
			)
		);
		$this->set_cursor( $package, 0, 'index' );
	}

	/**
	 * Package records with their progress fields.
	 *
	 * @return array
	 */
	public function packages(): array {
		return $this->data['packages'];
	}

	/**
	 * One package record.
	 *
	 * @param int $i Index.
	 * @return array|null
	 */
	public function package( int $i ): ?array {
		return isset( $this->data['packages'][ $i ] ) && is_array( $this->data['packages'][ $i ] ) ? $this->data['packages'][ $i ] : null;
	}

	/**
	 * Cursor: package index, file index and phase (index, scan or finish).
	 *
	 * @return array
	 */
	public function cursor(): array {
		return $this->data['cursor'];
	}

	/**
	 * Moves the cursor.
	 *
	 * @param int    $package Package index.
	 * @param int    $file    File index.
	 * @param string $phase   index, scan or finish.
	 */
	public function set_cursor( int $package, int $file, string $phase ): void {
		$this->data['cursor'] = array(
			'package' => $package,
			'file'    => $file,
			'phase'   => $phase,
		);
		if ( isset( $this->data['packages'][ $package ] ) ) {
			// Files count once: pass 1 (index) reads them, only pass 2 counts as checked.
			$this->data['packages'][ $package ]['files_done'] = 'index' === $phase ? 0 : $file;
			$this->data['packages'][ $package ]['phase']      = $phase;
		}
	}

	/**
	 * Records how many files a package has.
	 *
	 * @param int $package Package index.
	 * @param int $count   File count.
	 */
	public function set_file_count( int $package, int $count ): void {
		if ( isset( $this->data['packages'][ $package ] ) ) {
			$this->data['packages'][ $package ]['file_count'] = $count;
		}
	}

	/**
	 * Records a file that was not scanned.
	 *
	 * Reasons: too_large, memory, unreadable, too_complex, error, generated;
	 * for a whole package (relative path ''): missing, changing, index_failed.
	 *
	 * @param int    $package  Package index.
	 * @param string $relative Path relative to the package root.
	 * @param string $reason   Reason code.
	 */
	public function mark_skipped( int $package, string $relative, string $reason ): void {
		if ( isset( $this->data['packages'][ $package ] ) ) {
			$this->data['packages'][ $package ]['skipped'][ $relative ] = $reason;
		}
	}

	/**
	 * Adds to a package's finding counts.
	 *
	 * @param int $package    Package index.
	 * @param int $breaks     Breaking findings to add.
	 * @param int $deprecated Deprecation findings to add.
	 */
	public function add_counts( int $package, int $breaks, int $deprecated ): void {
		if ( isset( $this->data['packages'][ $package ] ) ) {
			$this->data['packages'][ $package ]['breaks']     = (int) $this->data['packages'][ $package ]['breaks'] + $breaks;
			$this->data['packages'][ $package ]['deprecated'] = (int) $this->data['packages'][ $package ]['deprecated'] + $deprecated;
		}
	}

	/**
	 * Sets a package's verdict.
	 *
	 * @param int    $package Package index.
	 * @param string $verdict Verdict code.
	 */
	public function set_verdict( int $package, string $verdict ): void {
		if ( isset( $this->data['packages'][ $package ] ) ) {
			$this->data['packages'][ $package ]['verdict'] = $verdict;
		}
	}

	/**
	 * The package index in progress, kept in its own option.
	 *
	 * The stored index is checked against the MD5 kept beside it; this
	 * serializes the index once more as a string, never a second array.
	 *
	 * @return array|false|null Package_Index::to_array() data; null when none
	 *                          is stored; false when one is stored but does not
	 *                          match its MD5 (a lost, partial or stray write).
	 */
	public function index() {
		$sum    = Option_Cache::fresh( self::INDEX_SUM_OPTION, false );
		$stored = Option_Cache::fresh( self::INDEX_OPTION, false );

		if ( false === $stored && false === $sum ) {
			return null;
		}
		if ( ! is_array( $stored ) || ! is_string( $sum ) || md5( serialize( $stored ) ) !== $sum ) { // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- Checksum of the stored value, compared with the one written beside it.
			return false;
		}

		return $stored;
	}

	/**
	 * Stores or clears the package index in progress.
	 *
	 * update_option() returns false both when it fails and when the value is
	 * unchanged, and reading the index back would hold it twice in memory.
	 * So the MD5 of the serialized index is written beside it and read back:
	 * an unchanged index matches the stored MD5 and is not written again; a
	 * write that fails, or an MD5 that does not read back, returns false.
	 *
	 * @param array|null $index Package_Index::to_array() data, or null to delete it.
	 * @return bool Whether the stored index is now this one (always true for null).
	 */
	public function set_index( ?array $index ): bool {
		if ( null === $index ) {
			delete_option( self::INDEX_SUM_OPTION );
			delete_option( self::INDEX_OPTION );
			return true;
		}

		$sum = md5( serialize( $index ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- Checksum of the value written, compared on read.
		if ( Option_Cache::fresh( self::INDEX_SUM_OPTION, false ) === $sum ) {
			return true;
		}

		// The old MD5 goes first, so an index written without its MD5 never reads as intact.
		delete_option( self::INDEX_SUM_OPTION );
		Option_Cache::forget( self::INDEX_OPTION );
		if ( ! add_option( self::INDEX_OPTION, $index, '', 'no' ) && ! update_option( self::INDEX_OPTION, $index, false ) ) {
			return false;
		}
		add_option( self::INDEX_SUM_OPTION, $sum, '', 'no' );

		return Option_Cache::fresh( self::INDEX_SUM_OPTION, false ) === $sum;
	}

	/**
	 * Stamps the last activity time.
	 *
	 * @param int $now Unix time.
	 */
	public function touch( int $now ): void {
		$this->data['updated_at'] = $now;
	}

	/**
	 * Last activity time.
	 *
	 * @return int
	 */
	public function updated_at(): int {
		return (int) $this->data['updated_at'];
	}

	/**
	 * Start time.
	 *
	 * @return int
	 */
	public function started_at(): int {
		return (int) $this->data['started_at'];
	}

	/**
	 * Whether the scan has ended.
	 *
	 * @return bool
	 */
	public function done(): bool {
		return in_array( $this->data['status'], array( 'done', 'cancelled', 'failed' ), true );
	}

	/**
	 * Progress: where the scan is, by package.
	 *
	 * @return array packages_done, packages_total, package_number (the
	 *               current package's place, 1-based; null once the scan has
	 *               ended), current_package (name or null), phase (the cursor
	 *               phase: index while reading, scan while checking, finish;
	 *               null once ended), package_file_count (the current
	 *               package's own file count; null until its files are
	 *               listed), package_files_done (its files read in pass 1, or
	 *               checked in pass 2), files_done (files checked in the whole
	 *               scan) and percent (0 to 100: finished packages plus the
	 *               share of the current one, half for each pass).
	 */
	public function progress(): array {
		$packages_done = 0;
		$files_done    = 0;
		$total         = count( $this->data['packages'] );

		foreach ( $this->data['packages'] as $package ) {
			if ( ! is_array( $package ) ) {
				continue;
			}
			if ( isset( $package['verdict'] ) && null !== $package['verdict'] ) {
				++$packages_done;
			}
			$files_done += isset( $package['files_done'] ) ? (int) $package['files_done'] : 0;
		}

		$out = array(
			'packages_done'      => $packages_done,
			'packages_total'     => $total,
			'package_number'     => null,
			'current_package'    => null,
			'phase'              => null,
			'package_file_count' => null,
			'package_files_done' => 0,
			'files_done'         => $files_done,
			'percent'            => $this->done() ? 100 : 0,
		);

		$at = (int) $this->data['cursor']['package'];
		if ( $this->done() || ! isset( $this->data['packages'][ $at ]['name'] ) ) {
			return $out;
		}

		$package = $this->data['packages'][ $at ];
		$phase   = (string) $this->data['cursor']['phase'];
		$count   = isset( $package['file_count'] ) && null !== $package['file_count'] ? (int) $package['file_count'] : null;
		$file    = (int) $this->data['cursor']['file'];
		$done    = null === $count ? 0 : min( $count, 'finish' === $phase ? $count : $file );

		if ( 'finish' === $phase ) {
			$within = 1.0;
		} elseif ( null === $count || 0 === $count ) {
			$within = 'scan' === $phase ? 0.5 : 0.0;
		} else {
			$within = ( 'scan' === $phase ? 0.5 : 0.0 ) + 0.5 * $done / $count;
		}

		$out['package_number']     = $at + 1;
		$out['current_package']    = (string) $package['name'];
		$out['phase']              = $phase;
		$out['package_file_count'] = $count;
		$out['package_files_done'] = $done;
		$out['percent']            = $total > 0 ? (int) min( 100, floor( 100 * ( $at + $within ) / $total ) ) : 0;

		return $out;
	}

	/**
	 * Records an error message.
	 *
	 * @param string $message Message.
	 */
	public function set_error( string $message ): void {
		$this->data['error'] = $message;
	}

	/**
	 * The recorded error message.
	 *
	 * @return string
	 */
	public function error(): string {
		return $this->data['error'];
	}
}
