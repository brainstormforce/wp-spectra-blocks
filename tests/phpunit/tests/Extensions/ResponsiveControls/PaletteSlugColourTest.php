<?php
/**
 * A palette slug on a registered colour resolves to its preset property.
 *
 * Core stores a palette pick as its SLUG and paints it with a class, so a slug
 * that reaches the generator has no class left to paint it (registration strips
 * the attribute before the wrapper is built) and emitting it as a bare word is
 * not a colour at all. The accordion's `textColor` lost its palette colour on
 * the front end this way while the editor, which keeps core's class, kept it.
 *
 * @package SpectraBlocks
 * @since   x.x.x
 */

namespace SpectraBlocks\Tests\Extensions\ResponsiveControls;

use SpectraBlocks\Extensions\ResponsiveControls\ResponsiveAttributeCSS;
use WP_UnitTestCase;

/**
 * PaletteSlugColourTest test case.
 *
 * @since x.x.x
 */
class PaletteSlugColourTest extends WP_UnitTestCase {

	/**
	 * A slug the active theme declares for a preset kind.
	 *
	 * Read from the theme rather than hardcoded: the slug only resolves when
	 * the theme declares it, and the test theme's palette is not this test's
	 * to assume.
	 *
	 * @since x.x.x
	 * @param string $kind `palette` or `gradients`.
	 * @return string The first declared slug.
	 */
	private function a_declared_slug( string $kind ): string {
		$settings = wp_get_global_settings( array( 'color', $kind ) );

		foreach ( array( 'theme', 'default', 'custom' ) as $origin ) {
			foreach ( (array) ( $settings[ $origin ] ?? array() ) as $preset ) {
				if ( is_array( $preset ) && ! empty( $preset['slug'] ) ) {
					return (string) $preset['slug'];
				}
			}
		}

		$this->markTestSkipped( "The test theme declares no {$kind}, so there is no slug to resolve." );
	}

	/**
	 * Generate the CSS one attribute emits.
	 *
	 * @since x.x.x
	 * @param string $attr  Attribute name on `spectra/accordion`.
	 * @param string $value The stored value.
	 * @return string Generated CSS, whitespace squashed.
	 */
	private function css_for( string $attr, string $value ): string {
		$css = (string) ResponsiveAttributeCSS::generate_css(
			'spectra/accordion',
			array( $attr => $value ),
			'.S',
			'.S',
			array( $attr => $value )
		);

		return (string) preg_replace( '/\s+/', '', $css );
	}

	/**
	 * A declared palette slug resolves to its preset property.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_a_palette_slug_resolves_to_its_preset_property() {
		$slug = $this->a_declared_slug( 'palette' );
		$css  = $this->css_for( 'textColor', $slug );

		$this->assertStringContainsString(
			"color:var(--wp--preset--color--{$slug})",
			$css,
			'The slug was not resolved to the preset property core defines for it.'
		);
		$this->assertStringNotContainsString(
			"color:{$slug};",
			$css,
			'The bare slug is not a colour; the browser drops the declaration.'
		);
	}

	/**
	 * Only the attributes core stores a slug in are resolved.
	 *
	 * Every other colour attribute stores a CSS value, and core's default
	 * palette declares `black` and `white`: a keyword stored on one of those
	 * must not be rewritten to the theme's preset just because the names
	 * collide.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_a_slug_on_any_other_attribute_is_left_alone() {
		$slug = $this->a_declared_slug( 'palette' );

		$this->assertStringContainsString(
			"--spectra-text-color-hover:{$slug};",
			$this->css_for( 'textColorHover', $slug ),
			'A value on an attribute core never stores a slug in was rewritten.'
		);
	}

	/**
	 * The property is named the way core names it, and the slug map follows the palette.
	 *
	 * `WP_Theme_JSON` kebab-cases a slug when it declares the preset property,
	 * so `audit2` is `--wp--preset--color--audit-2`. The second half proves the
	 * per-request slug map is forgotten when the palette changes: once the
	 * slug is gone from the palette it must stop resolving.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_the_property_is_kebab_cased_and_the_slug_map_follows_the_palette() {
		$filter = static function ( $theme_json ) {
			return $theme_json->update_with(
				array(
					'version'  => \WP_Theme_JSON::LATEST_SCHEMA,
					'settings' => array(
						'color' => array(
							'palette' => array(
								array(
									'slug'  => 'audit2',
									'name'  => 'Audit 2',
									'color' => '#123456',
								),
							),
						),
					),
				)
			);
		};

		add_filter( 'wp_theme_json_data_theme', $filter );
		wp_clean_theme_json_cache();
		ResponsiveAttributeCSS::reset_palette_slug_cache();

		$resolved = $this->css_for( 'textColor', 'audit2' );

		remove_filter( 'wp_theme_json_data_theme', $filter );
		wp_clean_theme_json_cache();
		ResponsiveAttributeCSS::reset_palette_slug_cache();

		$gone = $this->css_for( 'textColor', 'audit2' );

		$this->assertStringContainsString(
			'color:var(--wp--preset--color--audit-2)',
			$resolved,
			'The preset property is not named the way core names it: `audit2` declares `--wp--preset--color--audit-2`.'
		);
		$this->assertStringContainsString(
			'color:audit2',
			$gone,
			'The slug map outlived the palette that declared the slug.'
		);
	}

	/**
	 * Anything that is not a declared slug passes through untouched.
	 *
	 * @since x.x.x
	 * @dataProvider literal_provider
	 * @param string $value A stored value that is not a palette slug.
	 * @return void
	 */
	public function test_a_literal_value_passes_through( string $value ) {
		$this->assertStringContainsString(
			'color:' . preg_replace( '/\s+/', '', $value ),
			$this->css_for( 'textColor', $value ),
			'A value that is not a declared slug must be emitted as stored.'
		);
	}

	/**
	 * Values that look nothing like, or only like, a slug.
	 *
	 * `transparent` and `currentcolor` are slug-shaped keywords, and `red` is a
	 * slug-shaped named colour; none is a declared preset, so none may be
	 * rewritten.
	 *
	 * @since x.x.x
	 * @return array<string, array{0: string}>
	 */
	public function literal_provider(): array {
		return array(
			'hex'          => array( '#ff0000' ),
			'rgb'          => array( 'rgb(255, 0, 0)' ),
			'theme var'    => array( 'var(--ast-global-color-3)' ),
			'transparent'  => array( 'transparent' ),
			'currentcolor' => array( 'currentcolor' ),
			'unknown slug' => array( 'no-such-palette-slug' ),
		);
	}

	/**
	 * The rendered accordion paints its palette pick on the front end.
	 *
	 * End to end: the attribute is stripped from the wrapper (so core's class
	 * is gone) and the generator is the only paint left, which has to be the
	 * preset property.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_the_rendered_accordion_paints_the_palette_pick() {
		$slug = $this->a_declared_slug( 'palette' );
		$id   = 'ps' . wp_generate_password( 6, false );
		wp_styles()->add_data( 'spectra-responsive-styles', 'after', array() );

		$markup = do_blocks(
			'<!-- wp:spectra/accordion ' . wp_json_encode( array( 'textColor' => $slug, 'spectraId' => $id ) ) . ' -->'
			. '<!-- wp:spectra/accordion-child-item {"spectraId":"' . $id . 'i"} -->'
			. '<!-- wp:spectra/accordion-child-header {"spectraId":"' . $id . 'h"} /-->'
			. '<!-- /wp:spectra/accordion-child-item -->'
			. '<!-- /wp:spectra/accordion -->'
		);

		$css = (string) preg_replace(
			'/\s+/',
			'',
			implode( '', (array) ( wp_styles()->get_data( 'spectra-responsive-styles', 'after' ) ?: array() ) )
		);

		$this->assertStringContainsString( 'wp-block-spectra-accordion', $markup, 'The accordion did not render.' );
		$this->assertMatchesRegularExpression(
			'/\[data-spectra-id=\'' . $id . '\'\]\{color:var\(--wp--preset--color--' . preg_quote( $slug, '/' ) . '\)/',
			$css,
			'The rendered accordion does not paint its palette pick as the preset property.'
		);
		$this->assertStringNotContainsString(
			"color:{$slug};",
			$css,
			'The rendered accordion still emits the bare slug.'
		);
	}
}
