<?php // phpcs:disable WordPress.Files.FileName.InvalidClassFileName, Generic.Files.OneObjectStructurePerFile.MultipleFound -- five small related rules share one file.
/**
 * Call-shape rules: unparenthesized nested ternaries, non-static methods
 * called statically, relative callable strings, E_USER_ERROR and is_a()
 * with a class name string.
 *
 * @package DragonPhpCompatibilityChecker
 */

namespace DragonPhpCompatibilityChecker\Engine\Rules;

use DragonPhpCompatibilityChecker\Engine\Context;
use DragonPhpCompatibilityChecker\Engine\Rule;
use DragonPhpCompatibilityChecker\Engine\Scope_Tracker;
use DragonPhpCompatibilityChecker\Engine\Token;
use DragonPhpCompatibilityChecker\Engine\Token_Stream;

defined( 'ABSPATH' ) || exit;

/**
 * Reports `a ? b : c ? d : e` and the short-ternary mixes PHP 8.0 refuses to
 * compile. Each bracket level keeps its own state: the open full ternaries
 * waiting for their ':', and whether the expression so far ends with a
 * closed ternary (full or short). A ternary that starts while one is closed
 * at the same level is the finding, unless both are short. Operators weaker
 * than the ternary (assignment, and/or/xor, print, yield, throw, include,
 * arrow functions, '=>', ',', ';') start a new expression.
 *
 * No guard applies: the file fails to compile on 8.0 whatever its runtime
 * checks say.
 */
final class Nested_Ternary_Rule implements Rule {
	/**
	 * Longest detail kept before clipping.
	 */
	const MAX_DETAIL = 120;

	/**
	 * Context of the file being scanned.
	 *
	 * @var Context|null
	 */
	private $ctx = null;

	/**
	 * One state per open bracket, the file level first.
	 *
	 * @var array
	 */
	private $frames = array();

	/**
	 * Index of the ':' that belongs to a short ternary already handled.
	 *
	 * @var int
	 */
	private $skip = -1;

	/**
	 * Token ids that end the expression a ternary can chain within.
	 *
	 * @var int[]|null
	 */
	private static $boundaries = null;

	/**
	 * Token ids before a '?' that make it a nullable type marker.
	 *
	 * @var int[]|null
	 */
	private static $type_prefixes = null;

	/**
	 * Stable rule id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'nested_ternary';
	}

	/**
	 * Registers the token and file_end listeners.
	 *
	 * @param Scope_Tracker $tracker Tracker to listen on.
	 * @param Context       $ctx     Reporting context.
	 * @return void
	 */
	public function subscribe( Scope_Tracker $tracker, Context $ctx ): void {
		$this->ctx    = $ctx;
		$this->frames = array( self::frame( 0, false ) );
		$this->skip   = -1;
		$tracker->on(
			'token',
			function ( array $d, int $i ): void {
				$this->step( $d['token'], $i );
			}
		);
		$tracker->on(
			'file_end',
			function ( array $d, int $i ): void {
				for ( $k = count( $this->frames ) - 1; $k >= 0; $k-- ) {
					$this->flush( $this->frames[ $k ], $i - 1 );
				}
				$this->frames = array( self::frame( 0, false ) );
			}
		);
	}

	/**
	 * Apply one token to the bracket states.
	 *
	 * @param Token $t Token.
	 * @param int   $i Index.
	 * @return void
	 */
	private function step( Token $t, int $i ): void {
		if ( $i === $this->skip ) {
			return;
		}
		if ( 0 === $t->id ) {
			switch ( $t->text ) {
				case '(':
				case '[':
					$this->frames[] = self::frame( $i + 1, false );
					return;
				case '{':
					$this->frames[] = self::frame( $i + 1, $this->is_block_brace( $i ) );
					return;
				case ')':
				case ']':
				case '}':
					$this->close( $i );
					return;
				case '?':
					$this->question( $i );
					return;
				case ':':
					$top = count( $this->frames ) - 1;
					if ( $this->frames[ $top ]['open'] ) {
						array_pop( $this->frames[ $top ]['open'] );
						$this->frames[ $top ]['closed'] = 1;
					} else {
						// A label, an alternative-syntax colon or a return type colon.
						$this->reset( $i );
					}
					return;
				case ';':
				case ',':
				case '=':
					$this->reset( $i );
					return;
			}
			return;
		}
		if ( T_CURLY_OPEN === $t->id || T_DOLLAR_OPEN_CURLY_BRACES === $t->id ) {
			$this->frames[] = self::frame( $i + 1, false );
			return;
		}
		if ( isset( self::boundaries()[ $t->id ] ) ) {
			$this->reset( $i );
		}
	}

	/**
	 * Handle a '?' token.
	 *
	 * @param int $i Index.
	 * @return void
	 */
	private function question( int $i ): void {
		if ( $this->is_nullable_marker( $i ) ) {
			return;
		}
		$next  = $this->ctx->stream()->at( $i + 1 );
		$short = null !== $next && $next->is( ':' );
		$top   = count( $this->frames ) - 1;
		// Read fields, not the frame: a second reference to it would make the
		// writes below copy its whole 'open' list on every '?'.
		$closed = $this->frames[ $top ]['closed'];
		if ( null === $this->frames[ $top ]['pending'] && 0 !== $closed && ! ( 2 === $closed && $short ) ) {
			$this->frames[ $top ]['pending'] = $this->frames[ $top ]['start'];
		}
		if ( $short ) {
			$this->frames[ $top ]['closed'] = 2;
			$this->skip                     = $i + 1;
		} else {
			$this->frames[ $top ]['open'][] = $i;
			$this->frames[ $top ]['closed'] = 0;
		}
	}

	/**
	 * Close the innermost bracket level at a closer.
	 *
	 * @param int $i Index of the closer.
	 * @return void
	 */
	private function close( int $i ): void {
		if ( count( $this->frames ) < 2 ) {
			// A closer with no opener: broken code, start over.
			$this->reset( $i );
			return;
		}
		$popped = array_pop( $this->frames );
		$this->flush( $popped, $i - 1 );
		if ( $popped['block'] ) {
			$this->reset( $i );
		}
	}

	/**
	 * Start a new expression at the innermost level after the token at $i,
	 * reporting a pending finding that ends just before it.
	 *
	 * @param int $i Index of the boundary token.
	 * @return void
	 */
	private function reset( int $i ): void {
		$top = count( $this->frames ) - 1;
		$this->flush( $this->frames[ $top ], $i - 1 );
		$this->frames[ $top ] = self::frame( $i + 1, $this->frames[ $top ]['block'] );
	}

	/**
	 * Report the pending finding of a level, if any. The detail is the
	 * expression as written, each run of whitespace or comments shown as
	 * one space.
	 *
	 * @param array $frame Level state.
	 * @param int   $end   Last index of the expression.
	 * @return void
	 */
	private function flush( array $frame, int $end ): void {
		if ( null === $frame['pending'] ) {
			return;
		}
		$stream = $this->ctx->stream();
		$start  = $frame['pending'];
		$detail = '';
		$last   = min( $end, $stream->count() - 1 );
		// Clipping reads only the first MAX_DETAIL + 1 bytes, so stop there.
		$length = 0;
		for ( $k = $start; $k <= $last && $length <= self::MAX_DETAIL; $k++ ) {
			$gap     = ( $k > $start && ! $stream->adjacent( $k - 1, $k ) ) ? ' ' : '';
			$detail .= $gap . substr( $stream->at( $k )->text, 0, self::MAX_DETAIL + 1 );
			$length  = strlen( $detail );
		}
		if ( strlen( $detail ) > self::MAX_DETAIL ) {
			// Cut on a UTF-8 character boundary: step back over continuation bytes.
			$cut = self::MAX_DETAIL;
			while ( $cut > 0 && 0x80 === ( ord( $detail[ $cut ] ) & 0xC0 ) ) {
				--$cut;
			}
			$detail = substr( $detail, 0, $cut ) . '...';
		}
		$first = $stream->at( $start );
		$this->ctx->report( 'nested_ternary', '8.0', 'break', null === $first ? 0 : $first->line, $detail, '' );
	}

	/**
	 * Whether a '{' opens a statement block rather than an expression
	 * ($o->{...}, Foo::{...}, ${...}, a legacy $s{0} offset).
	 *
	 * @param int $i Index of the '{'.
	 * @return bool
	 */
	private function is_block_brace( int $i ): bool {
		$prev = $this->ctx->stream()->at( $i - 1 );
		if ( null === $prev ) {
			return true;
		}
		if ( T_OBJECT_OPERATOR === $prev->id || Token::T_NULLSAFE === $prev->id || T_DOUBLE_COLON === $prev->id || T_VARIABLE === $prev->id ) {
			return false;
		}
		return ! ( $prev->is( '$' ) || $prev->is( ']' ) );
	}

	/**
	 * Whether a '?' marks a nullable type: it follows '(', ',', ':', '|',
	 * an attribute, a function keyword or a property modifier, and a type
	 * name follows it.
	 *
	 * @param int $i Index of the '?'.
	 * @return bool
	 */
	private function is_nullable_marker( int $i ): bool {
		$stream = $this->ctx->stream();
		$next   = $stream->at( $i + 1 );
		$prev   = $stream->at( $i - 1 );
		if ( null === $next || null === $prev ) {
			return false;
		}
		if ( ! ( $next->is_name() || T_ARRAY === $next->id || T_CALLABLE === $next->id || T_STATIC === $next->id ) ) {
			return false;
		}
		if ( $prev->is( '(' ) || $prev->is( ',' ) || $prev->is( ':' ) || $prev->is( '|' ) ) {
			return true;
		}
		if ( isset( self::type_prefixes()[ $prev->id ] ) || Token::T_ATTRIBUTE === $prev->id ) {
			return true;
		}
		if ( $prev->is_name() && 'readonly' === $prev->name_lc() ) {
			return true;
		}
		// private(set) as PHP 7.4 to 8.3 lex it: visibility ( set ).
		if ( $prev->is( ')' ) ) {
			$set  = $stream->at( $i - 2 );
			$open = $stream->at( $i - 3 );
			$vis  = $stream->at( $i - 4 );
			return null !== $set && null !== $open && null !== $vis && $set->is_name() && 'set' === $set->name_lc()
				&& $open->is( '(' ) && ( T_PUBLIC === $vis->id || T_PROTECTED === $vis->id || T_PRIVATE === $vis->id );
		}
		return false;
	}

	/**
	 * A fresh level state.
	 *
	 * @param int  $start First index of the expression.
	 * @param bool $block Whether the level is a statement block.
	 * @return array
	 */
	private static function frame( int $start, bool $block ): array {
		return array(
			'start'   => $start,
			'open'    => array(),
			'closed'  => 0,
			'pending' => null,
			'block'   => $block,
		);
	}

	/**
	 * Token ids that end the expression a ternary can chain within.
	 *
	 * @return int[]
	 */
	private static function boundaries(): array {
		if ( null === self::$boundaries ) {
			$names            = array(
				'T_PLUS_EQUAL',
				'T_MINUS_EQUAL',
				'T_MUL_EQUAL',
				'T_DIV_EQUAL',
				'T_CONCAT_EQUAL',
				'T_MOD_EQUAL',
				'T_AND_EQUAL',
				'T_OR_EQUAL',
				'T_XOR_EQUAL',
				'T_SL_EQUAL',
				'T_SR_EQUAL',
				'T_POW_EQUAL',
				'T_COALESCE_EQUAL',
				'T_LOGICAL_AND',
				'T_LOGICAL_OR',
				'T_LOGICAL_XOR',
				'T_PRINT',
				'T_ECHO',
				'T_RETURN',
				'T_YIELD',
				'T_YIELD_FROM',
				'T_THROW',
				'T_INCLUDE',
				'T_INCLUDE_ONCE',
				'T_REQUIRE',
				'T_REQUIRE_ONCE',
				'T_FN',
				'T_DOUBLE_ARROW',
				'T_CASE',
				'T_DEFAULT',
				'T_ELSE',
				'T_DO',
				'T_AS',
				'T_GOTO',
				'T_CLOSE_TAG',
				'T_INLINE_HTML',
				'T_OPEN_TAG_WITH_ECHO',
			);
			self::$boundaries = self::ids( $names );
		}
		return self::$boundaries;
	}

	/**
	 * Token ids before a '?' that make it a nullable type marker.
	 *
	 * @return int[]
	 */
	private static function type_prefixes(): array {
		if ( null === self::$type_prefixes ) {
			$names               = array( 'T_FUNCTION', 'T_FN', 'T_PUBLIC', 'T_PROTECTED', 'T_PRIVATE', 'T_STATIC', 'T_VAR', 'T_CONST', 'T_FINAL', 'T_ABSTRACT', 'T_READONLY', 'T_PUBLIC_SET', 'T_PROTECTED_SET', 'T_PRIVATE_SET' );
			self::$type_prefixes = self::ids( $names );
		}
		return self::$type_prefixes;
	}

	/**
	 * Map the defined token constants among $names to a lookup set.
	 *
	 * @param string[] $names Token constant names.
	 * @return int[]
	 */
	private static function ids( array $names ): array {
		$ids = array();
		foreach ( $names as $name ) {
			if ( defined( $name ) ) {
				$ids[ (int) constant( $name ) ] = 1;
			}
		}
		return $ids;
	}
}

/**
 * Reports Foo::bar() where the package declares bar() as a non-static
 * method of class Foo: an Error since PHP 8.0. Only call sites inside a
 * named function that is not a method are reported, since only there a
 * compatible $this cannot exist. Top-level code is silent: a template
 * included from a Foo method runs with that method's $this, and PHP calls
 * bar() on it without an error (php:8.0-cli to php:8.5-cli). Closures are
 * silent too, since one can be bound to a Foo.
 */
final class Static_Call_Nonstatic_Rule implements Rule {
	/**
	 * Stable rule id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'static_call_nonstatic';
	}

	/**
	 * Registers the static_call listener.
	 *
	 * @param Scope_Tracker $tracker Tracker to listen on.
	 * @param Context       $ctx     Reporting context.
	 * @return void
	 */
	public function subscribe( Scope_Tracker $tracker, Context $ctx ): void {
		$tracker->on(
			'static_call',
			function ( array $d, int $index ) use ( $tracker, $ctx ): void {
				if ( in_array( $d['class_lc'], array( 'parent', 'self', 'static' ), true ) || null !== $tracker->current_class() ) {
					return;
				}
				$fn = $tracker->current_function();
				if ( null === $fn || null === $fn['name'] || ! empty( $fn['is_method'] ) ) {
					return;
				}
				if ( $this->is_first_class_callable( $d['args'], $ctx ) ) {
					return;
				}
				$record = $ctx->index()->get_class( strtolower( ltrim( $d['class_fqn'], '\\' ) ) );
				if ( null === $record || 'class' !== $record['kind'] || isset( $record['methods']['__callstatic'] ) ) {
					return;
				}
				if ( ! isset( $record['methods'][ $d['method'] ] ) || ! empty( $record['methods'][ $d['method'] ]['static'] ) ) {
					return;
				}
				if ( $ctx->is_guarded( $index, array() ) ) {
					return;
				}
				$method = $ctx->stream()->at( $index + 2 );
				$ctx->report(
					'static_call_nonstatic',
					'8.0',
					'break',
					$ctx->stream()->at( $index )->line,
					$d['class'] . '::' . ( null === $method ? $d['method'] : $method->text ) . '()',
					''
				);
			}
		);
	}

	/**
	 * Whether the arguments are a lone '...' (Foo::bar(...) makes a closure).
	 *
	 * @param array   $args Argument ranges from the event.
	 * @param Context $ctx  Context.
	 * @return bool
	 */
	private function is_first_class_callable( array $args, Context $ctx ): bool {
		if ( 1 !== count( $args['ranges'] ) || $args['ranges'][0][0] !== $args['ranges'][0][1] ) {
			return false;
		}
		$t = $ctx->stream()->at( $args['ranges'][0][0] );
		return null !== $t && T_ELLIPSIS === $t->id;
	}
}

/**
 * Reports "self::m", "parent::m" and "static::m" strings passed where a
 * built-in or WordPress function takes a callback: deprecated in PHP 8.2,
 * alone or as the method half of array( $this, 'parent::m' ). Also reports
 * the two-element array literal array( 'self', 'm' ) (first element exactly
 * self, parent or static, in any case) in the callback position.
 *
 * The finding sits on the line PHP reports (php:8.2-cli to php:8.5-cli):
 * the line of the call's name, since the callable is checked when the call
 * runs. call_user_func() and call_user_func_array() resolved while compiling
 * (global code, a fully qualified name or an imported function), with no
 * unpacked or named argument, are compiled into an
 * opcode that checks the callable and carries the line of that argument
 * instead: see report_line() and arg_line().
 */
final class Relative_Callable_String_Rule implements Rule {
	/**
	 * Callback-taking function => position of its callback argument.
	 *
	 * @var int[]
	 */
	const CALLBACK_POSITION = array(
		'call_user_func'             => 0,
		'call_user_func_array'       => 0,
		'is_callable'                => 0,
		'array_map'                  => 0,
		'register_shutdown_function' => 0,
		'set_error_handler'          => 0,
		'set_exception_handler'      => 0,
		'spl_autoload_register'      => 0,
		'ob_start'                   => 0,
		'array_filter'               => 1,
		'array_walk'                 => 1,
		'array_reduce'               => 1,
		'usort'                      => 1,
		'uasort'                     => 1,
		'uksort'                     => 1,
		'add_action'                 => 1,
		'add_filter'                 => 1,
		'register_activation_hook'   => 1,
		'register_deactivation_hook' => 1,
		'add_shortcode'              => 1,
	);

	/**
	 * Stable rule id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'relative_callable_string';
	}

	/**
	 * Registers the string and call listeners.
	 *
	 * @param Scope_Tracker $tracker Tracker to listen on.
	 * @param Context       $ctx     Reporting context.
	 * @return void
	 */
	public function subscribe( Scope_Tracker $tracker, Context $ctx ): void {
		$tracker->on(
			'call',
			function ( array $d, int $index ) use ( $ctx, $tracker ): void {
				$this->check_array_callable( $d, $index, $ctx, $tracker );
			}
		);
		$tracker->on(
			'string',
			function ( array $d, int $index ) use ( $ctx, $tracker ): void {
				$of = $d['arg_of'];
				if ( self::in_named_function( $tracker ) ) {
					return;
				}
				if ( '' === $of || ! isset( self::CALLBACK_POSITION[ $of ] ) || self::CALLBACK_POSITION[ $of ] !== $d['arg_index'] ) {
					return;
				}
				if ( 1 !== preg_match( '/^(self|parent|static)::[A-Za-z_\x80-\xff][A-Za-z0-9_\x80-\xff]*$/iD', $d['value'] ) ) {
					return;
				}
				if ( $ctx->is_guarded( $index, array() ) ) {
					return;
				}
				$ctx->report( 'relative_callable_string', '8.2', 'deprecated', self::report_line( $ctx, $tracker, (int) $d['arg_call'], (int) $d['arg_index'] ), $d['value'], '' );
			}
		);
	}

	/**
	 * Report an array( 'self', 'm' ) literal in the callback position of a call.
	 *
	 * @param array   $d     Call event data.
	 * @param int     $index Index of the call name.
	 * @param Context       $ctx     Context.
	 * @param Scope_Tracker $tracker Tracker.
	 * @return void
	 */
	private function check_array_callable( array $d, int $index, Context $ctx, Scope_Tracker $tracker ): void {
		if ( self::in_named_function( $tracker ) ) {
			return;
		}
		$of   = $d['lc'];
		$args = $d['args'];
		if ( ! isset( self::CALLBACK_POSITION[ $of ] ) || ! empty( $args['unpack'] ) || ! empty( $args['named'] ) ) {
			return;
		}
		$at = self::CALLBACK_POSITION[ $of ];
		if ( ! isset( $args['ranges'][ $at ] ) ) {
			return;
		}
		$stream = $ctx->stream();
		$range  = $args['ranges'][ $at ];
		$first  = $stream->at( $range[0] );
		if ( null === $first ) {
			return;
		}
		if ( T_ARRAY === $first->id ) {
			$open = $range[0] + 1;
		} else {
			$open = $range[0];
		}
		$opener = $stream->at( $open );
		if ( null === $opener || ! ( $opener->is( T_ARRAY === $first->id ? '(' : '[' ) ) || $stream->matching( $open ) !== $range[1] ) {
			return;
		}
		$items = $stream->args( $open );
		if ( 2 !== count( $items['ranges'] ) || ! empty( $items['unpack'] ) || ! empty( $items['named'] ) ) {
			return;
		}
		$class = $items['ranges'][0];
		$ct    = $stream->at( $class[0] );
		if ( $class[0] !== $class[1] || null === $ct || T_CONSTANT_ENCAPSED_STRING !== $ct->id ) {
			return;
		}
		$word = self::unquote( $ct->text );
		if ( ! in_array( strtolower( $word ), array( 'self', 'parent', 'static' ), true ) ) {
			return;
		}
		$method = '(dynamic)';
		$mr     = $items['ranges'][1];
		$mt     = $stream->at( $mr[0] );
		if ( $mr[0] === $mr[1] && null !== $mt && T_CONSTANT_ENCAPSED_STRING === $mt->id ) {
			$method = self::unquote( $mt->text );
		}
		if ( $ctx->is_guarded( $index, array() ) ) {
			return;
		}
		$ctx->report( 'relative_callable_string', '8.2', 'deprecated', self::report_line( $ctx, $tracker, $index, $at ), $word . '::' . $method, '' );
	}

	/**
	 * The line PHP reports the deprecation on: the line of the call's name,
	 * or for call_user_func() and call_user_func_array() compiled into
	 * ZEND_INIT_USER_CALL, the line of the callable argument (arg_line()).
	 * Those two are compiled that way when the name resolves while compiling
	 * (global code, a fully qualified name or a use function import) and no
	 * argument is unpacked or named (checked on php:8.2-cli to php:8.5-cli).
	 *
	 * @param Context       $ctx     Context.
	 * @param Scope_Tracker $tracker Tracker.
	 * @param int           $call    Index of the call's name token.
	 * @param int           $at      Index of the callable argument.
	 * @return int
	 */
	private static function report_line( Context $ctx, Scope_Tracker $tracker, int $call, int $at ): int {
		$stream = $ctx->stream();
		$name   = $stream->at( $call );
		if ( null === $name ) {
			return 0;
		}
		if ( 0 !== $at ) {
			return $name->line;
		}
		$fn = $tracker->resolver()->resolve_function( $name->text );
		if ( ! $fn['certain'] || ( 'call_user_func' !== $fn['fqn'] && 'call_user_func_array' !== $fn['fqn'] ) ) {
			return $name->line;
		}
		$args   = $stream->args( $call + 1 );
		$ranges = $args['ranges'];
		if ( array() === $ranges || ( 'call_user_func_array' === $fn['fqn'] && 2 !== count( $ranges ) ) ) {
			return $name->line;
		}
		if ( ! empty( $args['unpack'] ) || ! empty( $args['named'] ) ) {
			return $name->line;
		}
		return self::arg_line( $stream, $ranges[0] );
	}

	/**
	 * The line ZEND_INIT_USER_CALL carries: the line of the argument as
	 * compiled. A literal array of scalars is folded into one constant that
	 * keeps the line of its first element; any other array literal compiles
	 * its elements in order, so the line of the last one remains. Anything
	 * else (a string) keeps the line of its first token.
	 *
	 * @param Token_Stream $stream Stream.
	 * @param int[]        $range  Inclusive token range of the argument.
	 * @return int
	 */
	private static function arg_line( Token_Stream $stream, array $range ): int {
		$first = $stream->at( $range[0] );
		if ( null === $first ) {
			return 0;
		}
		$open   = T_ARRAY === $first->id ? $range[0] + 1 : $range[0];
		$opener = $stream->at( $open );
		if ( null !== $opener && $opener->is( T_ARRAY === $first->id ? '(' : '[' ) && $stream->matching( $open ) === $range[1] ) {
			$items = $stream->args( $open )['ranges'];
			if ( array() !== $items ) {
				$constant = true;
				foreach ( $items as $item ) {
					$t        = $stream->at( $item[0] );
					$constant = $constant && $item[0] === $item[1] && null !== $t && in_array( $t->id, array( T_CONSTANT_ENCAPSED_STRING, T_LNUMBER, T_DNUMBER ), true );
				}
				$pick = $stream->at( $constant ? $items[0][0] : $items[ count( $items ) - 1 ][0] );
				return null === $pick ? $first->line : $pick->line;
			}
		}
		return $first->line;
	}

	/**
	 * Whether the innermost function scope is a named function that is not a
	 * method: no class scope can exist there, so self, parent and static in
	 * a callable are not deprecated (they just fail). Closures stay reported,
	 * since they can be bound to a class.
	 *
	 * @param Scope_Tracker $tracker Tracker.
	 * @return bool
	 */
	private static function in_named_function( Scope_Tracker $tracker ): bool {
		$fn = $tracker->current_function();
		return null !== $fn && null !== $fn['name'] && empty( $fn['is_method'] );
	}

	/**
	 * The text inside a quoted string token.
	 *
	 * @param string $text Token text.
	 * @return string
	 */
	private static function unquote( string $text ): string {
		if ( 'b' === $text[0] || 'B' === $text[0] ) {
			$text = substr( $text, 1 );
		}
		return (string) substr( $text, 1, -1 );
	}
}

/**
 * Reports trigger_error() or user_error() called with E_USER_ERROR as the
 * error level: deprecated in PHP 8.4.
 */
final class Trigger_Error_User_Error_Rule implements Rule {
	/**
	 * Stable rule id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'trigger_error_user_error';
	}

	/**
	 * Registers the call listener.
	 *
	 * @param Scope_Tracker $tracker Tracker to listen on.
	 * @param Context       $ctx     Reporting context.
	 * @return void
	 */
	public function subscribe( Scope_Tracker $tracker, Context $ctx ): void {
		$tracker->on(
			'call',
			function ( array $d, int $index ) use ( $ctx ): void {
				if ( 'trigger_error' !== $d['lc'] && 'user_error' !== $d['lc'] && '\\trigger_error' !== $d['lc'] && '\\user_error' !== $d['lc'] ) {
					return;
				}
				$name = $this->candidate( $d['name'], $ctx );
				if ( 'trigger_error' !== $name && 'user_error' !== $name ) {
					return;
				}
				$args = $d['args'];
				$at   = isset( $args['named']['error_level'] ) ? $args['named']['error_level'] : 1;
				if ( ! empty( $args['unpack'] ) || ! isset( $args['ranges'][ $at ] ) ) {
					return;
				}
				$range = $args['ranges'][ $at ];
				$first = $range[0];
				if ( isset( $args['named']['error_level'] ) ) {
					// Skip the label and its colon.
					$first += 2;
				}
				if ( $first !== $range[1] ) {
					return;
				}
				$t = $ctx->stream()->at( $first );
				if ( null === $t || ! $t->is_name() || 'E_USER_ERROR' !== ltrim( $t->text, '\\' ) ) {
					return;
				}
				if ( $ctx->is_guarded( $index, array() ) ) {
					return;
				}
				$ctx->report( 'trigger_error_user_error', '8.4', 'deprecated', $ctx->stream()->at( $index )->line, $name, '' );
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

/**
 * Reports is_a() and is_subclass_of() called with a class name string as the
 * first argument while $allow_string is false: deprecated in PHP 8.6
 * (https://wiki.php.net/rfc/deprecations_php_8_6#deprecate_is_a_with_string_when_allow_string_is_false).
 * Only a string literal or Name::class counts as a string, so a variable
 * holding a class name is not reported. is_a() defaults $allow_string to
 * false, is_subclass_of() to true, so is_subclass_of() is reported only with
 * a literal false. A runtime deprecation, so guards apply.
 */
final class Is_A_String_Rule implements Rule {
	/**
	 * Default of $allow_string per function.
	 */
	const DEFAULTS = array(
		'is_a'           => false,
		'is_subclass_of' => true,
	);

	/**
	 * Stable rule id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'is_a_string';
	}

	/**
	 * Registers the call listener.
	 *
	 * @param Scope_Tracker $tracker Tracker to listen on.
	 * @param Context       $ctx     Reporting context.
	 * @return void
	 */
	public function subscribe( Scope_Tracker $tracker, Context $ctx ): void {
		$tracker->on(
			'call',
			function ( array $d, int $index ) use ( $ctx ): void {
				$lc = ltrim( $d['lc'], '\\' );
				if ( ! isset( self::DEFAULTS[ $lc ] ) || ! $ctx->applies( '8.6' ) || ! empty( $d['args']['unpack'] ) ) {
					return;
				}
				$name = $this->candidate( $d['name'], $ctx );
				if ( $lc !== $name ) {
					return;
				}
				$args   = $d['args'];
				$stream = $ctx->stream();
				$object = self::arg( $args, 'object_or_class', 0 );
				if ( null === $object || ! self::is_class_string( $stream, $object ) ) {
					return;
				}
				$allow = self::arg( $args, 'allow_string', 2 );
				if ( null === $allow ? self::DEFAULTS[ $lc ] : ! self::is_false( $stream, $allow ) ) {
					return;
				}
				if ( $ctx->is_guarded( $index, array() ) ) {
					return;
				}
				$ctx->report( 'is_a_string', '8.6', 'deprecated', $stream->at( $index )->line, $name, '' );
			}
		);
	}

	/**
	 * Token range of an argument passed by position or by name, without the label.
	 *
	 * @param array  $args     Call arguments.
	 * @param string $named    Parameter name.
	 * @param int    $position Position.
	 * @return int[]|null
	 */
	private static function arg( array $args, string $named, int $position ): ?array {
		if ( isset( $args['named'][ $named ] ) ) {
			$range = $args['ranges'][ $args['named'][ $named ] ] ?? null;
			return null === $range ? null : array( $range[0] + 2, $range[1] );
		}
		if ( ! isset( $args['ranges'][ $position ] ) ) {
			return null;
		}
		foreach ( $args['named'] as $at ) {
			if ( $at <= $position ) {
				// A named argument before this position: the positional reading is unsure.
				return null;
			}
		}
		return $args['ranges'][ $position ];
	}

	/**
	 * Whether the range is a plain string literal or Name::class.
	 *
	 * @param Token_Stream $stream Stream.
	 * @param int[]        $range  Range.
	 * @return bool
	 */
	private static function is_class_string( Token_Stream $stream, array $range ): bool {
		$first = $stream->at( $range[0] );
		if ( null === $first ) {
			return false;
		}
		if ( $range[0] === $range[1] ) {
			return T_CONSTANT_ENCAPSED_STRING === $first->id;
		}
		$colons = $stream->at( $range[0] + 1 );
		$class  = $stream->at( $range[0] + 2 );
		return $range[1] === $range[0] + 2 && ( $first->is_name() || T_STATIC === $first->id ) && null !== $colons && T_DOUBLE_COLON === $colons->id && null !== $class && T_CLASS === $class->id;
	}

	/**
	 * Whether the range is the literal false.
	 *
	 * @param Token_Stream $stream Stream.
	 * @param int[]        $range  Range.
	 * @return bool
	 */
	private static function is_false( Token_Stream $stream, array $range ): bool {
		$t = $stream->at( $range[0] );
		return $range[0] === $range[1] && null !== $t && $t->is_name() && 'false' === strtolower( ltrim( $t->text, '\\' ) );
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
