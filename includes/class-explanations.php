<?php
/**
 * Plain-English explanations for findings.
 *
 * @package DragonPhpCompatibilityChecker
 */

namespace DragonPhpCompatibilityChecker;

use DragonPhpCompatibilityChecker\Engine\Php_Messages;
use DragonPhpCompatibilityChecker\Engine\Rule_Tables;

defined( 'ABSPATH' ) || exit;

/**
 * Title, explanation, PHP's own message, fix hint and manual link for a finding.
 */
final class Explanations {
	/**
	 * Rules whose findings stop the code from running (the rest are deprecations).
	 *
	 * @var string[]
	 */
	const BREAKING = array(
		'arity_break',
		'autoload_function',
		'globals_write',
		'nested_ternary',
		'parent_without_parent',
		'php4_constructor',
		'php_errormsg',
		'removed_cast',
		'removed_function',
		'reserved_name',
		'static_call_nonstatic',
		'string_curly_offset',
	);

	/**
	 * Everything the report shows for one finding.
	 *
	 * @param string $rule        Finding id.
	 * @param string $detail      Finding detail (a function name, a property, a code excerpt).
	 * @param string $php_version PHP version the finding applies from, for example 8.2.
	 * @param string $target      PHP version the scan checked against: the message is the one PHP
	 *                            on that version prints. '' or a version below $php_version means
	 *                            the version the finding applies from.
	 * @return array{title:string,explanation:string,message:string,fix:string,url:string}
	 */
	public static function describe( string $rule, string $detail, string $php_version, string $target = '' ): array {
		$version = preg_match( '/^\d+\.\d+$/', $php_version ) ? $php_version : '8.0';
		$on      = preg_match( '/^\d+\.\d+$/', $target ) && version_compare( $target, $version, '>' ) ? $target : $version;
		$message = self::php_message( $rule, $detail, $on );
		if ( null === $message ) {
			$message = 'php4_constructor' === $rule
				? __( 'PHP prints no message for this change: the method simply stops running when the object is created.', 'dragon-upgrade-breakage-forecast-for-php' )
				: __( 'PHP\'s exact wording for this case was not reproduced in our tests, so it is not shown here.', 'dragon-upgrade-breakage-forecast-for-php' );
		}
		return array(
			'title'       => self::rule_title( $rule ),
			'explanation' => self::explanation( $rule, $version ),
			'message'     => $message,
			'fix'         => self::fix( $rule, $detail ),
			'url'         => self::url( $rule, $detail, $version ),
		);
	}

	/**
	 * Short title for a rule.
	 *
	 * @param string $rule Finding id.
	 * @return string
	 */
	public static function rule_title( string $rule ): string {
		switch ( $rule ) {
			case 'arity_break':
				return __( 'Call with too few arguments', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'arity_deprecated':
				return __( 'Deprecated way of calling a function', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'autoload_function':
				return __( '__autoload() function', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'backtick_operator':
				return __( 'Backtick shell operator', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'case_semicolon':
				return __( 'Semicolon after a case label', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'deprecated_constant':
				return __( 'Deprecated constant', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'deprecated_function':
				return __( 'Deprecated function', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'dollar_brace_interpolation':
				return __( '${var} inside a string', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'dynamic_property':
				return __( 'Dynamic property', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'globals_write':
				return __( 'Write to the whole $GLOBALS array', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'http_response_header':
				return __( '$http_response_header variable', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'implicitly_nullable':
				return __( 'Implicitly nullable parameter', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'nested_ternary':
				return __( 'Nested ternary without parentheses', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'noncanonical_cast':
				return __( 'Long cast name', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'null_array_offset':
				return __( 'Null used as an array key', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'parent_without_parent':
				return __( '"parent" in a class without a parent', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'php4_constructor':
				return __( 'PHP 4 style constructor', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'php_errormsg':
				return __( 'Removed predefined variable', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'relative_callable_string':
				return __( 'self, parent or static in a callable', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'removed_cast':
				return __( 'Removed cast', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'removed_function':
				return __( 'Removed function', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'required_after_optional':
				return __( 'Optional parameter before a required one', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'reserved_name':
				return __( 'Reserved name', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'return_type_will_change':
				return __( 'Missing return type on a method of a built-in interface or class', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'serializable_without_magic':
				return __( 'Serializable without __serialize()', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'static_call_nonstatic':
				return __( 'Static call to a non-static method', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'string_curly_offset':
				return __( 'Curly brace string offset', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'trigger_error_user_error':
				return __( 'E_USER_ERROR passed to trigger_error()', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'underscore_class':
				return __( 'Class named "_"', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'finally_return':
				return __( 'return inside a finally block', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'constructor_return':
				return __( 'Constructor or destructor that returns a value', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'deprecated_name':
				return __( 'Name PHP now reserves', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'debuginfo_nullable':
				return __( '__debugInfo() declared to return null', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'is_a_string':
				return __( 'is_a() with a class name string', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'session_handler_methods':
				return __( 'Session handler without create_sid() or validateId()', 'dragon-upgrade-breakage-forecast-for-php' );
		}
		return __( 'PHP compatibility issue', 'dragon-upgrade-breakage-forecast-for-php' );
	}

	/**
	 * Which stored PHP message applies to a finding, and the values for its
	 * placeholders. Pure: tests/proofs/write-messages.php uses it to build the
	 * message templates from the proof runs.
	 *
	 * @param string $rule   Finding id.
	 * @param string $detail Finding detail.
	 * @param string $target PHP version whose wording the values are for
	 *                       (a tentative return declaration changed between
	 *                       versions); empty for PHP 8.1's.
	 * @return array{0:string,1:string[]} Variant key ('' for the rule default) and placeholder values.
	 */
	public static function message_parts( string $rule, string $detail, string $target = '' ): array {
		$lc = strtolower( trim( $detail ) );
		switch ( $rule ) {
			case 'removed_function':
			case 'deprecated_function':
			case 'arity_break':
			case 'arity_deprecated':
				return array( $lc, array( $lc ) );
			case 'deprecated_constant':
				return array( $lc, array( strtoupper( trim( $detail ) ) ) );
			case 'implicitly_nullable':
				// "$a in K::m()": PHP 8.4+ starts the message with the function.
				if ( preg_match( '/^(\S+) in (\S+)\(\)$/D', trim( $detail ), $m ) ) {
					return array( '', array( $m[1], $m[2] ) );
				}
				return array( '', array( $detail ) );
			case 'dynamic_property':
			case 'serializable_without_magic':
			case 'static_call_nonstatic':
				return array( '', array( $detail ) );
			case 'globals_write':
			case 'null_array_offset':
				// A by-reference or key-taking call names its function; the other forms are fixed text.
				if ( preg_match( '/^([A-Za-z_][A-Za-z0-9_]*)\s*\(/', $detail, $m ) ) {
					return array( 'call', array( strtolower( $m[1] ) ) );
				}
				return array( '', array() );
			case 'noncanonical_cast':
			case 'removed_cast':
				return array( (string) preg_replace( '/[\s()]+/', '', $lc ), array() );
			case 'php_errormsg':
				return array( ltrim( $lc, '$' ), array() );
			case 'relative_callable_string':
				$colon = strpos( $lc, '::' );
				return array( '', array( false === $colon ? $lc : substr( $lc, 0, $colon ) ) );
			case 'required_after_optional':
				// "$b after $a in K::m()": PHP 8.4+ starts the message with the function.
				if ( preg_match( '/^(\S+) after (\S+)(?: in (\S+)\(\))?$/D', trim( $detail ), $m ) ) {
					return array( '', array_slice( $m, 1 ) );
				}
				return array( '', array( $detail, '' ) );
			case 'reserved_name':
				$parts = explode( ' ', trim( $detail ), 2 );
				$name  = 2 === count( $parts ) ? $parts[1] : $parts[0];
				if ( 'match' === strtolower( $name ) ) {
					return array( 'function' === strtolower( $parts[0] ) ? 'match_function' : 'match_class', array() );
				}
				// PHP 8.4+ names the kind: "as a trait name", "as an interface name".
				return array( 2 === count( $parts ) ? strtolower( $parts[0] ) : '', array( $name ) );
			case 'return_type_will_change':
				// A method of an internal parent class: PHP names that parent method with its declaration.
				if ( preg_match( '/^(\S+) overrides ([A-Za-z_][A-Za-z0-9_]*::[A-Za-z_][A-Za-z0-9_]*)$/D', trim( $detail ), $m ) ) {
					$declarations = Rule_Tables::tentative_return_declarations_for( $target );
					$key          = strtolower( $m[2] );
					return array( 'extends', isset( $declarations[ $key ] ) ? array( $m[1], $declarations[ $key ] ) : array( $m[1] ) );
				}
				$colon = strrpos( $lc, '::' );
				return array( false === $colon ? $lc : substr( $lc, $colon + 2 ), array( $detail ) );
			case 'nested_ternary':
				return array( self::ternary_shape( $detail ), array() );
			case 'is_a_string':
				return array( $lc, array( $lc ) );
			case 'constructor_return':
				// The detail names the method, then the return statement or the word yield.
				if ( preg_match( '/::__(construct|destruct): (.*)$/Dis', $detail, $m ) ) {
					return array( strtolower( $m[1] ) . ( 'yield' === $m[2] ? '_generator' : '' ), array() );
				}
				return array( '', array() );
			case 'debuginfo_nullable':
			case 'session_handler_methods':
				// "Ns\K::__debugInfo", "Ns\K::create_sid": PHP names the class.
				$colon = strrpos( trim( $detail ), '::' );
				if ( false === $colon ) {
					return array( '', array( $detail ) );
				}
				return array( 'session_handler_methods' === $rule ? strtolower( substr( trim( $detail ), $colon + 2 ) ) : '', array( substr( trim( $detail ), 0, $colon ) ) );
			case 'deprecated_name':
				return self::deprecated_name_parts( trim( $detail ) );
		}
		return array( '', array() );
	}

	/**
	 * Message variant and placeholder values of a deprecated_name finding.
	 * PHP prints a declared class, constant and alias name in lowercase, a
	 * function and an imported name as written.
	 *
	 * @param string $detail Finding detail, as Deprecated_Name_Rule writes it.
	 * @return array{0:string,1:string[]}
	 */
	private static function deprecated_name_parts( string $detail ): array {
		if ( preg_match( '/^(const|case) namespace in (class|interface|trait|enum) /', $detail, $m ) ) {
			return array( 'namespace_' . $m[2], array() );
		}
		if ( preg_match( "/^(define|class_alias)\\( '(.*)' \\)$/Ds", $detail, $m ) ) {
			$pos   = strrpos( $m[2], '\\' );
			$short = strtolower( false === $pos ? $m[2] : substr( $m[2], $pos + 1 ) );
			return array( 'define' === $m[1] ? 'const' : 'class_alias', array( $short ) );
		}
		if ( preg_match( '/^use (function|const) (\S+)$/D', $detail, $m ) ) {
			return array( 'use_' . $m[1], array( $m[2] ) );
		}
		if ( preg_match( '/^use (\S+)$/D', $detail, $m ) ) {
			return array( 'use', array( $m[1] ) );
		}
		if ( preg_match( '/^(class|interface|trait|enum|const) (\S+)$/D', $detail, $m ) ) {
			return array( $m[1], array( strtolower( $m[2] ) ) );
		}
		if ( preg_match( '/^function (\S+)$/D', $detail, $m ) ) {
			return array( 'function', array( $m[1] ) );
		}
		return array( '', array() );
	}

	/**
	 * PHP's own message for a finding, with the detail filled in.
	 *
	 * @param string $rule   Finding id.
	 * @param string $detail Finding detail.
	 * @param string $target PHP version whose wording is wanted.
	 * @return string|null Null when no proof run captured PHP's wording.
	 */
	private static function php_message( string $rule, string $detail, string $target ): ?string {
		list( $variant, $args ) = self::message_parts( $rule, $detail, $target );
		$template               = Php_Messages::for_rule( $rule, $variant, $target );
		if ( null === $template ) {
			return null;
		}
		$needed = 0;
		if ( preg_match_all( '/%(\d+)\$s/', $template, $m ) ) {
			$needed = max( array_map( 'intval', $m[1] ) );
		}
		if ( $needed > count( $args ) ) {
			return null;
		}
		return vsprintf( $template, $args );
	}

	/**
	 * Which unparenthesized form a nested ternary takes: full_short for
	 * `a ? b : c ?: d`, short_full for `a ?: b ? c : d`, '' for two full ternaries.
	 *
	 * @param string $code Code excerpt.
	 * @return string
	 */
	private static function ternary_shape( string $code ): string {
		$shapes = array();
		$len    = strlen( $code );
		for ( $i = 0; $i < $len; $i++ ) {
			if ( '?' !== $code[ $i ] || ( $i + 1 < $len && ( '?' === $code[ $i + 1 ] || '-' === $code[ $i + 1 ] ) ) || ( $i > 0 && '?' === $code[ $i - 1 ] ) ) {
				continue;
			}
			$rest     = ltrim( substr( $code, $i + 1 ) );
			$shapes[] = '' !== $rest && ':' === $rest[0] ? 'short' : 'full';
			if ( 2 === count( $shapes ) ) {
				break;
			}
		}
		if ( array( 'full', 'short' ) === $shapes ) {
			return 'full_short';
		}
		if ( array( 'short', 'full' ) === $shapes ) {
			return 'short_full';
		}
		return '';
	}

	/**
	 * One-paragraph explanation for a site owner.
	 *
	 * @param string $rule    Finding id.
	 * @param string $version PHP version.
	 * @return string
	 */
	private static function explanation( string $rule, string $version ): string {
		switch ( $rule ) {
			case 'removed_function':
				/* translators: %s: PHP version, for example 8.0. */
				$text = __( 'This function was removed in PHP %s. When the code calls it, PHP stops with a fatal error ("Call to undefined function") and the page or request that ran it fails. It only happens when that line actually runs, so a feature can look fine until someone uses it.', 'dragon-upgrade-breakage-forecast-for-php' );
				break;
			case 'deprecated_function':
				/* translators: %s: PHP version, for example 8.1. */
				$text = __( 'PHP %s marked this function as deprecated. It still works, but every call writes a "Deprecated" notice to the error log, and a future PHP version is expected to remove it, at which point the call becomes a fatal error.', 'dragon-upgrade-breakage-forecast-for-php' );
				break;
			case 'deprecated_constant':
				/* translators: %s: PHP version, for example 8.4. */
				$text = __( 'PHP %s marked this constant as deprecated. The code keeps working, but each use writes a "Deprecated" notice to the error log, and the constant is expected to disappear in a later PHP version.', 'dragon-upgrade-breakage-forecast-for-php' );
				break;
			case 'arity_break':
				/* translators: %s: PHP version, for example 8.0. */
				$text = __( 'Since PHP %s this function needs more arguments than the code passes. Older PHP versions only wrote a "Deprecated" notice; now the call throws an ArgumentCountError, which stops the request with a fatal error unless the code catches it.', 'dragon-upgrade-breakage-forecast-for-php' );
				break;
			case 'arity_deprecated':
				/* translators: %s: PHP version, for example 8.4. */
				$text = __( 'Since PHP %s, calling this function with this number of arguments is deprecated. It still works, but each call writes a "Deprecated" notice to the error log, and the behaviour is expected to change or stop in a later version.', 'dragon-upgrade-breakage-forecast-for-php' );
				break;
			case 'autoload_function':
				/* translators: %s: PHP version, for example 8.0. */
				$text = __( 'A function named __autoload() is no longer allowed from PHP %s. PHP refuses to compile the file, so everything that loads it fails with a fatal error, even if the function is never called.', 'dragon-upgrade-breakage-forecast-for-php' );
				break;
			case 'backtick_operator':
				/* translators: %s: PHP version, for example 8.5. */
				$text = __( 'Text between backticks runs a shell command. PHP %s deprecates this syntax: the file still works, but PHP writes a "Deprecated" notice when it compiles the file, and the syntax is expected to be removed.', 'dragon-upgrade-breakage-forecast-for-php' );
				break;
			case 'case_semicolon':
				/* translators: %s: PHP version, for example 8.5. */
				$text = __( 'A case or default label in a switch ends with a semicolon instead of a colon. PHP accepted both, but PHP %s deprecates the semicolon form and writes a "Deprecated" notice when it compiles the file.', 'dragon-upgrade-breakage-forecast-for-php' );
				break;
			case 'dollar_brace_interpolation':
				/* translators: %s: PHP version, for example 8.2. */
				$text = __( 'The string uses the ${var} form to insert a variable. PHP %s deprecates it in favour of {$var}: the string still works, but PHP writes a "Deprecated" notice when it compiles the file.', 'dragon-upgrade-breakage-forecast-for-php' );
				break;
			case 'dynamic_property':
				/* translators: %s: PHP version, for example 8.2. */
				$text = __( 'The code stores a value in an object property that the class never declares. From PHP %s each time that happens PHP writes a "Deprecated" notice to the error log. It still works today, but PHP plans to turn it into an error.', 'dragon-upgrade-breakage-forecast-for-php' );
				break;
			case 'globals_write':
				/* translators: %s: PHP version, for example 8.1. */
				$text = __( 'From PHP %s the $GLOBALS array is read-only as a whole: only single entries such as $GLOBALS[\'name\'] can be changed. Replacing it or passing it by reference stops the code with a fatal error.', 'dragon-upgrade-breakage-forecast-for-php' );
				break;
			case 'http_response_header':
				/* translators: %s: PHP version, for example 8.5. */
				$text = __( 'PHP fills a local $http_response_header variable after an HTTP request made with functions such as file_get_contents(). PHP %s deprecates reading it and writes a "Deprecated" notice when it compiles the file.', 'dragon-upgrade-breakage-forecast-for-php' );
				break;
			case 'implicitly_nullable':
				/* translators: %s: PHP version, for example 8.4. */
				$text = __( 'A typed parameter has a default of null without saying the type may be null. PHP %s deprecates this shortcut: the code still works, but PHP writes a "Deprecated" notice when it compiles the file.', 'dragon-upgrade-breakage-forecast-for-php' );
				break;
			case 'nested_ternary':
				/* translators: %s: PHP version, for example 8.0. */
				$text = __( 'Two ternary operators (a ? b : c) are chained without parentheses, which PHP evaluated in a surprising order. From PHP %s this is a fatal error when the file is compiled, so nothing in the file runs.', 'dragon-upgrade-breakage-forecast-for-php' );
				break;
			case 'noncanonical_cast':
				/* translators: %s: PHP version, for example 8.5. */
				$text = __( 'The code uses a long cast name such as (integer), (boolean), (double) or (binary). PHP %s deprecates these in favour of the short names; the cast still works, but PHP writes a "Deprecated" notice when it compiles the file.', 'dragon-upgrade-breakage-forecast-for-php' );
				break;
			case 'null_array_offset':
				/* translators: %s: PHP version, for example 8.5. */
				$text = __( 'The code uses null as an array key. PHP silently turned it into an empty string; PHP %s deprecates this and writes a "Deprecated" notice each time it happens.', 'dragon-upgrade-breakage-forecast-for-php' );
				break;
			case 'parent_without_parent':
				/* translators: %s: PHP version, for example 8.0. */
				$text = __( 'The class refers to parent:: but does not extend another class. From PHP %s this is a fatal error when the file is compiled, so nothing in the file runs.', 'dragon-upgrade-breakage-forecast-for-php' );
				break;
			case 'php4_constructor':
				/* translators: %s: PHP version, for example 8.0. */
				$text = __( 'The class has a method with the same name as the class, which old PHP treated as its constructor. From PHP %s that method is no longer called when the object is created, so the object is not set up and the code fails later in ways that are hard to trace.', 'dragon-upgrade-breakage-forecast-for-php' );
				break;
			case 'php_errormsg':
				/* translators: %s: PHP version, for example 8.0. */
				$text = __( 'The code reads a variable that PHP used to fill in automatically and stopped filling in from PHP %s. The variable is now undefined: PHP logs an "Undefined variable" message (a warning from PHP 8.0, a notice before) and the code gets null instead of the value it expects.', 'dragon-upgrade-breakage-forecast-for-php' );
				break;
			case 'relative_callable_string':
				/* translators: %s: PHP version, for example 8.2. */
				$text = __( 'A callback is written as a string or array that starts with self, parent or static, such as "self::method". PHP %s deprecates these forms: they still work, but each use writes a "Deprecated" notice to the error log.', 'dragon-upgrade-breakage-forecast-for-php' );
				break;
			case 'removed_cast':
				/* translators: %s: PHP version, for example 8.0. */
				$text = __( 'The code uses the (real) or (unset) cast, which PHP %s removed. PHP refuses to compile the file, so everything that loads it fails with a fatal error.', 'dragon-upgrade-breakage-forecast-for-php' );
				break;
			case 'required_after_optional':
				/* translators: %s: PHP version, for example 8.0. */
				$text = __( 'A parameter with a default value comes before a parameter without one, so the default can never be used. From PHP %s PHP writes a "Deprecated" notice when it compiles the file. The code still runs.', 'dragon-upgrade-breakage-forecast-for-php' );
				break;
			case 'reserved_name':
				/* translators: %s: PHP version, for example 8.0. */
				$text = __( 'A class, interface, trait or function uses a name that PHP %s reserved for the language itself. PHP refuses to compile the file, so everything that loads it fails with a fatal error.', 'dragon-upgrade-breakage-forecast-for-php' );
				break;
			case 'return_type_will_change':
				/* translators: %s: PHP version, for example 8.1. */
				$text = __( 'The class implements a built-in PHP interface (such as ArrayAccess, Countable or Iterator) or extends a built-in PHP class (such as FilterIterator or ArrayObject), but the method does not declare the return type PHP %s added to the method it overrides. The code still works, but PHP writes a "Deprecated" notice when it loads the class.', 'dragon-upgrade-breakage-forecast-for-php' );
				break;
			case 'serializable_without_magic':
				/* translators: %s: PHP version, for example 8.1. */
				$text = __( 'The class implements the Serializable interface without the newer __serialize() and __unserialize() methods. From PHP %s PHP writes a "Deprecated" notice when it loads the class. Serialization still works.', 'dragon-upgrade-breakage-forecast-for-php' );
				break;
			case 'static_call_nonstatic':
				/* translators: %s: PHP version, for example 8.0. */
				$text = __( 'A method that is not static is called statically, as Class::method(). PHP 7 only wrote a "Deprecated" notice; from PHP %s the call throws an Error that stops the request with a fatal error.', 'dragon-upgrade-breakage-forecast-for-php' );
				break;
			case 'string_curly_offset':
				/* translators: %s: PHP version, for example 8.0. */
				$text = __( 'The code reads a character or element with curly braces, as $str{0}. PHP %s no longer accepts this syntax and refuses to compile the file, so everything that loads it fails with a fatal error.', 'dragon-upgrade-breakage-forecast-for-php' );
				break;
			case 'trigger_error_user_error':
				/* translators: %s: PHP version, for example 8.4. */
				$text = __( 'The code stops the request by passing E_USER_ERROR to trigger_error(). PHP %s deprecates this: it still stops the request, but PHP also writes a "Deprecated" notice.', 'dragon-upgrade-breakage-forecast-for-php' );
				break;
			case 'underscore_class':
				/* translators: %s: PHP version, for example 8.4. */
				$text = __( 'A class is named "_". PHP %s deprecates this name, which PHP plans to use for its own syntax, and writes a "Deprecated" notice when it compiles the file.', 'dragon-upgrade-breakage-forecast-for-php' );
				break;
			case 'finally_return':
				/* translators: %s: PHP version, for example 8.6. */
				$text = __( 'A return statement inside a finally block throws away the result or the exception of the try block. PHP %s deprecates it and writes a "Deprecated" notice when it compiles the file, each time the file is loaded; a later version is expected to refuse it.', 'dragon-upgrade-breakage-forecast-for-php' );
				break;
			case 'constructor_return':
				/* translators: %s: PHP version, for example 8.6. */
				$text = __( 'A constructor or destructor returns a value, or contains yield, which makes it a generator. PHP always ignored the value. PHP %s deprecates both and writes a "Deprecated" notice when it compiles the file; a later version is expected to refuse them.', 'dragon-upgrade-breakage-forecast-for-php' );
				break;
			case 'deprecated_name':
				/* translators: %s: PHP version, for example 8.6. */
				$text = __( 'PHP %s reserves this name for its own syntax: "let" and "is" as the name of a class, function, constant or imported name, "_" as a constant or imported name, "readonly" as a function name and "namespace" as a class constant. The code still works, but PHP writes a "Deprecated" notice, and a later version is expected to refuse the name.', 'dragon-upgrade-breakage-forecast-for-php' );
				break;
			case 'debuginfo_nullable':
				/* translators: %s: PHP version, for example 8.6. */
				$text = __( 'The __debugInfo() method is declared to return null as well as an array. PHP %s deprecates returning null from it and writes a "Deprecated" notice when it compiles the class.', 'dragon-upgrade-breakage-forecast-for-php' );
				break;
			case 'is_a_string':
				/* translators: %s: PHP version, for example 8.6. */
				$text = __( 'The code passes a class name string to is_a() or is_subclass_of() without allowing strings, so the call can only return false and the check probably never worked. PHP %s deprecates the call, and each call writes a "Deprecated" notice.', 'dragon-upgrade-breakage-forecast-for-php' );
				break;
			case 'session_handler_methods':
				/* translators: %s: PHP version, for example 8.6. */
				$text = __( 'A session handler class lacks create_sid() or validateId(), which PHP 9.0 is expected to require. From PHP %s, PHP writes a warning to the error log each time the class is declared; sessions keep working.', 'dragon-upgrade-breakage-forecast-for-php' );
				break;
			default:
				/* translators: %s: PHP version, for example 8.0. */
				$text = __( 'This code behaves differently from PHP %s. See the PHP manual for details.', 'dragon-upgrade-breakage-forecast-for-php' );
		}
		return sprintf( $text, $version );
	}

	/**
	 * Fix hint. Table rules take theirs from Rule_Tables, translated through table_fix().
	 *
	 * @param string $rule   Finding id.
	 * @param string $detail Finding detail.
	 * @return string
	 */
	private static function fix( string $rule, string $detail ): string {
		$name  = strtolower( trim( $detail ) );
		$entry = null;
		if ( 'removed_function' === $rule ) {
			$entry = self::table_entry( Rule_Tables::removed_functions(), Rule_Tables::removed_function_prefixes(), $name );
		} elseif ( 'deprecated_function' === $rule ) {
			$entry = self::table_entry( Rule_Tables::deprecated_functions(), array(), $name );
		} elseif ( 'deprecated_constant' === $rule && false !== strpos( $name, '::' ) ) {
			$entry = self::class_constant_entry( $detail );
		} elseif ( 'deprecated_constant' === $rule ) {
			$entry = self::table_entry( Rule_Tables::deprecated_constants(), Rule_Tables::deprecated_constant_prefixes(), $name );
		}
		if ( null !== $entry && isset( $entry['fix'] ) && '' !== $entry['fix'] ) {
			$text = self::table_fix( $entry['fix'] );
			return null === $text ? $entry['fix'] : $text;
		}
		if ( 'arity_break' === $rule || 'arity_deprecated' === $rule ) {
			return self::arity_fix( $name );
		}
		switch ( $rule ) {
			case 'removed_function':
				return __( 'Replace the call with the alternative listed in the PHP manual, or remove it.', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'deprecated_function':
			case 'deprecated_constant':
				return __( 'Replace it with the alternative listed in the PHP manual.', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'autoload_function':
				return __( 'Rename the function and register it with spl_autoload_register().', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'backtick_operator':
				return __( 'Replace the backticks with a call to shell_exec(), or avoid running shell commands at all.', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'case_semicolon':
				return __( 'Replace the semicolon after the case or default label with a colon.', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'dollar_brace_interpolation':
				return __( 'Write {$var} instead of ${var} inside the string.', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'dynamic_property':
				return __( 'Declare the property in the class, or add the #[\AllowDynamicProperties] attribute to the class.', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'globals_write':
				return __( 'Change single entries, as $GLOBALS[\'name\'] = $value, or copy $GLOBALS into a local array and work on the copy.', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'http_response_header':
				return __( 'Call http_get_last_response_headers() after the request instead of reading the variable.', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'implicitly_nullable':
				return __( 'Make the type nullable on purpose: write ?Type $param = null.', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'nested_ternary':
				return __( 'Add parentheses to show which ternary runs first, or rewrite it as an if statement.', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'noncanonical_cast':
				return __( 'Use the short cast name: (int), (bool), (float) or (string).', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'null_array_offset':
				return __( 'Use an empty string as the key, or check for null before using the value as a key.', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'parent_without_parent':
				return __( 'Remove the parent:: call, or make the class extend the class it meant to call.', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'php4_constructor':
				return __( 'Rename the method to __construct(), or add a __construct() method that calls it.', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'php_errormsg':
				return __( 'Use error_get_last() for the last error message, or file_get_contents( \'php://input\' ) for the raw request body.', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'relative_callable_string':
				return __( 'Use the class name instead, for example array( self::class, \'method\' ), or a closure.', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'removed_cast':
				return __( 'Replace (real) with (float), and (unset) $value with null.', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'required_after_optional':
				return __( 'Remove the default value from the earlier parameter, or move the parameters with defaults to the end.', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'reserved_name':
				return __( 'Rename the class, interface, trait or function, and update the code that uses it.', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'return_type_will_change':
				return __( 'Add the return type the interface declares, or add the #[\ReturnTypeWillChange] attribute while the code must still run on PHP 8.0 or older.', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'serializable_without_magic':
				return __( 'Add __serialize() and __unserialize() methods next to serialize() and unserialize().', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'static_call_nonstatic':
				return __( 'Create an object and call the method on it, or declare the method static if it does not use $this.', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'string_curly_offset':
				return __( 'Use square brackets: write $str[0] instead of $str{0}.', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'trigger_error_user_error':
				return __( 'Throw an exception, or call exit() with a message, instead of passing E_USER_ERROR.', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'underscore_class':
				return __( 'Rename the class and update the code that uses it.', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'finally_return':
				return __( 'Move the return after the try statement, or store the value in a variable inside finally and return it after the try statement.', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'constructor_return':
				return __( 'Drop the value from the return statement, or move the code with yield into a separate method.', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'deprecated_name':
				return __( 'Rename the class, function, constant or alias, and update the code that uses it.', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'debuginfo_nullable':
				return __( 'Declare the return type as array and return an empty array instead of null.', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'is_a_string':
				return __( 'Pass true as the third argument when the first one is a class name, as is_a( $class, Parent::class, true ).', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'session_handler_methods':
				return __( 'Add create_sid() and validateId() methods to the class, or extend SessionHandler, which has both.', 'dragon-upgrade-breakage-forecast-for-php' );
		}
		return __( 'See the PHP manual page linked below for the replacement.', 'dragon-upgrade-breakage-forecast-for-php' );
	}

	/**
	 * Translation of a Rule_Tables fix hint. Rule_Tables stays the data source
	 * and holds English; every hint it contains has a case here
	 * (ExplanationsTest checks), so the text shown is translatable.
	 *
	 * @param string $hint Hint from Rule_Tables.
	 * @return string|null Null for a hint with no case.
	 */
	private static function table_fix( string $hint ): ?string {
		switch ( $hint ) {
			case 'Delete it; E_STRICT errors are no longer raised':
				return __( 'Delete it; E_STRICT errors are no longer raised', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use Pdo\Mysql::ATTR_COMPRESS':
				return __( 'Use Pdo\Mysql::ATTR_COMPRESS', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use Pdo\Mysql::ATTR_DIRECT_QUERY':
				return __( 'Use Pdo\Mysql::ATTR_DIRECT_QUERY', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use Pdo\Mysql::ATTR_FOUND_ROWS':
				return __( 'Use Pdo\Mysql::ATTR_FOUND_ROWS', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use Pdo\Mysql::ATTR_IGNORE_SPACE':
				return __( 'Use Pdo\Mysql::ATTR_IGNORE_SPACE', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use Pdo\Mysql::ATTR_INIT_COMMAND':
				return __( 'Use Pdo\Mysql::ATTR_INIT_COMMAND', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use Pdo\Mysql::ATTR_LOCAL_INFILE':
				return __( 'Use Pdo\Mysql::ATTR_LOCAL_INFILE', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use Pdo\Mysql::ATTR_LOCAL_INFILE_DIRECTORY':
				return __( 'Use Pdo\Mysql::ATTR_LOCAL_INFILE_DIRECTORY', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use Pdo\Mysql::ATTR_MULTI_STATEMENTS':
				return __( 'Use Pdo\Mysql::ATTR_MULTI_STATEMENTS', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use Pdo\Mysql::ATTR_SERVER_PUBLIC_KEY':
				return __( 'Use Pdo\Mysql::ATTR_SERVER_PUBLIC_KEY', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use Pdo\Mysql::ATTR_SSL_CA':
				return __( 'Use Pdo\Mysql::ATTR_SSL_CA', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use Pdo\Mysql::ATTR_SSL_CAPATH':
				return __( 'Use Pdo\Mysql::ATTR_SSL_CAPATH', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use Pdo\Mysql::ATTR_SSL_CERT':
				return __( 'Use Pdo\Mysql::ATTR_SSL_CERT', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use Pdo\Mysql::ATTR_SSL_CIPHER':
				return __( 'Use Pdo\Mysql::ATTR_SSL_CIPHER', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use Pdo\Mysql::ATTR_SSL_KEY':
				return __( 'Use Pdo\Mysql::ATTR_SSL_KEY', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use Pdo\Mysql::ATTR_SSL_VERIFY_SERVER_CERT':
				return __( 'Use Pdo\Mysql::ATTR_SSL_VERIFY_SERVER_CERT', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use Pdo\Mysql::ATTR_USE_BUFFERED_QUERY':
				return __( 'Use Pdo\Mysql::ATTR_USE_BUFFERED_QUERY', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use Pdo\Pgsql::ATTR_DISABLE_PREPARES':
				return __( 'Use Pdo\Pgsql::ATTR_DISABLE_PREPARES', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use Pdo\Sqlite::ATTR_EXTENDED_RESULT_CODES':
				return __( 'Use Pdo\Sqlite::ATTR_EXTENDED_RESULT_CODES', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use Pdo\Sqlite::ATTR_OPEN_FLAGS':
				return __( 'Use Pdo\Sqlite::ATTR_OPEN_FLAGS', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use Pdo\Sqlite::ATTR_READONLY_STATEMENT':
				return __( 'Use Pdo\Sqlite::ATTR_READONLY_STATEMENT', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use Pdo\Sqlite::DETERMINISTIC':
				return __( 'Use Pdo\Sqlite::DETERMINISTIC', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use Pdo\Sqlite::OPEN_CREATE':
				return __( 'Use Pdo\Sqlite::OPEN_CREATE', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use Pdo\Sqlite::OPEN_READONLY':
				return __( 'Use Pdo\Sqlite::OPEN_READONLY', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use Pdo\Sqlite::OPEN_READWRITE':
				return __( 'Use Pdo\Sqlite::OPEN_READWRITE', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Delete it; the constant has no effect':
				return __( 'Delete it; the constant has no effect', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Delete it; the flag has no effect':
				return __( 'Delete it; the flag has no effect', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Delete it; the option has no effect':
				return __( 'Delete it; the option has no effect', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Delete the call; CurlHandle objects are freed automatically':
				return __( 'Delete the call; CurlHandle objects are freed automatically', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Delete the call; CurlShareHandle objects are freed automatically':
				return __( 'Delete the call; CurlShareHandle objects are freed automatically', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Delete the call; GdImage objects are freed automatically':
				return __( 'Delete the call; GdImage objects are freed automatically', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Delete the call; OpenSSLAsymmetricKey objects are freed automatically':
				return __( 'Delete the call; OpenSSLAsymmetricKey objects are freed automatically', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Delete the call; OpenSSLCertificate objects are freed automatically':
				return __( 'Delete the call; OpenSSLCertificate objects are freed automatically', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Delete the call; XMLParser objects are freed automatically':
				return __( 'Delete the call; XMLParser objects are freed automatically', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Delete the call; external entities are disabled by default since libxml 2.9':
				return __( 'Delete the call; external entities are disabled by default since libxml 2.9', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Delete the call; finfo objects are freed automatically':
				return __( 'Delete the call; finfo objects are freed automatically', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Delete the call; no replacement':
				return __( 'Delete the call; no replacement', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Delete the call; reconnect explicitly if needed':
				return __( 'Delete the call; reconnect explicitly if needed', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Delete the call; the syslog constants are always defined':
				return __( 'Delete the call; the syslog constants are always defined', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Fetch rows and print them yourself':
				return __( 'Fetch rows and print them yourself', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Magic quotes were removed; delete the call':
				return __( 'Magic quotes were removed; delete the call', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Magic quotes were removed; treat the result as false':
				return __( 'Magic quotes were removed; treat the result as false', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'No replacement':
				return __( 'No replacement', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'No replacement; build the pattern yourself':
				return __( 'No replacement; build the pattern yourself', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Pass array( $object, \'method\' ) callables to xml_set_*_handler()':
				return __( 'Pass array( $object, \'method\' ) callables to xml_set_*_handler()', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Pass the paged-results control to ldap_search()':
				return __( 'Pass the paged-results control to ldap_search()', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Run KILL through mysqli_query()':
				return __( 'Run KILL through mysqli_query()', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Run the matching FLUSH statement through mysqli_query()':
				return __( 'Run the matching FLUSH statement through mysqli_query()', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Sort the results in PHP':
				return __( 'Sort the results in PHP', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'The xmlrpc extension moved to PECL in PHP 8.0':
				return __( 'The xmlrpc extension moved to PECL in PHP 8.0', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use MT_RAND_MT19937':
				return __( 'Use MT_RAND_MT19937', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use NumberFormatter::formatCurrency()':
				return __( 'Use NumberFormatter::formatCurrency()', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use ZipArchive':
				return __( 'Use ZipArchive', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use an anonymous function':
				return __( 'Use an anonymous function', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use call_user_func()':
				return __( 'Use call_user_func()', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use call_user_func_array()':
				return __( 'Use call_user_func_array()', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use date() or IntlDateFormatter':
				return __( 'Use date() or IntlDateFormatter', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use date_parse_from_format()':
				return __( 'Use date_parse_from_format()', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use date_sun_info()':
				return __( 'Use date_sun_info()', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use datefmt_set_timezone()':
				return __( 'Use datefmt_set_timezone()', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use enchant_dict_add()':
				return __( 'Use enchant_dict_add()', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use enchant_dict_is_added()':
				return __( 'Use enchant_dict_is_added()', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use exif_read_data()':
				return __( 'Use exif_read_data()', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use fgets() or gzgets() with strip_tags()':
				return __( 'Use fgets() or gzgets() with strip_tags()', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use foreach()':
				return __( 'Use foreach()', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use gmdate() or IntlDateFormatter':
				return __( 'Use gmdate() or IntlDateFormatter', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use hash_pbkdf2()':
				return __( 'Use hash_pbkdf2()', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use htmlspecialchars() or strip_tags() with a validation filter':
				return __( 'Use htmlspecialchars() or strip_tags() with a validation filter', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use imagewbmp()':
				return __( 'Use imagewbmp()', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use ini_restore( \'include_path\' )':
				return __( 'Use ini_restore( \'include_path\' )', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use is_float()':
				return __( 'Use is_float()', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use mb_convert_encoding() or iconv()':
				return __( 'Use mb_convert_encoding() or iconv()', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use mcrypt_generic_deinit(), or move to openssl or sodium':
				return __( 'Use mcrypt_generic_deinit(), or move to openssl or sodium', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use mt_rand() / mt_getrandmax() or random_int()':
				return __( 'Use mt_rand() / mt_getrandmax() or random_int()', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use mysqli or PDO':
				return __( 'Use mysqli or PDO', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use mysqli_stmt_execute()':
				return __( 'Use mysqli_stmt_execute()', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use nl2br( hebrev( $s ) )':
				return __( 'Use nl2br( hebrev( $s ) )', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use openssl or sodium':
				return __( 'Use openssl or sodium', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use preg_split() or explode()':
				return __( 'Use preg_split() or explode()', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use session_id() and session_name()':
				return __( 'Use session_id() and session_name()', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use sqlsrv or PDO_SQLSRV':
				return __( 'Use sqlsrv or PDO_SQLSRV', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use stream_set_blocking()':
				return __( 'Use stream_set_blocking()', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use stream_set_timeout()':
				return __( 'Use stream_set_timeout()', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use the PQTRANS_* values documented for pg_transaction_status()':
				return __( 'Use the PQTRANS_* values documented for pg_transaction_status()', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use the hash_*() functions':
				return __( 'Use the hash_*() functions', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use the literal format D, d M Y H:i:s \\G\\M\\T':
				return __( 'Use the literal format D, d M Y H:i:s \\G\\M\\T', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use the mb_ereg*() / mb_regex_encoding() / mb_split() names':
				return __( 'Use the mb_ereg*() / mb_regex_encoding() / mb_split() names', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use the preg_* functions':
				return __( 'Use the preg_* functions', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use spl_object_id()':
				return __( 'Use spl_object_id()', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use ReflectionExtension::getClassNames()':
				return __( 'Use ReflectionExtension::getClassNames()', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use is_int()':
				return __( 'Use is_int()', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use floatval()':
				return __( 'Use floatval()', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use Collator::compare()':
				return __( 'Use Collator::compare()', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use a userland phonetic matching library':
				return __( 'Use a userland phonetic matching library', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use mysqli_character_set_name()':
				return __( 'Use mysqli_character_set_name()', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use mysqli_prepare()':
				return __( 'Use mysqli_prepare()', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use the preg_*() functions with the u modifier':
				return __( 'Use the preg_*() functions with the u modifier', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use Collator::sort() or Collator::asort()':
				return __( 'Use Collator::sort() or Collator::asort()', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Delete it; the mb_ereg*() functions it describes are deprecated':
				return __( 'Delete it; the mb_ereg*() functions it describes are deprecated', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'Use the zend.assertions and assert.exception ini settings':
				return __( 'Use the zend.assertions and assert.exception ini settings', 'dragon-upgrade-breakage-forecast-for-php' );
		}
		return null;
	}

	/**
	 * Fix hint for an argument-count finding.
	 *
	 * @param string $name Lowercase function name.
	 * @return string
	 */
	private static function arity_fix( string $name ): string {
		switch ( $name ) {
			case 'parse_str':
				return __( 'Pass a second variable to receive the result, as parse_str( $query, $values ).', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'mktime':
			case 'gmmktime':
				return __( 'Call time() when you need the current timestamp.', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'mb_check_encoding':
				return __( 'Pass the string to check as the first argument.', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'get_class':
			case 'get_parent_class':
				return __( 'Pass the object, as get_class( $this ), or use self::class or static::class.', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'fgetcsv':
			case 'fputcsv':
			case 'str_getcsv':
				return __( 'Pass the escape argument explicitly: an empty string turns escaping off, a backslash keeps the old behaviour.', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'session_set_save_handler':
				return __( 'Pass one object that implements SessionHandlerInterface instead of separate callbacks.', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'stream_context_set_option':
				return __( 'Use stream_context_set_options() with an array of options.', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'ldap_connect':
				return __( 'Pass a single LDAP URI, or use ldap_connect_wallet() for the Oracle wallet arguments.', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'ldap_exop':
				return __( 'Use ldap_exop_sync() when you need the response data.', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'get_defined_functions':
				return __( 'Call get_defined_functions() without an argument.', 'dragon-upgrade-breakage-forecast-for-php' );
			case 'define':
				return __( 'Remove the third argument: constants are always case-sensitive.', 'dragon-upgrade-breakage-forecast-for-php' );
		}
		return __( 'Change the call to match the function\'s current signature in the PHP manual.', 'dragon-upgrade-breakage-forecast-for-php' );
	}

	/**
	 * Table entry by exact name, then by prefix.
	 *
	 * @param array  $exact    Entries by lowercase name.
	 * @param array  $prefixes Entries by lowercase prefix.
	 * @param string $name     Lowercase name.
	 * @return array|null
	 */
	private static function table_entry( array $exact, array $prefixes, string $name ): ?array {
		if ( isset( $exact[ $name ] ) ) {
			return $exact[ $name ];
		}
		foreach ( $prefixes as $prefix => $entry ) {
			if ( 0 === strpos( $name, (string) $prefix ) ) {
				return $entry;
			}
		}
		return null;
	}

	/**
	 * Table entry of a deprecated class constant written as Class::NAME.
	 *
	 * @param string $detail Finding detail.
	 * @return array|null
	 */
	private static function class_constant_entry( string $detail ): ?array {
		$parts = explode( '::', trim( $detail ), 2 );
		$class = strtolower( ltrim( $parts[0], '\\' ) );
		$table = Rule_Tables::deprecated_class_constants();
		return $table[ $class ][ $parts[1] ] ?? null;
	}

	/**
	 * PHP manual migration page for a rule's version and severity, with the
	 * pages where the manual files a change somewhere else.
	 *
	 * @param string $rule    Finding id.
	 * @param string $detail  Finding detail.
	 * @param string $version PHP version, for example 8.2.
	 * @return string
	 */
	private static function url( string $rule, string $detail, string $version ): string {
		$page = in_array( $rule, self::BREAKING, true ) ? 'incompatible' : 'deprecated';
		if ( 'return_type_will_change' === $rule || ( 'required_after_optional' === $rule && '8.1' === $version ) ) {
			// The 8.1 manual lists both under backward-incompatible changes.
			$page = 'incompatible';
		} elseif ( 'removed_function' === $rule && 0 === strpos( strtolower( trim( $detail ) ), 'mcrypt_' ) ) {
			// The mcrypt removal is under "other changes" in the 7.2 manual.
			$page = 'other-changes';
		}
		return 'https://www.php.net/manual/en/migration' . str_replace( '.', '', $version ) . '.' . $page . '.php';
	}
}
