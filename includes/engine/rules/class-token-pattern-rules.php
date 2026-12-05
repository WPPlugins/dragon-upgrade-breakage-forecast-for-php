<?php
// This file holds the nine token-pattern rules and their shared helpers by design.
// phpcs:disable Generic.Files.OneObjectStructurePerFile.MultipleFound, WordPress.Files.FileName.InvalidClassFileName
/**
 * Rules that match a single token or a short token pattern.
 *
 * @package DragonPhpCompatibilityChecker
 */

namespace DragonPhpCompatibilityChecker\Engine\Rules;

use DragonPhpCompatibilityChecker\Engine\Context;
use DragonPhpCompatibilityChecker\Engine\Name_Resolver;
use DragonPhpCompatibilityChecker\Engine\Rule;
use DragonPhpCompatibilityChecker\Engine\Scope_Tracker;
use DragonPhpCompatibilityChecker\Engine\Token;
use DragonPhpCompatibilityChecker\Engine\Token_Stream;

defined( 'ABSPATH' ) || exit;

/**
 * Small helpers shared by the token-pattern rules.
 */
final class Token_Pattern_Rules {
	/**
	 * Longest detail kept.
	 */
	const CLIP = 60;

	/**
	 * Clips a detail string.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	public static function clip( string $text ): string {
		return strlen( $text ) > self::CLIP ? substr( $text, 0, self::CLIP ) . '...' : $text;
	}

	/**
	 * Tokens from $start to $end as source-like text: a space only between two word-like neighbours.
	 *
	 * @param Token_Stream $stream Stream.
	 * @param int          $start  First index.
	 * @param int          $end    Last index.
	 * @return string
	 */
	public static function join( Token_Stream $stream, int $start, int $end ): string {
		$out = '';
		for ( $i = $start; $i <= $end; $i++ ) {
			$t = $stream->at( $i );
			if ( null === $t ) {
				break;
			}
			$text = $t->text;
			if ( '' !== $out && '' !== $text && 1 === preg_match( '/[A-Za-z0-9_$\'"\\\\]$/', $out ) && 1 === preg_match( '/^[A-Za-z0-9_$\'"\\\\]/', $text ) ) {
				$out .= ' ';
			}
			$out .= $text;
		}
		return $out;
	}

	/**
	 * Whether the token is the lowercase name given (a leading backslash is ignored).
	 *
	 * @param Token|null $t       Token.
	 * @param string     $name_lc Lowercase name.
	 * @return bool
	 */
	public static function is_name( ?Token $t, string $name_lc ): bool {
		return null !== $t && Token::T_NAME === $t->id && $name_lc === $t->name_lc();
	}

	/**
	 * Whether the token is a member operator (the object or nullsafe arrow).
	 *
	 * @param Token|null $t Token.
	 * @return bool
	 */
	public static function is_member_op( ?Token $t ): bool {
		return null !== $t && ( T_OBJECT_OPERATOR === $t->id || Token::T_NULLSAFE === $t->id );
	}
}

/**
 * Follows quoted, backtick and heredoc strings through a stream of tokens
 * fed in order, so a rule can tell code from literal string text. The same
 * model the Scope_Tracker uses: the parts of a string are literal text and
 * simple interpolations; a curly or dollar-brace part is code again.
 */
final class Token_Pattern_String_Mode {
	/**
	 * Open strings, innermost last.
	 *
	 * @var array
	 */
	private $stack = array();

	/**
	 * Applies one token.
	 *
	 * @param Token_Stream $stream Stream.
	 * @param int          $i      Index of the token.
	 * @return int 0 for code outside any string, 1 for a string part (quotes, text, simple interpolations, braces of a curly part), 2 for code inside a curly part.
	 */
	public function feed( Token_Stream $stream, int $i ): int {
		$t = $stream->at( $i );
		if ( null === $t ) {
			return 0;
		}
		$k = count( $this->stack ) - 1;
		if ( $k >= 0 && ! $this->stack[ $k ]['code'] ) {
			$end = $this->stack[ $k ]['end'];
			if ( T_END_HEREDOC === $end ? T_END_HEREDOC === $t->id : ( 0 === $t->id && $end === $t->text ) ) {
				array_pop( $this->stack );
			} elseif ( T_CURLY_OPEN === $t->id || T_DOLLAR_OPEN_CURLY_BRACES === $t->id ) {
				$this->stack[] = array(
					'code'  => true,
					'close' => $stream->matching( $i ),
				);
			}
			return 1;
		}
		if ( $k >= 0 && $this->stack[ $k ]['close'] === $i ) {
			array_pop( $this->stack );
			return 1;
		}
		if ( 0 === $t->id && ( '"' === $t->text || '`' === $t->text || 'b"' === $t->text || 'B"' === $t->text ) ) {
			$this->stack[] = array(
				'code' => false,
				'end'  => '`' === $t->text ? '`' : '"',
			);
			return 1;
		}
		if ( T_START_HEREDOC === $t->id ) {
			$this->stack[] = array(
				'code' => false,
				'end'  => T_END_HEREDOC,
			);
			return 1;
		}
		return $k >= 0 ? 2 : 0;
	}

	/**
	 * Whether the last fed token opened a string (so it was a quote, backtick or heredoc start).
	 *
	 * @param int $before Stack depth before feeding the token.
	 * @return bool
	 */
	public function opened( int $before ): bool {
		return count( $this->stack ) > $before;
	}

	/**
	 * Current nesting depth.
	 *
	 * @return int
	 */
	public function depth(): int {
		return count( $this->stack );
	}
}

/**
 * The (real) and (unset) casts, removed in PHP 8.0. PHP refuses them while
 * compiling the file, so no runtime guard applies.
 */
final class Removed_Cast_Rule implements Rule {
	/**
	 * Stable rule id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'removed_cast';
	}

	/**
	 * Registers the cast listener.
	 *
	 * @param Scope_Tracker $tracker Tracker to listen on.
	 * @param Context       $ctx     Reporting context.
	 * @return void
	 */
	public function subscribe( Scope_Tracker $tracker, Context $ctx ): void {
		$tracker->on(
			'cast',
			static function ( array $data, int $index ) use ( $ctx ) {
				$text = (string) $data['text'];
				if ( '(real)' !== $text && '(unset)' !== $text ) {
					return;
				}
				if ( ! $ctx->applies( '8.0' ) ) {
					return;
				}
				$ctx->report( 'removed_cast', '8.0', 'break', $ctx->stream()->at( $index )->line, $text );
			}
		);
	}
}

/**
 * Curly-brace string and array offsets ($str{0}), removed in PHP 8.0. A
 * compile error, so no runtime guard applies.
 */
final class String_Curly_Offset_Rule implements Rule {
	/**
	 * Stable rule id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'string_curly_offset';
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
			static function ( array $data, int $index ) use ( $ctx ) {
				$t = $data['token'];
				if ( ! $t->is( '{' ) || $index < 1 || ! $ctx->applies( '8.0' ) ) {
					return;
				}
				$stream = $ctx->stream();
				$base   = $stream->at( $index - 1 );
				if ( ! $stream->adjacent( $index - 1, $index ) ) {
					return;
				}
				if ( T_VARIABLE === $base->id ) {
					$start = $index - 1;
				} elseif ( Token::T_NAME === $base->id && $index >= 3 && Token_Pattern_Rules::is_member_op( $stream->at( $index - 2 ) ) ) {
					$start = $index - 1;
					while ( $start >= 2 && Token_Pattern_Rules::is_member_op( $stream->at( $start - 1 ) ) ) {
						$before = $stream->at( $start - 2 );
						if ( T_VARIABLE !== $before->id && Token::T_NAME !== $before->id ) {
							break;
						}
						$start -= 2;
						if ( T_VARIABLE === $before->id ) {
							break;
						}
					}
				} else {
					return;
				}
				$ctx->report( 'string_curly_offset', '8.0', 'break', $t->line, Token_Pattern_Rules::join( $stream, $start, $index ) );
			}
		);
	}
}

/**
 * The backtick shell-exec operator, deprecated in PHP 8.5. PHP prints the
 * deprecation while compiling the file, so no runtime guard applies.
 */
final class Backtick_Rule implements Rule {
	/**
	 * Stable rule id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'backtick_operator';
	}

	/**
	 * Registers the token listener.
	 *
	 * @param Scope_Tracker $tracker Tracker to listen on.
	 * @param Context       $ctx     Reporting context.
	 * @return void
	 */
	public function subscribe( Scope_Tracker $tracker, Context $ctx ): void {
		$mode = new Token_Pattern_String_Mode();
		$tracker->on(
			'token',
			static function ( array $data, int $index ) use ( $ctx, $mode ) {
				$t      = $data['token'];
				$stream = $ctx->stream();
				$before = $mode->depth();
				$mode->feed( $stream, $index );
				if ( ! $t->is( '`' ) || ! $mode->opened( $before ) ) {
					return;
				}
				if ( ! $ctx->applies( '8.5' ) ) {
					return;
				}
				$close = $index + 1;
				$count = $stream->count();
				while ( $close < $count && ! $stream->at( $close )->is( '`' ) ) {
					++$close;
				}
				$body = '';
				for ( $j = $index + 1; $j < $close; $j++ ) {
					$body .= $stream->at( $j )->text;
				}
				$ctx->report( 'backtick_operator', '8.5', 'deprecated', $t->line, '`' . Token_Pattern_Rules::clip( trim( $body ) ) . '`' );
			}
		);
	}
}

/**
 * The ${var} string interpolation, deprecated in PHP 8.2. PHP prints the
 * deprecation while compiling the file, so no runtime guard applies.
 */
final class Dollar_Brace_Interpolation_Rule implements Rule {
	/**
	 * Stable rule id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'dollar_brace_interpolation';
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
			static function ( array $data, int $index ) use ( $ctx ) {
				$t = $data['token'];
				if ( T_DOLLAR_OPEN_CURLY_BRACES !== $t->id || ! $ctx->applies( '8.2' ) ) {
					return;
				}
				$stream = $ctx->stream();
				$close  = $stream->matching( $index );
				$end    = $close > $index ? $close : $index + 2;
				$ctx->report( 'dollar_brace_interpolation', '8.2', 'deprecated', $t->line, Token_Pattern_Rules::clip( Token_Pattern_Rules::join( $stream, $index, $end ) ) );
			}
		);
	}
}

/**
 * The (integer), (boolean), (double) and (binary) casts, deprecated in PHP
 * 8.5. PHP prints the deprecation while compiling the file, so no runtime
 * guard applies.
 */
final class Noncanonical_Cast_Rule implements Rule {
	/**
	 * Stable rule id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'noncanonical_cast';
	}

	/**
	 * Registers the cast listener.
	 *
	 * @param Scope_Tracker $tracker Tracker to listen on.
	 * @param Context       $ctx     Reporting context.
	 * @return void
	 */
	public function subscribe( Scope_Tracker $tracker, Context $ctx ): void {
		$names = array(
			'(integer)' => true,
			'(boolean)' => true,
			'(double)'  => true,
			'(binary)'  => true,
		);
		$tracker->on(
			'cast',
			static function ( array $data, int $index ) use ( $ctx, $names ) {
				$text = (string) $data['text'];
				if ( ! isset( $names[ $text ] ) || ! $ctx->applies( '8.5' ) ) {
					return;
				}
				$ctx->report( 'noncanonical_cast', '8.5', 'deprecated', $ctx->stream()->at( $index )->line, $text );
			}
		);
	}
}

/**
 * A semicolon ending a case or default label, deprecated in PHP 8.5. PHP
 * prints the deprecation while compiling the file, so no runtime guard
 * applies.
 */
final class Case_Semicolon_Rule implements Rule {
	/**
	 * Stable rule id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'case_semicolon';
	}

	/**
	 * Registers the case and default label listeners.
	 *
	 * @param Scope_Tracker $tracker Tracker to listen on.
	 * @param Context       $ctx     Reporting context.
	 * @return void
	 */
	public function subscribe( Scope_Tracker $tracker, Context $ctx ): void {
		$listener = static function ( array $data, int $index ) use ( $ctx ) {
			if ( ';' !== $data['terminator'] || ! $ctx->applies( '8.5' ) ) {
				return;
			}
			$stream = $ctx->stream();
			$start  = (int) $data['start'];
			$label  = Token_Pattern_Rules::join( $stream, $start, $index - 1 ) . ';';
			$ctx->report( 'case_semicolon', '8.5', 'deprecated', $stream->at( $start )->line, Token_Pattern_Rules::clip( $label ) );
		};
		$tracker->on( 'case_label', $listener );
		$tracker->on( 'default_label', $listener );
	}
}

/**
 * Shared scan for predefined variables that stopped existing or being set.
 *
 * Only implicit reads count: isset(), empty(), unset(), the left side of ??, a
 * write, a use () list entry or a static declaration are silent on real PHP,
 * and a file that assigns the variable anywhere is treated as handling it
 * itself. Reads are collected during the pass and reported at the file end.
 */
abstract class Token_Pattern_Variable_Rule implements Rule {
	/**
	 * Variable text => array( version, severity ).
	 *
	 * @return array
	 */
	abstract protected function variables(): array;

	/**
	 * Whether `global $var;` is itself reported (PHP 8.5 deprecates it).
	 *
	 * @return bool
	 */
	protected function reports_global(): bool {
		return false;
	}

	/**
	 * Whether PHP reports the read while compiling the file, so that no
	 * runtime guard (version check, existence check, early exit) applies.
	 *
	 * @return bool
	 */
	protected function compile_time(): bool {
		return false;
	}

	/**
	 * Whether a dim read passed straight to a call PHP cannot resolve at
	 * compile time is silent (PHP compiles it as a possible by-reference
	 * argument and prints nothing).
	 *
	 * @return bool
	 */
	protected function skips_unresolved_call_args(): bool {
		return false;
	}

	/**
	 * Registers the token, signature and file end listeners.
	 *
	 * @param Scope_Tracker $tracker Tracker to listen on.
	 * @param Context       $ctx     Reporting context.
	 * @return void
	 */
	public function subscribe( Scope_Tracker $tracker, Context $ctx ): void {
		$id        = $this->id();
		$variables = $this->variables();
		$globals   = $this->reports_global();
		$reads     = array();
		$assigned  = array();
		$declared  = array();
		$skip_args = $this->skips_unresolved_call_args();
		$compiled  = $this->compile_time();
		$tracker->on(
			'class_start',
			static function ( array $data ) use ( &$declared, $tracker ) {
				if ( 'anonymous' !== $data['kind'] && Token_Pattern_Variable_Rule::at_top_level( $tracker->blocks() ) ) {
					$declared[ 'class:' . $data['fqn'] ] = true;
				}
			}
		);
		$tracker->on(
			'function_signature',
			static function ( array $data ) use ( &$assigned, &$declared, $variables, $tracker ) {
				if ( null !== $data['name'] && ! $data['is_method'] && Token_Pattern_Variable_Rule::at_top_level( $tracker->blocks() ) ) {
					$declared[ strtolower( (string) $data['name'] ) ] = true;
				}
				foreach ( $data['params'] as $param ) {
					$name = '$' === substr( (string) $param['name'], 0, 1 ) ? (string) $param['name'] : '$' . $param['name'];
					if ( isset( $variables[ $name ] ) ) {
						$assigned[ $name ] = true;
					}
				}
			}
		);
		$tracker->on(
			'token',
			static function ( array $data, int $index ) use ( $ctx, $tracker, $variables, $globals, $skip_args, $compiled, &$declared, &$reads, &$assigned ) {
				$t = $data['token'];
				if ( T_VARIABLE !== $t->id || ! isset( $variables[ $t->text ] ) ) {
					return;
				}
				if ( ! $ctx->applies( $variables[ $t->text ][0] ) ) {
					return;
				}
				$stream = $ctx->stream();
				$prev   = $stream->at( $index - 1 );
				if ( null !== $prev && ( T_DOUBLE_COLON === $prev->id || T_STATIC === $prev->id ) ) {
					return;
				}
				if ( null !== $prev && T_GLOBAL === $prev->id && ! $globals ) {
					return;
				}
				$after = Token_Pattern_Variable_Rule::after_dims( $stream, $index );
				$next  = $stream->at( $after );
				if ( Token_Pattern_Variable_Rule::is_assignment( $next ) ) {
					$assigned[ $t->text ] = true;
					return;
				}
				if ( null !== $next && T_COALESCE === $next->id ) {
					return;
				}
				$opener = Token_Pattern_Variable_Rule::list_opener( $stream, $index );
				if ( null !== $opener && null !== $next && ( $next->is( ')' ) || $next->is( ',' ) ) ) {
					if ( T_ISSET === $opener->id || T_EMPTY === $opener->id || T_UNSET === $opener->id || T_USE === $opener->id ) {
						return;
					}
				}
				if ( $skip_args && Token_Pattern_Variable_Rule::is_unresolved_call_arg( $stream, $index, $after, $tracker->resolver(), $declared ) ) {
					return;
				}
				if ( ! $compiled && $ctx->is_guarded( $index, array( substr( $t->text, 1 ) ) ) ) {
					return;
				}
				$reads[] = array( $t->text, $index, $t->line );
			}
		);
		$tracker->on(
			'file_end',
			static function () use ( $ctx, $id, $variables, &$reads, &$assigned ) {
				foreach ( $reads as $read ) {
					if ( isset( $assigned[ $read[0] ] ) ) {
						continue;
					}
					list( $version, $severity ) = $variables[ $read[0] ];
					$ctx->report( $id, $version, $severity, $read[2], $read[0] );
				}
				$reads    = array();
				$assigned = array();
			}
		);
	}

	/**
	 * Whether every open block is the file or a namespace (a function declared
	 * there is bound before the code runs).
	 *
	 * @param array $blocks Open blocks.
	 * @return bool
	 */
	public static function at_top_level( array $blocks ): bool {
		foreach ( $blocks as $block ) {
			if ( 'file' !== $block['kind'] && 'namespace' !== $block['kind'] ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Whether a function is internal to the PHP running the scan.
	 *
	 * @param string $name_lc Lowercase name.
	 * @return bool
	 */
	private static function is_internal_function( string $name_lc ): bool {
		static $internal = null;
		if ( null === $internal ) {
			$internal = array_flip( get_defined_functions()['internal'] );
		}
		return isset( $internal[ $name_lc ] );
	}

	/**
	 * Whether the variable at $index (read with offsets up to $after) is, on
	 * its own, an argument of a call PHP cannot resolve at compile time: a
	 * method, static or variable call, new, an unqualified call inside a
	 * namespace, a qualified call, or an unqualified call to a function that
	 * is neither internal nor declared earlier in the file.
	 *
	 * @param Token_Stream $stream   Stream.
	 * @param int          $index    Variable index.
	 * @param int          $after    Index after the offsets.
	 * @param Name_Resolver $resolver Name resolver at the read.
	 * @param array        $declared Lowercase names of functions declared earlier, and 'class:' plus the fully qualified lowercase name of classes declared earlier.
	 * @return bool
	 */
	public static function is_unresolved_call_arg( $stream, int $index, int $after, Name_Resolver $resolver, array $declared ): bool {
		$next = $stream->at( $after );
		$prev = $stream->at( $index - 1 );
		if ( $after === $index + 1 || null === $next || null === $prev || ! ( $next->is( ',' ) || $next->is( ')' ) ) || ! ( $prev->is( '(' ) || $prev->is( ',' ) ) ) {
			return false;
		}
		$depth = 0;
		$open  = -1;
		for ( $j = $index - 1; $j >= 0; --$j ) {
			$t = $stream->at( $j );
			if ( null === $t ) {
				return false;
			}
			if ( $t->is( ')' ) || $t->is( ']' ) || $t->is( '}' ) ) {
				++$depth;
			} elseif ( $t->is( '(' ) || $t->is( '[' ) || $t->is( '{' ) ) {
				if ( 0 === $depth ) {
					if ( ! $t->is( '(' ) ) {
						return false;
					}
					$open = $j;
					break;
				}
				--$depth;
			}
		}
		$callee = $stream->at( $open - 1 );
		if ( $open < 1 || null === $callee ) {
			return false;
		}
		$before = $stream->at( $open - 2 );
		if ( null !== $before && T_DOUBLE_COLON === $before->id ) {
			// A static call resolves at compile time on self, static, parent or a class declared earlier.
			$class = $stream->at( $open - 3 );
			if ( null === $class || T_STATIC === $class->id ) {
				return false;
			}
			if ( Token::T_NAME !== $class->id ) {
				return true;
			}
			$lc = $class->name_lc();
			return 'self' !== $lc && 'parent' !== $lc && ! isset( $declared[ 'class:' . $resolver->resolve_class( $class->text ) ] );
		}
		if ( null !== $before && ( Token_Pattern_Rules::is_member_op( $before ) || T_NEW === $before->id ) ) {
			return Token::T_NAME === $callee->id || T_STATIC === $callee->id || T_VARIABLE === $callee->id;
		}
		if ( T_VARIABLE === $callee->id || $callee->is( ')' ) || $callee->is( ']' ) ) {
			return true;
		}
		if ( T_CLASS === $callee->id ) {
			return null !== $before && T_NEW === $before->id;
		}
		if ( Token::T_NAME !== $callee->id ) {
			return false;
		}
		if ( 'unqualified' !== $callee->kind ) {
			return 'fully_qualified' !== $callee->kind;
		}
		if ( '' !== $resolver->current_namespace() ) {
			return true;
		}
		$lc = $callee->name_lc();
		return ! isset( $declared[ $lc ] ) && ! self::is_internal_function( $lc );
	}

	/**
	 * Index of the token after a variable and any [..] offsets that follow it.
	 *
	 * @param Token_Stream $stream Stream.
	 * @param int          $index  Variable index.
	 * @return int
	 */
	public static function after_dims( $stream, int $index ): int {
		$i = $index + 1;
		while ( true ) {
			$t = $stream->at( $i );
			if ( null === $t || ! $t->is( '[' ) ) {
				return $i;
			}
			$depth = 0;
			while ( null !== $stream->at( $i ) ) {
				$c = $stream->at( $i++ );
				if ( $c->is( '[' ) ) {
					++$depth;
				} elseif ( $c->is( ']' ) && 0 === --$depth ) {
					break;
				}
			}
			if ( null === $stream->at( $i ) ) {
				return $i;
			}
		}
	}

	/**
	 * Whether a token is `=` or a compound assignment operator.
	 *
	 * @param Token|null $t Token.
	 * @return bool
	 */
	public static function is_assignment( $t ): bool {
		if ( null === $t ) {
			return false;
		}
		if ( $t->is( '=' ) ) {
			return true;
		}
		foreach ( array( 'T_COALESCE_EQUAL', 'T_PLUS_EQUAL', 'T_MINUS_EQUAL', 'T_MUL_EQUAL', 'T_DIV_EQUAL', 'T_CONCAT_EQUAL', 'T_MOD_EQUAL', 'T_POW_EQUAL', 'T_AND_EQUAL', 'T_OR_EQUAL', 'T_XOR_EQUAL', 'T_SL_EQUAL', 'T_SR_EQUAL' ) as $name ) {
			if ( defined( $name ) && constant( $name ) === $t->id ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * The token before the `(` that opens the list this variable sits in, when
	 * the list holds only variables, commas and & before it.
	 *
	 * @param Token_Stream $stream Stream.
	 * @param int          $index  Variable index.
	 * @return Token|null
	 */
	public static function list_opener( $stream, int $index ) {
		$j = $index - 1;
		while ( $j >= 0 ) {
			$t = $stream->at( $j );
			if ( null === $t ) {
				return null;
			}
			if ( T_VARIABLE === $t->id || $t->is( ',' ) || '&' === $t->text ) {
				--$j;
				continue;
			}
			if ( $t->is( '(' ) ) {
				return $stream->at( $j - 1 );
			}
			return null;
		}
		return null;
	}
}

/**
 * The $http_response_header variable, deprecated in PHP 8.5. PHP prints the
 * deprecation while compiling the file, so no runtime guard applies.
 */
final class Http_Response_Header_Rule extends Token_Pattern_Variable_Rule {
	/**
	 * Stable rule id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'http_response_header';
	}

	/**
	 * Variables this rule reports.
	 *
	 * @return array
	 */
	protected function variables(): array {
		return array( '$http_response_header' => array( '8.5', 'deprecated' ) );
	}

	/**
	 * PHP 8.5 deprecates the global statement for this variable too.
	 *
	 * @return bool
	 */
	protected function reports_global(): bool {
		return true;
	}

	/**
	 * The deprecation is a compile-time one.
	 *
	 * @return bool
	 */
	protected function compile_time(): bool {
		return true;
	}

	/**
	 * A dim read passed straight to a call PHP cannot resolve is silent.
	 *
	 * @return bool
	 */
	protected function skips_unresolved_call_args(): bool {
		return true;
	}
}

/**
 * $php_errormsg (gone in PHP 8.0) and $HTTP_RAW_POST_DATA (gone in PHP 7.0).
 */
final class Php_Errormsg_Rule extends Token_Pattern_Variable_Rule {
	/**
	 * Stable rule id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'php_errormsg';
	}

	/**
	 * Variables this rule reports.
	 *
	 * @return array
	 */
	protected function variables(): array {
		return array(
			'$php_errormsg'       => array( '8.0', 'break' ),
			'$HTTP_RAW_POST_DATA' => array( '7.0', 'break' ),
		);
	}
}

/**
 * Null used as an array offset or as the key of array_key_exists(), deprecated in PHP 8.5.
 */
final class Null_Array_Offset_Rule implements Rule {
	/**
	 * Stable rule id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'null_array_offset';
	}

	/**
	 * Whether the token at $index sits directly in an array literal: the
	 * nearest unmatched opener before it is a [ or the ( of array(), never
	 * the { of a match.
	 *
	 * @param Token_Stream $stream Stream.
	 * @param int          $index  Token index.
	 * @return bool
	 */
	public static function in_array_literal( $stream, int $index ): bool {
		$depth = 0;
		for ( $j = $index - 1; $j >= 0; --$j ) {
			$t = $stream->at( $j );
			if ( null === $t ) {
				return false;
			}
			if ( $t->is( ')' ) || $t->is( ']' ) || $t->is( '}' ) ) {
				++$depth;
			} elseif ( $t->is( '(' ) || $t->is( '[' ) || $t->is( '{' ) ) {
				if ( 0 === $depth ) {
					if ( $t->is( '[' ) ) {
						return true;
					}
					$before = $stream->at( $j - 1 );
					return $t->is( '(' ) && null !== $before && T_ARRAY === $before->id;
				}
				--$depth;
			}
		}
		return false;
	}

	/**
	 * Registers the token and call listeners.
	 *
	 * @param Scope_Tracker $tracker Tracker to listen on.
	 * @param Context       $ctx     Reporting context.
	 * @return void
	 */
	public function subscribe( Scope_Tracker $tracker, Context $ctx ): void {
		$mode = new Token_Pattern_String_Mode();
		$tracker->on(
			'token',
			static function ( array $data, int $index ) use ( $ctx, $mode ) {
				$t      = $data['token'];
				$stream = $ctx->stream();
				$kind   = $mode->feed( $stream, $index );
				if ( 1 === $kind || ! $ctx->applies( '8.5' ) ) {
					return;
				}
				if ( Token_Pattern_Rules::is_name( $t, 'null' ) ) {
					$arrow = $stream->at( $index + 1 );
					$prev  = $stream->at( $index - 1 );
					if ( null !== $arrow && T_DOUBLE_ARROW === $arrow->id && null !== $prev && ( $prev->is( '[' ) || $prev->is( ',' ) || $prev->is( '(' ) )
						&& Null_Array_Offset_Rule::in_array_literal( $stream, $index ) && ! $ctx->is_guarded( $index, array() ) ) {
						$ctx->report( 'null_array_offset', '8.5', 'deprecated', $t->line, $t->text . ' =>' );
					}
					return;
				}
				if ( ! $t->is( '[' ) ) {
					return;
				}
				$null  = $stream->at( $index + 1 );
				$close = $stream->at( $index + 2 );
				$base  = $stream->at( $index - 1 );
				if ( null === $base || ! Token_Pattern_Rules::is_name( $null, 'null' ) || null === $close || ! $close->is( ']' ) ) {
					return;
				}
				$is_access = T_VARIABLE === $base->id || Token::T_NAME === $base->id || T_CONSTANT_ENCAPSED_STRING === $base->id
					|| $base->is( ']' ) || $base->is( ')' ) || $base->is( '}' );
				if ( ! $is_access || $ctx->is_guarded( $index, array() ) ) {
					return;
				}
				$ctx->report( 'null_array_offset', '8.5', 'deprecated', $t->line, '[' . $null->text . ']' );
			}
		);
		$tracker->on(
			'call',
			static function ( array $data, int $index ) use ( $ctx ) {
				if ( 'array_key_exists' !== $data['lc'] || ! in_array( $data['kind'], array( 'unqualified', 'fully_qualified' ), true ) || ! $ctx->applies( '8.5' ) ) {
					return;
				}
				$ranges = $data['args']['ranges'];
				if ( empty( $ranges ) || $ranges[0][0] !== $ranges[0][1] ) {
					return;
				}
				$stream = $ctx->stream();
				$first  = $stream->at( $ranges[0][0] );
				if ( ! Token_Pattern_Rules::is_name( $first, 'null' ) || $ctx->is_guarded( $index, array( 'array_key_exists' ) ) ) {
					return;
				}
				$ctx->report( 'null_array_offset', '8.5', 'deprecated', $stream->at( $index )->line, $data['name'] . '( ' . $first->text );
			}
		);
	}
}
