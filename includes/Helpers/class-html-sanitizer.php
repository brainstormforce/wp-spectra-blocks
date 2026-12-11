<?php
/**
 * Utility for re-using WP Kses-based sanitization rules.
 *
 * @package Spectra\Helpers
 */

namespace SpectraBlocks\Helpers;

/**
 * Utility for re-using WP Kses-based sanitization rules.
 *
 * @since 3.0.0
 */
class HtmlSanitizer {
	/**
	 * Comprehensive list of allowed HTML tags and attributes for all block types.
	 *
	 * @since 3.0.0
	 *
	 * @return array
	 */
	private static function get_allowed_tags(): array {
		// Basic tags.
		$allowed_tags = wp_kses_allowed_html( 'post' );

		// Custom tags.
		$custom_tags = array(
			/**
			 * Video tag with comprehensive attributes.
			 */
			'video'         => array(
				'src'         => true,
				'poster'      => true,
				'preload'     => true,
				'autoplay'    => true,
				'loop'        => true,
				'muted'       => true,
				'controls'    => true,
				'width'       => true,
				'height'      => true,
				'style'       => true,
				'class'       => true,
				'playsinline' => true,
				'role'        => true,
				'aria-hidden' => true,
			),
			/**
			 * IFrame tag for embedded content like Google Maps.
			 */
			'iframe'        => array(
				'src'             => true,
				'width'           => true,
				'height'          => true,
				'style'           => true,
				'class'           => true,
				'title'           => true,
				'allowfullscreen' => true,
				'allow'           => true,
				'loading'         => true,
				'referrerpolicy'  => true,
				'frameborder'     => true,
				'scrolling'       => true,
				'sandbox'         => true,
				'name'            => true,
				'id'              => true,
			),
			/**
			 * Embed tag for embedded content like Google Maps.
			 */
			'embed'         => array(
				'src'             => true,
				'width'           => true,
				'height'          => true,
				'style'           => true,
				'class'           => true,
				'title'           => true,
				'allowfullscreen' => true,
				'loading'         => true,
				'referrerpolicy'  => true,
				'type'            => true,
			),
			/**
			 * Template tag: inert markup a script clones — WooCommerce's store
			 * notices (`<template data-wp-each--notice>`), any Interactivity API
			 * `data-wp-each` list. Stripped, the script has nothing to clone and
			 * the region renders as an empty box.
			 */
			'template'      => array(),
			/**
			 * Picture tag for responsive images (wraps <source> + <img>).
			 */
			'picture'       => array(
				'class' => true,
				'style' => true,
			),
			/**
			 * Source tag for responsive <picture> and video/audio elements.
			 */
			'source'        => array(
				'src'    => true,
				'srcset' => true,
				'type'   => true,
				'media'  => true,
				'sizes'  => true,
				'class'  => true,
			),
			'svg'           => array(
				'aria-controls'       => true,
				'aria-current'        => true,
				'aria-describedby'    => true,
				'aria-details'        => true,
				'aria-expanded'       => true,
				'aria-hidden'         => true,
				'aria-label'          => true,
				'aria-labelledby'     => true,
				'aria-live'           => true,
				'class'               => true,
				'role'                => true,
				'xmlns'               => true,
				'width'               => true,
				'height'              => true,
				'viewBox'             => true,
				'viewbox'             => true,
				'preserveAspectRatio' => true,
				'preserveaspectratio' => true,
				'fill'                => true,
				'focusable'           => true,
				'stroke'              => true,
				'stroke-width'        => true,
				'fill-rule'           => true,
				'stroke-linecap'      => true,
				'stroke-linejoin'     => true,
				'stroke-miterlimit'   => true,
				'style'               => true, // Inline styles.
			),
			'path'          => array(
				'd'               => true,
				'fill'            => true,
				'opacity'         => true,
				'stroke'          => true,
				'stroke-width'    => true,
				'stroke-linecap'  => true,
				'stroke-linejoin' => true,
				'transform'       => true,
				'style'           => true,
				'class'           => true,
			),
			'g'             => array(
				'transform' => true,
				'style'     => true,
				'class'     => true,
				'fill'      => true,
				'stroke'    => true,
			),
			'circle'        => array(
				'cx'           => true,
				'cy'           => true,
				'r'            => true,
				'fill'         => true,
				'stroke'       => true,
				'stroke-width' => true,
				'style'        => true,
				'class'        => true,
				'transform'    => true,
			),
			'rect'          => array(
				'x'            => true,
				'y'            => true,
				'width'        => true,
				'height'       => true,
				'fill'         => true,
				'stroke'       => true,
				'stroke-width' => true,
				'style'        => true,
				'class'        => true,
				'transform'    => true,
				'rx'           => true,
				'ry'           => true,
			),
			'line'          => array(
				'x1'           => true,
				'y1'           => true,
				'x2'           => true,
				'y2'           => true,
				'stroke'       => true,
				'stroke-width' => true,
				'style'        => true,
				'class'        => true,
				'transform'    => true,
			),
			'polygon'       => array(
				'points'       => true,
				'fill'         => true,
				'stroke'       => true,
				'stroke-width' => true,
				'style'        => true,
				'class'        => true,
				'transform'    => true,
			),
			'polyline'      => array(
				'points'       => true,
				'fill'         => true,
				'stroke'       => true,
				'stroke-width' => true,
				'style'        => true,
				'class'        => true,
				'transform'    => true,
			),
			'ellipse'       => array(
				'cx'           => true,
				'cy'           => true,
				'rx'           => true,
				'ry'           => true,
				'fill'         => true,
				'stroke'       => true,
				'stroke-width' => true,
				'style'        => true,
				'class'        => true,
				'transform'    => true,
			),
			'text'          => array(
				'x'           => true,
				'y'           => true,
				'fill'        => true,
				'stroke'      => true,
				'font-family' => true,
				'font-size'   => true,
				'text-anchor' => true,
				'style'       => true,
				'class'       => true,
				'transform'   => true,
			),
			'defs'          => array(
				'class' => true,
			),
			'clippath'      => array(
				'id'    => true,
				'class' => true,
			),
			'clipPath'      => array(
				'id'    => true,
				'class' => true,
			),
			'mask'          => array(
				'id'    => true,
				'class' => true,
			),
			/**
			 * Use tag with comprehensive attributes.
			 */
			'use'           => array(
				'xlink:href' => true,
				'href'       => true,
				'x'          => true,
				'y'          => true,
				'width'      => true,
				'height'     => true,
			),
			/**
			 * Symbol tag with comprehensive attributes.
			 */
			'symbol'        => array(
				'id'      => true,
				'viewBox' => true,
				'viewbox' => true,
			),
			// Note: 'polyline' with comprehensive attributes is defined earlier on line 180.

			/**
			 * Select tags with comprehensive attributes.
			 */
			'select'        => array(
				'name'                  => true,
				'id'                    => true,
				'class'                 => true,
				'multiple'              => true,
				'required'              => true,
				'disabled'              => true,
				'size'                  => true,
				'data-*'                => true,
				'style'                 => true,
				'tabindex'              => true,
				// Explicit ARIA attributes.
				'aria-activedescendant' => true,
				'aria-atomic'           => true,
				'aria-autocomplete'     => true,
				'aria-busy'             => true,
				'aria-checked'          => true,
				'aria-colcount'         => true,
				'aria-colindex'         => true,
				'aria-colspan'          => true,
				'aria-controls'         => true,
				'aria-current'          => true,
				'aria-describedby'      => true,
				'aria-details'          => true,
				'aria-disabled'         => true,
				'aria-dropeffect'       => true,
				'aria-errormessage'     => true,
				'aria-expanded'         => true,
				'aria-flowto'           => true,
				'aria-grabbed'          => true,
				'aria-haspopup'         => true,
				'aria-hidden'           => true,
				'aria-invalid'          => true,
				'aria-keyshortcuts'     => true,
				'aria-label'            => true,
				'aria-labelledby'       => true,
				'aria-level'            => true,
				'aria-live'             => true,
				'aria-modal'            => true,
				'aria-multiline'        => true,
				'aria-multiselectable'  => true,
				'aria-orientation'      => true,
				'aria-owns'             => true,
				'aria-placeholder'      => true,
				'aria-posinset'         => true,
				'aria-pressed'          => true,
				'aria-readonly'         => true,
				'aria-relevant'         => true,
				'aria-required'         => true,
				'aria-roledescription'  => true,
				'aria-rowcount'         => true,
				'aria-rowindex'         => true,
				'aria-rowspan'          => true,
				'aria-selected'         => true,
				'aria-setsize'          => true,
				'aria-sort'             => true,
				'aria-valuemax'         => true,
				'aria-valuemin'         => true,
				'aria-valuenow'         => true,
				'aria-valuetext'        => true,
			),
			// `class` lets form scripts find a placeholder option: SureForms' dropdown
			// reads `.srfm-dropdown-placeholder` and throws when it is missing.
			'option'        => array(
				'value'        => true,
				'selected'     => true,
				'disabled'     => true,
				'label'        => true,
				'class'        => true,
				'option-value' => true,
				'data-*'       => true,
			),
			'optgroup'      => array(
				'label'    => true,
				'disabled' => true,
			),

			/**
			 * Input tag with comprehensive attributes.
			 */
			'input'         => array(
				'type'                  => array( 'search', 'checkbox', 'text', 'email', 'url', 'tel', 'number', 'hidden', 'file', 'password', 'date', 'datetime-local', 'time', 'month', 'week', 'radio' ),
				'name'                  => true,
				'value'                 => true,
				'id'                    => true,
				'class'                 => true,
				'placeholder'           => true,
				'required'              => true,
				'checked'               => true,
				'data-*'                => true,
				'style'                 => true,
				'min'                   => true,
				'max'                   => true,
				'step'                  => true,
				'pattern'               => true,
				'accept'                => true,
				'autocomplete'          => true,
				'disabled'              => true,
				'readonly'              => true,
				'form'                  => true,
				'formaction'            => true,
				'formenctype'           => true,
				'formmethod'            => true,
				'formnovalidate'        => true,
				'formtarget'            => true,
				'list'                  => true,
				'maxlength'             => true,
				'minlength'             => true,
				'multiple'              => true,
				'size'                  => true,
				'src'                   => true,
				'alt'                   => true,
				'tabindex'              => true,
				'role'                  => true,
				// Plain-text settings SureForms reads from its inputs: each multiple-choice
				// option's price (calculations, payments), the number field's format and
				// the phone field's default country. Without them a form inside a wrapper
				// block calculates 0, formats numbers US-style and starts phones on +1.
				'option-value'          => true,
				'format-type'           => true,
				'default-country'       => true,
				// Explicit ARIA attributes.
				'aria-activedescendant' => true,
				'aria-atomic'           => true,
				'aria-autocomplete'     => true,
				'aria-busy'             => true,
				'aria-checked'          => true,
				'aria-colcount'         => true,
				'aria-colindex'         => true,
				'aria-colspan'          => true,
				'aria-controls'         => true,
				'aria-current'          => true,
				'aria-describedby'      => true,
				'aria-details'          => true,
				'aria-disabled'         => true,
				'aria-dropeffect'       => true,
				'aria-errormessage'     => true,
				'aria-expanded'         => true,
				'aria-flowto'           => true,
				'aria-grabbed'          => true,
				'aria-haspopup'         => true,
				'aria-hidden'           => true,
				'aria-invalid'          => true,
				'aria-keyshortcuts'     => true,
				'aria-label'            => true,
				'aria-labelledby'       => true,
				'aria-level'            => true,
				'aria-live'             => true,
				'aria-modal'            => true,
				'aria-multiline'        => true,
				'aria-multiselectable'  => true,
				'aria-orientation'      => true,
				'aria-owns'             => true,
				'aria-placeholder'      => true,
				'aria-posinset'         => true,
				'aria-pressed'          => true,
				'aria-readonly'         => true,
				'aria-relevant'         => true,
				'aria-required'         => true,
				'aria-roledescription'  => true,
				'aria-rowcount'         => true,
				'aria-rowindex'         => true,
				'aria-rowspan'          => true,
				'aria-selected'         => true,
				'aria-setsize'          => true,
				'aria-sort'             => true,
				'aria-valuemax'         => true,
				'aria-valuemin'         => true,
				'aria-valuenow'         => true,
				'aria-valuetext'        => true,
			),

			/**
			 * Form tag with comprehensive attributes.
			 */
			'form'          => array(
				'action'                => true,
				'method'                => true,
				'enctype'               => true,
				'id'                    => true,
				'class'                 => true,
				'name'                  => true,
				'target'                => true,
				'novalidate'            => true,
				'data-*'                => true,
				'style'                 => true,
				'autocomplete'          => true,
				'accept-charset'        => true,
				'form-id'               => true,
				'after-submission'      => true,
				'message-type'          => true,
				'success-url'           => true,
				'ajaxurl'               => true,
				'data-nonce'            => true,
				// Explicit ARIA attributes.
				'aria-activedescendant' => true,
				'aria-atomic'           => true,
				'aria-autocomplete'     => true,
				'aria-busy'             => true,
				'aria-checked'          => true,
				'aria-colcount'         => true,
				'aria-colindex'         => true,
				'aria-colspan'          => true,
				'aria-controls'         => true,
				'aria-current'          => true,
				'aria-describedby'      => true,
				'aria-details'          => true,
				'aria-disabled'         => true,
				'aria-dropeffect'       => true,
				'aria-errormessage'     => true,
				'aria-expanded'         => true,
				'aria-flowto'           => true,
				'aria-grabbed'          => true,
				'aria-haspopup'         => true,
				'aria-hidden'           => true,
				'aria-invalid'          => true,
				'aria-keyshortcuts'     => true,
				'aria-label'            => true,
				'aria-labelledby'       => true,
				'aria-level'            => true,
				'aria-live'             => true,
				'aria-modal'            => true,
				'aria-multiline'        => true,
				'aria-multiselectable'  => true,
				'aria-orientation'      => true,
				'aria-owns'             => true,
				'aria-placeholder'      => true,
				'aria-posinset'         => true,
				'aria-pressed'          => true,
				'aria-readonly'         => true,
				'aria-relevant'         => true,
				'aria-required'         => true,
				'aria-roledescription'  => true,
				'aria-rowcount'         => true,
				'aria-rowindex'         => true,
				'aria-rowspan'          => true,
				'aria-selected'         => true,
				'aria-setsize'          => true,
				'aria-sort'             => true,
				'aria-valuemax'         => true,
				'aria-valuemin'         => true,
				'aria-valuenow'         => true,
				'aria-valuetext'        => true,
			),

			/**
			 * Textarea tag with comprehensive attributes.
			 */
			'textarea'      => array(
				'name'                  => true,
				'id'                    => true,
				'class'                 => true,
				'placeholder'           => true,
				'required'              => true,
				'data-*'                => true,
				'style'                 => true,
				'rows'                  => true,
				'cols'                  => true,
				'maxlength'             => true,
				'minlength'             => true,
				'wrap'                  => true,
				'readonly'              => true,
				'disabled'              => true,
				'form'                  => true,
				'autocomplete'          => true,
				'spellcheck'            => true,
				'autofocus'             => true,
				'dir'                   => true,
				// Explicit ARIA attributes.
				'aria-activedescendant' => true,
				'aria-atomic'           => true,
				'aria-autocomplete'     => true,
				'aria-busy'             => true,
				'aria-checked'          => true,
				'aria-colcount'         => true,
				'aria-colindex'         => true,
				'aria-colspan'          => true,
				'aria-controls'         => true,
				'aria-current'          => true,
				'aria-describedby'      => true,
				'aria-details'          => true,
				'aria-disabled'         => true,
				'aria-dropeffect'       => true,
				'aria-errormessage'     => true,
				'aria-expanded'         => true,
				'aria-flowto'           => true,
				'aria-grabbed'          => true,
				'aria-haspopup'         => true,
				'aria-hidden'           => true,
				'aria-invalid'          => true,
				'aria-keyshortcuts'     => true,
				'aria-label'            => true,
				'aria-labelledby'       => true,
				'aria-level'            => true,
				'aria-live'             => true,
				'aria-modal'            => true,
				'aria-multiline'        => true,
				'aria-multiselectable'  => true,
				'aria-orientation'      => true,
				'aria-owns'             => true,
				'aria-placeholder'      => true,
				'aria-posinset'         => true,
				'aria-pressed'          => true,
				'aria-readonly'         => true,
				'aria-relevant'         => true,
				'aria-required'         => true,
				'aria-roledescription'  => true,
				'aria-rowcount'         => true,
				'aria-rowindex'         => true,
				'aria-rowspan'          => true,
				'aria-selected'         => true,
				'aria-setsize'          => true,
				'aria-sort'             => true,
				'aria-valuemax'         => true,
				'aria-valuemin'         => true,
				'aria-valuenow'         => true,
				'aria-valuetext'        => true,
			),

			/**
			 * Button tag with comprehensive attributes.
			 */
			'button'        => array_merge(
				$allowed_tags['button'] ?? array(),
				array(
					'form'                  => true,
					'formaction'            => true,
					'formenctype'           => true,
					'formmethod'            => true,
					'formnovalidate'        => true,
					'formtarget'            => true,
					'autofocus'             => true,
					'recaptcha-type'        => true,
					'data-sitekey'          => true,
					'data-callback'         => true,
					'data-error-callback'   => true,
					'data-size'             => true,
					// Explicit ARIA attributes.
					'aria-activedescendant' => true,
					'aria-atomic'           => true,
					'aria-autocomplete'     => true,
					'aria-busy'             => true,
					'aria-checked'          => true,
					'aria-colcount'         => true,
					'aria-colindex'         => true,
					'aria-colspan'          => true,
					'aria-controls'         => true,
					'aria-current'          => true,
					'aria-describedby'      => true,
					'aria-details'          => true,
					'aria-disabled'         => true,
					'aria-dropeffect'       => true,
					'aria-errormessage'     => true,
					'aria-expanded'         => true,
					'aria-flowto'           => true,
					'aria-grabbed'          => true,
					'aria-haspopup'         => true,
					'aria-hidden'           => true,
					'aria-invalid'          => true,
					'aria-keyshortcuts'     => true,
					'aria-label'            => true,
					'aria-labelledby'       => true,
					'aria-level'            => true,
					'aria-live'             => true,
					'aria-modal'            => true,
					'aria-multiline'        => true,
					'aria-multiselectable'  => true,
					'aria-orientation'      => true,
					'aria-owns'             => true,
					'aria-placeholder'      => true,
					'aria-posinset'         => true,
					'aria-pressed'          => true,
					'aria-readonly'         => true,
					'aria-relevant'         => true,
					'aria-required'         => true,
					'aria-roledescription'  => true,
					'aria-rowcount'         => true,
					'aria-rowindex'         => true,
					'aria-rowspan'          => true,
					'aria-selected'         => true,
					'aria-setsize'          => true,
					'aria-sort'             => true,
					'aria-valuemax'         => true,
					'aria-valuemin'         => true,
					'aria-valuenow'         => true,
					'aria-valuetext'        => true,
				)
			),

			/**
			 * Extending divs to allow for required accessibility attributes.
			 */
			'div'           => array_merge(
				$allowed_tags['div'] ?? array(),
				array(
					'focusable'             => true,
					'hidden'                => true,
					'tabindex'              => true,
					'class'                 => true,
					'id'                    => true,
					'style'                 => true,
					'data-*'                => true,
					'form-id'               => true,
					'after-submission'      => true,
					'message-type'          => true,
					'success-url'           => true,
					'ajaxurl'               => true,
					'data-nonce'            => true,
					'data-callback'         => true,
					'data-error-callback'   => true,
					'data-theme'            => true,
					'data-sitekey'          => true,
					'recaptcha-type'        => true,
					// Explicit ARIA attributes.
					'aria-activedescendant' => true,
					'aria-atomic'           => true,
					'aria-autocomplete'     => true,
					'aria-busy'             => true,
					'aria-checked'          => true,
					'aria-colcount'         => true,
					'aria-colindex'         => true,
					'aria-colspan'          => true,
					'aria-controls'         => true,
					'aria-current'          => true,
					'aria-describedby'      => true,
					'aria-details'          => true,
					'aria-disabled'         => true,
					'aria-dropeffect'       => true,
					'aria-errormessage'     => true,
					'aria-expanded'         => true,
					'aria-flowto'           => true,
					'aria-grabbed'          => true,
					'aria-haspopup'         => true,
					'aria-hidden'           => true,
					'aria-invalid'          => true,
					'aria-keyshortcuts'     => true,
					'aria-label'            => true,
					'aria-labelledby'       => true,
					'aria-level'            => true,
					'aria-live'             => true,
					'aria-modal'            => true,
					'aria-multiline'        => true,
					'aria-multiselectable'  => true,
					'aria-orientation'      => true,
					'aria-owns'             => true,
					'aria-placeholder'      => true,
					'aria-posinset'         => true,
					'aria-pressed'          => true,
					'aria-readonly'         => true,
					'aria-relevant'         => true,
					'aria-required'         => true,
					'aria-roledescription'  => true,
					'aria-rowcount'         => true,
					'aria-rowindex'         => true,
					'aria-rowspan'          => true,
					'aria-selected'         => true,
					'aria-setsize'          => true,
					'aria-sort'             => true,
					'aria-valuemax'         => true,
					'aria-valuemin'         => true,
					'aria-valuenow'         => true,
					'aria-valuetext'        => true,
				)
			),

			/**
			 * Label tag with comprehensive attributes.
			 */
			'label'         => array(
				'for'                   => true,
				'id'                    => true,
				'class'                 => true,
				'data-*'                => true,
				'style'                 => true,
				'form'                  => true,
				'tabindex'              => true,
				'role'                  => true,
				// Explicit ARIA attributes.
				'aria-activedescendant' => true,
				'aria-atomic'           => true,
				'aria-autocomplete'     => true,
				'aria-busy'             => true,
				'aria-checked'          => true,
				'aria-colcount'         => true,
				'aria-colindex'         => true,
				'aria-colspan'          => true,
				'aria-controls'         => true,
				'aria-current'          => true,
				'aria-describedby'      => true,
				'aria-details'          => true,
				'aria-disabled'         => true,
				'aria-dropeffect'       => true,
				'aria-errormessage'     => true,
				'aria-expanded'         => true,
				'aria-flowto'           => true,
				'aria-grabbed'          => true,
				'aria-haspopup'         => true,
				'aria-hidden'           => true,
				'aria-invalid'          => true,
				'aria-keyshortcuts'     => true,
				'aria-label'            => true,
				'aria-labelledby'       => true,
				'aria-level'            => true,
				'aria-live'             => true,
				'aria-modal'            => true,
				'aria-multiline'        => true,
				'aria-multiselectable'  => true,
				'aria-orientation'      => true,
				'aria-owns'             => true,
				'aria-placeholder'      => true,
				'aria-posinset'         => true,
				'aria-pressed'          => true,
				'aria-readonly'         => true,
				'aria-relevant'         => true,
				'aria-required'         => true,
				'aria-roledescription'  => true,
				'aria-rowcount'         => true,
				'aria-rowindex'         => true,
				'aria-rowspan'          => true,
				'aria-selected'         => true,
				'aria-setsize'          => true,
				'aria-sort'             => true,
				'aria-valuemax'         => true,
				'aria-valuemin'         => true,
				'aria-valuenow'         => true,
				'aria-valuetext'        => true,
			),

			/**
			 * Canvas tag with comprehensive attributes.
			 */
			'canvas'        => array(
				'id'                    => true,
				'class'                 => true,
				'style'                 => true,
				'width'                 => true,
				'height'                => true,
				'data-*'                => true,
				// Explicit ARIA attributes.
				'aria-activedescendant' => true,
			),
			/**
			 * Script tag — allows external scripts (src) for third-party embeds
			 * (Twitter, Instagram, etc.) and JSON-LD structured data. Inline scripts
			 * without src are restricted to JSON-LD by strip_disallowed_scripts().
			 */
			'script'        => array(
				'type'           => true,
				'src'            => true,
				'async'          => true,
				'defer'          => true,
				'crossorigin'    => true,
				'integrity'      => true,
				'nomodule'       => true,
				'referrerpolicy' => true,
				'id'             => true,
				'class'          => true,
				'charset'        => true,
				'data-*'         => true,
			),

			/**
			 * Style tag for structured data (text/css only).
			 */
			'style'         => array(
				'type' => array( 'text/css' ),
			),

			/**
			 * Custom element: presto-player for video player plugin.
			 */
			'presto-player' => array(
				'id'                => true,
				'class'             => true,
				'style'             => true,
				'preset'            => true,
				'branding'          => true,
				'chapters'          => true,
				'overlays'          => true,
				'tracks'            => true,
				'block-attributes'  => true,
				'analytics'         => true,
				'automations'       => true,
				'provider'          => true,
				'src'               => true,
				'media-title'       => true,
				'css'               => true,
				'skin'              => true,
				'icon-url'          => true,
				'preload'           => true,
				'poster'            => true,
				'youtube'           => true,
				'provider-video-id' => true,
				'video-id'          => true,
				'playsinline'       => true,
				'data-*'            => true,
			),
		);

		$svg_tags = self::get_svg_allowed_tags();
		$merged   = array_merge( $allowed_tags, $custom_tags, $svg_tags );

		// get_svg_allowed_tags() includes 'a' with SVG-only attrs (href, xlink:href, …)
		// but not HTML link attrs (target, rel, rev, name, download). array_merge with
		// string keys keeps the LAST value, so the SVG 'a' entry overwrites the HTML
		// one from wp_kses_allowed_html('post'), silently stripping target/rel from
		// every rendered anchor. Re-merge here with html 'a' winning for shared keys.
		if ( isset( $allowed_tags['a'] ) ) {
			$merged['a'] = array_merge( $svg_tags['a'] ?? array(), $allowed_tags['a'] );
		}

		// WordPress core's post `img` allowlist carries no `srcset`/`sizes`, so
		// kses strips them and a responsive image inside a wrapper block falls back
		// to the low-resolution `src` and renders blurry. Restore the responsive
		// attributes every content image relies on ( #890 ).
		if ( isset( $merged['img'] ) && is_array( $merged['img'] ) ) {
			$merged['img']['srcset']   = true;
			$merged['img']['sizes']    = true;
			$merged['img']['decoding'] = true;
		}

		// Core's `span` allows only a few ARIA attributes. Icon-based form controls
		// (SureForms rating stars) carry their checked/required state on a span, so
		// keep those two as well.
		if ( isset( $merged['span'] ) && is_array( $merged['span'] ) ) {
			$merged['span']['aria-checked']  = true;
			$merged['span']['aria-required'] = true;
		}

		// Custom tags do not inherit kses' global attributes, so a `<picture>` /
		// `<source>` / `<template>` loses its `id`, `data-*`, `role` and `aria-*` — breaking
		// anchor/jump links, lazy-load hooks and accessibility. Grant them the same
		// global set every standard element carries.
		$global_attributes = self::global_attributes();
		foreach ( array( 'picture', 'source', 'template' ) as $tag ) {
			if ( isset( $merged[ $tag ] ) && is_array( $merged[ $tag ] ) ) {
				$merged[ $tag ] = array_merge( $merged[ $tag ], $global_attributes );
			}
		}

		return $merged;
	}

	/**
	 * The global HTML attributes every element may carry.
	 *
	 * WordPress adds these to the standard tags in `wp_kses_allowed_html()`, but
	 * tags this class defines itself do not get them, so they are shared here.
	 *
	 * @since 1.0.7
	 *
	 * @return array<string, bool> Attribute name => allowed.
	 */
	private static function global_attributes(): array {
		return array(
			'id'                    => true,
			'class'                 => true,
			'style'                 => true,
			'title'                 => true,
			'role'                  => true,
			'lang'                  => true,
			'dir'                   => true,
			'hidden'                => true,
			'data-*'                => true,
			// ARIA states and properties.
			'aria-activedescendant' => true,
			'aria-atomic'           => true,
			'aria-autocomplete'     => true,
			'aria-busy'             => true,
			'aria-checked'          => true,
			'aria-controls'         => true,
			'aria-current'          => true,
			'aria-describedby'      => true,
			'aria-details'          => true,
			'aria-disabled'         => true,
			'aria-expanded'         => true,
			'aria-haspopup'         => true,
			'aria-hidden'           => true,
			'aria-invalid'          => true,
			'aria-keyshortcuts'     => true,
			'aria-label'            => true,
			'aria-labelledby'       => true,
			'aria-level'            => true,
			'aria-live'             => true,
			'aria-modal'            => true,
			'aria-orientation'      => true,
			'aria-owns'             => true,
			'aria-placeholder'      => true,
			'aria-posinset'         => true,
			'aria-pressed'          => true,
			'aria-readonly'         => true,
			'aria-relevant'         => true,
			'aria-required'         => true,
			'aria-roledescription'  => true,
			'aria-selected'         => true,
			'aria-setsize'          => true,
			'aria-sort'             => true,
			'aria-valuemax'         => true,
			'aria-valuemin'         => true,
			'aria-valuenow'         => true,
			'aria-valuetext'        => true,
		);
	}

	/**
	 * Neutralise script-bearing URL schemes inside every `srcset` attribute.
	 *
	 * WordPress' kses leaves `srcset` unfiltered and cannot safely filter it — a
	 * srcset is a comma-separated list of `URL descriptor` candidates, and running
	 * a single-URL protocol check over the whole value corrupts it. This walks each
	 * `srcset` value and rewrites only a `javascript:` / `vbscript:` /
	 * `livescript:` / `mocha:` scheme that starts a candidate (at the value start
	 * or after a comma) to a harmless `blocked:`. Every `http`/`https`/relative/
	 * `data:` candidate, its descriptor, and the commas are left untouched.
	 *
	 * @since 1.0.7
	 *
	 * @param string $html Sanitised HTML.
	 * @return string HTML with dangerous srcset schemes neutralised.
	 */
	private static function neutralize_srcset_schemes( string $html ): string {
		if ( false === stripos( $html, 'srcset' ) ) {
			return $html;
		}

		$neutralised = preg_replace_callback(
			'/\ssrcset\s*=\s*(["\'])(.*?)\1/is',
			static function ( array $matches ): string {
				$value = preg_replace(
					'/(^|[\s,])\s*(?:javascript|vbscript|livescript|mocha)\s*:/i',
					'${1}blocked:',
					$matches[2]
				) ?? $matches[2];

				return ' srcset=' . $matches[1] . $value . $matches[1];
			},
			$html
		);

		return $neutralised ?? $html;
	}

	/**
	 * Extend allowed CSS properties for style attributes.
	 *
	 * @since 3.0.0
	 *
	 * @return void
	 */
	private static function allow_svg_css_properties(): void {
		// Add filter to extend safe CSS properties for SVG elements.
		add_filter( 'safe_style_css', array( __CLASS__, 'extend_safe_style_css' ) );

		// Add filter to allow CSS transform functions in style attributes.
		add_filter( 'safecss_filter_attr_allow_css', array( __CLASS__, 'allow_css_transform_functions' ), 10, 2 );
	}

	/**
	 * Extend safe CSS properties for style attributes.
	 *
	 * @since 3.0.0
	 *
	 * @param array $properties Existing safe CSS properties.
	 * @return array Extended safe CSS properties.
	 */
	public static function extend_safe_style_css( $properties ) {
		// Define additional CSS properties we want to allow for SVG elements and CSS variables.
		$new_properties = array(
			'fill',
			'fill-rule',
			'fill-opacity',
			'stroke',
			'stroke-width',
			'stroke-linecap',
			'stroke-linejoin',
			'stroke-miterlimit',
			'stroke-dasharray',
			'stroke-dashoffset',
			'stroke-opacity',
			'clip-rule',
			'clip-path',
			'transform',
			'transform-origin',
			'display',
			'visibility',
			'position',
			'box-shadow',
			'--*',  // Allow all CSS custom properties (variables).
		);

		// Merge with existing allowed properties.
		return array_merge( $properties, $new_properties );
	}

	/**
	 * Allows CSS transform properties with functions and CSS variables.
	 *
	 * This filter allows 'transform' properties with functions (e.g. 'transform: rotate(45deg)')
	 * and CSS variables with modern syntax in style attributes.
	 *
	 * @since 3.0.0
	 *
	 * @param bool   $allow_css Whether to allow the CSS property.
	 * @param string $css_test_string CSS property to test.
	 * @return bool Whether to allow the CSS property.
	 */
	public static function allow_css_transform_functions( $allow_css, $css_test_string ) {
		// Specifically allow transform properties with functions.
		if ( false !== strpos( $css_test_string, 'transform:' ) ) {
			return true;
		}

		// Allow CSS custom properties (variables).
		if ( 0 === strpos( trim( $css_test_string ), '--' ) ) {
			return true;
		}

		// Allow HSL color functions with modern syntax.
		if ( false !== strpos( $css_test_string, 'hsl(' ) ) {
			return true;
		}

		return $allow_css;
	}


	/**
	 * Swaps `data:image/*` sources for inert https placeholders.
	 *
	 * `wp_kses()` runs every URL attribute through `wp_kses_bad_protocol()`,
	 * and a disallowed scheme is not blanked — it is REMOVED, leaving the rest
	 * of the value behind. So `src="data:image/svg+xml,…"` comes back as
	 * `src="image/svg+xml,…"`, which the browser then resolves as a relative
	 * path and 404s. The image is not merely unstyled, it is broken, and the
	 * markup that produced it was valid.
	 *
	 * Adding `data` to `kses_allowed_protocols` would fix the symptom and open
	 * the `href` vector at the same time. Shielding the value instead keeps the
	 * scheme restriction everywhere it matters — the same technique this method
	 * already uses for SureForms' `<style>` block.
	 *
	 * Three constraints keep the shield to contexts a browser treats as an
	 * image, where SVG is rendered but its script never runs:
	 *
	 * - Media tags only (`img`/`video`/`source`). `iframe`, `embed` and
	 *   `object` are allowlisted in this same file and DO execute script in
	 *   `data:image/svg+xml`, so they must keep getting the scheme stripped.
	 * - The `src`/`poster` attributes only, never `href` —
	 *   `data:text/html;base64,…` in a link is the live XSS vector that keeps
	 *   `data` out of `wp_allowed_protocols()`.
	 * - The `data:image/` mediatype only, so `data:text/html` is still stripped
	 *   even inside a `src`.
	 *
	 * @since 1.0.5
	 *
	 * @param string               $content HTML about to be sanitized.
	 * @param array<string,string> $store   Filled with placeholder => original value.
	 * @return string Content with data: image sources replaced by placeholders.
	 */
	private static function shield_data_uris( string $content, array &$store ): string {
		// stripos, not strpos: both patterns below are /i, and a scheme and
		// mediatype are case-insensitive, so `DATA:image/` is a valid data URI.
		// A case-sensitive guard would make the fix depend on whether some
		// unrelated image elsewhere in the same string happened to be lowercase.
		if ( false === stripos( $content, 'data:image/' ) ) {
			return $content;
		}

		// Unguessable per call: a deterministic placeholder could be written
		// verbatim into an `href` by the content itself and would then be
		// restored to a `data:` URI, bypassing the href exclusion above.
		// random_bytes() rather than wp_generate_password(): the latter is a
		// pluggable running through the `random_password` filter, so a plugin
		// could pin it to a constant (reopening the forgery) or return bytes
		// that do not survive kses (leaking the placeholder into the page).
		$salt = bin2hex( random_bytes( 8 ) );

		// Match whole media tags first — the attribute pattern alone is
		// tag-agnostic and would also shield `<iframe src>`/`<embed src>`.
		// The atomic group is quote-aware so an unencoded `>` inside a data
		// URI cannot end the tag early.
		return preg_replace_callback(
			'#<(?:img|video|source)\b(?>[^>"\']+|"[^"]*"|\'[^\']*\')*>#i',
			static function ( $tag ) use ( &$store, $salt ) {
				return preg_replace_callback(
					// `<` and `>` are excluded from the value as well as quotes:
					// the restore re-emits these bytes verbatim, and kses would
					// otherwise have entity-encoded them. Costs only inline SVG
					// data URIs left un-percent-encoded, which almost always
					// carry quotes and are excluded on that count already.
					'#\s(src|poster)\s*=\s*(["\'])(data:image/[^"\'<>]*)\2#i',
					static function ( $matches ) use ( &$store, $salt ) {
						// A syntactically ordinary https URL: kses passes it through
						// untouched, so the placeholder is still there to swap back.
						$key           = 'https://spectra-data-uri.invalid/' . $salt . '/' . count( $store ) . '/';
						$store[ $key ] = $matches[3];
						return ' ' . $matches[1] . '=' . $matches[2] . $key . $matches[2];
					},
					$tag[0]
					// On PCRE failure keep the tag as-is: worst case the scheme
					// is stripped, which is today's behaviour.
				) ?? $tag[0];
			},
			$content
		) ?? $content;
	}

	/**
	 * Reads a named attribute off a `<script>` opening tag's attribute string.
	 *
	 * The raw attribute string is parsed with the core HTML tag processor rather
	 * than a regex: an attribute *value* can itself contain `src=` or
	 * `type=application/ld+json`, and no boundary-anchored pattern can tell that
	 * apart from a real attribute without tracking quote state — parsing does.
	 * The tag is rebuilt closed because `<script>` is a raw-text element the
	 * processor will not resolve while it is left open.
	 *
	 * @since 1.0.7
	 *
	 * @param string $attrs The raw attribute string from the opening tag.
	 * @param string $name  The attribute name to read.
	 * @return string|true|null String value, true for a valueless boolean
	 *                          attribute, or null when the attribute is absent.
	 */
	private static function script_attribute( string $attrs, string $name ) {
		$processor = new \WP_HTML_Tag_Processor( '<script' . $attrs . '></script>' );
		if ( ! $processor->next_tag( array( 'tag_name' => 'SCRIPT' ) ) ) {
			return null;
		}
		return $processor->get_attribute( $name );
	}

	/**
	 * Tells whether a `<script>` opening tag's attributes mark it as JSON-LD.
	 *
	 * @since 1.0.5
	 *
	 * @param string $attrs The raw attribute string from the opening tag.
	 * @return bool True when `type` is `application/ld+json`.
	 */
	private static function is_json_ld_script( string $attrs ): bool {
		$type = self::script_attribute( $attrs, 'type' );
		return is_string( $type ) && 'application/ld+json' === strtolower( trim( $type ) );
	}

	/**
	 * Tells whether a `<script>` opening tag loads an external resource via src.
	 *
	 * External scripts (src=) are legitimate for third-party embeds (Twitter,
	 * Instagram, Spotify widgets, etc.) — they load from a remote URL and have
	 * no inline execution vector. Inline scripts without src are the risky case
	 * and are restricted to JSON-LD by strip_disallowed_scripts().
	 *
	 * @since 1.0.7
	 *
	 * @param string $attrs The raw attribute string from the opening tag.
	 * @return bool True when a non-empty `src` attribute is present.
	 */
	private static function is_external_script( string $attrs ): bool {
		// A valueless or empty `src` loads nothing, so it is not an embed.
		$src = self::script_attribute( $attrs, 'src' );
		return is_string( $src ) && '' !== trim( $src );
	}

	/**
	 * Tells whether the author of the content being rendered may post unfiltered
	 * HTML — WordPress' own trust boundary for inline `<script>`.
	 *
	 * When a user WITHOUT `unfiltered_html` saves a post, core runs the whole
	 * content through `wp_kses_post()` (`wp_filter_post_kses`), so the inline
	 * script is already gone before this class ever sees it. An inline `<script>`
	 * that survives to render time was therefore authored by a trusted user — one
	 * who could place the identical script in a bare Custom HTML block outside any
	 * wrapper. Re-stripping it inside a Spectra wrapper only breaks that trusted
	 * user's embedded forms/widgets (Fluent Forms, Gravity Forms, CF7, … and their
	 * per-instance AJAX config scripts) without adding any protection core has not
	 * already applied.
	 *
	 * The capability is resolved against the POST AUTHOR, not the viewer: at
	 * front-end render the current user is whoever is browsing (usually nobody),
	 * while the trust that matters belongs to whoever wrote the markup. Falls back
	 * to `false` — today's strict behaviour — when there is no identifiable post
	 * author (a template part or widget rendered outside the loop), so unknown
	 * provenance stays untrusted.
	 *
	 * @since 1.0.15
	 *
	 * @return bool True when the current post's author may post unfiltered HTML.
	 */
	private static function content_author_trusts_html(): bool {
		$post = get_post();
		if ( $post instanceof \WP_Post && $post->post_author ) {
			return user_can( (int) $post->post_author, 'unfiltered_html' );
		}
		return false;
	}

	/**
	 * Drops inline `<script>` elements that are not JSON-LD.
	 *
	 * External scripts (with `src`) are passed through — they load from a
	 * remote URL and power legitimate third-party embeds (Twitter, Instagram,
	 * Spotify, etc.). Inline scripts without `src` are restricted to JSON-LD
	 * structured data; all others are stripped.
	 *
	 * Runs BEFORE the data: URI restore: at that point every shielded value is
	 * an inert https placeholder, so any `<script>` still present is a real
	 * element rather than bytes inside an attribute value that this regex could
	 * corrupt.
	 *
	 * @since 1.0.5
	 *
	 * @param string $html Kses-sanitized HTML.
	 * @return string HTML with non-JSON-LD inline script elements removed.
	 */
	private static function strip_disallowed_scripts( string $html ): string {
		if ( false === stripos( $html, '<script' ) ) {
			return $html;
		}

		// Paired form first, so the payload does not survive as text content.
		$html = preg_replace_callback(
			'#<script\b([^>]*)>.*?</script\s*>#is',
			static function ( $matches ) {
				// External scripts (src=) are always allowed — third-party embeds.
				if ( self::is_external_script( $matches[1] ) ) {
					return $matches[0];
				}
				return self::is_json_ld_script( $matches[1] ) ? $matches[0] : '';
			},
			$html
			// On PCRE failure keep the input: the orphan pass below still runs.
		) ?? $html;

		// An UNCLOSED `<script>` is the leftover that matters — a browser treats
		// the remainder of the document as its body — so drop the opening tag
		// too. A stray `</script>` needs no handling; alone it is inert.
		return preg_replace_callback(
			'#<script\b([^>]*)>#i',
			static function ( $matches ) {
				if ( self::is_external_script( $matches[1] ) ) {
					return $matches[0];
				}
				return self::is_json_ld_script( $matches[1] ) ? $matches[0] : '';
			},
			$html
		) ?? $html;
	}

	/**
	 * Sanitizes and outputs or returns HTML content.
	 *
	 * When $echo is true, outputs the sanitized HTML directly. When false, returns the sanitized string.
	 * If `$echo_output` is true, the sanitized content is echoed directly.
	 * Otherwise, it is returned as a string.
	 *
	 * @since 3.0.0
	 *
	 * @param string     $content      HTML content to sanitize.
	 * @param array|null $allowed_tags Optional. Custom allowed tags. Default null (uses default allowed tags).
	 * @param bool       $should_echo Optional. Whether to echo the sanitized content. Default true.
	 * @return string|void Sanitized HTML string if not echoed, otherwise nothing.
	 */
	public static function render( string $content, ?array $allowed_tags = null, bool $should_echo = true ) {
		// A trusted author — one WordPress itself lets post unfiltered HTML — has
		// their post content stored verbatim (core skips its save-time
		// wp_kses_post for them), and a core Group/Columns wrapper emits that
		// content without a second sanitising pass. Dynamic child blocks such as a
		// Gravity Forms or Fluent Forms embed likewise render trusted,
		// plugin-generated markup. Running this extra render-time kses over that
		// content only corrupts it — HTML-escaping inline <script> bodies
		// (`>= 0` becomes `&gt;= 0`, a SyntaxError), dropping `on*` handlers and
		// rewriting `about:blank` to `blank` — which breaks the very forms and
		// widgets the markup implements. Match core: when the content's author is
		// trusted, emit the already-rendered inner content unchanged. Untrusted
		// authors keep the full sanitiser below ({@see content_author_trusts_html}).
		if ( self::content_author_trusts_html() ) {
			if ( $should_echo ) {
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered inner-block output of a post whose author holds unfiltered_html; WordPress core emits this same content verbatim.
				echo $content;
				return;
			}
			return $content;
		}

		// Use default full list if no custom tags provided.
		$allowed_tags = $allowed_tags ?? self::get_allowed_tags();

		// Special handling for SureForms CSS variables.
		if ( strpos( $content, 'srfm-form-container' ) !== false && strpos( $content, '<style>' ) !== false ) {
			// Extract style tag content.
			preg_match( '/<style>(.*?)<\/style>/s', $content, $style_matches );
			if ( ! empty( $style_matches[1] ) ) {
				$style_content = $style_matches[1];
				// Replace the style tag in content with a placeholder.
				$content = str_replace( $style_matches[0], '<!--STYLE_PLACEHOLDER-->', $content );
			}
		}

		// Shield data: image sources — kses would strip the scheme and leave a
		// broken relative URL behind ({@see shield_data_uris}).
		$data_uris = array();
		$content   = self::shield_data_uris( $content, $data_uris );

		// Temporarily allow SVG CSS properties during processing.
		self::allow_svg_css_properties();
		$sanitized = wp_kses( $content, $allowed_tags );

		// Enforce the allowlist's "JSON-LD only" intent for `script`, which kses
		// itself cannot express ({@see strip_disallowed_scripts}).
		$sanitized = self::strip_disallowed_scripts( $sanitized );

		// kses does not protocol-check `srcset` (it is not a URI attribute), and it
		// cannot: `kses_bad_protocol()` splits on the first colon, so it corrupts a
		// multi-candidate value (dropping the first URL, or leaving a later
		// `javascript:` untouched) and strips `data:` images. Neutralise only the
		// script-bearing schemes per attribute, leaving every http/https/relative/
		// data: candidate — and the comma-separated structure — intact
		// ({@see neutralize_srcset_schemes}).
		$sanitized = self::neutralize_srcset_schemes( $sanitized );

		// Restore them verbatim: the same bytes that were removed, so the value
		// is no less escaped than it arrived. strtr() replaces in a single pass,
		// so a placeholder can never be substituted into already-restored text;
		// it also no-ops on an empty array.
		$sanitized = strtr( $sanitized, $data_uris );

		// Clean up by removing our filters.
		remove_all_filters( 'safe_style_css' );
		remove_all_filters( 'safecss_filter_attr_allow_css' );

		// Restore style tag if it was extracted.
		if ( isset( $style_content ) && strpos( $sanitized, '<!--STYLE_PLACEHOLDER-->' ) !== false ) {
			$style_content = wp_strip_all_tags( $style_content );
			// Keep gbs-base's sanitiser (allows legitimate `url()` such as
			// background images while neutralising `url(javascript:` and the
			// expression/behavior/vbscript/mocha/livescript vectors), and adopt
			// dev's null-coalesce so preg_replace() never yields null.
			$style_content = preg_replace( '/\/\*.*?\*\//s', '', $style_content ) ?? '';
			$style_content = preg_replace( '/\\\\[0-9a-fA-F]{1,6}\s?/', '', $style_content ) ?? '';
			$style_content = preg_replace( '/(expression|behavior|vbscript|mocha|livescript)/i', '', $style_content ) ?? '';
			$style_content = preg_replace( '/url\s*\(\s*([\'"]?\s*)javascript\s*:/i', 'url(${1}blocked:', $style_content ) ?? '';
			$sanitized     = str_replace( '<!--STYLE_PLACEHOLDER-->', '<style>' . $style_content . '</style>', $sanitized );
		}

		if ( $should_echo ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaping not required because it's already sanitized using wp_kses.
			echo $sanitized;
			return;
		}

		return $sanitized;
	}

	/**
	 * Case-sensitive camelCase SVG attribute names — SSOT for BOTH the
	 * allowlist (folded in lowercased, since wp_kses matches and emits
	 * attribute names in lowercase) and the post-sanitize restore in
	 * restore_svg_camelcase_attrs(). One list, two consumers — no drift.
	 *
	 * @var string[]
	 */
	private const SVG_CAMEL_ATTRS = array(
		'viewBox',
		'preserveAspectRatio',
		'gradientUnits',
		'gradientTransform',
		'spreadMethod',
		'patternUnits',
		'patternContentUnits',
		'patternTransform',
		'clipPathUnits',
		'maskUnits',
		'maskContentUnits',
		'markerWidth',
		'markerHeight',
		'markerUnits',
		'refX',
		'refY',
		'filterUnits',
		'primitiveUnits',
		'stdDeviation',
		'edgeMode',
		'xChannelSelector',
		'yChannelSelector',
		'baseFrequency',
		'numOctaves',
		'stitchTiles',
		'tableValues',
		'kernelMatrix',
		'kernelUnitLength',
		'targetX',
		'targetY',
		'surfaceScale',
		'specularConstant',
		'specularExponent',
		'diffuseConstant',
		'pointsAtX',
		'pointsAtY',
		'pointsAtZ',
		'limitingConeAngle',
		'attributeName',
		'attributeType',
		'repeatCount',
		'repeatDur',
		'calcMode',
		'keyTimes',
		'keySplines',
		'keyPoints',
		'startOffset',
	);

	/**
	 * Get the allowed SVG tags and attributes for wp_kses().
	 *
	 * @since 1.0.0
	 *
	 * @return array Allowed SVG tags with their attributes.
	 */
	public static function get_svg_allowed_tags(): array {
		// Built once per request: deterministic, no filter hook.
		static $allowed = null;
		if ( null !== $allowed ) {
			return $allowed;
		}

		// Complete safe SVG presentation surface. Security is NOT enforced by
		// limiting this set — it is enforced by the execution-vector denylist in
		// sanitize_svg() (script/foreignObject excluded here; on*, unsafe href
		// schemes and dangerous CSS stripped there). So any non-scripting vector
		// graphic — gradients, filters, masks, patterns, markers, declarative
		// animation — survives intact. Keys are lowercase: wp_kses lowercases
		// element names for the lookup but preserves their case in output, so
		// camelCase elements (linearGradient, feGaussianBlur) render valid.
		$elements = array(
			// Structure / containers.
			'svg',
			'g',
			'defs',
			'symbol',
			'use',
			'switch',
			'a',
			'image',
			'title',
			'desc',
			'metadata',
			'style',
			// Shapes.
			'path',
			'rect',
			'circle',
			'ellipse',
			'line',
			'polyline',
			'polygon',
			// Text.
			'text',
			'tspan',
			'textpath',
			// Paint servers.
			'lineargradient',
			'radialgradient',
			'stop',
			'pattern',
			// Clipping / masking / markers.
			'clippath',
			'mask',
			'marker',
			// Filter primitives.
			'filter',
			'feblend',
			'fecolormatrix',
			'fecomponenttransfer',
			'fecomposite',
			'feconvolvematrix',
			'fediffuselighting',
			'fedisplacementmap',
			'fedistantlight',
			'fedropshadow',
			'feflood',
			'fefunca',
			'fefuncb',
			'fefuncg',
			'fefuncr',
			'fegaussianblur',
			'feimage',
			'femerge',
			'femergenode',
			'femorphology',
			'feoffset',
			'fepointlight',
			'fespecularlighting',
			'fespotlight',
			'fetile',
			'feturbulence',
			// Declarative (non-scripting) animation.
			'animate',
			'animatemotion',
			'animatetransform',
			'set',
			'mpath',
		);

		// One shared attribute surface applied to every element. wp_kses also
		// lowercases attribute NAMES, so the case-sensitive camelCase SVG attrs
		// (SVG_CAMEL_ATTRS) are folded in lowercased here and restored after
		// sanitization by restore_svg_camelcase_attrs(). on* handlers are absent
		// here and additionally stripped in sanitize_svg().
		$attributes = array_fill_keys(
			array_merge(
				array(
					'id',
					'class',
					'style',
					// `data-*` wildcard — preserves data attributes (e.g.
					// `data-spectra-id`, which the responsive-controls CSS
					// selector targets) when nested block HTML is re-sanitized
					// by a parent block's HtmlSanitizer::render(). Without this,
					// wp_kses strips every data-* attribute off the shared
					// surface, breaking per-block CSS on inner blocks (buttons).
					'data-*',
					'role',
					'tabindex',
					'lang',
					'aria-hidden',
					'aria-label',
					'aria-labelledby',
					'aria-describedby',
					'aria-controls',
					'aria-current',
					'aria-details',
					'aria-expanded',
					'aria-live',
					'focusable',
					'xmlns',
					'xmlns:xlink',
					'fill',
					'fill-opacity',
					'fill-rule',
					'stroke',
					'stroke-width',
					'stroke-opacity',
					'stroke-linecap',
					'stroke-linejoin',
					'stroke-miterlimit',
					'stroke-dasharray',
					'stroke-dashoffset',
					'opacity',
					'color',
					'stop-color',
					'stop-opacity',
					'flood-color',
					'flood-opacity',
					'lighting-color',
					'paint-order',
					'mix-blend-mode',
					'vector-effect',
					'visibility',
					'display',
					'overflow',
					'clip-path',
					'clip-rule',
					'mask',
					'filter',
					'marker-start',
					'marker-mid',
					'marker-end',
					'x',
					'y',
					'x1',
					'y1',
					'x2',
					'y2',
					'cx',
					'cy',
					'r',
					'rx',
					'ry',
					'dx',
					'dy',
					'width',
					'height',
					'points',
					'd',
					'offset',
					'rotate',
					'transform',
					'transform-origin',
					'font-family',
					'font-size',
					'font-weight',
					'font-style',
					'text-anchor',
					'dominant-baseline',
					'letter-spacing',
					'word-spacing',
					'href',
					'xlink:href',
					'orient',
					'result',
					'in',
					'in2',
					'mode',
					'type',
					'values',
					'operator',
					'k1',
					'k2',
					'k3',
					'k4',
					'scale',
					'seed',
					'slope',
					'intercept',
					'amplitude',
					'exponent',
					'radius',
					'order',
					'divisor',
					'bias',
					'azimuth',
					'elevation',
					'begin',
					'end',
					'dur',
					'from',
					'to',
					'by',
					'additive',
					'accumulate',
					'restart',
					'path',
				),
				array_map( 'strtolower', self::SVG_CAMEL_ATTRS )
			),
			true
		);

		$allowed = array();
		foreach ( $elements as $element ) {
			$allowed[ $element ] = $attributes;
		}

		return $allowed;
	}

	/**
	 * Get allowed tags for render() output — combines post HTML, SVG, and style tags.
	 *
	 * @since 1.0.0
	 *
	 * @return array Allowed tags with their attributes.
	 */
	public static function get_render_allowed_tags(): array {
		return self::get_allowed_tags();
	}

	/**
	 * Validates SVG content structure and security.
	 *
	 * @since 3.0.0
	 *
	 * @param string $svg_content Raw SVG content to validate.
	 * @return array Validation result with success status and error message.
	 */
	private static function validate_svg_structure( string $svg_content ): array {
		// Check if content exists.
		if ( empty( $svg_content ) || ! is_string( $svg_content ) ) {
			return array(
				'success' => false,
				'error'   => 'SVG content is required and must be a string',
			);
		}

		// Check file size (1MB limit).
		$max_size = 1024 * 1024;
		if ( strlen( $svg_content ) > $max_size ) {
			return array(
				'success' => false,
				'error'   => 'SVG content exceeds maximum size limit of 1MB',
			);
		}

		// Check for basic SVG structure.
		if ( ! preg_match( '/<svg[^>]*>/i', $svg_content ) ) {
			return array(
				'success' => false,
				'error'   => 'Invalid SVG: Missing opening <svg> tag',
			);
		}

		if ( ! preg_match( '/<\/svg>/i', $svg_content ) ) {
			return array(
				'success' => false,
				'error'   => 'Invalid SVG: Missing closing </svg> tag',
			);
		}

		// Check for ONLY critical forbidden patterns in the raw content.
		// Note: We don't check for url() or other CSS patterns here because they're legitimate in SVG.
		// The element-based sanitization via wp_kses will handle attribute-level security.
		$critical_patterns = array(
			'script'     => '/<script[\s\S]*?<\/script>/i',
			'javascript' => '/javascript\s*:/i',
			'vbscript'   => '/vbscript\s*:/i',
			'event'      => '/\son\w+\s*=/i', // Only match event handlers with space before (on<event>=).
		);

		foreach ( $critical_patterns as $name => $pattern ) {
			if ( preg_match( $pattern, $svg_content ) ) {
				return array(
					'success' => false,
					'error'   => 'SVG contains potentially dangerous content',
				);
			}
		}

		// Basic XML validation.
		libxml_use_internal_errors( true );
		$doc    = new \DOMDocument();
		$result = $doc->loadXML( $svg_content );
		$errors = libxml_get_errors();
		libxml_clear_errors();

		if ( ! $result || ! empty( $errors ) ) {
			return array(
				'success' => false,
				'error'   => 'Invalid SVG: XML parsing error',
			);
		}

		return array( 'success' => true );
	}

	/**
	 * Restore case-sensitive SVG camelCase attribute names after wp_kses.
	 *
	 * The wp_kses function lowercases attribute names; SVG attributes such as viewBox,
	 * gradientUnits, gradientTransform and stdDeviation are case-sensitive,
	 * so the lowercased forms are ignored by the browser. Restore the known
	 * SVG camelCase attribute names from their lowercased forms. (Element
	 * names are already preserved by wp_kses.)
	 *
	 * @param string $svg Sanitized SVG markup.
	 * @return string SVG markup with camelCase attribute names restored.
	 */
	public static function restore_svg_camelcase_attrs( string $svg ): string {
		// Build the lowercase => camelCase map once; a single regex pass
		// restores every name. The (\s)…(\s*=) anchors confine matches to
		// attribute-name position, never element content. Source: SVG_CAMEL_ATTRS.
		static $map = null;
		if ( null === $map ) {
			$map = array();
			foreach ( self::SVG_CAMEL_ATTRS as $camel ) {
				$map[ strtolower( $camel ) ] = $camel;
			}
		}

		return (string) preg_replace_callback(
			'/(\s)(' . implode( '|', array_keys( $map ) ) . ')(\s*=)/',
			static function ( $matches ) use ( $map ) {
				return $matches[1] . $map[ $matches[2] ] . $matches[3];
			},
			$svg
		);
	}

	/**
	 * Sanitizes SVG content specifically for icon blocks.
	 *
	 * @since 3.0.0
	 *
	 * @param string $svg_content Raw SVG content to sanitize.
	 * @return string Sanitized SVG content, or empty string if validation fails.
	 * @throws \Exception If SVG content is completely removed during sanitization or corrupted.
	 */
	public static function sanitize_svg( string $svg_content ): string {
		// First validate the structure.
		$validation = self::validate_svg_structure( $svg_content );
		if ( ! $validation['success'] ) {
			// Return empty string for invalid SVG instead of throwing exception.
			return '';
		}
		// Define allowed SVG tags and attributes.
		$allowed_svg_tags = self::get_svg_allowed_tags();

		// Temporarily allow SVG CSS properties during processing.
		self::allow_svg_css_properties();
		$sanitized = wp_kses( $svg_content, $allowed_svg_tags );

		// Clean up by removing our filters.
		remove_all_filters( 'safe_style_css' );
		remove_all_filters( 'safecss_filter_attr_allow_css' );

		// wp_kses lowercases attribute names; SVG attribute names are case-
		// sensitive (viewBox, gradientUnits, stdDeviation, …). Restore the
		// known SVG camelCase attribute names so gradients, filters, patterns
		// and markers resolve.
		$sanitized = self::restore_svg_camelcase_attrs( $sanitized );

		// Additional post-processing security checks.
		if ( empty( $sanitized ) ) {
			throw new \Exception( 'SVG content was completely removed during sanitization' );
		}

		// Ensure we still have a valid SVG after sanitization.
		if ( ! preg_match( '/<svg[^>]*>/i', $sanitized ) ) {
			throw new \Exception( 'SVG structure was corrupted during sanitization' );
		}

		// Remove any remaining dangerous patterns that might have slipped through.
		$dangerous_patterns = array(
			'/<script[\s\S]*?<\/script>/i',
			'/javascript:/i',
			'/vbscript:/i',
			'/on\w+\s*=/i',
		);

		foreach ( $dangerous_patterns as $pattern ) {
			$sanitized = preg_replace( $pattern, '', $sanitized ) ?? '';
		}

		return $sanitized;
	}
}
