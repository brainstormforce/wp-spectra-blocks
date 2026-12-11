<?php
/**
 * Text Align on a flex text align block also sets `text-align`.
 *
 * `spectra/button`, `spectra/modal-child-button` and
 * `spectra/tabs-child-tab-button` are flex rows, so the authored
 * `style.typography.textAlign` is mapped to `justify-content`. That moves the
 * label box, but a label that wraps onto several lines lays its lines out by
 * `text-align`, which core's `.wp-block-button__link` pins to center. The
 * editor never showed this because core's `has-text-align-*` class sets
 * `text-align` there. The band now emits both declarations.
 *
 * @package Spectra\Tests
 * @since   x.x.x
 */

namespace SpectraBlocks\Tests\Extensions\ResponsiveControls;

use SpectraBlocks\Extensions\ResponsiveControls;
use WP_UnitTestCase;

/**
 * FlexTextAlignTest test case.
 *
 * @since x.x.x
 */
class FlexTextAlignTest extends WP_UnitTestCase {

	/**
	 * The `spectraId` of the block rendered by the current test.
	 *
	 * @since x.x.x
	 * @var string
	 */
	private $id = '';

	/**
	 * Render a block and return the CSS keyed by band.
	 *
	 * Each call uses a fresh `spectraId`: the extension emits a block's CSS once
	 * per id per request, so a reused id renders nothing the second time.
	 *
	 * @since x.x.x
	 * @param string               $block_name The block to render.
	 * @param array<string, mixed> $style      The block's `style` attribute.
	 * @return array{base: string, tablet: string, mobile: string} CSS per band.
	 */
	private function bands_for( string $block_name, array $style ): array {
		$this->id = 'fta' . wp_generate_password( 6, false );
		wp_styles()->add_data( 'spectra-responsive-styles', 'after', array() );
		do_blocks( '<!-- wp:' . $block_name . ' ' . wp_json_encode( array( 'text' => 'Label', 'spectraId' => $this->id, 'style' => $style ) ) . ' /-->' );
		$css = preg_replace( '/\s+/', ' ', implode( '', (array) ( wp_styles()->get_data( 'spectra-responsive-styles', 'after' ) ?: array() ) ) );

		$queries   = ResponsiveControls::instance()->get_media_queries();
		$tablet_at = isset( $queries['@tablet'] ) ? strpos( $css, '@media ' . $queries['@tablet'] ) : false;
		$mobile_at = isset( $queries['@mobile'] ) ? strpos( $css, '@media ' . $queries['@mobile'] ) : false;

		return array(
			'base'   => substr( $css, 0, false === $tablet_at ? strlen( $css ) : $tablet_at ),
			'tablet' => false === $tablet_at ? '' : substr( $css, $tablet_at, ( false === $mobile_at ? strlen( $css ) : $mobile_at ) - $tablet_at ),
			'mobile' => false === $mobile_at ? '' : substr( $css, $mobile_at ),
		);
	}

	/**
	 * The value of a declaration a band emits for the block, or null.
	 *
	 * @since x.x.x
	 * @param string $band_css One band's CSS.
	 * @param string $property The CSS property.
	 * @return string|null The value, null when the band emits none.
	 */
	private function value_in( string $band_css, string $property ): ?string {
		return preg_match( "/\\[data-spectra-id='{$this->id}'\\]\\{[^}]*?(?<![-\\w]){$property}:\\s*([^;}]+)/", $band_css, $m ) ? trim( $m[1] ) : null;
	}

	/**
	 * Every flex text align block.
	 *
	 * @since x.x.x
	 * @return array<string, array{string}> Block names.
	 */
	public function flex_blocks(): array {
		return array(
			'button'       => array( 'spectra/button' ),
			'modal button' => array( 'spectra/modal-child-button' ),
			'tab button'   => array( 'spectra/tabs-child-tab-button' ),
		);
	}

	/**
	 * An authored alignment sets both `justify-content` and `text-align`.
	 *
	 * @since x.x.x
	 * @dataProvider flex_blocks
	 * @param string $block_name The block to render.
	 * @return void
	 */
	public function test_authored_align_sets_text_align_too( string $block_name ) {
		if ( ! \WP_Block_Type_Registry::get_instance()->is_registered( $block_name ) ) {
			$this->markTestSkipped( "{$block_name} is not registered (build/ missing)." );
		}

		$bands = $this->bands_for( $block_name, array( 'typography' => array( 'textAlign' => 'right' ) ) );

		$this->assertSame( 'flex-end', $this->value_in( $bands['base'], 'justify-content' ) );
		$this->assertSame( 'right', $this->value_in( $bands['base'], 'text-align' ), 'Wrapped lines must follow the authored alignment, not core\'s center.' );
	}

	/**
	 * Each band carries its own `text-align`, matching its `justify-content`.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_per_band_align_sets_text_align_per_band() {
		$bands = $this->bands_for(
			'spectra/button',
			array(
				'typography' => array( 'textAlign' => 'left' ),
				'@tablet'    => array( 'typography' => array( 'textAlign' => 'center' ) ),
				'@mobile'    => array( 'typography' => array( 'textAlign' => 'right' ) ),
			)
		);

		$this->assertSame( 'left', $this->value_in( $bands['base'], 'text-align' ) );
		$this->assertSame( 'flex-start', $this->value_in( $bands['base'], 'justify-content' ) );
		$this->assertSame( 'center', $this->value_in( $bands['tablet'], 'text-align' ) );
		$this->assertSame( 'center', $this->value_in( $bands['tablet'], 'justify-content' ) );
		$this->assertSame( 'right', $this->value_in( $bands['mobile'], 'text-align' ) );
		$this->assertSame( 'flex-end', $this->value_in( $bands['mobile'], 'justify-content' ) );
	}

	/**
	 * No authored alignment keeps the centered default and emits no `text-align`.
	 *
	 * The button's stylesheet centers the lines by default, with zero
	 * specificity, so the per-block output for the default must not change.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_unset_align_emits_no_text_align() {
		$bands = $this->bands_for( 'spectra/button', array( 'spacing' => array( 'padding' => array( 'top' => '10px' ) ) ) );

		$this->assertSame( 'center', $this->value_in( $bands['base'], 'justify-content' ) );
		$this->assertNull( $this->value_in( $bands['base'], 'text-align' ) );
	}
}
