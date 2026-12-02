<?php
/**
 * The colours the tab buttons and triggers wear, banded per device.
 *
 * WHY THIS SHAPE
 *
 * `spectra/tabs` declares these, shows the only UI for them and publishes them
 * as context; `tabs-child-tab-button` and `tabs-child-tab-trigger` resolved the
 * context and painted the winner INLINE. An inline declaration outranks a
 * stylesheet rule of any specificity, so none of it could be per-device.
 *
 * They are emitted as plain custom properties on the tabs element and arrive at
 * both consumers by inheritance. No carrier is needed, unlike the panel's set:
 * the consumers already read exactly these names, and the panel — the only
 * other subtree under the tabs element — reads `--spectra-panel-*`.
 *
 * A descendant selector from the tabs element would also have worked today and
 * was deliberately not used. It scores one class higher than a consumer's own
 * rule, so the day a consumer's own colour becomes per-device the precedence
 * would invert. The accordion hit exactly that and had to undo it.
 *
 * @package Spectra\Tests
 * @since   x.x.x
 */

namespace SpectraBlocks\Tests\Extensions\ResponsiveControls;

use SpectraBlocks\Extensions\ResponsiveControls;
use WP_UnitTestCase;

/**
 * TabsPrimaryColourTest test case.
 *
 * @since x.x.x
 */
class TabsPrimaryColourTest extends WP_UnitTestCase {

	/**
	 * Render a tabs block with a wrapper and trigger, and split the CSS by band.
	 *
	 * `variationSelected` is required: `tabs/controller.php` returns early
	 * without it and the whole tree renders to an empty string.
	 *
	 * @since x.x.x
	 * @param array<string, mixed> $tabs    Attributes for the tabs block.
	 * @param array<string, mixed> $trigger Attributes for the tab trigger.
	 * @return array{markup: string, base: string, tablet: string, mobile: string, ids: array<string, string>}
	 */
	private function paint( array $tabs, array $trigger = array() ): array {
		$id = 'px' . wp_generate_password( 6, false );
		wp_styles()->add_data( 'spectra-responsive-styles', 'after', array() );

		$tabs['spectraId']         = $id . 't';
		$tabs['variationSelected'] = true;
		$trigger['spectraId']      = $id . 'r';

		$markup = do_blocks(
			'<!-- wp:spectra/tabs ' . wp_json_encode( $tabs ) . ' -->'
			. '<!-- wp:spectra/tabs-child-tab-wrapper {"spectraId":"' . $id . 'w"} -->'
			. '<!-- wp:spectra/tabs-child-tab-trigger ' . wp_json_encode( $trigger ) . ' /-->'
			. '<!-- /wp:spectra/tabs-child-tab-wrapper -->'
			. '<!-- /wp:spectra/tabs -->'
		);

		$css = (string) preg_replace(
			'/\s+/',
			' ',
			implode( '', (array) ( wp_styles()->get_data( 'spectra-responsive-styles', 'after' ) ?: array() ) )
		);

		return array( 'markup' => $markup )
			+ self::split_bands( $css, ResponsiveControls::instance()->get_media_queries() )
			+ array(
				'ids' => array(
					'tabs'    => $id . 't',
					'trigger' => $id . 'r',
				),
			);
	}

	/**
	 * Split a stylesheet into base and per-band buckets.
	 *
	 * Several blocks each emit a base block followed by their own band blocks,
	 * innermost first, so the bands interleave. Splitting on the first
	 * occurrence of each query would put most of it in the wrong bucket, so
	 * every `@media` is matched by brace depth instead.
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
	 * Read a built stylesheet with its whitespace removed.
	 *
	 * @since x.x.x
	 * @param string $block The block directory name.
	 * @return string
	 */
	private static function built_css( string $block ): string {
		return (string) preg_replace(
			'/\s+/',
			'',
			(string) file_get_contents( dirname( __DIR__, 4 ) . '/../build/blocks/' . $block . '/style-index.css' )
		);
	}

	/**
	 * A tab colour is emitted per band, on the tabs element.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_a_tab_colour_is_emitted_per_band_on_the_tabs_block() {
		$painted = $this->paint(
			array(
				'backgroundColor' => 'rgb(255, 0, 0)',
				'style'           => array(
					'backgroundColor' => 'rgb(255, 0, 0)',
					'@tablet'         => array( 'backgroundColor' => 'rgb(0, 128, 0)' ),
					'@mobile'         => array( 'backgroundColor' => 'rgba(0, 0, 255, 0.5)' ),
				),
			)
		);

		$expected = array(
			'base'   => 'rgb(255, 0, 0)',
			'tablet' => 'rgb(0, 128, 0)',
			'mobile' => 'rgba(0, 0, 255, 0.5)',
		);

		foreach ( $expected as $band => $value ) {
			$this->assertMatchesRegularExpression(
				'/\[data-spectra-id=\'' . preg_quote( $painted['ids']['tabs'], '/' ) . '\'\]\{[^}]*'
					. preg_quote( '--spectra-background-color:' . $value, '/' ) . '/',
				$painted[ $band ],
				sprintf( 'The %s band did not carry the tab background colour on the tabs block.', $band )
			);
		}
	}

	/**
	 * All eleven colours reach the page, each as its own custom property.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_every_tab_colour_is_emitted() {
		$values = array(
			'textColorHover'                => '--spectra-text-color-hover',
			'textColorActive'               => '--spectra-text-color-active',
			'textColorActiveHover'          => '--spectra-text-color-active-hover',
			'backgroundColor'               => '--spectra-background-color',
			'backgroundColorHover'          => '--spectra-background-color-hover',
			'backgroundColorActive'         => '--spectra-background-color-active',
			'backgroundColorActiveHover'    => '--spectra-background-color-active-hover',
			'backgroundGradient'            => '--spectra-background-gradient',
			'backgroundGradientHover'       => '--spectra-background-gradient-hover',
			'backgroundGradientActive'      => '--spectra-background-gradient-active',
			'backgroundGradientActiveHover' => '--spectra-background-gradient-active-hover',
		);

		$attrs = array();
		$index = 0;

		foreach ( array_keys( $values ) as $attribute ) {
			++$index;
			$attrs[ $attribute ] = false === strpos( $attribute, 'Gradient' )
				? sprintf( 'rgb(%d, %d, %d)', $index, $index, $index )
				: sprintf( 'linear-gradient(rgba(%d, 2, 3, 0.5), rgba(4, 5, 6, 0.5))', $index );
		}

		$painted = $this->paint( $attrs );

		foreach ( $values as $attribute => $property ) {
			$this->assertStringContainsString(
				$property . ':' . $attrs[ $attribute ],
				$painted['base'],
				sprintf( 'The property %s was not emitted for %s.', $property, $attribute )
			);
		}
	}

	/**
	 * Nothing in the chain pins a tab colour inline.
	 *
	 * The consumers used to paint the resolved value on themselves, which is
	 * what made the whole set unbandable.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_nothing_pins_a_tab_colour_inline() {
		$painted = $this->paint(
			array(
				'backgroundColor' => 'rgb(255, 0, 0)',
				'textColorHover'  => 'rgb(0, 128, 0)',
				'style'           => array(
					'backgroundColor' => 'rgb(255, 0, 0)',
					'@tablet'         => array( 'backgroundColor' => 'rgba(0, 0, 255, 0.5)' ),
				),
			)
		);

		$this->assertStringContainsString(
			'wp-block-spectra-tabs-child-tab-trigger',
			$painted['markup'],
			'The trigger did not render, so an assertion about its inline style would pass vacuously.'
		);

		$this->assertDoesNotMatchRegularExpression(
			'/style="[^"]*--spectra-(text-color|background-color|background-gradient)/',
			$painted['markup'],
			'A block pinned a tab colour inline, which outranks every banded rule.'
		);
	}

	/**
	 * Each state chains back to the state beneath it, in both stylesheets.
	 *
	 * An unset value has to mean "do not change". A bare `var()` that resolves
	 * to nothing is invalid at computed-value time and the property falls back
	 * to `unset`, which would clear the resting colour rather than leave it
	 * alone — so hover chains to rest and active-hover chains to active.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_each_state_chains_back_to_the_one_beneath_it() {
		foreach ( array( 'tabs-child-tab-trigger', 'tabs-child-tab-button' ) as $block ) {
			$css = self::built_css( $block );

			$this->assertNotEmpty( $css, sprintf( '%s has no built stylesheet — run `npm run build`.', $block ) );

			$chains = array(
				'var(--spectra-background-color-hover,var(--spectra-background-color))',
				'var(--spectra-background-color-active,var(--spectra-background-color))',
				'var(--spectra-background-color-active-hover,var(--spectra-background-color-active,var(--spectra-background-color)))',
			);

			foreach ( $chains as $chain ) {
				$this->assertStringContainsString(
					$chain,
					$css,
					sprintf( '%s lost the fallback chain %s, so an unset value would clear the resting colour.', $block, $chain )
				);
			}
		}
	}

	/**
	 * The `background` shorthand is gone from the colour rules.
	 *
	 * Gated, only one of the colour and gradient rules could ever apply.
	 * Ungated both do, and two `background` shorthands would silently overwrite
	 * each other — so they are `background-color` and `background-image`.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_colour_and_gradient_no_longer_share_a_shorthand() {
		foreach ( array( 'tabs-child-tab-trigger', 'tabs-child-tab-button' ) as $block ) {
			$css = self::built_css( $block );

			$this->assertStringNotContainsString(
				'background:var(--spectra-background-color',
				$css,
				sprintf( '%s still sets a background colour through the shorthand.', $block )
			);

			$this->assertStringNotContainsString(
				'background:var(--spectra-background-gradient',
				$css,
				sprintf( '%s still sets a gradient through the shorthand.', $block )
			);
		}
	}

	/**
	 * Border colours are still gated, deliberately.
	 *
	 * They have no resting counterpart to chain back to. `border-color` is not
	 * inherited, so an ungated rule would resolve to `currentcolor` and clobber
	 * the border colour core paints from block supports. This test exists so
	 * that ungating them later is a deliberate act rather than an accident.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_border_colours_remain_gated_until_they_have_a_resting_value() {
		foreach ( array( 'tabs-child-tab-trigger', 'tabs-child-tab-button' ) as $block ) {
			$this->assertStringContainsString(
				'.spectra-border-color-hover',
				self::built_css( $block ),
				sprintf( '%s ungated its border colours, which have nothing to fall back to.', $block )
			);
		}
	}
}
