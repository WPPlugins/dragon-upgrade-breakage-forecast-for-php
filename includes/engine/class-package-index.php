<?php
/**
 * Pass 1 symbol index: the functions and classes a package declares itself.
 *
 * @package DragonPhpCompatibilityChecker
 */

namespace DragonPhpCompatibilityChecker\Engine;

defined( 'ABSPATH' ) || exit;

/**
 * Remembers every function and class declared in the files of one package,
 * so rules can tell a polyfill or a parent class of the package from a
 * built-in. Functions are stored as lowercased namespaced names, classes as
 * the tracker's class record without its token positions, plus
 * 'properties_cs' (declared property names as written, as keys) and
 * 'attribute_names' (the class attributes resolved to lowercased fully
 * qualified names). A class name declared twice with differing records
 * (two versions of a bundled library behind class_exists() guards) is
 * ambiguous: get_class() returns null for it and is_ambiguous() says why.
 */
final class Package_Index {
	/**
	 * Lowercased function names, as keys.
	 *
	 * @var array<string,true>
	 */
	private $functions = array();

	/**
	 * Class records by lowercased fully qualified name.
	 *
	 * @var array<string,array>
	 */
	private $classes = array();

	/**
	 * Lowercased class names declared more than once with differing records, as keys.
	 *
	 * @var array<string,true>
	 */
	private $ambiguous = array();

	/**
	 * Lowercased class names by lowercased parent name, built on first use
	 * from the class records; null until then.
	 *
	 * @var array<string,string[]>|null
	 */
	private $children = null;

	/**
	 * Inheritance forest numbering, built on first use: 'order' (lowercased
	 * class names in depth-first preorder from the classes whose parent the
	 * package does not declare) and 'range' (name => array( first, last )
	 * positions of the class and its descendants in 'order'). Null until then.
	 *
	 * @var array|null
	 */
	private $forest = null;

	/**
	 * Values built by memo(), by key; cleared when a class is added.
	 *
	 * @var array
	 */
	private $memo = array();

	/**
	 * Index the declarations in one file's code.
	 *
	 * @param string $code   File contents.
	 * @param array  $limits Work limits: 'deadline', 'memory', 'max_tokens' (see Token_Stream::from_code()).
	 * @return void
	 * @throws \OverflowException When a limit is passed; nothing of the file is indexed then.
	 */
	public function index_file( string $code, array $limits = array() ): void {
		$tracker = new Scope_Tracker( Token_Stream::from_code( $code, $limits ), new Name_Resolver(), $limits );
		// Declarations are kept only once the whole file is read, so a file
		// stopped by a limit adds nothing, whenever the limit hits.
		$functions = array();
		$classes   = array();

		$tracker->on(
			'function_signature',
			function ( array $record ) use ( $tracker, &$functions ): void {
				if ( ! empty( $record['is_method'] ) || ! isset( $record['name'] ) || '' === $record['name'] ) {
					return;
				}
				$namespace         = $tracker->resolver()->current_namespace();
				$fqn               = strtolower( ( '' === $namespace ? '' : $namespace . '\\' ) . $record['name'] );
				$functions[ $fqn ] = true;
			}
		);

		$names = array();
		$tracker->on(
			'class_start',
			function () use ( &$names ): void {
				$names[] = array();
			}
		);
		$tracker->on(
			'variable',
			function ( array $d ) use ( $tracker, &$names ): void {
				$name = self::property_declared_at( $tracker, $d );
				if ( null !== $name && $names ) {
					$names[ count( $names ) - 1 ][ $name ] = true;
				}
			}
		);
		$tracker->on(
			'function_signature',
			function ( array $record ) use ( &$names ): void {
				if ( $names && ! empty( $record['is_method'] ) ) {
					$names[ count( $names ) - 1 ] += self::promoted_names( $record );
				}
			}
		);
		$tracker->on(
			'class_end',
			function ( array $record ) use ( $tracker, &$names, &$classes ): void {
				$cs = array_pop( $names );
				if ( 'anonymous' === $record['kind'] || ! isset( $record['fqn'] ) || '' === $record['fqn'] ) {
					return;
				}
				unset( $record['open'], $record['close'] );
				$record['properties_cs']   = is_array( $cs ) ? $cs : array();
				$record['attribute_names'] = self::attribute_names( $record['attributes'], $tracker->resolver() );
				$classes[]                 = $record;
			}
		);

		$tracker->run();
		$this->functions += $functions;
		foreach ( $classes as $record ) {
			$this->add_class( $record );
		}
	}

	/**
	 * Keep the first record of a class name; a later differing one marks the name ambiguous.
	 *
	 * @param array $record Class record without token positions.
	 * @return void
	 */
	private function add_class( array $record ): void {
		$fqn = $record['fqn'];
		if ( ! isset( $this->classes[ $fqn ] ) ) {
			$this->classes[ $fqn ] = $record;
			$this->children        = null;
			$this->forest          = null;
			$this->memo            = array();
			return;
		}
		if ( self::without_lines( $this->classes[ $fqn ] ) !== self::without_lines( $record ) ) {
			$this->ambiguous[ $fqn ] = true;
		}
	}

	/**
	 * A class record with its line numbers removed, for comparing two copies of a class.
	 *
	 * @param array $record Class record.
	 * @return array
	 */
	private static function without_lines( array $record ): array {
		unset( $record['line'], $record['file'] );
		if ( isset( $record['methods'] ) && is_array( $record['methods'] ) ) {
			foreach ( $record['methods'] as $lc => $method ) {
				if ( is_array( $method ) ) {
					unset( $method['line'] );
					$record['methods'][ $lc ] = $method;
				}
			}
		}
		return $record;
	}

	/**
	 * The property a variable event declares, as written without the '$':
	 * a variable directly in a class body (outside any parentheses, so not
	 * a method parameter), or null.
	 *
	 * @param Scope_Tracker $tracker  Tracker firing the event.
	 * @param array         $variable Variable event data.
	 * @return string|null
	 */
	public static function property_declared_at( Scope_Tracker $tracker, array $variable ): ?string {
		$blocks = $tracker->blocks();
		$top    = $blocks[ count( $blocks ) - 1 ];
		if ( 'class' !== $top['kind'] || null === $tracker->current_class() || $tracker->paren_depth() !== $top['paren'] ) {
			return null;
		}
		$name = (string) $variable['name'];
		return strlen( $name ) > 1 ? substr( $name, 1 ) : null;
	}

	/**
	 * The properties a method signature declares by constructor promotion, as written, as keys.
	 *
	 * @param array $signature function_signature event data.
	 * @return array<string,true>
	 */
	public static function promoted_names( array $signature ): array {
		$out = array();
		foreach ( isset( $signature['params'] ) ? $signature['params'] : array() as $param ) {
			if ( ! empty( $param['promoted'] ) && strlen( (string) $param['name'] ) > 1 ) {
				$out[ substr( (string) $param['name'], 1 ) ] = true;
			}
		}
		return $out;
	}

	/**
	 * The attribute class names in attribute group texts (each the full
	 * '#[...]'), resolved through the resolver to lowercased fully
	 * qualified names. Arguments are skipped, so a name inside them does
	 * not count.
	 *
	 * @param array         $texts    Attribute group texts.
	 * @param Name_Resolver $resolver Resolver in the scope the attributes were written in.
	 * @return string[]
	 */
	public static function attribute_names( array $texts, Name_Resolver $resolver ): array {
		$names = array();
		foreach ( $texts as $text ) {
			$inner = (string) $text;
			if ( 0 === strpos( $inner, '#[' ) ) {
				$inner = substr( $inner, 2 );
			}
			if ( ']' === substr( $inner, -1 ) ) {
				$inner = substr( $inner, 0, -1 );
			}
			$depth  = 0;
			$expect = true;
			foreach ( Token_Stream::from_code( '<?php ' . $inner )->all() as $t ) {
				if ( $t->is( '(' ) || $t->is( '[' ) || $t->is( '{' ) ) {
					++$depth;
				} elseif ( $t->is( ')' ) || $t->is( ']' ) || $t->is( '}' ) ) {
					--$depth;
				} elseif ( 0 === $depth && $t->is( ',' ) ) {
					$expect = true;
					continue;
				} elseif ( 0 === $depth && $expect && $t->is_name() ) {
					$names[] = $resolver->resolve_class( $t->text );
				}
				if ( 0 === $depth ) {
					$expect = false;
				}
			}
		}
		return array_values( array_unique( $names ) );
	}

	/**
	 * Whether the package declares this function.
	 *
	 * @param string $fqn_lc Lowercased namespaced function name, no leading backslash.
	 * @return bool
	 */
	public function has_function( string $fqn_lc ): bool {
		return isset( $this->functions[ $fqn_lc ] );
	}

	/**
	 * The class record for a lowercased fully qualified name.
	 *
	 * @param string $fqn_lc Lowercased class name, no leading backslash.
	 * @return array|null Record with 'file' => null added, or null when the
	 *                    package does not declare the class or declares it
	 *                    ambiguously (see is_ambiguous()).
	 */
	public function get_class( string $fqn_lc ): ?array {
		if ( ! isset( $this->classes[ $fqn_lc ] ) || isset( $this->ambiguous[ $fqn_lc ] ) ) {
			return null;
		}
		return $this->classes[ $fqn_lc ] + array( 'file' => null );
	}

	/**
	 * The classes that name this class as their parent, by the first record
	 * of each class name, in declaration order. Anonymous classes are not
	 * indexed, so they are not among them.
	 *
	 * @param string $fqn_lc Lowercased parent class name, no leading backslash.
	 * @return string[] Lowercased fully qualified class names.
	 */
	public function children( string $fqn_lc ): array {
		if ( null === $this->children ) {
			$this->children = array();
			foreach ( $this->classes as $fqn => $record ) {
				$parent = isset( $record['parent'] ) ? ltrim( strtolower( (string) $record['parent'] ), '\\' ) : '';
				if ( '' !== $parent ) {
					$this->children[ $parent ][] = (string) $fqn;
				}
			}
		}
		return isset( $this->children[ $fqn_lc ] ) ? $this->children[ $fqn_lc ] : array();
	}

	/**
	 * Lowercased class names in depth-first preorder over the inheritance
	 * forest: each class whose parent the package does not declare, then its
	 * children in declaration order, each followed by its own descendants.
	 * Classes in or under an inheritance cycle are not reached, so they are
	 * not listed.
	 *
	 * @return string[]
	 */
	public function preorder(): array {
		return $this->forest()['order'];
	}

	/**
	 * Positions of a class and of its last descendant in preorder(): its
	 * descendants are exactly the classes between them.
	 *
	 * @param string $fqn_lc Lowercased class name, no leading backslash.
	 * @return int[]|null array( first, last ), or null when the class is not
	 *                    declared or is in or under an inheritance cycle.
	 */
	public function subtree( string $fqn_lc ): ?array {
		$forest = $this->forest();
		return isset( $forest['range'][ $fqn_lc ] ) ? $forest['range'][ $fqn_lc ] : null;
	}

	/**
	 * A value derived from the index, built once by $build( $this ) and kept
	 * until a class is added. Not part of to_array().
	 *
	 * @param string   $key   Cache key.
	 * @param callable $build Builder, called with this index.
	 * @return mixed
	 */
	public function memo( string $key, callable $build ) {
		if ( ! array_key_exists( $key, $this->memo ) ) {
			$this->memo[ $key ] = $build( $this );
		}
		return $this->memo[ $key ];
	}

	/**
	 * Build the preorder numbering once, without recursion.
	 *
	 * @return array 'order' and 'range', see $forest.
	 */
	private function forest(): array {
		if ( null !== $this->forest ) {
			return $this->forest;
		}
		$order = array();
		$range = array();
		foreach ( $this->classes as $fqn => $record ) {
			$fqn    = (string) $fqn;
			$parent = isset( $record['parent'] ) ? ltrim( strtolower( (string) $record['parent'] ), '\\' ) : '';
			if ( '' !== $parent && isset( $this->classes[ $parent ] ) ) {
				continue;
			}
			// Each stack entry is a class and the next child to visit.
			$stack         = array( array( $fqn, 0 ) );
			$range[ $fqn ] = array( count( $order ), 0 );
			$order[]       = $fqn;
			while ( $stack ) {
				$top      = count( $stack ) - 1;
				$name     = $stack[ $top ][0];
				$children = $this->children( $name );
				$next     = $stack[ $top ][1];
				if ( $next < count( $children ) ) {
					++$stack[ $top ][1];
					$child = $children[ $next ];
					if ( isset( $range[ $child ] ) ) {
						continue;
					}
					$range[ $child ] = array( count( $order ), 0 );
					$order[]         = $child;
					$stack[]         = array( $child, 0 );
					continue;
				}
				$range[ $name ][1] = count( $order ) - 1;
				array_pop( $stack );
			}
		}
		$this->forest = array(
			'order' => $order,
			'range' => $range,
		);
		return $this->forest;
	}

	/**
	 * Whether the package declares this class name more than once with
	 * differing records, so no single record describes it.
	 *
	 * @param string $fqn_lc Lowercased class name, no leading backslash.
	 * @return bool
	 */
	public function is_ambiguous( string $fqn_lc ): bool {
		return isset( $this->ambiguous[ $fqn_lc ] );
	}

	/**
	 * Compact form for the scan state: function names as a list, class
	 * records by name, ambiguous class names as a list.
	 *
	 * @return array
	 */
	public function to_array(): array {
		return array(
			'f' => array_keys( $this->functions ),
			'c' => $this->classes,
			'a' => array_keys( $this->ambiguous ),
		);
	}

	/**
	 * Rebuild an index from to_array() output.
	 *
	 * @param array $data Stored form.
	 * @return Package_Index
	 */
	public static function from_array( array $data ): Package_Index {
		$index = new self();
		if ( isset( $data['f'] ) && is_array( $data['f'] ) ) {
			foreach ( $data['f'] as $name ) {
				if ( is_string( $name ) ) {
					$index->functions[ $name ] = true;
				}
			}
		}
		if ( isset( $data['c'] ) && is_array( $data['c'] ) ) {
			foreach ( $data['c'] as $fqn => $record ) {
				if ( is_array( $record ) ) {
					$index->classes[ (string) $fqn ] = $record;
				}
			}
		}
		if ( isset( $data['a'] ) && is_array( $data['a'] ) ) {
			foreach ( $data['a'] as $fqn ) {
				if ( is_string( $fqn ) ) {
					$index->ambiguous[ $fqn ] = true;
				}
			}
		}
		return $index;
	}
}
