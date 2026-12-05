<?php // phpcs:disable WordPress.Files.FileName.InvalidClassFileName, Generic.Files.OneObjectStructurePerFile.MultipleFound -- three small related rules and their shared helper share one file.
/**
 * Parameter signature rules.
 *
 * @package DragonPhpCompatibilityChecker
 */

namespace DragonPhpCompatibilityChecker\Engine\Rules;

use DragonPhpCompatibilityChecker\Engine\Context;
use DragonPhpCompatibilityChecker\Engine\Rule;
use DragonPhpCompatibilityChecker\Engine\Scope_Tracker;

defined( 'ABSPATH' ) || exit;

/**
 * Reports a required parameter declared after an optional one.
 *
 * Calibrated on real PHP: an optional parameter followed by a required one
 * is deprecated from 8.0 when the optional one is untyped or has a non-null
 * default, from 8.1 when it is `?T $a = null`, and from 8.3 when its type
 * is a union with null or mixed. A typed, non-nullable parameter with a null
 * default (`T $a = null`) never counts: PHP 8.0 to 8.3 allowed it and 8.4
 * reports it as an implicit nullable type instead.
 *
 * The detail names the required and the optional parameter, followed by the
 * function when PHP's name for it is known ("$b after $a in K::m()", see
 * Signature_Function_Name).
 */
final class Required_After_Optional_Rule implements Rule {
	/**
	 * Stable rule id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'required_after_optional';
	}

	/**
	 * Registers the signature listener.
	 *
	 * @param Scope_Tracker $tracker Tracker to listen on.
	 * @param Context       $ctx     Reporting context.
	 * @return void
	 */
	public function subscribe( Scope_Tracker $tracker, Context $ctx ): void {
		$names = new Signature_Function_Name( $tracker );
		$tracker->on(
			'function_signature',
			function ( array $d ) use ( $ctx, $names ): void {
				$in      = $names->suffix( $d );
				$last    = null;
				$version = null;
				foreach ( $d['params'] as $param ) {
					if ( ! empty( $param['variadic'] ) ) {
						continue;
					}
					if ( null === $param['default'] ) {
						if ( null !== $last ) {
							$ctx->report( 'required_after_optional', $version, 'deprecated', (int) $param['line'], $param['name'] . ' after ' . $last . $in );
						}
						continue;
					}
					$since = $this->optional_since( $param );
					if ( null === $since ) {
						continue;
					}
					$last = $param['name'];
					if ( null === $version || version_compare( $since, $version, '<' ) ) {
						$version = $since;
					}
				}
			}
		);
	}

	/**
	 * First PHP version that deprecates this optional parameter preceding a
	 * required one, or null when PHP never does.
	 *
	 * @param array $param Parameter record with a default.
	 * @return string|null
	 */
	private function optional_since( array $param ): ?string {
		if ( 'null' !== strtolower( trim( (string) $param['default'] ) ) || null === $param['type'] ) {
			return '8.0';
		}
		if ( ! $param['nullable'] && 'mixed' !== strtolower( trim( $param['type'] ) ) ) {
			return null;
		}
		// The tracker strips the leading '?' from the type, so a nullable flag without null or mixed in the type means '?T'.
		$parts = preg_split( '/[|()]/', strtolower( $param['type'] ) );
		return is_array( $parts ) && ( in_array( 'null', $parts, true ) || in_array( 'mixed', $parts, true ) ) ? '8.3' : '8.1';
	}
}

/**
 * Reports `T $a = null` without an explicit nullable type (8.4). The detail
 * is the parameter, followed by the function when PHP's name for it is known
 * ("$a in K::m()", see Signature_Function_Name).
 */
final class Implicitly_Nullable_Rule implements Rule {
	/**
	 * Stable rule id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'implicitly_nullable';
	}

	/**
	 * Registers the signature listener.
	 *
	 * @param Scope_Tracker $tracker Tracker to listen on.
	 * @param Context       $ctx     Reporting context.
	 * @return void
	 */
	public function subscribe( Scope_Tracker $tracker, Context $ctx ): void {
		$names = new Signature_Function_Name( $tracker );
		$tracker->on(
			'function_signature',
			function ( array $d ) use ( $ctx, $names ): void {
				foreach ( $d['params'] as $param ) {
					$type = $param['type'];
					if ( null === $type || $param['nullable'] || ! empty( $param['variadic'] ) || null === $param['default'] ) {
						continue;
					}
					if ( ! empty( $param['promoted'] ) ) {
						// PHP rejects an implicit nullable promoted property with a fatal error in every 8.x, so it is not a deprecation.
						continue;
					}
					if ( 'null' !== strtolower( trim( $param['default'] ) ) || 'mixed' === strtolower( trim( $type ) ) || false !== strpos( $type, '&' ) ) {
						continue;
					}
					$ctx->report( 'implicitly_nullable', '8.4', 'deprecated', (int) $param['line'], $param['name'] . $names->suffix( $d ) );
				}
			}
		);
	}
}

/**
 * A __debugInfo() method declared to return ?array (or array|null): PHP 8.6
 * deprecates the nullable return type, because null from __debugInfo() is
 * deprecated. PHP prints the deprecation while compiling the class, so no
 * runtime guard applies. Methods of anonymous classes are left out (PHP
 * names those after the file).
 */
final class Debuginfo_Nullable_Rule implements Rule {
	/**
	 * Stable rule id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'debuginfo_nullable';
	}

	/**
	 * Registers the signature listener.
	 *
	 * @param Scope_Tracker $tracker Tracker to listen on.
	 * @param Context       $ctx     Reporting context.
	 * @return void
	 */
	public function subscribe( Scope_Tracker $tracker, Context $ctx ): void {
		// The namespace as written: PHP names the class with it.
		$ns = '';
		$tracker->on(
			'namespace',
			static function ( array $d ) use ( &$ns ): void {
				$ns = isset( $d['text'] ) ? ltrim( (string) $d['text'], '\\' ) : '';
			}
		);
		$tracker->on(
			'function_signature',
			function ( array $d ) use ( $tracker, $ctx, &$ns ): void {
				if ( ! $d['is_method'] || null === $d['name'] || '__debuginfo' !== strtolower( $d['name'] ) || null === $d['return_type'] ) {
					return;
				}
				$type = strtolower( (string) preg_replace( '/\s+/', '', $d['return_type'] ) );
				if ( ! in_array( $type, array( '?array', 'array|null', 'null|array' ), true ) ) {
					return;
				}
				$class = $tracker->current_class();
				if ( null === $class || 'anonymous' === $class['kind'] ) {
					return;
				}
				$ctx->report( 'debuginfo_nullable', '8.6', 'deprecated', (int) $d['line'], ( '' === $ns ? '' : $ns . '\\' ) . $class['name'] . '::' . $d['name'] );
			}
		);
	}
}

/**
 * The function as PHP 8.4 and later name it at the start of a signature
 * deprecation ("K::m(): Implicitly marking parameter ..."), for the finding
 * detail. Calibrated on php:8.4-cli and php:8.5-cli: a function or a method
 * of a named class, interface, trait or enumeration is named with its namespace and
 * declared case; a method of an anonymous class without a parent is named
 * "class@anonymous" without the method; a top-level closure or arrow function
 * is "{closure:<file>:<line>}", given as "{closure}" like the file paths the
 * messages leave out. A closure inside a function or class
 * ("{closure:K::m():12}") and a method of an anonymous class with a parent
 * ("Parent@anonymous", whose declared case the tracker does not keep) are
 * left out.
 */
final class Signature_Function_Name {
	/**
	 * Tracker the signatures come from.
	 *
	 * @var Scope_Tracker
	 */
	private $tracker;

	/**
	 * Current namespace as declared, '' for the global namespace.
	 *
	 * @var string
	 */
	private $namespace = '';

	/**
	 * Follows the namespace declarations of the tracker's file.
	 *
	 * @param Scope_Tracker $tracker Tracker to listen on.
	 */
	public function __construct( Scope_Tracker $tracker ) {
		$this->tracker = $tracker;
		$tracker->on(
			'namespace',
			function ( array $d ): void {
				$this->namespace = trim( (string) $d['text'], '\\' );
			}
		);
	}

	/**
	 * " in <name>()" for a function_signature event, or '' when PHP's name for it is not known.
	 *
	 * @param array $d function_signature data.
	 * @return string
	 */
	public function suffix( array $d ): string {
		$prefix = '' === $this->namespace ? '' : $this->namespace . '\\';
		$class  = $this->tracker->current_class();
		if ( null === $d['name'] ) {
			return null === $class && null === $this->tracker->current_function() ? ' in {closure}()' : '';
		}
		if ( ! $d['is_method'] ) {
			return ' in ' . $prefix . $d['name'] . '()';
		}
		if ( null === $class ) {
			return '';
		}
		if ( 'anonymous' === $class['kind'] ) {
			return null === $class['parent'] ? ' in class@anonymous()' : '';
		}
		return ' in ' . $prefix . $class['name'] . '::' . $d['name'] . '()';
	}
}
