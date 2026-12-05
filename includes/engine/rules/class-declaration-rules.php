<?php // phpcs:disable WordPress.Files.FileName.InvalidClassFileName, Generic.Files.OneObjectStructurePerFile.MultipleFound -- six small related rules share one file.
/**
 * Declaration rules: old-style constructors, __autoload, reserved names, the
 * class named underscore, parent:: without a parent and $GLOBALS writes.
 *
 * @package DragonPhpCompatibilityChecker
 */

namespace DragonPhpCompatibilityChecker\Engine\Rules;

use DragonPhpCompatibilityChecker\Engine\Context;
use DragonPhpCompatibilityChecker\Engine\Rule;
use DragonPhpCompatibilityChecker\Engine\Rule_Tables;
use DragonPhpCompatibilityChecker\Engine\Scope_Tracker;
use DragonPhpCompatibilityChecker\Engine\Token;

defined( 'ABSPATH' ) || exit;

/**
 * A method named like its class and no __construct (PHP 8.0 stops treating
 * it as the constructor). Namespaced classes never had one. A change in
 * behaviour, not a compile-time diagnostic, so guards apply.
 */
final class Php4_Constructor_Rule implements Rule {
	/**
	 * Stable rule id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'php4_constructor';
	}

	/**
	 * Registers the class_end listener.
	 *
	 * @param Scope_Tracker $tracker Tracker to listen on.
	 * @param Context       $ctx     Reporting context.
	 * @return void
	 */
	public function subscribe( Scope_Tracker $tracker, Context $ctx ): void {
		$tracker->on(
			'class_end',
			function ( array $record, int $index ) use ( $ctx ): void {
				if ( 'class' !== $record['kind'] || '' !== $ctx->resolver()->current_namespace() ) {
					return;
				}
				$lc = strtolower( $record['name'] );
				if ( ! isset( $record['methods'][ $lc ] ) || isset( $record['methods']['__construct'] ) ) {
					return;
				}
				if ( $ctx->is_guarded( $index, array() ) ) {
					return;
				}
				$ctx->report( 'php4_constructor', '8.0', 'break', (int) $record['methods'][ $lc ]['line'], $record['name'] . '::' . $record['name'], $record['fqn'] );
			}
		);
	}
}

/**
 * A global function named __autoload (removed in PHP 8.0). PHP refuses it
 * while compiling the file, so no runtime guard applies.
 */
final class Autoload_Function_Rule implements Rule {
	/**
	 * Stable rule id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'autoload_function';
	}

	/**
	 * Registers the function_signature listener.
	 *
	 * @param Scope_Tracker $tracker Tracker to listen on.
	 * @param Context       $ctx     Reporting context.
	 * @return void
	 */
	public function subscribe( Scope_Tracker $tracker, Context $ctx ): void {
		$tracker->on(
			'function_signature',
			function ( array $func ) use ( $ctx ): void {
				if ( $func['is_method'] || null === $func['name'] || '__autoload' !== strtolower( $func['name'] ) ) {
					return;
				}
				$ctx->report( 'autoload_function', '8.0', 'break', (int) $func['line'], '__autoload', '__autoload' );
			}
		);
	}
}

/**
 * Classes, interfaces and traits named mixed, match or never, and a global
 * function named match. Compile and parse errors, so no runtime guard
 * applies.
 */
final class Reserved_Name_Rule implements Rule {
	/**
	 * Stable rule id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'reserved_name';
	}

	/**
	 * Registers the class_end and function_signature listeners.
	 *
	 * @param Scope_Tracker $tracker Tracker to listen on.
	 * @param Context       $ctx     Reporting context.
	 * @return void
	 */
	public function subscribe( Scope_Tracker $tracker, Context $ctx ): void {
		$classes = array(
			'mixed' => '8.0',
			'match' => '8.0',
			'never' => '8.1',
		);
		// Read from the tokens: on PHP 8 the tracker does not record a class named like a keyword (match).
		$tracker->on(
			'token',
			function ( array $d, int $index ) use ( $ctx, $classes ): void {
				$t = $d['token'];
				if ( ! in_array( $t->id, array( T_CLASS, T_INTERFACE, T_TRAIT ), true ) ) {
					return;
				}
				$stream = $ctx->stream();
				$prev   = $stream->at( $index - 1 );
				$name   = $stream->at( $index + 1 );
				if ( null === $name || ( null !== $prev && ( T_NEW === $prev->id || T_DOUBLE_COLON === $prev->id ) ) ) {
					return;
				}
				$lc = strtolower( $name->text );
				if ( ! isset( $classes[ $lc ] ) ) {
					return;
				}
				$kind = strtolower( $t->text );
				$ctx->report( 'reserved_name', $classes[ $lc ], 'break', $t->line, $kind . ' ' . $name->text, $kind . ' ' . $lc );
			}
		);
		$tracker->on(
			'function_signature',
			function ( array $func ) use ( $ctx ): void {
				if ( $func['is_method'] || null === $func['name'] || 'match' !== strtolower( $func['name'] ) ) {
					return;
				}
				$ctx->report( 'reserved_name', '8.0', 'break', (int) $func['line'], 'function ' . $func['name'], 'function match' );
			}
		);
	}
}

/**
 * A class named exactly underscore (deprecated in PHP 8.4). PHP prints the
 * deprecation while compiling the file, even for a class declared inside
 * an if, so no runtime guard applies.
 */
final class Underscore_Class_Rule implements Rule {
	/**
	 * Stable rule id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'underscore_class';
	}

	/**
	 * Registers the class_start listener.
	 *
	 * @param Scope_Tracker $tracker Tracker to listen on.
	 * @param Context       $ctx     Reporting context.
	 * @return void
	 */
	public function subscribe( Scope_Tracker $tracker, Context $ctx ): void {
		$tracker->on(
			'class_start',
			function ( array $record ) use ( $ctx ): void {
				if ( 'class' !== $record['kind'] || '_' !== $record['name'] ) {
					return;
				}
				$ctx->report( 'underscore_class', '8.4', 'deprecated', (int) $record['line'], 'class _', $record['fqn'] );
			}
		);
	}
}

/**
 * parent:: used in a class that has no parent (a fatal error since PHP 8.0).
 * PHP raises it while compiling the file, so no runtime guard applies.
 */
final class Parent_Without_Parent_Rule implements Rule {
	/**
	 * Stable rule id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'parent_without_parent';
	}

	/**
	 * Registers the token listener.
	 *
	 * @param Scope_Tracker $tracker Tracker to listen on.
	 * @param Context       $ctx     Reporting context.
	 * @return void
	 */
	public function subscribe( Scope_Tracker $tracker, Context $ctx ): void {
		$tracker->on(
			'token',
			function ( array $d, int $index ) use ( $tracker, $ctx ): void {
				$t = $d['token'];
				if ( ! $t->is_name() || 'unqualified' !== $t->kind || 'parent' !== $t->name_lc() ) {
					return;
				}
				$next = $ctx->stream()->at( $index + 1 );
				if ( null === $next || T_DOUBLE_COLON !== $next->id ) {
					return;
				}
				$cls = $tracker->current_class();
				if ( null === $cls || null !== $cls['parent'] || 'trait' === $cls['kind'] ) {
					return;
				}
				$func   = $tracker->current_function();
				$method = null === $func ? '(class body)' : ( null === $func['name'] ? '{closure}' : $func['name'] );
				$ctx->report( 'parent_without_parent', '8.0', 'break', $t->line, $cls['name'] . '::' . $method, $cls['fqn'] . '::' . strtolower( $method ) );
			}
		);
	}
}

/**
 * Writes to the whole $GLOBALS array (a compile error since PHP 8.1, so no
 * runtime guard applies) and $GLOBALS passed to a by-reference parameter
 * of a built-in function (an error the call raises at runtime, so guards
 * apply).
 */
final class Globals_Write_Rule implements Rule {
	/**
	 * Stable rule id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'globals_write';
	}

	/**
	 * Registers the variable and call listeners.
	 *
	 * @param Scope_Tracker $tracker Tracker to listen on.
	 * @param Context       $ctx     Reporting context.
	 * @return void
	 */
	public function subscribe( Scope_Tracker $tracker, Context $ctx ): void {
		$tracker->on(
			'variable',
			function ( array $d, int $index ) use ( $ctx ): void {
				if ( '$GLOBALS' !== $d['name'] ) {
					return;
				}
				$stream = $ctx->stream();
				$next   = $stream->at( $index + 1 );
				if ( null === $next ) {
					return;
				}
				$detail = $this->assignment( $next );
				if ( null === $detail ) {
					return;
				}
				$ctx->report( 'globals_write', '8.1', 'break', $stream->at( $index )->line, $detail );
			}
		);
		$takers = Rule_Tables::globals_byref_takers();
		$tracker->on(
			'call',
			function ( array $d, int $index ) use ( $ctx, $takers ): void {
				$lc = ltrim( $d['lc'], '\\' );
				if ( ! isset( $takers[ $lc ] ) ) {
					return;
				}
				$stream = $ctx->stream();
				foreach ( $d['args']['ranges'] as $range ) {
					$only = $stream->at( $range[0] );
					if ( $range[0] !== $range[1] || null === $only || T_VARIABLE !== $only->id || '$GLOBALS' !== $only->text ) {
						continue;
					}
					if ( ! $ctx->is_guarded( $index, array( $lc ) ) ) {
						$ctx->report( 'globals_write', '8.1', 'break', $stream->at( $index )->line, $lc . '( $GLOBALS' );
					}
					return;
				}
			}
		);
	}

	/**
	 * The detail text when the token after $GLOBALS makes it an assignment target.
	 *
	 * @param Token $next Token after the variable.
	 * @return string|null
	 */
	private function assignment( Token $next ): ?string {
		if ( $next->is( '=' ) ) {
			return '$GLOBALS =';
		}
		$compound = array( 'T_CONCAT_EQUAL', 'T_PLUS_EQUAL', 'T_MINUS_EQUAL', 'T_MUL_EQUAL', 'T_DIV_EQUAL', 'T_MOD_EQUAL', 'T_POW_EQUAL', 'T_SL_EQUAL', 'T_SR_EQUAL', 'T_AND_EQUAL', 'T_OR_EQUAL', 'T_XOR_EQUAL', 'T_COALESCE_EQUAL' );
		foreach ( $compound as $name ) {
			if ( defined( $name ) && constant( $name ) === $next->id ) {
				return '$GLOBALS ' . $next->text;
			}
		}
		return null;
	}
}
