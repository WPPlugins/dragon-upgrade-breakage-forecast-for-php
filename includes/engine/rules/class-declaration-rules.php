<?php // phpcs:disable WordPress.Files.FileName.InvalidClassFileName, Generic.Files.OneObjectStructurePerFile.MultipleFound -- seven small related rules share one file.
/**
 * Declaration rules: old-style constructors, __autoload, reserved names, the
 * class named underscore, names PHP 8.6 deprecates, parent:: without a
 * parent and $GLOBALS writes.
 *
 * @package DragonPhpCompatibilityChecker
 */

namespace DragonPhpCompatibilityChecker\Engine\Rules;

use DragonPhpCompatibilityChecker\Engine\Context;
use DragonPhpCompatibilityChecker\Engine\Rule;
use DragonPhpCompatibilityChecker\Engine\Rule_Tables;
use DragonPhpCompatibilityChecker\Engine\Scope_Tracker;
use DragonPhpCompatibilityChecker\Engine\Token;
use DragonPhpCompatibilityChecker\Engine\Token_Stream;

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
 * Names PHP 8.6 deprecates (https://wiki.php.net/rfc/deprecations_php_8_6):
 * "let" and "is" as the name of a class, interface, trait, enum, function or
 * global constant, as a class alias or as an imported name; "_" as a
 * constant name or as an imported class or constant name; "readonly" as a
 * function name; "namespace" as a class constant or enumeration case name.
 * Declarations and imports are reported while PHP compiles the file, so no
 * runtime guard applies; define() and class_alias() with a literal name
 * run at runtime, so guards apply. Methods, properties and class constants
 * named let, is or _ are fine. Inside a namespace, PHP 8.6 compares a
 * constant's own name exactly (const is, define( 'Ns\is' )), so IS or Let
 * there are silent; outside one any case counts (proven).
 */
final class Deprecated_Name_Rule implements Rule {
	/**
	 * Lowercase names deprecated for classes, functions, constants and aliases.
	 */
	const LET_IS = array( 'let', 'is' );

	/**
	 * Stable rule id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'deprecated_name';
	}

	/**
	 * Registers the listeners.
	 *
	 * @param Scope_Tracker $tracker Tracker to listen on.
	 * @param Context       $ctx     Reporting context.
	 * @return void
	 */
	public function subscribe( Scope_Tracker $tracker, Context $ctx ): void {
		$tracker->on(
			'class_start',
			static function ( array $record ) use ( $ctx ): void {
				if ( 'anonymous' === $record['kind'] || ! in_array( strtolower( $record['name'] ), self::LET_IS, true ) ) {
					return;
				}
				$ctx->report( 'deprecated_name', '8.6', 'deprecated', (int) $record['line'], $record['kind'] . ' ' . $record['name'] );
			}
		);
		$tracker->on(
			'function_signature',
			static function ( array $func ) use ( $ctx ): void {
				if ( $func['is_method'] || null === $func['name'] || ! in_array( strtolower( $func['name'] ), array( 'let', 'is', 'readonly' ), true ) ) {
					return;
				}
				$ctx->report( 'deprecated_name', '8.6', 'deprecated', (int) $func['line'], 'function ' . $func['name'] );
			}
		);
		$tracker->on(
			'import',
			static function ( array $d, int $index ) use ( $ctx ): void {
				$lc    = strtolower( $d['alias'] );
				$names = 'function' === $d['kind'] ? self::LET_IS : array( 'let', 'is', '_' );
				if ( ! in_array( $lc, $names, true ) ) {
					return;
				}
				$kind = 'class' === $d['kind'] ? '' : $d['kind'] . ' ';
				$ctx->report( 'deprecated_name', '8.6', 'deprecated', $ctx->stream()->at( $index )->line, 'use ' . $kind . $d['alias'] );
			}
		);
		$tracker->on(
			'token',
			static function ( array $d, int $index ) use ( $tracker, $ctx ): void {
				$t = $d['token'];
				if ( ( T_CONST !== $t->id && T_CASE !== $t->id ) || ! $ctx->applies( '8.6' ) ) {
					return;
				}
				$blocks = $tracker->blocks();
				$top    = $blocks[ count( $blocks ) - 1 ]['kind'];
				if ( 'class' === $top ) {
					self::class_constants( $ctx, $tracker, $index, T_CASE === $t->id );
				} elseif ( T_CONST === $t->id && ( 'file' === $top || 'namespace' === $top ) && self::starts_statement( $ctx->stream()->at( $index - 1 ) ) ) {
					self::global_constants( $ctx, $index );
				}
			}
		);
		$tracker->on(
			'call',
			static function ( array $d, int $index ) use ( $ctx ): void {
				$lc = ltrim( $d['lc'], '\\' );
				if ( ( 'define' !== $lc && 'class_alias' !== $lc ) || ! $ctx->applies( '8.6' ) || ! empty( $d['args']['unpack'] ) ) {
					return;
				}
				$resolved = $ctx->resolver()->resolve_function( $d['name'] );
				if ( ( $resolved['certain'] && $lc !== $resolved['fqn'] ) || $ctx->index()->has_function( $lc ) || ( ! $resolved['certain'] && $ctx->index()->has_function( (string) $resolved['fqn'] ) ) ) {
					return;
				}
				$position = 'define' === $lc ? 0 : 1;
				$ranges   = $d['args']['ranges'];
				if ( ! isset( $ranges[ $position ] ) || $ranges[ $position ][0] !== $ranges[ $position ][1] ) {
					return;
				}
				$stream = $ctx->stream();
				$name   = self::literal( $stream->at( $ranges[ $position ][0] ) );
				$short  = null === $name ? '' : (string) substr( $name, (int) strrpos( '\\' . $name, '\\' ) );
				// PHP 8.6 compares a namespaced constant's own name exactly, a global one and a class alias in any case (proven).
				if ( 'class_alias' === $lc || false === strpos( (string) $name, '\\' ) ) {
					$short = strtolower( $short );
				}
				$names = 'define' === $lc ? array( 'let', 'is', '_' ) : self::LET_IS;
				if ( ! in_array( $short, $names, true ) || $ctx->is_guarded( $index, array() ) ) {
					return;
				}
				$ctx->report( 'deprecated_name', '8.6', 'deprecated', $stream->at( $index )->line, $lc . "( '" . $name . "' )" );
			}
		);
	}

	/**
	 * Report the names of a const statement at the file or namespace level:
	 * let, is and _, in any case outside a namespace, exactly inside one.
	 *
	 * @param Context $ctx   Context.
	 * @param int     $index Index of 'const'.
	 * @return void
	 */
	private static function global_constants( Context $ctx, int $index ): void {
		$stream = $ctx->stream();
		$global = '' === $ctx->resolver()->current_namespace();
		foreach ( self::declared_names( $stream, $index ) as $at ) {
			$name = $stream->at( $at );
			// Outside a namespace the name is compared in any case; inside one, exactly.
			if ( in_array( $global ? strtolower( $name->text ) : $name->text, array( 'let', 'is', '_' ), true ) ) {
				$ctx->report( 'deprecated_name', '8.6', 'deprecated', $name->line, 'const ' . $name->text );
			}
		}
	}

	/**
	 * Report a class constant or enumeration case named namespace.
	 *
	 * @param Context       $ctx     Context.
	 * @param Scope_Tracker $tracker Tracker.
	 * @param int           $index   Index of 'const' or 'case'.
	 * @param bool          $is_case Whether it is an enumeration case.
	 * @return void
	 */
	private static function class_constants( Context $ctx, Scope_Tracker $tracker, int $index, bool $is_case ): void {
		$class = $tracker->current_class();
		if ( null === $class || ( $is_case && 'enum' !== $class['kind'] ) ) {
			return;
		}
		$stream = $ctx->stream();
		$found  = array();
		if ( $is_case ) {
			$next = $stream->at( $index + 1 );
			if ( null !== $next && T_NAMESPACE === $next->id ) {
				$found[] = $index + 1;
			}
		} else {
			foreach ( self::declared_names( $stream, $index ) as $at ) {
				if ( T_NAMESPACE === $stream->at( $at )->id ) {
					$found[] = $at;
				}
			}
		}
		$kind = 'anonymous' === $class['kind'] ? 'class' : $class['kind'];
		foreach ( $found as $at ) {
			$ctx->report( 'deprecated_name', '8.6', 'deprecated', $stream->at( $at )->line, ( $is_case ? 'case' : 'const' ) . ' namespace in ' . $kind . ' ' . $class['name'] );
		}
	}

	/**
	 * Most tokens one const statement is read for: a crafted file must not
	 * make every const read to the end of the file.
	 */
	const MAX_STATEMENT_TOKENS = 4096;

	/**
	 * Indexes of the names a const statement declares: each token directly
	 * before a top-level '=' up to the closing ';'. The read also stops at
	 * the next const keyword (no statement holds two) and after
	 * MAX_STATEMENT_TOKENS tokens.
	 *
	 * @param Token_Stream $stream Stream.
	 * @param int          $index Index of 'const'.
	 * @return int[]
	 */
	private static function declared_names( $stream, int $index ): array {
		$out   = array();
		$depth = 0;
		$last  = $index + self::MAX_STATEMENT_TOKENS;
		for ( $i = $index + 1; $i <= $last; $i++ ) {
			$t = $stream->at( $i );
			if ( null === $t || T_CONST === $t->id || ( 0 === $depth && ( $t->is( ';' ) || T_CLOSE_TAG === $t->id ) ) ) {
				return $out;
			}
			if ( $t->is( '(' ) || $t->is( '[' ) || $t->is( '{' ) ) {
				++$depth;
			} elseif ( $t->is( ')' ) || $t->is( ']' ) || $t->is( '}' ) ) {
				if ( 0 === $depth ) {
					return $out;
				}
				--$depth;
			} elseif ( 0 === $depth && $t->is( '=' ) && $i - 1 > $index ) {
				$out[] = $i - 1;
			}
		}
		return $out;
	}

	/**
	 * Whether the token before a keyword ends the previous statement.
	 *
	 * @param Token|null $prev Previous significant token.
	 * @return bool
	 */
	private static function starts_statement( $prev ): bool {
		return null === $prev || $prev->is( ';' ) || $prev->is( '{' ) || $prev->is( '}' ) || T_CLOSE_TAG === $prev->id || T_INLINE_HTML === $prev->id;
	}

	/**
	 * The value of a plain string literal token, or null.
	 *
	 * @param Token|null $t Token.
	 * @return string|null
	 */
	private static function literal( $t ): ?string {
		if ( null === $t || T_CONSTANT_ENCAPSED_STRING !== $t->id || strlen( $t->text ) < 2 ) {
			return null;
		}
		$body = substr( $t->text, 1, -1 );
		if ( "'" === $t->text[0] ) {
			return str_replace( array( '\\\\', "\\'" ), array( '\\', "'" ), $body );
		}
		if ( false !== strpos( $body, '$' ) || 1 === preg_match( '/\\\\[^\\\\]/', $body ) ) {
			return null;
		}
		return str_replace( '\\\\', '\\', $body );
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
