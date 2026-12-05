<?php
/**
 * Finds the installed packages to scan: plugins, must-use plugins, themes.
 *
 * @package DragonPhpCompatibilityChecker
 */

namespace DragonPhpCompatibilityChecker;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Package discovery. Lists packages only; never reads file contents.
 */
final class Package_Finder {
	/**
	 * Most sites read for the network-wide activity check.
	 */
	const MAX_SITES = 1000;

	/**
	 * What is active anywhere on the network: a PHP upgrade is server-wide, so
	 * a plugin or theme counts when any site uses it. One pass over the sites,
	 * capped at MAX_SITES, with one query per site for its active_plugins,
	 * stylesheet and template rows (get_blog_option() would switch to every
	 * site and load its autoloaded options). Empty lists on a single site
	 * install.
	 *
	 * @return array{plugins:array<string,bool>,themes:array<string,bool>}
	 */
	private static function network_active(): array {
		global $wpdb;
		$out = array(
			'plugins' => array(),
			'themes'  => array(),
		);
		if ( ! function_exists( 'is_multisite' ) || ! is_multisite() || ! function_exists( 'get_sites' ) || ! is_object( $wpdb ) ) {
			return $out;
		}
		$ids = get_sites(
			array(
				'number' => self::MAX_SITES,
				'fields' => 'ids',
			)
		);
		foreach ( array_slice( (array) $ids, 0, self::MAX_SITES ) as $id ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Three core option rows of each site, read once per listing.
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT option_name, option_value FROM %i WHERE option_name IN ( 'active_plugins', 'stylesheet', 'template' )", $wpdb->get_blog_prefix( (int) $id ) . 'options' ), ARRAY_A );
			foreach ( is_array( $rows ) ? $rows : array() as $row ) {
				$name  = isset( $row['option_name'] ) ? (string) $row['option_name'] : '';
				$value = isset( $row['option_value'] ) ? maybe_unserialize( $row['option_value'] ) : '';
				if ( 'active_plugins' === $name ) {
					foreach ( is_array( $value ) ? $value : array() as $basename ) {
						if ( is_string( $basename ) ) {
							$out['plugins'][ $basename ] = true;
						}
					}
				} elseif ( is_string( $value ) && '' !== $value ) {
					$out['themes'][ $value ] = true;
				}
			}
		}
		return $out;
	}

	/**
	 * True when the network has more sites than the activity check reads.
	 *
	 * @return bool
	 */
	public static function sites_capped(): bool {
		if ( ! function_exists( 'is_multisite' ) || ! is_multisite() || ! function_exists( 'get_sites' ) ) {
			return false;
		}
		$more = get_sites(
			array(
				'number' => 1,
				'offset' => self::MAX_SITES,
				'fields' => 'ids',
			)
		);
		return ! empty( $more );
	}

	/**
	 * All packages, active first, then by name.
	 *
	 * @return array<int, array{key:string,type:string,name:string,version:string,active:bool,root:string,file:?string,parent:?string,basename:?string}>
	 */
	public static function all(): array {
		$anywhere = self::network_active();
		$packages = array_merge( self::plugins( $anywhere['plugins'] ), self::mu_plugins(), self::themes( $anywhere['themes'] ) );

		usort(
			$packages,
			static function ( $a, $b ) {
				if ( $a['active'] !== $b['active'] ) {
					return $a['active'] ? -1 : 1;
				}
				$by_name = strcasecmp( $a['name'], $b['name'] );
				return 0 !== $by_name ? $by_name : strcmp( $a['key'], $b['key'] );
			}
		);

		return $packages;
	}

	/**
	 * Regular plugins.
	 *
	 * @param array<string,bool> $anywhere Basenames active on any site of the network.
	 * @return array[]
	 */
	private static function plugins( array $anywhere ): array {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$installed = get_plugins();
		$network   = function_exists( 'is_multisite' ) && is_multisite();
		$out       = array();

		foreach ( (array) $installed as $basename => $data ) {
			$basename = (string) $basename;
			$dir      = dirname( $basename );
			$single   = '.' === $dir;
			$name     = isset( $data['Name'] ) && '' !== $data['Name'] ? (string) $data['Name'] : $basename;

			$out[] = array(
				'key'      => 'plugin:' . ( $single ? $basename : $dir ),
				'type'     => 'plugin',
				'name'     => $name,
				'version'  => isset( $data['Version'] ) ? (string) $data['Version'] : '',
				'active'   => is_plugin_active( $basename ) || ( $network && is_plugin_active_for_network( $basename ) ) || isset( $anywhere[ $basename ] ),
				'root'     => $single ? Paths::plugins_root() : Paths::plugins_root() . '/' . $dir,
				'file'     => $single ? $basename : null,
				'parent'   => null,
				'basename' => $basename,
			);
		}

		return $out;
	}

	/**
	 * The single must-use package.
	 *
	 * @return array[]
	 */
	private static function mu_plugins(): array {
		if ( ! function_exists( 'get_mu_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$mu = get_mu_plugins();
		if ( empty( $mu ) ) {
			return array();
		}
		return array(
			array(
				'key'      => 'mu:all',
				'type'     => 'mu',
				'name'     => __( 'Must-use plugins', 'dragon-upgrade-breakage-forecast-for-php' ),
				'version'  => '',
				'active'   => true,
				'root'     => Paths::mu_plugins_root(),
				'file'     => null,
				'parent'   => null,
				'basename' => null,
			),
		);
	}

	/**
	 * Installed themes.
	 *
	 * @param array<string,bool> $anywhere Stylesheets and templates active on any site of the network.
	 * @return array[]
	 */
	private static function themes( array $anywhere ): array {
		$active_stylesheet = (string) get_stylesheet();
		$active_template   = (string) get_template();
		$out               = array();

		foreach ( (array) wp_get_themes() as $theme ) {
			if ( ! is_object( $theme ) || ! $theme->exists() ) {
				continue;
			}
			$stylesheet = (string) $theme->get_stylesheet();
			$template   = (string) $theme->get_template();
			$parent     = $template !== $stylesheet && '' !== $template ? $template : null;
			$name       = (string) $theme->get( 'Name' );

			$out[] = array(
				'key'      => 'theme:' . $stylesheet,
				'type'     => 'theme',
				'name'     => '' !== $name ? $name : $stylesheet,
				'version'  => (string) $theme->get( 'Version' ),
				'active'   => $stylesheet === $active_stylesheet || $stylesheet === $active_template || isset( $anywhere[ $stylesheet ] ),
				'root'     => untrailingslashit( wp_normalize_path( (string) $theme->get_stylesheet_directory() ) ),
				'file'     => null,
				'parent'   => $parent,
				'basename' => null,
			);
		}

		return $out;
	}
}
