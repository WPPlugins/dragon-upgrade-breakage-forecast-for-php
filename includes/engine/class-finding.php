<?php
/**
 * One compatibility finding.
 *
 * @package DragonPhpCompatibilityChecker
 */

namespace DragonPhpCompatibilityChecker\Engine;

defined( 'ABSPATH' ) || exit;

/**
 * A single issue found in a file. Immutable value object.
 */
final class Finding {
	const MAX_BYTES = 191;

	/**
	 * Rule id.
	 *
	 * @var string
	 */
	public $rule;

	/**
	 * Line number.
	 *
	 * @var int
	 */
	public $line;

	/**
	 * 'break' or 'deprecated'.
	 *
	 * @var string
	 */
	public $severity;

	/**
	 * PHP version the change landed in.
	 *
	 * @var string
	 */
	public $php_version;

	/**
	 * Human detail, at most 191 bytes.
	 *
	 * @var string
	 */
	public $detail;

	/**
	 * De-duplication key within a file, '' for none.
	 *
	 * @var string
	 */
	public $symbol;

	/**
	 * Builds a finding, clipping detail and symbol to 191 bytes.
	 *
	 * @param string $rule        Rule id.
	 * @param int    $line        Line number.
	 * @param string $severity    Severity.
	 * @param string $php_version PHP version.
	 * @param string $detail      Detail text.
	 * @param string $symbol      De-duplication key.
	 */
	public function __construct( string $rule, int $line, string $severity, string $php_version, string $detail, string $symbol = '' ) {
		$this->rule        = $rule;
		$this->line        = $line;
		$this->severity    = $severity;
		$this->php_version = $php_version;
		$this->detail      = self::clip( $detail );
		$this->symbol      = self::clip( $symbol );
	}

	/**
	 * Clips to MAX_BYTES on a character boundary.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private static function clip( string $text ): string {
		if ( strlen( $text ) <= self::MAX_BYTES ) {
			return $text;
		}
		if ( function_exists( 'mb_strcut' ) ) {
			return mb_strcut( $text, 0, self::MAX_BYTES, 'UTF-8' );
		}
		return self::clip_bytes( $text, self::MAX_BYTES );
	}

	/**
	 * Byte-level clip that never leaves a partial UTF-8 sequence at the end.
	 * Valid UTF-8 in gives valid UTF-8 out.
	 *
	 * @param string $text Text.
	 * @param int    $max  Maximum bytes.
	 * @return string
	 */
	public static function clip_bytes( string $text, int $max ): string {
		if ( strlen( $text ) <= $max ) {
			return $text;
		}
		$cut = substr( $text, 0, $max );
		// A cut is clean when the next byte starts a character (not a continuation byte).
		if ( ( ord( $text[ $max ] ) & 0xC0 ) !== 0x80 ) {
			return $cut;
		}
		// Otherwise drop the partial character: continuation bytes, then its lead byte.
		$len = strlen( $cut );
		while ( $len > 0 && ( ord( $cut[ $len - 1 ] ) & 0xC0 ) === 0x80 ) {
			--$len;
		}
		if ( $len > 0 ) {
			--$len;
		}
		return substr( $cut, 0, $len );
	}

	/**
	 * The six fields by name.
	 *
	 * @return array
	 */
	public function to_array(): array {
		return array(
			'rule'        => $this->rule,
			'line'        => $this->line,
			'severity'    => $this->severity,
			'php_version' => $this->php_version,
			'detail'      => $this->detail,
			'symbol'      => $this->symbol,
		);
	}
}
