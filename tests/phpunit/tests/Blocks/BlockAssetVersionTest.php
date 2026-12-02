<?php
/**
 * Block stylesheets must change URL when the plugin updates.
 *
 * WordPress appends the `version` from `block.json` to a block stylesheet as
 * `?ver=`. Every Spectra block declares a fixed "3.0.0", so the URLs stayed the
 * same across releases and browsers kept serving cached copies after an update.
 * In 1.0.17 that left accordion headers and tab buttons unpainted: their
 * colours had moved from inline styles into those stylesheets, and the cached
 * 1.0.16 copies did not read them.
 *
 * @package Spectra\Tests
 * @since   1.0.17
 */

namespace SpectraBlocks\Tests\Blocks;

use SpectraBlocks\BlockManager;
use WP_Block_Type_Registry;
use WP_UnitTestCase;

/**
 * BlockAssetVersionTest test case.
 *
 * @since 1.0.17
 */
class BlockAssetVersionTest extends WP_UnitTestCase {

	/**
	 * Every stylesheet a Spectra block registers carries the plugin version.
	 *
	 * Asks the registry rather than reading `block.json`, so it covers the
	 * handles WordPress really enqueues on the front end and in the editor.
	 *
	 * @since 1.0.17
	 */
	public function test_registered_block_stylesheets_carry_the_plugin_version() {
		$checked = array();

		foreach ( WP_Block_Type_Registry::get_instance()->get_all_registered() as $name => $block_type ) {
			if ( 0 !== strpos( $name, 'spectra/' ) ) {
				continue;
			}

			$handles = array_merge(
				(array) $block_type->style_handles,
				(array) $block_type->editor_style_handles,
				(array) $block_type->view_style_handles
			);

			foreach ( $handles as $handle ) {
				$style = wp_styles()->registered[ $handle ] ?? null;

				// Only this plugin's own files: skip core's shared handles, and the few
				// `spectra/` blocks Spectra Pro registers from its own build folder.
				if ( ! $style || ! is_string( $style->src ) || 0 !== strpos( $style->src, SPECTRA_BLOCKS_URL . 'build/blocks/' ) ) {
					continue;
				}

				$this->assertSame( SPECTRA_BLOCKS_VER, $style->ver, "{$name}: {$handle} still uses a fixed version." );
				$checked[ $name ] = true;
			}
		}

		// The two blocks from the 1.0.17 report must be among those checked.
		$this->assertArrayHasKey( 'spectra/accordion-child-header', $checked );
		$this->assertArrayHasKey( 'spectra/tabs-child-tab-button', $checked );
	}

	/**
	 * A block from outside this plugin's build keeps its own version.
	 *
	 * Spectra Pro's blocks also use the `spectra-pro/` prefix but ship with
	 * Pro, so they must not take the free plugin's version.
	 *
	 * @since 1.0.17
	 */
	public function test_blocks_outside_the_plugin_build_keep_their_version() {
		$metadata = array(
			'name'    => 'spectra-pro/example',
			'version' => '2.0.0',
			'file'    => WP_PLUGIN_DIR . '/spectra-blocks-pro/build/blocks/example/block.json',
		);

		$this->assertSame( '2.0.0', BlockManager::instance()->version_block_assets( $metadata )['version'] );
	}

	/**
	 * Metadata with no file is left alone.
	 *
	 * @since 1.0.17
	 */
	public function test_metadata_without_a_file_is_unchanged() {
		$metadata = array(
			'name'    => 'spectra/example',
			'version' => '3.0.0',
		);

		$this->assertSame( $metadata, BlockManager::instance()->version_block_assets( $metadata ) );
	}
}
