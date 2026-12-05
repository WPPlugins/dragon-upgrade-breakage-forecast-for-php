<?php
/**
 * Removed and deprecated function calls rule.
 *
 * @package DragonPhpCompatibilityChecker
 */

namespace DragonPhpCompatibilityChecker\Engine\Rules;

use DragonPhpCompatibilityChecker\Engine\Context;
use DragonPhpCompatibilityChecker\Engine\Guard_Detector;
use DragonPhpCompatibilityChecker\Engine\Rule;
use DragonPhpCompatibilityChecker\Engine\Rule_Tables;
use DragonPhpCompatibilityChecker\Engine\Scope_Tracker;

defined( 'ABSPATH' ) || exit;

/**
 * Reports calls to functions PHP has removed (by exact name or by
 * extension prefix) or deprecated. A call is skipped when the name
 * resolves to a namespaced function, when the package declares the
 * function itself, or when a guard protects the call: a version check,
 * is_resource() for the resource-handle functions, and for a removed
 * function only, an existence check naming it. Every call site is
 * reported.
 */
final class Function_Call_Rule implements Rule {
	/**
	 * Stable rule id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'function_call';
	}

	/**
	 * Registers the call listener.
	 *
	 * @param Scope_Tracker $tracker Tracker to listen on.
	 * @param Context       $ctx     Reporting context.
	 * @return void
	 */
	public function subscribe( Scope_Tracker $tracker, Context $ctx ): void {
		$removed    = Rule_Tables::removed_functions();
		$prefixes   = Rule_Tables::removed_function_prefixes();
		$deprecated = Rule_Tables::deprecated_functions();
		$resource   = array_fill_keys( Rule_Tables::resource_handle_functions(), true );
		$tracker->on(
			'call',
			static function ( array $data, int $index ) use ( $ctx, $removed, $prefixes, $deprecated, $resource ) {
				$candidate = self::candidate( $ctx, (string) $data['name'] );
				if ( '' === $candidate ) {
					return;
				}
				$rule     = 'removed_function';
				$severity = 'break';
				$entry    = $removed[ $candidate ] ?? null;
				if ( null === $entry ) {
					foreach ( $prefixes as $prefix => $prefix_entry ) {
						if ( 0 === strpos( $candidate, $prefix ) ) {
							$entry = $prefix_entry;
							break;
						}
					}
				}
				if ( null === $entry && isset( $deprecated[ $candidate ] ) ) {
					$entry    = $deprecated[ $candidate ];
					$rule     = 'deprecated_function';
					$severity = 'deprecated';
				}
				if ( null === $entry || ! $ctx->applies( $entry['version'] ) ) {
					return;
				}
				// An existence check guards only a removed function: a deprecated one still exists, so the check passes and the call runs.
				$names = 'removed_function' === $rule ? array( $candidate ) : array();
				if ( isset( $resource[ $candidate ] ) ) {
					$names[] = Guard_Detector::RESOURCE;
				}
				if ( $ctx->is_guarded( $index, $names ) ) {
					return;
				}
				$ctx->report( $rule, $entry['version'], $severity, $ctx->stream()->at( $index )->line, $candidate );
			}
		);
	}

	/**
	 * The lowercased global function name a call may reach, or '' when the
	 * call resolves to a namespaced function or one the package declares.
	 *
	 * @param Context $ctx  Reporting context.
	 * @param string  $name Name as written.
	 * @return string
	 */
	private static function candidate( Context $ctx, string $name ): string {
		$resolved = $ctx->resolver()->resolve_function( $name );
		$fqn      = (string) $resolved['fqn'];
		if ( $resolved['certain'] ) {
			if ( false !== strpos( $fqn, '\\' ) ) {
				return '';
			}
			$candidate = $fqn;
		} else {
			if ( $ctx->index()->has_function( $fqn ) ) {
				return '';
			}
			$candidate = (string) $resolved['global'];
		}
		if ( '' === $candidate || $ctx->index()->has_function( $candidate ) ) {
			return '';
		}
		return $candidate;
	}
}
