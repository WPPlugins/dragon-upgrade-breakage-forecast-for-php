<?php
/**
 * Site Health test for the PHP compatibility scan.
 *
 * @package DragonPhpCompatibilityChecker
 */

namespace DragonPhpCompatibilityChecker;

defined( 'ABSPATH' ) || exit;

/**
 * One direct test on Tools > Site Health: has this site checked its plugins
 * and themes for the next PHP version recently?
 */
final class Site_Health {

	const RECOMMENDED_PHP = '8.3';
	const STALE_DAYS      = 30;
	const TEST            = 'dragonphpcompatibilitychecker_scan';

	/**
	 * Adds the test to the site_status_tests filter.
	 *
	 * @param array $tests Registered tests.
	 * @return array
	 */
	public static function register( array $tests ): array {
		$tests['direct'][ self::TEST ] = array(
			'label' => __( 'PHP compatibility scan', 'dragon-upgrade-breakage-forecast-for-php' ),
			'test'  => array( __CLASS__, 'test' ),
		);
		return $tests;
	}

	/**
	 * Runs the test.
	 *
	 * @param int|null        $now   Unix time, default now.
	 * @param string|null     $php   The site's PHP major.minor, default Scan_Job::site_php().
	 * @param Scan_State|null $state Last scan, default the stored one.
	 * @return array Site Health result.
	 */
	public static function test( ?int $now = null, ?string $php = null, ?Scan_State $state = null ): array {
		$now   = null === $now ? time() : $now;
		$php   = null === $php ? Scan_Job::site_php() : $php;
		$state = null === $state ? Scan_State::load() : $state;

		if ( null === $state || 'done' !== $state->status() ) {
			// A cancelled or failed scan that already found code that will break
			// says so, as the screen does; anything else unfinished counts as no scan.
			if ( null !== $state && in_array( $state->status(), array( 'cancelled', 'failed' ), true )
				&& version_compare( $state->target(), $php, '>' ) && $state->current_php() === $php
				&& Verdicts::BREAK === Verdicts::site( $state )['verdict'] ) {
				return self::breaks(
					$state,
					array( __( 'The scan did not finish, so other plugins or themes were not checked. Scan again to check them.', 'dragon-upgrade-breakage-forecast-for-php' ) )
				);
			}
			return self::without_scan( $php );
		}

		$target = $state->target();

		// The host moved PHP on since the scan: its answer is about a version the site has reached.
		if ( version_compare( $target, $php, '<=' ) ) {
			if ( array() === Scan_Job::targets_for( $php ) ) {
				return self::without_scan( $php );
			}
			return self::result(
				'recommended',
				__( 'Scan again for the next PHP version', 'dragon-upgrade-breakage-forecast-for-php' ),
				sprintf(
					/* translators: 1: PHP version the last scan checked for, 2: PHP version the site runs */
					__( 'The last scan checked for PHP %1$s and your site now runs PHP %2$s. Scan your plugins and themes for the next PHP version before you upgrade again.', 'dragon-upgrade-breakage-forecast-for-php' ),
					$target,
					$php
				)
			);
		}

		$from = sprintf(
			/* translators: 1: PHP version the scan checked from, 2: PHP version it checked for. */
			__( 'Checked the changes from PHP %1$s to %2$s.', 'dragon-upgrade-breakage-forecast-for-php' ),
			$state->current_php(),
			$target
		);

		// The scan checked from another PHP than the site runs now (the host
		// moved PHP, or WP-CLI scanned from its own PHP): its answer is about
		// another set of changes.
		if ( $state->current_php() !== $php ) {
			return self::result(
				'recommended',
				sprintf(
					/* translators: %s: PHP version the site runs now, for example 8.2. */
					__( 'Your site now runs PHP %s; scan again', 'dragon-upgrade-breakage-forecast-for-php' ),
					$php
				),
				sprintf(
					/* translators: 1: PHP version the site runs, 2: PHP version the last scan checked for */
					__( 'The last scan does not apply to PHP %1$s. Scan your plugins and themes again for PHP %2$s.', 'dragon-upgrade-breakage-forecast-for-php' ),
					$php,
					$target
				),
				$from
			);
		}

		$site = Verdicts::site( $state );
		if ( Verdicts::UNCHECKED === $site['verdict'] ) {
			return self::result(
				'recommended',
				__( 'Nothing was checked; run a scan', 'dragon-upgrade-breakage-forecast-for-php' ),
				sprintf(
					/* translators: %s: why nothing was checked, for example "No file of the active plugins and themes could be checked" */
					__( 'The last scan checked nothing. %s. Run a scan again to check your site.', 'dragon-upgrade-breakage-forecast-for-php' ),
					$site['detail']
				)
			);
		}

		if ( $now - $state->updated_at() >= self::STALE_DAYS * DAY_IN_SECONDS ) {
			return self::result(
				'recommended',
				__( 'Scan your plugins and themes for PHP again', 'dragon-upgrade-breakage-forecast-for-php' ),
				sprintf(
					/* translators: 1: number of days, 2: PHP version */
					__( 'The last check for PHP %2$s is more than %1$d days old. Plugins and themes change with every update, so scan again.', 'dragon-upgrade-breakage-forecast-for-php' ),
					self::STALE_DAYS,
					$target
				),
				$from
			);
		}

		if ( Verdicts::BREAK === $site['verdict'] ) {
			return self::breaks( $state );
		}

		if ( in_array( $site['verdict'], array( Verdicts::CLEAN_PARTIAL, Verdicts::DEPRECATED_PARTIAL ), true ) ) {
			return self::result(
				'recommended',
				sprintf(
					/* translators: %s: PHP version */
					__( 'Not every plugin and theme file could be checked for PHP %s', 'dragon-upgrade-breakage-forecast-for-php' ),
					$target
				),
				sprintf(
					/* translators: 1: PHP version, 2: what was not checked, for example "2 files could not be checked" */
					__( 'Nothing was found that will break on PHP %1$s, but not everything was checked: %2$s. See the list of files not checked under Tools, Upgrade Breakage Forecast for PHP.', 'dragon-upgrade-breakage-forecast-for-php' ),
					$target,
					$site['detail']
				),
				$from,
				$site['notes'] ?? array()
			);
		}

		if ( Verdicts::DEPRECATED === $site['verdict'] ) {
			$description = sprintf(
				/* translators: %s: PHP version */
				__( 'Your plugins and themes were checked for PHP %s. Some of them have deprecation notices to clean up.', 'dragon-upgrade-breakage-forecast-for-php' ),
				$target
			);
		} else {
			$description = sprintf(
				/* translators: %s: PHP version */
				__( 'Your plugins and themes were checked for PHP %s.', 'dragon-upgrade-breakage-forecast-for-php' ),
				$target
			);
		}
		return self::result(
			'good',
			sprintf(
				/* translators: %s: PHP version */
				__( 'Your plugins and themes were checked for PHP %s', 'dragon-upgrade-breakage-forecast-for-php' ),
				$target
			),
			$description,
			$from
		);
	}

	/**
	 * The answer when the last scan found active plugins or themes that will break.
	 *
	 * @param Scan_State $state Last scan.
	 * @param array      $more  Plain-text sentences shown after the description.
	 * @return array Site Health result.
	 */
	private static function breaks( Scan_State $state, array $more = array() ): array {
		$target = $state->target();
		$count  = 0;
		foreach ( $state->packages() as $record ) {
			if ( ! empty( $record['active'] ) && (int) ( $record['breaks'] ?? 0 ) > 0 ) {
				++$count;
			}
		}
		return self::result(
			'recommended',
			sprintf(
				/* translators: %s: PHP version */
				__( 'Some plugins or themes will break on PHP %s', 'dragon-upgrade-breakage-forecast-for-php' ),
				$target
			),
			sprintf(
				/* translators: 1: number of active plugins or themes, 2: PHP version */
				_n( '%1$s active plugin or theme will break on PHP %2$s. Update or replace it before you upgrade PHP.', '%1$s active plugins or themes will break on PHP %2$s. Update or replace them before you upgrade PHP.', $count, 'dragon-upgrade-breakage-forecast-for-php' ),
				number_format_i18n( $count ),
				$target
			),
			sprintf(
				/* translators: 1: PHP version the scan checked from, 2: PHP version it checked for. */
				__( 'Checked the changes from PHP %1$s to %2$s.', 'dragon-upgrade-breakage-forecast-for-php' ),
				$state->current_php(),
				$target
			),
			$more
		);
	}

	/**
	 * The answer while no finished scan applies: a nudge to scan before
	 * upgrading an old PHP, else a good result.
	 *
	 * @param string $php Running PHP major.minor.
	 * @return array Site Health result.
	 */
	private static function without_scan( string $php ): array {
		if ( version_compare( $php, self::RECOMMENDED_PHP, '<' ) ) {
			return self::result(
				'recommended',
				__( 'Check your plugins and themes before upgrading PHP', 'dragon-upgrade-breakage-forecast-for-php' ),
				sprintf(
					/* translators: 1: PHP version the site runs, 2: recommended PHP version */
					__( 'Your site runs PHP %1$s and WordPress recommends PHP %2$s or newer. Scan your plugins and themes to see which ones will break before you upgrade.', 'dragon-upgrade-breakage-forecast-for-php' ),
					$php,
					self::RECOMMENDED_PHP
				)
			);
		}
		return self::result(
			'good',
			__( 'Your site runs a current PHP version', 'dragon-upgrade-breakage-forecast-for-php' ),
			sprintf(
				/* translators: %s: PHP version the site runs */
				__( 'Your site runs PHP %s. Scan your plugins and themes whenever you plan to move to a newer version.', 'dragon-upgrade-breakage-forecast-for-php' ),
				$php
			)
		);
	}

	/**
	 * Builds the Site Health array.
	 *
	 * @param string $status      good or recommended.
	 * @param string $label       Result headline.
	 * @param string $description Plain-text description.
	 * @param string $note        Plain-text last paragraph, or empty.
	 * @param array  $more        Plain-text sentences shown after the description.
	 * @return array
	 */
	private static function result( string $status, string $label, string $description, string $note = '', array $more = array() ): array {
		$html = '<p>' . esc_html( $description ) . '</p>';
		foreach ( $more as $sentence ) {
			$html .= '<p>' . esc_html( (string) $sentence ) . '</p>';
		}
		if ( '' !== $note ) {
			$html .= '<p>' . esc_html( $note ) . '</p>';
		}
		return array(
			'label'       => $label,
			'status'      => $status,
			'badge'       => array(
				'label' => __( 'Security', 'dragon-upgrade-breakage-forecast-for-php' ),
				'color' => 'blue',
			),
			'description' => $html,
			'actions'     => sprintf(
				'<p><a href="%1$s">%2$s</a></p>',
				esc_url( admin_url( 'tools.php?page=' . Admin::SLUG ) ),
				esc_html( __( 'Open Dragon Upgrade Breakage Forecast for PHP', 'dragon-upgrade-breakage-forecast-for-php' ) )
			),
			'test'        => self::TEST,
		);
	}
}
