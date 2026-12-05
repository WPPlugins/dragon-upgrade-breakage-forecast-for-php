<?php
/**
 * Single-file scanner.
 *
 * @package DragonPhpCompatibilityChecker
 */

namespace DragonPhpCompatibilityChecker\Engine;

defined( 'ABSPATH' ) || exit;

/**
 * Runs the rules over one file's source.
 */
final class File_Scanner {
	/**
	 * Raw token ceiling. The largest file of the 1 MB or smaller files in
	 * the 55,000-file corpus lexes to about 300,000 raw tokens.
	 */
	const MAX_TOKENS = 600000;

	/**
	 * Scans $code. Never throws. If a listener throws, 'error' holds its
	 * message and 'findings' holds whatever was collected before the throw.
	 * Input over a work limit returns error 'too_complex' (more than
	 * $max_tokens raw tokens, nesting deeper than Token_Stream::MAX_DEPTH,
	 * or past $limits['deadline']) or 'memory' (past $limits['memory']),
	 * with no findings.
	 *
	 * @param string        $code       Source.
	 * @param Package_Index $index      Package index.
	 * @param string        $current    Current PHP version.
	 * @param string        $target     Target PHP version.
	 * @param array|null    $rules      Rules, or null for the registry.
	 * @param int           $max_tokens Token ceiling (tests lower it).
	 * @param array         $limits     'deadline' (microtime) and 'memory' (bytes), see Token_Stream::from_code().
	 * @return array array( 'findings' => Finding[], 'tokens' => int, 'error' => string|null ).
	 */
	public static function scan( string $code, Package_Index $index, string $current, string $target, ?array $rules = null, int $max_tokens = self::MAX_TOKENS, array $limits = array() ): array {
		$limits['max_tokens'] = $max_tokens;
		$tokens               = 0;
		$error                = null;
		$ctx                  = null;
		try {
			$stream  = Token_Stream::from_code( $code, $limits );
			$tokens  = $stream->raw_count();
			$tracker = new Scope_Tracker( $stream, new Name_Resolver(), $limits );
			$ctx     = new Context( $tracker, new Guard_Detector( $tracker ), $index, $current, $target );
			foreach ( null === $rules ? Rule_Registry::all() : $rules as $rule ) {
				$rule->subscribe( $tracker, $ctx );
			}
			$tracker->run();
		} catch ( \OverflowException $e ) {
			if ( ! self::is_limit( $e ) ) {
				$error = $e->getMessage();
			} else {
				return array(
					'findings' => array(),
					'tokens'   => $tokens,
					'error'    => $e->getMessage(),
				);
			}
		} catch ( \Throwable $e ) {
			$error = $e->getMessage();
		}
		return array(
			'findings' => null === $ctx ? array() : $ctx->findings(),
			'tokens'   => $tokens,
			'error'    => $error,
		);
	}

	/**
	 * Whether an exception is a work-limit refusal from the engine.
	 *
	 * @param \Throwable $e Exception.
	 * @return bool
	 */
	public static function is_limit( \Throwable $e ): bool {
		return $e instanceof \OverflowException && in_array( $e->getMessage(), array( Token_Stream::TOO_COMPLEX, Token_Stream::OUT_OF_MEMORY ), true );
	}
}
