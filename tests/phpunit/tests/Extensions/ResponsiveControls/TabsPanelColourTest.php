<?php
/**
 * The tab panel's colours, published by `spectra/tabs`, banded per device.
 *
 * WHY THIS SHAPE
 *
 * `spectra/tabs` declares six `…Secondary` colours, shows the only UI for them
 * and publishes them as context; `tabs-child-tabpanel` resolved the chain in
 * PHP (`own ?? tabs …Secondary`) and painted the winner INLINE. An inline
 * declaration outranks a stylesheet rule of any specificity, so the base value
 * applied at every width.
 *
 * Both levels now emit under `--spectra-panel-*`, each on its OWN element, and
 * the nearer one wins by inheritance — the precedence the PHP chain had.
 *
 * The carrier is not optional here. `spectra/tabs` publishes TWO colour sets
 * from one element: the primary set that the tab buttons and triggers wear, and
 * this `…Secondary` set that the panel wears. `tabs > tab-wrapper > tab-trigger`
 * and `tabs > tabpanel` are different subtrees, but both inherit from the same
 * element, so one set of names cannot carry both values.
 *
 * @package Spectra\Tests
 * @since   x.x.x
 */

namespace SpectraBlocks\Tests\Extensions\ResponsiveControls;

use SpectraBlocks\Extensions\ResponsiveControls;
use WP_UnitTestCase;

/**
 * TabsPanelColourTest test case.
 *
 * @since x.x.x
 */
class TabsPanelColourTest extends WP_UnitTestCase {

	/**
	 * Render a tabs block with one panel, and split the CSS by band.
	 *
	 * `variationSelected` is required: `tabs/controller.php` returns early
	 * without it and the whole tree renders to an empty string.
	 *
	 * @since x.x.x
	 * @param array<string, mixed> $tabs  Attributes for the tabs block.
	 * @param array<string, mixed> $panel Attributes for the panel.
	 * @return array{markup: string, base: string, tablet: string, mobile: string, ids: array<string, string>}
	 */
	private function paint( array $tabs, array $panel = array() ): array {
		$id = 'tx' . wp_generate_password( 6, false );
		wp_styles()->add_data( 'spectra-responsive-styles', 'after', array() );

		$tabs['spectraId']          = $id . 't';
		$tabs['variationSelected']  = true;
		$panel['spectraId']         = $id . 'p';

		$markup = do_blocks(
			'<!-- wp:spectra/tabs ' . wp_json_encode( $tabs ) . ' -->'
			. '<!-- wp:spectra/tabs-child-tabpanel ' . wp_json_encode( $panel ) . ' -->'
			. '<!-- wp:paragraph --><p>Panel</p><!-- /wp:paragraph -->'
			. '<!-- /wp:spectra/tabs-child-tabpanel -->'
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
					'tabs'  => $id . 't',
					'panel' => $id . 'p',
				),
			);
	}

	/**
	 * Split a stylesheet into base and per-band buckets.
	 *
	 * Two blocks each emit a base block followed by their own band blocks, and
	 * they are emitted INNERMOST FIRST, so the bands interleave. Splitting on
	 * the first occurrence of each query would put most of it in the wrong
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
	 * The design rests on WHICH element each value lands on, so asserting the
	 * declaration exists somewhere would miss the point.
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
	 * The tabs block's Secondary colours are emitted per band, on the tabs.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_secondary_colours_band_on_the_tabs_block() {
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
				$painted['ids']['tabs'],
				'--spectra-panel-text-color',
				$value,
				sprintf( 'The %s band did not carry the panel colour on the tabs block.', $band )
			);
		}
	}

	/**
	 * All six Secondary colours get a carrier of their own.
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
			'--spectra-panel-text-color'                => 'rgb(1, 1, 1)',
			'--spectra-panel-text-color-hover'          => 'rgb(2, 2, 2)',
			'--spectra-panel-background-color'          => 'rgb(3, 3, 3)',
			'--spectra-panel-background-color-hover'    => 'rgb(4, 4, 4)',
			'--spectra-panel-background-gradient'       => 'linear-gradient(rgba(1, 2, 3, 0.5), rgba(4, 5, 6, 0.5))',
			'--spectra-panel-background-gradient-hover' => 'linear-gradient(rgba(7, 8, 9, 0.5), rgba(1, 1, 1, 0.5))',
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
	 * Each level lands on its own element, which is what orders them.
	 *
	 * Precedence is inheritance, not specificity: the panel's carrier sits on
	 * the panel, the tabs block's on the tabs block. Asserting both values
	 * exist would pass even if they landed on the same element and the
	 * ordering collapsed, so each is pinned to its own `data-spectra-id`.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_the_panels_own_colour_wins_by_sitting_nearer() {
		$painted = $this->paint(
			array( 'textColorHoverSecondary' => 'rgb(1, 1, 1)' ),
			array( 'textColorHover' => 'rgb(2, 2, 2)' )
		);

		$this->assertCarrierOn(
			$painted['base'],
			$painted['ids']['tabs'],
			'--spectra-panel-text-color-hover',
			'rgb(1, 1, 1)',
			"The tabs block's hover carrier is not on the tabs element."
		);

		$this->assertCarrierOn(
			$painted['base'],
			$painted['ids']['panel'],
			'--spectra-panel-text-color-hover',
			'rgb(2, 2, 2)',
			"The panel's own hover carrier is not on the panel, so it would stop winning."
		);
	}

	/**
	 * Neither block pins a panel colour inline.
	 *
	 * The panel used to paint the resolved value on itself, which is what made
	 * the whole chain unbandable.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_nothing_pins_a_panel_colour_inline() {
		$painted = $this->paint(
			array(
				'textColorSecondary'           => 'rgb(255, 0, 0)',
				'backgroundColorSecondary'     => 'rgb(0, 128, 0)',
				'style'                        => array(
					'textColorSecondary' => 'rgb(255, 0, 0)',
					'@tablet'            => array( 'textColorSecondary' => 'rgba(0, 0, 255, 0.5)' ),
				),
			),
			array( 'textColorHover' => 'rgb(7, 7, 7)' )
		);

		$this->assertStringContainsString(
			'wp-block-spectra-tabs-child-tabpanel',
			$painted['markup'],
			'The panel did not render, so an assertion about its inline style would pass vacuously.'
		);

		$this->assertDoesNotMatchRegularExpression(
			'/style="[^"]*--spectra-(panel-)?(text-color|background-color|background-gradient)/',
			$painted['markup'],
			'A block pinned a panel colour inline, which outranks every banded rule.'
		);
	}

	/**
	 * The stylesheet reads the carriers, and each hover chain ends at rest.
	 *
	 * Two behaviours live in `style.scss` rather than in any PHP:
	 *
	 * - the rules are ungated, because the classes that gated them came from
	 *   the inline paint the registrations replace;
	 * - an unset hover colour must mean "do not change on hover", so the hover
	 *   chain ends at the rest carrier rather than at nothing. Otherwise
	 *   `color` resolves to `unset` on hover and the rest colour visibly drops.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_the_stylesheet_reads_the_carriers_and_falls_back_to_rest() {
		$css = (string) preg_replace(
			'/\s+/',
			'',
			(string) file_get_contents(
				dirname( __DIR__, 4 ) . '/../build/blocks/tabs-child-tabpanel/style-index.css'
			)
		);

		$this->assertNotEmpty( $css, 'The built stylesheet is missing — run `npm run build`.' );

		$this->assertStringContainsString(
			'color:var(--spectra-panel-text-color)',
			$css,
			'The panel stylesheet no longer reads the rest carrier.'
		);

		$this->assertStringContainsString(
			'var(--spectra-panel-text-color-hover,var(--spectra-panel-text-color))',
			$css,
			'The hover chain no longer ends at the rest value, so hovering would clear the colour.'
		);
	}
}
