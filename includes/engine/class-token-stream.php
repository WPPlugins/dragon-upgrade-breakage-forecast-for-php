<?php
/**
 * Lexer layer: the significant tokens of one file, the same on every PHP version.
 *
 * @package DragonPhpCompatibilityChecker
 */

namespace DragonPhpCompatibilityChecker\Engine;

defined( 'ABSPATH' ) || exit;

/**
 * Wraps token_get_all() without TOKEN_PARSE, so it never throws, and
 * normalises what differs between PHP 7.4 and 8.x: names become one T_NAME
 * token, attributes one T_ATTRIBUTE token, the nullsafe operator one T_NULLSAFE token.
 * Whitespace, comments and the open tag are not significant.
 */
final class Token_Stream {
	/**
	 * Most brackets open at once; deeper nesting is refused as too_complex.
	 * Real code nests about 40 deep at most (measured on the corpus).
	 */
	const MAX_DEPTH = 512;

	/**
	 * Raw tokens between two checks of the deadline and the memory ceiling.
	 */
	const CHECK_EVERY = 4096;

	/**
	 * Bytes measure_lex() lexes at once; a piece with no place to cut it is
	 * doubled.
	 */
	const LEX_PIECE = 16384;

	/**
	 * Bytes walk_need() allows per significant token from PHP 8.2 on.
	 */
	const TOKEN_BYTES = 232;

	/**
	 * Bytes walk_need() allows per significant token before PHP 8.2.
	 */
	const TOKEN_BYTES_PRE_82 = 256;

	/**
	 * Bytes a cut keeps from the end of a piece, longer than any lookahead
	 * of a token with a bounded length (the nullsafe arrow, a close tag with
	 * its newline, an open tag).
	 */
	const LEX_MARGIN = 16;

	/**
	 * Refusal message for input over a work limit (time, tokens, nesting).
	 */
	const TOO_COMPLEX = 'too_complex';

	/**
	 * Refusal message for input over the memory ceiling.
	 */
	const OUT_OF_MEMORY = 'memory';

	/**
	 * Significant tokens.
	 *
	 * @var Token[]
	 */
	private $tokens;

	/**
	 * Number of raw tokens, whitespace and comments included.
	 *
	 * @var int
	 */
	private $raw_count;

	/**
	 * Opener index => closer index, -1 when unmatched.
	 *
	 * @var int[]
	 */
	private $matches = array();

	/**
	 * Significant index => innermost open bracket, built by enclosing().
	 *
	 * @var int[]|null
	 */
	private $enclosing = null;

	/**
	 * Token ids that only exist on some PHP versions, keyed by constant name.
	 * A missing constant maps to a value no token has.
	 *
	 * @var int[]|null
	 */
	private static $optional_ids = null;

	/**
	 * Constructor.
	 *
	 * @param Token[] $tokens    Significant tokens.
	 * @param int     $raw_count Raw token count.
	 */
	private function __construct( array $tokens, int $raw_count ) {
		$this->tokens    = $tokens;
		$this->raw_count = $raw_count;
		$this->pair_brackets();
	}

	/**
	 * Tokenise source code.
	 *
	 * $limits bounds the work: 'deadline' (a microtime( true ) value),
	 * 'memory' (a memory_get_usage() ceiling in bytes), 'reserved' (a
	 * memory_get_usage( true ) ceiling in bytes) and 'max_tokens' (raw
	 * tokens), each ignored when missing or 0. Past a limit it throws an
	 * OverflowException whose message is TOO_COMPLEX or OUT_OF_MEMORY, as
	 * does nesting deeper than MAX_DEPTH.
	 *
	 * @param string $code   Source code.
	 * @param array  $limits Work limits.
	 * @return Token_Stream
	 * @throws \OverflowException When a limit is passed.
	 */
	public static function from_code( string $code, array $limits = array() ): Token_Stream {
		$ids = self::optional_ids();
		// PHP 7.4 lexes '#[' as a comment to the end of the line. Lexing a copy
		// where every '#[' is '<>' (same length, one token, no lexer state)
		// reads attributes the way PHP 8 does in one pass; the text of every
		// token is then taken from the original code at the same offset.
		$masked = PHP_INT_MIN === $ids['T_ATTRIBUTE'] && false !== strpos( $code, '#[' );
		$raw    = self::lex( $masked ? str_replace( '#[', '<>', $code ) : $code );
		$n      = count( $raw );
		if ( ! empty( $limits['max_tokens'] ) && $n > (int) $limits['max_tokens'] ) {
			$refusal = new \OverflowException( self::TOO_COMPLEX );
			throw $refusal;
		}
		self::enforce( $limits );
		$openers = self::attribute_openers( $raw, $code, $masked );
		$closers = self::attribute_closers( $raw, $openers );
		$next    = 0;
		$k       = 0;
		$offset  = 0;
		$line    = 1;
		$slot    = 0;
		$check   = 0;
		$tokens  = array();

		while ( $k < $n ) {
			if ( $k >= $check ) {
				self::enforce( $limits );
				$check = $k + self::CHECK_EVERY;
			}
			$entry = $raw[ $k ];
			if ( is_array( $entry ) ) {
				$id   = $entry[0];
				$text = $entry[1];
			} else {
				$id   = 0;
				$text = $entry;
			}

			$used = 1;
			$emit = true;
			$kind = null;

			if ( T_WHITESPACE === $id || T_DOC_COMMENT === $id || T_OPEN_TAG === $id || T_COMMENT === $id ) {
				$emit = false;
			} elseif ( isset( $openers[ $next ] ) && $openers[ $next ] === $k ) {
				$close = $closers[ $next ];
				if ( $close > $k ) {
					$text = '';
					for ( $j = $k; $j <= $close; $j++ ) {
						$text .= is_array( $raw[ $j ] ) ? $raw[ $j ][1] : $raw[ $j ];
					}
					$used = $close - $k + 1;
				}
				$id = Token::T_ATTRIBUTE;
			} elseif ( $ids['T_NULLSAFE_OBJECT_OPERATOR'] === $id ) {
				$id = Token::T_NULLSAFE;
			} elseif ( '?' === $entry && $k + 1 < $n && is_array( $raw[ $k + 1 ] ) && T_OBJECT_OPERATOR === $raw[ $k + 1 ][0] ) {
				// PHP 7.4 lexes the nullsafe operator as a question mark then T_OBJECT_OPERATOR.
				$id   = Token::T_NULLSAFE;
				$text = '?' . $raw[ $k + 1 ][1];
				$used = 2;
			} elseif ( $ids['T_NAME_QUALIFIED'] === $id || $ids['T_NAME_FULLY_QUALIFIED'] === $id || $ids['T_NAME_RELATIVE'] === $id ) {
				$id = Token::T_NAME;
			} else {
				// PHP 7.4 lexes a qualified name as a run of parts and separators.
				$j = $k;
				if ( T_NS_SEPARATOR === $id && $k + 1 < $n && self::is_name_part( $raw[ $k + 1 ] ) ) {
					$j = $k + 1;
				} elseif ( $k + 2 < $n && is_array( $raw[ $k + 1 ] ) && T_NS_SEPARATOR === $raw[ $k + 1 ][0] && self::is_name_part( $raw[ $k + 2 ] ) && self::is_name_part( $entry ) ) {
					$j = $k + 2;
				}
				if ( $j > $k ) {
					while ( $j + 2 < $n && is_array( $raw[ $j + 1 ] ) && T_NS_SEPARATOR === $raw[ $j + 1 ][0] && self::is_name_part( $raw[ $j + 2 ] ) ) {
						$j += 2;
					}
					$text = '';
					for ( $p = $k; $p <= $j; $p++ ) {
						$text .= $raw[ $p ][1];
					}
					$id   = Token::T_NAME;
					$used = $j - $k + 1;
				} elseif ( T_STRING === $id ) {
					$id = Token::T_NAME;
				}
			}

			if ( $masked && false !== strpos( $text, '<>' ) ) {
				$text = (string) substr( $code, $offset, strlen( $text ) );
			}
			if ( $emit ) {
				if ( Token::T_NAME === $id ) {
					$kind = self::name_kind( $text );
				}
				$tokens[] = new Token( $id, $text, $line, count( $tokens ), $slot, $kind );
			}
			++$slot;
			$line   += self::newlines( $text );
			$offset += strlen( $text );

			// Raw tokens are never read again: free them as the walk goes, so the
			// raw array and the token objects do not both peak at full size.
			for ( $p = $k + $used - 1; $p >= $k; $p-- ) {
				unset( $raw[ $p ] );
			}
			$k += $used;
			while ( isset( $openers[ $next ] ) && $openers[ $next ] < $k ) {
				++$next;
			}
		}
		unset( $raw );
		self::enforce( $limits );

		return new self( $tokens, $slot );
	}

	/**
	 * Throw when the deadline or the memory ceiling in $limits is passed.
	 *
	 * @param array $limits Work limits, see from_code().
	 * @return void
	 * @throws \OverflowException When a limit is passed.
	 */
	public static function enforce( array $limits ): void {
		if ( ! empty( $limits['deadline'] ) && microtime( true ) > (float) $limits['deadline'] ) {
			$refusal = new \OverflowException( self::TOO_COMPLEX );
			throw $refusal;
		}
		if ( ! self::over_memory( $limits ) ) {
			return;
		}
		// Garbage the cycle collector has not reached yet does not count, nor
		// do empty chunks PHP still caches.
		gc_collect_cycles();
		gc_mem_caches();
		if ( self::over_memory( $limits ) ) {
			$refusal = new \OverflowException( self::OUT_OF_MEMORY );
			throw $refusal;
		}
	}

	/**
	 * Whether memory in use passes $limits['memory'], or memory PHP has
	 * reserved passes $limits['reserved']. PHP stops a request on its
	 * reserved memory, which outgrows the memory in use when freed blocks
	 * cannot hold what is allocated next (the Tokens the walk builds).
	 *
	 * @param array $limits Work limits, see from_code().
	 * @return bool
	 */
	private static function over_memory( array $limits ): bool {
		if ( ! empty( $limits['memory'] ) && memory_get_usage() > (int) $limits['memory'] ) {
			return true;
		}
		return ! empty( $limits['reserved'] ) && memory_get_usage( true ) > (int) $limits['reserved'];
	}

	/**
	 * Upper bound of the bytes token_get_all() holds for $code on this PHP
	 * version, read in linear time without lexing. Every raw token holds at
	 * least one of: a run of word bytes (a run lexes as at most two tokens,
	 * as in 1a), a run of whitespace, or another byte. Only a token that is
	 * an array costs more than a slot, and a byte from ;,()[]}~@ is always
	 * a one-character token.
	 *
	 * @param string $code Source code.
	 * @return int Bytes; PHP_INT_MAX when the input cannot be read.
	 */
	public static function lex_bytes( string $code ): int {
		$words  = preg_match_all( '/[A-Za-z0-9_\x80-\xff]+/', $code );
		$spaces = preg_match_all( '/\s+/', $code );
		$single = preg_match_all( '/[;,()\[\]}~@]/', $code );
		$others = preg_match_all( '/[^A-Za-z0-9_\x80-\xff\s]/', $code );
		if ( false === $words || false === $spaces || false === $single || false === $others ) {
			return PHP_INT_MAX;
		}
		$arrays = 2 * $words + $spaces + $others - $single;
		$slots  = 2 * $words + $spaces + $others;
		// Attribute openers and their closers: two packed integers each.
		$slots += substr_count( $code, '#[' );
		// Measured per raw token: a slot is 16 bytes (32 before PHP 8.2), up to
		// twice that while the array grows; a token array with its short
		// text is 216 bytes (408 before PHP 8.2). Long texts add their length.
		if ( PHP_VERSION_ID < 80200 ) {
			return $slots * 64 + $arrays * 416 + 2 * strlen( $code );
		}
		return $slots * 32 + $arrays * 232 + 2 * strlen( $code );
	}

	/**
	 * Bytes token_get_all() needs for $code as from_code() lexes it, measured
	 * by lexing it in pieces, so all of its tokens are never held at once.
	 * Far closer than lex_bytes() where strings, comments and long names
	 * make tokens much longer than the units lex_bytes() counts.
	 *
	 * A piece ends after a whitespace token in plain code (see lex_cut()),
	 * at least LEX_MARGIN bytes before the end of the piece; the next piece
	 * starts there behind an open tag. Lexing from a cut can only split
	 * tokens the whole file would join (yield from, casts with spaces, code
	 * after __halt_compiler), so the count does not fall short.
	 *
	 * @param string $code   Source code.
	 * @param int    $limit  Bytes available. Every piece must fit it on the
	 *                       quick bound before it is lexed.
	 * @param int    $piece       Bytes per piece (tests use small pieces).
	 * @param int    $tokens      Set to the raw tokens counted.
	 * @param int    $significant Set to the raw tokens that are not
	 *                            whitespace, comments or open tags (at least
	 *                            the tokens from_code() keeps).
	 * @return int Bytes, or PHP_INT_MAX once more than $limit is needed.
	 */
	public static function measure_lex( string $code, int $limit, int $piece = self::LEX_PIECE, &$tokens = 0, &$significant = 0 ): int {
		$tokens      = 0;
		$significant = 0;
		$copy        = 0;
		if ( PHP_INT_MIN === self::optional_ids()['T_ATTRIBUTE'] && false !== strpos( $code, '#[' ) ) {
			// from_code() holds a masked copy while it lexes.
			$copy = strlen( $code );
			$code = str_replace( '#[', '<>', $code );
		}
		$len  = strlen( $code );
		$slot = PHP_VERSION_ID < 80200 ? 32 : 16;
		// The lexer copies the input, and a string token copies its value.
		$fixed = 2 * $len + $copy;
		$held  = 0;
		$pos   = 0;
		$piece = max( 1, $piece );

		while ( $pos < $len ) {
			$size = $piece;
			while ( true ) {
				$end  = (int) min( $len, $pos + $size );
				$part = 0 === $pos ? substr( $code, 0, $end ) : '<?php ' . substr( $code, $pos, $end - $pos );
				if ( self::lex_bytes( $part ) > $limit ) {
					return PHP_INT_MAX;
				}
				$before = memory_get_usage();
				$raw    = self::lex( $part );
				$count  = count( $raw );
				$first  = 0 === $pos ? 0 : 1;
				$next   = $len;
				$cut    = $end < $len ? self::lex_cut( $raw, $pos, $end, $next ) : $count;
				if ( $cut > $first ) {
					break;
				}
				unset( $raw );
				$size *= 2;
			}

			for ( $k = $count - 1; $k >= $cut; $k-- ) {
				unset( $raw[ $k ] );
			}
			if ( 1 === $first ) {
				unset( $raw[0] );
			}
			$capacity = 8;
			while ( $capacity < $count ) {
				$capacity *= 2;
			}
			$held   += max( 0, memory_get_usage() - $before - $capacity * $slot );
			$tokens += $cut - $first;
			foreach ( $raw as $entry ) {
				if ( ! is_array( $entry ) || ! in_array( $entry[0], array( T_WHITESPACE, T_COMMENT, T_DOC_COMMENT, T_OPEN_TAG ), true ) ) {
					++$significant;
				}
			}
			unset( $raw );
			$pos = $next;

			$need = self::lex_total( $held, $tokens, $slot, $fixed );
			if ( $need > $limit ) {
				return PHP_INT_MAX;
			}
		}

		return self::lex_total( $held, $tokens, $slot, $fixed );
	}

	/**
	 * Bytes from_code() needs for its lex and its walk, from what
	 * measure_lex() returned and counted. The walk builds one Token per
	 * significant token while it frees the lexer's arrays. Before PHP 8.2
	 * the freed arrays sit in other size classes than the Tokens, so the
	 * memory PHP reserves grows by the lexer's peak plus the Tokens; from 8.2
	 * it grows to the larger of the two. Per Token: up to 244 bytes measured
	 * before 8.2 and 212 from 8.2 on dense code, with room on top.
	 *
	 * @param int $lex         Bytes from measure_lex(), or PHP_INT_MAX.
	 * @param int $significant Significant tokens from measure_lex().
	 * @return int Bytes, or PHP_INT_MAX.
	 */
	public static function walk_need( int $lex, int $significant ): int {
		if ( PHP_INT_MAX === $lex ) {
			return PHP_INT_MAX;
		}
		if ( PHP_VERSION_ID < 80200 ) {
			return $lex + $significant * self::TOKEN_BYTES_PRE_82;
		}
		return max( $lex, $significant * self::TOKEN_BYTES );
	}

	/**
	 * Where measure_lex() may end a piece: after the last whitespace token
	 * lexed in plain code, which is where a fresh lex behind an open tag
	 * lexes the rest the same way. The lexer states are mirrored on a stack:
	 * a string (with or without a b prefix), backtick or heredoc, an
	 * interpolation inside one ({$ or ${),
	 * a brace inside an interpolation, and an array offset inside a string
	 * ("$a[", where quotes and braces are plain characters). Whitespace
	 * after an object or nullsafe arrow and any comments is not a cut (the next word is a
	 * property name there), nor whitespace after a lone < (a heredoc may
	 * start).
	 *
	 * @param array $raw  Raw tokens of the piece (behind an open tag unless $pos is 0).
	 * @param int   $pos  Offset of the piece in the code.
	 * @param int   $end  Offset where the piece ends.
	 * @param int   $next Set to the offset of the cut.
	 * @return int Number of raw tokens before the cut, 0 when there is none.
	 */
	private static function lex_cut( array $raw, int $pos, int $end, int &$next ): int {
		$nullsafe = self::optional_ids()['T_NULLSAFE_OBJECT_OPERATOR'];
		$cut      = 0;
		$stack    = array();
		$offset   = 0 === $pos ? 0 : $pos - 6;
		$prev     = null;
		$arrow    = false;
		foreach ( $raw as $k => $entry ) {
			$offset += strlen( is_array( $entry ) ? $entry[1] : $entry );
			$id      = is_array( $entry ) ? $entry[0] : 0;
			// The property name after -> may follow whitespace and comments.
			if ( T_OBJECT_OPERATOR === $id || $nullsafe === $id ) {
				$arrow = true;
			} elseif ( T_WHITESPACE !== $id && T_COMMENT !== $id && T_DOC_COMMENT !== $id ) {
				$arrow = false;
			}
			if ( $offset > $end - self::LEX_MARGIN ) {
				break;
			}
			$top = array() === $stack ? '' : $stack[ count( $stack ) - 1 ];
			if ( is_array( $entry ) ) {
				if ( T_START_HEREDOC === $id && 'V' !== $top ) {
					$stack[] = 'H';
				} elseif ( T_END_HEREDOC === $id && 'H' === $top ) {
					array_pop( $stack );
				} elseif ( ( T_CURLY_OPEN === $id || T_DOLLAR_OPEN_CURLY_BRACES === $id ) && 'V' !== $top ) {
					$stack[] = 'I';
				} elseif ( T_ENCAPSED_AND_WHITESPACE === $id && 'V' === $top ) {
					array_pop( $stack );
				} elseif ( T_WHITESPACE === $id && array() === $stack && 0 !== $k && '<' !== $prev && ! $arrow ) {
					$cut  = $k + 1;
					$next = $offset;
				}
			} elseif ( 'V' === $top ) {
				if ( ']' === $entry ) {
					array_pop( $stack );
				}
			} elseif ( '"' === substr( $entry, -1 ) || '`' === $entry ) {
				// b" and B" open a string as one token; only a bare quote closes one.
				$quote = substr( $entry, -1 );
				if ( $top === $quote && 1 === strlen( $entry ) ) {
					array_pop( $stack );
				} else {
					$stack[] = $quote;
				}
			} elseif ( '[' === $entry && ( '"' === $top || '`' === $top || 'H' === $top ) && is_array( $prev ) && T_VARIABLE === $prev[0] ) {
				$stack[] = 'V';
			} elseif ( '{' === $entry && ( 'I' === $top || 'B' === $top ) ) {
				$stack[] = 'B';
			} elseif ( '}' === $entry && ( 'I' === $top || 'B' === $top ) ) {
				array_pop( $stack );
			}
			$prev = $entry;
		}
		return $cut;
	}

	/**
	 * Peak bytes of a lex from what measure_lex() counted: the token arrays
	 * with a tenth more for allocator rounding, the list of tokens while it
	 * doubles (old and new block at once), the input copies and 4 KB for
	 * the headers of small inputs.
	 *
	 * @param int $held   Bytes of the counted tokens.
	 * @param int $tokens Raw tokens.
	 * @param int $slot   Bytes per list entry.
	 * @param int $fixed  Bytes of input copies.
	 * @return int
	 */
	private static function lex_total( int $held, int $tokens, int $slot, int $fixed ): int {
		$capacity = 8;
		while ( $capacity < $tokens ) {
			$capacity *= 2;
		}
		return (int) ceil( 1.1 * $held ) + (int) ceil( 1.5 * $capacity * $slot ) + $fixed + 4096;
	}

	/**
	 * Number of significant tokens.
	 *
	 * @return int
	 */
	public function count(): int {
		return count( $this->tokens );
	}

	/**
	 * Significant token at an index.
	 *
	 * @param int $i Index.
	 * @return Token|null
	 */
	public function at( int $i ): ?Token {
		return isset( $this->tokens[ $i ] ) ? $this->tokens[ $i ] : null;
	}

	/**
	 * All significant tokens.
	 *
	 * @return Token[]
	 */
	public function all(): array {
		return $this->tokens;
	}

	/**
	 * Number of raw tokens, whitespace and comments included.
	 *
	 * @return int
	 */
	public function raw_count(): int {
		return $this->raw_count;
	}

	/**
	 * Index of the closer for the opener at $open.
	 *
	 * @param int $open Index of ( [ { or an interpolation opener.
	 * @return int Closer index, or -1 when there is none.
	 */
	public function matching( int $open ): int {
		return isset( $this->matches[ $open ] ) ? $this->matches[ $open ] : -1;
	}

	/**
	 * Index of the innermost bracket that is open at $i (paired by
	 * pair_brackets(), so '{$' in a string counts), or -1. The map is built
	 * once per stream, in one pass, the first time it is asked for.
	 *
	 * @param int $i Significant index.
	 * @return int
	 */
	public function enclosing( int $i ): int {
		if ( null === $this->enclosing ) {
			$this->enclosing = array();
			$stack           = array();
			$top             = -1;
			$count           = count( $this->tokens );
			for ( $k = 0; $k < $count; $k++ ) {
				while ( $top >= 0 && $this->matches[ $top ] < $k ) {
					array_pop( $stack );
					$top = array() === $stack ? -1 : (int) end( $stack );
				}
				$this->enclosing[ $k ] = $top;
				if ( isset( $this->matches[ $k ] ) ) {
					$stack[] = $k;
					$top     = $k;
				}
			}
		}
		return isset( $this->enclosing[ $i ] ) ? $this->enclosing[ $i ] : -1;
	}

	/**
	 * Split a bracketed list at its top-level commas.
	 *
	 * Returns 'ranges' (inclusive start/end significant indices, no empty
	 * range for a trailing comma), 'unpack' (a range starts with ...) and
	 * 'named' (lowercased argument name => range index).
	 *
	 * @param int $open_paren Index of the opening bracket.
	 * @return array
	 */
	public function args( int $open_paren ): array {
		$result = array(
			'ranges' => array(),
			'unpack' => false,
			'named'  => array(),
		);
		$close  = $this->matching( $open_paren );
		if ( $close < 0 ) {
			return $result;
		}

		$bounds = array();
		$start  = $open_paren + 1;
		for ( $j = $open_paren + 1; $j < $close; $j++ ) {
			$t = $this->tokens[ $j ];
			if ( 0 === $t->id && ',' === $t->text ) {
				$bounds[] = array( $start, $j - 1 );
				$start    = $j + 1;
			} elseif ( isset( $this->matches[ $j ] ) && $this->matches[ $j ] > $j ) {
				$j = $this->matches[ $j ];
			}
		}
		$bounds[] = array( $start, $close - 1 );

		foreach ( $bounds as $range ) {
			if ( $range[0] > $range[1] ) {
				continue;
			}
			$index              = count( $result['ranges'] );
			$result['ranges'][] = $range;
			$first              = $this->tokens[ $range[0] ];
			if ( T_ELLIPSIS === $first->id ) {
				$result['unpack'] = true;
			} elseif ( $range[0] < $range[1] && $this->tokens[ $range[0] + 1 ]->is( ':' ) && self::is_identifier( $first ) ) {
				$name = strtolower( $first->text );
				if ( ! isset( $result['named'][ $name ] ) ) {
					$result['named'][ $name ] = $index;
				}
			}
		}

		return $result;
	}

	/**
	 * Previous significant token.
	 *
	 * @param int $i Index.
	 * @return Token|null
	 */
	public function prev( int $i ): ?Token {
		return $this->at( $i - 1 );
	}

	/**
	 * Next significant token.
	 *
	 * @param int $i Index.
	 * @return Token|null
	 */
	public function next( int $i ): ?Token {
		return $this->at( $i + 1 );
	}

	/**
	 * Significant tokens from $start to $end inclusive, joined by one space.
	 *
	 * @param int $start First index.
	 * @param int $end   Last index.
	 * @return string
	 */
	public function text( int $start, int $end ): string {
		$start = max( 0, $start );
		$end   = min( count( $this->tokens ) - 1, $end );
		$parts = array();
		for ( $i = $start; $i <= $end; $i++ ) {
			$parts[] = $this->tokens[ $i ]->text;
		}
		return implode( ' ', $parts );
	}

	/**
	 * Whether two significant tokens touch, with no whitespace or comment between them.
	 *
	 * @param int $i One index.
	 * @param int $j The other index.
	 * @return bool
	 */
	public function adjacent( int $i, int $j ): bool {
		if ( ! isset( $this->tokens[ $i ], $this->tokens[ $j ] ) ) {
			return false;
		}
		return 1 === abs( $this->tokens[ $i ]->raw_index - $this->tokens[ $j ]->raw_index );
	}

	/**
	 * Raw indexes of the attribute openers, ascending: T_ATTRIBUTE, or on
	 * PHP 7.4 the '<>' standing for a '#[' of the original code.
	 *
	 * @param array  $raw    Raw tokens.
	 * @param string $code   Original source.
	 * @param bool   $masked Whether $raw was lexed with '#[' read as '<>'.
	 * @return int[]
	 */
	private static function attribute_openers( array $raw, string $code, bool $masked ): array {
		if ( false === strpos( $code, '#[' ) ) {
			return array();
		}
		$attribute = self::optional_ids()['T_ATTRIBUTE'];
		$openers   = array();
		$offset    = 0;
		foreach ( $raw as $k => $entry ) {
			if ( is_array( $entry ) ) {
				if ( $attribute === $entry[0] || ( $masked && T_IS_NOT_EQUAL === $entry[0] && '#' === $code[ $offset ] ) ) {
					$openers[] = $k;
				}
				$offset += strlen( $entry[1] );
			} else {
				$offset += strlen( $entry );
			}
		}
		return $openers;
	}

	/**
	 * For each opener in $openers, the raw index of the ']' that closes it,
	 * or -1 when none does. A '[' adds one level and a ']' removes one; an
	 * opener closes at the first ']' that takes the level below its own (a
	 * later opener can close where an earlier one does not). Found in one
	 * pass from the end, where $level counts ']' minus '[' to the right and
	 * $next[ v ] is the nearest ']' that raises it from v to v + 1.
	 *
	 * @param array $raw     Raw tokens.
	 * @param int[] $openers Raw indexes of the openers, ascending.
	 * @return int[] Closer raw indexes, in the order of $openers.
	 */
	private static function attribute_closers( array $raw, array $openers ): array {
		$count = count( $openers );
		if ( 0 === $count ) {
			return array();
		}
		$closers = array_fill( 0, $count, -1 );
		$next    = array();
		$level   = 0;
		$o       = $count - 1;
		for ( $k = count( $raw ) - 1; $k >= 0 && $o >= 0; $k-- ) {
			if ( $openers[ $o ] === $k ) {
				$closers[ $o ] = isset( $next[ $level - 1 ] ) ? $next[ $level - 1 ] : -1;
				--$o;
			}
			if ( ']' === $raw[ $k ] ) {
				++$level;
				$next[ $level - 1 ] = $k;
			} elseif ( '[' === $raw[ $k ] ) {
				--$level;
			}
		}
		return $closers;
	}

	/**
	 * Run the lexer with its warnings (unterminated comment, unexpected
	 * character) silenced: a broken file is input, not an error. PHP 7.4
	 * raises some of them as E_COMPILE_WARNING, which an error handler
	 * cannot intercept, so only the silence operator keeps them quiet.
	 *
	 * @param string $code Source code.
	 * @return array
	 */
	private static function lex( string $code ): array {
		// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- lexer warnings on broken scanned files are expected; see above.
		return @token_get_all( $code );
	}

	/**
	 * Whether a raw token can be one segment of a qualified name. PHP 8
	 * accepts reserved words there, so keyword tokens count.
	 *
	 * @param array|string $entry Raw token.
	 * @return bool
	 */
	private static function is_name_part( $entry ): bool {
		if ( ! is_array( $entry ) ) {
			return false;
		}
		if ( T_STRING === $entry[0] ) {
			return true;
		}
		if ( T_INLINE_HTML === $entry[0] || T_ENCAPSED_AND_WHITESPACE === $entry[0] || T_STRING_VARNAME === $entry[0] ) {
			return false;
		}
		return 1 === preg_match( '/^[a-zA-Z_\x80-\xff][a-zA-Z0-9_\x80-\xff]*$/', $entry[1] );
	}

	/**
	 * Whether a token can be a named-argument label.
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
	 * Kind of a name from its text.
	 *
	 * @param string $text Name as written.
	 * @return string
	 */
	private static function name_kind( string $text ): string {
		if ( '\\' === $text[0] ) {
			return 'fully_qualified';
		}
		if ( 0 === strncasecmp( $text, 'namespace\\', 10 ) ) {
			return 'relative';
		}
		if ( false !== strpos( $text, '\\' ) ) {
			return 'qualified';
		}
		return 'unqualified';
	}

	/**
	 * Line breaks in a text, counted as PHP counts them (\r\n, \n or a lone \r).
	 *
	 * @param string $text Text.
	 * @return int
	 */
	private static function newlines( string $text ): int {
		if ( false === strpbrk( $text, "\r\n" ) ) {
			return 0;
		}
		return substr_count( $text, "\n" ) + substr_count( $text, "\r" ) - substr_count( $text, "\r\n" );
	}

	/**
	 * Ids of tokens that do not exist on every supported PHP version.
	 *
	 * @return int[]
	 */
	private static function optional_ids(): array {
		if ( null === self::$optional_ids ) {
			self::$optional_ids = array();
			foreach ( array( 'T_ATTRIBUTE', 'T_NULLSAFE_OBJECT_OPERATOR', 'T_NAME_QUALIFIED', 'T_NAME_FULLY_QUALIFIED', 'T_NAME_RELATIVE' ) as $name ) {
				self::$optional_ids[ $name ] = defined( $name ) ? (int) constant( $name ) : PHP_INT_MIN;
			}
		}
		return self::$optional_ids;
	}

	/**
	 * Pair every ( [ { and interpolation opener with its closer in one pass.
	 * A closer that does not fit the innermost opener closes the nearest
	 * opener it fits, leaving the ones above it unmatched; a closer that
	 * fits none is ignored.
	 *
	 * @return void
	 * @throws \OverflowException When more than MAX_DEPTH openers are open at once.
	 */
	private function pair_brackets(): void {
		$closers = array(
			'(' => ')',
			'[' => ']',
			'{' => '}',
		);
		$stack   = array();
		$open    = array(
			')' => 0,
			']' => 0,
			'}' => 0,
		);
		foreach ( $this->tokens as $i => $t ) {
			$want = null;
			if ( 0 === $t->id ) {
				if ( isset( $closers[ $t->text ] ) ) {
					$want = $closers[ $t->text ];
				} elseif ( isset( $open[ $t->text ] ) ) {
					if ( 0 === $open[ $t->text ] ) {
						continue;
					}
					do {
						$top = array_pop( $stack );
						--$open[ $top[1] ];
					} while ( $top[1] !== $t->text );
					$this->matches[ $top[0] ] = $i;
					continue;
				}
			} elseif ( T_CURLY_OPEN === $t->id || T_DOLLAR_OPEN_CURLY_BRACES === $t->id ) {
				$want = '}';
			}
			if ( null !== $want ) {
				$stack[]             = array( $i, $want );
				$this->matches[ $i ] = -1;
				++$open[ $want ];
				if ( count( $stack ) > self::MAX_DEPTH ) {
					$refusal = new \OverflowException( self::TOO_COMPLEX );
					throw $refusal;
				}
			}
		}
	}
}
