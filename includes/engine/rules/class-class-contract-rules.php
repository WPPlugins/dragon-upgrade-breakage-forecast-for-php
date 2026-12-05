<?php // phpcs:disable WordPress.Files.FileName.InvalidClassFileName, Generic.Files.OneObjectStructurePerFile.MultipleFound -- three small related rules and their shared base share one file.
/**
 * Class contract rules: tentative return types of internal interfaces,
 * Serializable without the magic methods, and dynamic property creation.
 *
 * @package DragonPhpCompatibilityChecker
 */

namespace DragonPhpCompatibilityChecker\Engine\Rules;

use DragonPhpCompatibilityChecker\Engine\Context;
use DragonPhpCompatibilityChecker\Engine\Package_Index;
use DragonPhpCompatibilityChecker\Engine\Rule;
use DragonPhpCompatibilityChecker\Engine\Rule_Tables;
use DragonPhpCompatibilityChecker\Engine\Scope_Tracker;
use DragonPhpCompatibilityChecker\Engine\Token;

defined( 'ABSPATH' ) || exit;

/**
 * Shared bookkeeping for rules that judge a class at class_end: the
 * namespace as written, and one frame per open class holding its display
 * name, its method names and declared property names as written, and
 * whatever the rule collects.
 */
abstract class Class_Contract_Rule implements Rule {
	/**
	 * Most parents followed up a chain; a deeper chain is treated as unknown.
	 * Real code is at most about 6 deep (measured on the corpus).
	 */
	const MAX_ANCESTORS = 64;

	/**
	 * Current namespace as written, '' for global.
	 *
	 * @var string
	 */
	private $namespace_text = '';

	/**
	 * Open class frames, innermost last.
	 *
	 * @var array
	 */
	protected $frames = array();

	/**
	 * Listen to namespace, class_start and method signatures.
	 *
	 * @param Scope_Tracker $tracker Tracker to listen on.
	 * @param Context       $ctx     Reporting context.
	 * @return void
	 */
	protected function track( Scope_Tracker $tracker, Context $ctx ): void {
		$this->namespace_text = '';
		$this->frames         = array();
		$tracker->on(
			'namespace',
			function ( array $d ): void {
				$this->namespace_text = isset( $d['text'] ) ? ltrim( (string) $d['text'], '\\' ) : '';
			}
		);
		$tracker->on(
			'class_start',
			function ( array $record, int $index ) use ( $ctx ): void {
				$anonymous      = 'anonymous' === $record['kind'];
				$this->frames[] = array(
					'display'  => $anonymous || '' === $this->namespace_text ? $record['name'] : $this->namespace_text . '\\' . $record['name'],
					'symbol'   => $anonymous ? $record['fqn'] . ':' . $record['line'] : $record['fqn'],
					'readonly' => self::is_readonly( $ctx, $index ),
					'methods'  => array(),
					'declared' => array(),
					'assigns'  => array(),
				);
			}
		);
		$tracker->on(
			'function_signature',
			function ( array $func ): void {
				$k = count( $this->frames ) - 1;
				if ( $k >= 0 && ! empty( $func['is_method'] ) && null !== $func['name'] ) {
					$this->frames[ $k ]['methods'][ strtolower( $func['name'] ) ] = $func['name'];
					$this->frames[ $k ]['declared']                              += Package_Index::promoted_names( $func );
				}
			}
		);
		$tracker->on(
			'variable',
			function ( array $d ) use ( $tracker ): void {
				$k    = count( $this->frames ) - 1;
				$name = Package_Index::property_declared_at( $tracker, $d );
				if ( $k >= 0 && null !== $name ) {
					$this->frames[ $k ]['declared'][ $name ] = true;
				}
			}
		);
	}

	/**
	 * Pop the frame of the class that just ended.
	 *
	 * @return array
	 */
	protected function end_frame(): array {
		$frame = array_pop( $this->frames );
		return is_array( $frame ) ? $frame : array(
			'display'  => '',
			'symbol'   => '',
			'readonly' => false,
			'methods'  => array(),
			'declared' => array(),
			'assigns'  => array(),
		);
	}

	/**
	 * Whether attributes written in the current scope (the class that just
	 * ended, or one of its methods) resolve to the given global attribute.
	 * At class_end the resolver is in the class's namespace with its imports.
	 *
	 * @param Context $ctx        Reporting context.
	 * @param array   $attributes Attribute group texts.
	 * @param string  $fqn_lc     Attribute class, lowercase, no leading backslash.
	 * @return bool
	 */
	protected static function has_attribute( Context $ctx, array $attributes, string $fqn_lc ): bool {
		return $attributes && in_array( $fqn_lc, Package_Index::attribute_names( $attributes, $ctx->resolver() ), true );
	}

	/**
	 * Whether an indexed ancestor carries the given global attribute. A
	 * record stored without resolved names (an older scan state) falls back
	 * to any attribute text containing the name, which errs on silence.
	 *
	 * @param array  $record Class record from the package index.
	 * @param string $fqn_lc Attribute class, lowercase, no leading backslash.
	 * @return bool
	 */
	protected static function record_has_attribute( array $record, string $fqn_lc ): bool {
		if ( isset( $record['attribute_names'] ) && is_array( $record['attribute_names'] ) ) {
			return in_array( $fqn_lc, $record['attribute_names'], true );
		}
		foreach ( $record['attributes'] as $text ) {
			if ( false !== strpos( strtolower( (string) $text ), $fqn_lc ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * The parent chain of a class through the package index, nearest first.
	 *
	 * @param Context $ctx    Reporting context.
	 * @param array   $record Class record.
	 * @return array|null Ancestor records, or null when the chain reaches
	 *                    stdClass, a class the package does not declare, a
	 *                    non-class or a cycle, or runs past MAX_ANCESTORS.
	 */
	protected static function ancestors( Context $ctx, array $record ): ?array {
		$chain  = array();
		$seen   = array( $record['fqn'] => true );
		$parent = $record['parent'];
		while ( null !== $parent && '' !== $parent ) {
			$parent = ltrim( strtolower( (string) $parent ), '\\' );
			if ( 'stdclass' === $parent || isset( $seen[ $parent ] ) || count( $chain ) >= self::MAX_ANCESTORS ) {
				return null;
			}
			$found = $ctx->index()->get_class( $parent );
			if ( null === $found || 'class' !== $found['kind'] ) {
				return null;
			}
			$seen[ $parent ] = true;
			$chain[]         = $found;
			$parent          = isset( $found['parent'] ) ? $found['parent'] : null;
		}
		return $chain;
	}

	/**
	 * Whether the class keyword at $index carries the read-only modifier.
	 *
	 * @param Context $ctx   Reporting context.
	 * @param int     $index Index of the class keyword.
	 * @return bool
	 */
	private static function is_readonly( Context $ctx, int $index ): bool {
		$stream = $ctx->stream();
		$ids    = array( T_ABSTRACT, T_FINAL );
		$ro     = defined( 'T_READONLY' ) ? (int) constant( 'T_READONLY' ) : PHP_INT_MIN;
		for ( $p = $index - 1; $p >= 0; $p-- ) {
			$t = $stream->at( $p );
			if ( null === $t ) {
				return false;
			}
			if ( $t->id === $ro || ( Token::T_NAME === $t->id && 'readonly' === strtolower( $t->text ) ) ) {
				return true;
			}
			if ( ! in_array( $t->id, $ids, true ) ) {
				return false;
			}
		}
		return false;
	}
}

/**
 * A method implementing a method of ArrayAccess, Countable, Iterator,
 * IteratorAggregate or JsonSerializable, or overriding a method of an
 * internal class whose return type is tentative (Rule_Tables::
 * tentative_return_methods()), without a return type and without an
 * attribute resolving to \ReturnTypeWillChange (PHP 8.1 deprecation). Only
 * interfaces named in the class header count. For the parent class, the
 * chain is walked through the package's own classes to the first class the
 * package does not declare; a package class on the way that declares the
 * same method takes the check (PHP compares with the nearest parent), and
 * one that uses a trait, is declared ambiguously or loops ends the walk
 * silently. For a method of the internal parent the detail adds
 * " overrides Class::method", the parent method PHP names in its message
 * (the class that declares it, which PHP names even when the class also
 * implements the interface): Explanations rebuilds PHP's message from it.
 * A package class named like a built-in one with tentative
 * return types is a polyfill that PHP 8.1+ never declares (its
 * class_exists() guard is false, and unguarded it would be a fatal
 * redeclaration): it is not reported, and a class extending it extends
 * the built-in.
 *
 * PHP checks the return types when it links the class. A top-level class
 * with a parent and no interfaces or traits is linked while the file is
 * compiled (early binding) when the parent already exists: a built-in
 * class, or a class declared earlier in the file that was itself linked
 * early. Such a class is reported whatever guard precedes it, since an
 * early return cannot stop it. Every other class is linked when its
 * declaration runs, so guards apply.
 */
final class Return_Type_Will_Change_Rule extends Class_Contract_Rule {
	/**
	 * Stable rule id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'return_type_will_change';
	}

	/**
	 * Registers the listeners.
	 *
	 * @param Scope_Tracker $tracker Tracker to listen on.
	 * @param Context       $ctx     Reporting context.
	 * @return void
	 */
	public function subscribe( Scope_Tracker $tracker, Context $ctx ): void {
		$this->track( $tracker, $ctx );
		$table    = Rule_Tables::interface_methods();
		$internal = Rule_Tables::tentative_return_methods();
		$versions = Rule_Tables::tentative_return_versions();
		$bound    = array();
		$tracker->on(
			'class_end',
			function ( array $record, int $index ) use ( $ctx, $tracker, $table, $internal, $versions, &$bound ): void {
				$frame = $this->end_frame();
				$early = self::early_bound( $tracker, $record, $internal, $bound );
				if ( $early ) {
					$bound[ strtolower( $record['fqn'] ) ] = true;
				}
				if ( isset( $internal[ $record['fqn'] ] ) ) {
					// A polyfill of a built-in class: never declared on PHP 8.1+.
					return;
				}
				// Method => the parent method PHP names ('' for an interface method, whose message names the interface).
				$methods = array();
				foreach ( $record['interfaces'] as $interface ) {
					if ( isset( $table[ $interface ] ) ) {
						foreach ( $table[ $interface ] as $method ) {
							$methods[ $method ] = '';
						}
					}
				}
				$parent = self::internal_parent( $ctx, $record, $internal );
				if ( null !== $parent ) {
					// PHP checks the parent class first and names it, even when the class also implements the interface.
					foreach ( array_keys( $record['methods'] ) as $method ) {
						if ( isset( $parent['methods'][ $method ] ) && ! isset( $parent['shadowed'][ $method ] ) ) {
							$methods[ (string) $method ] = $parent['methods'][ $method ];
						}
					}
				}
				foreach ( $methods as $method => $prototype ) {
					$method = (string) $method;
					if ( ! isset( $record['methods'][ $method ] ) ) {
						continue;
					}
					$m       = $record['methods'][ $method ];
					$version = $versions[ strtolower( $prototype ) ] ?? '8.1';
					if ( null !== $m['return_type'] || ! $ctx->applies( $version ) || self::has_attribute( $ctx, $m['attributes'], 'returntypewillchange' ) ) {
						continue;
					}
					if ( ! $early && $ctx->is_guarded( $index, array() ) ) {
						return;
					}
					$written = isset( $frame['methods'][ $method ] ) ? $frame['methods'][ $method ] : $method;
					$detail  = $frame['display'] . '::' . $written . ( '' === $prototype ? '' : ' overrides ' . $prototype );
					$ctx->report( 'return_type_will_change', $version, 'deprecated', (int) $m['line'], $detail, $frame['symbol'] . '::' . $method );
				}
			}
		);
	}

	/**
	 * Whether PHP links the class while compiling the file: a class (not an
	 * interface, trait, anonymous class or enum) declared at the top level
	 * of the file or a namespace, without interfaces or traits, whose parent
	 * is a built-in class with tentative return types or a class linked early
	 * earlier in the file. Calibrated on php:8.1-cli to php:8.5-cli; a parent
	 * loaded from another file is not known here, so it counts as linked at
	 * runtime.
	 *
	 * @param Scope_Tracker $tracker  Tracker, at class_end (the enclosing scope is in blocks()).
	 * @param array         $record   Class record.
	 * @param array         $internal Rule_Tables::tentative_return_methods().
	 * @param array         $bound    Lowercase names of classes linked early so far, as keys.
	 * @return bool
	 */
	private static function early_bound( Scope_Tracker $tracker, array $record, array $internal, array $bound ): bool {
		if ( 'class' !== $record['kind'] || ! empty( $record['interfaces'] ) || ! empty( $record['traits'] ) || ! Token_Pattern_Variable_Rule::at_top_level( $tracker->blocks() ) ) {
			return false;
		}
		$parent = ltrim( strtolower( (string) $record['parent'] ), '\\' );
		return '' !== $parent && ( isset( $internal[ $parent ] ) || isset( $bound[ $parent ] ) );
	}

	/**
	 * The internal class with tentative return types that a class extends,
	 * directly or through classes the package declares.
	 *
	 * @param Context $ctx      Reporting context.
	 * @param array   $record   Class record.
	 * @param array   $internal Rule_Tables::tentative_return_methods().
	 * @return array|null 'methods' (the internal class's tentative methods,
	 *                    lowercase name => the parent method PHP names)
	 *                    and 'shadowed' (methods a package class on the way
	 *                    declares, as keys), or null (also past
	 *                    MAX_ANCESTORS package classes).
	 */
	private static function internal_parent( Context $ctx, array $record, array $internal ): ?array {
		$seen     = array( $record['fqn'] => true );
		$shadowed = array();
		$parent   = $record['parent'];
		while ( null !== $parent && '' !== $parent ) {
			$parent = ltrim( strtolower( (string) $parent ), '\\' );
			if ( isset( $seen[ $parent ] ) || count( $seen ) > self::MAX_ANCESTORS || $ctx->index()->is_ambiguous( $parent ) ) {
				return null;
			}
			$found = $ctx->index()->get_class( $parent );
			if ( null === $found || isset( $internal[ $parent ] ) ) {
				if ( ! isset( $internal[ $parent ] ) ) {
					return null;
				}
				$methods = array();
				foreach ( $internal[ $parent ] as $prototype ) {
					$methods[ strtolower( substr( $prototype, strrpos( $prototype, ':' ) + 1 ) ) ] = $prototype;
				}
				return array(
					'methods'  => $methods,
					'shadowed' => $shadowed,
				);
			}
			if ( 'class' !== $found['kind'] || ! empty( $found['traits'] ) ) {
				return null;
			}
			$seen[ $parent ] = true;
			$shadowed       += $found['methods'];
			$parent          = isset( $found['parent'] ) ? $found['parent'] : null;
		}
		return null;
	}
}

/**
 * A concrete class implementing Serializable without both __serialize()
 * and __unserialize() (PHP 8.1 deprecation). PHP exempts abstract classes.
 * A parent may supply the magic methods, so a class with a parent is
 * reported only when the whole chain is declared in the package.
 */
final class Serializable_Without_Magic_Rule extends Class_Contract_Rule {
	/**
	 * Stable rule id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'serializable_without_magic';
	}

	/**
	 * Registers the listeners.
	 *
	 * @param Scope_Tracker $tracker Tracker to listen on.
	 * @param Context       $ctx     Reporting context.
	 * @return void
	 */
	public function subscribe( Scope_Tracker $tracker, Context $ctx ): void {
		$this->track( $tracker, $ctx );
		$tracker->on(
			'class_end',
			function ( array $record, int $index ) use ( $ctx ): void {
				$frame = $this->end_frame();
				if ( ( 'class' !== $record['kind'] && 'anonymous' !== $record['kind'] ) || $record['abstract'] || ! in_array( 'serializable', $record['interfaces'], true ) ) {
					return;
				}
				$ancestors = self::ancestors( $ctx, $record );
				if ( null === $ancestors ) {
					return;
				}
				$serialize   = false;
				$unserialize = false;
				foreach ( array_merge( array( $record ), $ancestors ) as $class ) {
					$serialize   = $serialize || isset( $class['methods']['__serialize'] );
					$unserialize = $unserialize || isset( $class['methods']['__unserialize'] );
				}
				if ( ( $serialize && $unserialize ) || $ctx->is_guarded( $index, array() ) ) {
					return;
				}
				$ctx->report( 'serializable_without_magic', '8.1', 'deprecated', (int) $record['line'], $frame['display'], $frame['symbol'] );
			}
		);
	}
}

/**
 * A class implementing SessionHandlerInterface without create_sid() or
 * validateId(): PHP 8.6 warns once per missing method, for abstract classes
 * too, and for every class of a chain whose classes lack it
 * (https://wiki.php.net/rfc/deprecations_php_8_6#deprecate_passing_a_sessionhandler_object_to_session_set_save_handler_which_does_not_contain_the_create_sid_and_validateid).
 * Only a class that implements the interface itself, or extends package
 * classes that do, counts: a chain reaching a class the package does not
 * declare (SessionHandler has both methods since 8.6) is skipped, and so is
 * an interface the package derives from SessionHandlerInterface, and a
 * chain with a trait (it may bring the methods). SessionIdInterface in the
 * chain supplies create_sid() and SessionUpdateTimestampHandlerInterface
 * validateId(), as PHP counts them; a package interface declaring them does
 * not (proven on php:8.6). PHP raises
 * it when the class is declared, so a guard around the declaration applies.
 */
final class Session_Handler_Methods_Rule extends Class_Contract_Rule {
	/**
	 * Methods PHP 8.6 expects, lowercase => as PHP names them.
	 */
	const METHODS = array(
		'create_sid' => 'create_sid',
		'validateid' => 'validateId',
	);

	/**
	 * Stable rule id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'session_handler_methods';
	}

	/**
	 * Registers the listeners.
	 *
	 * @param Scope_Tracker $tracker Tracker to listen on.
	 * @param Context       $ctx     Reporting context.
	 * @return void
	 */
	public function subscribe( Scope_Tracker $tracker, Context $ctx ): void {
		$this->track( $tracker, $ctx );
		$tracker->on(
			'class_end',
			function ( array $record, int $index ) use ( $ctx ): void {
				$frame = $this->end_frame();
				if ( 'class' !== $record['kind'] || ! $ctx->applies( '8.6' ) ) {
					return;
				}
				$ancestors = self::ancestors( $ctx, $record );
				if ( null === $ancestors ) {
					return;
				}
				$chain      = array_merge( array( $record ), $ancestors );
				$implements = false;
				foreach ( $chain as $class ) {
					if ( ! empty( $class['traits'] ) ) {
						// A trait may bring the methods.
						return;
					}
					$implements = $implements || in_array( 'sessionhandlerinterface', (array) $class['interfaces'], true );
				}
				if ( ! $implements || $ctx->is_guarded( $index, array() ) ) {
					return;
				}
				// PHP's own interfaces that declare one of the methods count as supplying it.
				$suppliers = array(
					'create_sid' => 'sessionidinterface',
					'validateid' => 'sessionupdatetimestamphandlerinterface',
				);
				foreach ( self::METHODS as $lc => $method ) {
					$found = false;
					foreach ( $chain as $class ) {
						$found = $found || isset( $class['methods'][ $lc ] ) || in_array( $suppliers[ $lc ], (array) $class['interfaces'], true );
					}
					if ( ! $found ) {
						$ctx->report( 'session_handler_methods', '8.6', 'deprecated', (int) $record['line'], $frame['display'] . '::' . $method, $frame['symbol'] . '::' . $lc );
					}
				}
			}
		);
	}
}

/**
 * $this->name = ... in an instance method creating a property no class in
 * the chain declares (PHP 8.2 deprecation). Property names are
 * case-sensitive: a write to $this->etag next to a declared $eTag creates a
 * new property. Deliberately conservative: silent when the class or any
 * ancestor has __set, uses a trait or carries an attribute resolving to
 * \AllowDynamicProperties, when the chain reaches stdClass, a class the
 * package does not declare or one it declares ambiguously, for read-only
 * classes, interfaces, traits, enums and anonymous classes with a parent,
 * and for offset writes ($this->list[] = 1) when the chain has __get,
 * which receives them. An ancestor record without names as written (an
 * older scan state) is compared case-insensitively.
 *
 * $this may be a subclass: PHP is silent when the object is of a package
 * class extending this one that declares the property (php:8.2-cli to
 * php:8.5-cli). Which class is instantiated is not known, so a property a
 * descendant declares is not reported, and a descendant with __set, a
 * trait or \AllowDynamicProperties, or declared ambiguously, silences the
 * class as an ancestor does.
 */
final class Dynamic_Property_Rule extends Class_Contract_Rule {
	/**
	 * Stable rule id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'dynamic_property';
	}

	/**
	 * Registers the listeners.
	 *
	 * @param Scope_Tracker $tracker Tracker to listen on.
	 * @param Context       $ctx     Reporting context.
	 * @return void
	 */
	public function subscribe( Scope_Tracker $tracker, Context $ctx ): void {
		$this->track( $tracker, $ctx );
		$tracker->on(
			'property_assign',
			function ( array $d, int $index ) use ( $ctx ): void {
				$k = count( $this->frames ) - 1;
				if ( $k < 0 || $ctx->is_guarded( $index, array() ) ) {
					return;
				}
				$line = (int) $ctx->stream()->at( $index )->line;
				$name = (string) $d['name'];
				if ( ! isset( $this->frames[ $k ]['assigns'][ $name ] ) ) {
					$this->frames[ $k ]['assigns'][ $name ] = array(
						'first' => $line,
						'plain' => null,
					);
				}
				if ( ! $d['via_offset'] && null === $this->frames[ $k ]['assigns'][ $name ]['plain'] ) {
					$this->frames[ $k ]['assigns'][ $name ]['plain'] = $line;
				}
			}
		);
		$tracker->on(
			'class_end',
			function ( array $record ) use ( $ctx ): void {
				$frame = $this->end_frame();
				if ( ! $frame['assigns'] || $frame['readonly'] ) {
					return;
				}
				$kind = $record['kind'];
				if ( ! ( 'class' === $kind || ( 'anonymous' === $kind && null === $record['parent'] ) ) ) {
					return;
				}
				$ancestors = self::ancestors( $ctx, $record );
				if ( null === $ancestors ) {
					return;
				}
				if ( ! empty( $record['has_set'] ) || ! empty( $record['traits'] ) || self::has_attribute( $ctx, $record['attributes'], 'allowdynamicproperties' ) ) {
					return;
				}
				$exact   = array();
				$loose   = array();
				$has_get = isset( $record['methods']['__get'] );
				self::collect_declared( $record['properties'], $frame['declared'], $exact, $loose );
				foreach ( $ancestors as $class ) {
					if ( ! empty( $class['has_set'] ) || ! empty( $class['traits'] ) || self::record_has_attribute( $class, 'allowdynamicproperties' ) ) {
						return;
					}
					$written = isset( $class['properties_cs'] ) && is_array( $class['properties_cs'] ) ? $class['properties_cs'] : null;
					self::collect_declared( $class['properties'], $written, $exact, $loose );
					$has_get = $has_get || isset( $class['methods']['__get'] );
				}
				$ranges = 'anonymous' === $kind ? array() : self::descendant_ranges( $ctx->index(), (string) $record['fqn'] );
				if ( null === $ranges ) {
					return;
				}
				$below = $ranges ? $ctx->index()->memo( 'dynamic_property_descendants', array( self::class, 'summarise' ) ) : null;
				foreach ( $ranges as $range ) {
					if ( $below['blocked'][ $range[1] + 1 ] > $below['blocked'][ $range[0] ] ) {
						return;
					}
				}
				foreach ( $frame['assigns'] as $name => $seen ) {
					$name = (string) $name;
					if ( isset( $exact[ $name ] ) || isset( $loose[ strtolower( $name ) ] ) ) {
						continue;
					}
					if ( null !== $below && ( self::declared_in( $below['exact'], $name, $ranges ) || self::declared_in( $below['loose'], strtolower( $name ), $ranges ) ) ) {
						continue;
					}
					$line = $has_get ? $seen['plain'] : $seen['first'];
					if ( null === $line ) {
						continue;
					}
					$ctx->report( 'dynamic_property', '8.2', 'deprecated', $line, $frame['display'] . '::$' . $name, $frame['symbol'] . '::$' . $name );
				}
			}
		);
	}

	/**
	 * The preorder ranges (see Package_Index::subtree()) holding every
	 * package class that extends this one, directly or through others.
	 * A class the index does not hold is reached through its children,
	 * each the root of its own range.
	 *
	 * @param Package_Index $index  Package index.
	 * @param string        $fqn_lc Lowercased class name, no leading backslash.
	 * @return array|null Inclusive array( first, last ) ranges, or null when
	 *                    the descendants cannot be numbered (a cycle).
	 */
	private static function descendant_ranges( Package_Index $index, string $fqn_lc ): ?array {
		$own = $index->subtree( $fqn_lc );
		if ( null !== $own ) {
			return $own[0] < $own[1] ? array( array( $own[0] + 1, $own[1] ) ) : array();
		}
		$ranges = array();
		foreach ( $index->children( $fqn_lc ) as $child ) {
			$range = $index->subtree( $child );
			if ( null === $range ) {
				return null;
			}
			$ranges[] = $range;
		}
		return $ranges;
	}

	/**
	 * What the classes of a package declare, by preorder position, built once
	 * per index: 'blocked' (prefix counts of classes that silence the check:
	 * __set, a trait, AllowDynamicProperties, or an ambiguous record), and
	 * 'exact' and 'loose' (property name as written, and lowercased name no
	 * name as written accounts for, => ascending positions declaring it).
	 *
	 * @param Package_Index $index Package index.
	 * @return array
	 */
	public static function summarise( Package_Index $index ): array {
		$blocked = array( 0 );
		$exact   = array();
		$loose   = array();
		foreach ( $index->preorder() as $position => $fqn ) {
			$class     = $index->get_class( $fqn );
			$stops     = null === $class || ! empty( $class['has_set'] ) || ! empty( $class['traits'] ) || self::record_has_attribute( $class, 'allowdynamicproperties' );
			$blocked[] = $blocked[ $position ] + ( $stops ? 1 : 0 );
			if ( null === $class ) {
				continue;
			}
			$names_exact = array();
			$names_loose = array();
			$written     = isset( $class['properties_cs'] ) && is_array( $class['properties_cs'] ) ? $class['properties_cs'] : null;
			self::collect_declared( $class['properties'], $written, $names_exact, $names_loose );
			foreach ( $names_exact as $name => $unused ) {
				$exact[ (string) $name ][] = $position;
			}
			foreach ( $names_loose as $name => $unused ) {
				$loose[ (string) $name ][] = $position;
			}
		}
		return array(
			'blocked' => $blocked,
			'exact'   => $exact,
			'loose'   => $loose,
		);
	}

	/**
	 * Whether a name is declared at a position inside one of the ranges.
	 *
	 * @param array  $positions Name => ascending positions declaring it.
	 * @param string $name      Name.
	 * @param array  $ranges    Inclusive array( first, last ) ranges.
	 * @return bool
	 */
	private static function declared_in( array $positions, string $name, array $ranges ): bool {
		if ( ! isset( $positions[ $name ] ) ) {
			return false;
		}
		$list = $positions[ $name ];
		foreach ( $ranges as $range ) {
			// First position at or after the range start.
			$low  = 0;
			$high = count( $list );
			while ( $low < $high ) {
				$mid = ( $low + $high ) >> 1;
				if ( $list[ $mid ] < $range[0] ) {
					$low = $mid + 1;
				} else {
					$high = $mid;
				}
			}
			if ( $low < count( $list ) && $list[ $low ] <= $range[1] ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Add one class's declared properties to the sets an assignment is
	 * checked against: names as written to $exact, and to $loose (lowercase)
	 * every lowercased name no name as written accounts for, which then
	 * matches in any case.
	 *
	 * @param array      $lowercase Tracker property keys, lowercase.
	 * @param array|null $written   Names as written, as keys, or null when unknown.
	 * @param array      $exact     Names as written, as keys (by reference).
	 * @param array      $loose     Lowercased names, as keys (by reference).
	 * @return void
	 */
	private static function collect_declared( array $lowercase, ?array $written, array &$exact, array &$loose ): void {
		$covered = array();
		foreach ( null === $written ? array() : $written as $name => $unused ) {
			$exact[ (string) $name ]                 = true;
			$covered[ strtolower( (string) $name ) ] = true;
		}
		foreach ( $lowercase as $lc => $unused ) {
			if ( ! isset( $covered[ $lc ] ) ) {
				$loose[ $lc ] = true;
			}
		}
	}
}
