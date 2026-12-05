<?php
/**
 * One significant token of a scanned file.
 *
 * @package DragonPhpCompatibilityChecker
 */

namespace DragonPhpCompatibilityChecker\Engine;

defined( 'ABSPATH' ) || exit;

/**
 * A significant token. Punctuation keeps id 0 and its character as text;
 * names, attributes and the nullsafe operator use synthetic ids so that
 * rules see the same shape on every PHP version.
 */
final class Token {
	/**
	 * Synthetic id: a (possibly qualified) name, see $kind.
	 */
	const T_NAME = -1;

	/**
	 * Synthetic id: a whole #[...] attribute, text as written.
	 */
	const T_ATTRIBUTE = -2;

	/**
	 * Synthetic id: the nullsafe object operator (question mark then arrow).
	 */
	const T_NULLSAFE = -3;

	/**
	 * PHP token id, a synthetic id above, or 0 for punctuation.
	 *
	 * @var int
	 */
	public $id;

	/**
	 * Text as written.
	 *
	 * @var string
	 */
	public $text;

	/**
	 * Line the token starts on.
	 *
	 * @var int
	 */
	public $line;

	/**
	 * Position in the significant token array.
	 *
	 * @var int
	 */
	public $index;

	/**
	 * Position in the raw token list (whitespace and comments included; a
	 * merged token takes one position).
	 *
	 * @var int
	 */
	public $raw_index;

	/**
	 * For T_NAME: 'unqualified', 'qualified', 'fully_qualified' or 'relative'.
	 *
	 * @var string|null
	 */
	public $kind;

	/**
	 * Constructor.
	 *
	 * @param int         $id        Token id.
	 * @param string      $text      Text as written.
	 * @param int         $line      Line.
	 * @param int         $index     Significant index.
	 * @param int         $raw_index Raw index.
	 * @param string|null $kind      Name kind.
	 */
	public function __construct( int $id, string $text, int $line, int $index, int $raw_index, ?string $kind = null ) {
		$this->id        = $id;
		$this->text      = $text;
		$this->line      = $line;
		$this->index     = $index;
		$this->raw_index = $raw_index;
		$this->kind      = $kind;
	}

	/**
	 * Whether this token has the given id (int) or is the given punctuation (string).
	 *
	 * @param int|string $what Token id or punctuation text.
	 * @return bool
	 */
	public function is( $what ): bool {
		if ( is_int( $what ) ) {
			return $this->id === $what;
		}
		return 0 === $this->id && $this->text === $what;
	}

	/**
	 * Whether this token is a name.
	 *
	 * @return bool
	 */
	public function is_name(): bool {
		return self::T_NAME === $this->id;
	}

	/**
	 * Lowercased text with a leading backslash stripped.
	 *
	 * @return string
	 */
	public function name_lc(): string {
		$text = $this->text;
		if ( '' !== $text && '\\' === $text[0] ) {
			$text = substr( $text, 1 );
		}
		return strtolower( $text );
	}
}
