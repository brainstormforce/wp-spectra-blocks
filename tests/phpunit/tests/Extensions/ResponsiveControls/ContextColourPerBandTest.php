<?php
/**
 * A colour a parent publishes as context bands for the child that paints it.
 *
 * WHY THIS SHAPE
 *
 * Some colours are owned by a parent and painted by a child: the parent declares
 * the attribute, shows the only UI for it and publishes it through
 * `providesContext`. The value reaches the child already collapsed to a single
 * string, so there is nothing per-band left for the child to resolve.
 *
 * Rather than teach every child to resolve context per band, the PARENT emits
 * the banded declaration. For `spectra/counter` the two progress colours are
 * custom properties, and custom properties inherit — so one declaration on the
 * counter reaches the child with no child-side resolution at all.
 *
 * Neither block may then set those properties inline. An inline declaration
 * outranks a stylesheet rule of any specificity, so the base value would apply
 * at every width — the trap `counter-child-progress-bar/controller.php` already
 * records for `barHeight`. Both blocks painted these inline before and both had
 * to stop, which is what these tests hold in place.
 *
 * Nothing is lost by removing them. The defaults live on as `var()` fallbacks
 * that match what the inline paints applied: `#007cba` / `#e0e0e0` on the
 * circular `stroke` rules in the counter's `style.scss`, `#4a90e2` / `#e6e6e6`
 * on the bar rules in the child's.
 *
 * @package Spectra\Tests
 * @since   x.x.x
 */

namespace SpectraBlocks\Tests\Extensions\ResponsiveControls;

use SpectraBlocks\Extensions\ResponsiveControls;
use WP_UnitTestCase;

/**
 * ContextColourPerBandTest test case.
 *
 * @since x.x.x
 */
class ContextColourPerBandTest extends WP_UnitTestCase {

	/**
	 * Render a counter carrying per-device values, and split the CSS by band.
	 *
	 * @since x.x.x
	 * @param array<string, mixed> $counter_attrs Attributes for the parent counter.
	 * @return array{markup: string, base: string, tablet: string, mobile: string}
	 */
	private function paint( array $counter_attrs ): array {
		$id = 'cx' . wp_generate_password( 6, false );
		wp_styles()->add_data( 'spectra-responsive-styles', 'after', array() );

		$counter_attrs['spectraId']    = $id;
		$counter_attrs['counterStyle'] = $counter_attrs['counterStyle'] ?? 'bar';

		$markup = do_blocks(
			'<!-- wp:spectra/counter ' . wp_json_encode( $counter_attrs ) . ' -->'
			. '<!-- wp:spectra/counter-child-progress-bar {"spectraId":"' . $id . 'c"} /-->'
			. '<!-- /wp:spectra/counter -->'
		);

		$css = (string) preg_replace(
			'/\s+/',
			' ',
			implode( '', (array) ( wp_styles()->get_data( 'spectra-responsive-styles', 'after' ) ?: array() ) )
		);

		// Band queries come from the resolver, never a literal — below 7.1 the
		// plugin emits its own fallback bands and a hardcoded query matches none.
		$queries = ResponsiveControls::instance()->get_media_queries();
		$t       = isset( $queries['@tablet'] ) ? strpos( $css, '@media ' . $queries['@tablet'] ) : false;
		$m       = isset( $queries['@mobile'] ) ? strpos( $css, '@media ' . $queries['@mobile'] ) : false;

		return array(
			'markup' => $markup,
			'base'   => substr( $css, 0, false === $t ? strlen( $css ) : $t ),
			'tablet' => false === $t ? '' : substr( $css, $t, ( false === $m ? strlen( $css ) : $m ) - $t ),
			'mobile' => false === $m ? '' : substr( $css, $m ),
		);
	}

	/**
	 * The parent's per-device progress colours are emitted once per band.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_parent_published_colour_is_emitted_per_band() {
		$painted = $this->paint(
			array(
				'progressColor' => 'rgb(255, 0, 0)',
				'style'         => array(
					'progressColor' => 'rgb(255, 0, 0)',
					'@tablet'       => array( 'progressColor' => 'rgb(0, 128, 0)' ),
					'@mobile'       => array( 'progressColor' => 'rgba(0, 0, 255, 0.5)' ),
				),
			)
		);

		$expected = array(
			'base'   => 'rgb(255, 0, 0)',
			'tablet' => 'rgb(0, 128, 0)',
			'mobile' => 'rgba(0, 0, 255, 0.5)',
		);

		foreach ( $expected as $band => $value ) {
			$this->assertStringContainsString(
				'--spectra-counter-progress-color:' . $value,
				$painted[ $band ],
				sprintf( 'The %s band did not carry the parent-published progress colour.', $band )
			);
		}
	}

	/**
	 * Neither block pins the property inline when the parent supplies it.
	 *
	 * This is the assertion that matters: an inline declaration on the counter
	 * or on the progress bar would outrank every band and the colour would
	 * never change with the viewport.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_neither_block_emits_the_property_inline_when_the_parent_supplies_it() {
		$painted = $this->paint(
			array(
				'progressColor' => 'rgb(255, 0, 0)',
				'style'         => array(
					'progressColor' => 'rgb(255, 0, 0)',
					'@tablet'       => array( 'progressColor' => 'rgb(0, 128, 0)' ),
				),
			)
		);

		$this->assertStringContainsString(
			'wp-block-spectra-counter-child-progress-bar',
			$painted['markup'],
			'The child block did not render, so an assertion about its inline style would pass vacuously.'
		);

		$this->assertDoesNotMatchRegularExpression(
			'/style="[^"]*--spectra-counter-progress-color/',
			$painted['markup'],
			'A block set the custom property inline, which outranks every banded rule.'
		);
	}

	/**
	 * With no value authored, nothing paints the property inline either.
	 *
	 * The inline paints are gone from both blocks unconditionally, not just when
	 * the parent happens to hold a value. That matters for the case the old
	 * conditional could not cover: a colour authored ONLY on a narrow band. The
	 * parent's base is empty there, so a "paint inline when the parent supplies
	 * nothing" rule would have fired and pinned the default over the one band
	 * the user actually set.
	 *
	 * The default is not lost — `style.scss` supplies it as a `var()` fallback,
	 * which no inline declaration is needed to reach.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_nothing_is_pinned_inline_when_no_value_is_authored() {
		$painted = $this->paint( array() );

		$this->assertStringContainsString(
			'wp-block-spectra-counter-child-progress-bar',
			$painted['markup'],
			'The child block did not render, so an assertion about its inline style would pass vacuously.'
		);

		$this->assertDoesNotMatchRegularExpression(
			'/style="[^"]*--spectra-counter-progress-(color|bg-color)/',
			$painted['markup'],
			'An unauthored colour was still pinned inline; the style.scss fallback supplies it instead.'
		);
	}

	/**
	 * A band authored without a base value still reaches the block.
	 *
	 * This is the case the removed conditional would have broken, so it is worth
	 * asserting directly rather than only reasoning about it.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_a_tablet_only_colour_bands_with_no_base_value() {
		$painted = $this->paint(
			array(
				'style' => array(
					'@tablet' => array( 'progressColor' => 'rgb(0, 128, 0)' ),
				),
			)
		);

		$this->assertStringContainsString(
			'--spectra-counter-progress-color:rgb(0, 128, 0)',
			$painted['tablet'],
			'A tablet-only colour did not reach the tablet band.'
		);

		$this->assertDoesNotMatchRegularExpression(
			'/style="[^"]*--spectra-counter-progress-color/',
			$painted['markup'],
			'An inline declaration would outrank the tablet band and defeat the only value the user set.'
		);
	}

	/**
	 * The circular style is painted by the bands, not by an SVG attribute.
	 *
	 * Registering an attribute as per-device has a consequence worth pinning
	 * down: `remove_conflicting_core_attributes()` strips it from `$attrs` on
	 * `render_block_data`, which runs BEFORE `WP_Block` computes
	 * `providesContext`. So a colour the counter publishes as context no longer
	 * reaches the child in PHP at all, and `view.php` cannot paint the authored
	 * value into the SVG `stroke` presentation attribute the way it used to.
	 *
	 * That costs nothing here, because CSS was always the real paint: the
	 * counter's `style.scss` sets `stroke` from the same custom property on
	 * `.spectra-counter-circular-wrapper .spectra-counter-progress`, and a CSS
	 * rule outranks a presentation attribute. The child renders a second,
	 * duplicate circular SVG outside that wrapper, but `style.scss` gives it
	 * `display: none`, so nothing depends on its stroke either.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_circular_is_painted_by_the_bands_not_a_presentation_attribute() {
		$painted = $this->paint(
			array(
				'counterStyle'  => 'circular',
				'progressColor' => 'rgb(255, 0, 0)',
				'style'         => array(
					'progressColor' => 'rgb(255, 0, 0)',
					'@tablet'       => array( 'progressColor' => 'rgb(0, 128, 0)' ),
				),
			)
		);

		$this->assertStringContainsString(
			'spectra-counter-circular-wrapper',
			$painted['markup'],
			'The circular wrapper did not render, so the assertions below would not mean anything.'
		);

		$this->assertStringContainsString(
			'--spectra-counter-progress-color:rgb(255, 0, 0)',
			$painted['base'],
			'The base band did not carry the circular progress colour.'
		);

		$this->assertStringContainsString(
			'--spectra-counter-progress-color:rgb(0, 128, 0)',
			$painted['tablet'],
			'The tablet band is what repaints the circular stroke, and it was not emitted.'
		);

		$this->assertDoesNotMatchRegularExpression(
			'/style="[^"]*--spectra-counter-progress-color/',
			$painted['markup'],
			'The circular style pinned the custom property inline, which outranks every band.'
		);

		$this->assertStringNotContainsString(
			'stroke=""',
			$painted['markup'],
			'An empty presentation attribute was emitted; it should be omitted when there is no value.'
		);
	}
}
