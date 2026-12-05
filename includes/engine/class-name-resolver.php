<?php
/**
 * Resolves class, function and constant names to fully qualified names.
 *
 * @package DragonPhpCompatibilityChecker
 */

namespace DragonPhpCompatibilityChecker\Engine;

defined( 'ABSPATH' ) || exit;

/**
 * Applies PHP's namespace and import rules. Everything returned is
 * lowercased with no leading backslash.
 */
final class Name_Resolver {
	/**
	 * Current namespace, lowercased, '' for global.
	 *
	 * @var string
	 */
	private $namespace = '';

	/**
	 * Imports by kind, alias (lowercased) to fully qualified name (lowercased).
	 *
	 * @var array
	 */
	private $uses = array(
		'class'    => array(),
		'function' => array(),
		'const'    => array(),
	);

	/**
	 * Enter a namespace; imports are kept until reset().
	 *
	 * @param string $ns Namespace name, '' for global.
	 * @return void
	 */
	public function enter_namespace( string $ns ): void {
		$this->namespace = $this->clean( $ns );
	}

	/**
	 * The current namespace, lowercased.
	 *
	 * @return string
	 */
	public function current_namespace(): string {
		return $this->namespace;
	}

	/**
	 * Clear the namespace and all imports (new file or new namespace block).
	 *
	 * @return void
	 */
	public function reset(): void {
		$this->namespace = '';
		$this->uses      = array(
			'class'    => array(),
			'function' => array(),
			'const'    => array(),
		);
	}

	/**
	 * Record one import.
	 *
	 * @param string $kind  One of class, function, const.
	 * @param string $fqn   Imported name.
	 * @param string $alias Local alias.
	 * @return void
	 */
	public function add_use( string $kind, string $fqn, string $alias ): void {
		if ( ! isset( $this->uses[ $kind ] ) ) {
			return;
		}
		$this->uses[ $kind ][ strtolower( $alias ) ] = $this->clean( $fqn );
	}

	/**
	 * Resolve a class name.
	 *
	 * @param string $name Name as written.
	 * @return string Lowercased fully qualified name.
	 */
	public function resolve_class( string $name ): string {
		$lc = strtolower( $name );
		if ( in_array( $lc, array( 'self', 'static', 'parent' ), true ) ) {
			return $lc;
		}
		$fixed = $this->resolve_prefixed( $lc );
		if ( null !== $fixed ) {
			return $fixed;
		}
		if ( isset( $this->uses['class'][ $lc ] ) ) {
			return $this->uses['class'][ $lc ];
		}
		return $this->in_namespace( $lc );
	}

	/**
	 * Resolve a function name.
	 *
	 * @param string $name Name as written.
	 * @return array fqn, certain, global.
	 */
	public function resolve_function( string $name ): array {
		return $this->resolve_other( 'function', strtolower( $name ) );
	}

	/**
	 * Resolve a constant name.
	 *
	 * @param string $name Name as written.
	 * @return array fqn, certain, global.
	 */
	public function resolve_const( string $name ): array {
		return $this->resolve_other( 'const', strtolower( $name ) );
	}

	/**
	 * Shared function and constant rules.
	 *
	 * @param string $kind function or const.
	 * @param string $lc   Lowercased name as written.
	 * @return array fqn, certain, global.
	 */
	private function resolve_other( string $kind, string $lc ): array {
		$fixed = $this->resolve_prefixed( $lc );
		if ( null !== $fixed ) {
			return array(
				'fqn'     => $fixed,
				'certain' => true,
				'global'  => false === strpos( $fixed, '\\' ) ? $fixed : '',
			);
		}
		if ( isset( $this->uses[ $kind ][ $lc ] ) ) {
			return array(
				'fqn'     => $this->uses[ $kind ][ $lc ],
				'certain' => true,
				'global'  => '',
			);
		}
		if ( '' === $this->namespace ) {
			return array(
				'fqn'     => $lc,
				'certain' => true,
				'global'  => $lc,
			);
		}
		return array(
			'fqn'     => $this->namespace . '\\' . $lc,
			'certain' => false,
			'global'  => $lc,
		);
	}

	/**
	 * Resolve fully qualified, relative and qualified names.
	 *
	 * @param string $lc Lowercased name as written.
	 * @return string|null Null for an unqualified name.
	 */
	private function resolve_prefixed( string $lc ): ?string {
		if ( '' !== $lc && '\\' === $lc[0] ) {
			return substr( $lc, 1 );
		}
		if ( 0 === strpos( $lc, 'namespace\\' ) ) {
			return $this->in_namespace( substr( $lc, 10 ) );
		}
		$pos = strpos( $lc, '\\' );
		if ( false === $pos ) {
			return null;
		}
		$first = substr( $lc, 0, $pos );
		if ( isset( $this->uses['class'][ $first ] ) ) {
			return $this->uses['class'][ $first ] . substr( $lc, $pos );
		}
		return $this->in_namespace( $lc );
	}

	/**
	 * Prefix a name with the current namespace.
	 *
	 * @param string $lc Lowercased name.
	 * @return string
	 */
	private function in_namespace( string $lc ): string {
		return '' === $this->namespace ? $lc : $this->namespace . '\\' . $lc;
	}

	/**
	 * Lowercase and strip a leading backslash.
	 *
	 * @param string $name Name.
	 * @return string
	 */
	private function clean( string $name ): string {
		return ltrim( strtolower( $name ), '\\' );
	}
}
