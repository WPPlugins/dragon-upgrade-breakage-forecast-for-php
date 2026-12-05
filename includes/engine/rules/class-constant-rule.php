<?php
/**
 * Deprecated constants rule.
 *
 * @package DragonPhpCompatibilityChecker
 */

namespace DragonPhpCompatibilityChecker\Engine\Rules;

use DragonPhpCompatibilityChecker\Engine\Context;
use DragonPhpCompatibilityChecker\Engine\Rule;
use DragonPhpCompatibilityChecker\Engine\Rule_Tables;
use DragonPhpCompatibilityChecker\Engine\Scope_Tracker;

defined( 'ABSPATH' ) || exit;

/**
 * Reports uses of constants PHP has deprecated, by exact name or by prefix,
 * unless a version check guards the use.
 */
final class Constant_Rule implements Rule {
	/**
	 * Stable rule id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'deprecated_constant';
	}

	/**
	 * Registers the constant listener.
	 *
	 * @param Scope_Tracker $tracker Tracker to listen on.
	 * @param Context       $ctx     Reporting context.
	 * @return void
	 */
	public function subscribe( Scope_Tracker $tracker, Context $ctx ): void {
		$exact    = Rule_Tables::deprecated_constants();
		$prefixes = Rule_Tables::deprecated_constant_prefixes();
		$classes  = Rule_Tables::deprecated_class_constants();
		$tracker->on(
			'token',
			static function ( array $data, int $index ) use ( $ctx, $classes ) {
				$t = $data['token'];
				if ( ! $t->is_name() ) {
					return;
				}
				$stream = $ctx->stream();
				$colon  = $stream->at( $index + 1 );
				$const  = $stream->at( $index + 2 );
				if ( null === $colon || T_DOUBLE_COLON !== $colon->id || null === $const || ! $const->is_name() ) {
					return;
				}
				$after = $stream->at( $index + 3 );
				if ( null !== $after && $after->is( '(' ) ) {
					return;
				}
				$class = $ctx->resolver()->resolve_class( $t->text );
				$entry = $classes[ $class ][ $const->text ] ?? null;
				if ( null === $entry || ! $ctx->applies( $entry['version'] ) ) {
					return;
				}
				// A deprecated constant is still defined, so defined() of it is no guard; only version checks are.
				if ( $ctx->is_guarded( $index, array() ) ) {
					return;
				}
				$ctx->report( 'deprecated_constant', $entry['version'], 'deprecated', $t->line, $t->text . '::' . $const->text );
			}
		);
		$tracker->on(
			'constant',
			static function ( array $data, int $index ) use ( $ctx, $exact, $prefixes ) {
				$resolved = $ctx->resolver()->resolve_const( (string) $data['name'] );
				if ( $resolved['certain'] ) {
					if ( false !== strpos( (string) $resolved['fqn'], '\\' ) ) {
						return;
					}
					$candidate = (string) $resolved['fqn'];
				} else {
					$candidate = (string) $resolved['global'];
				}
				$written = (string) $data['name'];
				$slash   = strrpos( $written, '\\' );
				if ( false !== $slash ) {
					$written = substr( $written, $slash + 1 );
				}
				// Constants are case-sensitive and every deprecated one is uppercase.
				if ( '' === $candidate || strtoupper( $candidate ) !== $written ) {
					return;
				}
				$entry = $exact[ $candidate ] ?? null;
				if ( null === $entry ) {
					foreach ( $prefixes as $prefix => $prefix_entry ) {
						if ( 0 === strpos( $candidate, $prefix ) ) {
							$entry = $prefix_entry;
							break;
						}
					}
				}
				if ( null === $entry || ! $ctx->applies( $entry['version'] ) ) {
					return;
				}
				// A deprecated constant is still defined, so defined() of it is no guard; only version checks are.
				if ( $ctx->is_guarded( $index, array() ) ) {
					return;
				}
				$ctx->report( 'deprecated_constant', $entry['version'], 'deprecated', $ctx->stream()->at( $index )->line, (string) $data['name'] );
			}
		);
	}
}
