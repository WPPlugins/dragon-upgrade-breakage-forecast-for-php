<?php
/**
 * The single walk over a file's tokens that every rule listens to.
 *
 * @package DragonPhpCompatibilityChecker
 */

namespace DragonPhpCompatibilityChecker\Engine;

defined( 'ABSPATH' ) || exit;

/**
 * Walks the significant tokens once, keeping a stack of open blocks, the
 * classes and functions being declared, and the namespace and imports,
 * and fires events that rules subscribe to with on(). Listeners are called
 * as listener( array $data, int $index ) and may read blocks(),
 * current_class(), current_function(), statement_start(), paren_depth()
 * and resolver(): those describe the walk at the moment of the call.
 *
 * Extending the walk: run() calls step() for every index in order, and
 * step() calls advance(). advance() first returns early for quiet ranges
 * (tokens a header reader already consumed: a declared name, an import
 * list, a class header, a return type, a trait adaptation block), then
 * closes ended arrow functions, opens read-ahead bodies, and dispatches by
 * token id. A per-token event that must see every token fires in step(),
 * around the advance() call (see per-token timing below); one that must
 * skip header tokens fires inside advance() right after the quiet check.
 * Events go through fire( event, data, index ).
 *
 * Per-token events, all fired from step():
 * - token( token ) for every significant token, quiet or not, before
 *   advance().
 * - The rest fire after advance(), only outside quiet ranges and outside
 *   the string parts of interpolated strings (literal text and simple
 *   interpolations such as "$a[KEY]" or "$o->name", whose key is a literal
 *   and whose member is a property); the code inside a {$ } or ${ } part
 *   fires them, except variable.
 * - call( name, lc, kind, open, args, in_class ): a name followed by '(',
 *   not after a member operator, 'function', 'new' or 'const', and not the
 *   header of a match expression. 'match' and the read-only keyword fire
 *   here whether the lexer made them names (7.4) or keywords (8.x), except
 *   for a match expression or the read-only modifier in a class body or a
 *   parameter. Those keyword tokens report kind 'unqualified'.
 * - static_call( class, class_lc, class_fqn, method, open, args ): a name
 *   or 'static' followed by '::', an identifier and '('. class_lc is the
 *   class as written, lowercased; class_fqn is resolve_class() of it.
 * - constant( name, lc ): a name not followed by '(' or '::' that is not
 *   a declaration, a label, a type, a member or true/false/null. See
 *   is_constant(); signature types are marked by read_params(), catch
 *   types at the 'catch', class-body types by is_class_type(), and hook
 *   names by in_hook_list(). A relative name (namespace\X) never fires.
 * - variable( name ): every T_VARIABLE outside interpolated strings.
 * - property_assign( property, name, via_offset ): $this->name followed by
 *   an assignment operator ('=', '??=' or a compound assignment such as
 *   '.=' or '+='), directly or after one or more [...] offsets
 *   ($this->list[] = 1, $this->map['k'] = 1: via_offset true), outside
 *   interpolated strings, when the nearest function block is the body of
 *   a non-static method of the current class (never a closure, an arrow
 *   function or a function declared inside a method). property is the
 *   lowercased name, name as written. Fires at the $this token, after
 *   variable.
 * - cast( text ): a cast token, lowercased with spaces and tabs removed.
 * - string( value, arg_of, arg_index, arg_call ): a T_CONSTANT_ENCAPSED_STRING.
 *   value is unquoted (single-quoted: \' and \\ resolved; double-quoted:
 *   raw). arg_of is the lowercased name of the innermost call (a call
 *   event) whose parentheses are open, when no blocker sits above it and
 *   no block (closure, arrow function, match, interpolation) opened since
 *   it; arg_index is the top-level argument range holding the string,
 *   and arg_call the index of that call's name token (null with arg_of '').
 *   Blockers are brackets whose contents are not that call's arguments:
 *   method, static and variable calls, new, a declaration's parameter or
 *   use list, and array access. Array literals and grouping parentheses
 *   are transparent. The call stack ($calls) is pushed at the call or the
 *   blocker's '(' and popped when the walk passes its matching closer.
 * - import( kind, alias ) for each name a use statement at the file or
 *   namespace level imports (group uses included): kind is class, function
 *   or const, alias the name the import declares as written (the 'as'
 *   name, else the last segment). Fired at the imported name.
 * - case_label( terminator, keyword, start ) at the ':' or ';' ending a
 *   case label of a switch, before the case block is pushed;
 *   default_label( same ) for a default label. start is the keyword index.
 *
 * Block stack invariants:
 * - blocks[0] is the root block, kind 'file', open -1. It is never popped
 *   during the walk, so blocks() is never empty and file_end sees only it.
 * - Every block carries the public record fields kind, open, cond,
 *   has_else, early_exits and cond_chain. 'open' is the index of the token
 *   that opened the body: the '{', the ':' of alternative syntax, the first
 *   token of an unbraced body, the '=>' of an arrow function, the ':' or
 *   ';' ending a case label, or the keyword of an unbraced namespace. 'cond' is the inclusive index range inside the parentheses
 *   of if, elseif, while, for, foreach, switch and match, else null.
 *   'cond_chain' lists the condition ranges of the preceding if/elseif on
 *   an elseif or else block. 'has_else' is exact for a braced if/elseif
 *   (read from the token after its matching '}') and false for the
 *   alternative and unbraced forms, where the else is only known when the
 *   body closes. 'early_exits' on a block lists, in order, every 'if'
 *   without else directly inside it whose last statement is return,
 *   throw, exit/die, break or continue: array( 'cond' => range of the if,
 *   'end' => last index of the if body ).
 * - Internal fields (the event code may read them, never write them): 'mode' (below),
 *   'close_at' (matching '}' of a brace block, -1 otherwise), 'end' (the
 *   end keyword id of an alternative-syntax block), 'stmt' (start of the
 *   current statement inside the block, -1 before the first; for match,
 *   arrow and expression braces it is the enclosing statement), 'paren'
 *   and 'bracket' (open '(' and '[' counts when the block opened, restored
 *   when it closes), 'expr' (an expression block: closing it does not end
 *   a statement), 'do' (a do loop), 'q' (open ternaries in an arrow body)
 *   and 'close' (set as it is popped).
 * - Kind 'attribute' is never pushed: an attribute group is one
 *   Token::T_ATTRIBUTE token, so it holds no tokens to be inside of.
 *
 * Block modes: 'file' (the root), 'brace' (closes at its matching '}'),
 * 'alt' (alternative syntax, closes at its end keyword, or at else/elseif
 * for an if chain), 'stmt' (an unbraced body, closes where its single
 * statement ends), 'case' (closes at the next case/default or the end of
 * its switch), 'arrow' (an arrow function body, closes where the
 * expression ends) and 'ns' (an unbraced namespace, closes at the next
 * namespace declaration or the end of the file). A namespace declaration
 * pops every block above the root first: PHP allows it only at the top
 * level, so anything still open there is broken code.
 *
 * Per-token timing: step( i ) wraps advance( i ), which applies token i to
 * the state. An event fired in step() before advance() sees the state left
 * by token i - 1: at a '{' the block is not yet pushed, at a '}' it is not
 * yet popped, at a ';' the statement and any unbraced bodies it ends are
 * still open, and an arrow body that token i ends is still on the stack.
 * An event fired after advance() sees the state including token i. Many
 * branches of advance() return early, so per-token events belong in
 * step(), never inside advance(). Header events (namespace, class_start,
 * function_signature) fire from inside advance() while it reads ahead.
 *
 * Event timing: namespace fires after the blocks above the root are popped
 * and the resolver is reset and entered, before the namespace block is
 * pushed. class_start fires when the body's '{' is reached (with the
 * index of the declaration keyword) after the record becomes
 * current_class() and before the class block is pushed. function_signature
 * fires at the 'function'/'fn' keyword, before the body block is pushed
 * and before the function becomes current_function(). class_end fires
 * after the class block is popped, while the record is still
 * current_class(). file_end fires once, after every block above the root
 * is popped, with index = token count. So class_start, class_end and
 * function_signature all see the enclosing scope in blocks(). Because
 * class_start waits for the '{', events for tokens between the keyword and
 * the body fire first: in new class( fn() => 1 ) {} the arrow function's
 * function_signature fires before the anonymous class's class_start.
 */
final class Scope_Tracker {
	/**
	 * Most blocks open at once; deeper nesting is refused as too_complex.
	 */
	const MAX_DEPTH = Token_Stream::MAX_DEPTH;

	/**
	 * Work limits, see Token_Stream::from_code().
	 *
	 * @var array
	 */
	private $limits;
	/**
	 * Token stream.
	 *
	 * @var Token_Stream
	 */
	private $stream;

	/**
	 * Name resolver fed with namespaces and imports.
	 *
	 * @var Name_Resolver
	 */
	private $resolver;

	/**
	 * Significant tokens.
	 *
	 * @var Token[]
	 */
	private $tokens = array();

	/**
	 * Number of significant tokens.
	 *
	 * @var int
	 */
	private $n = 0;

	/**
	 * Listeners by event name.
	 *
	 * @var array
	 */
	private $listeners = array();

	/**
	 * Open blocks, the root 'file' block first.
	 *
	 * @var array
	 */
	private $blocks = array();

	/**
	 * Class records being declared, innermost last.
	 *
	 * @var array
	 */
	private $classes = array();

	/**
	 * Function records whose bodies are open, innermost last.
	 *
	 * @var array
	 */
	private $functions = array();

	/**
	 * Openers read ahead: index of the token that opens the body => spec.
	 *
	 * @var array
	 */
	private $pending = array();

	/**
	 * Quiet ranges: first index => last index.
	 *
	 * @var int[]
	 */
	private $quiet = array();

	/**
	 * Last index of the quiet range in force.
	 *
	 * @var int
	 */
	private $quiet_until = -1;

	/**
	 * Attribute texts waiting for the next declaration.
	 *
	 * @var string[]
	 */
	private $pending_attributes = array();

	/**
	 * Whether the next significant token starts a statement.
	 *
	 * @var bool
	 */
	private $stmt_open = true;

	/**
	 * Open '(' count.
	 *
	 * @var int
	 */
	private $paren = 0;

	/**
	 * Open '[' count.
	 *
	 * @var int
	 */
	private $bracket = 0;

	/**
	 * If chain waiting for its else/elseif: 'next' index and 'conds' so far.
	 *
	 * @var array|null
	 */
	private $chain = null;

	/**
	 * T_IF index => condition chain, for 'else if' written as two words.
	 *
	 * @var array
	 */
	private $else_if = array();

	/**
	 * Index of the 'while' that ends a do-while, -1 when none.
	 *
	 * @var int
	 */
	private $do_tail = -1;

	/**
	 * Open calls and argument-hiding brackets, innermost last. A call entry
	 * has the lowercased name in 'lc'; a blocker (a method or static call,
	 * a variable callee, new, a closure parameter list, an array access)
	 * has ''. Each keeps 'open', 'close', 'ranges' (call only), 'cursor'
	 * (the argument range strings reached so far) and 'depth' (block count
	 * when the call was seen).
	 *
	 * @var array
	 */
	private $calls = array();

	/**
	 * Interpolated strings being read, innermost last: array( 'code' =>
	 * false, 'end' => closing quote text or T_END_HEREDOC ) for a string
	 * part, array( 'code' => true, 'close' => index of the closing '}' )
	 * for a {$ } or ${ } part.
	 *
	 * @var array
	 */
	private $interpolation = array();

	/**
	 * Indexes of name and modifier tokens in parameter and catch type
	 * positions, which are never a call or a constant.
	 *
	 * @var bool[]
	 */
	private $type_tokens = array();

	/**
	 * Open indexes of property hook lists ('{' after a property declaration).
	 *
	 * @var bool[]
	 */
	private $hook_lists = array();

	/**
	 * Last index of the class-body type scan in force, and its verdict.
	 *
	 * @var int
	 */
	private $class_scan_until = -1;

	/**
	 * Whether the names up to $class_scan_until are types.
	 *
	 * @var bool
	 */
	private $class_scan_type = false;

	/**
	 * Cast token ids.
	 *
	 * @var bool[]
	 */
	private $cast_ids;

	/**
	 * Ids of tokens after which a name is declared, imported, instantiated
	 * or a label, never a constant use.
	 *
	 * @var bool[]
	 */
	private $not_before_constant;

	/**
	 * Token ids that only exist on some PHP versions.
	 *
	 * @var int[]
	 */
	private $ids;

	/**
	 * Alternative-syntax end keyword ids.
	 *
	 * @var bool[]
	 */
	private $end_keywords;

	/**
	 * Compound assignment operator ids ('=' itself is punctuation).
	 *
	 * @var bool[]
	 */
	private $assign_ids;

	/**
	 * Visibility and read-only modifier ids, for parameters.
	 *
	 * @var bool[]
	 */
	private $param_modifiers;

	/**
	 * Constructor.
	 *
	 * run() checks the deadline and memory ceiling in $limits every
	 * Token_Stream::CHECK_EVERY tokens and throws an OverflowException (see
	 * Token_Stream::enforce()) once one is passed; more than MAX_DEPTH open
	 * blocks throws one with Token_Stream::TOO_COMPLEX.
	 *
	 * @param Token_Stream  $stream   Token stream.
	 * @param Name_Resolver $resolver Name resolver.
	 * @param array         $limits   Work limits: 'deadline', 'memory'.
	 */
	public function __construct( Token_Stream $stream, Name_Resolver $resolver, array $limits = array() ) {
		$this->stream   = $stream;
		$this->resolver = $resolver;
		$this->limits   = $limits;
		$this->ids      = array();
		foreach ( array( 'T_MATCH', 'T_ENUM', 'T_READONLY', 'T_PUBLIC_SET', 'T_PROTECTED_SET', 'T_PRIVATE_SET' ) as $name ) {
			$this->ids[ $name ] = defined( $name ) ? (int) constant( $name ) : PHP_INT_MIN;
		}
		$this->end_keywords    = array(
			T_ENDIF      => true,
			T_ENDWHILE   => true,
			T_ENDFOR     => true,
			T_ENDFOREACH => true,
			T_ENDSWITCH  => true,
			T_ENDDECLARE => true,
		);
		$this->param_modifiers = array(
			T_PUBLIC    => true,
			T_PROTECTED => true,
			T_PRIVATE   => true,
		);
		foreach ( array( 'T_READONLY', 'T_PUBLIC_SET', 'T_PROTECTED_SET', 'T_PRIVATE_SET' ) as $name ) {
			if ( PHP_INT_MIN !== $this->ids[ $name ] ) {
				$this->param_modifiers[ $this->ids[ $name ] ] = true;
			}
		}
		$this->cast_ids = array(
			T_INT_CAST    => true,
			T_BOOL_CAST   => true,
			T_DOUBLE_CAST => true,
			T_STRING_CAST => true,
			T_ARRAY_CAST  => true,
			T_OBJECT_CAST => true,
		);
		if ( defined( 'T_UNSET_CAST' ) ) {
			$this->cast_ids[ (int) constant( 'T_UNSET_CAST' ) ] = true;
		}
		$this->assign_ids = array();
		foreach ( array( T_COALESCE_EQUAL, T_PLUS_EQUAL, T_MINUS_EQUAL, T_MUL_EQUAL, T_DIV_EQUAL, T_CONCAT_EQUAL, T_MOD_EQUAL, T_POW_EQUAL, T_AND_EQUAL, T_OR_EQUAL, T_XOR_EQUAL, T_SL_EQUAL, T_SR_EQUAL ) as $id ) {
			$this->assign_ids[ $id ] = true;
		}
		$this->not_before_constant = array();
		foreach ( array( T_FUNCTION, T_CONST, T_NEW, T_USE, T_NAMESPACE, T_CLASS, T_INTERFACE, T_TRAIT, T_EXTENDS, T_IMPLEMENTS, T_INSTANCEOF, T_INSTEADOF, T_GOTO, T_AS, $this->ids['T_ENUM'] ) as $id ) {
			$this->not_before_constant[ $id ] = true;
		}
	}

	/**
	 * Subscribe to an event.
	 *
	 * @param string   $event    Event name.
	 * @param callable $listener Called as listener( array $data, int $index ).
	 * @return void
	 */
	public function on( string $event, callable $listener ): void {
		$this->listeners[ $event ][] = $listener;
	}

	/**
	 * The resolver, with the namespace and imports at the current position.
	 *
	 * @return Name_Resolver
	 */
	public function resolver(): Name_Resolver {
		return $this->resolver;
	}

	/**
	 * The token stream.
	 *
	 * @return Token_Stream
	 */
	public function stream(): Token_Stream {
		return $this->stream;
	}

	/**
	 * The open block stack at the current position, the root 'file' block
	 * (open -1) first.
	 *
	 * @return array
	 */
	public function blocks(): array {
		return $this->blocks;
	}

	/**
	 * The innermost class being declared, as recorded so far.
	 *
	 * @return array|null
	 */
	public function current_class(): ?array {
		$k = count( $this->classes );
		return $k > 0 ? $this->classes[ $k - 1 ] : null;
	}

	/**
	 * The innermost function whose body is open.
	 *
	 * @return array|null
	 */
	public function current_function(): ?array {
		$k = count( $this->functions );
		return $k > 0 ? $this->functions[ $k - 1 ] : null;
	}

	/**
	 * Index of the first token of the current statement in the innermost
	 * block (for an expression block such as match, the statement holding
	 * it); -1 before the first statement of a block.
	 *
	 * @return int
	 */
	public function statement_start(): int {
		return $this->blocks ? $this->blocks[ count( $this->blocks ) - 1 ]['stmt'] : -1;
	}

	/**
	 * Open '(' count since the innermost block opened.
	 *
	 * @return int
	 */
	public function paren_depth(): int {
		return $this->blocks ? $this->paren - $this->blocks[ count( $this->blocks ) - 1 ]['paren'] : $this->paren;
	}

	/**
	 * Walk the file once and fire the events.
	 *
	 * @return void
	 * @throws \OverflowException When a limit or the nesting cap is passed.
	 */
	public function run(): void {
		$this->tokens             = $this->stream->all();
		$this->n                  = count( $this->tokens );
		$this->blocks             = array();
		$this->classes            = array();
		$this->functions          = array();
		$this->pending            = array();
		$this->quiet              = array();
		$this->quiet_until        = -1;
		$this->pending_attributes = array();
		$this->paren              = 0;
		$this->bracket            = 0;
		$this->chain              = null;
		$this->else_if            = array();
		$this->do_tail            = -1;
		$this->calls              = array();
		$this->interpolation      = array();
		$this->type_tokens        = array();
		$this->hook_lists         = array();
		$this->class_scan_until   = -1;
		$this->class_scan_type    = false;
		$this->resolver->reset();

		$this->blocks[]  = $this->new_block( 'file', -1, 'file' );
		$this->stmt_open = true;

		$check = 0;
		for ( $i = 0; $i < $this->n; $i++ ) {
			if ( $i >= $check ) {
				Token_Stream::enforce( $this->limits );
				$check = $i + Token_Stream::CHECK_EVERY;
			}
			$this->step( $i );
		}

		$this->pop_to( 1, $this->n - 1 );
		$this->fire( 'file_end', array(), $this->n );
	}

	/**
	 * Process one significant token. A thin wrapper around advance() so that
	 * per-token events can fire on either side of the state update (see the
	 * class docblock, event timing).
	 *
	 * @param int $i Index.
	 * @return void
	 */
	private function step( int $i ): void {
		$t = $this->tokens[ $i ];
		$this->fire( 'token', array( 'token' => $t ), $i );
		$context = $this->string_context( $i, $t );

		$this->advance( $i );

		if ( 0 === $t->id && '{' === $t->text ) {
			$this->note_hook_list( $i );
		}
		if ( 1 !== $context && $i > $this->quiet_until ) {
			$this->code_events( $i, $t, 0 === $context );
		}
		for ( $k = count( $this->calls ) - 1; $k >= 0 && $this->calls[ $k ]['close'] <= $i; $k-- ) {
			array_pop( $this->calls );
		}
	}

	/**
	 * Apply one significant token to the walk state: blocks, statements,
	 * depth, declarations and the structural events.
	 *
	 * @param int $i Index.
	 * @return void
	 */
	private function advance( int $i ): void {
		if ( isset( $this->quiet[ $i ] ) && $this->quiet[ $i ] > $this->quiet_until ) {
			$this->quiet_until = $this->quiet[ $i ];
		}
		if ( $i <= $this->quiet_until ) {
			return;
		}

		$t  = $this->tokens[ $i ];
		$id = $t->id;

		while ( 'arrow' === $this->top()['mode'] && $this->ends_arrow( $t ) ) {
			$this->pop_block( $i - 1, -1 );
			$this->stmt_open = false;
		}

		if ( isset( $this->pending[ $i ] ) ) {
			$spec = $this->pending[ $i ];
			unset( $this->pending[ $i ] );
			if ( $this->open_pending( $spec, $i, $t ) ) {
				return;
			}
		}

		if ( 0 === $id && '}' === $t->text ) {
			$this->close_brace( $i );
			return;
		}
		// Keyword ids used as names (Foo::DEFAULT, $o->else, foo( endif: 1 )) never end a block.
		$keyword = $id > 0 && ! $this->is_member_name( $i );
		if ( $keyword && isset( $this->end_keywords[ $id ] ) ) {
			$this->close_alt( $i, $id );
			return;
		}
		if ( $keyword && ( T_ELSE === $id || T_ELSEIF === $id ) && ! ( null !== $this->chain && $this->chain['next'] === $i ) ) {
			$top = $this->top();
			if ( 'alt' === $top['mode'] && ( 'if' === $top['kind'] || 'elseif' === $top['kind'] ) ) {
				$this->pop_block( $i, $i );
				$this->stmt_open = false;
			}
		} elseif ( $keyword && ( T_CASE === $id || T_DEFAULT === $id ) && 'case' === $this->top()['kind'] && $this->at_base_depth() ) {
			$this->pop_block( $i - 1, -1 );
			$this->stmt_open = true;
		}

		if ( $this->stmt_open && $this->starts_statement( $t ) ) {
			$this->blocks[ count( $this->blocks ) - 1 ]['stmt'] = $i;
			$this->stmt_open                                    = false;
		}

		if ( 0 === $id ) {
			$this->punctuation( $i, $t );
			return;
		}

		switch ( $id ) {
			case Token::T_NAME:
				$this->name( $i, $t );
				return;
			case Token::T_ATTRIBUTE:
				if ( $this->attribute_is_pending( $i ) ) {
					$this->pending_attributes[] = $t->text;
				}
				return;
			case T_VARIABLE:
				$this->variable( $i, $t );
				return;
			case T_CURLY_OPEN:
			case T_DOLLAR_OPEN_CURLY_BRACES:
				$this->push_block( $this->new_block( 'block', $i, 'brace', array( 'expr' => true ) ) );
				return;
			case T_CLOSE_TAG:
			case T_INLINE_HTML:
				if ( $this->at_base_depth() ) {
					$this->end_statement( $i );
				}
				return;
		}

		if ( $this->is_member_name( $i ) ) {
			return;
		}

		switch ( $id ) {
			case T_NAMESPACE:
				$this->read_namespace( $i );
				return;
			case T_USE:
				$this->read_use( $i );
				return;
			case T_CLASS:
				$this->read_class( $i, 'class' );
				return;
			case T_INTERFACE:
				$this->read_class( $i, 'interface' );
				return;
			case T_TRAIT:
				$this->read_class( $i, 'trait' );
				return;
			case T_FUNCTION:
			case T_FN:
				$this->read_function( $i, $t );
				return;
			case T_IF:
				$this->read_if( $i );
				return;
			case T_ELSEIF:
				$this->read_control( $i, 'elseif', true, T_ENDIF, true, $this->take_chain( $i ) );
				return;
			case T_ELSE:
				$this->read_else( $i );
				return;
			case T_WHILE:
				if ( $this->do_tail === $i ) {
					$this->do_tail = -1;
				} elseif ( $this->at_statement_start( $i ) ) {
					$this->read_control( $i, 'loop', true, T_ENDWHILE, true );
				}
				return;
			case T_FOR:
			case T_FOREACH:
				if ( $this->at_statement_start( $i ) ) {
					$this->read_control( $i, 'loop', true, T_FOR === $id ? T_ENDFOR : T_ENDFOREACH, true );
				}
				return;
			case T_SWITCH:
				if ( $this->at_statement_start( $i ) ) {
					$this->read_control( $i, 'switch', true, T_ENDSWITCH, false );
				}
				return;
			case T_DECLARE:
				if ( $this->at_statement_start( $i ) ) {
					$this->read_control( $i, 'block', true, T_ENDDECLARE, false, array(), array( 'no_cond' => true ) );
				}
				return;
			case T_DO:
				if ( $this->at_statement_start( $i ) ) {
					$this->read_control( $i, 'loop', false, 0, true, array(), array( 'do' => true ) );
				}
				return;
			case T_TRY:
				if ( $this->at_statement_start( $i ) ) {
					$this->read_control( $i, 'try', false, 0, false );
				}
				return;
			case T_CATCH:
				if ( $this->after_brace( $i ) ) {
					$this->read_control( $i, 'catch', true, 0, false, array(), array( 'no_cond' => true ) );
				}
				return;
			case T_FINALLY:
				if ( $this->after_brace( $i ) ) {
					$this->read_control( $i, 'finally', false, 0, false );
				}
				return;
			case T_CASE:
			case T_DEFAULT:
				$this->read_case( $i );
				return;
		}

		if ( $id === $this->ids['T_MATCH'] ) {
			$this->read_match( $i );
		} elseif ( $id === $this->ids['T_ENUM'] ) {
			$this->maybe_enum( $i );
		}
	}

	/**
	 * Handle a punctuation token.
	 *
	 * @param int   $i Index.
	 * @param Token $t Token.
	 * @return void
	 */
	private function punctuation( int $i, Token $t ): void {
		switch ( $t->text ) {
			case '(':
				++$this->paren;
				return;
			case ')':
				if ( $this->paren > 0 ) {
					--$this->paren;
				}
				return;
			case '[':
				++$this->bracket;
				return;
			case ']':
				if ( $this->bracket > 0 ) {
					--$this->bracket;
				}
				return;
			case ';':
				if ( $this->at_base_depth() ) {
					$this->pending_attributes = array();
					$this->end_statement( $i );
				}
				return;
			case '{':
				$this->pending_attributes = array();
				// A '{' at a class body's base depth is a property hook list, which ends its statement.
				$expr = $this->top()['stmt'] !== $i && ! ( 'class' === $this->top()['kind'] && $this->at_base_depth() );
				$this->push_block( $this->new_block( 'block', $i, 'brace', array( 'expr' => $expr ) ) );
				if ( ! $expr ) {
					$this->stmt_open = true;
				}
				return;
			case '?':
				if ( 'arrow' === $this->top()['mode'] && $this->at_base_depth() ) {
					++$this->blocks[ count( $this->blocks ) - 1 ]['q'];
				}
				return;
			case ':':
				if ( 'arrow' === $this->top()['mode'] && $this->at_base_depth() ) {
					--$this->blocks[ count( $this->blocks ) - 1 ]['q'];
				}
				return;
		}
	}

	/**
	 * Handle a name token: soft keywords and goto labels.
	 *
	 * @param int   $i Index.
	 * @param Token $t Token.
	 * @return void
	 */
	private function name( int $i, Token $t ): void {
		if ( 'unqualified' !== $t->kind ) {
			return;
		}
		$lc = strtolower( $t->text );
		if ( 'match' === $lc ) {
			if ( ! $this->is_member_name( $i ) ) {
				$this->read_match( $i );
			}
			return;
		}
		if ( 'enum' === $lc ) {
			if ( ! $this->is_member_name( $i ) ) {
				$this->maybe_enum( $i );
			}
			return;
		}
		$next = $this->at( $i + 1 );
		if ( null !== $next && $next->is( ':' ) && $this->at_statement_start( $i ) && 'switch' !== $this->top()['kind'] ) {
			// A goto label: the statement after it starts after the colon.
			$this->pending[ $i + 1 ] = array( 'type' => 'label' );
		}
	}

	/**
	 * Record a property declared in a class body.
	 *
	 * @param int   $i Index.
	 * @param Token $t Token.
	 * @return void
	 */
	private function variable( int $i, Token $t ): void {
		$top = $this->top();
		if ( 'class' !== $top['kind'] || ! $this->at_base_depth() || ! $this->classes ) {
			return;
		}
		$k = count( $this->classes ) - 1;
		$this->classes[ $k ]['properties'][ strtolower( substr( $t->text, 1 ) ) ] = true;
		$this->pending_attributes = array();
	}

	/**
	 * Open the block read ahead for this index.
	 *
	 * @param array $spec Opener spec.
	 * @param int   $i    Index.
	 * @param Token $t    Token at the index.
	 * @return bool Whether the token was consumed.
	 */
	private function open_pending( array $spec, int $i, Token $t ): bool {
		$brace = 0 === $t->id && '{' === $t->text;
		switch ( $spec['type'] ) {
			case 'control':
				if ( $brace ) {
					$this->pending_attributes = array();
					$this->push_block( $this->new_block( $spec['kind'], $i, 'brace', $spec['extra'] ) );
					$this->stmt_open = true;
					return true;
				}
				if ( 0 === $t->id && ':' === $t->text && 0 !== $spec['extra']['end'] ) {
					$this->push_block( $this->new_block( $spec['kind'], $i, 'alt', $spec['extra'] ) );
					$this->stmt_open = true;
					return true;
				}
				if ( $spec['stmt_ok'] && ! ( 0 === $t->id && ( '}' === $t->text || ':' === $t->text ) ) && ! isset( $this->end_keywords[ $t->id ] ) ) {
					$this->push_block( $this->new_block( $spec['kind'], $i, 'stmt', $spec['extra'] ) );
					$this->stmt_open = true;
				}
				return false;
			case 'case':
				// Fired before the case block is pushed: listeners see the switch on top.
				$this->fire(
					'case' === $spec['keyword'] ? 'case_label' : 'default_label',
					array(
						'terminator' => $t->text,
						'keyword'    => $spec['keyword'],
						'start'      => $spec['start'],
					),
					$i
				);
				$this->push_block( $this->new_block( 'case', $i, 'case' ) );
				$this->stmt_open = true;
				return true;
			case 'label':
				$this->stmt_open = true;
				return true;
			case 'class':
				if ( ! $brace ) {
					return false;
				}
				$this->pending_attributes = array();
				$record                   = $spec['record'];
				$record['open']           = $i;
				// The record is current before class_start; the block is pushed after it, so listeners see the enclosing scope.
				$this->classes[] = $record;
				$this->fire( 'class_start', $record, $spec['decl'] );
				$this->push_block( $this->new_block( 'class', $i, 'brace', array( 'expr' => 'anonymous' === $record['kind'] ) ) );
				$this->stmt_open = true;
				return true;
			case 'function':
				if ( ! $brace ) {
					return false;
				}
				$this->pending_attributes = array();
				$record                   = $spec['record'];
				$record['open']           = $i;
				$this->push_block( $this->new_block( $spec['kind'], $i, 'brace', array( 'expr' => 'closure' === $spec['kind'] ) ) );
				$this->functions[] = $record;
				$this->stmt_open   = true;
				return true;
			case 'arrow':
				$record         = $spec['record'];
				$record['open'] = $i;
				$this->push_block( $this->new_block( 'arrow', $i, 'arrow' ) );
				$this->functions[] = $record;
				return true;
			case 'namespace':
				if ( ! $brace ) {
					return false;
				}
				$this->push_block( $this->new_block( 'namespace', $i, 'brace' ) );
				$this->stmt_open = true;
				return true;
			case 'match':
				if ( ! $brace ) {
					return false;
				}
				$this->push_block( $this->new_block( 'match', $i, 'brace', array( 'cond' => $spec['cond'] ) ) );
				return true;
		}
		return false;
	}

	/**
	 * Close the brace block whose '}' this is, and any block left open inside it.
	 *
	 * @param int $i Index of '}'.
	 * @return void
	 */
	private function close_brace( int $i ): void {
		$this->pending_attributes = array();
		$found                    = -1;
		for ( $k = count( $this->blocks ) - 1; $k > 0; $k-- ) {
			if ( 'brace' === $this->blocks[ $k ]['mode'] && $this->blocks[ $k ]['close_at'] === $i ) {
				$found = $k;
				break;
			}
		}
		if ( $found < 0 ) {
			return;
		}
		$this->pop_to( $found + 1, $i - 1 );
		$expr      = $this->blocks[ $found ]['expr'];
		$continued = $this->pop_block( $i, $i + 1 );
		if ( $expr || $continued ) {
			$this->stmt_open = false;
		} else {
			$this->end_statement( $i );
		}
	}

	/**
	 * Close the alternative-syntax block that an end keyword ends.
	 *
	 * @param int $i  Index of the end keyword.
	 * @param int $id Its token id.
	 * @return void
	 */
	private function close_alt( int $i, int $id ): void {
		for ( $k = count( $this->blocks ) - 1; $k > 0; $k-- ) {
			if ( 'alt' === $this->blocks[ $k ]['mode'] && $this->blocks[ $k ]['end'] === $id ) {
				$this->pop_to( $k + 1, $i - 1 );
				$this->pop_block( $i, $i );
				$this->stmt_open = false;
				return;
			}
		}
	}

	/**
	 * The statement in the innermost block ended at $i: close every
	 * unbraced body that statement completes.
	 *
	 * @param int $i Index of the token ending the statement.
	 * @return void
	 */
	private function end_statement( int $i ): void {
		while ( 'stmt' === $this->top()['mode'] ) {
			if ( $this->pop_block( $i, $i + 1 ) ) {
				$this->stmt_open = false;
				return;
			}
		}
		$this->stmt_open = true;
	}

	/**
	 * Pop blocks, innermost first, until $depth remain; none of them continues.
	 *
	 * @param int $depth Number of blocks to keep (1 keeps only the root).
	 * @param int $close Index of the last token of every popped block.
	 * @return void
	 */
	private function pop_to( int $depth, int $close ): void {
		for ( $k = count( $this->blocks ); $k > $depth; $k-- ) {
			$this->pop_block( $close, -1 );
		}
	}

	/**
	 * Pop the innermost block and finish it.
	 *
	 * @param int $close           Index of its last token.
	 * @param int $continuation_at Index of the token that may continue the construct (else, catch, while), -1 for none.
	 * @return bool Whether the construct continues (else/elseif, catch/finally, the while of a do).
	 */
	private function pop_block( int $close, int $continuation_at ): bool {
		$b          = array_pop( $this->blocks );
		$b['close'] = $close;
		$next       = $continuation_at >= 0 ? $this->at( $continuation_at ) : null;
		$next_id    = null === $next ? null : $next->id;
		$continued  = false;
		$parent     = count( $this->blocks ) - 1;

		switch ( $b['kind'] ) {
			case 'if':
			case 'elseif':
				if ( T_ELSE === $next_id || T_ELSEIF === $next_id ) {
					$continued   = true;
					$conds       = $b['cond_chain'];
					$conds[]     = $b['cond'];
					$this->chain = array(
						'next'  => $continuation_at,
						'conds' => $conds,
					);
				} elseif ( 'if' === $b['kind'] && null !== $b['cond'] && $b['stmt'] >= 0 && $parent >= 0 && $this->is_exit( $b['stmt'] ) ) {
					$this->blocks[ $parent ]['early_exits'][] = array(
						'cond' => $b['cond'],
						'end'  => $close,
					);
				}
				break;
			case 'try':
			case 'catch':
				$continued = T_CATCH === $next_id || T_FINALLY === $next_id;
				break;
			case 'loop':
				if ( $b['do'] && T_WHILE === $next_id ) {
					$this->do_tail = $continuation_at;
					$continued     = true;
				}
				break;
			case 'class':
				$k = count( $this->classes ) - 1;
				if ( $k >= 0 ) {
					$this->classes[ $k ]['close'] = $close;
					$this->fire( 'class_end', $this->classes[ $k ], $close );
					array_pop( $this->classes );
				}
				break;
			case 'function':
			case 'closure':
			case 'arrow':
				array_pop( $this->functions );
				break;
			case 'namespace':
				if ( 'brace' === $b['mode'] ) {
					$this->resolver->reset();
				}
				break;
		}

		$this->paren   = $b['paren'];
		$this->bracket = $b['bracket'];
		return $continued;
	}

	/**
	 * Build a block record.
	 *
	 * @param string $kind  Block kind.
	 * @param int    $open  Index of the opening token.
	 * @param string $mode  How the block closes.
	 * @param array  $extra Overrides: cond, cond_chain, end, do, expr.
	 * @return array
	 */
	private function new_block( string $kind, int $open, string $mode, array $extra = array() ): array {
		$expr  = isset( $extra['expr'] ) ? (bool) $extra['expr'] : in_array( $kind, array( 'closure', 'arrow', 'match' ), true );
		$holds = ! in_array( $kind, array( 'arrow', 'match' ), true ) && ! ( 'block' === $kind && $expr );
		$outer = $this->blocks ? $this->blocks[ count( $this->blocks ) - 1 ]['stmt'] : -1;
		$close = 'brace' === $mode ? $this->stream->matching( $open ) : -1;
		$after = $close >= 0 && ( 'if' === $kind || 'elseif' === $kind ) ? $this->at( $close + 1 ) : null;
		return array(
			'kind'        => $kind,
			'open'        => $open,
			'cond'        => isset( $extra['cond'] ) ? $extra['cond'] : null,
			'has_else'    => null !== $after && ( T_ELSE === $after->id || T_ELSEIF === $after->id ),
			'early_exits' => array(),
			'cond_chain'  => isset( $extra['cond_chain'] ) ? $extra['cond_chain'] : array(),
			'mode'        => $mode,
			'close_at'    => $close,
			'end'         => isset( $extra['end'] ) ? $extra['end'] : 0,
			'do'          => ! empty( $extra['do'] ),
			'expr'        => $expr,
			'stmt'        => $holds ? -1 : $outer,
			'paren'       => $this->paren,
			'bracket'     => $this->bracket,
			'q'           => 0,
			'close'       => -1,
		);
	}

	/**
	 * Push a block.
	 *
	 * @param array $block Block record.
	 * @return void
	 * @throws \OverflowException When MAX_DEPTH blocks are already open.
	 */
	private function push_block( array $block ): void {
		if ( count( $this->blocks ) >= self::MAX_DEPTH ) {
			$refusal = new \OverflowException( Token_Stream::TOO_COMPLEX );
			throw $refusal;
		}
		$this->blocks[] = $block;
	}

	/**
	 * The innermost block.
	 *
	 * @return array
	 */
	private function top(): array {
		return $this->blocks[ count( $this->blocks ) - 1 ];
	}

	/**
	 * Token at an index.
	 *
	 * @param int $i Index.
	 * @return Token|null
	 */
	private function at( int $i ): ?Token {
		return isset( $this->tokens[ $i ] ) ? $this->tokens[ $i ] : null;
	}

	/**
	 * Whether no '(' or '[' opened since the innermost block is still open.
	 *
	 * @return bool
	 */
	private function at_base_depth(): bool {
		$top = $this->blocks[ count( $this->blocks ) - 1 ];
		return $this->paren === $top['paren'] && $this->bracket === $top['bracket'];
	}

	/**
	 * Whether the token at $i began the current statement.
	 *
	 * @param int $i Index.
	 * @return bool
	 */
	private function at_statement_start( int $i ): bool {
		return $this->blocks[ count( $this->blocks ) - 1 ]['stmt'] === $i;
	}

	/**
	 * Whether the previous token is a '}' (catch and finally follow one).
	 *
	 * @param int $i Index.
	 * @return bool
	 */
	private function after_brace( int $i ): bool {
		$prev = $this->at( $i - 1 );
		return null !== $prev && $prev->is( '}' );
	}

	/**
	 * Whether a token can begin a statement. Empty statements and
	 * whitespace-only inline HTML do not count, so they never hide the
	 * real last statement of a block.
	 *
	 * @param Token $t Token.
	 * @return bool
	 */
	private function starts_statement( Token $t ): bool {
		if ( 0 === $t->id ) {
			return ';' !== $t->text && '}' !== $t->text;
		}
		if ( T_CLOSE_TAG === $t->id ) {
			return false;
		}
		if ( T_INLINE_HTML === $t->id ) {
			return '' !== trim( $t->text );
		}
		return true;
	}

	/**
	 * Whether the statement starting at $i leaves the block.
	 *
	 * @param int $i Index.
	 * @return bool
	 */
	private function is_exit( int $i ): bool {
		$t = $this->at( $i );
		if ( null === $t ) {
			return false;
		}
		return T_RETURN === $t->id || T_THROW === $t->id || T_EXIT === $t->id || T_BREAK === $t->id || T_CONTINUE === $t->id;
	}

	/**
	 * Whether a keyword token is used as a member, constant, method or
	 * named-argument name (Foo::class, $o->if, const FOREACH,
	 * function list(), foo( default: 1 )).
	 *
	 * @param int $i Index.
	 * @return bool
	 */
	private function is_member_name( int $i ): bool {
		$prev = $this->at( $i - 1 );
		if ( null === $prev ) {
			return false;
		}
		$next = $this->at( $i + 1 );
		if ( null !== $next && $next->is( ':' ) && ( $prev->is( '(' ) || $prev->is( ',' ) ) ) {
			// A named argument: the label follows '(' or ','; no statement or label does.
			return true;
		}
		$id = $prev->id;
		if ( T_DOUBLE_COLON === $id || T_OBJECT_OPERATOR === $id || Token::T_NULLSAFE === $id || T_CONST === $id || T_FUNCTION === $id ) {
			return true;
		}
		if ( '&' === $prev->text ) {
			$before = $this->at( $i - 2 );
			return null !== $before && T_FUNCTION === $before->id;
		}
		if ( T_CASE === $id ) {
			return 'class' === $this->top()['kind'];
		}
		return false;
	}

	/**
	 * Whether the arrow function body at the top of the stack ends before $t.
	 *
	 * @param Token $t Token.
	 * @return bool
	 */
	private function ends_arrow( Token $t ): bool {
		$top  = $this->blocks[ count( $this->blocks ) - 1 ];
		$base = $this->paren === $top['paren'] && $this->bracket === $top['bracket'];
		if ( 0 === $t->id ) {
			switch ( $t->text ) {
				case ')':
					return $this->paren === $top['paren'];
				case ']':
					return $this->bracket === $top['bracket'];
				case '}':
					return true;
				case ',':
				case ';':
					return $base;
				case ':':
					return $base && $top['q'] <= 0;
			}
			return false;
		}
		return T_CLOSE_TAG === $t->id;
	}

	/**
	 * Whether an attribute belongs to the next class, function or property
	 * declaration (not to a parameter).
	 *
	 * @param int $i Index of the attribute.
	 * @return bool
	 */
	private function attribute_is_pending( int $i ): bool {
		if ( $this->at_base_depth() ) {
			return true;
		}
		$j = $i + 1;
		while ( $j < $this->n && Token::T_ATTRIBUTE === $this->tokens[ $j ]->id ) {
			++$j;
		}
		$next = $this->at( $j );
		if ( null === $next ) {
			return false;
		}
		if ( T_STATIC === $next->id ) {
			$next = $this->at( $j + 1 );
		}
		return null !== $next && ( T_FUNCTION === $next->id || T_FN === $next->id );
	}

	/**
	 * Take the attributes waiting for a declaration.
	 *
	 * @return string[]
	 */
	private function take_attributes(): array {
		$attributes               = $this->pending_attributes;
		$this->pending_attributes = array();
		return $attributes;
	}

	/**
	 * Take the condition chain an else/elseif at $i continues.
	 *
	 * @param int $i Index.
	 * @return array
	 */
	private function take_chain( int $i ): array {
		$conds = array();
		if ( null !== $this->chain && $this->chain['next'] === $i ) {
			$conds = $this->chain['conds'];
		}
		$this->chain = null;
		return $conds;
	}

	/**
	 * Read a control structure header and leave its body opener pending.
	 *
	 * @param int    $i          Index of the keyword.
	 * @param string $kind       Block kind.
	 * @param bool   $has_paren  Whether a parenthesised part follows the keyword.
	 * @param int    $end        Alternative-syntax end keyword id, 0 for none.
	 * @param bool   $stmt_ok    Whether an unbraced single-statement body is allowed.
	 * @param array  $cond_chain Preceding conditions of an if chain.
	 * @param array  $flags      'do' for a do loop, 'no_cond' to keep cond null.
	 * @return void
	 */
	private function read_control( int $i, string $kind, bool $has_paren, int $end, bool $stmt_ok, array $cond_chain = array(), array $flags = array() ): void {
		$cond = null;
		$at   = $i + 1;
		if ( $has_paren ) {
			$open = $this->at( $i + 1 );
			if ( null === $open || ! $open->is( '(' ) ) {
				return;
			}
			$close = $this->stream->matching( $i + 1 );
			if ( $close < 0 ) {
				return;
			}
			if ( empty( $flags['no_cond'] ) ) {
				$cond = array( $i + 2, $close - 1 );
			}
			$at = $close + 1;
		}
		if ( $at >= $this->n ) {
			return;
		}
		$this->pending[ $at ] = array(
			'type'    => 'control',
			'kind'    => $kind,
			'stmt_ok' => $stmt_ok,
			'extra'   => array(
				'cond'       => $cond,
				'cond_chain' => $cond_chain,
				'end'        => $end,
				'do'         => ! empty( $flags['do'] ),
				'expr'       => false,
			),
		);
	}

	/**
	 * Read an if; 'else if' continues the chain as an elseif.
	 *
	 * @param int $i Index.
	 * @return void
	 */
	private function read_if( int $i ): void {
		if ( isset( $this->else_if[ $i ] ) ) {
			$chain = $this->else_if[ $i ];
			unset( $this->else_if[ $i ] );
			$this->read_control( $i, 'elseif', true, T_ENDIF, true, $chain );
			return;
		}
		if ( $this->at_statement_start( $i ) ) {
			$this->read_control( $i, 'if', true, T_ENDIF, true );
		}
	}

	/**
	 * Read an else.
	 *
	 * @param int $i Index.
	 * @return void
	 */
	private function read_else( int $i ): void {
		if ( null === $this->chain || $this->chain['next'] !== $i ) {
			return;
		}
		$conds = $this->take_chain( $i );
		$next  = $this->at( $i + 1 );
		if ( null !== $next && T_IF === $next->id ) {
			$this->else_if[ $i + 1 ] = $conds;
			return;
		}
		$this->read_control( $i, 'else', false, T_ENDIF, true, $conds );
	}

	/**
	 * Read a case or default label inside a switch.
	 *
	 * @param int $i Index.
	 * @return void
	 */
	private function read_case( int $i ): void {
		if ( 'switch' !== $this->top()['kind'] || ! $this->at_statement_start( $i ) ) {
			return;
		}
		$spec    = array(
			'type'    => 'case',
			'keyword' => T_CASE === $this->tokens[ $i ]->id ? 'case' : 'default',
			'start'   => $i,
		);
		$ternary = 0;
		for ( $j = $i + 1; $j < $this->n; $j++ ) {
			$u = $this->tokens[ $j ];
			if ( T_CURLY_OPEN === $u->id || T_DOLLAR_OPEN_CURLY_BRACES === $u->id ) {
				$j = $this->stream->matching( $j );
				if ( $j < 0 ) {
					return;
				}
				continue;
			}
			if ( 0 !== $u->id ) {
				continue;
			}
			switch ( $u->text ) {
				case '(':
				case '[':
				case '{':
					$j = $this->stream->matching( $j );
					if ( $j < 0 ) {
						return;
					}
					break;
				case '?':
					++$ternary;
					break;
				case ':':
					if ( $ternary > 0 ) {
						--$ternary;
						break;
					}
					$this->pending[ $j ] = $spec;
					return;
				case ';':
					$this->pending[ $j ] = $spec;
					return;
				case '}':
					return;
			}
		}
	}

	/**
	 * Read a match expression header.
	 *
	 * @param int $i Index.
	 * @return void
	 */
	private function read_match( int $i ): void {
		$open = $this->at( $i + 1 );
		if ( null === $open || ! $open->is( '(' ) ) {
			return;
		}
		$close = $this->stream->matching( $i + 1 );
		$brace = $close < 0 ? null : $this->at( $close + 1 );
		if ( null === $brace || ! $brace->is( '{' ) ) {
			return;
		}
		$this->pending[ $close + 1 ] = array(
			'type' => 'match',
			'cond' => array( $i + 2, $close - 1 ),
		);
	}

	/**
	 * Read a namespace declaration.
	 *
	 * @param int $i Index.
	 * @return void
	 */
	private function read_namespace( int $i ): void {
		if ( ! $this->at_statement_start( $i ) ) {
			return;
		}
		$next = $this->at( $i + 1 );
		if ( null === $next ) {
			return;
		}
		$name = '';
		$j    = $i + 1;
		if ( $next->is_name() && ( 'unqualified' === $next->kind || 'qualified' === $next->kind ) ) {
			$name = $next->text;
			$j    = $i + 2;
		} elseif ( ! $next->is( '{' ) ) {
			return;
		}
		$after = $this->at( $j );
		if ( null === $after || ! ( $after->is( '{' ) || $after->is( ';' ) ) ) {
			return;
		}

		// A declaration ends an unbraced namespace and, in broken code, anything
		// left open above the root (PHP only allows it at the top level).
		$this->pop_to( 1, $i - 1 );
		$this->blocks[0]['stmt'] = $i;
		$this->resolver->reset();
		$this->resolver->enter_namespace( $name );
		if ( $j > $i + 1 ) {
			$this->quiet[ $i + 1 ] = $i + 1;
		}
		$this->fire(
			'namespace',
			array(
				'name' => $this->resolver->current_namespace(),
				'text' => $name,
			),
			$i
		);

		if ( $after->is( '{' ) ) {
			$this->pending[ $j ] = array( 'type' => 'namespace' );
		} else {
			$this->push_block( $this->new_block( 'namespace', $i, 'ns' ) );
		}
	}

	/**
	 * Read an import (use A\B;) or a trait use inside a class body.
	 *
	 * @param int $i Index.
	 * @return void
	 */
	private function read_use( int $i ): void {
		$top = $this->top();
		if ( $top['stmt'] !== $i ) {
			return;
		}
		if ( 'class' === $top['kind'] ) {
			$this->read_trait_use( $i );
		} elseif ( 'file' === $top['kind'] || 'namespace' === $top['kind'] ) {
			$this->read_import( $i );
		}
	}

	/**
	 * Read an import statement into the resolver.
	 *
	 * @param int $i Index of 'use'.
	 * @return void
	 */
	private function read_import( int $i ): void {
		$j    = $i + 1;
		$kind = $this->use_kind( $j );
		while ( $j < $this->n ) {
			$t = $this->tokens[ $j ];
			if ( ! $t->is_name() ) {
				break;
			}
			$prefix = $t->text;
			++$j;
			$sep   = $this->at( $j );
			$brace = $this->at( $j + 1 );
			if ( null !== $sep && T_NS_SEPARATOR === $sep->id && null !== $brace && $brace->is( '{' ) ) {
				$close = $this->stream->matching( $j + 1 );
				if ( $close < 0 ) {
					break;
				}
				$k = $j + 2;
				while ( $k < $close ) {
					$item_kind = $this->use_kind( $k );
					if ( '' === $item_kind ) {
						$item_kind = $kind;
					}
					$item = $this->tokens[ $k ];
					if ( ! $item->is_name() ) {
						++$k;
						continue;
					}
					$at = $k;
					++$k;
					$alias = $this->read_alias( $k, $item->text );
					$this->resolver->add_use( '' === $item_kind ? 'class' : $item_kind, $prefix . '\\' . $item->text, $alias );
					$this->fire_import( '' === $item_kind ? 'class' : $item_kind, $alias, $at );
					if ( $k < $close && $this->tokens[ $k ]->is( ',' ) ) {
						++$k;
					}
				}
				$j = $close + 1;
			} else {
				$at    = $j - 1;
				$alias = $this->read_alias( $j, $prefix );
				$this->resolver->add_use( '' === $kind ? 'class' : $kind, $prefix, $alias );
				$this->fire_import( '' === $kind ? 'class' : $kind, $alias, $at );
			}
			$comma = $this->at( $j );
			if ( null === $comma || ! $comma->is( ',' ) ) {
				break;
			}
			++$j;
		}
		if ( $j - 1 > $i ) {
			$this->quiet[ $i + 1 ] = $j - 1;
		}
	}

	/**
	 * Fire import for one imported name.
	 *
	 * @param string $kind  class, function or const.
	 * @param string $alias Name the import declares, as written (explicit or implied).
	 * @param int    $at    Index of the imported name.
	 * @return void
	 */
	private function fire_import( string $kind, string $alias, int $at ): void {
		$this->fire(
			'import',
			array(
				'kind'  => $kind,
				'alias' => $alias,
			),
			$at
		);
	}

	/**
	 * Read an optional 'function' or 'const' import kind at $j, advancing past it.
	 *
	 * @param int $j Index, advanced by reference.
	 * @return string 'function', 'const' or ''.
	 */
	private function use_kind( int &$j ): string {
		$t = $this->at( $j );
		if ( null !== $t && T_FUNCTION === $t->id ) {
			++$j;
			return 'function';
		}
		if ( null !== $t && T_CONST === $t->id ) {
			++$j;
			return 'const';
		}
		return '';
	}

	/**
	 * Read an optional 'as Alias' at $j, advancing past it.
	 *
	 * @param int    $j    Index, advanced by reference.
	 * @param string $name Imported name, for the default alias.
	 * @return string
	 */
	private function read_alias( int &$j, string $name ): string {
		$as = $this->at( $j );
		if ( null !== $as && T_AS === $as->id ) {
			$alias = $this->at( $j + 1 );
			if ( null !== $alias && 0 !== $alias->id ) {
				$j += 2;
				return $alias->text;
			}
		}
		$pos = strrpos( $name, '\\' );
		return false === $pos ? $name : substr( $name, $pos + 1 );
	}

	/**
	 * Read a trait use in a class body onto the class record.
	 *
	 * @param int $i Index of 'use'.
	 * @return void
	 */
	private function read_trait_use( int $i ): void {
		$k = count( $this->classes ) - 1;
		$j = $i + 1;
		while ( $j < $this->n && $this->tokens[ $j ]->is_name() ) {
			if ( $k >= 0 ) {
				$this->classes[ $k ]['traits'][] = $this->resolver->resolve_class( $this->tokens[ $j ]->text );
			}
			++$j;
			if ( $j < $this->n && $this->tokens[ $j ]->is( ',' ) ) {
				++$j;
				continue;
			}
			break;
		}
		$end = $this->at( $j );
		if ( null !== $end && $end->is( '{' ) ) {
			$close = $this->stream->matching( $j );
			if ( $close > 0 ) {
				// The adaptation block is skipped whole; the statement ends at its '}'.
				$this->quiet[ $i + 1 ] = $close;
				$this->stmt_open       = true;
				return;
			}
		}
		if ( $j - 1 > $i ) {
			$this->quiet[ $i + 1 ] = $j - 1;
		}
	}

	/**
	 * Read an enumeration header when the keyword and a name start one.
	 *
	 * @param int $i Index.
	 * @return void
	 */
	private function maybe_enum( int $i ): void {
		$name  = $this->at( $i + 1 );
		$after = $this->at( $i + 2 );
		if ( null === $name || null === $after || ! $name->is_name() || 'unqualified' !== $name->kind ) {
			return;
		}
		if ( $after->is( '{' ) || $after->is( ':' ) || T_IMPLEMENTS === $after->id ) {
			$this->read_class( $i, 'enum' );
		}
	}

	/**
	 * Read a class-like header and leave its body pending.
	 *
	 * @param int    $i    Index of the keyword.
	 * @param string $kind class, interface, trait or enum.
	 * @return void
	 */
	private function read_class( int $i, string $kind ): void {
		$anonymous = false;
		if ( 'class' === $kind ) {
			$p = $i - 1;
			while ( $p >= 0 && Token::T_ATTRIBUTE === $this->tokens[ $p ]->id ) {
				--$p;
			}
			$anonymous = $p >= 0 && T_NEW === $this->tokens[ $p ]->id;
		}

		$j           = $i + 1;
		$quiet_start = $i + 1;
		$name        = 'class@anonymous';
		if ( $anonymous ) {
			$args = $this->at( $j );
			if ( null !== $args && $args->is( '(' ) ) {
				$close = $this->stream->matching( $j );
				if ( $close < 0 ) {
					return;
				}
				$j           = $close + 1;
				$quiet_start = $j;
			}
		} else {
			$t = $this->at( $j );
			if ( null === $t || ! $t->is_name() || 'unqualified' !== $t->kind ) {
				return;
			}
			$name = $t->text;
			++$j;
		}

		$parent     = null;
		$interfaces = array();
		while ( $j < $this->n ) {
			$t = $this->tokens[ $j ];
			if ( $t->is( '{' ) ) {
				break;
			}
			if ( T_EXTENDS === $t->id ) {
				++$j;
				$names = $this->read_name_list( $j );
				if ( 'interface' === $kind ) {
					$interfaces = array_merge( $interfaces, $names );
				} elseif ( $names ) {
					$parent = $names[0];
				}
				continue;
			}
			if ( T_IMPLEMENTS === $t->id ) {
				++$j;
				$interfaces = array_merge( $interfaces, $this->read_name_list( $j ) );
				continue;
			}
			if ( 'enum' === $kind && ( $t->is( ':' ) || $t->is_name() || $t->is( '?' ) ) ) {
				// The backing type.
				++$j;
				continue;
			}
			return;
		}
		if ( $j >= $this->n ) {
			return;
		}

		$namespace = $this->resolver->current_namespace();
		$lc        = strtolower( $name );
		$record    = array(
			'name'       => $name,
			'fqn'        => $anonymous || '' === $namespace ? $lc : $namespace . '\\' . $lc,
			'kind'       => $anonymous ? 'anonymous' : $kind,
			'parent'     => $parent,
			'interfaces' => $interfaces,
			'traits'     => array(),
			'properties' => array(),
			'methods'    => array(),
			'has_set'    => false,
			'attributes' => $this->take_attributes(),
			'line'       => $this->tokens[ $i ]->line,
			'open'       => $j,
			'close'      => -1,
			'abstract'   => $this->has_modifier_before( $i, T_ABSTRACT ),
		);

		$this->pending[ $j ] = array(
			'type'   => 'class',
			'record' => $record,
			'decl'   => $i,
		);
		if ( $quiet_start <= $j - 1 ) {
			$this->quiet[ $quiet_start ] = $j - 1;
		}
	}

	/**
	 * Read a comma-separated list of class names, resolved.
	 *
	 * @param int $j Index, advanced by reference past the list.
	 * @return string[]
	 */
	private function read_name_list( int &$j ): array {
		$names = array();
		while ( $j < $this->n && $this->tokens[ $j ]->is_name() ) {
			$names[] = $this->resolver->resolve_class( $this->tokens[ $j ]->text );
			++$j;
			if ( $j < $this->n && $this->tokens[ $j ]->is( ',' ) ) {
				++$j;
				continue;
			}
			break;
		}
		return $names;
	}

	/**
	 * Whether a declaration's modifiers (looking back from its keyword) include one.
	 *
	 * @param int $i  Index of the declaration keyword.
	 * @param int $id Modifier token id.
	 * @return bool
	 */
	private function has_modifier_before( int $i, int $id ): bool {
		$modifiers = array( T_ABSTRACT, T_FINAL, T_STATIC, T_PUBLIC, T_PROTECTED, T_PRIVATE, T_VAR, $this->ids['T_READONLY'] );
		for ( $p = $i - 1; $p >= 0; $p-- ) {
			$t = $this->tokens[ $p ];
			if ( $t->id === $id ) {
				return true;
			}
			if ( in_array( $t->id, $modifiers, true ) || ( $t->is_name() && 'readonly' === strtolower( $t->text ) ) ) {
				continue;
			}
			return false;
		}
		return false;
	}

	/**
	 * Read a function, method, closure or arrow function header, fire
	 * function_signature and leave its body pending.
	 *
	 * @param int   $i Index of 'function' or 'fn'.
	 * @param Token $t That token.
	 * @return void
	 */
	private function read_function( int $i, Token $t ): void {
		$arrow = T_FN === $t->id;
		$j     = $i + 1;
		$next  = $this->at( $j );
		if ( null !== $next && '&' === $next->text ) {
			$next = $this->at( ++$j );
		}
		if ( null === $next ) {
			return;
		}
		$name     = null;
		$name_idx = -1;
		if ( ! $next->is( '(' ) ) {
			if ( $arrow || ! self::is_identifier( $next ) ) {
				return;
			}
			$name     = $next->text;
			$name_idx = $j;
			$next     = $this->at( ++$j );
			if ( null === $next || ! $next->is( '(' ) ) {
				return;
			}
		}
		$close = $this->stream->matching( $j );
		if ( $close < 0 ) {
			return;
		}

		$is_method = null !== $name && 'class' === $this->top()['kind'] && $this->classes;
		$is_ctor   = $is_method && '__construct' === strtolower( $name );
		$params    = $this->read_params( $j, $is_ctor );

		$k   = $close + 1;
		$use = $this->at( $k );
		if ( null === $name && ! $arrow && null !== $use && T_USE === $use->id ) {
			$list = $this->at( $k + 1 );
			if ( null === $list || ! $list->is( '(' ) ) {
				return;
			}
			$k = $this->stream->matching( $k + 1 );
			if ( $k < 0 ) {
				return;
			}
			++$k;
		}

		$return_type = null;
		$colon       = $this->at( $k );
		if ( null !== $colon && $colon->is( ':' ) ) {
			$colon_at = $k;
			$type     = '';
			for ( ++$k; $k < $this->n; $k++ ) {
				$u = $this->tokens[ $k ];
				if ( $u->is( '{' ) || $u->is( ';' ) || $u->is( '}' ) || T_DOUBLE_ARROW === $u->id ) {
					break;
				}
				$type .= $u->text;
			}
			$return_type = '' === $type ? null : $type;
			// The ':' and a '?' in the type are not a ternary of an enclosing arrow function.
			$this->quiet[ $colon_at ] = $k - 1;
		}

		$body     = $this->at( $k );
		$has_body = null !== $body && ( $arrow ? T_DOUBLE_ARROW === $body->id : $body->is( '{' ) );
		$record   = array(
			'name'        => $name,
			'is_method'   => $is_method,
			'static'      => $this->has_modifier_before( $i, T_STATIC ),
			'params'      => $params,
			'return_type' => $return_type,
			'attributes'  => $this->take_attributes(),
			'line'        => $t->line,
			'open'        => $has_body ? $k : -1,
		);

		if ( $is_method ) {
			$c                                     = count( $this->classes ) - 1;
			$lc                                    = strtolower( $name );
			$this->classes[ $c ]['methods'][ $lc ] = array(
				'static'      => $record['static'],
				'return_type' => $return_type,
				'attributes'  => $record['attributes'],
				'line'        => $t->line,
			);
			if ( '__set' === $lc ) {
				$this->classes[ $c ]['has_set'] = true;
			}
			foreach ( $params as $param ) {
				if ( $param['promoted'] ) {
					$this->classes[ $c ]['properties'][ strtolower( substr( $param['name'], 1 ) ) ] = true;
				}
			}
		}

		if ( $name_idx > 0 ) {
			$this->quiet[ $i + 1 ] = $name_idx;
		}

		$this->fire( 'function_signature', $record, $i );

		if ( ! $has_body ) {
			return;
		}
		if ( $arrow ) {
			$this->pending[ $k ] = array(
				'type'   => 'arrow',
				'record' => $record,
			);
		} else {
			$this->pending[ $k ] = array(
				'type'   => 'function',
				'kind'   => null === $name ? 'closure' : 'function',
				'record' => $record,
			);
		}
	}

	/**
	 * Read a parameter list.
	 *
	 * @param int  $open    Index of '('.
	 * @param bool $is_ctor Whether this is a constructor, where modifiers promote.
	 * @return array
	 */
	private function read_params( int $open, bool $is_ctor ): array {
		$params = array();
		$args   = $this->stream->args( $open );
		foreach ( $args['ranges'] as $range ) {
			list( $j, $e ) = $range;
			while ( $j <= $e && Token::T_ATTRIBUTE === $this->tokens[ $j ]->id ) {
				++$j;
			}
			$modified = false;
			while ( $j <= $e && $this->is_param_modifier( $this->tokens[ $j ] ) ) {
				$modified                  = true;
				$this->type_tokens[ $j++ ] = true;
				// PHP 7.4 lexes private(set) as four tokens.
				if ( $j + 2 <= $e && $this->tokens[ $j ]->is( '(' ) && $this->tokens[ $j + 2 ]->is( ')' ) && 'set' === strtolower( $this->tokens[ $j + 1 ]->text ) ) {
					$this->type_tokens[ $j + 1 ] = true;
					$j                          += 3;
				}
			}
			$type     = '';
			$nullable = false;
			$by_ref   = false;
			for ( ; $j <= $e; $j++ ) {
				$u = $this->tokens[ $j ];
				if ( T_VARIABLE === $u->id || T_ELLIPSIS === $u->id ) {
					break;
				}
				if ( '&' === $u->text && $j + 1 <= $e && ( T_VARIABLE === $this->tokens[ $j + 1 ]->id || T_ELLIPSIS === $this->tokens[ $j + 1 ]->id ) ) {
					$by_ref = true;
					++$j;
					break;
				}
				if ( '' === $type && ! $nullable && $u->is( '?' ) ) {
					$nullable = true;
					continue;
				}
				if ( $u->is_name() ) {
					$this->type_tokens[ $j ] = true;
				}
				$type .= $u->text;
			}
			$variadic = false;
			if ( $j <= $e && T_ELLIPSIS === $this->tokens[ $j ]->id ) {
				$variadic = true;
				++$j;
			}
			if ( $j > $e || T_VARIABLE !== $this->tokens[ $j ]->id ) {
				continue;
			}
			$var     = $this->tokens[ $j ];
			$default = null;
			if ( $j + 2 <= $e && $this->tokens[ $j + 1 ]->is( '=' ) ) {
				$default = $this->stream->text( $j + 2, $e );
			}
			if ( ! $nullable && '' !== $type ) {
				$parts    = preg_split( '/[|()]/', strtolower( $type ) );
				$nullable = is_array( $parts ) && in_array( 'null', $parts, true );
			}
			$params[] = array(
				'name'     => $var->text,
				'type'     => '' === $type ? null : $type,
				'nullable' => $nullable,
				'default'  => $default,
				'line'     => $var->line,
				'variadic' => $variadic,
				'promoted' => $is_ctor && $modified,
				'by_ref'   => $by_ref,
			);
		}
		return $params;
	}

	/**
	 * Whether a token is a parameter modifier (visibility or readonly).
	 *
	 * @param Token $t Token.
	 * @return bool
	 */
	private function is_param_modifier( Token $t ): bool {
		if ( isset( $this->param_modifiers[ $t->id ] ) ) {
			return true;
		}
		return $t->is_name() && 'readonly' === strtolower( $t->text );
	}

	/**
	 * Whether a token can be a declared function or method name.
	 *
	 * @param Token $t Token.
	 * @return bool
	 */
	private static function is_identifier( Token $t ): bool {
		if ( $t->is_name() ) {
			return 'unqualified' === $t->kind;
		}
		return $t->id > 0 && 1 === preg_match( '/^[a-zA-Z_\x80-\xff][a-zA-Z0-9_\x80-\xff]*$/', $t->text );
	}

	/**
	 * Follow interpolated strings. Called for every token, quiet or not.
	 *
	 * Inside a double-quoted, backtick or heredoc string the lexer emits
	 * the literal text, simple interpolations ("$a[key]", "$o->name") and
	 * {$ } / ${ } parts. A simple interpolation is not code: its key is a
	 * literal and its member name a property. A {$ } or ${ } part is code.
	 *
	 * @param int   $i Index.
	 * @param Token $t Token.
	 * @return int 0 for code outside any string, 1 for a string part (the
	 *             quotes, literal text, simple interpolations and the braces
	 *             of a {$ } part), 2 for code inside a {$ } or ${ } part.
	 */
	private function string_context( int $i, Token $t ): int {
		$k = count( $this->interpolation ) - 1;
		if ( $k >= 0 && ! $this->interpolation[ $k ]['code'] ) {
			$end = $this->interpolation[ $k ]['end'];
			if ( T_END_HEREDOC === $end ? T_END_HEREDOC === $t->id : ( 0 === $t->id && $end === $t->text ) ) {
				array_pop( $this->interpolation );
			} elseif ( T_CURLY_OPEN === $t->id || T_DOLLAR_OPEN_CURLY_BRACES === $t->id ) {
				$this->interpolation[] = array(
					'code'  => true,
					'close' => $this->stream->matching( $i ),
				);
			}
			return 1;
		}
		if ( $k >= 0 && $this->interpolation[ $k ]['close'] === $i ) {
			array_pop( $this->interpolation );
			return 1;
		}
		if ( 0 === $t->id && ( '"' === $t->text || '`' === $t->text || 'b"' === $t->text || 'B"' === $t->text ) ) {
			$this->interpolation[] = array(
				'code' => false,
				'end'  => '`' === $t->text ? '`' : '"',
			);
			return 1;
		}
		if ( T_START_HEREDOC === $t->id ) {
			$this->interpolation[] = array(
				'code' => false,
				'end'  => T_END_HEREDOC,
			);
			return 1;
		}
		return $k >= 0 ? 2 : 0;
	}

	/**
	 * Remember a '{' just pushed directly in a class body: a property hook list.
	 *
	 * @param int $i Index of '{'.
	 * @return void
	 */
	private function note_hook_list( int $i ): void {
		$k = count( $this->blocks ) - 1;
		if ( $k > 0 && $this->blocks[ $k ]['open'] === $i && 'block' === $this->blocks[ $k ]['kind'] && 'class' === $this->blocks[ $k - 1 ]['kind'] ) {
			$this->hook_lists[ $i ] = true;
		}
	}

	/**
	 * Fire the per-token code events for a token that is not in a quiet
	 * range or a string part.
	 *
	 * @param int   $i       Index.
	 * @param Token $t       Token.
	 * @param bool  $outside Whether the token is outside every string.
	 * @return void
	 */
	private function code_events( int $i, Token $t, bool $outside ): void {
		$id = $t->id;
		if ( Token::T_NAME === $id ) {
			$this->name_events( $i, $t );
			return;
		}
		if ( 0 === $id ) {
			if ( '(' === $t->text || '[' === $t->text ) {
				$this->maybe_blocker( $i, $t );
			}
			return;
		}
		if ( T_VARIABLE === $id ) {
			if ( $outside ) {
				$this->fire( 'variable', array( 'name' => $t->text ), $i );
				if ( '$this' === $t->text ) {
					$this->maybe_property_assign( $i );
				}
			}
			return;
		}
		if ( T_CONSTANT_ENCAPSED_STRING === $id ) {
			$this->string_event( $i, $t );
			return;
		}
		if ( isset( $this->cast_ids[ $id ] ) ) {
			$this->fire( 'cast', array( 'text' => strtolower( str_replace( array( ' ', "\t" ), '', $t->text ) ) ), $i );
			return;
		}
		$prev = $this->at( $i - 1 );
		$next = $this->at( $i + 1 );
		if ( T_STATIC === $id ) {
			if ( null !== $next && T_DOUBLE_COLON === $next->id && ! self::after_member( $prev ) ) {
				$this->maybe_static_call( $i, $t, $prev, '' );
			}
			return;
		}
		if ( T_CATCH === $id ) {
			if ( null !== $next && $next->is( '(' ) && ! self::after_member( $prev ) ) {
				$close = $this->stream->matching( $i + 1 );
				for ( $j = $i + 2; $j < $close; $j++ ) {
					if ( $this->tokens[ $j ]->is_name() ) {
						$this->type_tokens[ $j ] = true;
					}
				}
			}
			return;
		}
		// PHP 8 lexes these words as keywords, PHP 7.4 as names: both reach maybe_call().
		if ( ( $id === $this->ids['T_MATCH'] || $id === $this->ids['T_READONLY'] ) && null !== $next && $next->is( '(' ) && ! isset( $this->type_tokens[ $i ] ) && ! self::after_member( $prev ) ) {
			$this->maybe_call( $i, $t, $prev, strtolower( $t->text ) );
		}
	}

	/**
	 * Fire property_assign for $this->name assigned in an instance method body.
	 *
	 * @param int $i Index of $this.
	 * @return void
	 */
	private function maybe_property_assign( int $i ): void {
		$prev  = $this->at( $i - 1 );
		$arrow = $this->at( $i + 1 );
		$name  = $this->at( $i + 2 );
		if ( ( null !== $prev && ( self::after_member( $prev ) || '$' === $prev->text ) ) || null === $arrow || T_OBJECT_OPERATOR !== $arrow->id ) {
			return;
		}
		if ( null === $name || Token::T_NAME !== $name->id || 'unqualified' !== $name->kind ) {
			return;
		}
		$j          = $i + 3;
		$via_offset = false;
		$op         = $this->at( $j );
		while ( null !== $op && 0 === $op->id && '[' === $op->text ) {
			$close = $this->stream->matching( $j );
			if ( $close <= $j ) {
				return;
			}
			$j          = $close + 1;
			$via_offset = true;
			$op         = $this->at( $j );
		}
		if ( null === $op || ! ( ( 0 === $op->id && '=' === $op->text ) || isset( $this->assign_ids[ $op->id ] ) ) ) {
			return;
		}
		// The nearest function block must be a method body directly in a class block.
		$fn = 0;
		for ( $k = count( $this->blocks ) - 1; $k > 0; $k-- ) {
			$kind = $this->blocks[ $k ]['kind'];
			if ( 'class' === $kind ) {
				return;
			}
			if ( 'function' === $kind || 'closure' === $kind || 'arrow' === $kind ) {
				$fn = $k;
				break;
			}
		}
		if ( $fn < 1 || 'function' !== $this->blocks[ $fn ]['kind'] || 'class' !== $this->blocks[ $fn - 1 ]['kind'] ) {
			return;
		}
		$func = $this->current_function();
		if ( null === $func || empty( $func['is_method'] ) || ! empty( $func['static'] ) ) {
			return;
		}
		$this->fire(
			'property_assign',
			array(
				'property'   => strtolower( $name->text ),
				'name'       => $name->text,
				'via_offset' => $via_offset,
			),
			$i
		);
	}

	/**
	 * Fire call, static_call or constant for a name.
	 *
	 * @param int   $i Index.
	 * @param Token $t Name token.
	 * @return void
	 */
	private function name_events( int $i, Token $t ): void {
		if ( isset( $this->type_tokens[ $i ] ) ) {
			return;
		}
		$prev = $this->at( $i - 1 );
		if ( self::after_member( $prev ) ) {
			return;
		}
		$next = $this->at( $i + 1 );
		$word = 'unqualified' === $t->kind ? strtolower( $t->text ) : '';
		if ( ( 'get' === $word || 'set' === $word ) && $this->in_hook_list() ) {
			if ( null !== $next && $next->is( '(' ) ) {
				// Only marks the parameter types of a set hook.
				$this->read_params( $i + 1, false );
			}
			return;
		}
		if ( null !== $next && $next->is( '(' ) ) {
			$this->maybe_call( $i, $t, $prev, $word );
			return;
		}
		if ( null !== $next && T_DOUBLE_COLON === $next->id ) {
			$this->maybe_static_call( $i, $t, $prev, $word );
			return;
		}
		if ( $this->is_constant( $i, $t, $prev, $next, $word ) ) {
			$this->fire(
				'constant',
				array(
					'name' => $t->text,
					'lc'   => $t->name_lc(),
				),
				$i
			);
		}
	}

	/**
	 * Whether a token is an object, nullsafe or static member operator.
	 *
	 * @param Token|null $prev Token before a name.
	 * @return bool
	 */
	private static function after_member( ?Token $prev ): bool {
		return null !== $prev && ( T_OBJECT_OPERATOR === $prev->id || Token::T_NULLSAFE === $prev->id || T_DOUBLE_COLON === $prev->id );
	}

	/**
	 * Fire call for a name followed by '(' unless it declares or
	 * instantiates, or is the header of a match expression.
	 *
	 * @param int        $i    Index of the name.
	 * @param Token      $t    Name token.
	 * @param Token|null $prev Previous token.
	 * @param string     $word Lowercased text of an unqualified name, else ''.
	 * @return void
	 */
	private function maybe_call( int $i, Token $t, ?Token $prev, string $word ): void {
		if ( null !== $prev && ( T_FUNCTION === $prev->id || T_NEW === $prev->id || T_CONST === $prev->id ) ) {
			return;
		}
		if ( 'match' === $word ) {
			$close = $this->stream->matching( $i + 1 );
			$after = $close < 0 ? null : $this->at( $close + 1 );
			if ( null !== $after && $after->is( '{' ) ) {
				return;
			}
		}
		// In a class body the read-only modifier may be followed by a DNF type in parentheses.
		if ( 'readonly' === $word && 'class' === $this->top()['kind'] ) {
			return;
		}
		$open  = $i + 1;
		$args  = $this->stream->args( $open );
		$close = $this->stream->matching( $open );
		$lc    = $t->name_lc();
		$this->fire(
			'call',
			array(
				'name'     => $t->text,
				'lc'       => $lc,
				'kind'     => null === $t->kind ? 'unqualified' : $t->kind,
				'open'     => $open,
				'args'     => $args,
				'in_class' => ! empty( $this->classes ),
			),
			$i
		);
		if ( $close > $open ) {
			$this->calls[] = array(
				'lc'     => $lc,
				'name'   => $i,
				'open'   => $open,
				'close'  => $close,
				'ranges' => $args['ranges'],
				'cursor' => 0,
				'depth'  => count( $this->blocks ),
			);
		}
	}

	/**
	 * Fire static_call for Name::method( or static::method(.
	 *
	 * @param int        $i    Index of the class name or 'static'.
	 * @param Token      $t    That token.
	 * @param Token|null $prev Previous token.
	 * @param string     $word Lowercased text of an unqualified name, else ''.
	 * @return void
	 */
	private function maybe_static_call( int $i, Token $t, ?Token $prev, string $word ): void {
		if ( ( null !== $prev && T_NEW === $prev->id ) || 'match' === $word || 'readonly' === $word ) {
			return;
		}
		$method = $this->at( $i + 2 );
		$open   = $this->at( $i + 3 );
		if ( null === $method || null === $open || ! $open->is( '(' ) || ! self::is_identifier( $method ) ) {
			return;
		}
		$this->fire(
			'static_call',
			array(
				'class'     => $t->text,
				'class_lc'  => strtolower( $t->text ),
				'class_fqn' => $this->resolver->resolve_class( $t->text ),
				'method'    => strtolower( $method->text ),
				'open'      => $i + 3,
				'args'      => $this->stream->args( $i + 3 ),
			),
			$i
		);
	}

	/**
	 * Whether a name not followed by '(' or '::' is a constant use.
	 *
	 * @param int        $i    Index.
	 * @param Token      $t    Name token.
	 * @param Token|null $prev Previous token.
	 * @param Token|null $next Next token.
	 * @param string     $word Lowercased text of an unqualified name, else ''.
	 * @return bool
	 */
	private function is_constant( int $i, Token $t, ?Token $prev, ?Token $next, string $word ): bool {
		// A relative name (namespace\X) names a constant of the file's own namespace, never a PHP one.
		if ( 'relative' === $t->kind || 'match' === $word || 'readonly' === $word ) {
			return false;
		}
		if ( 'unqualified' === $t->kind || 'fully_qualified' === $t->kind ) {
			$lc = $t->name_lc();
			if ( 'true' === $lc || 'false' === $lc || 'null' === $lc ) {
				return false;
			}
		}
		if ( null !== $next ) {
			// Declarations (const X =, declare( ticks = 1 )), and types before a variable or another name.
			if ( Token::T_NAME === $next->id || T_VARIABLE === $next->id || T_ELLIPSIS === $next->id || $next->is( '=' ) ) {
				return false;
			}
			// A named-argument label follows '(' or ','; a goto label starts its statement.
			if ( $next->is( ':' ) && ( null === $prev || $prev->is( '(' ) || $prev->is( ',' ) || $this->at_statement_start( $i ) ) ) {
				return false;
			}
		}
		if ( null !== $prev ) {
			if ( isset( $this->not_before_constant[ $prev->id ] ) ) {
				return false;
			}
			// A case value is a constant use only inside a switch (not an enumeration case).
			if ( T_CASE === $prev->id && 'switch' !== $this->top()['kind'] ) {
				return false;
			}
		}
		return ! ( 'class' === $this->top()['kind'] && $this->is_class_type( $i ) );
	}

	/**
	 * Whether a name in a class body (or a method header) is part of a type:
	 * the run of names and | & ? ( ) it starts reaches a variable, or a name
	 * followed by '=' (a typed class constant). The verdict is shared by
	 * every name in the run, so each token is scanned once.
	 *
	 * @param int $i Index.
	 * @return bool
	 */
	private function is_class_type( int $i ): bool {
		if ( $i <= $this->class_scan_until ) {
			return $this->class_scan_type;
		}
		for ( $j = $i + 1; $j < $this->n; $j++ ) {
			$u = $this->tokens[ $j ];
			if ( ! $u->is_name() && ! in_array( $u->text, array( '|', '&', '?', '(', ')' ), true ) ) {
				break;
			}
		}
		$end                    = $this->at( $j );
		$this->class_scan_until = $j - 1;
		$this->class_scan_type  = null !== $end && ( T_VARIABLE === $end->id || ( $end->is( '=' ) && $j - 1 > $i && $this->tokens[ $j - 1 ]->is_name() ) );
		return $this->class_scan_type;
	}

	/**
	 * Whether the innermost block is a property hook list, at its base depth.
	 *
	 * @return bool
	 */
	private function in_hook_list(): bool {
		$top = $this->top();
		return 'block' === $top['kind'] && isset( $this->hook_lists[ $top['open'] ] ) && $this->at_base_depth();
	}

	/**
	 * Push a blocker for a '(' or '[' whose contents are not arguments of
	 * the enclosing call: a method, static or variable call, new, a
	 * declaration's parameter list, or an array access.
	 *
	 * @param int   $i Index of '(' or '['.
	 * @param Token $t That token.
	 * @return void
	 */
	private function maybe_blocker( int $i, Token $t ): void {
		$k = count( $this->calls ) - 1;
		if ( $k >= 0 && $this->calls[ $k ]['open'] === $i ) {
			return;
		}
		$prev = $this->at( $i - 1 );
		if ( null === $prev ) {
			return;
		}
		$id     = $prev->id;
		$callee = Token::T_NAME === $id || T_VARIABLE === $id || T_CONSTANT_ENCAPSED_STRING === $id || T_STATIC === $id
			|| ( 0 === $id && ( ')' === $prev->text || ']' === $prev->text || '}' === $prev->text ) );
		if ( ! $callee && '(' === $t->text ) {
			$callee = T_CLASS === $id || T_FUNCTION === $id || T_FN === $id || T_USE === $id || T_NEW === $id
				|| $id === $this->ids['T_MATCH'] || $id === $this->ids['T_READONLY']
				|| ( $id > 0 && self::after_member( $this->at( $i - 2 ) ) );
		}
		if ( ! $callee ) {
			return;
		}
		$close = $this->stream->matching( $i );
		if ( $close > $i ) {
			$this->calls[] = array(
				'lc'     => '',
				'name'   => -1,
				'open'   => $i,
				'close'  => $close,
				'ranges' => array(),
				'cursor' => 0,
				'depth'  => count( $this->blocks ),
			);
		}
	}

	/**
	 * Fire string for a literal without interpolation.
	 *
	 * @param int   $i Index.
	 * @param Token $t T_CONSTANT_ENCAPSED_STRING token.
	 * @return void
	 */
	private function string_event( int $i, Token $t ): void {
		$text = $t->text;
		if ( 'b' === $text[0] || 'B' === $text[0] ) {
			$text = substr( $text, 1 );
		}
		$value = (string) substr( $text, 1, -1 );
		if ( "'" === $text[0] ) {
			$value = strtr(
				$value,
				array(
					'\\\\' => '\\',
					"\\'"  => "'",
				)
			);
		}
		$arg_of = '';
		$index  = null;
		$call   = null;
		$k      = count( $this->calls ) - 1;
		// A string in a closure, arrow function or match body inside the call is not one of its arguments.
		if ( $k >= 0 && '' !== $this->calls[ $k ]['lc'] && count( $this->blocks ) === $this->calls[ $k ]['depth'] ) {
			$ranges = $this->calls[ $k ]['ranges'];
			$c      = $this->calls[ $k ]['cursor'];
			$count  = count( $ranges );
			while ( $c < $count && $ranges[ $c ][1] < $i ) {
				++$c;
			}
			$this->calls[ $k ]['cursor'] = $c;
			if ( $c < $count && $ranges[ $c ][0] <= $i ) {
				$arg_of = $this->calls[ $k ]['lc'];
				$index  = $c;
				$call   = $this->calls[ $k ]['name'];
			}
		}
		$this->fire(
			'string',
			array(
				'value'     => $value,
				'arg_of'    => $arg_of,
				'arg_index' => $index,
				'arg_call'  => $call,
			),
			$i
		);
	}

	/**
	 * Call the listeners of an event.
	 *
	 * @param string $event Event name.
	 * @param array  $data  Event data.
	 * @param int    $index Token index the event is about.
	 * @return void
	 */
	private function fire( string $event, array $data, int $index ): void {
		if ( empty( $this->listeners[ $event ] ) ) {
			return;
		}
		foreach ( $this->listeners[ $event ] as $listener ) {
			$listener( $data, $index );
		}
	}
}
