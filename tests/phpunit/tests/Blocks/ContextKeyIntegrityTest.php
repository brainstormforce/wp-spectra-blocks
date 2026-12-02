<?php
/**
 * Every published context key must name an attribute the block really has.
 *
 * WHY THIS EXISTS, AND WHY IT ASKS THE REGISTRY
 *
 * `providesContext` maps a context key to an ATTRIBUTE NAME. When the named
 * attribute does not exist, WordPress publishes `null` forever: the key is
 * live, consumers read it, and every one of them silently takes its fallback.
 * Nothing warns — not PHP, not the block validator, not the editor.
 *
 * The obvious way to check that is to read `block.json` and look for the
 * attribute there. That is WRONG, and wrong in the direction that does damage.
 * Block supports register attributes at REGISTRATION time that appear in no
 * `block.json`: `color` support alone adds `textColor`, `backgroundColor`,
 * `gradient` and `style`. A `block.json`-only check reports five of Spectra's
 * healthiest colour keys as dead, and acting on it would break preset-colour
 * inheritance for the children of `list`, `tabs`, `slider` and `accordion`.
 *
 * So this asks `WP_Block_Type_Registry` for what the block actually exposes.
 * The one key that really was dead — `spectra/accordion/backgroundGradient`,
 * where core registers `gradient` rather than `backgroundGradient` — is the
 * only one that survives that test, and it is now gone.
 *
 * @package Spectra\Tests
 * @since   x.x.x
 */

namespace SpectraBlocks\Tests\Blocks;

use WP_Block_Type_Registry;
use WP_UnitTestCase;

/**
 * ContextKeyIntegrityTest test case.
 *
 * @since x.x.x
 */
class ContextKeyIntegrityTest extends WP_UnitTestCase {

	/**
	 * Keys that are dead today, kept so this test guards against NEW ones.
	 *
	 * A baseline, in the same spirit as `phpstan-baseline.neon`: each of these
	 * is a real bug, none is in this change's scope, and the list should only
	 * ever shrink.
	 *
	 * The five `spectra/modal/*` entries are the ones that matter. They are not
	 * merely unused — `modal-child-popup` and `modal-child-popup-content` READ
	 * them, so the modal's position and appearance silently fall back instead of
	 * inheriting. Fixing that means finding where those values really live,
	 * which is Modal work rather than a context cleanup.
	 *
	 * `spectra/modal-child-trigger/cssClass` has no reader at all and can simply
	 * go. The two `spectra/list/*` entries are the same shape.
	 *
	 * @since x.x.x
	 * @var array<string>
	 */
	private const KNOWN_DEAD = array(
		'spectra/list/textAlignment',
		'spectra/list/totalItems',
		'spectra/modal/appearEffect',
		'spectra/modal/hPos',
		'spectra/modal/modalPosition',
		'spectra/modal/openModalAs',
		'spectra/modal/vPos',
		'spectra/modal-child-trigger/cssClass',
	);

	/**
	 * Every `providesContext` value names an attribute the registry knows.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_every_published_context_key_has_a_real_attribute() {
		$dead = array();

		foreach ( WP_Block_Type_Registry::get_instance()->get_all_registered() as $name => $type ) {
			if ( 0 !== strpos( $name, 'spectra/' ) || empty( $type->provides_context ) ) {
				continue;
			}

			$attributes = $type->attributes ?? array();

			foreach ( $type->provides_context as $key => $attribute ) {
				// A block may re-publish a context value it consumes, which is a
				// key name rather than one of its own attributes.
				if ( false !== strpos( $attribute, '/' ) ) {
					continue;
				}

				if ( in_array( $key, self::KNOWN_DEAD, true ) ) {
					continue;
				}

				if ( ! isset( $attributes[ $attribute ] ) ) {
					$dead[] = sprintf( '%s publishes "%s" from a missing attribute (%s)', $name, $key, $attribute );
				}
			}
		}

		sort( $dead );

		$this->assertSame(
			array(),
			$dead,
			"These context keys are published but can only ever be null:\n  " . implode( "\n  ", $dead )
		);
	}

	/**
	 * Every consumed context key is published by some registered block.
	 *
	 * The mirror of the above: a `usesContext` entry nobody provides is just as
	 * silent, and the B0b sweep removed eighty of them. Core and Pro keys are
	 * skipped — this suite only sees the free plugin's registrations.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_every_consumed_spectra_context_key_is_published() {
		$registered = WP_Block_Type_Registry::get_instance()->get_all_registered();
		$published  = array();

		foreach ( $registered as $type ) {
			foreach ( array_keys( $type->provides_context ?? array() ) as $key ) {
				$published[ $key ] = true;
			}
		}

		$orphans = array();

		foreach ( $registered as $name => $type ) {
			if ( 0 !== strpos( $name, 'spectra/' ) ) {
				continue;
			}

			foreach ( $type->uses_context ?? array() as $key ) {
				if ( 0 !== strpos( $key, 'spectra/' ) ) {
					continue;
				}

				if ( ! isset( $published[ $key ] ) ) {
					$orphans[] = sprintf( '%s reads "%s", which nothing publishes', $name, $key );
				}
			}
		}

		sort( $orphans );

		$this->assertSame(
			array(),
			$orphans,
			"These context keys are consumed but never published:\n  " . implode( "\n  ", $orphans )
		);
	}
}
