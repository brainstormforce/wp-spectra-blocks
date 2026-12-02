<?php
/**
 * A tab panel's text colour reaches the headings inside it.
 *
 * WHY THIS EXISTS
 *
 * Themes colour headings explicitly — Astra's `h2`, Spectra One's theme.json —
 * so a heading inside a panel keeps the theme colour unless the panel's
 * stylesheet forces its descendants to inherit. The 1.0.14 stylesheet did
 * that for the panel's own text colour and its hover (`*:not(.spectra-text-color)
 * { color: inherit }`); the move to carriers and author markers dropped it,
 * and the panel's own resting colour became core's `has-text-color` paint,
 * which never had it. The paragraphs beside the heading still inherited, so
 * the gap showed only on headings. QA, 2026-11-10: "Panel text hover is not
 * working" — the canvas turned the heading orange, the front end did not.
 *
 * The cascade itself is covered by `tests/contract/tab-panel-text-inherit-contract.mjs`
 * (headless Chromium, skipped where no browser is installed). This pins the
 * rules the contract relies on in the BUILT stylesheet, so CI catches the
 * rule going missing even without a browser.
 *
 * @package Spectra_Blocks
 * @since   x.x.x
 */

/**
 * TabPanelTextInheritTest test case.
 *
 * @since x.x.x
 */
class TabPanelTextInheritTest extends WP_UnitTestCase {

	/**
	 * The built panel stylesheet, with runs of whitespace collapsed to one
	 * space so descendant combinators survive.
	 *
	 * @since x.x.x
	 * @return string
	 */
	private function built_css(): string {
		$css = (string) preg_replace(
			'/\s+/',
			' ',
			(string) file_get_contents( dirname( __DIR__, 4 ) . '/../build/blocks/tabs-child-tabpanel/style-index.css' )
		);

		$this->assertNotEmpty( $css, 'The built stylesheet is missing — run `npm run build`.' );

		return $css;
	}

	/**
	 * Every descendant inherits the panel's RESTING colour, whether the panel
	 * picked it (core's paint) or the tabs block's Panel Text supplied it — and
	 * a child that authored a colour of its own is left alone.
	 *
	 * @return void
	 */
	public function test_descendants_inherit_the_panels_resting_colour() {
		$css        = $this->built_css();
		$exclusions = ':not(.has-text-color):not(.spectra-has-text-color):not(.spectra-text-color)';

		$this->assertStringContainsString(
			'.wp-block-spectra-tabs-child-tabpanel[class*=wp-block].has-text-color ' . $exclusions,
			$css,
			'A panel that picked its own text colour no longer makes its descendants inherit; a heading inside keeps the theme colour.'
		);
		$this->assertStringContainsString(
			':where(.wp-block-spectra-tabs.spectra-has-text-color-secondary) .wp-block-spectra-tabs-child-tabpanel[class*=wp-block] ' . $exclusions . '{color:inherit}',
			$css,
			'The tabs block\'s Panel Text no longer reaches the headings inside a panel.'
		);
	}

	/**
	 * The same on HOVER, for the panel's own hover colour and the tabs block's
	 * Panel Text Hover; a child with a hover colour of its own keeps it. The
	 * colour rule itself stays `!important`, which is what beats a resting
	 * paint on hover.
	 *
	 * @return void
	 */
	public function test_descendants_inherit_the_panels_hover_colour() {
		$css        = $this->built_css();
		$exclusions = ':not(.spectra-has-text-color-hover):not(.spectra-text-color-hover)';

		$this->assertStringContainsString(
			'.wp-block-spectra-tabs-child-tabpanel[class*=wp-block]:hover.spectra-has-text-color-hover ' . $exclusions,
			$css,
			'The panel\'s own Text Hover no longer reaches the headings inside it.'
		);
		$this->assertStringContainsString(
			':where(.wp-block-spectra-tabs.spectra-has-text-color-hover-secondary,.wp-block-spectra-tabs.spectra-has-text-color-secondary) .wp-block-spectra-tabs-child-tabpanel[class*=wp-block]:hover ' . $exclusions . '{color:inherit}',
			$css,
			'The tabs block\'s Panel Text Hover no longer reaches the headings inside a panel.'
		);
		$this->assertStringContainsString(
			'{color:var(--spectra-panel-text-color-hover,var(--spectra-panel-text-color))!important}',
			$css,
			'The hover colour rule lost its chain or its !important.'
		);
	}

	/**
	 * The page gets what the gated rules key on: the marker and the carrier
	 * for a panel's own hover colour, and core's class for its own resting pick.
	 *
	 * @return void
	 */
	public function test_the_rendered_panel_carries_the_marker_and_the_carrier() {
		$id = 'tp' . wp_generate_password( 6, false );
		wp_styles()->add_data( 'spectra-responsive-styles', 'after', array() );

		$markup = do_blocks(
			'<!-- wp:spectra/tabs {"variationSelected":true,"currentTab":0,"spectraId":"' . $id . '"} -->'
			. '<!-- wp:spectra/tabs-child-tab-wrapper {"spectraId":"' . $id . 'w"} --><!-- wp:spectra/tabs-child-tab-button {"currentTab":0,"text":"One","spectraId":"' . $id . 'b"} /--><!-- /wp:spectra/tabs-child-tab-wrapper -->'
			. '<!-- wp:spectra/tabs-child-tabpanel {"currentTab":0,"textColorHover":"#ff6900","textColor":"vivid-green-cyan","spectraId":"' . $id . 'p"} -->'
			. '<!-- wp:spectra/content {"text":"Heading","tagName":"h2","isRootBlock":false,"spectraId":"' . $id . 'h"} /-->'
			. '<!-- /wp:spectra/tabs-child-tabpanel -->'
			. '<!-- /wp:spectra/tabs -->'
		);

		$css = (string) preg_replace(
			'/\s+/',
			'',
			implode( '', (array) ( wp_styles()->get_data( 'spectra-responsive-styles', 'after' ) ?: array() ) )
		);

		$panel = new WP_HTML_Tag_Processor( $markup );
		$this->assertTrue( $panel->next_tag( array( 'class_name' => 'wp-block-spectra-tabs-child-tabpanel' ) ), 'The panel did not render.' );
		$this->assertTrue( $panel->has_class( 'spectra-has-text-color-hover' ), 'The panel is not marked as having authored a hover colour; the gated inherit rule has nothing to fire on.' );
		$this->assertTrue( $panel->has_class( 'has-text-color' ), 'Core\'s text-colour class is missing from a panel with a palette pick; the resting inherit rule has nothing to fire on.' );
		$this->assertStringContainsString(
			'--spectra-panel-text-color-hover:#ff6900',
			$css,
			'The panel\'s own hover colour is not emitted as the carrier the stylesheet reads.'
		);
	}
}
