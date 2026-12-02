<?php
/**
 * The accordion's colours, worn by the child items, banded per device.
 *
 * WHY THIS SHAPE
 *
 * Three blocks nest — accordion > child-item > child-header — and each level may
 * supply the same colour. `controller.php` resolves the chain in PHP
 * (`own ?? item context ?? accordion context`) and paints the winner INLINE on
 * the consumer. An inline declaration outranks a stylesheet rule of any
 * specificity, so nothing in that chain could be banded while it held.
 *
 * Registering the accordion's four is enough to break the pin on its own:
 * `remove_conflicting_core_attributes()` strips a per-device attribute from
 * `$attrs` on `render_block_data`, which runs BEFORE `WP_Block` resolves
 * `providesContext`, so the item's controller finds nothing to paint. No
 * controller change was needed, and these tests hold that in place.
 *
 * `textColor` is emitted on the accordion and reaches the items by inheritance.
 * The three hover values cannot be: `:hover` on the accordion would fire
 * anywhere inside it, where today it fires on the one item the pointer is over.
 * They are scoped to the item, with the three states the item's `style.scss`
 * uses.
 *
 * The item's OWN values are deliberately untouched. They are painted inline from
 * attributes the item really has, so they still win — which is the precedence
 * the PHP chain had.
 *
 * @package Spectra\Tests
 * @since   x.x.x
 */

namespace SpectraBlocks\Tests\Extensions\ResponsiveControls;

use SpectraBlocks\Extensions\ResponsiveControls;
use WP_UnitTestCase;

/**
 * AccordionContextColourTest test case.
 *
 * @since x.x.x
 */
class AccordionContextColourTest extends WP_UnitTestCase {

	/**
	 * The three states the accordion's hover colours are scoped to.
	 *
	 * @since x.x.x
	 * @var array<string>
	 */
	private const ITEM_STATES = array( ':hover', ':focus-within', '.is-active' );

	/**
	 * Render an accordion carrying per-device values, and split the CSS by band.
	 *
	 * @since x.x.x
	 * @param array<string, mixed> $accordion_attrs Attributes for the accordion.
	 * @param array<string, mixed> $item_attrs      Attributes for the child item.
	 * @return array{markup: string, base: string, tablet: string, mobile: string}
	 */
	private function paint( array $accordion_attrs, array $item_attrs = array() ): array {
		$id = 'ax' . wp_generate_password( 6, false );
		wp_styles()->add_data( 'spectra-responsive-styles', 'after', array() );

		$accordion_attrs['spectraId'] = $id;
		$item_attrs['spectraId']      = $id . 'i';

		$markup = do_blocks(
			'<!-- wp:spectra/accordion ' . wp_json_encode( $accordion_attrs ) . ' -->'
			. '<!-- wp:spectra/accordion-child-item ' . wp_json_encode( $item_attrs ) . ' -->'
			. '<!-- wp:spectra/accordion-child-header {"spectraId":"' . $id . 'h"} /-->'
			. '<!-- /wp:spectra/accordion-child-item -->'
			. '<!-- /wp:spectra/accordion -->'
		);

		$css = (string) preg_replace(
			'/\s+/',
			' ',
			implode( '', (array) ( wp_styles()->get_data( 'spectra-responsive-styles', 'after' ) ?: array() ) )
		);

		// Band queries come from the resolver, never a literal — below 7.1 the
		// plugin emits its own fallback bands and a hardcoded query matches none.
		$queries = ResponsiveControls::instance()->get_media_queries();

		return array( 'markup' => $markup ) + self::split_bands( $css, $queries ) + array(
			'ids' => array(
				'accordion' => $id,
				'item'      => $id . 'i',
			),
		);
	}

	/**
	 * Split a stylesheet into base and per-band buckets.
	 *
	 * Three blocks each emit their own base block followed by their own band
	 * blocks, and they are emitted INNERMOST FIRST, so the bands interleave:
	 * header base, header tablet, header mobile, item base, item tablet, and so
	 * on. Splitting on the first occurrence of each query — which is enough when
	 * one block is under test — would put almost everything in the wrong bucket.
	 *
	 * So every `@media` block is matched by brace depth and its contents are
	 * appended to the bucket for its query; whatever sits outside one is base.
	 *
	 * @since x.x.x
	 * @param string                $css     The stylesheet.
	 * @param array<string, string> $queries State to media query.
	 * @return array{base: string, tablet: string, mobile: string}
	 */
	private static function split_bands( string $css, array $queries ): array {
		$buckets = array(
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

			$open = strpos( $css, '{', $at );

			if ( false === $open ) {
				break;
			}

			$query = trim( substr( $css, $at + strlen( '@media ' ), $open - $at - strlen( '@media ' ) ) );

			// Walk to the brace that closes this @media block.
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
	 * The accordion's text colour is emitted once per band, on the accordion.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_text_colour_is_emitted_per_band_on_the_accordion() {
		$painted = $this->paint(
			array(
				'textColor' => 'rgb(255, 0, 0)',
				'style'     => array(
					'textColor' => 'rgb(255, 0, 0)',
					'@tablet'   => array( 'textColor' => 'rgb(0, 128, 0)' ),
					'@mobile'   => array( 'textColor' => 'rgba(0, 0, 255, 0.5)' ),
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
				'color:' . $value,
				$painted[ $band ],
				sprintf( 'The %s band did not carry the accordion text colour.', $band )
			);
		}
	}

	/**
	 * The hover colours travel as carriers; the item's stylesheet applies them.
	 *
	 * They were briefly emitted as real properties under a descendant selector
	 * reaching the item. That works only while the item's own hover value stays
	 * an inline paint: the descendant rule scores (0,6,0) and the item's own
	 * rule (0,5,0), so making the item's own value per-device would have
	 * silently inverted the precedence. Carriers order by nesting instead.
	 *
	 * So the value is asserted here and the STATES are asserted in the built
	 * stylesheet, because that is where each now lives.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_hover_colours_travel_as_carriers_applied_by_the_items_stylesheet() {
		$painted = $this->paint(
			array(
				'textColorHover'          => 'rgb(255, 0, 0)',
				'backgroundColorHover'    => 'rgb(0, 128, 0)',
				'backgroundGradientHover' => 'linear-gradient(rgba(1, 2, 3, 0.5), rgba(4, 5, 6, 0.5))',
				'style'                   => array(
					'textColorHover'          => 'rgb(255, 0, 0)',
					'backgroundColorHover'    => 'rgb(0, 128, 0)',
					'backgroundGradientHover' => 'linear-gradient(rgba(1, 2, 3, 0.5), rgba(4, 5, 6, 0.5))',
					'@tablet'                 => array( 'textColorHover' => 'rgba(0, 0, 255, 0.5)' ),
				),
			)
		);

		$carriers = array(
			'--spectra-text-color-hover'          => 'rgb(255, 0, 0)',
			'--spectra-background-color-hover'    => 'rgb(0, 128, 0)',
			'--spectra-background-gradient-hover' => 'linear-gradient(rgba(1, 2, 3, 0.5), rgba(4, 5, 6, 0.5))',
		);

		foreach ( $carriers as $property => $value ) {
			$this->assertStringContainsString(
				$property . ':' . $value,
				$painted['base'],
				sprintf( 'The carrier %s was not emitted on the accordion.', $property )
			);
		}

		$this->assertStringContainsString(
			'--spectra-text-color-hover:rgba(0, 0, 255, 0.5)',
			$painted['tablet'],
			'The tablet band did not carry the hover colour.'
		);

		// The three states the carriers are applied in now live in the item's
		// stylesheet, ungated, because the classes that gated them came from the
		// inline paint these registrations replace.
		$css = (string) preg_replace(
			'/\s+/',
			'',
			(string) file_get_contents(
				dirname( __DIR__, 4 ) . '/../build/blocks/accordion-child-item/style-index.css'
			)
		);

		$this->assertNotEmpty( $css, 'The built stylesheet is missing — run `npm run build`.' );

		foreach ( array( ':hover', ':focus-within', '.is-active' ) as $state ) {
			$this->assertStringContainsString(
				$state,
				$css,
				sprintf( 'The item stylesheet lost its "%s" hover state.', $state )
			);
		}

		$this->assertStringContainsString(
			'color:var(--spectra-text-color-hover)!important',
			$css,
			'The item stylesheet no longer applies the hover carrier.'
		);
	}

	/**
	 * No block in the chain pins the accordion's colours inline.
	 *
	 * The item used to paint the resolved context value on itself. That is what
	 * made the whole chain unbandable, and it stops purely because the attribute
	 * is stripped before context resolves — so it is worth asserting rather than
	 * assuming.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_nothing_in_the_chain_pins_the_colour_inline() {
		$painted = $this->paint(
			array(
				'textColor'      => 'rgb(255, 0, 0)',
				'textColorHover' => 'rgb(0, 128, 0)',
				'style'          => array(
					'textColor' => 'rgb(255, 0, 0)',
					'@tablet'   => array( 'textColor' => 'rgba(0, 0, 255, 0.5)' ),
				),
			)
		);

		$this->assertStringContainsString(
			'wp-block-spectra-accordion-child-item',
			$painted['markup'],
			'The child item did not render, so an assertion about its inline style would pass vacuously.'
		);

		$this->assertDoesNotMatchRegularExpression(
			'/style="[^"]*--spectra-text-color/',
			$painted['markup'],
			'A block pinned the text colour inline, which outranks every banded rule.'
		);
	}

	/**
	 * The item's own hover colour still wins — now by nesting, not by being inline.
	 *
	 * This is the precedence the PHP chain had and the reason the accordion's
	 * hover values had to become carriers. Both levels emit the SAME custom
	 * property; the item's lands one element nearer whatever reads it, so it
	 * wins for that item and only that item, at every band.
	 *
	 * Asserting the value exists somewhere would miss the point entirely, so
	 * each is pinned to the element it has to sit on.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_the_items_own_hover_colour_still_wins_by_sitting_nearer() {
		$painted = $this->paint(
			array(
				'textColorHover' => 'rgb(255, 0, 0)',
				'style'          => array(
					'textColorHover' => 'rgb(255, 0, 0)',
					'@tablet'        => array( 'textColorHover' => 'rgb(0, 128, 0)' ),
				),
			),
			array( 'textColorHover' => 'rgb(7, 7, 7)' )
		);

		$this->assertMatchesRegularExpression(
			'/\[data-spectra-id=\'' . preg_quote( $painted['ids']['item'], '/' ) . '\'\]\{[^}]*'
				. '--spectra-text-color-hover:rgb\(7, 7, 7\)/',
			$painted['base'],
			"The item's own hover colour is not emitted on the item, so it would stop winning."
		);

		$this->assertMatchesRegularExpression(
			'/\[data-spectra-id=\'' . preg_quote( $painted['ids']['accordion'], '/' ) . '\'\]\{[^}]*'
				. '--spectra-text-color-hover:rgb\(0, 128, 0\)/',
			$painted['tablet'],
			"The accordion's tablet hover colour stopped being emitted."
		);

		$this->assertDoesNotMatchRegularExpression(
			'/style="[^"]*--spectra-text-color-hover/',
			$painted['markup'],
			'A hover colour is pinned inline again, which outranks every banded rule.'
		);
	}

	/**
	 * The accordion's Text colour reaches headings in the panel.
	 *
	 * Themes colour headings explicitly (Astra's `h1`), so a heading in the panel
	 * follows the accordion only while the item's stylesheet forces descendants
	 * to inherit. That rule was gated on `.spectra-text-color`, which the item
	 * painted for the accordion's colour until the attribute began to be
	 * stripped before context resolves; from then on a heading kept the theme
	 * colour (1.0.17 package testing, a page built on 1.0.16). The accordion's
	 * author marker opens the gate now, and a child with its own colour — core's
	 * class, the generator's marker or the inline variable — is left alone.
	 *
	 * @since 1.0.17
	 * @return void
	 */
	public function test_the_accordions_text_colours_reach_headings_in_the_panel() {
		$css = (string) preg_replace(
			'/\s+/',
			' ',
			(string) file_get_contents( dirname( __DIR__, 4 ) . '/../build/blocks/accordion-child-item/style-index.css' )
		);

		$this->assertNotEmpty( trim( $css ), 'The built stylesheet is missing — run `npm run build`.' );

		$item     = '.wp-block-spectra-accordion-child-item[class*=wp-block]';
		$expected = array(
			'resting colour'  => ":where(.wp-block-spectra-accordion.spectra-has-text-color) {$item} [class*=wp-block]:not(.has-text-color):not(.spectra-has-text-color):not(.spectra-text-color):not(.wp-block-spectra-accordion-child-header)",
			'hover colour'    => ":where(.wp-block-spectra-accordion.spectra-has-text-color-hover) {$item}:hover [class*=wp-block]:not(.spectra-has-text-color-hover):not(.spectra-text-color-hover):not(.wp-block-spectra-accordion-child-header)",
			'expanded colour' => ":where(.wp-block-spectra-accordion.spectra-has-text-color-hover) {$item}.is-active [class*=wp-block]:not(.spectra-has-text-color-hover):not(.spectra-text-color-hover):not(.wp-block-spectra-accordion-child-header)",
		);

		foreach ( $expected as $what => $selector ) {
			$matched = preg_match( '/(?:^|[}])([^{}]*' . preg_quote( $selector, '/' ) . '[^{}]*)\{([^{}]*)\}/', $css, $m );

			$this->assertSame( 1, $matched, "No rule makes the panel inherit the accordion's {$what}, so a heading keeps the theme colour." );
			$this->assertStringContainsString( 'color:inherit', $m[2], "The rule for the accordion's {$what} no longer makes the panel inherit." );
		}
	}

}
