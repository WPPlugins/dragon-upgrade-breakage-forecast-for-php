<?php
/**
 * Rule interface.
 *
 * @package DragonPhpCompatibilityChecker
 */

namespace DragonPhpCompatibilityChecker\Engine;

defined( 'ABSPATH' ) || exit;

/**
 * A compatibility rule. Subscribes to tracker events and reports through the
 * context.
 */
interface Rule {
	/**
	 * Stable rule id.
	 *
	 * @return string
	 */
	public function id(): string;

	/**
	 * Registers the rule's listeners.
	 *
	 * @param Scope_Tracker $tracker Tracker to listen on.
	 * @param Context       $ctx     Reporting context.
	 * @return void
	 */
	public function subscribe( Scope_Tracker $tracker, Context $ctx ): void;
}
