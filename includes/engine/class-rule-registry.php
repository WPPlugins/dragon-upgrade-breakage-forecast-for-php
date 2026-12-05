<?php
/**
 * Rule registry.
 *
 * @package DragonPhpCompatibilityChecker
 */

namespace DragonPhpCompatibilityChecker\Engine;

use DragonPhpCompatibilityChecker\Engine\Rules\Arity_Rule;
use DragonPhpCompatibilityChecker\Engine\Rules\Autoload_Function_Rule;
use DragonPhpCompatibilityChecker\Engine\Rules\Backtick_Rule;
use DragonPhpCompatibilityChecker\Engine\Rules\Case_Semicolon_Rule;
use DragonPhpCompatibilityChecker\Engine\Rules\Constant_Rule;
use DragonPhpCompatibilityChecker\Engine\Rules\Constructor_Return_Rule;
use DragonPhpCompatibilityChecker\Engine\Rules\Debuginfo_Nullable_Rule;
use DragonPhpCompatibilityChecker\Engine\Rules\Deprecated_Name_Rule;
use DragonPhpCompatibilityChecker\Engine\Rules\Dollar_Brace_Interpolation_Rule;
use DragonPhpCompatibilityChecker\Engine\Rules\Dynamic_Property_Rule;
use DragonPhpCompatibilityChecker\Engine\Rules\Finally_Return_Rule;
use DragonPhpCompatibilityChecker\Engine\Rules\Function_Call_Rule;
use DragonPhpCompatibilityChecker\Engine\Rules\Globals_Write_Rule;
use DragonPhpCompatibilityChecker\Engine\Rules\Http_Response_Header_Rule;
use DragonPhpCompatibilityChecker\Engine\Rules\Implicitly_Nullable_Rule;
use DragonPhpCompatibilityChecker\Engine\Rules\Is_A_String_Rule;
use DragonPhpCompatibilityChecker\Engine\Rules\Nested_Ternary_Rule;
use DragonPhpCompatibilityChecker\Engine\Rules\Noncanonical_Cast_Rule;
use DragonPhpCompatibilityChecker\Engine\Rules\Null_Array_Offset_Rule;
use DragonPhpCompatibilityChecker\Engine\Rules\Parent_Without_Parent_Rule;
use DragonPhpCompatibilityChecker\Engine\Rules\Php4_Constructor_Rule;
use DragonPhpCompatibilityChecker\Engine\Rules\Php_Errormsg_Rule;
use DragonPhpCompatibilityChecker\Engine\Rules\Relative_Callable_String_Rule;
use DragonPhpCompatibilityChecker\Engine\Rules\Removed_Cast_Rule;
use DragonPhpCompatibilityChecker\Engine\Rules\Required_After_Optional_Rule;
use DragonPhpCompatibilityChecker\Engine\Rules\Reserved_Name_Rule;
use DragonPhpCompatibilityChecker\Engine\Rules\Return_Type_Will_Change_Rule;
use DragonPhpCompatibilityChecker\Engine\Rules\Serializable_Without_Magic_Rule;
use DragonPhpCompatibilityChecker\Engine\Rules\Session_Handler_Methods_Rule;
use DragonPhpCompatibilityChecker\Engine\Rules\Static_Call_Nonstatic_Rule;
use DragonPhpCompatibilityChecker\Engine\Rules\String_Curly_Offset_Rule;
use DragonPhpCompatibilityChecker\Engine\Rules\Trigger_Error_User_Error_Rule;
use DragonPhpCompatibilityChecker\Engine\Rules\Underscore_Class_Rule;

defined( 'ABSPATH' ) || exit;

/**
 * Lists every rule.
 */
final class Rule_Registry {
	/**
	 * One instance of every rule class. Each rule class is instantiated once
	 * per call, so callers get fresh rule state for every scan.
	 *
	 * @return Rule[]
	 */
	public static function all(): array {
		return array(
			new Function_Call_Rule(),
			new Constant_Rule(),
			new Arity_Rule(),
			new Removed_Cast_Rule(),
			new String_Curly_Offset_Rule(),
			new Backtick_Rule(),
			new Dollar_Brace_Interpolation_Rule(),
			new Noncanonical_Cast_Rule(),
			new Case_Semicolon_Rule(),
			new Http_Response_Header_Rule(),
			new Php_Errormsg_Rule(),
			new Null_Array_Offset_Rule(),
			new Php4_Constructor_Rule(),
			new Autoload_Function_Rule(),
			new Reserved_Name_Rule(),
			new Underscore_Class_Rule(),
			new Parent_Without_Parent_Rule(),
			new Globals_Write_Rule(),
			new Required_After_Optional_Rule(),
			new Implicitly_Nullable_Rule(),
			new Return_Type_Will_Change_Rule(),
			new Serializable_Without_Magic_Rule(),
			new Dynamic_Property_Rule(),
			new Nested_Ternary_Rule(),
			new Static_Call_Nonstatic_Rule(),
			new Relative_Callable_String_Rule(),
			new Trigger_Error_User_Error_Rule(),
			new Finally_Return_Rule(),
			new Constructor_Return_Rule(),
			new Deprecated_Name_Rule(),
			new Debuginfo_Nullable_Rule(),
			new Is_A_String_Rule(),
			new Session_Handler_Methods_Rule(),
		);
	}

	/**
	 * Every distinct finding id the rules can report, sorted. Table-driven
	 * rules report several ids: Function_Call_Rule reports removed_function and
	 * deprecated_function, Arity_Rule reports arity_break and arity_deprecated.
	 *
	 * @return string[]
	 */
	public static function ids(): array {
		return array(
			'arity_break',
			'arity_deprecated',
			'autoload_function',
			'backtick_operator',
			'case_semicolon',
			'constructor_return',
			'debuginfo_nullable',
			'deprecated_constant',
			'deprecated_function',
			'deprecated_name',
			'dollar_brace_interpolation',
			'dynamic_property',
			'finally_return',
			'globals_write',
			'http_response_header',
			'implicitly_nullable',
			'is_a_string',
			'nested_ternary',
			'noncanonical_cast',
			'null_array_offset',
			'parent_without_parent',
			'php4_constructor',
			'php_errormsg',
			'relative_callable_string',
			'removed_cast',
			'removed_function',
			'required_after_optional',
			'reserved_name',
			'return_type_will_change',
			'serializable_without_magic',
			'session_handler_methods',
			'static_call_nonstatic',
			'string_curly_offset',
			'trigger_error_user_error',
			'underscore_class',
		);
	}
}
