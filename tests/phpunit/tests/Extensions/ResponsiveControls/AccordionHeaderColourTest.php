<?php
/**
 * The header's colour chain, resolved by the cascade instead of by PHP.
 *
 * WHY THIS SHAPE
 *
 * Three blocks can supply an `accordion-child-header`'s colours — the header
 * itself, the item it sits in, and the accordion above that.
 * `accordion-child-header/controller.php` resolved that chain in PHP
 * (`own ?? item …Secondary ?? accordion …Secondary`) and painted the winner
 * INLINE. An inline declaration outranks a stylesheet rule of any specificity,
 * so the base value applied at every width and nothing could be per-device.
 *
 * Each level now emits its own value on its OWN element under the
 * `--spectra-header-*` names, and the nearest one wins by inheritance. That
 * reproduces the precedence exactly and costs no specificity contest.
 *
 * The carrier is needed because the item and the header take DIFFERENT colours
 * from the same names: the item wears `--spectra-text-color` itself, so a
 * header reading that name would inherit the item's colour rather than the
 * `…Secondary` one meant for it.
 *
 * Emitting the Secondary set from an ancestor under a descendant selector was
 * measured and rejected. The generator scopes rules as
 * `{class}{class}{class}[data-spectra-id]`, so an ancestor's rule reaching the
 * header is one class MORE specific than the header's own; and CSS is emitted
 * innermost-first, so source order favours the ancestor too. Both tie-breaks
 * point the wrong way.
 *
 * @package Spectra\Tests
 * @since   x.x.x
 */

namespace SpectraBlocks\Tests\Extensions\ResponsiveControls;

use SpectraBlocks\Extensions\ResponsiveControls;
use WP_UnitTestCase;

/**
 * AccordionHeaderColourTest test case.
 *
 * @since x.x.x
 */
class AccordionHeaderColourTest extends WP_UnitTestCase {

	/**
	 * Render the three-level chain and return the markup plus per-band CSS.
	 *
	 * @since x.x.x
	 * @param array<string, mixed> $accordion Attributes for the accordion.
	 * @param array<string, mixed> $item      Attributes for the child item.
	 * @param array<string, mixed> $header    Attributes for the child header.
	 * @return array{markup: string, base: string, tablet: string, mobile: string, ids: array<string, string>}
	 */
	private function paint( array $accordion, array $item = array(), array $header = array() ): array {
		$id = 'hx' . wp_generate_password( 6, false );
		wp_styles()->add_data( 'spectra-responsive-styles', 'after', array() );

		$accordion['spectraId'] = $id . 'a';
		$item['spectraId']      = $id . 'i';
		$header['spectraId']    = $id . 'h';

		$markup = do_blocks(
			'<!-- wp:spectra/accordion ' . wp_json_encode( $accordion ) . ' -->'
			. '<!-- wp:spectra/accordion-child-item ' . wp_json_encode( $item ) . ' -->'
			. '<!-- wp:spectra/accordion-child-header ' . wp_json_encode( $header ) . ' /-->'
			. '<!-- /wp:spectra/accordion-child-item -->'
			. '<!-- /wp:spectra/accordion -->'
		);

		$css = (string) preg_replace(
			'/\s+/',
			' ',
			implode( '', (array) ( wp_styles()->get_data( 'spectra-responsive-styles', 'after' ) ?: array() ) )
		);

		$bands = self::split_bands( $css, ResponsiveControls::instance()->get_media_queries() );

		return array( 'markup' => $markup ) + $bands + array(
			'ids' => array(
				'accordion' => $id . 'a',
				'item'      => $id . 'i',
				'header'    => $id . 'h',
			),
		);
	}

	/**
	 * Split a stylesheet into base and per-band buckets.
	 *
	 * Three blocks each emit a base block followed by their own band blocks,
	 * and they are emitted INNERMOST FIRST, so the bands interleave. Splitting
	 * on the first occurrence of each query would put most of it in the wrong
	 * bucket, so every `@media` is matched by brace depth instead.
	 *
	 * @since x.x.x
	 * @param string                $css     The stylesheet.
	 * @param array<string, string> $queries State to media query.
	 * @return array{base: string, tablet: string, mobile: string}
	 */
	private static function split_bands( string $css, array $queries ): array {
		$buckets  = array(
			'base'   => '',
			'tablet' => '',
			'mobile' => '',
		);
		$by_query = array();

		foreach ( array( 'tablet', 'mobile' ) as $band ) {
			if ( isset( $queries[ '@' . $band ] ) ) {
				$by_query[ $queries[ '@' . $band ] ] = $band;
			}
		}

		$length = strlen( $css );
		$cursor = 0;

		while ( $cursor < $length ) {
			$at = strpos( $css, '@media ', $cursor );

			if ( false === $at ) {
				$buckets['base'] .= substr( $css, $cursor );
				break;
			}

			$buckets['base'] .= substr( $css, $cursor, $at - $cursor );
			$open             = strpos( $css, '{', $at );

			if ( false === $open ) {
				break;
			}

			$query = trim( substr( $css, $at + strlen( '@media ' ), $open - $at - strlen( '@media ' ) ) );
			$depth = 1;
			$scan  = $open + 1;

			while ( $scan < $length && $depth > 0 ) {
				if ( '{' === $css[ $scan ] ) {
					++$depth;
				} elseif ( '}' === $css[ $scan ] ) {
					--$depth;
				}
				++$scan;
			}

			$band = $by_query[ $query ] ?? null;

			if ( $band ) {
				$buckets[ $band ] .= substr( $css, $open + 1, $scan - $open - 2 );
			}

			$cursor = $scan;
		}

		return $buckets;
	}

	/**
	 * Assert a carrier declaration is scoped to one block's own element.
	 *
	 * The whole design rests on WHICH element each value lands on, so asserting
	 * the declaration exists somewhere would miss the point entirely.
	 *
	 * @since x.x.x
	 * @param string $css      The band to search.
	 * @param string $id       The block's spectra id.
	 * @param string $property The custom property.
	 * @param string $value    The expected value.
	 * @param string $message  Failure message.
	 * @return void
	 */
	private function assertCarrierOn( string $css, string $id, string $property, string $value, string $message ): void {
		$this->assertMatchesRegularExpression(
			'/\[data-spectra-id=\'' . preg_quote( $id, '/' ) . '\'\]\{[^}]*'
				. preg_quote( $property . ':' . $value, '/' ) . '/',
			$css,
			$message
		);
	}

	/**
	 * The accordion's Secondary colours band, as carriers on the accordion.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_the_accordions_secondary_colours_band_on_the_accordion() {
		$painted = $this->paint(
			array(
				'textColorSecondary' => 'rgb(255, 0, 0)',
				'style'              => array(
					'textColorSecondary' => 'rgb(255, 0, 0)',
					'@tablet'            => array( 'textColorSecondary' => 'rgb(0, 128, 0)' ),
					'@mobile'            => array( 'textColorSecondary' => 'rgba(0, 0, 255, 0.5)' ),
				),
			)
		);

		$expected = array(
			'base'   => 'rgb(255, 0, 0)',
			'tablet' => 'rgb(0, 128, 0)',
			'mobile' => 'rgba(0, 0, 255, 0.5)',
		);

		foreach ( $expected as $band => $value ) {
			$this->assertCarrierOn(
				$painted[ $band ],
				$painted['ids']['accordion'],
				'--spectra-header-text-color',
				$value,
				sprintf( 'The %s band did not carry the accordion Secondary colour on the accordion.', $band )
			);
		}
	}

	/**
	 * Each level lands on its own element, which is what orders them.
	 *
	 * Precedence is inheritance here, not specificity: the header's carrier
	 * sits on the header, the item's on the item, the accordion's on the
	 * accordion. Asserting the three declarations exist would pass even if they
	 * all landed on the same element and the whole ordering collapsed, so each
	 * one is pinned to its own `data-spectra-id`.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_each_level_emits_on_its_own_element() {
		$painted = $this->paint(
			array( 'textColorHoverSecondary' => 'rgb(1, 1, 1)' ),
			array( 'textColorHoverSecondary' => 'rgb(2, 2, 2)' ),
			array( 'textColorHover' => 'rgb(3, 3, 3)' )
		);

		$levels = array(
			'accordion' => 'rgb(1, 1, 1)',
			'item'      => 'rgb(2, 2, 2)',
			'header'    => 'rgb(3, 3, 3)',
		);

		foreach ( $levels as $level => $value ) {
			$this->assertCarrierOn(
				$painted['base'],
				$painted['ids'][ $level ],
				'--spectra-header-text-color-hover',
				$value,
				sprintf( 'The %s level did not emit its hover carrier on its own element.', $level )
			);
		}
	}

	/**
	 * Nothing in the chain pins a colour inline any more.
	 *
	 * The header used to paint the resolved value on itself. That single inline
	 * declaration is what made the whole chain unbandable.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_nothing_in_the_chain_pins_a_colour_inline() {
		$painted = $this->paint(
			array(
				'textColorSecondary'           => 'rgb(255, 0, 0)',
				'backgroundColorSecondary'     => 'rgb(0, 128, 0)',
				'backgroundGradientSecondary'  => 'linear-gradient(rgba(1, 2, 3, 0.5), rgba(4, 5, 6, 0.5))',
				'style'                        => array(
					'textColorSecondary' => 'rgb(255, 0, 0)',
					'@tablet'            => array( 'textColorSecondary' => 'rgba(0, 0, 255, 0.5)' ),
				),
			),
			array( 'textColorSecondary' => 'rgb(7, 7, 7)' ),
			array( 'textColorHover' => 'rgb(8, 8, 8)' )
		);

		$this->assertStringContainsString(
			'wp-block-spectra-accordion-child-header',
			$painted['markup'],
			'The header did not render, so an assertion about its inline style would pass vacuously.'
		);

		$this->assertDoesNotMatchRegularExpression(
			'/style="[^"]*--spectra-(header-)?(text-color|background-color|background-gradient)/',
			$painted['markup'],
			'A block pinned a header colour inline, which outranks every banded rule.'
		);
	}

	/**
	 * All six carriers are emitted, each as its own custom property.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_every_secondary_colour_has_a_carrier() {
		$painted = $this->paint(
			array(
				'textColorSecondary'               => 'rgb(1, 1, 1)',
				'textColorHoverSecondary'          => 'rgb(2, 2, 2)',
				'backgroundColorSecondary'         => 'rgb(3, 3, 3)',
				'backgroundColorHoverSecondary'    => 'rgb(4, 4, 4)',
				'backgroundGradientSecondary'      => 'linear-gradient(rgba(1, 2, 3, 0.5), rgba(4, 5, 6, 0.5))',
				'backgroundGradientHoverSecondary' => 'linear-gradient(rgba(7, 8, 9, 0.5), rgba(1, 1, 1, 0.5))',
			)
		);

		$carriers = array(
			'--spectra-header-text-color'               => 'rgb(1, 1, 1)',
			'--spectra-header-text-color-hover'         => 'rgb(2, 2, 2)',
			'--spectra-header-background-color'         => 'rgb(3, 3, 3)',
			'--spectra-header-background-color-hover'   => 'rgb(4, 4, 4)',
			'--spectra-header-background-gradient'      => 'linear-gradient(rgba(1, 2, 3, 0.5), rgba(4, 5, 6, 0.5))',
			'--spectra-header-background-gradient-hover' => 'linear-gradient(rgba(7, 8, 9, 0.5), rgba(1, 1, 1, 0.5))',
		);

		foreach ( $carriers as $property => $value ) {
			$this->assertStringContainsString(
				$property . ':' . $value,
				$painted['base'],
				sprintf( 'The carrier %s was not emitted.', $property )
			);
		}
	}

	/**
	 * The stylesheet still falls back to the plain names, and to the rest value.
	 *
	 * Two behaviours live in `style.scss` rather than in any PHP, and both are
	 * regressions waiting to happen if the chain is ever shortened:
	 *
	 * - with no Secondary set anywhere, a header takes the ITEM's colour, which
	 *   is what it did before this change;
	 * - an unset hover colour means "do not change on hover", so the hover
	 *   chain has to end at the rest value rather than at nothing — otherwise
	 *   `color` resolves to `unset` on hover and the rest colour visibly drops.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_the_stylesheet_keeps_both_fallbacks() {
		$css = (string) file_get_contents(
			dirname( __DIR__, 4 ) . '/../build/blocks/accordion-child-header/style-index.css'
		);

		$this->assertNotEmpty( $css, 'The built stylesheet is missing — run `npm run build`.' );

		$this->assertStringContainsString(
			'var(--spectra-header-text-color,var(--spectra-text-color))',
			(string) preg_replace( '/\s+/', '', $css ),
			'The rest chain no longer falls back to the plain name, so a header with no Secondary loses the item colour.'
		);

		$this->assertStringContainsString(
			'var(--spectra-header-colour)',
			(string) preg_replace( '/\s+/', '', $css ),
			'The hover chain no longer ends at the rest value, so hovering would clear the colour.'
		);
	}

	/**
	 * A hover colour out-ranks a core palette rest colour.
	 *
	 * Core paints a palette pick as `.has-<slug>-color { … !important }`, which
	 * no un-important rule can beat. The item's stylesheet used to supply the
	 * `!important` for the hovered header, gated on a class the header's inline
	 * paint added; the paint went, the class with it, and a palette-coloured
	 * header stopped changing on hover. The header now carries the `!important`
	 * itself, gated on the author marker of each level that can supply a value,
	 * so that an unset hover never wipes the palette colour.
	 *
	 * @since x.x.x
	 * @dataProvider hover_declaration_provider
	 * @param string $marker      The marker suffix, e.g. `text-color-hover`.
	 * @param string $declaration The squashed declaration the gated rule must carry.
	 * @return void
	 */
	public function test_a_hover_colour_out_ranks_a_palette_rest_colour( string $marker, string $declaration ) {
		$css = (string) preg_replace(
			'/\s+/',
			'',
			(string) file_get_contents( dirname( __DIR__, 4 ) . '/../build/blocks/accordion-child-header/style-index.css' )
		);

		$this->assertNotEmpty( $css, 'The built stylesheet is missing — run `npm run build`.' );

		$matched = preg_match( '/([^{}]+)\{' . preg_quote( $declaration, '/' ) . '\}/', $css, $m );

		$this->assertSame( 1, $matched, "No rule carries `{$declaration}` — the `!important` hover rule is gone and a palette-coloured header no longer changes on hover." );

		$selector = $m[1];

		$this->assertStringContainsString(
			':hover.spectra-has-' . $marker,
			$selector,
			"The header's own `{$marker}` no longer opens the gate."
		);

		foreach ( array( 'spectra-accordion', 'spectra-accordion-child-item' ) as $level ) {
			foreach ( array( $marker, $marker . '-secondary' ) as $gate ) {
				$this->assertStringContainsString(
					".wp-block-{$level}.spectra-has-{$gate}",
					$selector,
					"A `{$gate}` authored on the {$level} no longer opens the gate, so a value from that level is beaten by a palette rest colour."
				);
			}
		}

		$this->assertStringContainsString(
			':where(',
			$selector,
			'The parent gates have to sit in `:where()` so they add no specificity of their own.'
		);

		$this->assertStringContainsString(
			'.wp-block-spectra-accordion-child-item:is(:hover,:focus-within,.is-active)',
			$selector,
			"The item's own states no longer recolour the header — hovering the open panel, or focusing a link inside it, used to."
		);
	}

	/**
	 * The three hover declarations and the marker each is gated on.
	 *
	 * @since x.x.x
	 * @return array<string, array{0: string, 1: string}>
	 */
	public function hover_declaration_provider(): array {
		return array(
			'text'       => array( 'text-color-hover', 'color:var(--spectra-header-colour-on-hover)!important' ),
			'background' => array( 'background-color-hover', 'background-color:var(--spectra-header-background-on-hover)!important' ),
			'gradient'   => array( 'background-gradient-hover', 'background-image:var(--spectra-header-gradient-on-hover)!important' ),
		);
	}

	/**
	 * The item's inherit rule leaves the header to its own chain.
	 *
	 * An item with a text colour makes everything inside inherit it, one class
	 * more specific than anything in the header's stylesheet. The header used
	 * to be excluded by the `.spectra-text-color` class its inline paint added;
	 * with the paint gone the exclusion matched nothing and the item's colour
	 * overrode the header's Secondary colours at rest and on hover.
	 *
	 * The second assertion is the broader guard: nothing in the item's
	 * stylesheet may gate a header rule on a class the header no longer emits.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_the_items_inherit_rule_leaves_the_header_alone() {
		$css = (string) preg_replace(
			'/\s+/',
			'',
			(string) file_get_contents( dirname( __DIR__, 4 ) . '/../build/blocks/accordion-child-item/style-index.css' )
		);

		$this->assertNotEmpty( $css, 'The built stylesheet is missing — run `npm run build`.' );

		$this->assertMatchesRegularExpression(
			'/\.spectra-text-color\[class\*=wp-block\]:not\(\.has-text-color\):not\(\.spectra-has-text-color\):not\(\.spectra-text-color\):not\(\.wp-block-spectra-accordion-child-header\)[^{}]*\{color:inherit\}/',
			$css,
			"The item's inherit rule no longer excludes the header, so an item text colour overrides the header's own colours."
		);

		$this->assertDoesNotMatchRegularExpression(
			'/child-header\.spectra-(text-color|background-color|background-gradient)(-hover)?[^a-z-]/',
			$css,
			"The item's stylesheet gates a header rule on a class the header's inline paint used to add; the paint is gone, so the rule can never match."
		);
	}

	/**
	 * A Header Text colour out-ranks a theme's blanket inherit rule.
	 *
	 * Astra's editor stylesheet makes every block under a `.has-text-color`
	 * ancestor inherit — `.has-text-color .block-editor-block-list__block:not(…)`,
	 * (0,3,0), loaded after the block stylesheets. The accordion keeps core's
	 * `has-text-color` in the canvas for its own Text colour, so the header's
	 * (0,2,0) rest rule lost and the header showed the accordion's Text colour
	 * instead of its Header Text (1.0.17 package testing). The gated copy has to
	 * keep both levels' classes OUTSIDE `:where()`, or it scores (0,3,0) and
	 * still loses on source order.
	 *
	 * @since 1.0.17
	 * @return void
	 */
	public function test_a_header_text_colour_out_ranks_a_themes_inherit_rule() {
		$css = (string) preg_replace(
			'/\s+/',
			' ',
			(string) file_get_contents( dirname( __DIR__, 4 ) . '/../build/blocks/accordion-child-header/style-index.css' )
		);

		$this->assertNotEmpty( trim( $css ), 'The built stylesheet is missing — run `npm run build`.' );

		$header = '.wp-block-spectra-accordion-child-header:where(div,button)[class*=wp-block]';

		foreach ( array( 'spectra-accordion', 'spectra-accordion-child-item' ) as $level ) {
			$selector = ".wp-block-{$level}.spectra-has-text-color-secondary {$header}";
			$matched  = preg_match( '/(?:^|[}])([^{}]*' . preg_quote( $selector, '/' ) . '[^{}]*)\{([^{}]*)\}/', $css, $m );

			$this->assertSame( 1, $matched, "No rule is gated on a Header Text colour authored on the {$level}, so a theme's inherit rule out-ranks the header's colour." );
			$this->assertStringContainsString( 'color:var(--spectra-header-colour)', $m[2], "The {$level} gate no longer applies the header's resting colour." );
			$this->assertStringNotContainsString( ':where(.wp-block-' . $level . '.spectra-has-text-color-secondary', $m[1], "The {$level} gate sits in `:where()`, so it adds no specificity and Astra's editor rule still wins." );
		}
	}

}
