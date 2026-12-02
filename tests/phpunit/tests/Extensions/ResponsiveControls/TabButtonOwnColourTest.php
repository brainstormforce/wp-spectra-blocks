<?php
/**
 * A tab button's own custom colour out-ranks the tabs block's.
 *
 * The button resolves each colour nearest first — its own palette pick, its
 * own custom pick, the tabs block's palette pick, the tabs block's custom pick
 * — and paints the winner on a carrier (`--spectra-text-color` and friends).
 * The button's own custom pick was missing from that chain, so the carrier
 * held the parent's value even on a button that had chosen its own. Nothing
 * showed at rest, because core paints the custom pick inline and that won; but
 * the active and hover rules read the carrier with `!important`, so the
 * current tab, and any tab under the pointer, wore the parent's colour.
 *
 * @package SpectraBlocks
 * @since   x.x.x
 */

namespace SpectraBlocks\Tests\Extensions\ResponsiveControls;

use WP_UnitTestCase;

/**
 * TabButtonOwnColourTest test case.
 *
 * @since x.x.x
 */
class TabButtonOwnColourTest extends WP_UnitTestCase {

	/**
	 * Render a tabs block with one button and return the button's inline carriers.
	 *
	 * @since x.x.x
	 * @param array<string, mixed> $tabs   Attributes for the tabs block.
	 * @param array<string, mixed> $button Attributes for the tab button.
	 * @return array<string, string> Custom properties painted inline on the button, by name.
	 */
	private function carriers( array $tabs, array $button = array() ): array {
		$id = 'tb' . wp_generate_password( 6, false );

		$tabs['spectraId']         = $id . 't';
		$tabs['variationSelected'] = true;
		$tabs['currentTab']        = 0;
		$button['spectraId']       = $id . 'b';
		$button['currentTab']      = 0;
		$button['text']            = 'Tab';

		$markup = do_blocks(
			'<!-- wp:spectra/tabs ' . wp_json_encode( $tabs ) . ' -->'
			. '<!-- wp:spectra/tabs-child-tab-wrapper {"spectraId":"' . $id . 'w"} -->'
			. '<!-- wp:spectra/tabs-child-tab-button ' . wp_json_encode( $button ) . ' /-->'
			. '<!-- /wp:spectra/tabs-child-tab-wrapper -->'
			. '<!-- /wp:spectra/tabs -->'
		);

		$this->assertMatchesRegularExpression(
			'/<[a-z]+[^>]*class="[^"]*wp-block-spectra-tabs-child-tab-button[^>]*>/',
			$markup,
			'The tab button did not render, so an assertion about its inline paint would pass vacuously.'
		);

		preg_match( '/<[a-z]+[^>]*class="[^"]*wp-block-spectra-tabs-child-tab-button[^>]*>/', $markup, $tag );
		preg_match( '/style="([^"]*)"/', $tag[0], $style );
		preg_match_all( '/(--spectra-[a-z-]+):\s*([^;]+);?/', $style[1] ?? '', $pairs, PREG_SET_ORDER );

		$carriers = array();
		foreach ( $pairs as $pair ) {
			$carriers[ $pair[1] ] = trim( $pair[2] );
		}

		return $carriers;
	}

	/**
	 * The button's own custom text colour beats the tabs block's custom one.
	 *
	 * The case from the report: a custom red on the tabs block, a custom green
	 * on one tab, and the current tab rendering red.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_the_buttons_own_custom_text_colour_beats_the_parents_custom_one() {
		$carriers = $this->carriers(
			array( 'style' => array( 'color' => array( 'text' => '#ff0000' ) ) ),
			array( 'style' => array( 'color' => array( 'text' => '#00ff37' ) ) )
		);

		$this->assertSame( '#00ff37', $carriers['--spectra-text-color'] ?? null, "The button's carrier holds the parent's custom colour, so the active and hover rules paint the parent's colour on a tab that chose its own." );
	}

	/**
	 * The button's own custom text colour beats the tabs block's palette pick too.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_the_buttons_own_custom_text_colour_beats_the_parents_palette_pick() {
		$carriers = $this->carriers(
			array( 'textColor' => 'vivid-red' ),
			array( 'style' => array( 'color' => array( 'text' => '#00ff37' ) ) )
		);

		$this->assertSame( '#00ff37', $carriers['--spectra-text-color'] ?? null, "The parent's palette pick out-ranked the button's own custom colour." );
	}

	/**
	 * A button with no colour of its own still takes the tabs block's custom one.
	 *
	 * The fallback the report's other tabs rely on: the parent's red reaches
	 * every tab that set nothing.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_the_parents_custom_text_colour_still_reaches_a_button_with_none() {
		$carriers = $this->carriers(
			array( 'style' => array( 'color' => array( 'text' => '#ff0000' ) ) )
		);

		$this->assertSame( '#ff0000', $carriers['--spectra-text-color'] ?? null, "A tab with no colour of its own no longer inherits the tabs block's custom colour." );
	}

	/**
	 * The button's own palette pick still comes first.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_the_buttons_own_palette_pick_still_wins() {
		$slug = $this->a_declared_palette_slug();

		$carriers = $this->carriers(
			array( 'style' => array( 'color' => array( 'text' => '#ff0000' ) ) ),
			array(
				'textColor' => $slug,
				'style'     => array( 'color' => array( 'text' => '#00ff37' ) ),
			)
		);

		$this->assertSame( "var(--wp--preset--color--{$slug})", $carriers['--spectra-text-color'] ?? null, "The button's palette pick has to out-rank everything, its own custom value included: core clears the custom value when a palette colour is chosen, and the reverse." );
	}

	/**
	 * The same chain for the button's custom background and gradient.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_the_buttons_own_custom_background_and_gradient_beat_the_parents() {
		$gradient = 'linear-gradient(135deg,rgb(2,3,129) 0%,rgb(40,116,252) 100%)';
		$carriers = $this->carriers(
			array(
				'backgroundColor'    => '#111111',
				'backgroundGradient' => 'linear-gradient(90deg,#000 0%,#fff 100%)',
			),
			array(
				'style' => array(
					'color' => array(
						'background' => '#445566',
						'gradient'   => $gradient,
					),
				),
			)
		);

		$this->assertSame( '#445566', $carriers['--spectra-background-color'] ?? null, "The button's own custom background lost to the tabs block's." );
		$this->assertSame( $gradient, $carriers['--spectra-background-gradient'] ?? null, "The button's own custom gradient lost to the tabs block's." );
	}

	/**
	 * The stylesheet's state rules read the carrier, which is why the chain matters.
	 *
	 * Documents the dependency rather than any new behaviour: the current tab
	 * and the hovered tab are painted from `--spectra-text-color` with
	 * `!important`, which out-ranks the inline paint core gives a custom pick.
	 * If these rules ever stop reading the carrier, the chain above stops being
	 * what decides the colour, and this test says so.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_the_state_rules_paint_the_carrier() {
		$css = (string) preg_replace(
			'/\s+/',
			'',
			(string) file_get_contents( dirname( __DIR__, 4 ) . '/../build/blocks/tabs-child-tab-button/style-index.css' )
		);

		$this->assertNotEmpty( $css, 'The built stylesheet is missing — run `npm run build`.' );

		// Each rule is a selector list; the gate on the button's own rest class
		// has to be one of its members.
		$this->assertSame( 1, preg_match( '/([^{}]+)\{color:var\(--spectra-text-color-active,var\(--spectra-text-color\)\)!important\}/', $css, $active ), 'The current tab no longer paints its text from the carrier.' );
		$this->assertStringContainsString( '.spectra-block-is-active.spectra-text-color', $active[1], "The current tab's rule is no longer gated on the button's own rest colour class." );

		$this->assertSame( 1, preg_match( '/([^{}]+)\{color:var\(--spectra-text-color-hover,var\(--spectra-text-color\)\)!important\}/', $css, $hover ), 'The hovered tab no longer paints its text from the carrier.' );
		$this->assertStringContainsString( ':hover:not(.spectra-block-is-active).spectra-text-color', $hover[1], "The hovered tab's rule is no longer gated on the button's own rest colour class." );
	}

	/**
	 * A slug the active theme declares.
	 *
	 * @since x.x.x
	 * @return string The first declared palette slug.
	 */
	private function a_declared_palette_slug(): string {
		$settings = wp_get_global_settings( array( 'color', 'palette' ) );

		foreach ( array( 'theme', 'default', 'custom' ) as $origin ) {
			foreach ( (array) ( $settings[ $origin ] ?? array() ) as $preset ) {
				if ( is_array( $preset ) && ! empty( $preset['slug'] ) ) {
					return (string) $preset['slug'];
				}
			}
		}

		$this->markTestSkipped( 'The test theme declares no palette, so there is no slug to pick.' );
	}
}
