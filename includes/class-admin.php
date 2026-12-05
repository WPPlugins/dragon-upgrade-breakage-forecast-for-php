<?php
/**
 * Admin screen, assets, AJAX handlers, CSV export and settings save.
 *
 * @package DragonPhpCompatibilityChecker
 */

namespace DragonPhpCompatibilityChecker;

defined( 'ABSPATH' ) || exit;

/**
 * Tools > Upgrade Breakage Forecast for PHP.
 *
 * Every handler checks its nonce and the capability in its own body before it
 * reads any input, and answers with JSON fields only: the script renders them
 * as text, never as HTML.
 */
final class Admin {

	const SLUG          = 'dragon-upgrade-breakage-forecast-for-php';
	const HOOK          = 'tools_page_dragon-upgrade-breakage-forecast-for-php';
	const NONCE         = 'dragonphpcompatibilitychecker_nonce';
	const DELETE_OPTION = 'dragonphpcompatibilitychecker_delete_data_on_uninstall';
	const PER_PAGE      = 100;
	const MAX_PAGE      = 1000;
	const CSV_BATCH     = 500;

	/**
	 * Instance.
	 *
	 * @var Admin|null
	 */
	private static $instance = null;

	/**
	 * Get or create the instance.
	 *
	 * @return Admin
	 */
	public static function instance(): Admin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Registers the menu, assets and handlers.
	 */
	public function init_hooks(): void {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );

		foreach ( array( 'start', 'tick', 'pause', 'resume', 'cancel', 'findings' ) as $name ) {
			add_action( 'wp_ajax_dragonphpcompatibilitychecker_' . $name, array( $this, 'ajax_' . $name ) );
		}

		add_action( 'admin_post_dragonphpcompatibilitychecker_settings', array( $this, 'handle_settings' ) );
		add_action( 'admin_post_dragonphpcompatibilitychecker_export', array( $this, 'handle_export' ) );
	}

	/**
	 * Adds the Tools entry for users who may run a scan. On multisite only
	 * network admins may: a scan reads every plugin on the network.
	 */
	public function add_menu(): void {
		if ( ! current_user_can( 'manage_options' ) || ( is_multisite() && ! current_user_can( 'manage_network_plugins' ) ) ) {
			return;
		}

		add_management_page(
			__( 'Dragon Upgrade Breakage Forecast for PHP', 'dragon-upgrade-breakage-forecast-for-php' ),
			__( 'Upgrade Breakage Forecast for PHP', 'dragon-upgrade-breakage-forecast-for-php' ),
			'manage_options',
			self::SLUG,
			array( $this, 'render_page' )
		);
	}

	/**
	 * Styles and script, only on the screen.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue( $hook ): void {
		if ( self::HOOK !== $hook ) {
			return;
		}

		wp_enqueue_style( 'dragonphpcompatibilitychecker-dragon-ui', DRAGONPHPCOMPATIBILITYCHECKER_PLUGIN_URL . 'admin/css/dragon-ui.css', array(), DRAGONPHPCOMPATIBILITYCHECKER_VERSION );
		wp_enqueue_style( 'dragonphpcompatibilitychecker-admin', DRAGONPHPCOMPATIBILITYCHECKER_PLUGIN_URL . 'admin/css/admin.css', array( 'dragonphpcompatibilitychecker-dragon-ui' ), DRAGONPHPCOMPATIBILITYCHECKER_VERSION );
		wp_enqueue_script( 'dragonphpcompatibilitychecker-admin', DRAGONPHPCOMPATIBILITYCHECKER_PLUGIN_URL . 'admin/js/admin.js', array(), DRAGONPHPCOMPATIBILITYCHECKER_VERSION, true );
		wp_localize_script(
			'dragonphpcompatibilitychecker-admin',
			'dragonPhpCompat',
			array(
				'nonce'   => wp_create_nonce( self::NONCE ),
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'state'   => self::state_payload( Scan_State::load() ),
				'strings' => self::strings(),
			)
		);
	}

	/**
	 * Strings the script shows.
	 *
	 * @return array<string, string>
	 */
	public static function strings(): array {
		return array(
			/* translators: %s: plugin or theme name. */
			'reading'     => __( 'Reading %s', 'dragon-upgrade-breakage-forecast-for-php' ),
			'lost'        => __( 'Lost contact with the server. Press Resume to carry on.', 'dragon-upgrade-breakage-forecast-for-php' ),
			'leave'       => __( 'A scan is running. Leaving this page stops it until you come back to this screen.', 'dragon-upgrade-breakage-forecast-for-php' ),
			'paused'      => __( 'Scan paused.', 'dragon-upgrade-breakage-forecast-for-php' ),
			'cancelled'   => __( 'Scan cancelled. What was found so far is kept.', 'dragon-upgrade-breakage-forecast-for-php' ),
			'busy'        => __( 'Another request is working on the scan. Waiting for it to finish.', 'dragon-upgrade-breakage-forecast-for-php' ),
			'controlBusy' => __( 'The scan is in the middle of a step; try again in a moment.', 'dragon-upgrade-breakage-forecast-for-php' ),
			'cliRunning'  => __( 'A WP-CLI scan is running. Its progress shows here; you can cancel it.', 'dragon-upgrade-breakage-forecast-for-php' ),
			'cancelAgain' => __( 'Click again to cancel', 'dragon-upgrade-breakage-forecast-for-php' ),
			'forbidden'   => __( 'Your session expired or you no longer have permission. Reload the page.', 'dragon-upgrade-breakage-forecast-for-php' ),
			/* translators: %s: how to fix the problem. */
			'fix'         => __( 'Fix: %s', 'dragon-upgrade-breakage-forecast-for-php' ),
			'manual'      => __( 'Read about it in the PHP manual', 'dragon-upgrade-breakage-forecast-for-php' ),
		);
	}

	/**
	 * Renders the screen.
	 */
	public function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) || ( is_multisite() && ! current_user_can( 'manage_network_plugins' ) ) ) {
			wp_die( esc_html__( 'Permission denied.', 'dragon-upgrade-breakage-forecast-for-php' ), '', array( 'response' => 403 ) );
		}

		Scan_Job::record_site_php();
		$dragonphpcompatibilitychecker_data = $this->screen_data();

		include DRAGONPHPCOMPATIBILITYCHECKER_PLUGIN_DIR . 'admin/views/screen.php';
	}

	/**
	 * Everything the screen shows.
	 *
	 * @return array current_php, php_version, targets, already_newest, state
	 *               (array or null), status (none when no scan exists),
	 *               finished, state_unreadable, site (verdict array or null),
	 *               what_first, package_counts, packages (active, worst
	 *               first), inactive (inactive packages, worst first),
	 *               delete_data, settings_notice (saved, failed or empty),
	 *               nonce, ajax_url, stale_php (the PHP the site now runs
	 *               when a finished scan checked from another version, else
	 *               empty).
	 */
	public function screen_data(): array {
		$current = Scan_Job::current_php();
		$targets = Scan_Job::targets_for( $current );
		$state   = Scan_State::load();

		$active   = array();
		$inactive = array();
		foreach ( null === $state ? array() : self::sort_for_display( $state->packages() ) as $record ) {
			if ( empty( $record['active'] ) ) {
				$inactive[] = $record;
			} else {
				$active[] = $record;
			}
		}

		$notice_key = 'dragonphpcompatibilitychecker_settings_notice_' . get_current_user_id();
		$notice     = get_transient( $notice_key );
		if ( false !== $notice ) {
			delete_transient( $notice_key );
		}

		return array(
			'current_php'      => $current,
			'php_version'      => PHP_VERSION,
			'targets'          => $targets,
			'already_newest'   => array() === $targets,
			'state'            => null === $state ? null : $state->to_array(),
			'status'           => null === $state ? 'none' : $state->status(),
			'finished'         => null !== $state && $state->done(),
			'state_unreadable' => null === $state && false !== get_option( Scan_State::OPTION, false ),
			'site'             => null === $state ? null : Verdicts::site( $state ),
			'what_first'       => null === $state ? array() : Verdicts::what_to_do_first( $state ),
			'package_counts'   => null === $state ? array() : Findings_Store::package_counts_all(),
			'packages'         => $active,
			'inactive'         => $inactive,
			'delete_data'      => in_array( get_option( self::DELETE_OPTION, false ), array( true, 1, '1', 'true', 'yes', 'on' ), true ),
			'settings_notice'  => in_array( $notice, array( 'saved', 'failed' ), true ) ? $notice : '',
			'nonce'            => wp_create_nonce( self::NONCE ),
			'ajax_url'         => admin_url( 'admin-ajax.php' ),
			'stale_php'        => null !== $state && $state->done() && $state->current_php() !== $current ? $current : '',
		);
	}

	/**
	 * Package records for the table, worst first: will break, deprecated,
	 * deprecated with files not checked, clean with files not checked, not
	 * checked, clean; then by name.
	 *
	 * Each record gains display_verdict (a verdict constant; a package the
	 * scan never finished is unchecked), files_checked (null while the file
	 * count is unknown or the package was given up on as a whole),
	 * files_skipped (files that could not be checked, leaving out Composer's
	 * generated platform check) and whole_skip (missing, changing or
	 * index_failed when the
	 * package was given up on as a whole, else empty).
	 *
	 * @param array $packages Package records from Scan_State::packages().
	 * @return array[]
	 */
	public static function sort_for_display( array $packages ): array {
		$known = array( Verdicts::BREAK, Verdicts::DEPRECATED, Verdicts::DEPRECATED_PARTIAL, Verdicts::CLEAN_PARTIAL, Verdicts::UNCHECKED, Verdicts::CLEAN );
		$rank  = array_flip( $known );
		$out   = array();

		foreach ( $packages as $record ) {
			if ( ! is_array( $record ) || ! isset( $record['key'] ) ) {
				continue;
			}
			$verdict = isset( $record['verdict'] ) && is_string( $record['verdict'] ) ? $record['verdict'] : '';
			$skipped = isset( $record['skipped'] ) && is_array( $record['skipped'] ) ? $record['skipped'] : array();
			// A package given up on as a whole (missing, kept changing, or its index
			// could not be stored) has no per-file counts.
			$missing = 1 === count( $skipped ) && isset( $skipped[''] ) && is_string( $skipped[''] );

			$record['display_verdict'] = in_array( $verdict, $known, true ) ? $verdict : Verdicts::UNCHECKED;
			$record['whole_skip']      = $missing ? (string) $skipped[''] : '';
			$record['files_skipped']   = $missing ? 0 : Verdicts::not_checked( $skipped );
			$record['files_checked']   = isset( $record['file_count'] ) && null !== $record['file_count'] && ! $missing
				? max( 0, (int) $record['file_count'] - count( $skipped ) )
				: null;

			$out[] = $record;
		}

		usort(
			$out,
			static function ( array $a, array $b ) use ( $rank ): int {
				$by_verdict = $rank[ $a['display_verdict'] ] <=> $rank[ $b['display_verdict'] ];
				if ( 0 !== $by_verdict ) {
					return $by_verdict;
				}
				$by_name = strcasecmp( (string) ( $a['name'] ?? '' ), (string) ( $b['name'] ?? '' ) );
				return 0 !== $by_name ? $by_name : strcmp( (string) $a['key'], (string) $b['key'] );
			}
		);

		return $out;
	}

	/**
	 * AJAX: starts a scan for the posted target version.
	 */
	public function ajax_start(): void {
		check_ajax_referer( 'dragonphpcompatibilitychecker_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) || ( is_multisite() && ! current_user_can( 'manage_network_plugins' ) ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'dragon-upgrade-breakage-forecast-for-php' ) ), 403 );
		}

		// As on every admin screen, so a large file fits the request's memory.
		wp_raise_memory_limit( 'admin' );

		$target = isset( $_POST['target'] ) ? sanitize_text_field( wp_unslash( $_POST['target'] ) ) : '';
		if ( ! in_array( $target, Scan_Job::targets_for( Scan_Job::current_php() ), true ) ) {
			wp_send_json_error(
				array(
					'code'    => 'bad_target',
					'message' => __( 'Choose a PHP version above the one this site runs.', 'dragon-upgrade-breakage-forecast-for-php' ),
				)
			);
		}

		Scan_Job::record_site_php();
		$state = Scan_Job::start( $target, 'screen', null, Scan_Job::current_php() );
		if ( $state instanceof \WP_Error ) {
			wp_send_json_error(
				array(
					'code'    => $state->get_error_code(),
					'message' => $state->get_error_message(),
				)
			);
		}

		wp_send_json_success( self::state_payload( $state ) + array( 'busy' => false ) );
	}

	/**
	 * AJAX: runs one tick of the scan.
	 */
	public function ajax_tick(): void {
		check_ajax_referer( 'dragonphpcompatibilitychecker_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) || ( is_multisite() && ! current_user_can( 'manage_network_plugins' ) ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'dragon-upgrade-breakage-forecast-for-php' ) ), 403 );
		}

		// As on every admin screen, so a large file fits the request's memory.
		wp_raise_memory_limit( 'admin' );

		Scan_Job::record_site_php();
		$result = Scan_Job::tick();
		if ( isset( $result['progress'] ) && is_array( $result['progress'] ) ) {
			$result['progress']['text'] = self::progress_text( $result['progress'] );
		}

		wp_send_json_success( $result );
	}

	/**
	 * AJAX: pauses the running scan.
	 */
	public function ajax_pause(): void {
		check_ajax_referer( 'dragonphpcompatibilitychecker_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) || ( is_multisite() && ! current_user_can( 'manage_network_plugins' ) ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'dragon-upgrade-breakage-forecast-for-php' ) ), 403 );
		}

		$error   = null;
		$changed = Scan_Job::pause( $error );
		if ( $error instanceof \WP_Error ) {
			wp_send_json_error(
				array(
					'code'    => $error->get_error_code(),
					'message' => $error->get_error_message(),
				)
			);
		}
		wp_send_json_success( self::state_payload( Scan_State::load() ) + array( 'changed' => $changed ) );
	}

	/**
	 * AJAX: resumes a paused scan.
	 */
	public function ajax_resume(): void {
		check_ajax_referer( 'dragonphpcompatibilitychecker_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) || ( is_multisite() && ! current_user_can( 'manage_network_plugins' ) ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'dragon-upgrade-breakage-forecast-for-php' ) ), 403 );
		}

		$error   = null;
		$changed = Scan_Job::resume( $error );
		if ( $error instanceof \WP_Error ) {
			wp_send_json_error(
				array(
					'code'    => $error->get_error_code(),
					'message' => $error->get_error_message(),
				)
			);
		}
		wp_send_json_success( self::state_payload( Scan_State::load() ) + array( 'changed' => $changed ) );
	}

	/**
	 * AJAX: cancels a running or paused scan.
	 */
	public function ajax_cancel(): void {
		check_ajax_referer( 'dragonphpcompatibilitychecker_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) || ( is_multisite() && ! current_user_can( 'manage_network_plugins' ) ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'dragon-upgrade-breakage-forecast-for-php' ) ), 403 );
		}

		$error   = null;
		$changed = Scan_Job::cancel( $error );
		if ( $error instanceof \WP_Error ) {
			wp_send_json_error(
				array(
					'code'    => $error->get_error_code(),
					'message' => $error->get_error_message(),
				)
			);
		}
		wp_send_json_success( self::state_payload( Scan_State::load() ) + array( 'changed' => $changed ) );
	}

	/**
	 * AJAX: one page of a package's findings, grouped by rule.
	 *
	 * The package key is matched against the stored scan's packages; an
	 * unknown key gets an empty result. Paths never come from input.
	 */
	public function ajax_findings(): void {
		check_ajax_referer( 'dragonphpcompatibilitychecker_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) || ( is_multisite() && ! current_user_can( 'manage_network_plugins' ) ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'dragon-upgrade-breakage-forecast-for-php' ) ), 403 );
		}

		$package = isset( $_POST['package'] ) ? sanitize_text_field( wp_unslash( $_POST['package'] ) ) : '';
		$page    = isset( $_POST['page'] ) ? absint( $_POST['page'] ) : 1;
		$page    = min( self::MAX_PAGE, max( 1, $page ) );

		$key   = '';
		$state = Scan_State::load();
		if ( null !== $state && '' !== $package ) {
			foreach ( $state->packages() as $record ) {
				if ( is_array( $record ) && isset( $record['key'] ) && $package === (string) $record['key'] ) {
					$key = $package;
					break;
				}
			}
		}

		if ( '' === $key ) {
			wp_send_json_success(
				array(
					'package'  => '',
					'page'     => $page,
					'rules'    => array(),
					'has_more' => false,
				)
			);
		}

		$rows  = Findings_Store::by_rule( $key, $page, self::PER_PAGE );
		$total = array_sum( Findings_Store::counts( $key ) );

		wp_send_json_success(
			array(
				'package'  => $key,
				'page'     => $page,
				'rules'    => self::group_by_rule( $rows, $state->target() ),
				'has_more' => $page < self::MAX_PAGE && $total > $page * self::PER_PAGE,
			)
		);
	}

	/**
	 * Admin-post: saves the "delete all data on uninstall" checkbox.
	 */
	public function handle_settings(): void {
		check_admin_referer( 'dragonphpcompatibilitychecker_settings' );
		if ( ! current_user_can( 'manage_options' ) || ( is_multisite() && ! current_user_can( 'manage_network_plugins' ) ) ) {
			wp_die( esc_html__( 'Permission denied.', 'dragon-upgrade-breakage-forecast-for-php' ), '', array( 'response' => 403 ) );
		}

		$delete = isset( $_POST['delete_data'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['delete_data'] ) );

		// The stored value is read back: update_option() is false when nothing changed.
		if ( $delete ) {
			update_option( self::DELETE_OPTION, '1', false );
			$saved = '1' === get_option( self::DELETE_OPTION, false );
		} else {
			delete_option( self::DELETE_OPTION );
			$saved = false === get_option( self::DELETE_OPTION, false );
		}

		set_transient( 'dragonphpcompatibilitychecker_settings_notice_' . get_current_user_id(), $saved ? 'saved' : 'failed', 60 );

		wp_safe_redirect( admin_url( 'tools.php?page=' . self::SLUG ) );
		exit;
	}

	/**
	 * Admin-post: downloads the last scan's findings as CSV.
	 */
	public function handle_export(): void {
		check_admin_referer( 'dragonphpcompatibilitychecker_export' );
		if ( ! current_user_can( 'manage_options' ) || ( is_multisite() && ! current_user_can( 'manage_network_plugins' ) ) ) {
			wp_die( esc_html__( 'Permission denied.', 'dragon-upgrade-breakage-forecast-for-php' ), '', array( 'response' => 403 ) );
		}

		$state = Scan_State::load();
		if ( null === $state ) {
			wp_die( esc_html__( 'There is no scan result to export.', 'dragon-upgrade-breakage-forecast-for-php' ), '', array( 'response' => 404 ) );
		}
		// A running or paused scan is still adding and replacing rows.
		if ( ! $state->done() ) {
			wp_die( esc_html__( 'A scan is still in progress. Export the findings once it has finished.', 'dragon-upgrade-breakage-forecast-for-php' ), '', array( 'response' => 409 ) );
		}

		$target   = (string) preg_replace( '/[^0-9.]/', '', $state->target() );
		$filename = 'php-compatibility-' . $target . '-' . wp_date( 'Y-m-d' ) . '.csv';

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		header( 'X-Content-Type-Options: nosniff' );

		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- The PHP output stream, not a file.
		if ( false === $out ) {
			wp_die( esc_html__( 'The export could not be written.', 'dragon-upgrade-breakage-forecast-for-php' ), '', array( 'response' => 500 ) );
		}
		self::write_csv( $out, $state );
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- The PHP output stream, not a file.
		exit;
	}

	/**
	 * Writes the CSV: a header row, then every finding, in pages.
	 *
	 * @param resource   $out   Writable stream.
	 * @param Scan_State $state Scan whose package records name the rows.
	 */
	public static function write_csv( $out, Scan_State $state ): void {
		$records = array();
		foreach ( $state->packages() as $record ) {
			if ( is_array( $record ) && isset( $record['key'] ) ) {
				$records[ (string) $record['key'] ] = $record;
			}
		}

		fputcsv( $out, array( 'package', 'type', 'active', 'file', 'line', 'rule', 'severity', 'php_version', 'detail', 'message' ), ',', '"', '' );

		$offset = 0;
		do {
			$rows = Findings_Store::all_rows( $offset, self::CSV_BATCH );
			foreach ( $rows as $row ) {
				$key    = (string) ( $row['package'] ?? '' );
				$record = $records[ $key ] ?? array();
				$text   = self::describe( (string) ( $row['rule'] ?? '' ), (string) ( $row['detail'] ?? '' ), (string) ( $row['php_version'] ?? '' ), $state->target() );
				$cells  = array(
					isset( $record['name'] ) && '' !== (string) $record['name'] ? (string) $record['name'] : $key,
					(string) ( $record['type'] ?? '' ),
					empty( $record['active'] ) ? 'no' : 'yes',
					(string) ( $row['file'] ?? '' ),
					(string) ( $row['line'] ?? '' ),
					(string) ( $row['rule'] ?? '' ),
					(string) ( $row['severity'] ?? '' ),
					(string) ( $row['php_version'] ?? '' ),
					(string) ( $row['detail'] ?? '' ),
					$text['message'],
				);
				fputcsv( $out, array_map( array( __CLASS__, 'csv_cell' ), $cells ), ',', '"', '' );
			}
			$fetched = count( $rows );
			$offset += $fetched;
		} while ( self::CSV_BATCH === $fetched );
	}

	/**
	 * Neutralises a cell a spreadsheet would read as a formula.
	 *
	 * @param string $value Cell text.
	 * @return string
	 */
	public static function csv_cell( string $value ): string {
		if ( '' !== $value && false !== strpos( "=+-@\t\r", $value[0] ) ) {
			return "'" . $value;
		}
		return $value;
	}

	/**
	 * Rules whose explanation, fix and manual link depend on the function or
	 * constant named in the detail.
	 */
	const PER_DETAIL_RULES = array( 'removed_function', 'deprecated_function', 'deprecated_constant', 'arity_break', 'arity_deprecated' );

	/**
	 * Groups findings rows in row order, one group per explanation: by rule,
	 * severity and PHP version, and also by the named function or constant
	 * for the rules in PER_DETAIL_RULES.
	 *
	 * @param array  $rows   Rows from Findings_Store::by_rule().
	 * @param string $target Target PHP version of the scan: the PHP messages are the ones it prints.
	 * @return array[] Each: key (the grouping key, the same on every page),
	 *                 rule, severity, title, detail (the named function or
	 *                 constant for the rules in PER_DETAIL_RULES, else empty),
	 *                 message (the PHP message of the group's first finding),
	 *                 explanation, fix, url and findings (file, line, detail,
	 *                 php_version, message).
	 */
	public static function group_by_rule( array $rows, string $target = '' ): array {
		$groups = array();
		foreach ( $rows as $row ) {
			$rule     = (string) ( $row['rule'] ?? '' );
			$severity = (string) ( $row['severity'] ?? '' );
			$detail   = (string) ( $row['detail'] ?? '' );
			$version  = (string) ( $row['php_version'] ?? '' );
			$text     = self::describe( $rule, $detail, $version, $target );
			$group    = $rule . '|' . $severity . '|' . $version;
			if ( in_array( $rule, self::PER_DETAIL_RULES, true ) ) {
				$group .= '|' . strtolower( trim( $detail ) );
			}

			if ( ! isset( $groups[ $group ] ) ) {
				$groups[ $group ] = array(
					'key'         => $group,
					'rule'        => $rule,
					'severity'    => $severity,
					'title'       => $text['title'],
					'detail'      => in_array( $rule, self::PER_DETAIL_RULES, true ) ? $detail : '',
					'message'     => $text['message'],
					'explanation' => $text['explanation'],
					'fix'         => $text['fix'],
					'url'         => $text['url'],
					'findings'    => array(),
				);
			}

			$groups[ $group ]['findings'][] = array(
				'file'        => (string) ( $row['file'] ?? '' ),
				'line'        => (int) ( $row['line'] ?? 0 ),
				'detail'      => $detail,
				'php_version' => $version,
				'message'     => $text['message'],
			);
		}

		return array_values( $groups );
	}

	/**
	 * Explanation text for a finding. A field Explanations leaves empty keeps
	 * its fallback: the rule id as the title, an empty string elsewhere.
	 *
	 * @param string $rule    Rule id.
	 * @param string $detail  Finding detail.
	 * @param string $version PHP version of the finding.
	 * @param string $target  Target PHP version of the scan.
	 * @return array{title:string, explanation:string, message:string, fix:string, url:string}
	 */
	private static function describe( string $rule, string $detail, string $version, string $target ): array {
		$out = array(
			'title'       => $rule,
			'explanation' => '',
			'message'     => '',
			'fix'         => '',
			'url'         => '',
		);

		$text = Explanations::describe( $rule, $detail, $version, $target );
		foreach ( array_keys( $out ) as $field ) {
			if ( isset( $text[ $field ] ) && is_string( $text[ $field ] ) && '' !== $text[ $field ] ) {
				$out[ $field ] = $text[ $field ];
			}
		}

		return $out;
	}

	/**
	 * Status, progress and error of a scan, for the script.
	 *
	 * @param Scan_State|null $state State, or null when no scan exists.
	 * @return array status (none when no scan exists), progress, error.
	 */
	private static function state_payload( ?Scan_State $state ): array {
		$progress = null === $state ? array() : $state->progress();
		if ( array() !== $progress ) {
			$progress['text'] = self::progress_text( $progress );
		}

		return array(
			'status'   => null === $state ? 'none' : $state->status(),
			'progress' => $progress,
			'error'    => null === $state ? '' : $state->error(),
		);
	}

	/**
	 * The progress sentence, built here so plurals follow the site language:
	 * the current package, its own files done in this pass, and its place.
	 *
	 * @param array $progress Progress from Scan_State::progress().
	 * @return string Empty when no package is being handled.
	 */
	public static function progress_text( array $progress ): string {
		$name = isset( $progress['current_package'] ) ? (string) $progress['current_package'] : '';
		if ( '' === $name ) {
			return '';
		}

		$number = number_format_i18n( isset( $progress['package_number'] ) ? (int) $progress['package_number'] : 0 );
		$total  = number_format_i18n( isset( $progress['packages_total'] ) ? (int) $progress['packages_total'] : 0 );
		$count  = isset( $progress['package_file_count'] ) ? $progress['package_file_count'] : null;
		$done   = number_format_i18n( isset( $progress['package_files_done'] ) ? (int) $progress['package_files_done'] : 0 );

		if ( null === $count ) {
			return sprintf(
				/* translators: 1: plugin or theme name, 2: its place in the scan, 3: number of plugins and themes. */
				__( 'Reading %1$s (package %2$s of %3$s)', 'dragon-upgrade-breakage-forecast-for-php' ),
				$name,
				$number,
				$total
			);
		}

		if ( 'index' === ( $progress['phase'] ?? '' ) ) {
			return sprintf(
				/* translators: 1: plugin or theme name, 2: its files read so far, 3: its files in total, 4: its place in the scan, 5: number of plugins and themes. */
				_n( 'Reading %1$s: %2$s of %3$s file (package %4$s of %5$s)', 'Reading %1$s: %2$s of %3$s files (package %4$s of %5$s)', (int) $count, 'dragon-upgrade-breakage-forecast-for-php' ),
				$name,
				$done,
				number_format_i18n( (int) $count ),
				$number,
				$total
			);
		}

		return sprintf(
			/* translators: 1: plugin or theme name, 2: its files checked so far, 3: its files in total, 4: its place in the scan, 5: number of plugins and themes. */
			_n( 'Checking %1$s: %2$s of %3$s file (package %4$s of %5$s)', 'Checking %1$s: %2$s of %3$s files (package %4$s of %5$s)', (int) $count, 'dragon-upgrade-breakage-forecast-for-php' ),
			$name,
			$done,
			number_format_i18n( (int) $count ),
			$number,
			$total
		);
	}
}
