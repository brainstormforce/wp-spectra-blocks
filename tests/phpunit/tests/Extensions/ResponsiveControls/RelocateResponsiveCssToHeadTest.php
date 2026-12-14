<?php
/**
 * The responsive block CSS is relocated into <head> to stop an unstyled flash.
 *
 * `spectra-responsive-styles` is attached with wp_add_inline_style() while blocks
 * render on `render_block` — during the_content(), after wp_head() — so WordPress
 * flushes it with the footer styles and the first block paints before the CSS is
 * parsed (#1241). `relocate_responsive_css_to_head()` is the output-buffer callback
 * that moves that single inline <style> up before </head>. These cases pin its
 * behaviour: a footer style is moved, a style already in <head> and markup without
 * the handle are left byte-identical, and the CSS value is spliced by position so a
 * `$` or `\` in it is never corrupted.
 *
 * @package Spectra\Tests
 * @since   x.x.x
 */

namespace SpectraBlocks\Tests\Extensions\ResponsiveControls;

use SpectraBlocks\Extensions\ResponsiveControls;
use WP_UnitTestCase;

/**
 * RelocateResponsiveCssToHeadTest test case.
 *
 * @since x.x.x
 */
class RelocateResponsiveCssToHeadTest extends WP_UnitTestCase {

	/**
	 * The id WordPress prints for the responsive-styles inline <style>.
	 *
	 * @since x.x.x
	 * @var string
	 */
	private const STYLE_ID = 'spectra-responsive-styles-inline-css';

	/**
	 * Run markup through the relocation callback.
	 *
	 * @since x.x.x
	 * @param string $html Page markup.
	 * @return string The relocated markup.
	 */
	private function relocate( string $html ): string {
		return ResponsiveControls::instance()->relocate_responsive_css_to_head( $html );
	}

	/**
	 * A footer-placed style is moved to just before </head>, once.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_footer_style_is_moved_into_head(): void {
		$style = "<style id='" . self::STYLE_ID . "'>.a{color:red}</style>";
		$html  = "<html><head><title>t</title></head><body><main>c</main>{$style}</body></html>";

		$out = $this->relocate( $html );

		$this->assertSame( 1, substr_count( $out, self::STYLE_ID ), 'The style must not be duplicated.' );
		$this->assertLessThan( strpos( $out, '</head>' ), strpos( $out, self::STYLE_ID ), 'The style must sit before </head>.' );
		$this->assertLessThan( strpos( $out, '<body>' ), strpos( $out, self::STYLE_ID ), 'The style must no longer be in the body/footer.' );
		$this->assertStringContainsString( '.a{color:red}', $out, 'The CSS payload must survive.' );
	}

	/**
	 * A style already inside <head> is left exactly as it was.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_style_already_in_head_is_unchanged(): void {
		$html = "<html><head><style id='" . self::STYLE_ID . "'>.a{color:red}</style></head><body>x</body></html>";

		$this->assertSame( $html, $this->relocate( $html ), 'A style already hoisted (e.g. core 6.9 classic-theme hoist) must not move.' );
	}

	/**
	 * Markup without the handle, or without a </head>, passes through untouched.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_unrelated_markup_is_unchanged(): void {
		$no_handle = "<html><head></head><body><style id='other-inline-css'>.a{}</style></body></html>";
		$this->assertSame( $no_handle, $this->relocate( $no_handle ), 'Markup without the responsive-styles handle must be untouched.' );

		$no_head = "<div><style id='" . self::STYLE_ID . "'>.a{color:red}</style></div>";
		$this->assertSame( $no_head, $this->relocate( $no_head ), 'Markup without a </head> must be untouched.' );
	}

	/**
	 * The CSS is spliced by byte position, so `$`, `\` and data URIs survive.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_css_value_is_preserved_byte_for_byte(): void {
		$css   = '.a{background:url(data:image/svg+xml;base64,PD94)}.b{content:"\\2014 $0 \\\\"}';
		$style = "<style id='" . self::STYLE_ID . "'>{$css}</style>";
		$html  = "<html><head></head><body>c{$style}</body></html>";

		$out = $this->relocate( $html );

		$this->assertStringContainsString( $css, $out, 'A splice must not interpret `$` or `\\` in the CSS.' );
		$this->assertLessThan( strpos( $out, '</head>' ), strpos( $out, self::STYLE_ID ), 'The style must land before </head>.' );
	}
}
