<?php
/**
 * Form markup keeps the attributes its scripts read when it renders inside a
 * wrapper block for an author without `unfiltered_html`.
 *
 * Container, Tabs, Slider and the other wrapper blocks pass their inner HTML
 * through `HtmlSanitizer::render()` unless the post author may post unfiltered
 * HTML. That pass dropped SureForms' `option-value`, `format-type` and
 * `default-country` input attributes, the dropdown placeholder's class and the
 * form controls' tabindex/role/ARIA state. A calculator then showed 0, the
 * phone field started on +1 and the dropdown script threw.
 *
 * @package Spectra\Tests
 * @since   x.x.x
 */

namespace SpectraBlocks\Tests\Helpers;

use SpectraBlocks\Helpers\HtmlSanitizer;
use WP_HTML_Tag_Processor;
use WP_UnitTestCase;

/**
 * HtmlSanitizerFormAttributesTest test case.
 *
 * @since x.x.x
 */
class HtmlSanitizerFormAttributesTest extends WP_UnitTestCase {

	/**
	 * Reset the global post each test may set.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function tear_down() {
		$GLOBALS['post'] = null;
		parent::tear_down();
	}

	/**
	 * Run markup through the untrusted (kses) path: no global post, no author.
	 *
	 * @param string $markup HTML.
	 * @return string Sanitized HTML.
	 */
	private function sanitize( string $markup ): string {
		$GLOBALS['post'] = null;
		return (string) HtmlSanitizer::render( $markup, null, false );
	}

	/**
	 * Read one attribute off the first tag matching a class name.
	 *
	 * @param string      $html  Rendered HTML.
	 * @param string      $tag   Tag name.
	 * @param string|null $class Class name to match, or null for the first tag.
	 * @param string      $attr  Attribute name.
	 * @return string|true|null Attribute value, true for a boolean attribute, null when absent.
	 */
	private function attr_of( string $html, string $tag, ?string $class, string $attr ) {
		$query = array( 'tag_name' => $tag );
		if ( null !== $class ) {
			$query['class_name'] = $class;
		}
		$processor = new WP_HTML_Tag_Processor( $html );
		$this->assertTrue( $processor->next_tag( $query ), "No <{$tag}> with class '{$class}' in: {$html}" );
		return $processor->get_attribute( $attr );
	}

	/**
	 * Every value an attribute takes across all tags with that name.
	 *
	 * @param string $html Rendered HTML.
	 * @param string $tag  Tag name.
	 * @param string $attr Attribute name.
	 * @return array<int, string|true|null>
	 */
	private function attr_values( string $html, string $tag, string $attr ): array {
		$values    = array();
		$processor = new WP_HTML_Tag_Processor( $html );
		while ( $processor->next_tag( array( 'tag_name' => $tag ) ) ) {
			$values[] = $processor->get_attribute( $attr );
		}
		return $values;
	}

	/**
	 * Multiple choice prices survive on radio and checkbox inputs: SureForms
	 * calculations and payment amounts read them.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_multi_choice_option_value_survives() {
		$html = $this->sanitize(
			'<div class="srfm-multi-choice-block">'
			. '<input type="radio" class="srfm-input-multi-choice-single" name="srfm-input-multi-choice-57afed1d" option-value="795" />'
			. '<input type="radio" class="srfm-input-multi-choice-single" name="srfm-input-multi-choice-57afed1d" option-value="295" />'
			. '<input type="checkbox" class="srfm-input-multi-choice-single" name="srfm-input-multi-choice-b" option-value="10.5" />'
			. '</div>'
		);

		$this->assertSame( array( '795', '295', '10.5' ), $this->attr_values( $html, 'input', 'option-value' ) );
	}

	/**
	 * The number field keeps its format and the phone field its default country.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_number_format_and_phone_default_country_survive() {
		$html = $this->sanitize(
			'<input type="text" class="srfm-input-common srfm-input-number" format-type="eu-style" />'
			. '<input type="tel" class="srfm-input-common srfm-input-phone" default-country="se" />'
		);

		$this->assertSame( 'eu-style', $this->attr_of( $html, 'input', 'srfm-input-number', 'format-type' ) );
		$this->assertSame( 'se', $this->attr_of( $html, 'input', 'srfm-input-phone', 'default-country' ) );
	}

	/**
	 * The dropdown keeps the placeholder class its script looks up, plus the
	 * select's tabindex and the dropdown option prices.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_dropdown_placeholder_class_and_select_tabindex_survive() {
		$html = $this->sanitize(
			'<select class="srfm-dropdown-common srfm-dropdown-input" tabindex="0" data-searchable="false">'
			. '<option value="" class="srfm-dropdown-placeholder" disabled selected>Select an option</option>'
			. '<option value="Premium" option-value="49">Premium</option>'
			. '</select>'
		);

		$this->assertSame( '0', $this->attr_of( $html, 'select', 'srfm-dropdown-input', 'tabindex' ) );
		$this->assertSame( 'srfm-dropdown-placeholder', $this->attr_of( $html, 'option', 'srfm-dropdown-placeholder', 'class' ) );
		$this->assertSame( array( null, '49' ), $this->attr_values( $html, 'option', 'option-value' ) );
	}

	/**
	 * Keyboard and screen-reader attributes on form controls survive: input and
	 * label tabindex/role, and the checked/required state on rating star spans.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_form_control_accessibility_attributes_survive() {
		$html = $this->sanitize(
			'<input type="text" class="srfm-input-time-picker" role="combobox" aria-expanded="false" />'
			. '<input type="range" class="srfm-input-slider" tabindex="0" />'
			. '<label class="srfm-upload-label" tabindex="0" role="button" for="upload-1">Upload</label>'
			. '<span class="srfm-icon" aria-checked="false" aria-required="true" role="radio"></span>'
		);

		$this->assertSame( 'combobox', $this->attr_of( $html, 'input', 'srfm-input-time-picker', 'role' ) );
		$this->assertSame( '0', $this->attr_of( $html, 'input', 'srfm-input-slider', 'tabindex' ) );
		$this->assertSame( '0', $this->attr_of( $html, 'label', 'srfm-upload-label', 'tabindex' ) );
		$this->assertSame( 'button', $this->attr_of( $html, 'label', 'srfm-upload-label', 'role' ) );
		$this->assertSame( 'false', $this->attr_of( $html, 'span', 'srfm-icon', 'aria-checked' ) );
		$this->assertSame( 'true', $this->attr_of( $html, 'span', 'srfm-icon', 'aria-required' ) );
	}

	/**
	 * The reported case end to end: a Container on a page whose author is an
	 * Author (no `unfiltered_html`) keeps the form attributes in its output.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_container_on_author_post_keeps_form_attributes() {
		$author = self::factory()->user->create( array( 'role' => 'author' ) );
		$this->assertFalse( user_can( $author, 'unfiltered_html' ) );

		$GLOBALS['post'] = get_post( self::factory()->post->create( array( 'post_author' => $author ) ) );

		$html = do_blocks(
			'<!-- wp:spectra/container {"variationSelected":true} -->'
			. '<!-- wp:html --><form class="srfm-form">'
			. '<input type="radio" class="srfm-input-multi-choice-single" option-value="295" />'
			. '<input type="text" class="srfm-input-number" format-type="eu-style" />'
			. '<input type="tel" class="srfm-input-phone" default-country="se" />'
			. '</form><!-- /wp:html -->'
			. '<!-- /wp:spectra/container -->'
		);

		$this->assertStringContainsString( 'wp-block-spectra-container', $html );
		$this->assertSame( '295', $this->attr_of( $html, 'input', 'srfm-input-multi-choice-single', 'option-value' ) );
		$this->assertSame( 'eu-style', $this->attr_of( $html, 'input', 'srfm-input-number', 'format-type' ) );
		$this->assertSame( 'se', $this->attr_of( $html, 'input', 'srfm-input-phone', 'default-country' ) );
	}

	/**
	 * The new attributes do not open a door for event handlers or other
	 * unlisted attributes on the same elements.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_event_handlers_and_unlisted_attributes_are_still_stripped() {
		$html = $this->sanitize(
			'<input type="radio" class="a" option-value="1" onclick="alert(1)" onfocus="alert(2)" foo-bar="x" />'
			. '<select class="b" tabindex="0" onchange="alert(3)"><option class="c" onclick="alert(4)">x</option></select>'
			. '<label class="d" role="button" onclick="alert(5)">L</label>'
			. '<span class="e" aria-checked="true" onmouseover="alert(6)"></span>'
		);

		foreach ( array( 'onclick', 'onfocus', 'onchange', 'onmouseover', 'foo-bar' ) as $attr ) {
			$this->assertStringNotContainsString( $attr, $html, "{$attr} must stay stripped" );
		}
		$this->assertSame( '1', $this->attr_of( $html, 'input', 'a', 'option-value' ) );
		$this->assertSame( 'true', $this->attr_of( $html, 'span', 'e', 'aria-checked' ) );
	}

	/**
	 * An attribute value that tries to break out of its quotes stays a value:
	 * no new attribute appears on the element.
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_quote_breakout_in_new_attributes_stays_inert() {
		// Quotes inside a single-quoted value are re-encoded, never closed early.
		$html = $this->sanitize(
			'<input type="radio" class="x" option-value=\'" onmouseover="alert(1)\' default-country=\'" autofocus onfocus="alert(2)\' />'
		);

		$processor = new WP_HTML_Tag_Processor( $html );
		$this->assertTrue( $processor->next_tag( array( 'tag_name' => 'input' ) ) );
		$this->assertNull( $processor->get_attribute( 'onmouseover' ) );
		$this->assertNull( $processor->get_attribute( 'onfocus' ) );
		$this->assertSame( '" onmouseover="alert(1)', $processor->get_attribute( 'option-value' ) );
		$this->assertSame( '" autofocus onfocus="alert(2)', $processor->get_attribute( 'default-country' ) );

		// A `>` inside a value cannot smuggle a script element out of the tag.
		// WordPress 7.1 kses ends the tag at the `>`; trunk keeps the whole value as
		// an escaped attribute. Either way the result is one inert <input>.
		$html = $this->sanitize( '<input type="text" class="y" format-type=\'"><script>alert(3)</script>\' />' );

		$tags      = array();
		$processor = new WP_HTML_Tag_Processor( $html );
		while ( $processor->next_tag() ) {
			$tags[] = $processor->get_tag();
			$this->assertSame(
				array(),
				array_diff( (array) $processor->get_attribute_names_with_prefix( '' ), array( 'type', 'class', 'format-type' ) ),
				'No attribute beyond the original ones may appear.'
			);
		}
		$this->assertSame( array( 'INPUT' ), $tags, 'Only the input element may come out: ' . $html );
		$this->assertStringNotContainsString( '<script', $html );
	}

	/**
	 * A trusted author's content is still emitted unchanged (the 1.0.15 path).
	 *
	 * @since x.x.x
	 * @return void
	 */
	public function test_trusted_author_content_is_unchanged() {
		$admin = self::factory()->user->create( array( 'role' => 'administrator' ) );
		if ( is_multisite() ) {
			grant_super_admin( $admin );
		}
		$GLOBALS['post'] = get_post( self::factory()->post->create( array( 'post_author' => $admin ) ) );

		$markup = '<input type="radio" option-value="5" data-x="1" onclick="track()" />';

		$this->assertSame( $markup, HtmlSanitizer::render( $markup, null, false ) );
	}
}
