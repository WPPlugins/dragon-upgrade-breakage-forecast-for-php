<?php
/**
 * Argument-count rule.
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
 * Reports calls to built-in functions whose argument count PHP rejects
 * (arity_break) or deprecates (arity_deprecated).
 */
final class Arity_Rule implements Rule {
	/**
	 * Stable rule id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'arity';
	}

	/**
	 * Registers the call listener.
	 *
	 * @param Scope_Tracker $tracker Tracker to listen on.
	 * @param Context       $ctx     Reporting context.
	 * @return void
	 */
	public function subscribe( Scope_Tracker $tracker, Context $ctx ): void {
		$table = Rule_Tables::arity();
		$tracker->on(
			'call',
			function ( array $d, int $index ) use ( $ctx, $table ): void {
				$candidate = $this->candidate( $d['name'], $ctx );
				if ( ! isset( $table[ $candidate ] ) ) {
					return;
				}
				$entry = $table[ $candidate ];
				$args  = $d['args'];
				if ( ! empty( $args['unpack'] ) ) {
					return;
				}
				foreach ( $entry['named'] as $name ) {
					if ( isset( $args['named'][ $name ] ) ) {
						return;
					}
				}
				$count = count( $args['ranges'] );
				$bad   = ( null !== $entry['min'] && $count < $entry['min'] )
					|| ( null !== $entry['max'] && $count > $entry['max'] )
					|| ( null !== $entry['exactly'] && $count === $entry['exactly'] );
				// The function exists on every version, so only version checks guard it, never an existence check.
				if ( ! $bad || $ctx->is_guarded( $index, array() ) ) {
					return;
				}
				$ctx->report(
					'break' === $entry['severity'] ? 'arity_break' : 'arity_deprecated',
					$entry['version'],
					$entry['severity'],
					$ctx->stream()->at( $index )->line,
					$candidate,
					''
				);
			}
		);
	}

	/**
	 * The global function name a call resolves to, or '' when it is not one.
	 *
	 * @param string  $name Name as written.
	 * @param Context $ctx  Context.
	 * @return string
	 */
	private function candidate( string $name, Context $ctx ): string {
		$r = $ctx->resolver()->resolve_function( $name );
		if ( $r['certain'] ) {
			if ( false !== strpos( $r['fqn'], '\\' ) ) {
				return '';
			}
			$candidate = $r['fqn'];
		} else {
			if ( $ctx->index()->has_function( $r['fqn'] ) ) {
				return '';
			}
			$candidate = $r['global'];
		}
		return $ctx->index()->has_function( $candidate ) ? '' : $candidate;
	}
}
