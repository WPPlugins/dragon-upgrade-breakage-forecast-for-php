<?php
/**
 * Decides whether a position is protected by a PHP version check or an
 * existence check.
 *
 * @package DragonPhpCompatibilityChecker
 */

namespace DragonPhpCompatibilityChecker\Engine;

defined( 'ABSPATH' ) || exit;

/**
 * Answers, during a Scope_Tracker run, whether the token a rule is about to
 * report sits behind a guard. Missing a guard produces a false positive, so
 * every doubtful case counts as guarded.
 *
 * A position is guarded when any of these holds:
 * - An enclosing block has a condition (if, elseif, switch, match body,
 *   loops) or a chain of preceding conditions (elseif, else) that guards.
 *   The condition of an elseif itself inherits the earlier conditions of
 *   its chain (see chain_guards()).
 *   Both sides of a check count: which branch runs on old PHP is unknown.
 * - On the expression path to the position, a left operand of &&, ||,
 *   'and' or 'or', the part before a ternary '?', or an arm condition of
 *   an enclosing match body guards. The path is followed through every
 *   open bracket; an argument or statement ended by ',' or ';' before the
 *   position does not count (except arms: a later arm of a match body is
 *   guarded by an earlier guarding arm, as an else is). Closures are
 *   followed outward, so a guard around a closure covers its body.
 * - An enclosing block holds an early exit (an if without else that ends
 *   in return, throw, exit, break or continue) completed before the
 *   position whose condition guards. Exits on the file or a namespace do
 *   not reach into a named function or a named class declared directly at
 *   that level: those are hoisted and callable from elsewhere.
 *
 * See range_guards() for what makes a token range a guard. Read from a
 * live position (not through range_guards()), a range also guards when it
 * holds a local variable assigned once from a version check and never
 * written otherwise (see is_version_variable()). The body (not the else)
 * of an if or elseif is also guarded when its condition requires a value
 * that only version-guarded code sets (see tests_version_value()).
 */
final class Guard_Detector {
	/**
	 * Pass this among the names to accept is_resource() as a guard.
	 */
	const RESOURCE = 'is_resource()';

	/**
	 * Constants that make a range a version check.
	 */
	private const VERSION_NAMES = array(
		'php_version_id'    => true,
		'php_version'       => true,
		'php_major_version' => true,
		'php_minor_version' => true,
	);

	/**
	 * Existence checks => index of the argument naming the symbol.
	 */
	private const EXISTS_CALLS = array(
		'function_exists'  => 0,
		'is_callable'      => 0,
		'defined'          => 0,
		'extension_loaded' => 0,
		'class_exists'     => 0,
		'interface_exists' => 0,
		'method_exists'    => 1,
	);

	/**
	 * Core functions added in a known PHP version => that version. On a
	 * target at or above the version, function_exists() of one is true, so
	 * the code that runs only when it is false is dead (see
	 * dead_on_target()). Below the version the function may be missing or
	 * polyfilled, so nothing is known. Kept to the replacements PHP's
	 * deprecations point to and the common polyfilled functions.
	 */
	private const NEWER_FUNCTIONS = array(
		'str_contains'                   => '8.0',
		'str_starts_with'                => '8.0',
		'str_ends_with'                  => '8.0',
		'get_debug_type'                 => '8.0',
		'array_is_list'                  => '8.1',
		'stream_context_set_options'     => '8.3',
		'mb_str_pad'                     => '8.3',
		'json_validate'                  => '8.3',
		'http_get_last_response_headers' => '8.4',
		'array_find'                     => '8.4',
		'array_find_key'                 => '8.4',
		'array_any'                      => '8.4',
		'array_all'                      => '8.4',
	);

	/**
	 * Tracker whose live state describes the position.
	 *
	 * @var Scope_Tracker
	 */
	private $tracker;

	/**
	 * Target PHP version of the current is_guarded() call ('' when unknown).
	 *
	 * @var string
	 */
	private $target = '';

	/**
	 * Innermost opener enclosing each token (-1 for none), built on first use.
	 *
	 * @var int[]|null
	 */
	private $parent = null;

	/**
	 * Closer index => opener index, built with $parent.
	 *
	 * @var int[]
	 */
	private $opener = array();

	/**
	 * Indices of every T_VARIABLE token by text, built on first use.
	 *
	 * @var array|null
	 */
	private $vars = null;

	/**
	 * Scope key => whether the scope holds code that can write any local
	 * variable (see scope_bad()).
	 *
	 * @var bool[]
	 */
	private $bad_scopes = array();

	/**
	 * Scope key and variable => end of its version assignment, or -1 (see
	 * version_assignment()).
	 *
	 * @var int[]
	 */
	private $version_vars = array();

	/**
	 * Scope key and variable => 'null' or 'false' (the literals it is
	 * given outside version checks), or '' when it does not qualify (see
	 * version_value()).
	 *
	 * @var string[]
	 */
	private $version_values = array();

	/**
	 * Internal function name => by-reference flags of its parameters, or
	 * null when it is not an internal function of the running PHP.
	 *
	 * @var array
	 */
	private $param_refs = array();

	/**
	 * Constructor.
	 *
	 * @param Scope_Tracker $tracker Tracker; is_guarded() must be called from one of its listeners.
	 */
	public function __construct( Scope_Tracker $tracker ) {
		$this->tracker = $tracker;
	}

	/**
	 * Whether the token at $index is guarded for the given names. Call it
	 * from a tracker listener, while the block stack describes $index.
	 *
	 * @param int      $index    Significant index of the token being reported.
	 * @param string[] $names_lc Symbol names an existence check may name (case-insensitive), optionally self::RESOURCE.
	 * @param string   $target   Target PHP version, for checks whose value it fixes (see dead_on_target()); '' skips them.
	 * @return bool
	 */
	public function is_guarded( int $index, array $names_lc, string $target = '' ): bool {
		$this->target = $target;
		$names        = self::name_set( $names_lc );
		$stream       = $this->tracker->stream();
		$blocks       = $this->tracker->blocks();
		$count        = count( $blocks );

		foreach ( $blocks as $b ) {
			if ( null !== $b['cond'] && self::scan( $stream, $b['cond'][0], $b['cond'][1], $names, $this ) ) {
				return true;
			}
			foreach ( $b['cond_chain'] as $cond ) {
				if ( null !== $cond && self::scan( $stream, $cond[0], $cond[1], $names, $this ) ) {
					return true;
				}
			}
		}

		for ( $k = 0; $k < $count; $k++ ) {
			if ( ! $blocks[ $k ]['early_exits'] || self::hoisted_below( $blocks, $k ) ) {
				continue;
			}
			foreach ( $blocks[ $k ]['early_exits'] as $exit ) {
				if ( $exit['end'] < $index && self::scan( $stream, $exit['cond'][0], $exit['cond'][1], $names, $this ) ) {
					return true;
				}
			}
		}

		foreach ( $blocks as $b ) {
			if ( ( 'if' === $b['kind'] || 'elseif' === $b['kind'] ) && null !== $b['cond'] && $this->tests_version_value( $b['cond'][0], $b['cond'][1] ) ) {
				return true;
			}
		}

		if ( '' !== $target && $this->dead_on_target( $stream, $blocks, $index ) ) {
			return true;
		}

		return $this->path_guards( $stream, $blocks, $index, $names );
	}

	/**
	 * Whether the inclusive range of significant tokens holds a guard: a
	 * PHP_VERSION_ID, PHP_VERSION, PHP_MAJOR_VERSION or PHP_MINOR_VERSION
	 * name or a phpversion() call (so any version_compare() on them too);
	 * function_exists, is_callable, defined, extension_loaded,
	 * class_exists or interface_exists (first argument) or method_exists
	 * (second argument) given one string literal naming one of $names_lc;
	 * or is_resource() when self::RESOURCE is among the names. A member
	 * name (after an object, nullsafe or static member operator) is never
	 * a guard. Negation does not matter. Names compare case-insensitively,
	 * with escaped backslashes collapsed and leading backslashes removed.
	 *
	 * @param Token_Stream $stream   Stream.
	 * @param int          $start    First index.
	 * @param int          $end      Last index.
	 * @param string[]     $names_lc Names an existence check may name, optionally self::RESOURCE.
	 * @return bool
	 */
	public static function range_guards( Token_Stream $stream, int $start, int $end, array $names_lc ): bool {
		return self::scan( $stream, $start, $end, self::name_set( $names_lc ) );
	}

	/**
	 * Lowercased name set.
	 *
	 * @param array $names Names.
	 * @return array Name => true.
	 */
	private static function name_set( array $names ): array {
		$set = array();
		foreach ( $names as $name ) {
			$set[ strtolower( (string) $name ) ] = true;
		}
		return $set;
	}

	/**
	 * Scan a range for a guard (see range_guards()).
	 *
	 * @param Token_Stream $stream Stream.
	 * @param int          $start  First index.
	 * @param int          $end    Last index.
	 * @param array        $names    Lowercased name set.
	 * @param self|null    $detector Detector whose position resolves version variables, or null.
	 * @return bool
	 */
	private static function scan( Token_Stream $stream, int $start, int $end, array $names, ?self $detector = null ): bool {
		$start = max( 0, $start );
		$end   = min( $end, $stream->count() - 1 );
		for ( $j = $start; $j <= $end; $j++ ) {
			$t = $stream->at( $j );
			if ( null === $t || ( Token::T_NAME !== $t->id && T_VARIABLE !== $t->id ) ) {
				continue;
			}
			$prev = $stream->at( $j - 1 );
			if ( null !== $prev && ( T_OBJECT_OPERATOR === $prev->id || Token::T_NULLSAFE === $prev->id || T_DOUBLE_COLON === $prev->id ) ) {
				continue;
			}
			if ( T_VARIABLE === $t->id ) {
				if ( null !== $detector && $detector->is_version_variable( $j ) ) {
					return true;
				}
				continue;
			}
			$lc = $t->name_lc();
			if ( isset( self::VERSION_NAMES[ $lc ] ) ) {
				return true;
			}
			$next = $stream->at( $j + 1 );
			if ( null === $next || ! $next->is( '(' ) ) {
				continue;
			}
			if ( 'phpversion' === $lc ) {
				return true;
			}
			if ( 'is_resource' === $lc && isset( $names[ self::RESOURCE ] ) ) {
				return true;
			}
			if ( isset( self::EXISTS_CALLS[ $lc ] ) && self::names_symbol( $stream, $j + 1, self::EXISTS_CALLS[ $lc ], $names ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * The value on PHP 8 of the comparison the LIBXML_VERSION name at $j
	 * is one side of, within $start..$end, or null when it is not fixed.
	 * PHP 8.0 requires libxml 2.9.0 (php-src UPGRADING 8.0, LibXML), so
	 * there LIBXML_VERSION >= 20900: LIBXML_VERSION < N (N <= 20900) and
	 * <= N (N <= 20899) are false, > N (N <= 20899) and >= N (N <= 20900)
	 * are true, and likewise with the operands swapped. N is a plain
	 * decimal integer literal, and neither operand may be bound tighter by
	 * a neighbouring operator (!, arithmetic, a cast): the tokens around
	 * the comparison must be ones that bind looser than it.
	 *
	 * @param Token_Stream $stream Stream.
	 * @param int          $j      Index of the LIBXML_VERSION name.
	 * @param int          $start  First index of the range.
	 * @param int          $end    Last index of the range.
	 * @return bool|null
	 */
	private static function libxml_value( Token_Stream $stream, int $j, int $start, int $end ): ?bool {
		$t = $stream->at( $j );
		if ( ! self::global_name( $t ) || 'libxml_version' !== $t->name_lc() ) {
			return null;
		}
		$next = $stream->at( $j + 1 );
		$prev = $stream->at( $j - 1 );
		$ops  = array(
			'<'  => '>',
			'>'  => '<',
			'<=' => '>=',
			'>=' => '<=',
		);
		if ( null !== $next && $j + 2 <= $end && isset( $ops[ $next->text ] ) && self::binds_looser( $prev ) && self::ends_operand( $stream->at( $j + 3 ) ) ) {
			$op    = $next->text;
			$limit = self::decimal( $stream->at( $j + 2 ) );
		} elseif ( null !== $prev && $j - 2 >= $start && isset( $ops[ $prev->text ] ) && self::binds_looser( $stream->at( $j - 3 ) ) && self::ends_operand( $next ) ) {
			$op    = $ops[ $prev->text ];
			$limit = self::decimal( $stream->at( $j - 2 ) );
		} else {
			return null;
		}
		if ( null === $limit ) {
			return null;
		}
		$fixed = array(
			'<'  => $limit <= 20900 ? false : null,
			'<=' => $limit <= 20899 ? false : null,
			'>'  => $limit <= 20899 ? true : null,
			'>=' => $limit <= 20900 ? true : null,
		);
		return $fixed[ $op ];
	}

	/**
	 * The value of a plain decimal integer literal (underscores allowed),
	 * or null.
	 *
	 * @param Token|null $t Token.
	 * @return int|null
	 */
	private static function decimal( ?Token $t ): ?int {
		if ( null === $t || T_LNUMBER !== $t->id ) {
			return null;
		}
		$digits = str_replace( '_', '', $t->text );
		if ( ! ctype_digit( $digits ) || ( strlen( $digits ) > 1 && '0' === $digits[0] ) ) {
			return null;
		}
		return (int) $digits;
	}

	/**
	 * Whether a token before a comparison's left operand leaves the
	 * operand to the comparison: an opening bracket, a separator, a
	 * boolean, ternary, coalesce or assignment operator, or a keyword that
	 * starts an expression.
	 *
	 * @param Token|null $t Token before the operand.
	 * @return bool
	 */
	private static function binds_looser( ?Token $t ): bool {
		if ( null === $t ) {
			return true;
		}
		if ( 0 === $t->id ) {
			return in_array( $t->text, array( '(', '[', ',', ';', '{', '}', '?', ':', '=' ), true );
		}
		return in_array( $t->id, self::looser_ids(), true )
			|| in_array( $t->id, array( T_RETURN, T_ECHO, T_PRINT, T_OPEN_TAG ), true )
			|| in_array( $t->id, self::assign_ids(), true );
	}

	/**
	 * Whether a token after a comparison's right operand ends the operand:
	 * a closing bracket, a separator, or a boolean, ternary or coalesce
	 * operator.
	 *
	 * @param Token|null $t Token after the operand.
	 * @return bool
	 */
	private static function ends_operand( ?Token $t ): bool {
		if ( null === $t ) {
			return true;
		}
		if ( 0 === $t->id ) {
			return in_array( $t->text, array( ')', ']', ',', ';', '?', ':' ), true );
		}
		return in_array( $t->id, self::looser_ids(), true ) || T_CLOSE_TAG === $t->id;
	}

	/**
	 * Operator token ids that bind looser than a comparison.
	 *
	 * @return int[]
	 */
	private static function looser_ids(): array {
		return array( T_BOOLEAN_AND, T_BOOLEAN_OR, T_LOGICAL_AND, T_LOGICAL_OR, T_LOGICAL_XOR, T_COALESCE, T_DOUBLE_ARROW );
	}

	/**
	 * Compound assignment token ids.
	 *
	 * @return int[]
	 */
	private static function assign_ids(): array {
		return array(
			T_PLUS_EQUAL,
			T_MINUS_EQUAL,
			T_MUL_EQUAL,
			T_DIV_EQUAL,
			T_CONCAT_EQUAL,
			T_MOD_EQUAL,
			T_AND_EQUAL,
			T_OR_EQUAL,
			T_XOR_EQUAL,
			T_SL_EQUAL,
			T_SR_EQUAL,
			T_POW_EQUAL,
			T_COALESCE_EQUAL,
		);
	}

	/**
	 * Whether argument $arg of the call opening at $open is one string
	 * literal naming a symbol in $names.
	 *
	 * @param Token_Stream $stream Stream.
	 * @param int          $open   Index of the call's '('.
	 * @param int          $arg    Argument index.
	 * @param array        $names  Lowercased name set.
	 * @return bool
	 */
	private static function names_symbol( Token_Stream $stream, int $open, int $arg, array $names ): bool {
		$value = self::literal_arg( $stream, $open, $arg );
		return null !== $value && isset( $names[ $value ] );
	}

	/**
	 * The symbol named by argument $arg of the call opening at $open when
	 * that argument is one string literal: lowercased, with escaped
	 * backslashes collapsed and leading backslashes removed. Null
	 * otherwise.
	 *
	 * @param Token_Stream $stream Stream.
	 * @param int          $open   Index of the call's '('.
	 * @param int          $arg    Argument index.
	 * @return string|null
	 */
	private static function literal_arg( Token_Stream $stream, int $open, int $arg ): ?string {
		$args = $stream->args( $open );
		if ( ! isset( $args['ranges'][ $arg ] ) ) {
			return null;
		}
		$range = $args['ranges'][ $arg ];
		$t     = $stream->at( $range[0] );
		if ( $range[0] !== $range[1] || null === $t || T_CONSTANT_ENCAPSED_STRING !== $t->id ) {
			return null;
		}
		$text = $t->text;
		if ( 'b' === $text[0] || 'B' === $text[0] ) {
			$text = substr( $text, 1 );
		}
		return strtolower( ltrim( str_replace( '\\\\', '\\', (string) substr( $text, 1, -1 ) ), '\\' ) );
	}

	/**
	 * Whether early exits on block $k stop short of the position: $k is the
	 * file or a namespace and the next enclosing block is a named function
	 * or named class declared directly in it.
	 *
	 * @param array $blocks Block stack.
	 * @param int   $k      Block index.
	 * @return bool
	 */
	private static function hoisted_below( array $blocks, int $k ): bool {
		if ( ! isset( $blocks[ $k + 1 ] ) || ( 'file' !== $blocks[ $k ]['kind'] && 'namespace' !== $blocks[ $k ]['kind'] ) ) {
			return false;
		}
		$child = $blocks[ $k + 1 ];
		return 'function' === $child['kind'] || ( 'class' === $child['kind'] && ! $child['expr'] );
	}

	/**
	 * Whether a guarding operand lies on the expression path to $index.
	 * Each enclosing block contributes the part of its current statement
	 * before the next block opens. A block that shares its parent's
	 * statement (arrow function, match and expression bodies) contributes
	 * the part after its opener, and the parent the part before it.
	 *
	 * @param Token_Stream $stream Stream.
	 * @param array        $blocks Block stack.
	 * @param int          $index  Position.
	 * @param array        $names  Lowercased name set.
	 * @return bool
	 */
	private function path_guards( Token_Stream $stream, array $blocks, int $index, array $names ): bool {
		$this->index_brackets( $stream );
		$end = $index;
		for ( $k = count( $blocks ) - 1; $k >= 0; $k-- ) {
			$b      = $blocks[ $k ];
			$shares = $k > 0 && $b['stmt'] >= 0 && $b['stmt'] === $blocks[ $k - 1 ]['stmt'];
			$start  = $shares || $b['stmt'] < 0 ? $b['open'] + 1 : $b['stmt'];
			if ( $start < $end && $this->segment_guards( $stream, $start, $end, $names, 'match' === $b['kind'] ) ) {
				return true;
			}
			$end = $b['open'];
		}
		return false;
	}

	/**
	 * Whether a guarding operand precedes $end within $start..$end - 1 on
	 * the path to $end. Walks backward one bracket level at a time: in each
	 * level, from the token before the path to the nearest ',' or ';' (the
	 * start of the current argument or statement), jumping over closed
	 * groups, and tests the part before the last &&, ||, 'and', 'or' or
	 * '?'. A match body at the base level ($in_match) is read by arms_guard().
	 * Cost: the length of the current argument at each level.
	 *
	 * @param Token_Stream $stream   Stream.
	 * @param int          $start    First index of the statement part.
	 * @param int          $end      Index the path leads to (excluded).
	 * @param array        $names    Lowercased name set.
	 * @param bool         $in_match Whether the base level is a match body.
	 * @return bool
	 */
	private function segment_guards( Token_Stream $stream, int $start, int $end, array $names, bool $in_match ): bool {
		$cur = $end;
		while ( true ) {
			$frame = $this->parent[ $cur ] ?? -1;
			$base  = $frame < $start;
			$lower = $base ? $start : $frame + 1;
			if ( $base && $in_match ) {
				return $this->arms_guard( $stream, $lower, $cur, $names );
			}
			if ( $base && $this->chain_guards( $stream, $lower, $cur, $names ) ) {
				return true;
			}
			$last = -1;
			for ( $j = $cur - 1; $j >= $lower; $j-- ) {
				if ( isset( $this->opener[ $j ] ) ) {
					if ( $this->opener[ $j ] < $lower ) {
						break;
					}
					$j = $this->opener[ $j ];
					continue;
				}
				$t  = $stream->at( $j );
				$id = $t->id;
				if ( 0 === $id && ( ',' === $t->text || ';' === $t->text ) ) {
					$lower = $j + 1;
					break;
				}
				if ( $last < 0 && ( T_BOOLEAN_AND === $id || T_BOOLEAN_OR === $id || T_LOGICAL_AND === $id || T_LOGICAL_OR === $id
					|| ( 0 === $id && '?' === $t->text ) ) ) {
					$last = $j;
				}
			}
			if ( $last >= 0 && self::scan( $stream, $lower, $last - 1, $names, $this ) ) {
				return true;
			}
			if ( $base ) {
				return false;
			}
			$cur = $frame;
		}
	}

	/**
	 * Whether $open is the '(' of an elseif (or 'else if') condition whose
	 * chain has a guarding earlier condition. The block of that link is not
	 * pushed yet while its condition is walked, so the earlier conditions
	 * are read from the tokens: walking back to the chain's 'if' at
	 * $lower, every '( ... )' group right after an elseif, an 'else if' or
	 * that first 'if' is a link's condition. Alternative-syntax ifs nested
	 * in an earlier body are skipped by counting endif. Cost: the length
	 * of the chain at its own level.
	 *
	 * @param Token_Stream $stream Stream.
	 * @param int          $lower  Start of the statement holding the chain.
	 * @param int          $open   Index the path leads to.
	 * @param array        $names  Lowercased name set.
	 * @return bool
	 */
	private function chain_guards( Token_Stream $stream, int $lower, int $open, array $names ): bool {
		$t = $stream->at( $open );
		if ( null === $t || ! $t->is( '(' ) || ! self::is_chain_link( $stream, $open - 1 ) ) {
			return false;
		}
		$depth = 0;
		for ( $j = $open - 2; $j >= $lower; $j-- ) {
			$u = $stream->at( $j );
			if ( T_ENDIF === $u->id ) {
				++$depth;
				continue;
			}
			if ( ! isset( $this->opener[ $j ] ) ) {
				continue;
			}
			$o = $this->opener[ $j ];
			if ( $o < $lower ) {
				return false;
			}
			$close = $j;
			$j     = $o;
			if ( ! $u->is( ')' ) ) {
				continue;
			}
			$after = $stream->at( $close + 1 );
			$alt   = null !== $after && $after->is( ':' );
			$key   = $stream->at( $o - 1 );
			if ( null !== $key && T_IF === $key->id && $depth > 0 && $alt && ! self::is_chain_link( $stream, $o - 1 ) ) {
				--$depth;
				continue;
			}
			if ( 0 === $depth && ( self::is_chain_link( $stream, $o - 1 ) || ( null !== $key && T_IF === $key->id && $o - 1 === $lower ) )
				&& self::scan( $stream, $o + 1, $close - 1, $names, $this ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Whether the token at $k is an elseif, or the 'if' of an 'else if'.
	 *
	 * @param Token_Stream $stream Stream.
	 * @param int          $k      Index.
	 * @return bool
	 */
	private static function is_chain_link( Token_Stream $stream, int $k ): bool {
		$t = $stream->at( $k );
		if ( null === $t ) {
			return false;
		}
		if ( T_ELSEIF === $t->id ) {
			return true;
		}
		$prev = $stream->at( $k - 1 );
		return T_IF === $t->id && null !== $prev && T_ELSE === $prev->id;
	}

	/**
	 * Whether a match body guards the position at $end: an arm condition
	 * before it guards (a later arm is covered by an earlier guarding arm,
	 * as an else is by its if), or, in the arm holding $end, the part
	 * before the last &&, ||, 'and', 'or', '?' or '=>'. Arm bodies of
	 * other arms do not count.
	 *
	 * @param Token_Stream $stream Stream.
	 * @param int          $lower  First index inside the body.
	 * @param int          $end    Index the path leads to (excluded).
	 * @param array        $names  Lowercased name set.
	 * @return bool
	 */
	private function arms_guard( Token_Stream $stream, int $lower, int $end, array $names ): bool {
		$arm     = $lower;
		$in_cond = true;
		$last    = -1;
		for ( $j = $lower; $j < $end; $j++ ) {
			$close = $stream->matching( $j );
			if ( $close > $j ) {
				$j = $close;
				continue;
			}
			$t  = $stream->at( $j );
			$id = $t->id;
			if ( 0 === $id && ',' === $t->text ) {
				if ( ! $in_cond ) {
					$arm     = $j + 1;
					$in_cond = true;
					$last    = -1;
				}
			} elseif ( T_DOUBLE_ARROW === $id && $in_cond ) {
				if ( self::scan( $stream, $arm, $j - 1, $names, $this ) ) {
					return true;
				}
				$in_cond = false;
				$last    = $j;
			} elseif ( T_BOOLEAN_AND === $id || T_BOOLEAN_OR === $id || T_LOGICAL_AND === $id || T_LOGICAL_OR === $id || ( 0 === $id && '?' === $t->text ) ) {
				$last = $j;
			}
		}
		return $last >= 0 && self::scan( $stream, $arm, $last - 1, $names, $this );
	}

	/**
	 * Index the stream's brackets once: the innermost opener enclosing each
	 * token, and the opener of each closer. An opener without a closer runs
	 * to the end of its enclosing group, or of the file.
	 *
	 * @param Token_Stream $stream Stream (the tracker's, fixed for this detector).
	 * @return void
	 */
	private function index_brackets( Token_Stream $stream ): void {
		if ( null !== $this->parent ) {
			return;
		}
		$this->parent = array();
		$this->opener = array();
		$stack        = array();
		$top          = -1;
		$n            = $stream->count();
		for ( $j = 0; $j < $n; $j++ ) {
			while ( $top >= 0 && $stack[ $top ][1] <= $j ) {
				array_pop( $stack );
				--$top;
			}
			$this->parent[ $j ] = $top >= 0 ? $stack[ $top ][0] : -1;
			$t                  = $stream->at( $j );
			if ( ( 0 === $t->id && ( '(' === $t->text || '[' === $t->text || '{' === $t->text ) ) || T_CURLY_OPEN === $t->id || T_DOLLAR_OPEN_CURLY_BRACES === $t->id ) {
				$close = $stream->matching( $j );
				if ( $close > $j ) {
					$this->opener[ $close ] = $j;
				} else {
					$close = $top >= 0 ? $stack[ $top ][1] : PHP_INT_MAX;
				}
				$stack[] = array( $j, $close );
				++$top;
			}
		}
	}

	/**
	 * Whether the variable at $j (inside a condition or operand being read
	 * for a guard) holds a PHP version check or the PHP version: in the
	 * local scope holding $j, it is assigned exactly once, by a statement directly in that
	 * scope (not inside a loop, a branch or any other block) that ends
	 * before $j, from a version check (see is_version_check()), and every
	 * other occurrence only reads it (see occurrence()). A scope with code
	 * that can write any local variable never qualifies (see scope_bad()),
	 * nor does a parameter or closure use() of the same name.
	 *
	 * @param int $j Index of the T_VARIABLE token.
	 * @return bool
	 */
	public function is_version_variable( int $j ): bool {
		$t    = $this->tracker->stream()->at( $j );
		$name = null === $t ? '' : $t->text;
		if ( '' === $name || '$this' === $name || '$GLOBALS' === $name ) {
			return false;
		}
		$scope = $this->scope_of( $j );
		if ( null === $scope ) {
			return false;
		}
		$key = $scope['key'] . ' ' . $name;
		if ( ! isset( $this->version_vars[ $key ] ) ) {
			// A right side reading the variable itself must not recurse.
			$this->version_vars[ $key ] = -1;
			$this->version_vars[ $key ] = $this->version_assignment( $scope, $name );
		}
		$end = $this->version_vars[ $key ];
		return $end >= 0 && $end < $j;
	}

	/**
	 * The local variable scope holding $j: the innermost named function,
	 * method or closure body enclosing it, else the file. Null for an
	 * arrow function body or a class body.
	 *
	 * Returns key (cache key), start and end (inclusive token range to
	 * read), open (the opener a statement directly in the scope has as
	 * its innermost bracket: the body '{', a braced namespace's '{', or
	 * -1), sig (index of the 'function' keyword, -1 for the file) and file.
	 *
	 * @param int $j Index.
	 * @return array|null
	 */
	private function scope_of( int $j ): ?array {
		$stream  = $this->tracker->stream();
		$blocks  = $this->tracker->blocks();
		$ns_open = -1;
		for ( $k = count( $blocks ) - 1; $k >= 0; $k-- ) {
			$b = $blocks[ $k ];
			if ( $b['open'] >= $j ) {
				continue;
			}
			if ( 'arrow' === $b['kind'] || 'class' === $b['kind'] ) {
				return null;
			}
			if ( 'function' === $b['kind'] || 'closure' === $b['kind'] ) {
				if ( 'brace' !== $b['mode'] || $b['close_at'] < 0 ) {
					return null;
				}
				$sig = $b['open'] - 1;
				while ( $sig >= 0 && T_FUNCTION !== $stream->at( $sig )->id ) {
					--$sig;
				}
				return array(
					'key'   => $b['open'],
					'start' => $b['open'],
					'end'   => $b['close_at'],
					'open'  => $b['open'],
					'sig'   => $sig,
					'file'  => false,
				);
			}
			if ( 'namespace' === $b['kind'] && 'brace' === $b['mode'] && $ns_open < 0 ) {
				$ns_open = $b['open'];
			}
		}
		return array(
			'key'   => 'file',
			'start' => 0,
			'end'   => $stream->count() - 1,
			'open'  => $ns_open,
			'sig'   => -1,
			'file'  => true,
		);
	}

	/**
	 * Whether a scope holds code that can write any of its local
	 * variables, or that the walk cannot read as straight-line blocks:
	 * eval, include or require, goto, a variable variable ($$x, ${...}),
	 * extract() or parse_str(), alternative syntax (endif and friends);
	 * for the file scope also $GLOBALS.
	 *
	 * @param array $scope Scope (see scope_of()).
	 * @return bool
	 */
	private function scope_bad( array $scope ): bool {
		$key = (string) $scope['key'];
		if ( isset( $this->bad_scopes[ $key ] ) ) {
			return $this->bad_scopes[ $key ];
		}
		$stream = $this->tracker->stream();
		$ids    = array( T_EVAL, T_INCLUDE, T_INCLUDE_ONCE, T_REQUIRE, T_REQUIRE_ONCE, T_GOTO, T_ENDIF, T_ENDWHILE, T_ENDFOR, T_ENDFOREACH, T_ENDSWITCH, T_ENDDECLARE );
		$bad    = false;
		for ( $i = $scope['start']; $i <= $scope['end'] && ! $bad; $i++ ) {
			$t = $stream->at( $i );
			if ( in_array( $t->id, $ids, true ) || $t->is( '$' ) ) {
				$bad = true;
			} elseif ( Token::T_NAME === $t->id && in_array( $t->name_lc(), array( 'extract', 'parse_str' ), true ) ) {
				$next = $stream->at( $i + 1 );
				$bad  = null !== $next && $next->is( '(' );
			} elseif ( $scope['file'] && T_VARIABLE === $t->id && '$GLOBALS' === $t->text ) {
				$bad = true;
			}
		}
		$this->bad_scopes[ $key ] = $bad;
		return $bad;
	}

	/**
	 * Every index of the variable $name within the scope's range.
	 *
	 * @param array  $scope Scope (see scope_of()).
	 * @param string $name  Variable as written, with the '$'.
	 * @return int[]
	 */
	private function occurrences( array $scope, string $name ): array {
		$stream = $this->tracker->stream();
		if ( null === $this->vars ) {
			$this->vars = array();
			$n          = $stream->count();
			for ( $i = 0; $i < $n; $i++ ) {
				$t = $stream->at( $i );
				if ( T_VARIABLE === $t->id ) {
					$this->vars[ $t->text ][] = $i;
				}
			}
		}
		$out = array();
		foreach ( $this->vars[ $name ] ?? array() as $i ) {
			if ( $i >= $scope['start'] && $i <= $scope['end'] ) {
				$out[] = $i;
			}
		}
		return $out;
	}

	/**
	 * Whether $name is a parameter or a closure use() of the scope.
	 *
	 * @param array  $scope Scope (see scope_of()).
	 * @param string $name  Variable as written.
	 * @return bool
	 */
	private function in_signature( array $scope, string $name ): bool {
		if ( $scope['sig'] < 0 ) {
			return false;
		}
		$stream = $this->tracker->stream();
		for ( $i = $scope['sig']; $i < $scope['open']; $i++ ) {
			$t = $stream->at( $i );
			if ( T_VARIABLE === $t->id && $name === $t->text ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * End index (the ';') of the single version assignment of $name in the
	 * scope, or -1 (see is_version_variable()).
	 *
	 * @param array  $scope Scope (see scope_of()).
	 * @param string $name  Variable as written.
	 * @return int
	 */
	private function version_assignment( array $scope, string $name ): int {
		if ( $this->scope_bad( $scope ) || $this->in_signature( $scope, $name ) ) {
			return -1;
		}
		$this->index_brackets( $this->tracker->stream() );
		$assign = -1;
		foreach ( $this->occurrences( $scope, $name ) as $o ) {
			$kind = $this->occurrence( $o, $scope );
			if ( 'read' === $kind || 'skip' === $kind ) {
				continue;
			}
			if ( 'assign' !== $kind || $assign >= 0 ) {
				return -1;
			}
			$assign = $o;
		}
		if ( $assign < 0 || ( $this->parent[ $assign ] ?? -1 ) !== $scope['open'] ) {
			return -1;
		}
		$stream = $this->tracker->stream();
		$prev   = $stream->at( $assign - 1 );
		if ( null !== $prev && ! $prev->is( ';' ) && ! $prev->is( '{' ) && ! $prev->is( '}' ) && T_OPEN_TAG !== $prev->id ) {
			return -1;
		}
		$end = $this->statement_end( $assign + 2 );
		return $end > $assign + 2 && $this->is_version_check( $assign + 2, $end - 1 ) ? $end : -1;
	}

	/**
	 * The ';' or close tag ending the statement whose expression continues
	 * at $from, at the bracket level of $from; -1 when a closing bracket of
	 * an enclosing group comes first.
	 *
	 * @param int $from Index.
	 * @return int
	 */
	private function statement_end( int $from ): int {
		$stream = $this->tracker->stream();
		$n      = $stream->count();
		for ( $i = $from; $i < $n; $i++ ) {
			$close = $stream->matching( $i );
			if ( $close > $i ) {
				$i = $close;
				continue;
			}
			$t = $stream->at( $i );
			if ( $t->is( ';' ) || T_CLOSE_TAG === $t->id ) {
				return $i;
			}
			if ( $t->is( ')' ) || $t->is( ']' ) || $t->is( '}' ) ) {
				return -1;
			}
		}
		return -1;
	}

	/**
	 * Whether the inclusive range is exactly a PHP version check or the
	 * PHP version itself, after removing enclosing parentheses and, for
	 * version_compare() only, a '!' (a bare '!' binds to the left operand
	 * of a comparison and makes a version value a constant):
	 * - version_compare() with a version operand (see version_operand()) as
	 *   one of its first two arguments, with or without an operator;
	 * - a version operand compared with a literal;
	 * - a version operand alone: PHP_VERSION_ID, PHP_VERSION,
	 *   PHP_MAJOR_VERSION, PHP_MINOR_VERSION, phpversion() without
	 *   arguments, or a variable holding one of these.
	 * LIBXML_VERSION and function_exists() checks are not version checks
	 * here: they are dead on one side only, which a variable does not carry.
	 *
	 * @param int $x First index.
	 * @param int $y Last index.
	 * @return bool
	 */
	private function is_version_check( int $x, int $y ): bool {
		$stream   = $this->tracker->stream();
		$bare_not = false;
		while ( $x <= $y ) {
			$t = $stream->at( $x );
			if ( $t->is( '!' ) ) {
				$bare_not = true;
				++$x;
			} elseif ( $t->is( '(' ) && $stream->matching( $x ) === $y ) {
				++$x;
				--$y;
				$bare_not = false;
			} else {
				break;
			}
		}
		if ( $x > $y ) {
			return false;
		}
		$t    = $stream->at( $x );
		$next = $stream->at( $x + 1 );
		if ( self::global_name( $t ) && 'version_compare' === $t->name_lc() && null !== $next && $next->is( '(' ) && $stream->matching( $x + 1 ) === $y ) {
			$args  = $stream->args( $x + 1 );
			$count = count( $args['ranges'] );
			if ( $args['unpack'] || $args['named'] || $count < 2 || $count > 3 ) {
				return false;
			}
			return $this->version_operand( $args['ranges'][0][0], $args['ranges'][0][1] )
				|| $this->version_operand( $args['ranges'][1][0], $args['ranges'][1][1] );
		}
		if ( $bare_not ) {
			return false;
		}
		if ( $this->version_operand( $x, $y ) ) {
			return true;
		}
		if ( 2 !== $y - $x || ! self::is_comparison( $stream->at( $x + 1 ) ) ) {
			return false;
		}
		return ( $this->version_operand( $x, $x ) && self::is_literal( $stream->at( $y ) ) )
			|| ( self::is_literal( $stream->at( $x ) ) && $this->version_operand( $y, $y ) );
	}

	/**
	 * Whether the inclusive range is exactly the PHP version: a version
	 * constant, phpversion() without arguments, or a variable holding a
	 * version (see is_version_variable()).
	 *
	 * @param int $x First index.
	 * @param int $y Last index.
	 * @return bool
	 */
	private function version_operand( int $x, int $y ): bool {
		$stream = $this->tracker->stream();
		$t      = $stream->at( $x );
		if ( $x === $y ) {
			return self::version_name( $t ) || ( T_VARIABLE === $t->id && $this->is_version_variable( $x ) );
		}
		return $x + 2 === $y && self::global_name( $t ) && 'phpversion' === $t->name_lc() && $stream->at( $x + 1 )->is( '(' ) && $stream->at( $y )->is( ')' );
	}

	/**
	 * Whether a token is an unqualified or fully qualified name.
	 *
	 * @param Token|null $t Token.
	 * @return bool
	 */
	private static function global_name( ?Token $t ): bool {
		return null !== $t && Token::T_NAME === $t->id && ( 'unqualified' === $t->kind || 'fully_qualified' === $t->kind );
	}

	/**
	 * Whether a token is a PHP version constant.
	 *
	 * @param Token $t Token.
	 * @return bool
	 */
	private static function version_name( Token $t ): bool {
		return self::global_name( $t ) && isset( self::VERSION_NAMES[ $t->name_lc() ] );
	}

	/**
	 * Whether a token is a number or string literal.
	 *
	 * @param Token $t Token.
	 * @return bool
	 */
	private static function is_literal( Token $t ): bool {
		return T_LNUMBER === $t->id || T_DNUMBER === $t->id || T_CONSTANT_ENCAPSED_STRING === $t->id;
	}

	/**
	 * Whether a token is a comparison operator.
	 *
	 * @param Token|null $t Token.
	 * @return bool
	 */
	private static function is_comparison( ?Token $t ): bool {
		return null !== $t && ( $t->is( '<' ) || $t->is( '>' )
			|| in_array( $t->id, array( T_IS_SMALLER_OR_EQUAL, T_IS_GREATER_OR_EQUAL, T_IS_EQUAL, T_IS_NOT_EQUAL, T_IS_IDENTICAL, T_IS_NOT_IDENTICAL ), true ) );
	}

	/**
	 * How the variable occurrence at $o uses the variable:
	 * - 'skip': not the local variable (a static property after '::');
	 * - 'assign': the target of a plain '=';
	 * - 'write': a compound assignment, ++/--, or an offset write ($v[...]
	 *   or $v{...}, counted as a write whatever follows);
	 * - 'ref': a binding the walk cannot follow: after '&' (a reference
	 *   or by-reference use()), 'as' or '=>' (foreach targets; array
	 *   values count too), global or static (also later in their list),
	 *   '...', inside '[...]' (possible destructuring), or inside any
	 *   parentheses that are not plain (see plain_parens());
	 * - 'read': anything else.
	 *
	 * @param int   $o     Index of the T_VARIABLE.
	 * @param array $scope Scope (see scope_of()).
	 * @return string
	 */
	private function occurrence( int $o, array $scope ): string {
		$stream = $this->tracker->stream();
		$prev   = $stream->at( $o - 1 );
		$next   = $stream->at( $o + 1 );
		if ( null !== $prev ) {
			if ( T_DOUBLE_COLON === $prev->id ) {
				return 'skip';
			}
			if ( '&' === $prev->text || in_array( $prev->id, array( T_AS, T_DOUBLE_ARROW, T_GLOBAL, T_STATIC, T_ELLIPSIS ), true ) ) {
				return 'ref';
			}
			if ( T_INC === $prev->id || T_DEC === $prev->id ) {
				return 'write';
			}
		}
		if ( null !== $next ) {
			if ( $next->is( '=' ) ) {
				return 'assign';
			}
			if ( T_INC === $next->id || T_DEC === $next->id || $next->is( '[' ) || $next->is( '{' ) || in_array( $next->id, self::assign_ids(), true ) ) {
				return 'write';
			}
		}
		if ( null !== $prev && $prev->is( ',' ) && $this->in_declaration( $o, $scope['start'] ) ) {
			return 'ref';
		}
		for ( $k = $this->parent[ $o ] ?? -1; $k >= 0 && $k !== $scope['open']; $k = $this->parent[ $k ] ?? -1 ) {
			$t = $stream->at( $k );
			if ( $t->is( '[' ) ) {
				return 'ref';
			}
			if ( $t->is( '(' ) && ! $this->plain_parens( $k, $o ) ) {
				return 'ref';
			}
		}
		return 'read';
	}

	/**
	 * Whether the statement holding $o (from the last ';', '{' or '}'
	 * before it) is a global or static declaration list.
	 *
	 * @param int $o     Index.
	 * @param int $lower Lowest index to look at.
	 * @return bool
	 */
	private function in_declaration( int $o, int $lower ): bool {
		$stream = $this->tracker->stream();
		$j      = $o - 1;
		while ( $j >= $lower ) {
			$t = $stream->at( $j );
			if ( $t->is( ';' ) || $t->is( '{' ) || $t->is( '}' ) || T_OPEN_TAG === $t->id ) {
				break;
			}
			$j = isset( $this->opener[ $j ] ) ? $this->opener[ $j ] - 1 : $j - 1;
		}
		$first  = $stream->at( $j + 1 );
		$second = $stream->at( $j + 2 );
		return T_GLOBAL === $first->id || ( T_STATIC === $first->id && null !== $second && T_VARIABLE === $second->id );
	}

	/**
	 * Whether the '(' at $k only groups or holds a condition, so the
	 * variable at $o inside it is read by value: after a control keyword
	 * (if, elseif, while, for, foreach, switch, match), isset, empty,
	 * array, exit, return, echo or print, after an operator or a cast, or
	 * the argument list of an internal function of the running PHP that
	 * takes that argument by value. Calls to anything else (user and
	 * unknown functions, methods, new, list, unset, catch, declarations,
	 * use lists) may bind by reference.
	 *
	 * @param int $k Index of the '('.
	 * @param int $o Index of the variable inside it.
	 * @return bool
	 */
	private function plain_parens( int $k, int $o ): bool {
		$stream = $this->tracker->stream();
		$pp     = $stream->at( $k - 1 );
		if ( null === $pp ) {
			return true;
		}
		if ( 0 === $pp->id ) {
			return ! in_array( $pp->text, array( ')', ']', '}', '$', '&' ), true );
		}
		$plain = array( T_IF, T_ELSEIF, T_WHILE, T_FOR, T_FOREACH, T_SWITCH, T_CASE, T_ISSET, T_EMPTY, T_ARRAY, T_EXIT, T_RETURN, T_ECHO, T_PRINT, T_OPEN_TAG );
		$ops   = array( T_IS_EQUAL, T_IS_NOT_EQUAL, T_IS_IDENTICAL, T_IS_NOT_IDENTICAL, T_IS_SMALLER_OR_EQUAL, T_IS_GREATER_OR_EQUAL, T_SPACESHIP, T_SL, T_SR, T_POW, T_INT_CAST, T_DOUBLE_CAST, T_STRING_CAST, T_ARRAY_CAST, T_OBJECT_CAST, T_BOOL_CAST );
		if ( in_array( $pp->id, $plain, true ) || in_array( $pp->id, $ops, true ) || in_array( $pp->id, self::looser_ids(), true ) || in_array( $pp->id, self::assign_ids(), true )
			|| ( defined( 'T_MATCH' ) && T_MATCH === $pp->id ) ) {
			return true;
		}
		if ( Token::T_NAME !== $pp->id || ! self::global_name( $pp ) ) {
			return false;
		}
		$before = $stream->at( $k - 2 );
		if ( null !== $before && in_array( $before->id, array( T_OBJECT_OPERATOR, Token::T_NULLSAFE, T_DOUBLE_COLON, T_FUNCTION, T_NEW ), true ) ) {
			return false;
		}
		if ( 'match' === $pp->name_lc() ) {
			return true;
		}
		$args = $stream->args( $k );
		if ( $args['unpack'] || $args['named'] ) {
			return false;
		}
		$refs = $this->param_refs( $pp->name_lc() );
		if ( null === $refs ) {
			return false;
		}
		foreach ( $args['ranges'] as $i => $range ) {
			if ( $o >= $range[0] && $o <= $range[1] ) {
				return ! ( $refs['params'][ $i ] ?? $refs['variadic'] );
			}
		}
		return false;
	}

	/**
	 * By-reference flags of an internal function of the running PHP:
	 * params (one bool per declared parameter) and variadic (whether
	 * extra arguments bind by reference). Null for a function that is not
	 * internal or does not exist.
	 *
	 * @param string $name Lowercased function name.
	 * @return array|null
	 */
	private function param_refs( string $name ): ?array {
		if ( array_key_exists( $name, $this->param_refs ) ) {
			return $this->param_refs[ $name ];
		}
		$refs = null;
		if ( function_exists( $name ) ) {
			$fn = new \ReflectionFunction( $name );
			if ( $fn->isInternal() ) {
				$refs = array(
					'params'   => array(),
					'variadic' => false,
				);
				foreach ( $fn->getParameters() as $param ) {
					$refs['params'][] = $param->isPassedByReference();
					if ( $param->isVariadic() ) {
						$refs['variadic'] = $param->isPassedByReference();
					}
				}
			}
		}
		$this->param_refs[ $name ] = $refs;
		return $refs;
	}

	/**
	 * Whether an if or elseif condition requires, through one of its
	 * top-level && or 'and' conjuncts, a local variable to hold a value
	 * only version-guarded code gives it (see version_value()), so its
	 * body cannot run on a PHP where that code is dead. A conjunct is
	 * $v (truthy), null !== $v or $v !== null (also !=), ! is_null( $v )
	 * or isset( $v ); all but the truthy form also need $v never to be
	 * given false. A condition with a top-level ||, 'or', 'xor', ??, '?'
	 * or assignment is not read.
	 *
	 * @param int $start First index of the condition.
	 * @param int $end   Last index of the condition.
	 * @return bool
	 */
	private function tests_version_value( int $start, int $end ): bool {
		$stream = $this->tracker->stream();
		$parts  = array();
		$from   = $start;
		for ( $i = $start; $i <= $end; $i++ ) {
			$close = $stream->matching( $i );
			if ( $close > $i ) {
				$i = $close;
				continue;
			}
			$t = $stream->at( $i );
			if ( T_BOOLEAN_AND === $t->id || T_LOGICAL_AND === $t->id ) {
				$parts[] = array( $from, $i - 1 );
				$from    = $i + 1;
			} elseif ( in_array( $t->id, array( T_BOOLEAN_OR, T_LOGICAL_OR, T_LOGICAL_XOR, T_COALESCE ), true ) || $t->is( '?' ) || $t->is( '=' )
				|| in_array( $t->id, self::assign_ids(), true ) ) {
				return false;
			}
		}
		$parts[] = array( $from, $end );
		foreach ( $parts as $part ) {
			list( $a, $z ) = $part;
			$var           = -1;
			$strict        = true;
			$first         = $stream->at( $a );
			$len           = $z - $a + 1;
			if ( 1 === $len && T_VARIABLE === $first->id ) {
				$var    = $a;
				$strict = false;
			} elseif ( 3 === $len && in_array( $stream->at( $a + 1 )->id, array( T_IS_NOT_IDENTICAL, T_IS_NOT_EQUAL ), true ) ) {
				if ( self::is_null_name( $first ) && T_VARIABLE === $stream->at( $z )->id ) {
					$var = $z;
				} elseif ( T_VARIABLE === $first->id && self::is_null_name( $stream->at( $z ) ) ) {
					$var = $a;
				}
			} elseif ( 5 === $len && $first->is( '!' ) && self::global_name( $stream->at( $a + 1 ) ) && 'is_null' === $stream->at( $a + 1 )->name_lc()
				&& $stream->at( $a + 2 )->is( '(' ) && T_VARIABLE === $stream->at( $a + 3 )->id && $stream->at( $z )->is( ')' ) ) {
				$var = $a + 3;
			} elseif ( 4 === $len && T_ISSET === $first->id && $stream->at( $a + 1 )->is( '(' ) && T_VARIABLE === $stream->at( $a + 2 )->id && $stream->at( $z )->is( ')' ) ) {
				$var = $a + 2;
			}
			if ( $var < 0 ) {
				continue;
			}
			$value = $this->version_value( $var );
			if ( 'null' === $value || ( ! $strict && 'false' === $value ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Whether a token is the null literal.
	 *
	 * @param Token|null $t Token.
	 * @return bool
	 */
	private static function is_null_name( ?Token $t ): bool {
		return self::global_name( $t ) && 'null' === $t->name_lc();
	}

	/**
	 * For the variable at $j, in the function, method or closure body
	 * holding it: '' unless every write to it outside the body of a braced
	 * if or elseif whose condition is a version check (see range_guards(),
	 * names empty) is a plain assignment of the literal null or false, and
	 * no occurrence binds it in a way the walk cannot follow (see
	 * occurrence(); also parameters, closure use(), and scope_bad()).
	 * At least one write must be such a version-guarded one. Otherwise
	 * 'false' when one of those literals is false, else 'null'.
	 * Not read for the file scope, whose variables may arrive set.
	 *
	 * @param int $j Index of the T_VARIABLE token.
	 * @return string
	 */
	private function version_value( int $j ): string {
		$name = $this->tracker->stream()->at( $j )->text;
		if ( '$this' === $name || '$GLOBALS' === $name ) {
			return '';
		}
		$scope = $this->scope_of( $j );
		if ( null === $scope || $scope['file'] ) {
			return '';
		}
		$key = $scope['key'] . ' ' . $name;
		if ( ! isset( $this->version_values[ $key ] ) ) {
			$this->version_values[ $key ] = $this->read_version_value( $scope, $name );
		}
		return $this->version_values[ $key ];
	}

	/**
	 * Computes version_value() for a scope and variable.
	 *
	 * @param array  $scope Scope (see scope_of()).
	 * @param string $name  Variable as written.
	 * @return string
	 */
	private function read_version_value( array $scope, string $name ): string {
		if ( $this->scope_bad( $scope ) || $this->in_signature( $scope, $name ) ) {
			return '';
		}
		$stream = $this->tracker->stream();
		$this->index_brackets( $stream );
		$false   = false;
		$guarded = false;
		foreach ( $this->occurrences( $scope, $name ) as $o ) {
			$kind = $this->occurrence( $o, $scope );
			if ( 'read' === $kind || 'skip' === $kind ) {
				continue;
			}
			if ( 'ref' === $kind ) {
				return '';
			}
			$value = $stream->at( $o + 2 );
			$after = $stream->at( $o + 3 );
			if ( 'assign' === $kind && self::global_name( $value ) && in_array( $value->name_lc(), array( 'null', 'false' ), true ) && null !== $after && $after->is( ';' ) ) {
				$false = $false || 'false' === $value->name_lc();
				continue;
			}
			if ( ! $this->in_version_block( $o, $scope ) ) {
				return '';
			}
			$guarded = true;
		}
		if ( ! $guarded ) {
			return '';
		}
		return $false ? 'false' : 'null';
	}

	/**
	 * Whether $o lies in the body of a braced if or elseif, inside the
	 * scope, whose condition is a version check.
	 *
	 * @param int   $o     Index.
	 * @param array $scope Scope (see scope_of()).
	 * @return bool
	 */
	private function in_version_block( int $o, array $scope ): bool {
		$stream = $this->tracker->stream();
		for ( $k = $this->parent[ $o ] ?? -1; $k >= 0 && $k !== $scope['open']; $k = $this->parent[ $k ] ?? -1 ) {
			$close = $stream->at( $k - 1 );
			if ( ! $stream->at( $k )->is( '{' ) || null === $close || ! $close->is( ')' ) || ! isset( $this->opener[ $k - 1 ] ) ) {
				continue;
			}
			$open    = $this->opener[ $k - 1 ];
			$keyword = $stream->at( $open - 1 );
			if ( null !== $keyword && ( T_IF === $keyword->id || T_ELSEIF === $keyword->id ) && self::scan( $stream, $open + 1, $k - 2, array(), $this ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Whether the position is dead on the target because a check whose
	 * value the target fixes (see eval_bool()) has the value under which
	 * the position never runs: the condition of an enclosing if or elseif
	 * body is false; an earlier condition of an elseif or else chain is
	 * true; the condition of an early exit before it is true; or, on the
	 * expression path, the left operand of && or 'and' is false, of || or
	 * 'or' is true, the condition before '?' is false (then arm) or true
	 * (else arm, also for '?:'). Unlike version constants, these checks
	 * guard only that dead side.
	 *
	 * @param Token_Stream $stream Stream.
	 * @param array        $blocks Block stack.
	 * @param int          $index  Position.
	 * @return bool
	 */
	private function dead_on_target( Token_Stream $stream, array $blocks, int $index ): bool {
		foreach ( $blocks as $b ) {
			if ( ( 'if' === $b['kind'] || 'elseif' === $b['kind'] ) && null !== $b['cond'] && false === $this->eval_bool( $b['cond'][0], $b['cond'][1] ) ) {
				return true;
			}
			foreach ( $b['cond_chain'] as $cond ) {
				if ( null !== $cond && true === $this->eval_bool( $cond[0], $cond[1] ) ) {
					return true;
				}
			}
		}
		$count = count( $blocks );
		for ( $k = 0; $k < $count; $k++ ) {
			if ( ! $blocks[ $k ]['early_exits'] || self::hoisted_below( $blocks, $k ) ) {
				continue;
			}
			foreach ( $blocks[ $k ]['early_exits'] as $exit ) {
				if ( $exit['end'] < $index && true === $this->eval_bool( $exit['cond'][0], $exit['cond'][1] ) ) {
					return true;
				}
			}
		}
		$this->index_brackets( $stream );
		$end = $index;
		for ( $k = $count - 1; $k >= 0; $k-- ) {
			$b      = $blocks[ $k ];
			$shares = $k > 0 && $b['stmt'] >= 0 && $b['stmt'] === $blocks[ $k - 1 ]['stmt'];
			$start  = $shares || $b['stmt'] < 0 ? $b['open'] + 1 : $b['stmt'];
			if ( $start < $end && 'match' !== $b['kind'] && $this->segment_dead( $start, $end ) ) {
				return true;
			}
			$end = $b['open'];
		}
		return false;
	}

	/**
	 * Whether, on the path to $end within $start..$end - 1 (walked one
	 * bracket level at a time from the start of the current argument or
	 * statement, as segment_guards() does), the operand that decides
	 * whether $end runs has the value that makes it dead (see
	 * operand_dead()).
	 *
	 * @param int $start First index of the statement part.
	 * @param int $end   Index the path leads to (excluded).
	 * @return bool
	 */
	private function segment_dead( int $start, int $end ): bool {
		$stream = $this->tracker->stream();
		$cur    = $end;
		while ( true ) {
			$frame = $this->parent[ $cur ] ?? -1;
			$base  = $frame < $start;
			$lower = $base ? $start : $frame + 1;
			$ops   = array();
			for ( $j = $cur - 1; $j >= $lower; $j-- ) {
				if ( isset( $this->opener[ $j ] ) ) {
					if ( $this->opener[ $j ] < $lower ) {
						break;
					}
					$j = $this->opener[ $j ];
					continue;
				}
				$t = $stream->at( $j );
				if ( ( 0 === $t->id && ( ',' === $t->text || ';' === $t->text ) ) || T_DOUBLE_ARROW === $t->id ) {
					$lower = $j + 1;
					break;
				}
				$level = self::op_level( $t );
				if ( $level > 0 ) {
					$ops[ $j ] = $level;
				}
			}
			if ( $ops && $this->operand_dead( $lower, $ops ) ) {
				return true;
			}
			if ( $base ) {
				return false;
			}
			$cur = $frame;
		}
	}

	/**
	 * Binding level of the operators that decide what runs, highest
	 * first: && 8, || 7, ?? 6, '?' and ':' 5, assignments 4, 'and' 3,
	 * 'xor' 2, 'or' 1; 0 for anything else.
	 *
	 * @param Token $t Token.
	 * @return int
	 */
	private static function op_level( Token $t ): int {
		if ( 0 === $t->id ) {
			if ( '?' === $t->text || ':' === $t->text ) {
				return 5;
			}
			return '=' === $t->text ? 4 : 0;
		}
		$levels = array(
			T_BOOLEAN_AND => 8,
			T_BOOLEAN_OR  => 7,
			T_COALESCE    => 6,
			T_LOGICAL_AND => 3,
			T_LOGICAL_XOR => 2,
			T_LOGICAL_OR  => 1,
		);
		if ( isset( $levels[ $t->id ] ) ) {
			return $levels[ $t->id ];
		}
		return in_array( $t->id, self::assign_ids(), true ) ? 4 : 0;
	}

	/**
	 * Given the operators before the position at one bracket level
	 * (index => level, from $lower on), whether the nearest one makes the
	 * position dead: its left operand (back to the nearest operator that
	 * binds looser) is false for && and 'and', true for || and 'or'; for
	 * the then arm of a ternary the condition is false, for the else arm
	 * (or '?:') it is true. Nested unparenthesised ternaries are not read.
	 *
	 * @param int   $lower First index of the argument or statement.
	 * @param int[] $ops   Operator index => level.
	 * @return bool
	 */
	private function operand_dead( int $lower, array $ops ): bool {
		$stream = $this->tracker->stream();
		krsort( $ops );
		$p     = (int) key( $ops );
		$level = $ops[ $p ];
		unset( $ops[ $p ] );
		if ( in_array( $level, array( 8, 7, 3, 1 ), true ) ) {
			$value = $this->eval_bool( $this->operand_start( $lower, $ops, $level ), $p - 1 );
			return 8 === $level || 3 === $level ? false === $value : true === $value;
		}
		if ( 5 !== $level ) {
			return false;
		}
		if ( $stream->at( $p )->is( '?' ) ) {
			$from = $this->operand_start( $lower, $ops, 5 );
			return $from >= 0 && false === $this->eval_bool( $from, $p - 1 );
		}
		$q = -1;
		foreach ( $ops as $i => $l ) {
			if ( 5 === $l ) {
				$q = $stream->at( $i )->is( '?' ) ? $i : -1;
				break;
			}
		}
		if ( $q < 0 ) {
			return false;
		}
		unset( $ops[ $q ] );
		$from = $this->operand_start( $lower, $ops, 5 );
		return $from >= 0 && true === $this->eval_bool( $from, $q - 1 );
	}

	/**
	 * Start of the left operand of an operator of $level: just after the
	 * nearest earlier operator that binds looser (lower level), else
	 * $lower; a leading return, echo, print, yield or throw is skipped.
	 * -1 when a ternary operator lies inside the operand of a ternary.
	 *
	 * @param int   $lower First index of the argument or statement.
	 * @param int[] $ops   Earlier operators, index => level, nearest first.
	 * @param int   $level Level of the operator.
	 * @return int
	 */
	private function operand_start( int $lower, array $ops, int $level ): int {
		$from = $lower;
		foreach ( $ops as $i => $l ) {
			if ( $l < $level ) {
				$from = $i + 1;
				break;
			}
			if ( 5 === $level && 5 === $l ) {
				return -1;
			}
		}
		$t = $this->tracker->stream()->at( $from );
		if ( null !== $t && in_array( $t->id, array( T_RETURN, T_ECHO, T_PRINT, T_YIELD, T_THROW ), true ) ) {
			++$from;
		}
		return $from;
	}

	/**
	 * The value on the target of a condition built only from checks the
	 * target fixes, or null when it is not fixed. Checks: a LIBXML_VERSION
	 * comparison (see libxml_value(), target 8.0 or later) and
	 * function_exists() of a NEWER_FUNCTIONS name (true on a target at or
	 * above its version). They combine through '!', parentheses, &&, ||,
	 * 'and' and 'or' (false && x is false, true || x is true); any other
	 * operand or operator at the top level makes the value unknown.
	 *
	 * @param int $a First index.
	 * @param int $z Last index.
	 * @return bool|null
	 */
	private function eval_bool( int $a, int $z ): ?bool {
		if ( $a > $z || $a < 0 ) {
			return null;
		}
		$stream = $this->tracker->stream();
		$ops    = array();
		$min    = 99;
		for ( $i = $a; $i <= $z; $i++ ) {
			$close = $stream->matching( $i );
			if ( $close > $i ) {
				$i = $close;
				continue;
			}
			$level = self::op_level( $stream->at( $i ) );
			if ( $level > 0 ) {
				$ops[] = array( $i, $level );
				$min   = min( $min, $level );
			}
		}
		if ( ! $ops ) {
			return $this->eval_unary( $a, $z ) ?? $this->eval_comparison( $a, $z );
		}
		if ( ! in_array( $min, array( 8, 7, 3, 1 ), true ) ) {
			return null;
		}
		$and     = 8 === $min || 3 === $min;
		$unknown = false;
		$from    = $a;
		$ops[]   = array( $z + 1, $min );
		foreach ( $ops as $op ) {
			if ( $op[1] !== $min ) {
				continue;
			}
			$value = $this->eval_bool( $from, $op[0] - 1 );
			$from  = $op[0] + 1;
			if ( null === $value ) {
				$unknown = true;
			} elseif ( $value !== $and ) {
				return $value;
			}
		}
		return $unknown ? null : $and;
	}

	/**
	 * Value of a '!', a parenthesised condition or a function_exists()
	 * call spanning exactly $a..$z (see eval_bool()), or null.
	 *
	 * @param int $a First index.
	 * @param int $z Last index.
	 * @return bool|null
	 */
	private function eval_unary( int $a, int $z ): ?bool {
		if ( $a > $z ) {
			return null;
		}
		$stream = $this->tracker->stream();
		$t      = $stream->at( $a );
		if ( $t->is( '!' ) ) {
			$value = $this->eval_unary( $a + 1, $z );
			return null === $value ? null : ! $value;
		}
		if ( $t->is( '(' ) && $stream->matching( $a ) === $z ) {
			return $this->eval_bool( $a + 1, $z - 1 );
		}
		$next = $stream->at( $a + 1 );
		$prev = $stream->at( $a - 1 );
		if ( ! self::global_name( $t ) || 'function_exists' !== $t->name_lc() || null === $next || ! $next->is( '(' ) || $stream->matching( $a + 1 ) !== $z
			|| ( null !== $prev && in_array( $prev->id, array( T_OBJECT_OPERATOR, Token::T_NULLSAFE, T_DOUBLE_COLON, T_NEW, T_FUNCTION ), true ) ) ) {
			return null;
		}
		if ( 1 !== count( $stream->args( $a + 1 )['ranges'] ) ) {
			return null;
		}
		$version = self::NEWER_FUNCTIONS[ (string) self::literal_arg( $stream, $a + 1, 0 ) ] ?? null;
		return null !== $version && version_compare( $this->target, $version, '>=' ) ? true : null;
	}

	/**
	 * Value of a LIBXML_VERSION comparison spanning exactly $a..$z on a
	 * target of PHP 8.0 or later (see libxml_value()), or null.
	 *
	 * @param int $a First index.
	 * @param int $z Last index.
	 * @return bool|null
	 */
	private function eval_comparison( int $a, int $z ): ?bool {
		if ( 2 !== $z - $a || version_compare( $this->target, '8.0', '<' ) ) {
			return null;
		}
		$stream = $this->tracker->stream();
		return self::libxml_value( $stream, $a, $a, $z ) ?? self::libxml_value( $stream, $z, $a, $z );
	}
}
