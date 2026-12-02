<?php
/**
 * Prefix and suffix colour on the counter — child wins, both levels banded.
 *
 * WHY THIS SHAPE
 *
 * `spectra/counter` publishes `prefixColor` and `suffixColor` to
 * `counter-child-number` and `counter-child-progress-bar`, whose controllers
 * resolve `child ?? context` — the child wins.
 *
 * THE INVERSION THIS FIXES
 *
 * The children emitted their OWN value as a real `color` under a descendant
 * selector, while the parent's value travelled in `--spectra-prefix-color`,
 * painted inline on the child by its controller. Both children's `style.scss`
 * apply that variable with `!important`, so the parent's value beat the child's
 * own banded rule — the opposite of the documented precedence.
 *
 * It broke when the children's own keys were registered. Before that the inline
 * variable carried the CHILD's value, because the controller resolved
 * `child ?? context` before painting; once the child's attribute was stripped
 * the same variable started carrying the parent's value instead.
 *
 * Both levels now emit the same custom property on their own element, so the
 * child wins by nesting and both are per-device. No stylesheet change was
 * needed: the children already read these variables.
 *
 * @package Spectra\Tests
 * @since   x.x.x
 */

namespace SpectraBlocks\Tests\Extensions\ResponsiveControls;

use SpectraBlocks\Extensions\ResponsiveControls;
use WP_UnitTestCase;

/**
 * CounterAffixColourTest test case.
 *
 * @since x.x.x
 */
class CounterAffixColourTest extends WP_UnitTestCase {

	/**
	 * Render a counter with a progress-bar child, and split the CSS by band.
	 *
	 * @since x.x.x
	 * @param array<string, mixed> $counter Attributes for the counter.
	 * @param array<string, mixed> $child   Attributes for the child.
	 * @return array{markup: string, base: string, tablet: string, mobile: string, ids: array<string, string>}
	 */
	private function paint( array $counter, array $child = array() ): array {
		$id = 'af' . wp_generate_password( 6, false );
		wp_styles()->add_data( 'spectra-responsive-styles', 'after', array() );

		$counter['spectraId']    = $id . 'c';
		$counter['counterStyle'] = $counter['counterStyle'] ?? 'bar';
		$child['spectraId']      = $id . 'b';

		$markup = do_blocks(
			'<!-- wp:spectra/counter ' . wp_json_encode( $counter ) . ' -->'
			. '<!-- wp:spectra/counter-child-progress-bar ' . wp_json_encode( $child ) . ' /-->'
			. '<!-- /wp:spectra/counter -->'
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
				'counter' => $id . 'c',
				'child'   => $id . 'b',
			),
		);
	}

	/**
	 * The counter's prefix colour is emitted once per band, on the counter.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_the_counters_prefix_colour_is_emitted_per_band() {
		$painted = $this->paint(
			array(
				'prefixColor' => 'rgb(255, 0, 0)',
				'style'       => array(
					'prefixColor' => 'rgb(255, 0, 0)',
					'@tablet'     => array( 'prefixColor' => 'rgb(0, 128, 0)' ),
					'@mobile'     => array( 'prefixColor' => 'rgba(0, 0, 255, 0.5)' ),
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
				'/\[data-spectra-id=\'' . preg_quote( $painted['ids']['counter'], '/' ) . '\'\]\{[^}]*'
					. preg_quote( '--spectra-prefix-color:' . $value, '/' ) . '/',
				$painted[ $band ],
				sprintf( 'The %s band did not carry the prefix colour on the counter.', $band )
			);
		}
	}

	/**
	 * The child's own colour wins, by sitting one element nearer.
	 *
	 * This is the inversion the change fixes, so it is asserted by WHICH
	 * element each value lands on rather than by both merely existing.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_the_childs_own_affix_colour_wins_by_sitting_nearer() {
		$painted = $this->paint(
			array( 'prefixColor' => 'rgb(1, 1, 1)' ),
			array( 'prefixColor' => 'rgb(2, 2, 2)' )
		);

		$this->assertMatchesRegularExpression(
			'/\[data-spectra-id=\'' . preg_quote( $painted['ids']['counter'], '/' ) . '\'\]\{[^}]*'
				. preg_quote( '--spectra-prefix-color:rgb(1, 1, 1)', '/' ) . '/',
			$painted['base'],
			"The counter's prefix colour is not emitted on the counter."
		);

		$this->assertMatchesRegularExpression(
			'/\[data-spectra-id=\'' . preg_quote( $painted['ids']['child'], '/' ) . '\'\]\{[^}]*'
				. preg_quote( '--spectra-prefix-color:rgb(2, 2, 2)', '/' ) . '/',
			$painted['base'],
			"The child's own prefix colour is not emitted on the child, so it would lose again."
		);
	}

	/**
	 * The children no longer emit the affix colours as a real property.
	 *
	 * That form is exactly what lost to the `!important` variable rule. A real
	 * `color` under a descendant selector also cannot be out-ranked by nesting,
	 * so reintroducing it would bring the inversion straight back.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_the_children_no_longer_paint_affixes_as_a_real_property() {
		$painted = $this->paint(
			array( 'prefixColor' => 'rgb(1, 1, 1)' ),
			array(
				'prefixColor' => 'rgb(2, 2, 2)',
				'suffixColor' => 'rgb(3, 3, 3)',
			)
		);

		$this->assertDoesNotMatchRegularExpression(
			'/\.spectra-counter-(prefix|suffix)\{color:/',
			$painted['base'],
			'A child is painting an affix colour as a real property again, which the variable rule out-ranks.'
		);
	}

	/**
	 * Neither level pins an affix colour inline.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_nothing_pins_an_affix_colour_inline() {
		$painted = $this->paint(
			array(
				'prefixColor' => 'rgb(255, 0, 0)',
				'suffixColor' => 'rgb(0, 128, 0)',
				'style'       => array(
					'prefixColor' => 'rgb(255, 0, 0)',
					'@tablet'     => array( 'prefixColor' => 'rgba(0, 0, 255, 0.5)' ),
				),
			),
			array( 'prefixColor' => 'rgb(7, 7, 7)' )
		);

		$this->assertStringContainsString(
			'wp-block-spectra-counter-child-progress-bar',
			$painted['markup'],
			'The child did not render, so an assertion about its inline style would pass vacuously.'
		);

		$this->assertDoesNotMatchRegularExpression(
			'/style="[^"]*--spectra-(prefix|suffix)-color/',
			$painted['markup'],
			'An affix colour is pinned inline, which outranks every banded rule.'
		);
	}
}
