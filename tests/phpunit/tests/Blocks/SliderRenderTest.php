<?php
/**
 * The Slider has one setting for its arrows and one for its dots.
 *
 * "Show Navigation Arrows" writes `navigation` and "Show Pagination Dots" writes
 * `pagination`. Two more attributes used to sit beside them (#1242):
 *
 * - `displayArrows` had no control. `false` hid the arrows, and the panel could
 *   not bring them back. It is no longer registered; a stored `false` is folded
 *   into `navigation`, so pages that had no arrows still have none.
 * - `displayDots` was never read: the dots showed whatever it said. It is no
 *   longer registered either, and it still changes nothing.
 *
 * @package Spectra\Tests\Blocks
 * @since   x.x.x
 */

namespace SpectraBlocks\Tests\Blocks;

use WP_Block_Type_Registry;
use WP_HTML_Tag_Processor;
use WP_UnitTestCase;

/**
 * SliderRenderTest test case.
 *
 * @since x.x.x
 */
class SliderRenderTest extends WP_UnitTestCase {

	/**
	 * A three-slide Slider as the editor saves it.
	 *
	 * @since x.x.x
	 *
	 * @param array<string, mixed> $attrs Slider attributes.
	 * @return string Rendered HTML.
	 */
	private function render_slider( array $attrs ): string {
		$this->assertTrue(
			WP_Block_Type_Registry::get_instance()->is_registered( 'spectra/slider' ),
			'spectra/slider is not registered — run `npm run build`.'
		);

		$slides = '';
		foreach ( array( 'One', 'Two', 'Three' ) as $text ) {
			$slides .= "<!-- wp:spectra/slider-child -->\n<!-- wp:paragraph -->\n<p>{$text}</p>\n<!-- /wp:paragraph -->\n<!-- /wp:spectra/slider-child -->\n";
		}

		$attrs = array_merge( array( 'sliderId' => 'test-slider' ), $attrs );

		return do_blocks( '<!-- wp:spectra/slider ' . wp_json_encode( $attrs ) . " -->\n{$slides}<!-- /wp:spectra/slider -->" );
	}

	/**
	 * How many elements carry a class.
	 *
	 * @since x.x.x
	 *
	 * @param string $html       Rendered HTML.
	 * @param string $class_name Class to count.
	 * @return int
	 */
	private function count_class( string $html, string $class_name ): int {
		$processor = new WP_HTML_Tag_Processor( $html );
		$count     = 0;

		while ( $processor->next_tag( array( 'class_name' => $class_name ) ) ) {
			++$count;
		}

		return $count;
	}

	/**
	 * The Swiper settings the page hands to the front-end script.
	 *
	 * @since x.x.x
	 *
	 * @param string $html Rendered HTML.
	 * @return array<string, mixed>
	 */
	private function swiper_params( string $html ): array {
		$processor = new WP_HTML_Tag_Processor( $html );
		$this->assertTrue( $processor->next_tag( array( 'class_name' => 'wp-block-spectra-slider' ) ) );

		return (array) json_decode( (string) $processor->get_attribute( 'data-swiper' ), true );
	}

	/**
	 * @since x.x.x
	 *
	 * @return void
	 */
	public function test_a_default_slider_has_arrows_and_dots(): void {
		$html = $this->render_slider( array() );

		$this->assertSame( 1, $this->count_class( $html, 'swiper-button-prev' ) );
		$this->assertSame( 1, $this->count_class( $html, 'swiper-button-next' ) );
		$this->assertSame( 1, $this->count_class( $html, 'swiper-pagination' ) );
		$this->assertTrue( $this->swiper_params( $html )['navigation']['enabled'] );
		$this->assertTrue( $this->swiper_params( $html )['pagination']['enabled'] );
	}

	/**
	 * @since x.x.x
	 *
	 * @return void
	 */
	public function test_navigation_off_hides_the_arrows(): void {
		$html = $this->render_slider( array( 'navigation' => false ) );

		$this->assertSame( 0, $this->count_class( $html, 'swiper-button-next' ) );
		$this->assertFalse( $this->swiper_params( $html )['navigation']['enabled'] );
		$this->assertSame( 1, $this->count_class( $html, 'swiper-pagination' ) );
	}

	/**
	 * @since x.x.x
	 *
	 * @return void
	 */
	public function test_pagination_off_hides_the_dots(): void {
		$html = $this->render_slider( array( 'pagination' => false ) );

		$this->assertSame( 0, $this->count_class( $html, 'swiper-pagination' ) );
		$this->assertFalse( $this->swiper_params( $html )['pagination']['enabled'] );
		$this->assertSame( 1, $this->count_class( $html, 'swiper-button-next' ) );
	}

	/**
	 * A page saved with the old `displayArrows: false` keeps its arrows hidden,
	 * and Swiper is told there are none, as `navigation: false` does.
	 *
	 * @since x.x.x
	 *
	 * @return void
	 */
	public function test_a_stored_display_arrows_false_still_hides_the_arrows(): void {
		$html = $this->render_slider( array( 'displayArrows' => false ) );

		$this->assertSame( 0, $this->count_class( $html, 'swiper-button-prev' ) );
		$this->assertSame( 0, $this->count_class( $html, 'swiper-button-next' ) );
		$this->assertFalse( $this->swiper_params( $html )['navigation']['enabled'] );
	}

	/**
	 * @since x.x.x
	 *
	 * @return void
	 */
	public function test_a_stored_display_arrows_true_changes_nothing(): void {
		$html = $this->render_slider( array( 'displayArrows' => true ) );

		$this->assertSame( 1, $this->count_class( $html, 'swiper-button-next' ) );
		$this->assertTrue( $this->swiper_params( $html )['navigation']['enabled'] );
	}

	/**
	 * `displayDots` was never read, so a page that has it shows its dots today.
	 * It still does: dropping the attribute changes no live page.
	 *
	 * @since x.x.x
	 *
	 * @return void
	 */
	public function test_a_stored_display_dots_false_still_changes_nothing(): void {
		$html = $this->render_slider( array( 'displayDots' => false ) );

		$this->assertSame( 1, $this->count_class( $html, 'swiper-pagination' ) );
		$this->assertTrue( $this->swiper_params( $html )['pagination']['enabled'] );
	}

	/**
	 * @since x.x.x
	 *
	 * @return void
	 */
	public function test_the_block_registers_one_attribute_per_control(): void {
		$attributes = WP_Block_Type_Registry::get_instance()->get_registered( 'spectra/slider' )->attributes;

		$this->assertArrayHasKey( 'navigation', $attributes );
		$this->assertArrayHasKey( 'pagination', $attributes );
		$this->assertArrayNotHasKey( 'displayArrows', $attributes );
		$this->assertArrayNotHasKey( 'displayDots', $attributes );
	}
}
