<?php
/**
 * The tabs' icon and border colours — the two sets held back from #1039.
 *
 * WHY THEY WERE HELD BACK, AND WHAT EACH NEEDED
 *
 * ICON. The four icon colours were gated on classes the tab button's
 * `controller.php` applied to a DESCENDANT element rather than to the wrapper,
 * so registering them per-device would have stripped the values that computed
 * those classes and killed the rules. They are carriers now, and the button's
 * `style.scss` reads them directly, each state chaining back to the one
 * beneath — which also replaced the two selector rules that used to express
 * "an icon colour is set but no icon hover colour".
 *
 * BORDER. The three border colours are the only colours in this family that
 * are NOT carriers. `border-color` is not inherited, so an ungated rule whose
 * variable is unset resolves to `currentcolor` and clobbers the border colour
 * core paints from block supports — there is no resting value to chain to.
 * They are emitted as the real property under the surfaces that wear them,
 * which needs no stylesheet change at all: the consumers' own border rules
 * stay gated on their own classes and carry `!important`, so a consumer's own
 * value still wins and these apply only where it has none.
 *
 * @package Spectra\Tests
 * @since   x.x.x
 */

namespace SpectraBlocks\Tests\Extensions\ResponsiveControls;

use SpectraBlocks\Extensions\ResponsiveControls;
use WP_HTML_Tag_Processor;
use WP_UnitTestCase;

/**
 * TabsIconBorderColourTest test case.
 *
 * @since x.x.x
 */
class TabsIconBorderColourTest extends WP_UnitTestCase {

	/**
	 * Render a tabs block with a trigger, and split the CSS by band.
	 *
	 * @since x.x.x
	 * @param array<string, mixed> $tabs    Attributes for the tabs block.
	 * @param array<string, mixed> $trigger Attributes for the tab trigger.
	 * @return array{markup: string, base: string, tablet: string, mobile: string, ids: array<string, string>}
	 */
	private function paint( array $tabs, array $trigger = array() ): array {
		$id = 'ib' . wp_generate_password( 6, false );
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

		$queries = ResponsiveControls::instance()->get_media_queries();
		$buckets = array(
			'base'   => '',
			'tablet' => '',
			'mobile' => '',
		);
		$by      = array();

		foreach ( array( 'tablet', 'mobile' ) as $band ) {
			if ( isset( $queries[ '@' . $band ] ) ) {
				$by[ $queries[ '@' . $band ] ] = $band;
			}
		}

		$len    = strlen( $css );
		$cursor = 0;

		while ( $cursor < $len ) {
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

			$query = trim( substr( $css, $at + 7, $open - $at - 7 ) );
			$depth = 1;
			$scan  = $open + 1;

			while ( $scan < $len && $depth > 0 ) {
				if ( '{' === $css[ $scan ] ) {
					++$depth;
				} elseif ( '}' === $css[ $scan ] ) {
					--$depth;
				}
				++$scan;
			}

			if ( isset( $by[ $query ] ) ) {
				$buckets[ $by[ $query ] ] .= substr( $css, $open + 1, $scan - $open - 2 );
			}

			$cursor = $scan;
		}

		return array( 'markup' => $markup ) + $buckets + array(
			'ids' => array(
				'tabs'    => $id . 't',
				'trigger' => $id . 'r',
			),
		);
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
	 * Read one attribute off the tag that carries a spectra id.
	 *
	 * The tag is located with the HTML API rather than a regular expression
	 * because core does not promise an attribute order: WordPress 6.6 to 7.1
	 * serialise the injected `data-spectra-id` ahead of the wrapper's `class`,
	 * trunk serialises it after, and a pattern that fixes the order fails on
	 * one of them while the markup is correct on both.
	 *
	 * @since x.x.x
	 * @param string $markup     The rendered markup.
	 * @param string $spectra_id The id the tag carries.
	 * @param string $attribute  The attribute to read.
	 * @return string The attribute's value, or an empty string when the tag or the attribute is absent.
	 */
	private static function attribute_on( string $markup, string $spectra_id, string $attribute ): string {
		$processor = new WP_HTML_Tag_Processor( $markup );

		while ( $processor->next_tag() ) {
			if ( $spectra_id !== $processor->get_attribute( 'data-spectra-id' ) ) {
				continue;
			}

			$value = $processor->get_attribute( $attribute );

			return is_string( $value ) ? $value : '';
		}

		return '';
	}

	/**
	 * The icon colours are emitted as carriers on the tabs, per band.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_icon_colours_band_as_carriers_on_the_tabs_block() {
		$painted = $this->paint(
			array(
				'iconColor' => 'rgb(255, 0, 0)',
				'style'     => array(
					'iconColor' => 'rgb(255, 0, 0)',
					'@tablet'   => array( 'iconColor' => 'rgb(0, 128, 0)' ),
					'@mobile'   => array( 'iconColor' => 'rgba(0, 0, 255, 0.5)' ),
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
					. preg_quote( '--spectra-icon-color:' . $value, '/' ) . '/',
				$painted[ $band ],
				sprintf( 'The %s band did not carry the icon colour on the tabs block.', $band )
			);
		}
	}

	/**
	 * All four icon colours reach the page.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_every_icon_colour_is_emitted() {
		$painted = $this->paint(
			array(
				'iconColor'            => 'rgb(1, 1, 1)',
				'iconColorHover'       => 'rgb(2, 2, 2)',
				'iconColorActive'      => 'rgb(3, 3, 3)',
				'iconColorActiveHover' => 'rgb(4, 4, 4)',
			)
		);

		$carriers = array(
			'--spectra-icon-color'              => 'rgb(1, 1, 1)',
			'--spectra-icon-color-hover'        => 'rgb(2, 2, 2)',
			'--spectra-icon-color-active'       => 'rgb(3, 3, 3)',
			'--spectra-icon-color-active-hover' => 'rgb(4, 4, 4)',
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
	 * The icon rules are ungated and every state chains back.
	 *
	 * An unset state has to fall through to the one beneath it rather than
	 * clear the icon, which a bare `var()` would do.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_the_button_icon_rules_are_ungated_and_chained() {
		$css = self::built_css( 'tabs-child-tab-button' );

		$this->assertNotEmpty( $css, 'The built stylesheet is missing — run `npm run build`.' );

		$this->assertStringNotContainsString(
			'.spectra-icon-color{',
			$css,
			'The icon rules are still gated on a class that the per-device registrations remove.'
		);

		$chains = array(
			'fill:var(--spectra-icon-color,currentcolor)',
			'fill:var(--spectra-icon-color-hover,var(--spectra-text-color-hover,var(--spectra-icon-color,currentcolor)))',
			'fill:var(--spectra-icon-color-active,var(--spectra-text-color-active,var(--spectra-icon-color,currentcolor)))',
		);

		foreach ( $chains as $chain ) {
			$this->assertStringContainsString(
				$chain,
				$css,
				sprintf( 'The icon chain %s is missing, so an unset state would clear the icon.', $chain )
			);
		}
	}

	/**
	 * The trigger's malformed icon fallback is a real `var()` again.
	 *
	 * It read `var(--spectra-icon-color-active, --spectra-text-color-active)` —
	 * a bare token, not a fallback — so an unset icon colour made the whole
	 * declaration invalid. Harmless while nothing set the property; the tabs
	 * block emits it now, so the rule is reachable.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_the_triggers_icon_fallback_is_a_real_var() {
		$css = self::built_css( 'tabs-child-tab-trigger' );

		$this->assertStringNotContainsString(
			'var(--spectra-icon-color-active,--spectra-text-color-active)',
			$css,
			'The malformed fallback is back; an unset icon colour will resolve to `unset`.'
		);

		$this->assertStringContainsString(
			'var(--spectra-icon-color-active,var(--spectra-text-color-active,currentcolor))',
			$css,
			'The trigger no longer chains its icon colour to the text colour.'
		);
	}

	/**
	 * Border colours are emitted as real properties, on every tab surface.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_border_colours_band_on_the_tab_surfaces() {
		$painted = $this->paint(
			array(
				'borderColorHover' => 'rgb(255, 0, 0)',
				'style'            => array(
					'borderColorHover' => 'rgb(255, 0, 0)',
					'@tablet'          => array( 'borderColorHover' => 'rgb(0, 128, 0)' ),
				),
			)
		);

		$surfaces = array(
			'.wp-block-spectra-tabs-child-tab-button:hover',
			'.wp-block-spectra-tabs-child-tab-button:focus-visible',
			'.wp-block-spectra-tabs-child-tab-trigger:hover',
			'.wp-block-spectra-tabs-child-tab-trigger:focus-visible',
		);

		foreach ( $surfaces as $surface ) {
			$this->assertStringContainsString(
				$surface . '{border-color:rgb(255, 0, 0);}',
				$painted['base'],
				sprintf( 'The base border colour did not reach %s.', $surface )
			);
		}

		$this->assertStringContainsString(
			'border-color:rgb(0, 128, 0)',
			$painted['tablet'],
			'The tablet band did not carry the border colour.'
		);
	}

	/**
	 * A consumer's own border colour still wins.
	 *
	 * This is why the border set can use a descendant selector where the rest
	 * of the family could not: the consumer's own rule is gated on its own
	 * class AND carries `!important`, so it beats the tabs' rule regardless of
	 * specificity. Both halves are asserted, because the precedence depends on
	 * them together.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_a_consumers_own_border_colour_still_wins() {
		$painted = $this->paint(
			array( 'borderColorHover' => 'rgb(1, 1, 1)' ),
			array( 'borderColorHover' => 'rgb(7, 7, 7)' )
		);

		$this->assertContains(
			'spectra-border-color-hover',
			preg_split( '/\s+/', trim( self::attribute_on( $painted['markup'], $painted['ids']['trigger'], 'class' ) ) ) ?: array(),
			"The trigger lost its gate class, so its own border colour would stop applying."
		);

		$this->assertMatchesRegularExpression(
			'/--spectra-border-color-hover: ?rgb\(7, ?7, ?7\)/',
			self::attribute_on( $painted['markup'], $painted['ids']['trigger'], 'style' ),
			"The trigger's own border colour is no longer painted, so the tabs' would win."
		);

		$this->assertStringContainsString(
			'border-color:var(--spectra-border-color-hover)!important',
			self::built_css( 'tabs-child-tab-trigger' ),
			"The trigger's border rule lost its `!important`, which is what makes its own value win."
		);
	}
}
