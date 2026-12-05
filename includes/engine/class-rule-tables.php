<?php
/**
 * Static rule tables for the compatibility rules.
 *
 * @package DragonPhpCompatibilityChecker
 */

namespace DragonPhpCompatibilityChecker\Engine;

defined( 'ABSPATH' ) || exit;

/**
 * Pure data: removed and deprecated functions and constants, argument-count
 * changes, callback takers and by-reference takers. Keys are lowercase.
 */
final class Rule_Tables {
	/**
	 * Functions removed from PHP, by exact lowercase name.
	 *
	 * @return array
	 */
	public static function removed_functions(): array {
		return array(
			'ereg'                               => array(
				'version' => '7.0',
				'fix'     => 'Use the preg_* functions',
			),
			'eregi'                              => array(
				'version' => '7.0',
				'fix'     => 'Use the preg_* functions',
			),
			'ereg_replace'                       => array(
				'version' => '7.0',
				'fix'     => 'Use the preg_* functions',
			),
			'eregi_replace'                      => array(
				'version' => '7.0',
				'fix'     => 'Use the preg_* functions',
			),
			'split'                              => array(
				'version' => '7.0',
				'fix'     => 'Use preg_split() or explode()',
			),
			'spliti'                             => array(
				'version' => '7.0',
				'fix'     => 'Use preg_split() or explode()',
			),
			'sql_regcase'                        => array(
				'version' => '7.0',
				'fix'     => 'No replacement; build the pattern yourself',
			),
			'call_user_method'                   => array(
				'version' => '7.0',
				'fix'     => 'Use call_user_func()',
			),
			'call_user_method_array'             => array(
				'version' => '7.0',
				'fix'     => 'Use call_user_func_array()',
			),
			'set_magic_quotes_runtime'           => array(
				'version' => '7.0',
				'fix'     => 'Magic quotes were removed; delete the call',
			),
			'magic_quotes_runtime'               => array(
				'version' => '7.0',
				'fix'     => 'Magic quotes were removed; delete the call',
			),
			'set_socket_blocking'                => array(
				'version' => '7.0',
				'fix'     => 'Use stream_set_blocking()',
			),
			'define_syslog_variables'            => array(
				'version' => '7.0',
				'fix'     => 'Delete the call; the syslog constants are always defined',
			),
			'mcrypt_generic_end'                 => array(
				'version' => '7.0',
				'fix'     => 'Use mcrypt_generic_deinit(), or move to openssl or sodium',
			),
			'datefmt_set_timezone_id'            => array(
				'version' => '7.0',
				'fix'     => 'Use datefmt_set_timezone()',
			),
			'each'                               => array(
				'version' => '8.0',
				'fix'     => 'Use foreach()',
			),
			'create_function'                    => array(
				'version' => '8.0',
				'fix'     => 'Use an anonymous function',
			),
			'money_format'                       => array(
				'version' => '8.0',
				'fix'     => 'Use NumberFormatter::formatCurrency()',
			),
			'restore_include_path'               => array(
				'version' => '8.0',
				'fix'     => 'Use ini_restore( \'include_path\' )',
			),
			'hebrevc'                            => array(
				'version' => '8.0',
				'fix'     => 'Use nl2br( hebrev( $s ) )',
			),
			'convert_cyr_string'                 => array(
				'version' => '8.0',
				'fix'     => 'Use mb_convert_encoding() or iconv()',
			),
			'ezmlm_hash'                         => array(
				'version' => '8.0',
				'fix'     => 'No replacement',
			),
			'get_magic_quotes_gpc'               => array(
				'version' => '8.0',
				'fix'     => 'Magic quotes were removed; treat the result as false',
			),
			'get_magic_quotes_runtime'           => array(
				'version' => '8.0',
				'fix'     => 'Magic quotes were removed; treat the result as false',
			),
			'image2wbmp'                         => array(
				'version' => '8.0',
				'fix'     => 'Use imagewbmp()',
			),
			'jpeg2wbmp'                          => array(
				'version' => '8.0',
				'fix'     => 'Use imagewbmp()',
			),
			'png2wbmp'                           => array(
				'version' => '8.0',
				'fix'     => 'Use imagewbmp()',
			),
			'fgetss'                             => array(
				'version' => '8.0',
				'fix'     => 'Use fgets() or gzgets() with strip_tags()',
			),
			'gzgetss'                            => array(
				'version' => '8.0',
				'fix'     => 'Use fgets() or gzgets() with strip_tags()',
			),
			'read_exif_data'                     => array(
				'version' => '8.0',
				'fix'     => 'Use exif_read_data()',
			),
			'is_real'                            => array(
				'version' => '8.0',
				'fix'     => 'Use is_float()',
			),
			'ldap_sort'                          => array(
				'version' => '8.0',
				'fix'     => 'Sort the results in PHP',
			),
			'ldap_control_paged_result'          => array(
				'version' => '8.0',
				'fix'     => 'Pass the paged-results control to ldap_search()',
			),
			'ldap_control_paged_result_response' => array(
				'version' => '8.0',
				'fix'     => 'Pass the paged-results control to ldap_search()',
			),
			'mbregex_encoding'                   => array(
				'version' => '8.0',
				'fix'     => 'Use the mb_ereg*() / mb_regex_encoding() / mb_split() names',
			),
			'mbereg'                             => array(
				'version' => '8.0',
				'fix'     => 'Use the mb_ereg*() / mb_regex_encoding() / mb_split() names',
			),
			'mberegi'                            => array(
				'version' => '8.0',
				'fix'     => 'Use the mb_ereg*() / mb_regex_encoding() / mb_split() names',
			),
			'mbereg_replace'                     => array(
				'version' => '8.0',
				'fix'     => 'Use the mb_ereg*() / mb_regex_encoding() / mb_split() names',
			),
			'mberegi_replace'                    => array(
				'version' => '8.0',
				'fix'     => 'Use the mb_ereg*() / mb_regex_encoding() / mb_split() names',
			),
			'mbsplit'                            => array(
				'version' => '8.0',
				'fix'     => 'Use the mb_ereg*() / mb_regex_encoding() / mb_split() names',
			),
			'mbereg_match'                       => array(
				'version' => '8.0',
				'fix'     => 'Use the mb_ereg*() / mb_regex_encoding() / mb_split() names',
			),
			'mbereg_search'                      => array(
				'version' => '8.0',
				'fix'     => 'Use the mb_ereg*() / mb_regex_encoding() / mb_split() names',
			),
			'mbereg_search_pos'                  => array(
				'version' => '8.0',
				'fix'     => 'Use the mb_ereg*() / mb_regex_encoding() / mb_split() names',
			),
			'mbereg_search_regs'                 => array(
				'version' => '8.0',
				'fix'     => 'Use the mb_ereg*() / mb_regex_encoding() / mb_split() names',
			),
			'mbereg_search_init'                 => array(
				'version' => '8.0',
				'fix'     => 'Use the mb_ereg*() / mb_regex_encoding() / mb_split() names',
			),
			'mbereg_search_getregs'              => array(
				'version' => '8.0',
				'fix'     => 'Use the mb_ereg*() / mb_regex_encoding() / mb_split() names',
			),
			'mbereg_search_getpos'               => array(
				'version' => '8.0',
				'fix'     => 'Use the mb_ereg*() / mb_regex_encoding() / mb_split() names',
			),
			'mbereg_search_setpos'               => array(
				'version' => '8.0',
				'fix'     => 'Use the mb_ereg*() / mb_regex_encoding() / mb_split() names',
			),
		);
	}

	/**
	 * Function-name prefixes removed from PHP (whole extensions).
	 *
	 * @return array
	 */
	public static function removed_function_prefixes(): array {
		return array(
			'mysql_'  => array(
				'version' => '7.0',
				'fix'     => 'Use mysqli or PDO',
			),
			'mssql_'  => array(
				'version' => '7.0',
				'fix'     => 'Use sqlsrv or PDO_SQLSRV',
			),
			'mcrypt_' => array(
				'version' => '7.2',
				'fix'     => 'Use openssl or sodium',
			),
			'xmlrpc_' => array(
				'version' => '8.0',
				'fix'     => 'The xmlrpc extension moved to PECL in PHP 8.0',
			),
		);
	}

	/**
	 * Functions deprecated in PHP, by exact lowercase name.
	 *
	 * @return array
	 */
	public static function deprecated_functions(): array {
		return array(
			'libxml_disable_entity_loader' => array(
				'version' => '8.0',
				'fix'     => 'Delete the call; external entities are disabled by default since libxml 2.9',
			),
			'zip_open'                     => array(
				'version' => '8.0',
				'fix'     => 'Use ZipArchive',
			),
			'zip_read'                     => array(
				'version' => '8.0',
				'fix'     => 'Use ZipArchive',
			),
			'zip_close'                    => array(
				'version' => '8.0',
				'fix'     => 'Use ZipArchive',
			),
			'zip_entry_open'               => array(
				'version' => '8.0',
				'fix'     => 'Use ZipArchive',
			),
			'zip_entry_close'              => array(
				'version' => '8.0',
				'fix'     => 'Use ZipArchive',
			),
			'zip_entry_read'               => array(
				'version' => '8.0',
				'fix'     => 'Use ZipArchive',
			),
			'zip_entry_name'               => array(
				'version' => '8.0',
				'fix'     => 'Use ZipArchive',
			),
			'zip_entry_filesize'           => array(
				'version' => '8.0',
				'fix'     => 'Use ZipArchive',
			),
			'zip_entry_compressedsize'     => array(
				'version' => '8.0',
				'fix'     => 'Use ZipArchive',
			),
			'zip_entry_compressionmethod'  => array(
				'version' => '8.0',
				'fix'     => 'Use ZipArchive',
			),
			'openssl_x509_free'            => array(
				'version' => '8.0',
				'fix'     => 'Delete the call; OpenSSLCertificate objects are freed automatically',
			),
			'openssl_pkey_free'            => array(
				'version' => '8.0',
				'fix'     => 'Delete the call; OpenSSLAsymmetricKey objects are freed automatically',
			),
			'openssl_free_key'             => array(
				'version' => '8.0',
				'fix'     => 'Delete the call; OpenSSLAsymmetricKey objects are freed automatically',
			),
			'enchant_broker_set_dict_path' => array(
				'version' => '8.0',
				'fix'     => 'Delete the call; no replacement',
			),
			'enchant_broker_get_dict_path' => array(
				'version' => '8.0',
				'fix'     => 'Delete the call; no replacement',
			),
			'enchant_dict_add_to_personal' => array(
				'version' => '8.0',
				'fix'     => 'Use enchant_dict_add()',
			),
			'enchant_dict_is_in_session'   => array(
				'version' => '8.0',
				'fix'     => 'Use enchant_dict_is_added()',
			),
			'strftime'                     => array(
				'version' => '8.1',
				'fix'     => 'Use date() or IntlDateFormatter',
			),
			'gmstrftime'                   => array(
				'version' => '8.1',
				'fix'     => 'Use gmdate() or IntlDateFormatter',
			),
			'strptime'                     => array(
				'version' => '8.1',
				'fix'     => 'Use date_parse_from_format()',
			),
			'date_sunrise'                 => array(
				'version' => '8.1',
				'fix'     => 'Use date_sun_info()',
			),
			'date_sunset'                  => array(
				'version' => '8.1',
				'fix'     => 'Use date_sun_info()',
			),
			'mhash'                        => array(
				'version' => '8.1',
				'fix'     => 'Use the hash_*() functions',
			),
			'mhash_count'                  => array(
				'version' => '8.1',
				'fix'     => 'Use the hash_*() functions',
			),
			'mhash_get_block_size'         => array(
				'version' => '8.1',
				'fix'     => 'Use the hash_*() functions',
			),
			'mhash_get_hash_name'          => array(
				'version' => '8.1',
				'fix'     => 'Use the hash_*() functions',
			),
			'mhash_keygen_s2k'             => array(
				'version' => '8.1',
				'fix'     => 'Use hash_pbkdf2()',
			),
			'odbc_result_all'              => array(
				'version' => '8.1',
				'fix'     => 'Fetch rows and print them yourself',
			),
			'utf8_encode'                  => array(
				'version' => '8.2',
				'fix'     => 'Use mb_convert_encoding() or iconv()',
			),
			'utf8_decode'                  => array(
				'version' => '8.2',
				'fix'     => 'Use mb_convert_encoding() or iconv()',
			),
			'assert_options'               => array(
				'version' => '8.3',
				'fix'     => 'Use the zend.assertions and assert.exception ini settings',
			),
			'lcg_value'                    => array(
				'version' => '8.4',
				'fix'     => 'Use mt_rand() / mt_getrandmax() or random_int()',
			),
			'mysqli_ping'                  => array(
				'version' => '8.4',
				'fix'     => 'Delete the call; reconnect explicitly if needed',
			),
			'mysqli_kill'                  => array(
				'version' => '8.4',
				'fix'     => 'Run KILL through mysqli_query()',
			),
			'mysqli_refresh'               => array(
				'version' => '8.4',
				'fix'     => 'Run the matching FLUSH statement through mysqli_query()',
			),
			'xml_set_object'               => array(
				'version' => '8.4',
				'fix'     => 'Pass array( $object, \'method\' ) callables to xml_set_*_handler()',
			),
			'curl_close'                   => array(
				'version' => '8.5',
				'fix'     => 'Delete the call; CurlHandle objects are freed automatically',
			),
			'curl_share_close'             => array(
				'version' => '8.5',
				'fix'     => 'Delete the call; CurlShareHandle objects are freed automatically',
			),
			'finfo_close'                  => array(
				'version' => '8.5',
				'fix'     => 'Delete the call; finfo objects are freed automatically',
			),
			'imagedestroy'                 => array(
				'version' => '8.5',
				'fix'     => 'Delete the call; GdImage objects are freed automatically',
			),
			'xml_parser_free'              => array(
				'version' => '8.5',
				'fix'     => 'Delete the call; XMLParser objects are freed automatically',
			),
			'mysqli_execute'               => array(
				'version' => '8.5',
				'fix'     => 'Use mysqli_stmt_execute()',
			),
			'socket_set_timeout'           => array(
				'version' => '8.5',
				'fix'     => 'Use stream_set_timeout()',
			),
			'spl_object_hash'              => array(
				'version' => '8.6',
				'fix'     => 'Use spl_object_id()',
			),
			'spl_classes'                  => array(
				'version' => '8.6',
				'fix'     => 'Use ReflectionExtension::getClassNames()',
			),
			'is_integer'                   => array(
				'version' => '8.6',
				'fix'     => 'Use is_int()',
			),
			'is_long'                      => array(
				'version' => '8.6',
				'fix'     => 'Use is_int()',
			),
			'is_double'                    => array(
				'version' => '8.6',
				'fix'     => 'Use is_float()',
			),
			'doubleval'                    => array(
				'version' => '8.6',
				'fix'     => 'Use floatval()',
			),
			'strcoll'                      => array(
				'version' => '8.6',
				'fix'     => 'Use Collator::compare()',
			),
			'metaphone'                    => array(
				'version' => '8.6',
				'fix'     => 'Use a userland phonetic matching library',
			),
			'mysqli_get_charset'           => array(
				'version' => '8.6',
				'fix'     => 'Use mysqli_character_set_name()',
			),
			'mysqli_stmt_init'             => array(
				'version' => '8.6',
				'fix'     => 'Use mysqli_prepare()',
			),
			'mb_ereg'                      => array(
				'version' => '8.6',
				'fix'     => 'Use the preg_*() functions with the u modifier',
			),
			'mb_ereg_match'                => array(
				'version' => '8.6',
				'fix'     => 'Use the preg_*() functions with the u modifier',
			),
			'mb_ereg_replace'              => array(
				'version' => '8.6',
				'fix'     => 'Use the preg_*() functions with the u modifier',
			),
			'mb_ereg_replace_callback'     => array(
				'version' => '8.6',
				'fix'     => 'Use the preg_*() functions with the u modifier',
			),
			'mb_ereg_search'               => array(
				'version' => '8.6',
				'fix'     => 'Use the preg_*() functions with the u modifier',
			),
			'mb_ereg_search_getpos'        => array(
				'version' => '8.6',
				'fix'     => 'Use the preg_*() functions with the u modifier',
			),
			'mb_ereg_search_getregs'       => array(
				'version' => '8.6',
				'fix'     => 'Use the preg_*() functions with the u modifier',
			),
			'mb_ereg_search_init'          => array(
				'version' => '8.6',
				'fix'     => 'Use the preg_*() functions with the u modifier',
			),
			'mb_ereg_search_pos'           => array(
				'version' => '8.6',
				'fix'     => 'Use the preg_*() functions with the u modifier',
			),
			'mb_ereg_search_regs'          => array(
				'version' => '8.6',
				'fix'     => 'Use the preg_*() functions with the u modifier',
			),
			'mb_ereg_search_setpos'        => array(
				'version' => '8.6',
				'fix'     => 'Use the preg_*() functions with the u modifier',
			),
			'mb_eregi'                     => array(
				'version' => '8.6',
				'fix'     => 'Use the preg_*() functions with the u modifier',
			),
			'mb_eregi_replace'             => array(
				'version' => '8.6',
				'fix'     => 'Use the preg_*() functions with the u modifier',
			),
			'mb_regex_encoding'            => array(
				'version' => '8.6',
				'fix'     => 'Use the preg_*() functions with the u modifier',
			),
			'mb_regex_set_options'         => array(
				'version' => '8.6',
				'fix'     => 'Use the preg_*() functions with the u modifier',
			),
			'mb_split'                     => array(
				'version' => '8.6',
				'fix'     => 'Use the preg_*() functions with the u modifier',
			),
		);
	}

	/**
	 * Functions taking a resource-like handle, guarded by is_resource().
	 *
	 * @return string[]
	 */
	public static function resource_handle_functions(): array {
		return array( 'imagedestroy', 'curl_close', 'curl_share_close', 'finfo_close', 'xml_parser_free' );
	}

	/**
	 * Constants deprecated in PHP, by exact lowercase name.
	 *
	 * @return array
	 */
	public static function deprecated_constants(): array {
		return array(
			'filter_sanitize_string'        => array(
				'version' => '8.1',
				'fix'     => 'Use htmlspecialchars() or strip_tags() with a validation filter',
			),
			'filter_sanitize_stripped'      => array(
				'version' => '8.1',
				'fix'     => 'Use htmlspecialchars() or strip_tags() with a validation filter',
			),
			'file_binary'                   => array(
				'version' => '8.1',
				'fix'     => 'Delete it; the flag has no effect',
			),
			'file_text'                     => array(
				'version' => '8.1',
				'fix'     => 'Delete it; the flag has no effect',
			),
			'mt_rand_php'                   => array(
				'version' => '8.3',
				'fix'     => 'Use MT_RAND_MT19937',
			),
			'e_strict'                      => array(
				'version' => '8.4',
				'fix'     => 'Delete it; E_STRICT errors are no longer raised',
			),
			'sid'                           => array(
				'version' => '8.4',
				'fix'     => 'Use session_id() and session_name()',
			),
			'sunfuncs_ret_timestamp'        => array(
				'version' => '8.4',
				'fix'     => 'Use date_sun_info()',
			),
			'sunfuncs_ret_string'           => array(
				'version' => '8.4',
				'fix'     => 'Use date_sun_info()',
			),
			'sunfuncs_ret_double'           => array(
				'version' => '8.4',
				'fix'     => 'Use date_sun_info()',
			),
			'curlopt_binarytransfer'        => array(
				'version' => '8.4',
				'fix'     => 'Delete it; the option has no effect',
			),
			'mysqli_store_result_copy_data' => array(
				'version' => '8.4',
				'fix'     => 'Delete it; the flag has no effect',
			),
			'soap_functions_all'            => array(
				'version' => '8.4',
				'fix'     => 'Delete it; the constant has no effect',
			),
			'dom_php_err'                   => array(
				'version' => '8.4',
				'fix'     => 'Delete it; the constant has no effect',
			),
			'date_rfc7231'                  => array(
				'version' => '8.5',
				'fix'     => 'Use the literal format D, d M Y H:i:s \\G\\M\\T',
			),
			'sort_locale_string'            => array(
				'version' => '8.6',
				'fix'     => 'Use Collator::sort() or Collator::asort()',
			),
			'mb_oniguruma_version'          => array(
				'version' => '8.6',
				'fix'     => 'Delete it; the mb_ereg*() functions it describes are deprecated',
			),
		);
	}

	/**
	 * Driver-specific PDO class constants PHP 8.5 deprecated (lowercase class name, then constant name as written).
	 * Derived from ReflectionClassConstant::isDeprecated() on php:8.5-cli with pdo_mysql, pdo_pgsql and pdo_sqlite;
	 * the odbc, dblib, firebird and oci drivers could not be loaded, so their constants are not listed.
	 *
	 * @return array
	 */
	public static function deprecated_class_constants(): array {
		return array(
			'pdo' => array(
				'SQLITE_DETERMINISTIC'              => array(
					'version' => '8.5',
					'fix'     => 'Use Pdo\Sqlite::DETERMINISTIC',
				),
				'SQLITE_ATTR_OPEN_FLAGS'            => array(
					'version' => '8.5',
					'fix'     => 'Use Pdo\Sqlite::ATTR_OPEN_FLAGS',
				),
				'SQLITE_OPEN_READONLY'              => array(
					'version' => '8.5',
					'fix'     => 'Use Pdo\Sqlite::OPEN_READONLY',
				),
				'SQLITE_OPEN_READWRITE'             => array(
					'version' => '8.5',
					'fix'     => 'Use Pdo\Sqlite::OPEN_READWRITE',
				),
				'SQLITE_OPEN_CREATE'                => array(
					'version' => '8.5',
					'fix'     => 'Use Pdo\Sqlite::OPEN_CREATE',
				),
				'SQLITE_ATTR_READONLY_STATEMENT'    => array(
					'version' => '8.5',
					'fix'     => 'Use Pdo\Sqlite::ATTR_READONLY_STATEMENT',
				),
				'SQLITE_ATTR_EXTENDED_RESULT_CODES' => array(
					'version' => '8.5',
					'fix'     => 'Use Pdo\Sqlite::ATTR_EXTENDED_RESULT_CODES',
				),
				'MYSQL_ATTR_USE_BUFFERED_QUERY'     => array(
					'version' => '8.5',
					'fix'     => 'Use Pdo\Mysql::ATTR_USE_BUFFERED_QUERY',
				),
				'MYSQL_ATTR_LOCAL_INFILE'           => array(
					'version' => '8.5',
					'fix'     => 'Use Pdo\Mysql::ATTR_LOCAL_INFILE',
				),
				'MYSQL_ATTR_INIT_COMMAND'           => array(
					'version' => '8.5',
					'fix'     => 'Use Pdo\Mysql::ATTR_INIT_COMMAND',
				),
				'MYSQL_ATTR_COMPRESS'               => array(
					'version' => '8.5',
					'fix'     => 'Use Pdo\Mysql::ATTR_COMPRESS',
				),
				'MYSQL_ATTR_DIRECT_QUERY'           => array(
					'version' => '8.5',
					'fix'     => 'Use Pdo\Mysql::ATTR_DIRECT_QUERY',
				),
				'MYSQL_ATTR_FOUND_ROWS'             => array(
					'version' => '8.5',
					'fix'     => 'Use Pdo\Mysql::ATTR_FOUND_ROWS',
				),
				'MYSQL_ATTR_IGNORE_SPACE'           => array(
					'version' => '8.5',
					'fix'     => 'Use Pdo\Mysql::ATTR_IGNORE_SPACE',
				),
				'MYSQL_ATTR_SSL_KEY'                => array(
					'version' => '8.5',
					'fix'     => 'Use Pdo\Mysql::ATTR_SSL_KEY',
				),
				'MYSQL_ATTR_SSL_CERT'               => array(
					'version' => '8.5',
					'fix'     => 'Use Pdo\Mysql::ATTR_SSL_CERT',
				),
				'MYSQL_ATTR_SSL_CA'                 => array(
					'version' => '8.5',
					'fix'     => 'Use Pdo\Mysql::ATTR_SSL_CA',
				),
				'MYSQL_ATTR_SSL_CAPATH'             => array(
					'version' => '8.5',
					'fix'     => 'Use Pdo\Mysql::ATTR_SSL_CAPATH',
				),
				'MYSQL_ATTR_SSL_CIPHER'             => array(
					'version' => '8.5',
					'fix'     => 'Use Pdo\Mysql::ATTR_SSL_CIPHER',
				),
				'MYSQL_ATTR_SERVER_PUBLIC_KEY'      => array(
					'version' => '8.5',
					'fix'     => 'Use Pdo\Mysql::ATTR_SERVER_PUBLIC_KEY',
				),
				'MYSQL_ATTR_MULTI_STATEMENTS'       => array(
					'version' => '8.5',
					'fix'     => 'Use Pdo\Mysql::ATTR_MULTI_STATEMENTS',
				),
				'MYSQL_ATTR_SSL_VERIFY_SERVER_CERT' => array(
					'version' => '8.5',
					'fix'     => 'Use Pdo\Mysql::ATTR_SSL_VERIFY_SERVER_CERT',
				),
				'MYSQL_ATTR_LOCAL_INFILE_DIRECTORY' => array(
					'version' => '8.5',
					'fix'     => 'Use Pdo\Mysql::ATTR_LOCAL_INFILE_DIRECTORY',
				),
				'PGSQL_ATTR_DISABLE_PREPARES'       => array(
					'version' => '8.5',
					'fix'     => 'Use Pdo\Pgsql::ATTR_DISABLE_PREPARES',
				),
				'PGSQL_TRANSACTION_IDLE'            => array(
					'version' => '8.5',
					'fix'     => 'Delete it; the constant has no effect',
				),
				'PGSQL_TRANSACTION_ACTIVE'          => array(
					'version' => '8.5',
					'fix'     => 'Delete it; the constant has no effect',
				),
				'PGSQL_TRANSACTION_INTRANS'         => array(
					'version' => '8.5',
					'fix'     => 'Delete it; the constant has no effect',
				),
				'PGSQL_TRANSACTION_INERROR'         => array(
					'version' => '8.5',
					'fix'     => 'Delete it; the constant has no effect',
				),
				'PGSQL_TRANSACTION_UNKNOWN'         => array(
					'version' => '8.5',
					'fix'     => 'Delete it; the constant has no effect',
				),
			),
		);
	}

	/**
	 * Deprecated constant-name prefixes (lowercase).
	 *
	 * @return array
	 */
	public static function deprecated_constant_prefixes(): array {
		return array(
			'mysqli_refresh_'    => array(
				'version' => '8.4',
				'fix'     => 'Run the matching FLUSH statement through mysqli_query()',
			),
			'mhash_'             => array(
				'version' => '8.5',
				'fix'     => 'Use the hash_*() functions',
			),
			'gslc_ssl_'          => array(
				'version' => '8.5',
				'fix'     => 'Delete it; the constant has no effect',
			),
			'pgsql_transaction_' => array(
				'version' => '8.5',
				'fix'     => 'Use the PQTRANS_* values documented for pg_transaction_status()',
			),
		);
	}

	/**
	 * Argument-count changes. min: fewer arguments is a finding; max: more is a finding; exactly: any other count is a finding; named: parameter names that, passed by name, silence the check.
	 *
	 * @return array
	 */
	public static function arity(): array {
		return array(
			'parse_str'                 => array(
				'version'  => '8.0',
				'severity' => 'break',
				'min'      => 2,
				'max'      => null,
				'exactly'  => null,
				'named'    => array(),
			),
			'mktime'                    => array(
				'version'  => '8.0',
				'severity' => 'break',
				'min'      => 1,
				'max'      => null,
				'exactly'  => null,
				'named'    => array(),
			),
			'gmmktime'                  => array(
				'version'  => '8.0',
				'severity' => 'break',
				'min'      => 1,
				'max'      => null,
				'exactly'  => null,
				'named'    => array(),
			),
			'mb_check_encoding'         => array(
				'version'  => '8.1',
				'severity' => 'deprecated',
				'min'      => 1,
				'max'      => null,
				'exactly'  => null,
				'named'    => array(),
			),
			'get_class'                 => array(
				'version'  => '8.3',
				'severity' => 'deprecated',
				'min'      => 1,
				'max'      => null,
				'exactly'  => null,
				'named'    => array(),
			),
			'get_parent_class'          => array(
				'version'  => '8.3',
				'severity' => 'deprecated',
				'min'      => 1,
				'max'      => null,
				'exactly'  => null,
				'named'    => array(),
			),
			'fgetcsv'                   => array(
				'version'  => '8.4',
				'severity' => 'deprecated',
				'min'      => 5,
				'max'      => null,
				'exactly'  => null,
				'named'    => array( 'escape' ),
			),
			'fputcsv'                   => array(
				'version'  => '8.4',
				'severity' => 'deprecated',
				'min'      => 5,
				'max'      => null,
				'exactly'  => null,
				'named'    => array( 'escape' ),
			),
			'str_getcsv'                => array(
				'version'  => '8.4',
				'severity' => 'deprecated',
				'min'      => 4,
				'max'      => null,
				'exactly'  => null,
				'named'    => array( 'escape' ),
			),
			'session_set_save_handler'  => array(
				'version'  => '8.4',
				'severity' => 'deprecated',
				'min'      => null,
				'max'      => 2,
				'exactly'  => null,
				'named'    => array(),
			),
			'stream_context_set_option' => array(
				'version'  => '8.4',
				'severity' => 'deprecated',
				'min'      => null,
				'max'      => null,
				'exactly'  => 2,
				'named'    => array(),
			),
			'ldap_connect'              => array(
				'version'  => '8.4',
				'severity' => 'deprecated',
				'min'      => null,
				'max'      => 2,
				'exactly'  => null,
				'named'    => array(),
			),
			'ldap_exop'                 => array(
				'version'  => '8.4',
				'severity' => 'deprecated',
				'min'      => null,
				'max'      => 4,
				'exactly'  => null,
				'named'    => array(),
			),
			'get_defined_functions'     => array(
				'version'  => '8.5',
				'severity' => 'deprecated',
				'min'      => null,
				'max'      => 0,
				'exactly'  => null,
				'named'    => array(),
			),
			'define'                    => array(
				'version'  => '8.6',
				'severity' => 'deprecated',
				'min'      => null,
				'max'      => 2,
				'exactly'  => null,
				'named'    => array(),
			),
		);
	}

	/**
	 * Functions that take their array argument by reference.
	 *
	 * @return array
	 */
	public static function globals_byref_takers(): array {
		return array(
			'array_pop'       => true,
			'array_shift'     => true,
			'array_push'      => true,
			'array_unshift'   => true,
			'array_splice'    => true,
			'sort'            => true,
			'rsort'           => true,
			'usort'           => true,
			'uasort'          => true,
			'uksort'          => true,
			'ksort'           => true,
			'krsort'          => true,
			'asort'           => true,
			'arsort'          => true,
			'shuffle'         => true,
			'array_walk'      => true,
			'array_multisort' => true,
			'settype'         => true,
			'reset'           => true,
			'end'             => true,
			'next'            => true,
			'prev'            => true,
			'each'            => true,
		);
	}

	/**
	 * Methods of the built-in interfaces that gained return types, lowercase.
	 *
	 * @return array
	 */
	public static function interface_methods(): array {
		return array(
			'arrayaccess'       => array( 'offsetexists', 'offsetget', 'offsetset', 'offsetunset' ),
			'countable'         => array( 'count' ),
			'iterator'          => array( 'current', 'key', 'next', 'rewind', 'valid' ),
			'iteratoraggregate' => array( 'getiterator' ),
			'jsonserializable'  => array( 'jsonserialize' ),
		);
	}

	/**
	 * Methods of internal classes whose return types became tentative in
	 * PHP 8.1, by lowercase class name. Each is the method PHP names in the
	 * deprecation (Class::method of the class that declares it, as PHP writes
	 * both; tentative_return_declarations() has its full declaration). A class extending one of these and overriding a listed
	 * method without a return type gets the same deprecation as an
	 * implementation of the interfaces above. Non-final classes of the core,
	 * date, SPL, standard and session extensions; Reflection is left out.
	 * Generated on PHP 8.1 by tests/tools/tentative-return-methods.php, plus
	 * SessionHandler::validateId, which PHP 8.6 added with a tentative return
	 * type (see tentative_return_versions()).
	 *
	 * @return array
	 */
	public static function tentative_return_methods(): array {
		return array(
			'appenditerator'                  => array( 'AppendIterator::append', 'AppendIterator::current', 'AppendIterator::getArrayIterator', 'IteratorIterator::getInnerIterator', 'AppendIterator::getIteratorIndex', 'IteratorIterator::key', 'AppendIterator::next', 'AppendIterator::rewind', 'AppendIterator::valid' ),
			'argumentcounterror'              => array( 'Error::__wakeup' ),
			'arithmeticerror'                 => array( 'Error::__wakeup' ),
			'arrayiterator'                   => array( 'ArrayIterator::__debugInfo', 'ArrayIterator::__serialize', 'ArrayIterator::__unserialize', 'ArrayIterator::append', 'ArrayIterator::asort', 'ArrayIterator::count', 'ArrayIterator::current', 'ArrayIterator::getArrayCopy', 'ArrayIterator::getFlags', 'ArrayIterator::key', 'ArrayIterator::ksort', 'ArrayIterator::natcasesort', 'ArrayIterator::natsort', 'ArrayIterator::next', 'ArrayIterator::offsetExists', 'ArrayIterator::offsetGet', 'ArrayIterator::offsetSet', 'ArrayIterator::offsetUnset', 'ArrayIterator::rewind', 'ArrayIterator::seek', 'ArrayIterator::serialize', 'ArrayIterator::setFlags', 'ArrayIterator::uasort', 'ArrayIterator::uksort', 'ArrayIterator::unserialize', 'ArrayIterator::valid' ),
			'arrayobject'                     => array( 'ArrayObject::__debugInfo', 'ArrayObject::__serialize', 'ArrayObject::__unserialize', 'ArrayObject::append', 'ArrayObject::asort', 'ArrayObject::count', 'ArrayObject::exchangeArray', 'ArrayObject::getArrayCopy', 'ArrayObject::getFlags', 'ArrayObject::getIterator', 'ArrayObject::getIteratorClass', 'ArrayObject::ksort', 'ArrayObject::natcasesort', 'ArrayObject::natsort', 'ArrayObject::offsetExists', 'ArrayObject::offsetGet', 'ArrayObject::offsetSet', 'ArrayObject::offsetUnset', 'ArrayObject::serialize', 'ArrayObject::setFlags', 'ArrayObject::setIteratorClass', 'ArrayObject::uasort', 'ArrayObject::uksort', 'ArrayObject::unserialize' ),
			'assertionerror'                  => array( 'Error::__wakeup' ),
			'badfunctioncallexception'        => array( 'Exception::__wakeup' ),
			'badmethodcallexception'          => array( 'Exception::__wakeup' ),
			'cachingiterator'                 => array( 'CachingIterator::count', 'IteratorIterator::current', 'CachingIterator::getCache', 'CachingIterator::getFlags', 'IteratorIterator::getInnerIterator', 'CachingIterator::hasNext', 'IteratorIterator::key', 'CachingIterator::next', 'CachingIterator::offsetExists', 'CachingIterator::offsetGet', 'CachingIterator::offsetSet', 'CachingIterator::offsetUnset', 'CachingIterator::rewind', 'CachingIterator::setFlags', 'CachingIterator::valid' ),
			'callbackfilteriterator'          => array( 'CallbackFilterIterator::accept', 'IteratorIterator::current', 'IteratorIterator::getInnerIterator', 'IteratorIterator::key', 'FilterIterator::next', 'FilterIterator::rewind', 'IteratorIterator::valid' ),
			'closedgeneratorexception'        => array( 'Exception::__wakeup' ),
			'compileerror'                    => array( 'Error::__wakeup' ),
			'dateinterval'                    => array( 'DateInterval::__set_state', 'DateInterval::__wakeup', 'DateInterval::createFromDateString', 'DateInterval::format' ),
			'dateperiod'                      => array( 'DatePeriod::__set_state', 'DatePeriod::__wakeup', 'DatePeriod::getDateInterval', 'DatePeriod::getEndDate', 'DatePeriod::getRecurrences', 'DatePeriod::getStartDate' ),
			'datetime'                        => array( 'DateTime::__set_state', 'DateTime::__wakeup', 'DateTime::add', 'DateTime::createFromFormat', 'DateTime::createFromImmutable', 'DateTime::diff', 'DateTime::format', 'DateTime::getLastErrors', 'DateTime::getOffset', 'DateTime::getTimestamp', 'DateTime::getTimezone', 'DateTime::modify', 'DateTime::setDate', 'DateTime::setISODate', 'DateTime::setTime', 'DateTime::setTimestamp', 'DateTime::setTimezone', 'DateTime::sub' ),
			'datetimeimmutable'               => array( 'DateTimeImmutable::__set_state', 'DateTimeImmutable::__wakeup', 'DateTimeImmutable::add', 'DateTimeImmutable::createFromFormat', 'DateTimeImmutable::createFromMutable', 'DateTimeImmutable::diff', 'DateTimeImmutable::format', 'DateTimeImmutable::getLastErrors', 'DateTimeImmutable::getOffset', 'DateTimeImmutable::getTimestamp', 'DateTimeImmutable::getTimezone', 'DateTimeImmutable::modify', 'DateTimeImmutable::setDate', 'DateTimeImmutable::setISODate', 'DateTimeImmutable::setTime', 'DateTimeImmutable::setTimestamp', 'DateTimeImmutable::setTimezone', 'DateTimeImmutable::sub' ),
			'datetimezone'                    => array( 'DateTimeZone::__set_state', 'DateTimeZone::__wakeup', 'DateTimeZone::getLocation', 'DateTimeZone::getName', 'DateTimeZone::getOffset', 'DateTimeZone::getTransitions', 'DateTimeZone::listAbbreviations', 'DateTimeZone::listIdentifiers' ),
			'directory'                       => array( 'Directory::close', 'Directory::read', 'Directory::rewind' ),
			'directoryiterator'               => array( 'SplFileInfo::__debugInfo', 'DirectoryIterator::current', 'SplFileInfo::getATime', 'DirectoryIterator::getBasename', 'SplFileInfo::getCTime', 'DirectoryIterator::getExtension', 'SplFileInfo::getFileInfo', 'DirectoryIterator::getFilename', 'SplFileInfo::getGroup', 'SplFileInfo::getInode', 'SplFileInfo::getLinkTarget', 'SplFileInfo::getMTime', 'SplFileInfo::getOwner', 'SplFileInfo::getPath', 'SplFileInfo::getPathInfo', 'SplFileInfo::getPathname', 'SplFileInfo::getPerms', 'SplFileInfo::getRealPath', 'SplFileInfo::getSize', 'SplFileInfo::getType', 'SplFileInfo::isDir', 'DirectoryIterator::isDot', 'SplFileInfo::isExecutable', 'SplFileInfo::isFile', 'SplFileInfo::isLink', 'SplFileInfo::isReadable', 'SplFileInfo::isWritable', 'DirectoryIterator::key', 'DirectoryIterator::next', 'SplFileInfo::openFile', 'DirectoryIterator::rewind', 'DirectoryIterator::seek', 'SplFileInfo::setFileClass', 'SplFileInfo::setInfoClass', 'DirectoryIterator::valid' ),
			'divisionbyzeroerror'             => array( 'Error::__wakeup' ),
			'domainexception'                 => array( 'Exception::__wakeup' ),
			'emptyiterator'                   => array( 'EmptyIterator::current', 'EmptyIterator::key', 'EmptyIterator::next', 'EmptyIterator::rewind', 'EmptyIterator::valid' ),
			'error'                           => array( 'Error::__wakeup' ),
			'errorexception'                  => array( 'Exception::__wakeup' ),
			'exception'                       => array( 'Exception::__wakeup' ),
			'filesystemiterator'              => array( 'SplFileInfo::__debugInfo', 'FilesystemIterator::current', 'SplFileInfo::getATime', 'DirectoryIterator::getBasename', 'SplFileInfo::getCTime', 'DirectoryIterator::getExtension', 'SplFileInfo::getFileInfo', 'DirectoryIterator::getFilename', 'FilesystemIterator::getFlags', 'SplFileInfo::getGroup', 'SplFileInfo::getInode', 'SplFileInfo::getLinkTarget', 'SplFileInfo::getMTime', 'SplFileInfo::getOwner', 'SplFileInfo::getPath', 'SplFileInfo::getPathInfo', 'SplFileInfo::getPathname', 'SplFileInfo::getPerms', 'SplFileInfo::getRealPath', 'SplFileInfo::getSize', 'SplFileInfo::getType', 'SplFileInfo::isDir', 'DirectoryIterator::isDot', 'SplFileInfo::isExecutable', 'SplFileInfo::isFile', 'SplFileInfo::isLink', 'SplFileInfo::isReadable', 'SplFileInfo::isWritable', 'FilesystemIterator::key', 'DirectoryIterator::next', 'SplFileInfo::openFile', 'FilesystemIterator::rewind', 'DirectoryIterator::seek', 'SplFileInfo::setFileClass', 'FilesystemIterator::setFlags', 'SplFileInfo::setInfoClass', 'DirectoryIterator::valid' ),
			'filteriterator'                  => array( 'FilterIterator::accept', 'IteratorIterator::current', 'IteratorIterator::getInnerIterator', 'IteratorIterator::key', 'FilterIterator::next', 'FilterIterator::rewind', 'IteratorIterator::valid' ),
			'globiterator'                    => array( 'SplFileInfo::__debugInfo', 'GlobIterator::count', 'FilesystemIterator::current', 'SplFileInfo::getATime', 'DirectoryIterator::getBasename', 'SplFileInfo::getCTime', 'DirectoryIterator::getExtension', 'SplFileInfo::getFileInfo', 'DirectoryIterator::getFilename', 'FilesystemIterator::getFlags', 'SplFileInfo::getGroup', 'SplFileInfo::getInode', 'SplFileInfo::getLinkTarget', 'SplFileInfo::getMTime', 'SplFileInfo::getOwner', 'SplFileInfo::getPath', 'SplFileInfo::getPathInfo', 'SplFileInfo::getPathname', 'SplFileInfo::getPerms', 'SplFileInfo::getRealPath', 'SplFileInfo::getSize', 'SplFileInfo::getType', 'SplFileInfo::isDir', 'DirectoryIterator::isDot', 'SplFileInfo::isExecutable', 'SplFileInfo::isFile', 'SplFileInfo::isLink', 'SplFileInfo::isReadable', 'SplFileInfo::isWritable', 'FilesystemIterator::key', 'DirectoryIterator::next', 'SplFileInfo::openFile', 'FilesystemIterator::rewind', 'DirectoryIterator::seek', 'SplFileInfo::setFileClass', 'FilesystemIterator::setFlags', 'SplFileInfo::setInfoClass', 'DirectoryIterator::valid' ),
			'infiniteiterator'                => array( 'IteratorIterator::current', 'IteratorIterator::getInnerIterator', 'IteratorIterator::key', 'InfiniteIterator::next', 'IteratorIterator::rewind', 'IteratorIterator::valid' ),
			'invalidargumentexception'        => array( 'Exception::__wakeup' ),
			'iteratoriterator'                => array( 'IteratorIterator::current', 'IteratorIterator::getInnerIterator', 'IteratorIterator::key', 'IteratorIterator::next', 'IteratorIterator::rewind', 'IteratorIterator::valid' ),
			'lengthexception'                 => array( 'Exception::__wakeup' ),
			'limititerator'                   => array( 'IteratorIterator::current', 'IteratorIterator::getInnerIterator', 'LimitIterator::getPosition', 'IteratorIterator::key', 'LimitIterator::next', 'LimitIterator::rewind', 'LimitIterator::seek', 'LimitIterator::valid' ),
			'logicexception'                  => array( 'Exception::__wakeup' ),
			'multipleiterator'                => array( 'MultipleIterator::__debugInfo', 'MultipleIterator::attachIterator', 'MultipleIterator::containsIterator', 'MultipleIterator::countIterators', 'MultipleIterator::current', 'MultipleIterator::detachIterator', 'MultipleIterator::getFlags', 'MultipleIterator::key', 'MultipleIterator::next', 'MultipleIterator::rewind', 'MultipleIterator::setFlags', 'MultipleIterator::valid' ),
			'norewinditerator'                => array( 'NoRewindIterator::current', 'IteratorIterator::getInnerIterator', 'NoRewindIterator::key', 'NoRewindIterator::next', 'NoRewindIterator::rewind', 'NoRewindIterator::valid' ),
			'outofboundsexception'            => array( 'Exception::__wakeup' ),
			'outofrangeexception'             => array( 'Exception::__wakeup' ),
			'overflowexception'               => array( 'Exception::__wakeup' ),
			'parentiterator'                  => array( 'ParentIterator::accept', 'IteratorIterator::current', 'RecursiveFilterIterator::getChildren', 'IteratorIterator::getInnerIterator', 'RecursiveFilterIterator::hasChildren', 'IteratorIterator::key', 'FilterIterator::next', 'FilterIterator::rewind', 'IteratorIterator::valid' ),
			'parseerror'                      => array( 'Error::__wakeup' ),
			'php_user_filter'                 => array( 'php_user_filter::filter', 'php_user_filter::onClose', 'php_user_filter::onCreate' ),
			'rangeexception'                  => array( 'Exception::__wakeup' ),
			'recursivearrayiterator'          => array( 'ArrayIterator::__debugInfo', 'ArrayIterator::__serialize', 'ArrayIterator::__unserialize', 'ArrayIterator::append', 'ArrayIterator::asort', 'ArrayIterator::count', 'ArrayIterator::current', 'ArrayIterator::getArrayCopy', 'RecursiveArrayIterator::getChildren', 'ArrayIterator::getFlags', 'RecursiveArrayIterator::hasChildren', 'ArrayIterator::key', 'ArrayIterator::ksort', 'ArrayIterator::natcasesort', 'ArrayIterator::natsort', 'ArrayIterator::next', 'ArrayIterator::offsetExists', 'ArrayIterator::offsetGet', 'ArrayIterator::offsetSet', 'ArrayIterator::offsetUnset', 'ArrayIterator::rewind', 'ArrayIterator::seek', 'ArrayIterator::serialize', 'ArrayIterator::setFlags', 'ArrayIterator::uasort', 'ArrayIterator::uksort', 'ArrayIterator::unserialize', 'ArrayIterator::valid' ),
			'recursivecachingiterator'        => array( 'CachingIterator::count', 'IteratorIterator::current', 'CachingIterator::getCache', 'RecursiveCachingIterator::getChildren', 'CachingIterator::getFlags', 'IteratorIterator::getInnerIterator', 'RecursiveCachingIterator::hasChildren', 'CachingIterator::hasNext', 'IteratorIterator::key', 'CachingIterator::next', 'CachingIterator::offsetExists', 'CachingIterator::offsetGet', 'CachingIterator::offsetSet', 'CachingIterator::offsetUnset', 'CachingIterator::rewind', 'CachingIterator::setFlags', 'CachingIterator::valid' ),
			'recursivecallbackfilteriterator' => array( 'CallbackFilterIterator::accept', 'IteratorIterator::current', 'RecursiveCallbackFilterIterator::getChildren', 'IteratorIterator::getInnerIterator', 'RecursiveCallbackFilterIterator::hasChildren', 'IteratorIterator::key', 'FilterIterator::next', 'FilterIterator::rewind', 'IteratorIterator::valid' ),
			'recursivedirectoryiterator'      => array( 'SplFileInfo::__debugInfo', 'FilesystemIterator::current', 'SplFileInfo::getATime', 'DirectoryIterator::getBasename', 'RecursiveDirectoryIterator::getChildren', 'SplFileInfo::getCTime', 'DirectoryIterator::getExtension', 'SplFileInfo::getFileInfo', 'DirectoryIterator::getFilename', 'FilesystemIterator::getFlags', 'SplFileInfo::getGroup', 'SplFileInfo::getInode', 'SplFileInfo::getLinkTarget', 'SplFileInfo::getMTime', 'SplFileInfo::getOwner', 'SplFileInfo::getPath', 'SplFileInfo::getPathInfo', 'SplFileInfo::getPathname', 'SplFileInfo::getPerms', 'SplFileInfo::getRealPath', 'SplFileInfo::getSize', 'RecursiveDirectoryIterator::getSubPath', 'RecursiveDirectoryIterator::getSubPathname', 'SplFileInfo::getType', 'RecursiveDirectoryIterator::hasChildren', 'SplFileInfo::isDir', 'DirectoryIterator::isDot', 'SplFileInfo::isExecutable', 'SplFileInfo::isFile', 'SplFileInfo::isLink', 'SplFileInfo::isReadable', 'SplFileInfo::isWritable', 'FilesystemIterator::key', 'DirectoryIterator::next', 'SplFileInfo::openFile', 'FilesystemIterator::rewind', 'DirectoryIterator::seek', 'SplFileInfo::setFileClass', 'FilesystemIterator::setFlags', 'SplFileInfo::setInfoClass', 'DirectoryIterator::valid' ),
			'recursivefilteriterator'         => array( 'FilterIterator::accept', 'IteratorIterator::current', 'RecursiveFilterIterator::getChildren', 'IteratorIterator::getInnerIterator', 'RecursiveFilterIterator::hasChildren', 'IteratorIterator::key', 'FilterIterator::next', 'FilterIterator::rewind', 'IteratorIterator::valid' ),
			'recursiveiteratoriterator'       => array( 'RecursiveIteratorIterator::beginChildren', 'RecursiveIteratorIterator::beginIteration', 'RecursiveIteratorIterator::callGetChildren', 'RecursiveIteratorIterator::callHasChildren', 'RecursiveIteratorIterator::current', 'RecursiveIteratorIterator::endChildren', 'RecursiveIteratorIterator::endIteration', 'RecursiveIteratorIterator::getDepth', 'RecursiveIteratorIterator::getInnerIterator', 'RecursiveIteratorIterator::getMaxDepth', 'RecursiveIteratorIterator::getSubIterator', 'RecursiveIteratorIterator::key', 'RecursiveIteratorIterator::next', 'RecursiveIteratorIterator::nextElement', 'RecursiveIteratorIterator::rewind', 'RecursiveIteratorIterator::setMaxDepth', 'RecursiveIteratorIterator::valid' ),
			'recursiveregexiterator'          => array( 'RecursiveRegexIterator::accept', 'IteratorIterator::current', 'RecursiveRegexIterator::getChildren', 'RegexIterator::getFlags', 'IteratorIterator::getInnerIterator', 'RegexIterator::getMode', 'RegexIterator::getPregFlags', 'RegexIterator::getRegex', 'RecursiveRegexIterator::hasChildren', 'IteratorIterator::key', 'FilterIterator::next', 'FilterIterator::rewind', 'RegexIterator::setFlags', 'RegexIterator::setMode', 'RegexIterator::setPregFlags', 'IteratorIterator::valid' ),
			'recursivetreeiterator'           => array( 'RecursiveIteratorIterator::beginChildren', 'RecursiveIteratorIterator::beginIteration', 'RecursiveIteratorIterator::callGetChildren', 'RecursiveIteratorIterator::callHasChildren', 'RecursiveTreeIterator::current', 'RecursiveIteratorIterator::endChildren', 'RecursiveIteratorIterator::endIteration', 'RecursiveIteratorIterator::getDepth', 'RecursiveTreeIterator::getEntry', 'RecursiveIteratorIterator::getInnerIterator', 'RecursiveIteratorIterator::getMaxDepth', 'RecursiveTreeIterator::getPostfix', 'RecursiveTreeIterator::getPrefix', 'RecursiveIteratorIterator::getSubIterator', 'RecursiveTreeIterator::key', 'RecursiveIteratorIterator::next', 'RecursiveIteratorIterator::nextElement', 'RecursiveIteratorIterator::rewind', 'RecursiveIteratorIterator::setMaxDepth', 'RecursiveTreeIterator::setPostfix', 'RecursiveTreeIterator::setPrefixPart', 'RecursiveIteratorIterator::valid' ),
			'regexiterator'                   => array( 'RegexIterator::accept', 'IteratorIterator::current', 'RegexIterator::getFlags', 'IteratorIterator::getInnerIterator', 'RegexIterator::getMode', 'RegexIterator::getPregFlags', 'RegexIterator::getRegex', 'IteratorIterator::key', 'FilterIterator::next', 'FilterIterator::rewind', 'RegexIterator::setFlags', 'RegexIterator::setMode', 'RegexIterator::setPregFlags', 'IteratorIterator::valid' ),
			'runtimeexception'                => array( 'Exception::__wakeup' ),
			'sessionhandler'                  => array( 'SessionHandler::close', 'SessionHandler::create_sid', 'SessionHandler::destroy', 'SessionHandler::gc', 'SessionHandler::open', 'SessionHandler::read', 'SessionHandler::validateId', 'SessionHandler::write' ),
			'spldoublylinkedlist'             => array( 'SplDoublyLinkedList::__debugInfo', 'SplDoublyLinkedList::__serialize', 'SplDoublyLinkedList::__unserialize', 'SplDoublyLinkedList::add', 'SplDoublyLinkedList::bottom', 'SplDoublyLinkedList::count', 'SplDoublyLinkedList::current', 'SplDoublyLinkedList::getIteratorMode', 'SplDoublyLinkedList::isEmpty', 'SplDoublyLinkedList::key', 'SplDoublyLinkedList::next', 'SplDoublyLinkedList::offsetExists', 'SplDoublyLinkedList::offsetGet', 'SplDoublyLinkedList::offsetSet', 'SplDoublyLinkedList::offsetUnset', 'SplDoublyLinkedList::pop', 'SplDoublyLinkedList::prev', 'SplDoublyLinkedList::push', 'SplDoublyLinkedList::rewind', 'SplDoublyLinkedList::serialize', 'SplDoublyLinkedList::setIteratorMode', 'SplDoublyLinkedList::shift', 'SplDoublyLinkedList::top', 'SplDoublyLinkedList::unserialize', 'SplDoublyLinkedList::unshift', 'SplDoublyLinkedList::valid' ),
			'splfileinfo'                     => array( 'SplFileInfo::__debugInfo', 'SplFileInfo::getATime', 'SplFileInfo::getBasename', 'SplFileInfo::getCTime', 'SplFileInfo::getExtension', 'SplFileInfo::getFileInfo', 'SplFileInfo::getFilename', 'SplFileInfo::getGroup', 'SplFileInfo::getInode', 'SplFileInfo::getLinkTarget', 'SplFileInfo::getMTime', 'SplFileInfo::getOwner', 'SplFileInfo::getPath', 'SplFileInfo::getPathInfo', 'SplFileInfo::getPathname', 'SplFileInfo::getPerms', 'SplFileInfo::getRealPath', 'SplFileInfo::getSize', 'SplFileInfo::getType', 'SplFileInfo::isDir', 'SplFileInfo::isExecutable', 'SplFileInfo::isFile', 'SplFileInfo::isLink', 'SplFileInfo::isReadable', 'SplFileInfo::isWritable', 'SplFileInfo::openFile', 'SplFileInfo::setFileClass', 'SplFileInfo::setInfoClass' ),
			'splfileobject'                   => array( 'SplFileInfo::__debugInfo', 'SplFileObject::current', 'SplFileObject::eof', 'SplFileObject::fflush', 'SplFileObject::fgetc', 'SplFileObject::fgetcsv', 'SplFileObject::fgets', 'SplFileObject::flock', 'SplFileObject::fpassthru', 'SplFileObject::fputcsv', 'SplFileObject::fread', 'SplFileObject::fscanf', 'SplFileObject::fseek', 'SplFileObject::fstat', 'SplFileObject::ftell', 'SplFileObject::ftruncate', 'SplFileObject::fwrite', 'SplFileInfo::getATime', 'SplFileInfo::getBasename', 'SplFileObject::getChildren', 'SplFileObject::getCsvControl', 'SplFileInfo::getCTime', 'SplFileObject::getCurrentLine', 'SplFileInfo::getExtension', 'SplFileInfo::getFileInfo', 'SplFileInfo::getFilename', 'SplFileObject::getFlags', 'SplFileInfo::getGroup', 'SplFileInfo::getInode', 'SplFileInfo::getLinkTarget', 'SplFileObject::getMaxLineLen', 'SplFileInfo::getMTime', 'SplFileInfo::getOwner', 'SplFileInfo::getPath', 'SplFileInfo::getPathInfo', 'SplFileInfo::getPathname', 'SplFileInfo::getPerms', 'SplFileInfo::getRealPath', 'SplFileInfo::getSize', 'SplFileInfo::getType', 'SplFileObject::hasChildren', 'SplFileInfo::isDir', 'SplFileInfo::isExecutable', 'SplFileInfo::isFile', 'SplFileInfo::isLink', 'SplFileInfo::isReadable', 'SplFileInfo::isWritable', 'SplFileObject::key', 'SplFileObject::next', 'SplFileInfo::openFile', 'SplFileObject::rewind', 'SplFileObject::seek', 'SplFileObject::setCsvControl', 'SplFileInfo::setFileClass', 'SplFileObject::setFlags', 'SplFileInfo::setInfoClass', 'SplFileObject::setMaxLineLen', 'SplFileObject::valid' ),
			'splfixedarray'                   => array( 'SplFixedArray::__wakeup', 'SplFixedArray::count', 'SplFixedArray::fromArray', 'SplFixedArray::getSize', 'SplFixedArray::offsetExists', 'SplFixedArray::offsetGet', 'SplFixedArray::offsetSet', 'SplFixedArray::offsetUnset', 'SplFixedArray::toArray' ),
			'splheap'                         => array( 'SplHeap::__debugInfo', 'SplHeap::compare', 'SplHeap::count', 'SplHeap::current', 'SplHeap::extract', 'SplHeap::insert', 'SplHeap::isCorrupted', 'SplHeap::isEmpty', 'SplHeap::key', 'SplHeap::next', 'SplHeap::recoverFromCorruption', 'SplHeap::rewind', 'SplHeap::top', 'SplHeap::valid' ),
			'splmaxheap'                      => array( 'SplHeap::__debugInfo', 'SplMaxHeap::compare', 'SplHeap::count', 'SplHeap::current', 'SplHeap::extract', 'SplHeap::insert', 'SplHeap::isCorrupted', 'SplHeap::isEmpty', 'SplHeap::key', 'SplHeap::next', 'SplHeap::recoverFromCorruption', 'SplHeap::rewind', 'SplHeap::top', 'SplHeap::valid' ),
			'splminheap'                      => array( 'SplHeap::__debugInfo', 'SplMinHeap::compare', 'SplHeap::count', 'SplHeap::current', 'SplHeap::extract', 'SplHeap::insert', 'SplHeap::isCorrupted', 'SplHeap::isEmpty', 'SplHeap::key', 'SplHeap::next', 'SplHeap::recoverFromCorruption', 'SplHeap::rewind', 'SplHeap::top', 'SplHeap::valid' ),
			'splobjectstorage'                => array( 'SplObjectStorage::__debugInfo', 'SplObjectStorage::__serialize', 'SplObjectStorage::__unserialize', 'SplObjectStorage::addAll', 'SplObjectStorage::attach', 'SplObjectStorage::contains', 'SplObjectStorage::count', 'SplObjectStorage::current', 'SplObjectStorage::detach', 'SplObjectStorage::getHash', 'SplObjectStorage::getInfo', 'SplObjectStorage::key', 'SplObjectStorage::next', 'SplObjectStorage::offsetExists', 'SplObjectStorage::offsetGet', 'SplObjectStorage::offsetSet', 'SplObjectStorage::offsetUnset', 'SplObjectStorage::removeAll', 'SplObjectStorage::removeAllExcept', 'SplObjectStorage::rewind', 'SplObjectStorage::serialize', 'SplObjectStorage::setInfo', 'SplObjectStorage::unserialize', 'SplObjectStorage::valid' ),
			'splpriorityqueue'                => array( 'SplPriorityQueue::__debugInfo', 'SplPriorityQueue::compare', 'SplPriorityQueue::count', 'SplPriorityQueue::current', 'SplPriorityQueue::extract', 'SplPriorityQueue::getExtractFlags', 'SplPriorityQueue::isCorrupted', 'SplPriorityQueue::isEmpty', 'SplPriorityQueue::key', 'SplPriorityQueue::next', 'SplPriorityQueue::rewind', 'SplPriorityQueue::setExtractFlags', 'SplPriorityQueue::top', 'SplPriorityQueue::valid' ),
			'splqueue'                        => array( 'SplDoublyLinkedList::__debugInfo', 'SplDoublyLinkedList::__serialize', 'SplDoublyLinkedList::__unserialize', 'SplDoublyLinkedList::add', 'SplDoublyLinkedList::bottom', 'SplDoublyLinkedList::count', 'SplDoublyLinkedList::current', 'SplQueue::dequeue', 'SplQueue::enqueue', 'SplDoublyLinkedList::getIteratorMode', 'SplDoublyLinkedList::isEmpty', 'SplDoublyLinkedList::key', 'SplDoublyLinkedList::next', 'SplDoublyLinkedList::offsetExists', 'SplDoublyLinkedList::offsetGet', 'SplDoublyLinkedList::offsetSet', 'SplDoublyLinkedList::offsetUnset', 'SplDoublyLinkedList::pop', 'SplDoublyLinkedList::prev', 'SplDoublyLinkedList::push', 'SplDoublyLinkedList::rewind', 'SplDoublyLinkedList::serialize', 'SplDoublyLinkedList::setIteratorMode', 'SplDoublyLinkedList::shift', 'SplDoublyLinkedList::top', 'SplDoublyLinkedList::unserialize', 'SplDoublyLinkedList::unshift', 'SplDoublyLinkedList::valid' ),
			'splstack'                        => array( 'SplDoublyLinkedList::__debugInfo', 'SplDoublyLinkedList::__serialize', 'SplDoublyLinkedList::__unserialize', 'SplDoublyLinkedList::add', 'SplDoublyLinkedList::bottom', 'SplDoublyLinkedList::count', 'SplDoublyLinkedList::current', 'SplDoublyLinkedList::getIteratorMode', 'SplDoublyLinkedList::isEmpty', 'SplDoublyLinkedList::key', 'SplDoublyLinkedList::next', 'SplDoublyLinkedList::offsetExists', 'SplDoublyLinkedList::offsetGet', 'SplDoublyLinkedList::offsetSet', 'SplDoublyLinkedList::offsetUnset', 'SplDoublyLinkedList::pop', 'SplDoublyLinkedList::prev', 'SplDoublyLinkedList::push', 'SplDoublyLinkedList::rewind', 'SplDoublyLinkedList::serialize', 'SplDoublyLinkedList::setIteratorMode', 'SplDoublyLinkedList::shift', 'SplDoublyLinkedList::top', 'SplDoublyLinkedList::unserialize', 'SplDoublyLinkedList::unshift', 'SplDoublyLinkedList::valid' ),
			'spltempfileobject'               => array( 'SplFileInfo::__debugInfo', 'SplFileObject::current', 'SplFileObject::eof', 'SplFileObject::fflush', 'SplFileObject::fgetc', 'SplFileObject::fgetcsv', 'SplFileObject::fgets', 'SplFileObject::flock', 'SplFileObject::fpassthru', 'SplFileObject::fputcsv', 'SplFileObject::fread', 'SplFileObject::fscanf', 'SplFileObject::fseek', 'SplFileObject::fstat', 'SplFileObject::ftell', 'SplFileObject::ftruncate', 'SplFileObject::fwrite', 'SplFileInfo::getATime', 'SplFileInfo::getBasename', 'SplFileObject::getChildren', 'SplFileObject::getCsvControl', 'SplFileInfo::getCTime', 'SplFileObject::getCurrentLine', 'SplFileInfo::getExtension', 'SplFileInfo::getFileInfo', 'SplFileInfo::getFilename', 'SplFileObject::getFlags', 'SplFileInfo::getGroup', 'SplFileInfo::getInode', 'SplFileInfo::getLinkTarget', 'SplFileObject::getMaxLineLen', 'SplFileInfo::getMTime', 'SplFileInfo::getOwner', 'SplFileInfo::getPath', 'SplFileInfo::getPathInfo', 'SplFileInfo::getPathname', 'SplFileInfo::getPerms', 'SplFileInfo::getRealPath', 'SplFileInfo::getSize', 'SplFileInfo::getType', 'SplFileObject::hasChildren', 'SplFileInfo::isDir', 'SplFileInfo::isExecutable', 'SplFileInfo::isFile', 'SplFileInfo::isLink', 'SplFileInfo::isReadable', 'SplFileInfo::isWritable', 'SplFileObject::key', 'SplFileObject::next', 'SplFileInfo::openFile', 'SplFileObject::rewind', 'SplFileObject::seek', 'SplFileObject::setCsvControl', 'SplFileInfo::setFileClass', 'SplFileObject::setFlags', 'SplFileInfo::setInfoClass', 'SplFileObject::setMaxLineLen', 'SplFileObject::valid' ),
			'typeerror'                       => array( 'Error::__wakeup' ),
			'underflowexception'              => array( 'Exception::__wakeup' ),
			'unexpectedvalueexception'        => array( 'Exception::__wakeup' ),
			'unhandledmatcherror'             => array( 'Error::__wakeup' ),
			'valueerror'                      => array( 'Error::__wakeup' ),
		);
	}

	/**
	 * The declaration PHP prints in the deprecation for each method of
	 * tentative_return_methods(), by lowercase Class::method: "... should
	 * either be compatible with <declaration>, or the #[\ReturnTypeWillChange]
	 * attribute should be used". Taken from the deprecation PHP 8.1 raises
	 * for a subclass overriding the method without a return type, by
	 * tests/tools/tentative-return-methods.php. Later versions changed some
	 * return types (bool to true for the ArrayObject and ArrayIterator
	 * sorts, DateTime::modify() without false); PHP 8.1's text is kept, like
	 * every message the proofs record from the first version that prints it.
	 *
	 * @return string[]
	 */
	public static function tentative_return_declarations(): array {
		return array(
			'appenditerator::append'                       => 'AppendIterator::append(Iterator $iterator): void',
			'appenditerator::current'                      => 'AppendIterator::current(): mixed',
			'appenditerator::getarrayiterator'             => 'AppendIterator::getArrayIterator(): ArrayIterator',
			'appenditerator::getiteratorindex'             => 'AppendIterator::getIteratorIndex(): ?int',
			'appenditerator::next'                         => 'AppendIterator::next(): void',
			'appenditerator::rewind'                       => 'AppendIterator::rewind(): void',
			'appenditerator::valid'                        => 'AppendIterator::valid(): bool',
			'arrayiterator::__debuginfo'                   => 'ArrayIterator::__debugInfo(): array',
			'arrayiterator::__serialize'                   => 'ArrayIterator::__serialize(): array',
			'arrayiterator::__unserialize'                 => 'ArrayIterator::__unserialize(array $data): void',
			'arrayiterator::append'                        => 'ArrayIterator::append(mixed $value): void',
			'arrayiterator::asort'                         => 'ArrayIterator::asort(int $flags = SORT_REGULAR): bool',
			'arrayiterator::count'                         => 'ArrayIterator::count(): int',
			'arrayiterator::current'                       => 'ArrayIterator::current(): mixed',
			'arrayiterator::getarraycopy'                  => 'ArrayIterator::getArrayCopy(): array',
			'arrayiterator::getflags'                      => 'ArrayIterator::getFlags(): int',
			'arrayiterator::key'                           => 'ArrayIterator::key(): string|int|null',
			'arrayiterator::ksort'                         => 'ArrayIterator::ksort(int $flags = SORT_REGULAR): bool',
			'arrayiterator::natcasesort'                   => 'ArrayIterator::natcasesort(): bool',
			'arrayiterator::natsort'                       => 'ArrayIterator::natsort(): bool',
			'arrayiterator::next'                          => 'ArrayIterator::next(): void',
			'arrayiterator::offsetexists'                  => 'ArrayIterator::offsetExists(mixed $key): bool',
			'arrayiterator::offsetget'                     => 'ArrayIterator::offsetGet(mixed $key): mixed',
			'arrayiterator::offsetset'                     => 'ArrayIterator::offsetSet(mixed $key, mixed $value): void',
			'arrayiterator::offsetunset'                   => 'ArrayIterator::offsetUnset(mixed $key): void',
			'arrayiterator::rewind'                        => 'ArrayIterator::rewind(): void',
			'arrayiterator::seek'                          => 'ArrayIterator::seek(int $offset): void',
			'arrayiterator::serialize'                     => 'ArrayIterator::serialize(): string',
			'arrayiterator::setflags'                      => 'ArrayIterator::setFlags(int $flags): void',
			'arrayiterator::uasort'                        => 'ArrayIterator::uasort(callable $callback): bool',
			'arrayiterator::uksort'                        => 'ArrayIterator::uksort(callable $callback): bool',
			'arrayiterator::unserialize'                   => 'ArrayIterator::unserialize(string $data): void',
			'arrayiterator::valid'                         => 'ArrayIterator::valid(): bool',
			'arrayobject::__debuginfo'                     => 'ArrayObject::__debugInfo(): array',
			'arrayobject::__serialize'                     => 'ArrayObject::__serialize(): array',
			'arrayobject::__unserialize'                   => 'ArrayObject::__unserialize(array $data): void',
			'arrayobject::append'                          => 'ArrayObject::append(mixed $value): void',
			'arrayobject::asort'                           => 'ArrayObject::asort(int $flags = SORT_REGULAR): bool',
			'arrayobject::count'                           => 'ArrayObject::count(): int',
			'arrayobject::exchangearray'                   => 'ArrayObject::exchangeArray(object|array $array): array',
			'arrayobject::getarraycopy'                    => 'ArrayObject::getArrayCopy(): array',
			'arrayobject::getflags'                        => 'ArrayObject::getFlags(): int',
			'arrayobject::getiterator'                     => 'ArrayObject::getIterator(): Iterator',
			'arrayobject::getiteratorclass'                => 'ArrayObject::getIteratorClass(): string',
			'arrayobject::ksort'                           => 'ArrayObject::ksort(int $flags = SORT_REGULAR): bool',
			'arrayobject::natcasesort'                     => 'ArrayObject::natcasesort(): bool',
			'arrayobject::natsort'                         => 'ArrayObject::natsort(): bool',
			'arrayobject::offsetexists'                    => 'ArrayObject::offsetExists(mixed $key): bool',
			'arrayobject::offsetget'                       => 'ArrayObject::offsetGet(mixed $key): mixed',
			'arrayobject::offsetset'                       => 'ArrayObject::offsetSet(mixed $key, mixed $value): void',
			'arrayobject::offsetunset'                     => 'ArrayObject::offsetUnset(mixed $key): void',
			'arrayobject::serialize'                       => 'ArrayObject::serialize(): string',
			'arrayobject::setflags'                        => 'ArrayObject::setFlags(int $flags): void',
			'arrayobject::setiteratorclass'                => 'ArrayObject::setIteratorClass(string $iteratorClass): void',
			'arrayobject::uasort'                          => 'ArrayObject::uasort(callable $callback): bool',
			'arrayobject::uksort'                          => 'ArrayObject::uksort(callable $callback): bool',
			'arrayobject::unserialize'                     => 'ArrayObject::unserialize(string $data): void',
			'cachingiterator::count'                       => 'CachingIterator::count(): int',
			'cachingiterator::getcache'                    => 'CachingIterator::getCache(): array',
			'cachingiterator::getflags'                    => 'CachingIterator::getFlags(): int',
			'cachingiterator::hasnext'                     => 'CachingIterator::hasNext(): bool',
			'cachingiterator::next'                        => 'CachingIterator::next(): void',
			'cachingiterator::offsetexists'                => 'CachingIterator::offsetExists($key): bool',
			'cachingiterator::offsetget'                   => 'CachingIterator::offsetGet($key): mixed',
			'cachingiterator::offsetset'                   => 'CachingIterator::offsetSet($key, mixed $value): void',
			'cachingiterator::offsetunset'                 => 'CachingIterator::offsetUnset($key): void',
			'cachingiterator::rewind'                      => 'CachingIterator::rewind(): void',
			'cachingiterator::setflags'                    => 'CachingIterator::setFlags(int $flags): void',
			'cachingiterator::valid'                       => 'CachingIterator::valid(): bool',
			'callbackfilteriterator::accept'               => 'CallbackFilterIterator::accept(): bool',
			'dateinterval::__set_state'                    => 'DateInterval::__set_state(array $array): DateInterval',
			'dateinterval::__wakeup'                       => 'DateInterval::__wakeup(): void',
			'dateinterval::createfromdatestring'           => 'DateInterval::createFromDateString(string $datetime): DateInterval|false',
			'dateinterval::format'                         => 'DateInterval::format(string $format): string',
			'dateperiod::__set_state'                      => 'DatePeriod::__set_state(array $array): DatePeriod',
			'dateperiod::__wakeup'                         => 'DatePeriod::__wakeup(): void',
			'dateperiod::getdateinterval'                  => 'DatePeriod::getDateInterval(): DateInterval',
			'dateperiod::getenddate'                       => 'DatePeriod::getEndDate(): ?DateTimeInterface',
			'dateperiod::getrecurrences'                   => 'DatePeriod::getRecurrences(): ?int',
			'dateperiod::getstartdate'                     => 'DatePeriod::getStartDate(): DateTimeInterface',
			'datetime::__set_state'                        => 'DateTime::__set_state(array $array): DateTime',
			'datetime::__wakeup'                           => 'DateTime::__wakeup(): void',
			'datetime::add'                                => 'DateTime::add(DateInterval $interval): DateTime',
			'datetime::createfromformat'                   => 'DateTime::createFromFormat(string $format, string $datetime, ?DateTimeZone $timezone = null): DateTime|false',
			'datetime::createfromimmutable'                => 'DateTime::createFromImmutable(DateTimeImmutable $object): DateTime',
			'datetime::diff'                               => 'DateTime::diff(DateTimeInterface $targetObject, bool $absolute = false): DateInterval',
			'datetime::format'                             => 'DateTime::format(string $format): string',
			'datetime::getlasterrors'                      => 'DateTime::getLastErrors(): array|false',
			'datetime::getoffset'                          => 'DateTime::getOffset(): int',
			'datetime::gettimestamp'                       => 'DateTime::getTimestamp(): int',
			'datetime::gettimezone'                        => 'DateTime::getTimezone(): DateTimeZone|false',
			'datetime::modify'                             => 'DateTime::modify(string $modifier): DateTime|false',
			'datetime::setdate'                            => 'DateTime::setDate(int $year, int $month, int $day): DateTime',
			'datetime::setisodate'                         => 'DateTime::setISODate(int $year, int $week, int $dayOfWeek = 1): DateTime',
			'datetime::settime'                            => 'DateTime::setTime(int $hour, int $minute, int $second = 0, int $microsecond = 0): DateTime',
			'datetime::settimestamp'                       => 'DateTime::setTimestamp(int $timestamp): DateTime',
			'datetime::settimezone'                        => 'DateTime::setTimezone(DateTimeZone $timezone): DateTime',
			'datetime::sub'                                => 'DateTime::sub(DateInterval $interval): DateTime',
			'datetimeimmutable::__set_state'               => 'DateTimeImmutable::__set_state(array $array): DateTimeImmutable',
			'datetimeimmutable::__wakeup'                  => 'DateTimeImmutable::__wakeup(): void',
			'datetimeimmutable::add'                       => 'DateTimeImmutable::add(DateInterval $interval): DateTimeImmutable',
			'datetimeimmutable::createfromformat'          => 'DateTimeImmutable::createFromFormat(string $format, string $datetime, ?DateTimeZone $timezone = null): DateTimeImmutable|false',
			'datetimeimmutable::createfrommutable'         => 'DateTimeImmutable::createFromMutable(DateTime $object): DateTimeImmutable',
			'datetimeimmutable::diff'                      => 'DateTimeImmutable::diff(DateTimeInterface $targetObject, bool $absolute = false): DateInterval',
			'datetimeimmutable::format'                    => 'DateTimeImmutable::format(string $format): string',
			'datetimeimmutable::getlasterrors'             => 'DateTimeImmutable::getLastErrors(): array|false',
			'datetimeimmutable::getoffset'                 => 'DateTimeImmutable::getOffset(): int',
			'datetimeimmutable::gettimestamp'              => 'DateTimeImmutable::getTimestamp(): int',
			'datetimeimmutable::gettimezone'               => 'DateTimeImmutable::getTimezone(): DateTimeZone|false',
			'datetimeimmutable::modify'                    => 'DateTimeImmutable::modify(string $modifier): DateTimeImmutable|false',
			'datetimeimmutable::setdate'                   => 'DateTimeImmutable::setDate(int $year, int $month, int $day): DateTimeImmutable',
			'datetimeimmutable::setisodate'                => 'DateTimeImmutable::setISODate(int $year, int $week, int $dayOfWeek = 1): DateTimeImmutable',
			'datetimeimmutable::settime'                   => 'DateTimeImmutable::setTime(int $hour, int $minute, int $second = 0, int $microsecond = 0): DateTimeImmutable',
			'datetimeimmutable::settimestamp'              => 'DateTimeImmutable::setTimestamp(int $timestamp): DateTimeImmutable',
			'datetimeimmutable::settimezone'               => 'DateTimeImmutable::setTimezone(DateTimeZone $timezone): DateTimeImmutable',
			'datetimeimmutable::sub'                       => 'DateTimeImmutable::sub(DateInterval $interval): DateTimeImmutable',
			'datetimezone::__set_state'                    => 'DateTimeZone::__set_state(array $array): DateTimeZone',
			'datetimezone::__wakeup'                       => 'DateTimeZone::__wakeup(): void',
			'datetimezone::getlocation'                    => 'DateTimeZone::getLocation(): array|false',
			'datetimezone::getname'                        => 'DateTimeZone::getName(): string',
			'datetimezone::getoffset'                      => 'DateTimeZone::getOffset(DateTimeInterface $datetime): int',
			'datetimezone::gettransitions'                 => 'DateTimeZone::getTransitions(int $timestampBegin = PHP_INT_MIN, int $timestampEnd = PHP_INT_MAX): array|false',
			'datetimezone::listabbreviations'              => 'DateTimeZone::listAbbreviations(): array',
			'datetimezone::listidentifiers'                => 'DateTimeZone::listIdentifiers(int $timezoneGroup = DateTimeZone::ALL, ?string $countryCode = null): array',
			'directory::close'                             => 'Directory::close(): void',
			'directory::read'                              => 'Directory::read(): string|false',
			'directory::rewind'                            => 'Directory::rewind(): void',
			'directoryiterator::current'                   => 'DirectoryIterator::current(): mixed',
			'directoryiterator::getbasename'               => 'DirectoryIterator::getBasename(string $suffix = ""): string',
			'directoryiterator::getextension'              => 'DirectoryIterator::getExtension(): string',
			'directoryiterator::getfilename'               => 'DirectoryIterator::getFilename(): string',
			'directoryiterator::isdot'                     => 'DirectoryIterator::isDot(): bool',
			'directoryiterator::key'                       => 'DirectoryIterator::key(): mixed',
			'directoryiterator::next'                      => 'DirectoryIterator::next(): void',
			'directoryiterator::rewind'                    => 'DirectoryIterator::rewind(): void',
			'directoryiterator::seek'                      => 'DirectoryIterator::seek(int $offset): void',
			'directoryiterator::valid'                     => 'DirectoryIterator::valid(): bool',
			'emptyiterator::current'                       => 'EmptyIterator::current(): never',
			'emptyiterator::key'                           => 'EmptyIterator::key(): never',
			'emptyiterator::next'                          => 'EmptyIterator::next(): void',
			'emptyiterator::rewind'                        => 'EmptyIterator::rewind(): void',
			'emptyiterator::valid'                         => 'EmptyIterator::valid(): bool',
			'error::__wakeup'                              => 'Error::__wakeup(): void',
			'exception::__wakeup'                          => 'Exception::__wakeup(): void',
			'filesystemiterator::current'                  => 'FilesystemIterator::current(): SplFileInfo|FilesystemIterator|string',
			'filesystemiterator::getflags'                 => 'FilesystemIterator::getFlags(): int',
			'filesystemiterator::key'                      => 'FilesystemIterator::key(): string',
			'filesystemiterator::rewind'                   => 'FilesystemIterator::rewind(): void',
			'filesystemiterator::setflags'                 => 'FilesystemIterator::setFlags(int $flags): void',
			'filteriterator::accept'                       => 'FilterIterator::accept(): bool',
			'filteriterator::next'                         => 'FilterIterator::next(): void',
			'filteriterator::rewind'                       => 'FilterIterator::rewind(): void',
			'globiterator::count'                          => 'GlobIterator::count(): int',
			'infiniteiterator::next'                       => 'InfiniteIterator::next(): void',
			'iteratoriterator::current'                    => 'IteratorIterator::current(): mixed',
			'iteratoriterator::getinneriterator'           => 'IteratorIterator::getInnerIterator(): ?Iterator',
			'iteratoriterator::key'                        => 'IteratorIterator::key(): mixed',
			'iteratoriterator::next'                       => 'IteratorIterator::next(): void',
			'iteratoriterator::rewind'                     => 'IteratorIterator::rewind(): void',
			'iteratoriterator::valid'                      => 'IteratorIterator::valid(): bool',
			'limititerator::getposition'                   => 'LimitIterator::getPosition(): int',
			'limititerator::next'                          => 'LimitIterator::next(): void',
			'limititerator::rewind'                        => 'LimitIterator::rewind(): void',
			'limititerator::seek'                          => 'LimitIterator::seek(int $offset): int',
			'limititerator::valid'                         => 'LimitIterator::valid(): bool',
			'multipleiterator::__debuginfo'                => 'MultipleIterator::__debugInfo(): array',
			'multipleiterator::attachiterator'             => 'MultipleIterator::attachIterator(Iterator $iterator, string|int|null $info = null): void',
			'multipleiterator::containsiterator'           => 'MultipleIterator::containsIterator(Iterator $iterator): bool',
			'multipleiterator::countiterators'             => 'MultipleIterator::countIterators(): int',
			'multipleiterator::current'                    => 'MultipleIterator::current(): array',
			'multipleiterator::detachiterator'             => 'MultipleIterator::detachIterator(Iterator $iterator): void',
			'multipleiterator::getflags'                   => 'MultipleIterator::getFlags(): int',
			'multipleiterator::key'                        => 'MultipleIterator::key(): array',
			'multipleiterator::next'                       => 'MultipleIterator::next(): void',
			'multipleiterator::rewind'                     => 'MultipleIterator::rewind(): void',
			'multipleiterator::setflags'                   => 'MultipleIterator::setFlags(int $flags): void',
			'multipleiterator::valid'                      => 'MultipleIterator::valid(): bool',
			'norewinditerator::current'                    => 'NoRewindIterator::current(): mixed',
			'norewinditerator::key'                        => 'NoRewindIterator::key(): mixed',
			'norewinditerator::next'                       => 'NoRewindIterator::next(): void',
			'norewinditerator::rewind'                     => 'NoRewindIterator::rewind(): void',
			'norewinditerator::valid'                      => 'NoRewindIterator::valid(): bool',
			'parentiterator::accept'                       => 'ParentIterator::accept(): bool',
			'php_user_filter::filter'                      => 'php_user_filter::filter($in, $out, &$consumed, bool $closing): int',
			'php_user_filter::onclose'                     => 'php_user_filter::onClose(): void',
			'php_user_filter::oncreate'                    => 'php_user_filter::onCreate(): bool',
			'recursivearrayiterator::getchildren'          => 'RecursiveArrayIterator::getChildren(): ?RecursiveArrayIterator',
			'recursivearrayiterator::haschildren'          => 'RecursiveArrayIterator::hasChildren(): bool',
			'recursivecachingiterator::getchildren'        => 'RecursiveCachingIterator::getChildren(): ?RecursiveCachingIterator',
			'recursivecachingiterator::haschildren'        => 'RecursiveCachingIterator::hasChildren(): bool',
			'recursivecallbackfilteriterator::getchildren' => 'RecursiveCallbackFilterIterator::getChildren(): RecursiveCallbackFilterIterator',
			'recursivecallbackfilteriterator::haschildren' => 'RecursiveCallbackFilterIterator::hasChildren(): bool',
			'recursivedirectoryiterator::getchildren'      => 'RecursiveDirectoryIterator::getChildren(): RecursiveDirectoryIterator',
			'recursivedirectoryiterator::getsubpath'       => 'RecursiveDirectoryIterator::getSubPath(): string',
			'recursivedirectoryiterator::getsubpathname'   => 'RecursiveDirectoryIterator::getSubPathname(): string',
			'recursivedirectoryiterator::haschildren'      => 'RecursiveDirectoryIterator::hasChildren(bool $allowLinks = false): bool',
			'recursivefilteriterator::getchildren'         => 'RecursiveFilterIterator::getChildren(): ?RecursiveFilterIterator',
			'recursivefilteriterator::haschildren'         => 'RecursiveFilterIterator::hasChildren(): bool',
			'recursiveiteratoriterator::beginchildren'     => 'RecursiveIteratorIterator::beginChildren(): void',
			'recursiveiteratoriterator::beginiteration'    => 'RecursiveIteratorIterator::beginIteration(): void',
			'recursiveiteratoriterator::callgetchildren'   => 'RecursiveIteratorIterator::callGetChildren(): ?RecursiveIterator',
			'recursiveiteratoriterator::callhaschildren'   => 'RecursiveIteratorIterator::callHasChildren(): bool',
			'recursiveiteratoriterator::current'           => 'RecursiveIteratorIterator::current(): mixed',
			'recursiveiteratoriterator::endchildren'       => 'RecursiveIteratorIterator::endChildren(): void',
			'recursiveiteratoriterator::enditeration'      => 'RecursiveIteratorIterator::endIteration(): void',
			'recursiveiteratoriterator::getdepth'          => 'RecursiveIteratorIterator::getDepth(): int',
			'recursiveiteratoriterator::getinneriterator'  => 'RecursiveIteratorIterator::getInnerIterator(): RecursiveIterator',
			'recursiveiteratoriterator::getmaxdepth'       => 'RecursiveIteratorIterator::getMaxDepth(): int|false',
			'recursiveiteratoriterator::getsubiterator'    => 'RecursiveIteratorIterator::getSubIterator(?int $level = null): ?RecursiveIterator',
			'recursiveiteratoriterator::key'               => 'RecursiveIteratorIterator::key(): mixed',
			'recursiveiteratoriterator::next'              => 'RecursiveIteratorIterator::next(): void',
			'recursiveiteratoriterator::nextelement'       => 'RecursiveIteratorIterator::nextElement(): void',
			'recursiveiteratoriterator::rewind'            => 'RecursiveIteratorIterator::rewind(): void',
			'recursiveiteratoriterator::setmaxdepth'       => 'RecursiveIteratorIterator::setMaxDepth(int $maxDepth = -1): void',
			'recursiveiteratoriterator::valid'             => 'RecursiveIteratorIterator::valid(): bool',
			'recursiveregexiterator::accept'               => 'RecursiveRegexIterator::accept(): bool',
			'recursiveregexiterator::getchildren'          => 'RecursiveRegexIterator::getChildren(): RecursiveRegexIterator',
			'recursiveregexiterator::haschildren'          => 'RecursiveRegexIterator::hasChildren(): bool',
			'recursivetreeiterator::current'               => 'RecursiveTreeIterator::current(): mixed',
			'recursivetreeiterator::getentry'              => 'RecursiveTreeIterator::getEntry(): string',
			'recursivetreeiterator::getpostfix'            => 'RecursiveTreeIterator::getPostfix(): string',
			'recursivetreeiterator::getprefix'             => 'RecursiveTreeIterator::getPrefix(): string',
			'recursivetreeiterator::key'                   => 'RecursiveTreeIterator::key(): mixed',
			'recursivetreeiterator::setpostfix'            => 'RecursiveTreeIterator::setPostfix(string $postfix): void',
			'recursivetreeiterator::setprefixpart'         => 'RecursiveTreeIterator::setPrefixPart(int $part, string $value): void',
			'regexiterator::accept'                        => 'RegexIterator::accept(): bool',
			'regexiterator::getflags'                      => 'RegexIterator::getFlags(): int',
			'regexiterator::getmode'                       => 'RegexIterator::getMode(): int',
			'regexiterator::getpregflags'                  => 'RegexIterator::getPregFlags(): int',
			'regexiterator::getregex'                      => 'RegexIterator::getRegex(): string',
			'regexiterator::setflags'                      => 'RegexIterator::setFlags(int $flags): void',
			'regexiterator::setmode'                       => 'RegexIterator::setMode(int $mode): void',
			'regexiterator::setpregflags'                  => 'RegexIterator::setPregFlags(int $pregFlags): void',
			'sessionhandler::close'                        => 'SessionHandler::close(): bool',
			'sessionhandler::create_sid'                   => 'SessionHandler::create_sid(): string',
			'sessionhandler::destroy'                      => 'SessionHandler::destroy(string $id): bool',
			'sessionhandler::gc'                           => 'SessionHandler::gc(int $max_lifetime): int|false',
			'sessionhandler::open'                         => 'SessionHandler::open(string $path, string $name): bool',
			'sessionhandler::read'                         => 'SessionHandler::read(string $id): string|false',
			'sessionhandler::write'                        => 'SessionHandler::write(string $id, string $data): bool',
			'spldoublylinkedlist::__debuginfo'             => 'SplDoublyLinkedList::__debugInfo(): array',
			'spldoublylinkedlist::__serialize'             => 'SplDoublyLinkedList::__serialize(): array',
			'spldoublylinkedlist::__unserialize'           => 'SplDoublyLinkedList::__unserialize(array $data): void',
			'spldoublylinkedlist::add'                     => 'SplDoublyLinkedList::add(int $index, mixed $value): void',
			'spldoublylinkedlist::bottom'                  => 'SplDoublyLinkedList::bottom(): mixed',
			'spldoublylinkedlist::count'                   => 'SplDoublyLinkedList::count(): int',
			'spldoublylinkedlist::current'                 => 'SplDoublyLinkedList::current(): mixed',
			'spldoublylinkedlist::getiteratormode'         => 'SplDoublyLinkedList::getIteratorMode(): int',
			'spldoublylinkedlist::isempty'                 => 'SplDoublyLinkedList::isEmpty(): bool',
			'spldoublylinkedlist::key'                     => 'SplDoublyLinkedList::key(): int',
			'spldoublylinkedlist::next'                    => 'SplDoublyLinkedList::next(): void',
			'spldoublylinkedlist::offsetexists'            => 'SplDoublyLinkedList::offsetExists($index): bool',
			'spldoublylinkedlist::offsetget'               => 'SplDoublyLinkedList::offsetGet($index): mixed',
			'spldoublylinkedlist::offsetset'               => 'SplDoublyLinkedList::offsetSet($index, mixed $value): void',
			'spldoublylinkedlist::offsetunset'             => 'SplDoublyLinkedList::offsetUnset($index): void',
			'spldoublylinkedlist::pop'                     => 'SplDoublyLinkedList::pop(): mixed',
			'spldoublylinkedlist::prev'                    => 'SplDoublyLinkedList::prev(): void',
			'spldoublylinkedlist::push'                    => 'SplDoublyLinkedList::push(mixed $value): void',
			'spldoublylinkedlist::rewind'                  => 'SplDoublyLinkedList::rewind(): void',
			'spldoublylinkedlist::serialize'               => 'SplDoublyLinkedList::serialize(): string',
			'spldoublylinkedlist::setiteratormode'         => 'SplDoublyLinkedList::setIteratorMode(int $mode): int',
			'spldoublylinkedlist::shift'                   => 'SplDoublyLinkedList::shift(): mixed',
			'spldoublylinkedlist::top'                     => 'SplDoublyLinkedList::top(): mixed',
			'spldoublylinkedlist::unserialize'             => 'SplDoublyLinkedList::unserialize(string $data): void',
			'spldoublylinkedlist::unshift'                 => 'SplDoublyLinkedList::unshift(mixed $value): void',
			'spldoublylinkedlist::valid'                   => 'SplDoublyLinkedList::valid(): bool',
			'splfileinfo::__debuginfo'                     => 'SplFileInfo::__debugInfo(): array',
			'splfileinfo::getatime'                        => 'SplFileInfo::getATime(): int|false',
			'splfileinfo::getbasename'                     => 'SplFileInfo::getBasename(string $suffix = ""): string',
			'splfileinfo::getctime'                        => 'SplFileInfo::getCTime(): int|false',
			'splfileinfo::getextension'                    => 'SplFileInfo::getExtension(): string',
			'splfileinfo::getfileinfo'                     => 'SplFileInfo::getFileInfo(?string $class = null): SplFileInfo',
			'splfileinfo::getfilename'                     => 'SplFileInfo::getFilename(): string',
			'splfileinfo::getgroup'                        => 'SplFileInfo::getGroup(): int|false',
			'splfileinfo::getinode'                        => 'SplFileInfo::getInode(): int|false',
			'splfileinfo::getlinktarget'                   => 'SplFileInfo::getLinkTarget(): string|false',
			'splfileinfo::getmtime'                        => 'SplFileInfo::getMTime(): int|false',
			'splfileinfo::getowner'                        => 'SplFileInfo::getOwner(): int|false',
			'splfileinfo::getpath'                         => 'SplFileInfo::getPath(): string',
			'splfileinfo::getpathinfo'                     => 'SplFileInfo::getPathInfo(?string $class = null): ?SplFileInfo',
			'splfileinfo::getpathname'                     => 'SplFileInfo::getPathname(): string',
			'splfileinfo::getperms'                        => 'SplFileInfo::getPerms(): int|false',
			'splfileinfo::getrealpath'                     => 'SplFileInfo::getRealPath(): string|false',
			'splfileinfo::getsize'                         => 'SplFileInfo::getSize(): int|false',
			'splfileinfo::gettype'                         => 'SplFileInfo::getType(): string|false',
			'splfileinfo::isdir'                           => 'SplFileInfo::isDir(): bool',
			'splfileinfo::isexecutable'                    => 'SplFileInfo::isExecutable(): bool',
			'splfileinfo::isfile'                          => 'SplFileInfo::isFile(): bool',
			'splfileinfo::islink'                          => 'SplFileInfo::isLink(): bool',
			'splfileinfo::isreadable'                      => 'SplFileInfo::isReadable(): bool',
			'splfileinfo::iswritable'                      => 'SplFileInfo::isWritable(): bool',
			'splfileinfo::openfile'                        => 'SplFileInfo::openFile(string $mode = "r", bool $useIncludePath = false, $context = null): SplFileObject',
			'splfileinfo::setfileclass'                    => 'SplFileInfo::setFileClass(string $class = SplFileObject::class): void',
			'splfileinfo::setinfoclass'                    => 'SplFileInfo::setInfoClass(string $class = SplFileInfo::class): void',
			'splfileobject::current'                       => 'SplFileObject::current(): array|string|false',
			'splfileobject::eof'                           => 'SplFileObject::eof(): bool',
			'splfileobject::fflush'                        => 'SplFileObject::fflush(): bool',
			'splfileobject::fgetc'                         => 'SplFileObject::fgetc(): string|false',
			'splfileobject::fgetcsv'                       => 'SplFileObject::fgetcsv(string $separator = ",", string $enclosure = "\\"", string $escape = "\\\\"): array|false',
			'splfileobject::fgets'                         => 'SplFileObject::fgets(): string',
			'splfileobject::flock'                         => 'SplFileObject::flock(int $operation, &$wouldBlock = null): bool',
			'splfileobject::fpassthru'                     => 'SplFileObject::fpassthru(): int',
			'splfileobject::fputcsv'                       => 'SplFileObject::fputcsv(array $fields, string $separator = ",", string $enclosure = "\\"", string $escape = "\\\\", string $eol = "\\n"): int|false',
			'splfileobject::fread'                         => 'SplFileObject::fread(int $length): string|false',
			'splfileobject::fscanf'                        => 'SplFileObject::fscanf(string $format, mixed &...$vars): array|int|null',
			'splfileobject::fseek'                         => 'SplFileObject::fseek(int $offset, int $whence = SEEK_SET): int',
			'splfileobject::fstat'                         => 'SplFileObject::fstat(): array',
			'splfileobject::ftell'                         => 'SplFileObject::ftell(): int|false',
			'splfileobject::ftruncate'                     => 'SplFileObject::ftruncate(int $size): bool',
			'splfileobject::fwrite'                        => 'SplFileObject::fwrite(string $data, int $length = 0): int|false',
			'splfileobject::getchildren'                   => 'SplFileObject::getChildren(): ?RecursiveIterator',
			'splfileobject::getcsvcontrol'                 => 'SplFileObject::getCsvControl(): array',
			'splfileobject::getcurrentline'                => 'SplFileObject::getCurrentLine(): string',
			'splfileobject::getflags'                      => 'SplFileObject::getFlags(): int',
			'splfileobject::getmaxlinelen'                 => 'SplFileObject::getMaxLineLen(): int',
			'splfileobject::haschildren'                   => 'SplFileObject::hasChildren(): bool',
			'splfileobject::key'                           => 'SplFileObject::key(): int',
			'splfileobject::next'                          => 'SplFileObject::next(): void',
			'splfileobject::rewind'                        => 'SplFileObject::rewind(): void',
			'splfileobject::seek'                          => 'SplFileObject::seek(int $line): void',
			'splfileobject::setcsvcontrol'                 => 'SplFileObject::setCsvControl(string $separator = ",", string $enclosure = "\\"", string $escape = "\\\\"): void',
			'splfileobject::setflags'                      => 'SplFileObject::setFlags(int $flags): void',
			'splfileobject::setmaxlinelen'                 => 'SplFileObject::setMaxLineLen(int $maxLength): void',
			'splfileobject::valid'                         => 'SplFileObject::valid(): bool',
			'splfixedarray::__wakeup'                      => 'SplFixedArray::__wakeup(): void',
			'splfixedarray::count'                         => 'SplFixedArray::count(): int',
			'splfixedarray::fromarray'                     => 'SplFixedArray::fromArray(array $array, bool $preserveKeys = true): SplFixedArray',
			'splfixedarray::getsize'                       => 'SplFixedArray::getSize(): int',
			'splfixedarray::offsetexists'                  => 'SplFixedArray::offsetExists($index): bool',
			'splfixedarray::offsetget'                     => 'SplFixedArray::offsetGet($index): mixed',
			'splfixedarray::offsetset'                     => 'SplFixedArray::offsetSet($index, mixed $value): void',
			'splfixedarray::offsetunset'                   => 'SplFixedArray::offsetUnset($index): void',
			'splfixedarray::toarray'                       => 'SplFixedArray::toArray(): array',
			'splheap::__debuginfo'                         => 'SplHeap::__debugInfo(): array',
			'splheap::compare'                             => 'SplHeap::compare(mixed $value1, mixed $value2): int',
			'splheap::count'                               => 'SplHeap::count(): int',
			'splheap::current'                             => 'SplHeap::current(): mixed',
			'splheap::extract'                             => 'SplHeap::extract(): mixed',
			'splheap::insert'                              => 'SplHeap::insert(mixed $value): bool',
			'splheap::iscorrupted'                         => 'SplHeap::isCorrupted(): bool',
			'splheap::isempty'                             => 'SplHeap::isEmpty(): bool',
			'splheap::key'                                 => 'SplHeap::key(): int',
			'splheap::next'                                => 'SplHeap::next(): void',
			'splheap::recoverfromcorruption'               => 'SplHeap::recoverFromCorruption(): bool',
			'splheap::rewind'                              => 'SplHeap::rewind(): void',
			'splheap::top'                                 => 'SplHeap::top(): mixed',
			'splheap::valid'                               => 'SplHeap::valid(): bool',
			'splmaxheap::compare'                          => 'SplMaxHeap::compare(mixed $value1, mixed $value2): int',
			'splminheap::compare'                          => 'SplMinHeap::compare(mixed $value1, mixed $value2): int',
			'splobjectstorage::__debuginfo'                => 'SplObjectStorage::__debugInfo(): array',
			'splobjectstorage::__serialize'                => 'SplObjectStorage::__serialize(): array',
			'splobjectstorage::__unserialize'              => 'SplObjectStorage::__unserialize(array $data): void',
			'splobjectstorage::addall'                     => 'SplObjectStorage::addAll(SplObjectStorage $storage): int',
			'splobjectstorage::attach'                     => 'SplObjectStorage::attach(object $object, mixed $info = null): void',
			'splobjectstorage::contains'                   => 'SplObjectStorage::contains(object $object): bool',
			'splobjectstorage::count'                      => 'SplObjectStorage::count(int $mode = COUNT_NORMAL): int',
			'splobjectstorage::current'                    => 'SplObjectStorage::current(): object',
			'splobjectstorage::detach'                     => 'SplObjectStorage::detach(object $object): void',
			'splobjectstorage::gethash'                    => 'SplObjectStorage::getHash(object $object): string',
			'splobjectstorage::getinfo'                    => 'SplObjectStorage::getInfo(): mixed',
			'splobjectstorage::key'                        => 'SplObjectStorage::key(): int',
			'splobjectstorage::next'                       => 'SplObjectStorage::next(): void',
			'splobjectstorage::offsetexists'               => 'SplObjectStorage::offsetExists($object): bool',
			'splobjectstorage::offsetget'                  => 'SplObjectStorage::offsetGet($object): mixed',
			'splobjectstorage::offsetset'                  => 'SplObjectStorage::offsetSet($object, mixed $info = null): void',
			'splobjectstorage::offsetunset'                => 'SplObjectStorage::offsetUnset($object): void',
			'splobjectstorage::removeall'                  => 'SplObjectStorage::removeAll(SplObjectStorage $storage): int',
			'splobjectstorage::removeallexcept'            => 'SplObjectStorage::removeAllExcept(SplObjectStorage $storage): int',
			'splobjectstorage::rewind'                     => 'SplObjectStorage::rewind(): void',
			'splobjectstorage::serialize'                  => 'SplObjectStorage::serialize(): string',
			'splobjectstorage::setinfo'                    => 'SplObjectStorage::setInfo(mixed $info): void',
			'splobjectstorage::unserialize'                => 'SplObjectStorage::unserialize(string $data): void',
			'splobjectstorage::valid'                      => 'SplObjectStorage::valid(): bool',
			'splpriorityqueue::__debuginfo'                => 'SplPriorityQueue::__debugInfo(): array',
			'splpriorityqueue::compare'                    => 'SplPriorityQueue::compare(mixed $priority1, mixed $priority2): int',
			'splpriorityqueue::count'                      => 'SplPriorityQueue::count(): int',
			'splpriorityqueue::current'                    => 'SplPriorityQueue::current(): mixed',
			'splpriorityqueue::extract'                    => 'SplPriorityQueue::extract(): mixed',
			'splpriorityqueue::getextractflags'            => 'SplPriorityQueue::getExtractFlags(): int',
			'splpriorityqueue::iscorrupted'                => 'SplPriorityQueue::isCorrupted(): bool',
			'splpriorityqueue::isempty'                    => 'SplPriorityQueue::isEmpty(): bool',
			'splpriorityqueue::key'                        => 'SplPriorityQueue::key(): int',
			'splpriorityqueue::next'                       => 'SplPriorityQueue::next(): void',
			'splpriorityqueue::rewind'                     => 'SplPriorityQueue::rewind(): void',
			'splpriorityqueue::setextractflags'            => 'SplPriorityQueue::setExtractFlags(int $flags): int',
			'splpriorityqueue::top'                        => 'SplPriorityQueue::top(): mixed',
			'splpriorityqueue::valid'                      => 'SplPriorityQueue::valid(): bool',
			'splqueue::dequeue'                            => 'SplQueue::dequeue(): mixed',
			'splqueue::enqueue'                            => 'SplQueue::enqueue(mixed $value): void',
		);
	}

	/**
	 * How the declarations PHP prints for tentative return types changed after
	 * 8.1, by the version that changed them (only keys of
	 * tentative_return_declarations(), plus methods added later). Generated by
	 * running tests/tools/tentative-return-methods.php on php:8.1-cli to
	 * php:8.6-cli and keeping each version's differences from the one before.
	 *
	 * @return array Version => lowercase Class::method => declaration.
	 */
	public static function tentative_return_declaration_changes(): array {
		return array(
			'8.2' => array(
				'datetime::createfromimmutable'        => 'DateTime::createFromImmutable(DateTimeImmutable $object): static',
				'datetimeimmutable::createfrommutable' => 'DateTimeImmutable::createFromMutable(DateTime $object): static',
				'emptyiterator::valid'                 => 'EmptyIterator::valid(): false',
				'splfileobject::getchildren'           => 'SplFileObject::getChildren(): null',
				'splfileobject::haschildren'           => 'SplFileObject::hasChildren(): false',
			),
			'8.3' => array(
				'arrayiterator::asort'       => 'ArrayIterator::asort(int $flags = SORT_REGULAR): true',
				'arrayiterator::ksort'       => 'ArrayIterator::ksort(int $flags = SORT_REGULAR): true',
				'arrayiterator::natcasesort' => 'ArrayIterator::natcasesort(): true',
				'arrayiterator::natsort'     => 'ArrayIterator::natsort(): true',
				'arrayiterator::uasort'      => 'ArrayIterator::uasort(callable $callback): true',
				'arrayiterator::uksort'      => 'ArrayIterator::uksort(callable $callback): true',
				'arrayobject::asort'         => 'ArrayObject::asort(int $flags = SORT_REGULAR): true',
				'arrayobject::ksort'         => 'ArrayObject::ksort(int $flags = SORT_REGULAR): true',
				'arrayobject::natcasesort'   => 'ArrayObject::natcasesort(): true',
				'arrayobject::natsort'       => 'ArrayObject::natsort(): true',
				'arrayobject::uasort'        => 'ArrayObject::uasort(callable $callback): true',
				'arrayobject::uksort'        => 'ArrayObject::uksort(callable $callback): true',
			),
			'8.4' => array(
				'dateinterval::createfromdatestring' => 'DateInterval::createFromDateString(string $datetime): DateInterval',
				'datetime::modify'                   => 'DateTime::modify(string $modifier): DateTime',
				'datetimeimmutable::modify'          => 'DateTimeImmutable::modify(string $modifier): DateTimeImmutable',
				'splheap::insert'                    => 'SplHeap::insert(mixed $value): true',
				'splheap::recoverfromcorruption'     => 'SplHeap::recoverFromCorruption(): true',
			),
			'8.5' => array(
				'datetimezone::gettransitions' => 'DateTimeZone::getTransitions(int $timestampBegin = PHP_INT_MIN, int $timestampEnd = 2147483647): array|false',
				'splfileobject::fwrite'        => 'SplFileObject::fwrite(string $data, ?int $length = null): int|false',
			),
			'8.6' => array(
				'dateinterval::__set_state'       => 'DateInterval::__set_state(array $array): static',
				'dateperiod::__set_state'         => 'DatePeriod::__set_state(array $array): static',
				'datetimeimmutable::__set_state'  => 'DateTimeImmutable::__set_state(array $array): static',
				'datetimeimmutable::add'          => 'DateTimeImmutable::add(DateInterval $interval): static',
				'datetimeimmutable::modify'       => 'DateTimeImmutable::modify(string $modifier): static',
				'datetimeimmutable::setdate'      => 'DateTimeImmutable::setDate(int $year, int $month, int $day): static',
				'datetimeimmutable::setisodate'   => 'DateTimeImmutable::setISODate(int $year, int $week, int $dayOfWeek = 1): static',
				'datetimeimmutable::settime'      => 'DateTimeImmutable::setTime(int $hour, int $minute, int $second = 0, int $microsecond = 0): static',
				'datetimeimmutable::settimestamp' => 'DateTimeImmutable::setTimestamp(int $timestamp): static',
				'datetimeimmutable::settimezone'  => 'DateTimeImmutable::setTimezone(DateTimeZone $timezone): static',
				'datetimeimmutable::sub'          => 'DateTimeImmutable::sub(DateInterval $interval): static',
				'datetimezone::__set_state'       => 'DateTimeZone::__set_state(array $array): static',
				'directoryiterator::current'      => 'DirectoryIterator::current(): SplFileInfo|static|string',
				'directoryiterator::key'          => 'DirectoryIterator::key(): string|int',
				'filesystemiterator::current'     => 'FilesystemIterator::current(): SplFileInfo|static|string',
				'sessionhandler::validateid'      => 'SessionHandler::validateId(string $id): bool',
			),
		);
	}

	/**
	 * The declarations PHP prints on a target version: the 8.1 table with the
	 * changes up to that version applied. No target means 8.1.
	 *
	 * @param string $target PHP version, for example 8.6.
	 * @return array Lowercase Class::method => declaration.
	 */
	public static function tentative_return_declarations_for( string $target ): array {
		$out = self::tentative_return_declarations();
		if ( '' === $target ) {
			return $out;
		}
		foreach ( self::tentative_return_declaration_changes() as $version => $changes ) {
			if ( version_compare( (string) $version, $target, '<=' ) ) {
				$out = array_merge( $out, $changes );
			}
		}
		return $out;
	}

	/**
	 * Methods whose tentative return type came after PHP 8.1, by the version
	 * that added it (lowercase Class::method of the declaring class).
	 * Methods PHP added later with a tentative type count from that version.
	 *
	 * @return array
	 */
	public static function tentative_return_versions(): array {
		return array(
			'sessionhandler::validateid' => '8.6',
		);
	}
}
