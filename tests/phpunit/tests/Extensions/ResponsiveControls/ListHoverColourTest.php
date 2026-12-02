<?php
/**
 * The list chain's hover text colour, banded per device.
 *
 * WHY THIS SHAPE
 *
 * `spectra/list` > `list-child-item` > `list-child-icon` can each supply this
 * colour, and each consumer resolved `own ?? context` and painted the winner
 * INLINE. An inline declaration outranks a stylesheet rule of any specificity,
 * so none of it could be per-device.
 *
 * All three levels read and write the SAME name and there is only one slot, so
 * unlike the accordion and tabs no carrier is needed: each emits
 * `--spectra-text-color-hover` on its own element and the nearest one wins.
 *
 * `list-child-icon` is untouched. Its rules key off its OWN classes, which come
 * from its own paint, and its `:not()` guard still excludes it from the item's
 * inherit rule — so it keeps working without any change.
 *
 * @package Spectra\Tests
 * @since   x.x.x
 */

namespace SpectraBlocks\Tests\Extensions\ResponsiveControls;

use SpectraBlocks\Extensions\ResponsiveControls;
use WP_UnitTestCase;

/**
 * ListHoverColourTest test case.
 *
 * @since x.x.x
 */
class ListHoverColourTest extends WP_UnitTestCase {

	/**
	 * Render a list with one item, and split the CSS by band.
	 *
	 * @since x.x.x
	 * @param array<string, mixed> $list Attributes for the list.
	 * @param array<string, mixed> $item Attributes for the child item.
	 * @return array{markup: string, base: string, tablet: string, mobile: string, ids: array<string, string>}
	 */
	private function paint( array $list, array $item = array() ): array {
		$id = 'li' . wp_generate_password( 6, false );
		wp_styles()->add_data( 'spectra-responsive-styles', 'after', array() );

		$list['spectraId'] = $id . 'l';
		$item['spectraId'] = $id . 'i';

		$markup = do_blocks(
			'<!-- wp:spectra/list ' . wp_json_encode( $list ) . ' -->'
			. '<!-- wp:spectra/list-child-item ' . wp_json_encode( $item ) . ' -->'
			. '<!-- wp:paragraph --><p>Item</p><!-- /wp:paragraph -->'
			. '<!-- /wp:spectra/list-child-item -->'
			. '<!-- /wp:spectra/list -->'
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
				'list' => $id . 'l',
				'item' => $id . 'i',
			),
		);
	}

	/**
	 * Assert a declaration is scoped to one block's own element.
	 *
	 * @since x.x.x
	 * @param string $css     The band to search.
	 * @param string $id      The block's spectra id.
	 * @param string $value   The expected colour.
	 * @param string $message Failure message.
	 * @return void
	 */
	private function assertCarrierOn( string $css, string $id, string $value, string $message ): void {
		$this->assertMatchesRegularExpression(
			'/\[data-spectra-id=\'' . preg_quote( $id, '/' ) . '\'\]\{[^}]*'
				. preg_quote( '--spectra-text-color-hover:' . $value, '/' ) . '/',
			$css,
			$message
		);
	}

	/**
	 * The list's hover colour is emitted once per band, on the list.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_the_lists_hover_colour_is_emitted_per_band() {
		$painted = $this->paint(
			array(
				'textColorHover' => 'rgb(255, 0, 0)',
				'style'          => array(
					'textColorHover' => 'rgb(255, 0, 0)',
					'@tablet'        => array( 'textColorHover' => 'rgb(0, 128, 0)' ),
					'@mobile'        => array( 'textColorHover' => 'rgba(0, 0, 255, 0.5)' ),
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
				$painted['ids']['list'],
				$value,
				sprintf( 'The %s band did not carry the hover colour on the list.', $band )
			);
		}
	}

	/**
	 * The item's own colour wins, by sitting one element nearer.
	 *
	 * Asserting both values exist would pass even if they landed on the same
	 * element and the ordering collapsed, so each is pinned to its own id.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_the_items_own_hover_colour_wins_by_sitting_nearer() {
		$painted = $this->paint(
			array( 'textColorHover' => 'rgb(1, 1, 1)' ),
			array( 'textColorHover' => 'rgb(2, 2, 2)' )
		);

		$this->assertCarrierOn(
			$painted['base'],
			$painted['ids']['list'],
			'rgb(1, 1, 1)',
			"The list's hover colour is not emitted on the list."
		);

		$this->assertCarrierOn(
			$painted['base'],
			$painted['ids']['item'],
			'rgb(2, 2, 2)',
			"The item's own hover colour is not emitted on the item, so it would stop winning."
		);
	}

	/**
	 * Neither level pins the hover colour inline.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_nothing_pins_the_hover_colour_inline() {
		$painted = $this->paint(
			array(
				'textColorHover' => 'rgb(255, 0, 0)',
				'style'          => array(
					'textColorHover' => 'rgb(255, 0, 0)',
					'@tablet'        => array( 'textColorHover' => 'rgba(0, 0, 255, 0.5)' ),
				),
			),
			array( 'textColorHover' => 'rgb(7, 7, 7)' )
		);

		$this->assertStringContainsString(
			'wp-block-spectra-list-child-item',
			$painted['markup'],
			'The item did not render, so an assertion about its inline style would pass vacuously.'
		);

		$this->assertDoesNotMatchRegularExpression(
			'/style="[^"]*--spectra-text-color-hover/',
			$painted['markup'],
			'A block pinned the hover colour inline, which outranks every banded rule.'
		);
	}

	/**
	 * The item's stylesheet applies the carrier ungated.
	 *
	 * The class it used to be gated on came from the inline paint, so a gated
	 * rule could never fire again.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_the_items_stylesheet_applies_the_carrier_ungated() {
		$css = (string) preg_replace(
			'/\s+/',
			'',
			(string) file_get_contents( dirname( __DIR__, 4 ) . '/../build/blocks/list-child-item/style-index.css' )
		);

		$this->assertNotEmpty( $css, 'The built stylesheet is missing — run `npm run build`.' );

		$this->assertStringContainsString(
			'color:var(--spectra-text-color-hover)!important',
			$css,
			'The item stylesheet no longer applies the hover carrier.'
		);

		$this->assertStringNotContainsString(
			'.spectra-text-color-hover{color:var(--spectra-text-color-hover)',
			$css,
			'The item stylesheet still gates the hover colour on a class that no longer exists.'
		);
	}

	/**
	 * The icon keeps its own rules, which this change deliberately leaves alone.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_the_icon_keeps_its_own_rules() {
		$css = (string) preg_replace(
			'/\s+/',
			'',
			(string) file_get_contents( dirname( __DIR__, 4 ) . '/../build/blocks/list-child-icon/style-index.css' )
		);

		$this->assertStringContainsString(
			'.spectra-text-color-hover',
			$css,
			"The icon's own class-gated rules were removed; its colours come from its own paint, not the list's."
		);
	}
}
