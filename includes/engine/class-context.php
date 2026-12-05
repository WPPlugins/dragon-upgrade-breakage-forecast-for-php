<?php
/**
 * Per-file reporting context.
 *
 * @package DragonPhpCompatibilityChecker
 */

namespace DragonPhpCompatibilityChecker\Engine;

defined( 'ABSPATH' ) || exit;

/**
 * Everything a rule needs while scanning one file, and the place findings are
 * collected. Findings outside the current-to-target window are dropped, and
 * findings with a symbol are de-duplicated per (rule, symbol).
 */
final class Context {
	/**
	 * Tracker.
	 *
	 * @var Scope_Tracker
	 */
	private $tracker;

	/**
	 * Guard detector.
	 *
	 * @var Guard_Detector
	 */
	private $guard;

	/**
	 * Package index.
	 *
	 * @var Package_Index
	 */
	private $index;

	/**
	 * Current PHP version.
	 *
	 * @var string
	 */
	private $current;

	/**
	 * Target PHP version.
	 *
	 * @var string
	 */
	private $target;

	/**
	 * Findings in report order.
	 *
	 * @var Finding[]
	 */
	private $findings = array();

	/**
	 * Seen (rule, symbol) keys.
	 *
	 * @var array
	 */
	private $seen = array();

	/**
	 * Constructor.
	 *
	 * @param Scope_Tracker  $tracker Tracker.
	 * @param Guard_Detector $guard   Guard detector.
	 * @param Package_Index  $index   Package index.
	 * @param string         $current Current PHP version.
	 * @param string         $target  Target PHP version.
	 */
	public function __construct( Scope_Tracker $tracker, Guard_Detector $guard, Package_Index $index, string $current, string $target ) {
		$this->tracker = $tracker;
		$this->guard   = $guard;
		$this->index   = $index;
		$this->current = $current;
		$this->target  = $target;
	}

	/**
	 * Whether a change landing in $version matters: current < version <= target.
	 *
	 * @param string $version PHP version.
	 * @return bool
	 */
	public function applies( string $version ): bool {
		return version_compare( $this->current, $version, '<' ) && version_compare( $version, $this->target, '<=' );
	}

	/**
	 * Whether the token at $index sits behind a guard for any of the names,
	 * read for the target version.
	 *
	 * @param int   $index    Token index.
	 * @param array $names_lc Lower-case names.
	 * @return bool
	 */
	public function is_guarded( int $index, array $names_lc ): bool {
		return $this->guard->is_guarded( $index, $names_lc, $this->target );
	}

	/**
	 * Package index.
	 *
	 * @return Package_Index
	 */
	public function index(): Package_Index {
		return $this->index;
	}

	/**
	 * Tracker.
	 *
	 * @return Scope_Tracker
	 */
	public function tracker(): Scope_Tracker {
		return $this->tracker;
	}

	/**
	 * Token stream.
	 *
	 * @return Token_Stream
	 */
	public function stream(): Token_Stream {
		return $this->tracker->stream();
	}

	/**
	 * Name resolver.
	 *
	 * @return Name_Resolver
	 */
	public function resolver(): Name_Resolver {
		return $this->tracker->resolver();
	}

	/**
	 * Current PHP version.
	 *
	 * @return string
	 */
	public function current(): string {
		return $this->current;
	}

	/**
	 * Target PHP version.
	 *
	 * @return string
	 */
	public function target(): string {
		return $this->target;
	}

	/**
	 * Records a finding unless the version is out of range or the (rule,
	 * symbol) pair was already reported. The first report wins.
	 *
	 * @param string $rule     Rule id.
	 * @param string $version  PHP version of the change.
	 * @param string $severity Severity.
	 * @param int    $line     Line.
	 * @param string $detail   Detail.
	 * @param string $symbol   De-duplication key.
	 * @return void
	 */
	public function report( string $rule, string $version, string $severity, int $line, string $detail, string $symbol = '' ): void {
		if ( ! $this->applies( $version ) ) {
			return;
		}
		if ( '' !== $symbol ) {
			$key = $rule . "\0" . $symbol;
			if ( isset( $this->seen[ $key ] ) ) {
				return;
			}
			$this->seen[ $key ] = true;
		}
		$this->findings[] = new Finding( $rule, $line, $severity, $version, $detail, $symbol );
	}

	/**
	 * Findings in report order.
	 *
	 * @return Finding[]
	 */
	public function findings(): array {
		return $this->findings;
	}
}
