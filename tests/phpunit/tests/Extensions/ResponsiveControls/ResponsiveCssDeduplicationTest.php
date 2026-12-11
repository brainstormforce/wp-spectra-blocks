<?php
/**
 * Responsive CSS carries only what a breakpoint changes from the base band.
 *
 * The generator compiles each band as its full merged rule set (band over base),
 * so every desktop declaration was written again, unchanged, inside the tablet
 * and mobile media queries — a single container measured 86-89% identical copies
 * (#945). `deduplicate_responsive_css()` splices out the base-identical
 * declarations from each `@media` band (cascade-safe: the base band is unqueried
 * and already applies at every width) while leaving every surviving byte — the
 * base band, untouched bands, and the declarations a band genuinely changes —
 * exactly as the generator emitted it.
 *
 * @package Spectra\Tests
 * @since   x.x.x
 */

namespace SpectraBlocks\Tests\Extensions\ResponsiveControls;

use SpectraBlocks\Extensions\ResponsiveControls;
use ReflectionMethod;
use WP_UnitTestCase;

/**
 * ResponsiveCssDeduplicationTest test case.
 *
 * @since x.x.x
 */
class ResponsiveCssDeduplicationTest extends WP_UnitTestCase {

	/**
	 * Invoke the private deduplicator.
	 *
	 * @since x.x.x
	 * @param string $css CSS to deduplicate.
	 * @return string Deduplicated CSS.
	 */
	private function dedupe( string $css ): string {
		$method = new ReflectionMethod( ResponsiveControls::class, 'deduplicate_responsive_css' );
		$method->setAccessible( true );
		return (string) $method->invoke( null, $css );
	}

	/**
	 * A band that repeats the base verbatim is dropped; the base stays byte-identical.
	 *
	 * @since x.x.x
	 */
	public function test_band_identical_to_base_is_removed_and_base_is_untouched(): void {
		$css = 'S{color: red;gap: 10px;} @media (max-width:781px){S{color: red;gap: 10px;}}';
		$out = $this->dedupe( $css );

		$this->assertStringContainsString( 'S{color: red;gap: 10px;}', $out, 'The base band must survive byte-for-byte.' );
		$this->assertStringNotContainsString( '@media', $out, 'A band identical to base is redundant and must be dropped.' );
	}

	/**
	 * A band keeps the property it changes, byte-for-byte, and drops the rest.
	 *
	 * @since x.x.x
	 */
	public function test_band_keeps_changed_declaration_verbatim(): void {
		$css = 'S{color: red;gap: 10px;} @media (max-width:781px){S{color: red;gap: 20px;}}';
		$out = $this->dedupe( $css );

		$this->assertStringContainsString( '@media (max-width:781px){S{gap: 20px;}}', $out, 'The changed gap must survive exactly as emitted, with its spacing and trailing semicolon.' );
		$this->assertStringNotContainsString( 'color: red;gap: 20px', $out, 'The colour, unchanged from base, must not repeat in the band.' );
	}

	/**
	 * A band that changes nothing from base-identical values is left byte-identical.
	 *
	 * @since x.x.x
	 */
	public function test_untouched_band_is_byte_identical(): void {
		$css = 'S{color: red;} @media (max-width:781px){S{gap: 20px;}}';
		$this->assertSame( $css, $this->dedupe( $css ), 'A band with nothing to drop must pass through unchanged.' );
	}

	/**
	 * A genuine per-band reset (auto over a fixed base) is preserved.
	 *
	 * @since x.x.x
	 */
	public function test_reset_that_differs_from_base_is_kept(): void {
		$css = 'X{height: 500px;} @media (max-width:480px){X{height: auto;}}';
		$this->assertStringContainsString( '@media (max-width:480px){X{height: auto;}}', $this->dedupe( $css ), 'A mobile reset that differs from base must be kept, or the fixed height would keep applying.' );
	}

	/**
	 * A band re-emitting the inherited base value is dropped (the base still applies).
	 *
	 * @since x.x.x
	 */
	public function test_inherited_re_emission_is_dropped(): void {
		$css = 'X{height: 500px;} @media (max-width:781px){X{height: 500px;}}';
		$this->assertStringNotContainsString( '@media', $this->dedupe( $css ), 'An unset band inherits from base; its re-emitted copy is redundant.' );
	}

	/**
	 * Declaration values are preserved byte-for-byte.
	 *
	 * A `url()` data URI (which contains `;`, `{` and `}`) and a range media query
	 * (which contains `<` and `>`) must pass through the parser untouched.
	 *
	 * @since x.x.x
	 */
	public function test_values_are_preserved_byte_for_byte(): void {
		$data = 'S{background-image:url(data:image/svg+xml;base64,PHN2ZyB7fQ==);color:red} @media (max-width:781px){S{color:red}}';
		$out  = $this->dedupe( $data );
		$this->assertStringContainsString( 'url(data:image/svg+xml;base64,PHN2ZyB7fQ==)', $out, 'The data URI must survive untouched.' );

		$range = 'S{color:red} @media (480px < width <= 782px){S{color:blue}}';
		$this->assertSame( $range, $this->dedupe( $range ), 'A range media query with a real override must pass through byte-identical.' );
	}

	/**
	 * A longhand that equals base must survive when the band keeps a shorthand of the
	 * same family: pruning it would let the `mask:` shorthand reset it to its default on
	 * that device. Regression for the Separator mask-size/-repeat case (#1413 review).
	 *
	 * @since x.x.x
	 */
	public function test_kept_mask_shorthand_protects_matching_longhands(): void {
		$css = '.sep{mask:url(x) center;mask-size:20px 100%;mask-repeat:repeat-x;} @media (max-width:781px){.sep{mask:url(y) center;mask-size:20px 100%;mask-repeat:repeat-x;}}';
		$out = $this->dedupe( $css );

		$this->assertStringContainsString( '@media (max-width:781px){.sep{mask:url(y) center;mask-size:20px 100%;mask-repeat:repeat-x;}}', $out, 'mask-size / mask-repeat must stay in the band — the kept mask shorthand would otherwise reset them.' );
	}

	/**
	 * `border-top-color` that equals base must survive when the band keeps a `border`
	 * shorthand: pruning it would let the shorthand recolour the top side on that device.
	 * Regression for the Container top-border case (#1413 review).
	 *
	 * @since x.x.x
	 */
	public function test_kept_border_shorthand_protects_matching_side_colour(): void {
		$css = '.c{border:1px solid red;border-top-color:blue;} @media (max-width:781px){.c{border:1px solid green;border-top-color:blue;}}';
		$out = $this->dedupe( $css );

		$this->assertStringContainsString( '@media (max-width:781px){.c{border:1px solid green;border-top-color:blue;}}', $out, 'border-top-color must stay — the kept border shorthand would otherwise reset the top side to green.' );
	}

	/**
	 * A declaration that equals base under one selector must survive when another selector
	 * in the band keeps an override of the same family, even across rules. Otherwise an
	 * equal-specificity rule (core's constrained-layout width) would win once Spectra's
	 * base-matching rule is removed. Regression for #1413 review.
	 *
	 * @since x.x.x
	 */
	public function test_cross_rule_family_override_protects_base_matching_rule(): void {
		$css = '.cl > .alignwide{max-width:1000px;} .cl > :not(.alignleft){max-width:1000px;} @media (max-width:781px){.cl > .alignwide{max-width:900px;} .cl > :not(.alignleft){max-width:1000px;}}';
		$out = $this->dedupe( $css );

		$this->assertStringContainsString( '.cl > :not(.alignleft){max-width:1000px;}', $out, 'Spectra\'s base-matching width rule must stay in the band so it keeps winning over core\'s equal-specificity rule.' );
		$this->assertStringContainsString( '.cl > .alignwide{max-width:900px;}', $out, 'The real tablet override is untouched.' );
	}
}
