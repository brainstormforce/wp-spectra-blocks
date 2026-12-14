<?php
/**
 * A core/image gets a `data-spectra-id` only when Spectra paints something on it.
 *
 * Spectra used to give every core/image an ID: the editor saved one on load,
 * and for an image without a saved ID the renderer made up a random one on
 * every request and switched the CSS cache off for the whole page. A
 * core/image's base layer is core's own inline output, so the ID matters only
 * for per-device values and Spectra-only properties such as Pro's Block
 * Position (#1280).
 *
 * @package Spectra\Tests
 * @since   x.x.x
 */

namespace SpectraBlocks\Tests\Extensions\ResponsiveControls;

use WP_HTML_Tag_Processor;
use WP_UnitTestCase;

/**
 * CoreImageSpectraIdTest test case.
 *
 * @since x.x.x
 */
class CoreImageSpectraIdTest extends WP_UnitTestCase {

	/**
	 * Build a core/image block with the given attributes.
	 *
	 * @param array<string, mixed> $attrs     Block attributes besides the attachment id.
	 * @param string               $img_style Inline style core saved on the img.
	 * @return string Block markup.
	 */
	private static function image( array $attrs, string $img_style = '' ): string {
		$style = '' === $img_style ? '' : ' style="' . $img_style . '"';

		return '<!-- wp:image ' . wp_json_encode( array( 'id' => 893 ) + $attrs ) . ' -->'
			. '<figure class="wp-block-image"><img src="http://x/a.png" alt="" class="wp-image-893"' . $style . '/></figure>'
			. '<!-- /wp:image -->';
	}

	/**
	 * Render markup and report what Spectra did to it.
	 *
	 * @param string $markup Block markup.
	 * @return array{id: string|true|null, css: string, cache: bool, html: string}
	 */
	private function render( string $markup ): array {
		wp_styles()->add_data( 'spectra-responsive-styles', 'after', array() );

		$html      = do_blocks( $markup );
		$processor = new WP_HTML_Tag_Processor( $html );
		$processor->next_tag();

		return array(
			'id'    => $processor->get_attribute( 'data-spectra-id' ),
			'css'   => implode( '', (array) ( wp_styles()->get_data( 'spectra-responsive-styles', 'after' ) ?: array() ) ),
			'cache' => (bool) apply_filters( 'spectra_blocks_enable_css_cache', true ),
			'html'  => $html,
		);
	}

	/**
	 * An image with nothing of Spectra's renders as saved: no ID, no CSS, and
	 * the CSS cache stays on for the rest of the page.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_image_without_spectra_values_gets_no_id() {
		$result = $this->render( self::image( array( 'sizeSlug' => 'large' ) ) );

		$this->assertNull( $result['id'], 'A plain image must not get a made-up data-spectra-id.' );
		$this->assertSame( '', $result['css'] );
		$this->assertTrue( $result['cache'], 'Rendering a plain image must not switch the CSS cache off.' );
	}

	/**
	 * A desktop-only border stays core's inline style instead of being
	 * stripped and repainted under a random ID.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_base_border_stays_core_inline_style() {
		$result = $this->render( self::image( array( 'style' => array( 'border' => array( 'radius' => '20px' ) ) ), 'border-radius:20px' ) );

		$this->assertNull( $result['id'] );
		$this->assertMatchesRegularExpression( '/<img[^>]*style="border-radius:20px"/', $result['html'] );
		$this->assertTrue( $result['cache'] );
	}

	/**
	 * The ID the editor used to save into every image on load is not output
	 * when the image has nothing else of Spectra's.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_leftover_id_on_plain_image_is_not_output() {
		$result = $this->render( self::image( array( 'spectraId' => 'spectra-left-1' ) ) );

		$this->assertNull( $result['id'] );
		$this->assertSame( '', $result['css'] );
	}

	/**
	 * Images whose values are core's alone, or empty. The same cases as the
	 * "needs no ID" list in `tests/contract/image-spectra-id-contract.mjs`, so
	 * the editor and the renderer agree.
	 *
	 * @since x.x.x
	 * @return array<string, array{0: array<string, mixed>}>
	 */
	public function provide_images_that_need_no_id(): array {
		return array(
			'fresh block (defaults only)'     => array(
				array(
					'alt'                  => '',
					'responsiveControls'   => array(),
					'spectraAnimationType' => '',
					'spectraZIndex'        => null,
				),
			),
			'desktop-only margin and shadow'  => array(
				array(
					'style' => array(
						'spacing' => array( 'margin' => array( 'top' => '8px' ) ),
						'shadow'  => 'var:preset|shadow|natural',
					),
				),
			),
			'only the base layer of the store' => array(
				array(
					'responsiveControls' => array(
						'base' => array( 'width' => '300px' ),
						'lg'   => array( 'width' => '300px' ),
					),
				),
			),
			'empty viewport state'            => array(
				array(
					'style' => array(
						'@tablet' => array(),
						'@mobile' => array( 'border' => array() ),
					),
				),
			),
			'Spectra key left empty in style' => array(
				array( 'style' => array( 'spectraPositioningTop' => '' ) ),
			),
			'child layout keys left empty'    => array(
				array(
					'style' => array(
						'layout' => array(
							'selfStretch' => '',
							'flexSize'    => null,
						),
					),
				),
			),
		);
	}

	/**
	 * Nothing Spectra paints means no ID, no CSS, and the cache stays on.
	 *
	 * @dataProvider provide_images_that_need_no_id
	 * @since x.x.x
	 *
	 * @param array<string, mixed> $attrs Block attributes.
	 * @return void
	 */
	public function test_image_that_needs_no_id_gets_none( array $attrs ) {
		$result = $this->render( self::image( $attrs ) );

		$this->assertNull( $result['id'] );
		$this->assertSame( '', $result['css'] );
		$this->assertTrue( $result['cache'] );
	}

	/**
	 * Images that hold something Spectra paints keep their ID.
	 *
	 * @since x.x.x
	 * @return array<string, array{0: array<string, mixed>, 1: string}>
	 */
	public function provide_images_that_need_an_id(): array {
		$position = array(
			'spectraPositioningEnabled'  => true,
			'spectraPositioningPosition' => 'absolute',
			'spectraPositioningTop'      => '30px',
		);

		return array(
			'tablet viewport state'                => array(
				array(
					'spectraId' => 'spectra-tab-1',
					'style'     => array( '@tablet' => array( 'border' => array( 'radius' => '12px' ) ) ),
				),
				'spectra-tab-1',
			),
			'mobile viewport state'                => array(
				array(
					'spectraId' => 'spectra-mob-1',
					'style'     => array( '@mobile' => array( 'spacing' => array( 'margin' => array( 'top' => '8px' ) ) ) ),
				),
				'spectra-mob-1',
			),
			'store tablet layer'                   => array(
				array(
					'spectraId'          => 'spectra-st-1',
					'responsiveControls' => array( '@tablet' => array( 'width' => '200px' ) ),
				),
				'spectra-st-1',
			),
			'store mobile layer'                   => array(
				array(
					'spectraId'          => 'spectra-sm-1',
					'responsiveControls' => array( '@mobile' => array( 'width' => '120px' ) ),
				),
				'spectra-sm-1',
			),
			'legacy store tablet layer (md)'       => array(
				array(
					'spectraId'          => 'spectra-md-1',
					'responsiveControls' => array( 'md' => array( 'width' => '200px' ) ),
				),
				'spectra-md-1',
			),
			'legacy store mobile layer (sm)'       => array(
				array(
					'spectraId'          => 'spectra-lsm-1',
					'responsiveControls' => array( 'sm' => array( 'width' => '120px' ) ),
				),
				'spectra-lsm-1',
			),
			'Block Position in style'              => array(
				array(
					'spectraId' => 'spectra-pos-1',
					'style'     => $position,
				) + $position,
				'spectra-pos-1',
			),
			'Block Position in root attributes only' => array(
				array( 'spectraId' => 'spectra-pos-2' ) + $position,
				'spectra-pos-2',
			),
			'saved ID beside another Spectra attribute' => array(
				array(
					'spectraId'            => 'spectra-anim-1',
					'spectraAnimationType' => 'fadeIn',
				),
				'spectra-anim-1',
			),
			'desktop-only Width: Fixed (#1419)'    => array(
				array(
					'spectraId' => 'spectra-fix-1',
					'style'     => array(
						'layout' => array(
							'selfStretch' => 'fixedNoShrink',
							'flexSize'    => '140px',
						),
					),
				),
				'spectra-fix-1',
			),
			'desktop-only Width: Fixed, pre-7.1 value' => array(
				array(
					'spectraId' => 'spectra-fix-2',
					'style'     => array(
						'layout' => array(
							'selfStretch' => 'fixed',
							'flexSize'    => '140px',
						),
					),
				),
				'spectra-fix-2',
			),
			'desktop-only Width: Fill'             => array(
				array(
					'spectraId' => 'spectra-fill-1',
					'style'     => array( 'layout' => array( 'selfStretch' => 'fill' ) ),
				),
				'spectra-fill-1',
			),
			'desktop-only Width: Fit'              => array(
				array(
					'spectraId' => 'spectra-fit-1',
					'style'     => array( 'layout' => array( 'selfStretch' => 'fit' ) ),
				),
				'spectra-fit-1',
			),
			'desktop-only grid column span'        => array(
				array(
					'spectraId' => 'spectra-span-1',
					'style'     => array( 'layout' => array( 'columnSpan' => 2 ) ),
				),
				'spectra-span-1',
			),
			'desktop-only grid start and row span' => array(
				array(
					'spectraId' => 'spectra-span-2',
					'style'     => array(
						'layout' => array(
							'columnStart' => 2,
							'rowSpan'     => 2,
						),
					),
				),
				'spectra-span-2',
			),
			'child layout in the store base layer' => array(
				array(
					'spectraId'          => 'spectra-store-fix-1',
					'responsiveControls' => array(
						'base' => array(
							'style' => array(
								'layout' => array(
									'selfStretch' => 'fixedNoShrink',
									'flexSize'    => '140px',
								),
							),
						),
					),
				),
				'spectra-store-fix-1',
			),
		);
	}

	/**
	 * A per-device value or a Spectra-only property keeps the saved ID.
	 *
	 * @dataProvider provide_images_that_need_an_id
	 * @since x.x.x
	 *
	 * @param array<string, mixed> $attrs Block attributes.
	 * @param string               $id    The saved ID expected on the figure.
	 * @return void
	 */
	public function test_image_that_needs_an_id_keeps_it( array $attrs, string $id ) {
		$this->assertSame( $id, $this->render( self::image( $attrs ) )['id'] );
	}

	/**
	 * A per-device value is painted, scoped by the ID.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_per_device_value_is_painted() {
		$result = $this->render(
			self::image(
				array(
					'spectraId' => 'spectra-tab-2',
					'style'     => array( '@tablet' => array( 'border' => array( 'radius' => '12px' ) ) ),
				)
			)
		);

		$this->assertStringContainsString( "[data-spectra-id='spectra-tab-2']", $result['css'] );
		$this->assertStringContainsString( '12px', $result['css'] );
	}

	/**
	 * A per-device value with no saved ID (content written outside the editor)
	 * is still painted under a generated ID, as before.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_per_device_value_without_saved_id_is_still_painted() {
		$result = $this->render( self::image( array( 'style' => array( '@tablet' => array( 'border' => array( 'radius' => '12px' ) ) ) ) ) );

		$this->assertIsString( $result['id'] );
		$this->assertStringStartsWith( 'spectra-', $result['id'] );
		$this->assertStringContainsString( "[data-spectra-id='{$result['id']}']", $result['css'] );
	}

	/**
	 * An image with a Spectra attribute but no saved ID gets no made-up ID: a
	 * feature that is not painted by ID does not need one.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_unsaved_id_beside_unpainted_spectra_attribute_is_not_made_up() {
		$result = $this->render( self::image( array( 'spectraAnimationType' => 'fadeIn' ) ) );

		$this->assertNull( $result['id'] );
		$this->assertTrue( $result['cache'] );
	}

	/**
	 * Spectra's own blocks are unchanged: one without a saved ID still gets one.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_spectra_block_without_id_still_gets_one() {
		$result = $this->render( '<!-- wp:spectra/container {"variationSelected":true} --><div class="wp-block-spectra-container"></div><!-- /wp:spectra/container -->' );

		$this->assertIsString( $result['id'] );
		$this->assertStringStartsWith( 'spectra-', $result['id'] );
	}

	/**
	 * Save a page through `wp_insert_post()`, so `save_post` runs
	 * `ensure_unique_spectra_ids()`, and return the saved blocks in order.
	 *
	 * @param string $content Post content.
	 * @return array<int, array{name: string, id: string|null}> Every block, inner blocks included.
	 */
	private function save( string $content ): array {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		if ( is_multisite() ) {
			grant_super_admin( get_current_user_id() );
		}

		$post_id = self::factory()->post->create(
			array(
				'post_type'    => 'page',
				'post_content' => $content,
			)
		);

		$saved = array();
		$walk  = static function ( array $blocks ) use ( &$walk, &$saved ) {
			foreach ( $blocks as $block ) {
				if ( null !== $block['blockName'] ) {
					$saved[] = array(
						'name' => $block['blockName'],
						'id'   => $block['attrs']['spectraId'] ?? null,
					);
				}
				$walk( $block['innerBlocks'] );
			}
		};
		$walk( parse_blocks( get_post( $post_id )->post_content ) );

		return $saved;
	}

	/**
	 * A Spectra Separator with the given saved ID, or none.
	 *
	 * @param string $id Saved ID, or '' for none.
	 * @return string Block markup.
	 */
	private static function separator( string $id = '' ): string {
		return '<!-- wp:spectra/separator ' . ( '' === $id ? '' : wp_json_encode( array( 'spectraId' => $id ) ) . ' ' ) . '/-->';
	}

	/**
	 * The reviewer's case: saving a page that has a Spectra block gave every
	 * image a `spectra-<uuid>` ID. A plain image now stays without one.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_saving_beside_a_spectra_block_gives_plain_image_no_id() {
		$saved = $this->save( self::separator( 'spectra-sep-1' ) . self::image( array( 'sizeSlug' => 'large' ) ) );

		$this->assertSame( array( 'spectra/separator', 'core/image' ), array_column( $saved, 'name' ) );
		$this->assertSame( 'spectra-sep-1', $saved[0]['id'] );
		$this->assertNull( $saved[1]['id'], 'Saving must not write an ID into a plain image.' );
	}

	/**
	 * A plain image nested in a Spectra Container is skipped on save too.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_saving_gives_plain_image_inside_container_no_id() {
		$saved = $this->save(
			'<!-- wp:spectra/container {"spectraId":"spectra-wrap-2","variationSelected":true} -->'
			. '<div class="wp-block-spectra-container">' . self::image( array() ) . '</div>'
			. '<!-- /wp:spectra/container -->'
		);

		$this->assertSame( 'spectra-wrap-2', $saved[0]['id'] );
		$this->assertSame( 'core/image', $saved[1]['name'] );
		$this->assertNull( $saved[1]['id'] );
	}

	/**
	 * Images that already saved an unused ID are not rewritten on save, even
	 * when two share it: the renderer ignores those IDs.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_saving_leaves_leftover_ids_on_plain_images_as_saved() {
		$saved = $this->save(
			self::separator( 'spectra-sep-2' )
			. self::image( array( 'spectraId' => 'spectra-left-3' ) )
			. self::image( array( 'spectraId' => 'spectra-left-3' ) )
		);

		$this->assertSame( array( 'spectra-sep-2', 'spectra-left-3', 'spectra-left-3' ), array_column( $saved, 'id' ) );
	}

	/**
	 * Unchanged: an image with a Tablet value and no saved ID (content written
	 * outside the editor) still gets one on save.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_saving_gives_image_with_tablet_value_an_id() {
		$saved = $this->save(
			self::separator( 'spectra-sep-3' )
			. self::image( array( 'style' => array( '@tablet' => array( 'border' => array( 'radius' => '12px' ) ) ) ) )
		);

		$this->assertIsString( $saved[1]['id'] );
		$this->assertStringStartsWith( 'spectra-', $saved[1]['id'] );
	}

	/**
	 * Unchanged: two images with a Tablet value that share one ID (a
	 * duplicate) are made unique on save.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_saving_makes_duplicate_ids_unique_on_images_that_use_them() {
		$tablet = array(
			'spectraId' => 'spectra-dup-1',
			'style'     => array( '@tablet' => array( 'border' => array( 'radius' => '12px' ) ) ),
		);
		$saved  = $this->save( self::image( $tablet ) . self::image( $tablet ) );

		$this->assertSame( 'spectra-dup-1', $saved[0]['id'] );
		$this->assertIsString( $saved[1]['id'] );
		$this->assertNotSame( 'spectra-dup-1', $saved[1]['id'] );
	}

	/**
	 * Unchanged: Spectra's own blocks without an ID get one on save, and
	 * duplicates among them are made unique.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_saving_still_gives_spectra_blocks_unique_ids() {
		$saved = $this->save( self::separator( 'spectra-sep-4' ) . self::separator( 'spectra-sep-4' ) . self::separator() );
		$ids   = array_column( $saved, 'id' );

		$this->assertSame( 'spectra-sep-4', $ids[0] );
		$this->assertContainsOnly( 'string', $ids );
		$this->assertCount( 3, array_unique( $ids ), 'Each Spectra block ends with its own ID.' );
	}

	/**
	 * A plain image inside a Spectra Container: the Container keeps its ID, the
	 * image gets none, and the cache stays on for the page.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_plain_image_inside_spectra_container() {
		$html = $this->render(
			'<!-- wp:spectra/container {"spectraId":"spectra-wrap-1","variationSelected":true} -->'
			. '<div class="wp-block-spectra-container">' . self::image( array( 'spectraId' => 'spectra-left-2' ) ) . '</div>'
			. '<!-- /wp:spectra/container -->'
		);

		$processor = new WP_HTML_Tag_Processor( $html['html'] );

		$this->assertSame( 'spectra-wrap-1', $html['id'], 'The Container keeps its saved ID.' );
		$this->assertTrue( $processor->next_tag( 'figure' ), 'The image is rendered inside the Container.' );
		$this->assertNull( $processor->get_attribute( 'data-spectra-id' ), 'The plain image inside gets no ID.' );
		$this->assertTrue( $html['cache'] );
	}

	/**
	 * A core/image with a desktop-only Width: Fixed.
	 *
	 * @param array<string, mixed> $extra Attributes besides the child layout.
	 * @return string Block markup.
	 */
	private static function fixed_width_image( array $extra = array() ): string {
		return self::image(
			$extra + array(
				'style' => array(
					'layout' => array(
						'selfStretch' => 'fixedNoShrink',
						'flexSize'    => '140px',
					),
				),
			)
		);
	}

	/**
	 * #1419: a desktop-only Width: Fixed is painted under the saved ID.
	 * Spectra strips `style.layout` before core's layout support runs, so
	 * nothing else paints it: in 1.0.19 the image rendered at its full size.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_desktop_fixed_width_is_painted() {
		$result = $this->render( self::fixed_width_image( array( 'spectraId' => 'spectra-fix-3' ) ) );

		$this->assertSame( 'spectra-fix-3', $result['id'] );
		$this->assertStringContainsString( "[data-spectra-id='spectra-fix-3']", $result['css'] );
		$this->assertMatchesRegularExpression( '/flex-basis:\s*140px/', $result['css'] );
		$this->assertMatchesRegularExpression( '/flex-shrink:\s*0/', $result['css'] );
	}

	/**
	 * #1419, the reported content: an image that kept the ID the editor used to
	 * save into every image, beside a desktop Width: Fixed, keeps that ID.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_leftover_id_beside_desktop_fixed_width_is_used() {
		$result = $this->render( self::fixed_width_image( array( 'spectraId' => 'spectra-left-fix' ) ) );

		$this->assertSame( 'spectra-left-fix', $result['id'] );
		$this->assertMatchesRegularExpression( '/flex-basis:\s*140px/', $result['css'] );
		$this->assertTrue( $result['cache'], 'A saved ID keeps the CSS cache on.' );
	}

	/**
	 * #1419: an image saved by 1.0.19 has the width but no ID. It is painted
	 * under a generated ID until it is saved again.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_desktop_fixed_width_without_saved_id_is_painted() {
		$result = $this->render( self::fixed_width_image() );

		$this->assertIsString( $result['id'] );
		$this->assertStringStartsWith( 'spectra-', $result['id'] );
		$this->assertStringContainsString( "[data-spectra-id='{$result['id']}']", $result['css'] );
		$this->assertMatchesRegularExpression( '/flex-basis:\s*140px/', $result['css'] );
	}

	/**
	 * #1419: Fill and a grid span, the other child-layout values, are painted.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_desktop_fill_and_grid_span_are_painted() {
		$fill = $this->render(
			self::image(
				array(
					'spectraId' => 'spectra-fill-2',
					'style'     => array( 'layout' => array( 'selfStretch' => 'fill' ) ),
				)
			)
		);
		$this->assertMatchesRegularExpression( '/flex-grow:\s*1/', $fill['css'] );

		$span = $this->render(
			self::image(
				array(
					'spectraId' => 'spectra-span-3',
					'style'     => array( 'layout' => array( 'columnSpan' => 2 ) ),
				)
			)
		);
		$this->assertMatchesRegularExpression( '/grid-column:\s*span 2/', $span['css'] );
	}

	/**
	 * #1419: a desktop Width: Fixed inside a Spectra Container is painted.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_desktop_fixed_width_inside_spectra_container_is_painted() {
		$result = $this->render(
			'<!-- wp:spectra/container {"spectraId":"spectra-wrap-3","variationSelected":true,"layout":{"type":"flex","orientation":"horizontal"}} -->'
			. '<div class="wp-block-spectra-container">' . self::fixed_width_image( array( 'spectraId' => 'spectra-fix-4' ) ) . '</div>'
			. '<!-- /wp:spectra/container -->'
		);

		$processor = new WP_HTML_Tag_Processor( $result['html'] );
		$processor->next_tag( 'figure' );

		$this->assertSame( 'spectra-fix-4', $processor->get_attribute( 'data-spectra-id' ) );
		$this->assertStringContainsString( "[data-spectra-id='spectra-fix-4']", $result['css'] );
		$this->assertMatchesRegularExpression( '/flex-basis:\s*140px/', $result['css'] );
	}

	/**
	 * #1419: saving gives an image with a desktop Width: Fixed an ID, as it
	 * does an image with a Tablet value, so the page keeps its CSS cache.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_saving_gives_image_with_desktop_fixed_width_an_id() {
		$saved = $this->save( self::separator( 'spectra-sep-5' ) . self::fixed_width_image() . self::image( array() ) );

		$this->assertIsString( $saved[1]['id'] );
		$this->assertStringStartsWith( 'spectra-', $saved[1]['id'] );
		$this->assertNull( $saved[2]['id'], 'A plain image beside it still gets none.' );
	}
}
