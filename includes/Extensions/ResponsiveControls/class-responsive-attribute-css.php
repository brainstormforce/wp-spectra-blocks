<?php
/**
 * Responsive Attribute CSS Generator.
 *
 * Handles the generation of CSS for block-specific responsive attributes.
 * Uses WordPress Style Engine for consistent, optimized CSS output.
 *
 * @package Spectra\Extensions\ResponsiveControls
 * @since 3.0.0
 */

namespace SpectraBlocks\Extensions\ResponsiveControls;

/**
 * Handles CSS generation for block-specific responsive attributes.
 *
 * This class provides:
 * - Attribute-to-CSS property mapping
 * - Mutually exclusive attribute handling
 * - CSS formatting and minification
 * - Integration with WordPress Style Engine
 *
 * @since 3.0.0
 */
class ResponsiveAttributeCSS {
	/*
	 * The tab surfaces a border colour applies to, per state.
	 *
	 * `spectra/tabs` publishes three border colours that the tab button and the
	 * tab trigger wear. Unlike every other colour in this family they are NOT
	 * emitted as custom properties, because there is no resting border colour
	 * to chain back to: `border-color` is not inherited, so an ungated rule
	 * whose variable is unset resolves to `currentcolor` and clobbers the
	 * border colour core paints from block supports.
	 *
	 * They are emitted as the real property under these selectors instead,
	 * which means the consumers' stylesheets need no change at all. Their own
	 * border rules stay gated on their own classes and carry `!important`, so a
	 * consumer's own value still wins; these apply only where the consumer has
	 * none and its gated rule therefore never fires.
	 *
	 * `build_full_selector()` splits each list and scopes every part to the
	 * block instance.
	 *
	 * @since 1.0.17
	 * @var string
	 */
	private const TAB_SURFACES_HOVER = ' .wp-block-spectra-tabs-child-tab-button:hover, .wp-block-spectra-tabs-child-tab-button:focus-visible, .wp-block-spectra-tabs-child-tab-trigger:hover, .wp-block-spectra-tabs-child-tab-trigger:focus-visible';

	/**
	 * The same surfaces while the tab is the current one.
	 *
	 * @since 1.0.17
	 * @var string
	 */
	private const TAB_SURFACES_ACTIVE = ' .wp-block-spectra-tabs-child-tab-button.spectra-block-is-active, .wp-block-spectra-tabs-child-tab-trigger.spectra-block-is-active';

	/**
	 * The current tab, hovered.
	 *
	 * @since 1.0.17
	 * @var string
	 */
	private const TAB_SURFACES_ACTIVE_HOVER = ' .wp-block-spectra-tabs-child-tab-button.spectra-block-is-active:hover, .wp-block-spectra-tabs-child-tab-button.spectra-block-is-active:focus-visible, .wp-block-spectra-tabs-child-tab-trigger.spectra-block-is-active:hover, .wp-block-spectra-tabs-child-tab-trigger.spectra-block-is-active:focus-visible';
	/**
	 * Attribute definitions per block.
	 *
	 * Maps block attributes to their CSS properties with optional:
	 * - CSS property name
	 * - Additional selector
	 * - State (like :hover)
	 * - Custom formatter callback
	 *
	 * @since 3.0.0
	 * @var array<string, array<string, array>>
	 */
	const ATTR_DEFINITIONS = array(
		'spectra/container'                    => array(
			'textColorHover'              => array(
				'property'  => 'color',
				'state'     => ':hover',
				'formatter' => 'format_colour',
			),
			'minWidth'                    => array(
				'property' => 'min-width',
				'selector' => '.wp-block-spectra-container',
			),
			'orientationReverse'          => array(),
			'boxShadow'                   => array(
				'formatter' => 'format_shadow',
			),
			'boxShadowHover'              => array(
				'state'     => ':hover',
				'formatter' => 'format_shadow',
			),
			'minHeight'                   => array(
				'property' => 'min-height',
				'selector' => '.wp-block-spectra-container',
			),
			'maxWidth'                    => array(
				'property' => 'max-width',
				'selector' => '.wp-block-spectra-container',
			),
			'maxHeight'                   => array(
				'property' => 'max-height',
				'selector' => '.wp-block-spectra-container',
			),
			'width'                       => array(
				'property' => 'width',
				'selector' => '.wp-block-spectra-container',
			),
			'height'                      => array(
				'property'   => 'height',
				'default'    => 'auto',
				// Reset semantics ONLY: `auto` exists so a height set on one
				// breakpoint resets on the others. When NO breakpoint authors
				// a height, emitting it per-block at (0,4,0) silently beats
				// author/source CSS heights at class specificity (e.g.
				// Global-Styles `height: 48px` buttons collapsing to content
				// size). See attr_authored_on_any_device().
				'reset_only' => true,
				'selector'   => '.wp-block-spectra-container',
			),
			'background'                  => array(
				'formatter' => 'format_background',
			),
			'overlayType'                 => array(
				'formatter' => 'format_overlay_type',
			),
			'overlayImage'                => array(
				'formatter' => 'format_overlay_image',
			),
			'overlayPosition'             => array(
				'formatter' => 'format_overlay_position',
			),
			'overlayPositionMode'         => array(),
			'overlayPositionCentered'     => array(),
			'overlayPositionX'            => array(),
			'overlayPositionY'            => array(),
			'overlayAttachment'           => array(
				'formatter' => 'format_overlay_attachment',
			),
			'overlayRepeat'               => array(
				'formatter' => 'format_overlay_repeat',
			),
			'overlaySize'                 => array(
				'formatter' => 'format_overlay_size',
			),
			'overlayCustomWidth'          => array(),
			'overlayBlendMode'            => array(
				'formatter' => 'format_overlay_blend_mode',
			),
			'overlayOpacity'              => array(
				'formatter' => 'format_overlay_opacity',
			),
			'topWidth'                    => array(),
			'topHeight'                   => array(),
			'bottomWidth'                 => array(),
			'bottomHeight'                => array(),
			'advBgGradientAngle'          => array(),
			'advBgGradientLocation1'      => array(),
			'advBgGradientLocation2'      => array(),
			'advBgGradientHoverAngle'     => array(),
			'advBgGradientHoverLocation1' => array(),
			'advBgGradientHoverLocation2' => array(),
		),
		'spectra/content'                      => array(
			'backgroundColorHover'    => array(
				'property'  => 'background-color',
				'state'     => ':hover',
				'formatter' => 'format_colour',
			),
			'backgroundGradientHover' => array(
				'property'  => 'background-image',
				'state'     => ':hover',
				'formatter' => 'format_colour',
			),
			'textColorHover'          => array(
				'property'  => 'color',
				'state'     => ':hover',
				'formatter' => 'format_colour',
			),
			// Text shadow attributes - handled specially in generate_css method.
			'enableTextShadow'        => array(),
			'textShadowColor'         => array(),
			'textShadowBlur'          => array(),
			'textShadowOffsetX'       => array(),
			'textShadowOffsetY'       => array(),
		),
		'spectra/google-map'                   => array(
			'height' => array(
				'property' => 'height',
				'default'  => '400px',
				'selector' => '.wp-block-spectra-google-map',
			),
		),
		'spectra/countdown-child-number'       => array(
			'numberColorHover'        => array(
				'property'  => 'color',
				'selector'  => ':hover',
				'formatter' => 'format_colour',
			),
			'backgroundColorHover'    => array(
				'property'  => 'background-color',
				'state'     => ':hover',
				'formatter' => 'format_colour',
			),
			'backgroundGradientHover' => array(
				'property'  => 'background-image',
				'state'     => ':hover',
				'formatter' => 'format_colour',
			),
			'numberColor'             => array(
				'property'  => 'color',
				'formatter' => 'format_colour',
			),
		),
		'spectra/counter-child-number'         => array(
			'prefixColor' => array(
				'property'  => '--spectra-prefix-color',
				'formatter' => 'format_colour',
			),
			'suffixColor' => array(
				'property'  => '--spectra-suffix-color',
				'formatter' => 'format_colour',
			),
		),
		'spectra/modal-child-button'           => array(
			'iconColor' => array(
				'property'  => 'fill',
				'selector'  => ' .spectra-button__icon',
				'formatter' => 'format_colour',
			),
			'size'      => array(
				'default'   => '16px',
				'selector'  => ' svg.spectra-icon',
				'formatter' => 'format_svg_size',
			),
			'gap'       => array(
				'default'  => '10px',
				'property' => 'gap',
				'selector' => '.wp-block-spectra-modal-child-button',
			),
		),
		'spectra/modal-child-icon'             => array(
			'textColor' => array(
				'property'  => 'color',
				'formatter' => 'format_colour',
			),
			'size'      => array(
				'default'   => '30px',
				'selector'  => ' svg.spectra-icon',
				'formatter' => 'format_svg_size',
			),
		),
		'spectra/countdown-child-day'          => array(
			'backgroundColorHover'    => array(
				'property'  => 'background-color',
				'state'     => ':hover',
				'formatter' => 'format_colour',
			),
			'backgroundGradientHover' => array(
				'property'  => 'background-image',
				'state'     => ':hover',
				'formatter' => 'format_colour',
			),
			'textColorHover'          => array(
				'property'  => 'color',
				'state'     => ':hover',
				'formatter' => 'format_colour',
			),
		),
		'spectra/countdown-child-hour'         => array(
			'backgroundColorHover'    => array(
				'property'  => 'background-color',
				'state'     => ':hover',
				'formatter' => 'format_colour',
			),
			'backgroundGradientHover' => array(
				'property'  => 'background-image',
				'state'     => ':hover',
				'formatter' => 'format_colour',
			),
			'textColorHover'          => array(
				'property'  => 'color',
				'state'     => ':hover',
				'formatter' => 'format_colour',
			),
		),
		'spectra/countdown-child-label'        => array(
			'backgroundColorHover'    => array(
				'property'  => 'background-color',
				'state'     => ':hover',
				'formatter' => 'format_colour',
			),
			'backgroundGradientHover' => array(
				'property'  => 'background-image',
				'state'     => ':hover',
				'formatter' => 'format_colour',
			),
			'textColorHover'          => array(
				'property'  => 'color',
				'state'     => ':hover',
				'formatter' => 'format_colour',
			),
		),
		'spectra/countdown-child-minute'       => array(
			'backgroundColorHover'    => array(
				'property'  => 'background-color',
				'state'     => ':hover',
				'formatter' => 'format_colour',
			),
			'backgroundGradientHover' => array(
				'property'  => 'background-image',
				'state'     => ':hover',
				'formatter' => 'format_colour',
			),
			'textColorHover'          => array(
				'property'  => 'color',
				'state'     => ':hover',
				'formatter' => 'format_colour',
			),
		),
		'spectra/countdown-child-second'       => array(
			'backgroundColorHover'    => array(
				'property'  => 'background-color',
				'state'     => ':hover',
				'formatter' => 'format_colour',
			),
			'backgroundGradientHover' => array(
				'property'  => 'background-image',
				'state'     => ':hover',
				'formatter' => 'format_colour',
			),
			'textColorHover'          => array(
				'property'  => 'color',
				'state'     => ':hover',
				'formatter' => 'format_colour',
			),
		),
		'spectra/countdown-child-separator'    => array(
			'backgroundColorHover'    => array(
				'property'  => 'background-color',
				'state'     => ':hover',
				'formatter' => 'format_colour',
			),
			'backgroundGradientHover' => array(
				'property'  => 'background-image',
				'state'     => ':hover',
				'formatter' => 'format_colour',
			),
			'textColorHover'          => array(
				'property'  => 'color',
				'state'     => ':hover',
				'formatter' => 'format_colour',
			),
		),
		'spectra/icons'                        => array(
			'backgroundColorHover'    => array(
				'property'  => 'background-color',
				'state'     => ':hover',
				'formatter' => 'format_colour',
			),
			'backgroundGradientHover' => array(
				'property'  => 'background-image',
				'state'     => ':hover',
				'formatter' => 'format_colour',
			),
		),
		'spectra/modal-child-content'          => array(
			'backgroundColorHover'    => array(
				'property'  => 'background-color',
				'state'     => ':hover',
				'formatter' => 'format_colour',
			),
			'backgroundGradientHover' => array(
				'property'  => 'background-image',
				'state'     => ':hover',
				'formatter' => 'format_colour',
			),
			'textColorHover'          => array(
				'property'  => 'color',
				'state'     => ':hover',
				'formatter' => 'format_colour',
			),
		),
		'spectra/button'                       => array(
			'iconColor'   => array(
				'property'  => 'fill',
				'selector'  => ' .spectra-button__icon',
				'formatter' => 'format_colour',
			),
			'shadowHover' => array(
				'state'     => ':hover',
				'formatter' => 'format_shadow',
			),

			/*
			 * Only the colour: width and style stay with core's border
			 * support, which bands them already. `:focus, :hover` mirrors the
			 * stylesheet rule this replaces, and `format_colour()` splits it
			 * into one scoped rule per part.
			 */
			'borderHover' => array(
				'property'  => 'border-color',
				'selector'  => ':focus, :hover',
				'formatter' => 'format_border_hover_colour',
			),
			'size'        => array(
				'default'   => '16px',
				'selector'  => ' svg.spectra-icon',
				'formatter' => 'format_svg_size',
			),

			'gap'         => array(
				'default'  => '10px',
				'property' => 'gap',
				'selector' => '.wp-block-spectra-button.wp-block-button__link',
			),
		),
		'spectra/icon'                         => array(
			'textColor' => array(
				'property'  => 'color',
				'formatter' => 'format_colour',
			),
			'size'      => array(
				'default'   => '48px',
				'selector'  => ' svg.spectra-icon',
				'formatter' => 'format_svg_size',
			),
		),
		'spectra-pro/svg-animator'             => array(
			'size'        => array(
				'default'   => '48px',
				'selector'  => ' svg',
				'formatter' => 'format_svg_size',
			),
			'strokeWidth' => array(
				'default'  => '2px',
				'property' => '--spectra-svg-animator-stroke-width',
				'selector' => '.wp-block-spectra-pro-svg-animator',
			),
		),
		'spectra/accordion'                    => array(

			/*
			 * THE ACCORDION COLOUR CHAIN — the accordion's own slot.
			 *
			 * Three blocks nest — accordion > child-item > child-header — and
			 * each level may supply the same colour. `controller.php` resolves
			 * the chain in PHP (`own ?? item context ?? accordion context`) and
			 * paints the winner INLINE on the consumer. Inline outranks a
			 * stylesheet rule of any specificity, so nothing could be banded
			 * while that held.
			 *
			 * These four are the values the CHILD ITEM consumes. Registering
			 * them here is enough on its own: it makes
			 * `remove_conflicting_core_attributes()` strip them from `$attrs`
			 * before `WP_Block` resolves `providesContext`, so the item's
			 * controller sees nothing to paint and stops pinning them inline.
			 * The item's OWN values are untouched and still win, exactly as
			 * before, because their inline paint is driven by an attribute the
			 * item really has.
			 *
			 * `textColor` is emitted as a real property on the accordion and
			 * reaches the item by inheritance. The three hover values travel as
			 * CUSTOM PROPERTIES instead, because `:hover` on the accordion would
			 * mean "anywhere in the accordion" where it has to mean "on this
			 * item". The item's `style.scss` owns the three hover states and
			 * reads the carrier, so the value and the state that applies it stay
			 * where each belongs.
			 *
			 * They were briefly emitted as real properties under a descendant
			 * selector reaching the item. That works, but only while the item's
			 * own hover value stays an inline paint: the descendant rule scores
			 * (0,6,0) and the item's own rule would score (0,5,0), so making the
			 * item's own value per-device would have silently inverted the
			 * precedence between them. Carriers order by nesting instead, and
			 * nesting is the one thing a deeper level always wins.
			 *
			 * The accordion declares no `backgroundColor` / `backgroundGradient`
			 * of its own — it publishes those two context keys regardless, which
			 * is why they are on the dead-context-key list in #1025 — so there
			 * is no rest-state background to band here.
			 *
			 * The six `…Secondary` values are NOT here. They belong to the
			 * header, which sits inside the item and would inherit the item's
			 * colours instead. Giving them a home needs a separate carrier
			 * variable and is its own change.
			 *
			 * @since 1.0.17
			 */
			'textColor'                        => array(
				'property'  => 'color',
				'formatter' => 'format_colour',
			),
			'textColorHover'                   => array(
				'property'  => '--spectra-text-color-hover',
				'formatter' => 'format_colour',
			),
			'backgroundColorHover'             => array(
				'property'  => '--spectra-background-color-hover',
				'formatter' => 'format_colour',
			),

			'backgroundGradientHover'          => array(
				'property'  => '--spectra-background-gradient-hover',
				'formatter' => 'format_colour',
			),

			/*
			 * THE HEADER'S SLOT.
			 *
			 * These six are worn by `accordion-child-header`, which sits inside
			 * the child item. They cannot use the plain `--spectra-text-color`
			 * names: the item wears those itself, and the header would inherit
			 * the item's colour instead of the `…Secondary` one meant for it.
			 * So they travel under `--spectra-header-*`, which the header's
			 * `style.scss` reads in preference to the plain name — and falls
			 * back to the plain name last, preserving the old behaviour where a
			 * header with no Secondary anywhere takes the item's colour.
			 *
			 * Emitting these from here under a DESCENDANT selector reaching the
			 * header was the obvious alternative and loses on both tie-breaks.
			 * The generator scopes rules as
			 * `{class}{class}{class}[data-spectra-id]`, so a parent rule
			 * reaching the header is one class MORE specific than the header's
			 * own; and CSS is emitted innermost-first, so source order favours
			 * the ancestor too. A carrier on each element sidesteps the contest:
			 * the nearest ancestor simply wins, which is the precedence the PHP
			 * chain had.
			 *
			 * @since 1.0.17
			 */
			'textColorSecondary'               => array(
				'property'  => '--spectra-header-text-color',
				'formatter' => 'format_colour',
			),
			'textColorHoverSecondary'          => array(
				'property'  => '--spectra-header-text-color-hover',
				'formatter' => 'format_colour',
			),
			'backgroundColorSecondary'         => array(
				'property'  => '--spectra-header-background-color',
				'formatter' => 'format_colour',
			),
			'backgroundColorHoverSecondary'    => array(
				'property'  => '--spectra-header-background-color-hover',
				'formatter' => 'format_colour',
			),
			'backgroundGradientSecondary'      => array(
				'property'  => '--spectra-header-background-gradient',
				'formatter' => 'format_colour',
			),
			'backgroundGradientHoverSecondary' => array(
				'property'  => '--spectra-header-background-gradient-hover',
				'formatter' => 'format_colour',
			),
			'size'                             => array(
				'default'   => '24px',
				'selector'  => ' span span svg.spectra-icon',
				'formatter' => 'format_svg_size',
			),
		),

		/*
		 * The middle link. Same six carriers, emitted on the ITEM, so they
		 * override the accordion's for the headers inside this one item and are
		 * in turn overridden by a header's own — pure inheritance, no
		 * specificity contest.
		 *
		 * The item never painted these itself; it only published them as
		 * context for the header to resolve. Registering them here is what
		 * gives them somewhere to land.
		 *
		 * @since 1.0.17
		 */
		'spectra/accordion-child-item'         => array(

			/*
			 * The item's OWN hover colours, on the same carriers the accordion
			 * publishes. Emitted here they sit one level nearer the element that
			 * reads them, so an item's own value beats the accordion's for that
			 * item and only that item — no specificity, just nesting.
			 *
			 * `style.scss` applies them, ungated, in the item's three hover
			 * states. The classes that used to gate those rules came from the
			 * inline paint these registrations replace, so they no longer exist.
			 *
			 * There are no rest-state counterparts: the item declares no
			 * `textColor` / `backgroundColor` / `backgroundGradient` of its own,
			 * so its rest colour is the accordion's, inherited.
			 *
			 * @since 1.0.17
			 */
			'textColorHover'                   => array(
				'property'  => '--spectra-text-color-hover',
				'formatter' => 'format_colour',
			),
			'backgroundColorHover'             => array(
				'property'  => '--spectra-background-color-hover',
				'formatter' => 'format_colour',
			),
			'backgroundGradientHover'          => array(
				'property'  => '--spectra-background-gradient-hover',
				'formatter' => 'format_colour',
			),
			'textColorSecondary'               => array(
				'property'  => '--spectra-header-text-color',
				'formatter' => 'format_colour',
			),
			'textColorHoverSecondary'          => array(
				'property'  => '--spectra-header-text-color-hover',
				'formatter' => 'format_colour',
			),
			'backgroundColorSecondary'         => array(
				'property'  => '--spectra-header-background-color',
				'formatter' => 'format_colour',
			),
			'backgroundColorHoverSecondary'    => array(
				'property'  => '--spectra-header-background-color-hover',
				'formatter' => 'format_colour',
			),
			'backgroundGradientSecondary'      => array(
				'property'  => '--spectra-header-background-gradient',
				'formatter' => 'format_colour',
			),
			'backgroundGradientHoverSecondary' => array(
				'property'  => '--spectra-header-background-gradient-hover',
				'formatter' => 'format_colour',
			),
		),

		/*
		 * The last link. These three are the header's OWN attributes and win
		 * over both ancestors simply by being set on the header element itself.
		 *
		 * They had to be registered together with the six above: with the
		 * header's inline paint gone they would otherwise have no way to reach
		 * the page at all.
		 *
		 * There is no rest-state counterpart because the header declares none —
		 * `controller.php` read `$attributes['textColor']` and friends, but
		 * `block.json` never declared them, so those reads always fell straight
		 * through to context.
		 *
		 * @since 1.0.17
		 */
		'spectra/accordion-child-header'       => array(
			'textColorHover'          => array(
				'property'  => '--spectra-header-text-color-hover',
				'formatter' => 'format_colour',
			),
			'backgroundColorHover'    => array(
				'property'  => '--spectra-header-background-color-hover',
				'formatter' => 'format_colour',
			),
			'backgroundGradientHover' => array(
				'property'  => '--spectra-header-background-gradient-hover',
				'formatter' => 'format_colour',
			),
		),
		'spectra/accordion-child-header-icon'  => array(
			'textColor' => array(
				'property'  => 'color',
				'formatter' => 'format_colour',
			),
			'size'      => array(
				'selector'  => '.wp-block-spectra-accordion-child-header-icon svg.spectra-icon',
				'formatter' => 'format_svg_size',
			),
		),
		'spectra/tabs'                         => array(

			/*
			 * THE TAB BUTTON AND TRIGGER'S SLOT.
			 *
			 * Eleven colours the tab buttons and triggers wear. Unlike the
			 * panel's set below, these need no carrier: the consumers already
			 * read exactly these names, and the panel — the only other subtree
			 * under this element — reads `--spectra-panel-*` instead, so
			 * nothing collides.
			 *
			 * Emitted as plain custom properties on this element rather than as
			 * real properties under a descendant selector. A descendant rule
			 * would score one class higher than a consumer's own rule, so the
			 * day a consumer's own colour becomes per-device the precedence
			 * would invert — the trap the accordion hit and had to undo. The
			 * consumers' own values are still inline paints today and still
			 * win; when they are banded later they will win by nesting.
			 *
			 * The consumers' stylesheets apply these, ungated, each state
			 * chaining back to the state beneath it so an unset value means
			 * "do not change".
			 *
			 * Icon and border colours are NOT here. The icon classes are
			 * applied to a descendant element by the button's `controller.php`
			 * rather than by the wrapper, so they need handling of their own;
			 * and `border-color` has no resting counterpart to chain back to —
			 * it is not inherited, so an ungated rule would resolve to
			 * `currentcolor` and clobber the border colour core paints from
			 * block supports.
			 *
			 * @since 1.0.17
			 */
			'textColorHover'                   => array(
				'property'  => '--spectra-text-color-hover',
				'formatter' => 'format_colour',
			),
			'textColorActive'                  => array(
				'property'  => '--spectra-text-color-active',
				'formatter' => 'format_colour',
			),
			'textColorActiveHover'             => array(
				'property'  => '--spectra-text-color-active-hover',
				'formatter' => 'format_colour',
			),
			'backgroundColor'                  => array(
				'property'  => '--spectra-background-color',
				'formatter' => 'format_colour',
			),
			'backgroundColorHover'             => array(
				'property'  => '--spectra-background-color-hover',
				'formatter' => 'format_colour',
			),
			'backgroundColorActive'            => array(
				'property'  => '--spectra-background-color-active',
				'formatter' => 'format_colour',
			),
			'backgroundColorActiveHover'       => array(
				'property'  => '--spectra-background-color-active-hover',
				'formatter' => 'format_colour',
			),
			'backgroundGradient'               => array(
				'property'  => '--spectra-background-gradient',
				'formatter' => 'format_colour',
			),
			'backgroundGradientHover'          => array(
				'property'  => '--spectra-background-gradient-hover',
				'formatter' => 'format_colour',
			),
			'backgroundGradientActive'         => array(
				'property'  => '--spectra-background-gradient-active',
				'formatter' => 'format_colour',
			),

			/*
			 * The icon colours, held back from the first tab-colour change.
			 *
			 * Their classes were applied to a DESCENDANT element by the tab
			 * button's `controller.php`, not by the wrapper, so ungating them
			 * was a separate piece of work from the text and background set.
			 * The button's `style.scss` reads these properties directly now,
			 * each state chaining back to the one beneath it.
			 *
			 * FontAwesome icons paint `fill` and custom SVGs paint `color`, so
			 * the stylesheet gives each its own chain from the same properties.
			 *
			 * @since 1.0.17
			 */

			/*
			 * Border colours — real properties, not carriers. See the note on
			 * `TAB_SURFACES_HOVER` for why these alone cannot be chained.
			 *
			 * @since 1.0.17
			 */
			'borderColorHover'                 => array(
				'property'  => 'border-color',
				'selector'  => self::TAB_SURFACES_HOVER,
				'formatter' => 'format_colour',
			),
			'borderColorActive'                => array(
				'property'  => 'border-color',
				'selector'  => self::TAB_SURFACES_ACTIVE,
				'formatter' => 'format_colour',
			),
			'borderColorActiveHover'           => array(
				'property'  => 'border-color',
				'selector'  => self::TAB_SURFACES_ACTIVE_HOVER,
				'formatter' => 'format_colour',
			),

			'iconColor'                        => array(
				'property'  => '--spectra-icon-color',
				'formatter' => 'format_colour',
			),
			'iconColorHover'                   => array(
				'property'  => '--spectra-icon-color-hover',
				'formatter' => 'format_colour',
			),
			'iconColorActive'                  => array(
				'property'  => '--spectra-icon-color-active',
				'formatter' => 'format_colour',
			),
			'iconColorActiveHover'             => array(
				'property'  => '--spectra-icon-color-active-hover',
				'formatter' => 'format_colour',
			),

			'backgroundGradientActiveHover'    => array(
				'property'  => '--spectra-background-gradient-active-hover',
				'formatter' => 'format_colour',
			),

			/*
			 * THE TAB PANEL'S SLOT.
			 *
			 * `spectra/tabs` declares these six, shows the only UI for them and
			 * publishes them as context; `tabs-child-tabpanel` resolved them and
			 * painted the winner INLINE. Inline outranks a stylesheet rule of
			 * any specificity, so the base value applied at every width.
			 *
			 * They travel under `--spectra-panel-*` rather than the plain
			 * `--spectra-text-color` names because the tabs block publishes TWO
			 * colour sets from one element: the primary set that the tab buttons
			 * and triggers wear, and this `…Secondary` set that the panel wears.
			 * `tabs > tab-wrapper > tab-trigger` and `tabs > tabpanel` are
			 * different subtrees, but both inherit from the same element, so one
			 * set of names cannot carry both values.
			 *
			 * The panel's own three hover colours are registered alongside, on
			 * the same carriers. Emitted on the panel they sit one level nearer
			 * whatever reads them, so the panel's own value wins over the tabs'
			 * — the precedence the PHP chain had — and it wins by NESTING, which
			 * a deeper element always does, rather than by specificity.
			 *
			 * @since 1.0.17
			 */
			'textColorSecondary'               => array(
				'property'  => '--spectra-panel-text-color',
				'formatter' => 'format_colour',
			),
			'textColorHoverSecondary'          => array(
				'property'  => '--spectra-panel-text-color-hover',
				'formatter' => 'format_colour',
			),
			'backgroundColorSecondary'         => array(
				'property'  => '--spectra-panel-background-color',
				'formatter' => 'format_colour',
			),
			'backgroundColorHoverSecondary'    => array(
				'property'  => '--spectra-panel-background-color-hover',
				'formatter' => 'format_colour',
			),
			'backgroundGradientSecondary'      => array(
				'property'  => '--spectra-panel-background-gradient',
				'formatter' => 'format_colour',
			),
			'backgroundGradientHoverSecondary' => array(
				'property'  => '--spectra-panel-background-gradient-hover',
				'formatter' => 'format_colour',
			),
			'backgroundColorTertiary'          => array(
				'property'  => 'background-color',
				'formatter' => 'format_colour',
			),
			'backgroundGradientTertiary'       => array(
				'property'  => 'background-image',
				'formatter' => 'format_colour',
			),
			'size'                             => array(
				'default'   => '16px',
				'selector'  => ' .wp-block-spectra-tabs-child-tab-button > svg',
				'formatter' => 'format_svg_size',
			),
		),

		/*
		 * The panel's OWN hover colours, on the same carriers the tabs block
		 * publishes. One level nearer, so they win for this panel only.
		 *
		 * There are no rest-state counterparts: `controller.php` reads
		 * `textColor`, `backgroundColor` and `backgroundGradient`, but
		 * `block.json` declares none of them, so those reads always fell
		 * straight through to the tabs' `…Secondary` context.
		 *
		 * @since 1.0.17
		 */
		'spectra/tabs-child-tabpanel'          => array(
			'textColorHover'          => array(
				'property'  => '--spectra-panel-text-color-hover',
				'formatter' => 'format_colour',
			),
			'backgroundColorHover'    => array(
				'property'  => '--spectra-panel-background-color-hover',
				'formatter' => 'format_colour',
			),
			'backgroundGradientHover' => array(
				'property'  => '--spectra-panel-background-gradient-hover',
				'formatter' => 'format_colour',
			),
		),
		'spectra/tabs-child-tab-button'        => array(
			'iconColor' => array(
				'property'  => '--spectra-icon-color',
				'formatter' => 'format_colour',
			),
			'size'      => array(
				'selector'  => '.wp-block-spectra-tabs-child-tab-button > svg.spectra-icon',
				'formatter' => 'format_svg_size',
			),
			'gap'       => array(
				'default'  => '10px',
				'property' => 'gap',
			),
		),
		'spectra/countdown'                    => array(
			'backgroundColorHover'    => array(
				'property'  => 'background-color',
				'state'     => ':hover',
				'formatter' => 'format_colour',
			),
			'backgroundGradientHover' => array(
				'property'  => 'background-image',
				'state'     => ':hover',
				'formatter' => 'format_colour',
			),
			'textColorHover'          => array(
				'property'  => 'color',
				'state'     => ':hover',
				'formatter' => 'format_colour',
			),
			'width'                   => array(
				'property' => 'width',
			),
			'height'                  => array(
				'property' => 'height',
				'default'  => 'auto',
			),
			'minWidth'                => array(
				'property' => 'min-width',
			),
			'minHeight'               => array(
				'property' => 'min-height',
			),
			'maxWidth'                => array(
				'property' => 'max-width',
			),
			'maxHeight'               => array(
				'property' => 'max-height',
			),
		),

		/*
		 * The trigger's own state colours are carriers, not real properties: its
		 * stylesheet reads `--spectra-*-active` / `-hover` on the element and
		 * falls back to the tabs block's, so the trigger's own value wins by
		 * being nearer. Emitted as real properties they lost to the `!important`
		 * chain that reads the carriers, and the editor's preview already painted
		 * the carriers.
		 */
		'spectra/tabs-child-tab-trigger'       => array(
			'backgroundColorActive'         => array(
				'property'  => '--spectra-background-color-active',
				'formatter' => 'format_colour',
			),
			'backgroundColorActiveHover'    => array(
				'property'  => '--spectra-background-color-active-hover',
				'formatter' => 'format_colour',
			),
			'backgroundColorHover'          => array(
				'property'  => '--spectra-background-color-hover',
				'formatter' => 'format_colour',
			),
			'backgroundGradientActive'      => array(
				'property'  => '--spectra-background-gradient-active',
				'formatter' => 'format_colour',
			),
			'backgroundGradientActiveHover' => array(
				'property'  => '--spectra-background-gradient-active-hover',
				'formatter' => 'format_colour',
			),
			'backgroundGradientHover'       => array(
				'property'  => '--spectra-background-gradient-hover',
				'formatter' => 'format_colour',
			),
			'textColorActive'               => array(
				'property'  => '--spectra-text-color-active',
				'formatter' => 'format_colour',
			),
			'textColorActiveHover'          => array(
				'property'  => '--spectra-text-color-active-hover',
				'formatter' => 'format_colour',
			),
			'textColorHover'                => array(
				'property'  => '--spectra-text-color-hover',
				'formatter' => 'format_colour',
			),
			'backgroundGradient'            => array(
				'property'  => 'background-image',
				'formatter' => 'format_colour',
			),
			'width'                         => array(
				'property' => 'width',
			),
			'height'                        => array(
				'property' => 'height',
				'default'  => 'auto',
			),
			'minWidth'                      => array(
				'property' => 'min-width',
			),
			'minHeight'                     => array(
				'property' => 'min-height',
			),
			'maxWidth'                      => array(
				'property' => 'max-width',
			),
			'maxHeight'                     => array(
				'property' => 'max-height',
			),
		),
		'spectra/counter-child-progress-bar'   => array(
			'prefixColor'     => array(
				'property'  => '--spectra-prefix-color',
				'formatter' => 'format_colour',
			),
			'suffixColor'     => array(
				'property'  => '--spectra-suffix-color',
				'formatter' => 'format_colour',
			),
			'barHeight'       => array(
				'property'  => '--spectra-counter-bar-height',
				'formatter' => 'format_length',
			),
			'barBorderRadius' => array(
				'property'  => '--spectra-counter-bar-border-radius',
				'formatter' => 'format_length',
			),
		),
		'spectra/counter'                      => array(

			/*
			 * Published to `counter-child-progress-bar` as context and consumed
			 * there as a custom property. Emitted on the COUNTER, not the child:
			 * the property inherits, so one banded declaration on the parent
			 * reaches the child without the child needing to resolve anything
			 * per band.
			 *
			 * The child's controller must not also set these inline — an inline
			 * declaration outranks a stylesheet rule of any specificity, so the
			 * base value would apply at every width. Same trap the `barHeight`
			 * comment in that controller already records.
			 *
			 * @since 1.0.17
			 */

			/*
			 * PREFIX AND SUFFIX COLOUR — the child wins, so both levels emit
			 * the same custom property and let nesting decide.
			 *
			 * This one had inverted. `counter-child-number` and
			 * `counter-child-progress-bar` emitted their OWN value as a real
			 * `color` under a descendant selector, while the value this block
			 * publishes travelled in `--spectra-prefix-color`, painted inline
			 * on the child by its controller. The children's `style.scss`
			 * applies that variable with `!important`, so the parent's value
			 * beat the child's own banded rule — the opposite of the
			 * `child ?? context` precedence their controllers express.
			 *
			 * It broke when the children's own keys were registered: before
			 * that the inline variable carried the CHILD's value, because the
			 * controller resolved `child ?? context` before painting. Once the
			 * child's attribute was stripped, the same variable started
			 * carrying the parent's value instead, and nothing was left to
			 * out-rank it.
			 *
			 * Both levels now emit `--spectra-prefix-color` / `--spectra-suffix-color`
			 * on their own element. The child's sits nearer whatever reads it,
			 * so the child wins again — and does so per band, which the real
			 * property under a descendant selector could not.
			 *
			 * No stylesheet change was needed: both children already read these
			 * variables, with `currentColor` / `inherit` fallbacks for the case
			 * where no level sets one.
			 *
			 * @since 1.0.17
			 */
			'prefixColor'             => array(
				'property'  => '--spectra-prefix-color',
				'formatter' => 'format_colour',
			),
			'suffixColor'             => array(
				'property'  => '--spectra-suffix-color',
				'formatter' => 'format_colour',
			),
			'progressColor'           => array(
				'property'  => '--spectra-counter-progress-color',
				'formatter' => 'format_colour',
			),
			'progressBackgroundColor' => array(
				'property'  => '--spectra-counter-progress-bg-color',
				'formatter' => 'format_colour',
			),
			'barHeight'               => array(
				'property'  => '--spectra-counter-bar-height',
				'formatter' => 'format_length',
			),
			'barBorderRadius'         => array(
				'property'  => '--spectra-counter-bar-border-radius',
				'formatter' => 'format_length',
			),
			'prefixRightMargin'       => array(
				'property'  => 'margin-right',
				'default'   => '0px',
				'selector'  => ' .wp-block-spectra-counter-child-number .spectra-counter-prefix, .spectra-counter-progress-label .spectra-counter-prefix',
				'formatter' => 'format_counter_margin',
			),
			'suffixLeftMargin'        => array(
				'property'  => 'margin-left',
				'default'   => '0px',
				'selector'  => ' .wp-block-spectra-counter-child-number .spectra-counter-suffix, .spectra-counter-progress-label .spectra-counter-suffix',
				'formatter' => 'format_counter_margin',
			),
		),
		'spectra/list'                         => array(

			/*
			 * HOVER TEXT COLOUR, SHARED DOWN THE LIST CHAIN.
			 *
			 * `spectra/list` > `list-child-item` > `list-child-icon` can each
			 * supply this, and each consumer resolved `own ?? context` and
			 * painted the winner INLINE. Inline outranks a stylesheet rule of
			 * any specificity, so none of it could be per-device.
			 *
			 * All three levels read and write the SAME name, and there is only
			 * one slot here — unlike the accordion and tabs, no level publishes
			 * two different values for the same property — so no carrier is
			 * needed. Each emits `--spectra-text-color-hover` on its own
			 * element and the nearest one wins.
			 *
			 * `list-child-icon` needs no change at all: its rules key off its
			 * OWN classes, which come from its own paint and are untouched, and
			 * its `:not()` guard still excludes it from the item's inherit rule.
			 *
			 * The `textColor` these two also publish is not here: neither block
			 * declares it, so it is a dead context key, listed as such in #1025.
			 *
			 * @since 1.0.17
			 */
			'textColorHover' => array(
				'property'  => '--spectra-text-color-hover',
				'formatter' => 'format_colour',
			),
			'iconSize'       => array(
				'default'   => '10px',
				'selector'  => ' :where(.wp-block-spectra-list-child-icon) > svg',
				'formatter' => 'format_svg_size',
			),
		),
		'spectra/list-child-item'              => array(

			/*
			 * HOVER TEXT COLOUR, SHARED DOWN THE LIST CHAIN.
			 *
			 * `spectra/list` > `list-child-item` > `list-child-icon` can each
			 * supply this, and each consumer resolved `own ?? context` and
			 * painted the winner INLINE. Inline outranks a stylesheet rule of
			 * any specificity, so none of it could be per-device.
			 *
			 * All three levels read and write the SAME name, and there is only
			 * one slot here — unlike the accordion and tabs, no level publishes
			 * two different values for the same property — so no carrier is
			 * needed. Each emits `--spectra-text-color-hover` on its own
			 * element and the nearest one wins.
			 *
			 * `list-child-icon` needs no change at all: its rules key off its
			 * OWN classes, which come from its own paint and are untouched, and
			 * its `:not()` guard still excludes it from the item's inherit rule.
			 *
			 * The `textColor` these two also publish is not here: neither block
			 * declares it, so it is a dead context key, listed as such in #1025.
			 *
			 * @since 1.0.17
			 */
			'textColorHover' => array(
				'property'  => '--spectra-text-color-hover',
				'formatter' => 'format_colour',
			),
		),

		'spectra/list-child-icon'              => array(
			'textColor' => array(
				'property'  => 'color',
				'formatter' => 'format_colour',
			),
			'iconSize'  => array(
				'selector'  => ' > svg.spectra-icon',
				'formatter' => 'format_svg_size',
			),
		),
		'spectra/slider'                       => array(
			'arrowBackgroundColorHover' => array(
				'property'  => 'background-color',
				'selector'  => ' .swiper-button-prev:hover, .swiper-button-prev:focus, .swiper-button-next:hover, .swiper-button-next:focus',
				'formatter' => 'format_colour',
			),
			'arrowColorHover'           => array(
				'property'  => 'color',
				'selector'  => ' .swiper-button-prev:hover, .swiper-button-prev:focus, .swiper-button-next:hover, .swiper-button-next:focus',
				'formatter' => 'format_colour',
			),
			'paginationColorActive'     => array(
				'property'  => 'outline',
				'selector'  => ' .swiper-pagination .swiper-pagination-bullet:focus-visible',
				'formatter' => 'format_colour',
			),
			'paginationColorHover'      => array(
				'property'  => 'background-color',
				'selector'  => ' .swiper-pagination .swiper-pagination-bullet:hover, .swiper-pagination .swiper-pagination-bullet:focus',
				'formatter' => 'format_colour',
			),
			'sliderHeight'              => array(
				'default'   => 'auto',
				'formatter' => 'format_slider_height',
			),
			'navigationSize'            => array(
				'default'  => '40px',
				'property' => array( 'width', 'height' ),
				'selector' => ' .swiper-button-prev, .swiper-button-next',
			),
			'navigationIconSize'        => array(
				'default'   => '20px',
				'selector'  => ' .swiper-button-prev svg, .swiper-button-next svg',
				'formatter' => 'format_svg_size',
			),
			'arrowDistance'             => array(
				'formatter' => 'format_slider_arrow_distance',
			),
			'paginationTopMargin'       => array(
				'selector'  => ' .swiper-pagination, .swiper-horizontal > .swiper-pagination-bullets, .swiper-pagination-bullets.swiper-pagination-horizontal, .swiper-pagination-custom, .swiper-pagination-fraction',
				'formatter' => 'format_slider_pagination_top_margin',
			),
			'background'                => array(
				'formatter' => 'format_background',
			),
			// CSS-less: read per device by the slider controller for the swiper
			// config, not rendered as CSS. Registering them here is what lets
			// hydration copy their `@tablet` / `@mobile` values from `style`
			// back into the store — the editor-side list already has both, and
			// the mismatch silently dropped them on the front end.
			'slidesPerView'             => array(),
			'spaceBetween'              => array(),
		),
		'spectra/slider-child'                 => array(
			'background' => array(
				'formatter' => 'format_background',
			),
		),
		'spectra/separator'                    => array(
			'separatorWidth'  => array(),
			'separatorHeight' => array(),
			'separatorSize'   => array(),
			'separatorStyle'  => array(),
			'separatorAlign'  => array(),
		),
		'spectra/modal-child-popup-close-icon' => array(
			'textColor' => array(
				'property'  => 'fill',
				'formatter' => 'format_colour',
			),
			'size'      => array(
				'default'   => '25px',
				'selector'  => ' svg.spectra-icon',
				'formatter' => 'format_svg_size',
			),
		),
		'spectra/modal-popup-content'          => array(
			'textColorHover'  => array(
				'property'  => 'color',
				'state'     => ':hover',
				'formatter' => 'format_colour',
			),
			'contentHeight'   => array(),
			'containerWidth'  => array(),
			'containerHeight' => array(),
			'background'      => array(
				'formatter' => 'format_background',
			),
		),
		'spectra/popup-builder'                => array(
			'closeIconColorHover' => array(
				'property'  => 'fill',
				'selector'  => '.spectra-popup-builder button.spectra-popup-builder__close svg:not(.spectra-custom-svg):hover',
				'formatter' => 'format_colour',
			),
			'popupOverlayColor'   => array(
				'property'  => 'background-color',
				'selector'  => '.spectra-popup-has-overlay',
				'formatter' => 'format_colour',
			),
			'textColor'           => array(
				'property'  => 'color',
				'formatter' => 'format_colour',
			),
			'closeIconSize'       => array(
				'property'  => '--spectra-close-icon-size',
				'formatter' => 'format_length',
			),
			'width'               => array(
				'property' => 'width',
				'selector' => ' .spectra-popup-builder__wrapper',
			),
			'height'              => array(
				'property'  => 'height',
				'formatter' => 'format_popup_builder_height',
			),
			// Background attributes.
			'background'          => array(
				'formatter' => 'format_background',
			),
		),
		'spectra/post'                         => array(
			'paginationActiveColor'           => array(
				'property'  => 'color',
				'selector'  => '.spectra-pagination-layout-filled .spectra-post-pagination-numbers a.current',
				'formatter' => 'format_colour',
			),
			'paginationBackgroundActiveColor' => array(
				'property'  => 'background',
				'selector'  => '.spectra-pagination-layout-filled .spectra-post-pagination-numbers a.current',
				'formatter' => 'format_colour',
			),
			'paginationBackgroundHoverColor'  => array(
				'property'  => 'background',
				'selector'  => '.spectra-pagination-layout-filled .spectra-post-pagination-numbers a:focus, .spectra-pagination-layout-filled .spectra-post-pagination-numbers a:hover',
				'formatter' => 'format_colour',
			),
			'paginationHoverColor'            => array(
				'property'  => 'color',
				'selector'  => '.spectra-pagination-layout-filled .spectra-post-pagination-numbers a:focus, .spectra-pagination-layout-filled .spectra-post-pagination-numbers a:hover',
				'formatter' => 'format_colour',
			),
			'columns'                         => array(
				'property' => '--spectra-post-columns',
				'selector' => '.spectra-post-layout-grid .spectra-post-loop-wrapper, .spectra-post-layout-masonry .spectra-post-loop-wrapper',
				'default'  => 3,
			),
			'columnGap'                       => array(
				'property' => '--spectra-post-column-gap',
				'selector' => '.spectra-post-layout-grid .spectra-post-loop-wrapper, .spectra-post-layout-masonry .spectra-post-loop-wrapper',
				'default'  => '20px',
			),
			'rowGap'                          => array(
				'property' => '--spectra-post-row-gap',
				'selector' => '.spectra-post-layout-grid .spectra-post-loop-wrapper, .spectra-post-layout-masonry .spectra-post-loop-wrapper',
				'default'  => '20px',
			),
			'slidesPerView'                   => array(),
			'spaceBetween'                    => array(),
			'arrowSize'                       => array(
				'property' => '--spectra-carousel-arrow-size',
				'selector' => '.spectra-post-layout-carousel',
				'default'  => '20px',
			),
			'arrowDistance'                   => array(
				'property' => '--spectra-carousel-arrow-distance',
				'selector' => '.spectra-post-layout-carousel',
				'default'  => '-20px',
			),
			'paginationTopMargin'             => array(
				'property' => '--spectra-carousel-pagination-margin-top',
				'selector' => '.spectra-post-layout-carousel',
				'default'  => '-15px',
			),
		),
		'core/image'                           => array(
			'aspectRatio' => array(
				'property' => 'aspect-ratio',
				'selector' => ' img',
			),
			'width'       => array(
				'property' => 'width',
				'selector' => ' img',
			),
			'height'      => array(
				'property' => 'height',
				'selector' => ' img',
			),
			'scale'       => array(
				'property'  => 'object-fit',
				'selector'  => ' img',
				'formatter' => 'format_image_scale',
			),
		),
	);

	/**
	 * Get responsive attributes for a specific block.
	 *
	 * @since 3.0.0
	 * @param string $block_name The name of the block.
	 * @return array<string> List of responsive attribute names.
	 */
	public static function get_responsive_attributes( string $block_name ): array {
		// Cross-plugin extension point — spectra_ prefix is intentional; spectra-blocks-pro hooks into this filter.
		$attr_definitions = apply_filters( 'spectra_blocks_responsive_attr_definitions', self::ATTR_DEFINITIONS );

		return array_keys( $attr_definitions[ $block_name ] ?? array() );
	}

	/**
	 * Whether any band of the block configures an overlay image.
	 *
	 * Mirrors the controller's `has-container-overlay` condition, read from the
	 * per-device store so the answer is the same at every band.
	 *
	 * @since 1.0.7
	 * @param array<string, mixed> $block_attrs The block's full attributes.
	 * @return bool True when some band has Overlay Type "image" with an image.
	 */
	private static function has_overlay_on_any_band( array $block_attrs ): bool {
		$store    = isset( $block_attrs['responsiveControls'] ) && is_array( $block_attrs['responsiveControls'] ) ? $block_attrs['responsiveControls'] : array();
		$layers   = array_values( array_filter( $store, 'is_array' ) );
		$layers[] = $block_attrs;

		foreach ( $layers as $layer ) {
			if ( 'image' === ( $layer['overlayType'] ?? '' ) && ! empty( $layer['overlayImage']['url'] ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Generate CSS for a block's attributes.
	 *
	 * @since 3.0.0
	 * @param string               $block_name The block name/type.
	 * @param array<string, mixed> $attrs The block attributes.
	 * @param string               $selector The base CSS selector for the block.
	 * @param string               $background_selector Optional. Low-specificity selector for background CSS. Defaults to empty string.
	 * @param array                $block_attrs Optional. The block attributes. Defaults to empty array.
	 * @return string Generated CSS rules.
	 */
	public static function generate_css(
		string $block_name,
		array $attrs,
		string $selector,
		string $background_selector = '',
		array $block_attrs = array()
	): string {
		// Cross-plugin extension point — spectra_ prefix is intentional; spectra-blocks-pro hooks into this filter.
		$attr_definitions = apply_filters( 'spectra_blocks_responsive_attr_definitions', self::ATTR_DEFINITIONS );

		// Return empty string if no definitions exist for this block.
		if ( ! isset( $attr_definitions[ $block_name ] ) ) {
			return '';
		}

		// Make attributes globally available for formatters.
		global $current_block_attrs; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- internal formatter state
		$current_block_attrs = $attrs; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- internal formatter state

		$css_rules = array();
		$defs      = $attr_definitions[ $block_name ];

		/*
		 * A container's Width only applies at the default alignment. Wide and
		 * full containers take their width from the alignment, and the editor
		 * already ignores `width` for them (getContainerSizeStyles() in
		 * render.js). Emitting it here too kept a width set before the
		 * alignment was changed: a 500px container switched to Full rendered
		 * 500px wide on the front end while the canvas showed it full width.
		 */
		if ( 'spectra/container' === $block_name && is_array( $defs ) && in_array( $block_attrs['align'] ?? '', array( 'wide', 'full' ), true ) ) {
			unset( $defs['width'] );
		}

		/*
		 * A full container is never clamped by its Max Width either: the editor
		 * forces `max-width: none !important` on it (class-global-styles-bridge.php)
		 * and the front-end stylesheet sets `max-width: none` (common.scss), but
		 * this per-block rule outranked the stylesheet. The theme's full-width
		 * breakout margins then left an 800px box pinned to the left edge while
		 * the canvas showed it edge to edge. Wide containers keep their Max
		 * Width, as the editor does.
		 */
		if ( 'spectra/container' === $block_name && is_array( $defs ) && 'full' === ( $block_attrs['align'] ?? '' ) ) {
			unset( $defs['maxWidth'] );
		}

		/*
		 * Turning text shadow OFF for one device has to emit an explicit reset.
		 * The base layer is unqueried — it applies at every width — so a band
		 * that simply generates nothing leaves the wider shadow showing, and
		 * "disable on mobile" appeared to do nothing at all. The reset is only
		 * needed when some other layer actually enables a shadow.
		 */
		if ( 'spectra/content' === $block_name && empty( $attrs['enableTextShadow'] ) ) {
			$store = isset( $block_attrs['responsiveControls'] ) && is_array( $block_attrs['responsiveControls'] )
				? $block_attrs['responsiveControls']
				: array();

			foreach ( $store as $device_bucket ) {
				if ( is_array( $device_bucket ) && ! empty( $device_bucket['enableTextShadow'] ) ) {
					$css_rules[] = array(
						'selector'   => '',
						'style_attr' => 'text-shadow: none;',
					);
					break;
				}
			}
		}

		// Special handling for spectra/content text shadow.
		if ( 'spectra/content' === $block_name && isset( $attrs['enableTextShadow'] ) && $attrs['enableTextShadow'] ) {
			// Text shadow settings.

			/*
			 * A shadow with no colour is the text's own colour, not no shadow.
			 *
			 * Blur and the offsets have always defaulted, but the colour was
			 * required: with it empty this emitted nothing at all. The panel
			 * offers the toggle and the three sliders without asking for a
			 * colour, so "enable Text Shadow, drag X / Y / Blur" — the obvious
			 * way to use it — produced no CSS on any device, and the shadow
			 * looked broken on Desktop and Mobile alike. Defaulting to
			 * `currentColor` makes every state the panel can express
			 * renderable, and matches what the offsets already do.
			 */
			$text_shadow_color    = $attrs['textShadowColor'] ?? '';
			$text_shadow_color    = '' !== $text_shadow_color ? $text_shadow_color : 'currentColor';
			$text_shadow_blur     = $attrs['textShadowBlur'] ?? 2;
			$text_shadow_offset_x = $attrs['textShadowOffsetX'] ?? 1;
			$text_shadow_offset_y = $attrs['textShadowOffsetY'] ?? 1;

			// Generate text shadow CSS.
			if ( ! empty( $text_shadow_color ) ) {
				$offset_x = $text_shadow_offset_x . 'px';
				$offset_y = $text_shadow_offset_y . 'px';
				$blur     = $text_shadow_blur . 'px';

				$text_shadow_css = "{$offset_x} {$offset_y} {$blur} {$text_shadow_color}";

				// Use style_attr to ensure text-shadow is not filtered out by WordPress Style Engine.
				$css_rules[] = array(
					'selector'   => '',
					'style_attr' => 'text-shadow: ' . $text_shadow_css . ';',
				);
			}
		}

		// Special handling for spectra/modal-popup-content conditional height logic.
		if ( 'spectra/modal-popup-content' === $block_name ) {
			$content_height       = $attrs['contentHeight'] ?? 'custom';
			$container_width      = $attrs['containerWidth'] ?? '600px';
			$container_height     = $attrs['containerHeight'] ?? 'auto';
			$max_container_height = $attrs['maxContainerHeight'] ?? '';

			$declarations = array(
				'width'     => $container_width ? $container_width : '600px',
				'max-width' => '100%',
			);

			/*
			 * Content Height is per device, so a band that switches to Auto must
			 * SAY so. This used to emit `height => ''` for Auto, which the style
			 * engine drops — the band then contributed no height at all and the
			 * base band's fixed height kept applying, so a popup set to Custom
			 * 500px on Desktop and Auto on Mobile stayed 500px tall on phones.
			 * `height: auto` is the reset the band needs; the base band emits it
			 * too, harmlessly, when the popup is Auto everywhere.
			 */
			if ( 'custom' === $content_height ) {
				$declarations['height'] = $container_height ? $container_height : 'auto';
			} else {
				$declarations['height'] = 'auto';

				if ( '' !== $max_container_height ) {
					$declarations['max-height'] = $max_container_height;
				}
			}

			$css_rules[] = array(
				'selector'     => $selector,
				'declarations' => $declarations,
			);
		}

		// Special handling for spectra/separator responsive attributes.
		if ( 'spectra/separator' === $block_name ) {
			$separator_width  = $attrs['separatorWidth'] ?? '100%';
			$separator_height = $attrs['separatorHeight'] ?? '3px';
			$separator_size   = $attrs['separatorSize'] ?? '5px';
			$separator_style  = $attrs['separatorStyle'] ?? 'solid';
			$separator_align  = $attrs['separatorAlign'] ?? 'center';

			// Check if it's a custom SVG style.
			$is_custom_svg = in_array( $separator_style, array( 'rectangles', 'parallelogram', 'slash', 'leaves' ), true );

			// Wrapper alignment (justify-content) - matches controller.php logic.
			$css_rules[] = array(
				'selector'     => $selector,
				'declarations' => array(
					'justify-content' => 'left' === $separator_align ? 'flex-start' : ( 'right' === $separator_align ? 'flex-end' : 'center' ),
				),
			);

			// Separator line declarations - only responsive layout properties.
			$declarations = array(
				'width'                      => $separator_width,
				'--spectra-separator-size'   => $separator_size,
				'--spectra-separator-height' => $separator_height,
				'margin-left'                => 'left' === $separator_align ? '0' : 'auto',
				'margin-right'               => 'left' === $separator_align ? 'auto' : ( 'right' === $separator_align ? '0' : 'auto' ),
			);

			// Generate custom SVG pattern with black color for mask.
			$encoded_color       = rawurlencode( 'black' );
			$custom_svg_patterns = array(
				'parallelogram' => "url(\"data:image/svg+xml,%3Csvg width='16' height='16' viewBox='0 0 16 16' fill='none' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M6.4 0H16L9.6 16H0L6.4 0Z' fill='{$encoded_color}'/%3E%3C/svg%3E\")",
				'rectangles'    => "url(\"data:image/svg+xml,%3Csvg width='8' height='16' viewBox='0 0 8 16' fill='none' xmlns='http://www.w3.org/2000/svg'%3E%3Crect width='8' height='16' fill='{$encoded_color}'/%3E%3C/svg%3E\")",
				'slash'         => "url(\"data:image/svg+xml,%3Csvg width='16' height='16' viewBox='0 0 16 16' fill='none' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M6.29312 16.9999L17 6.29302M14.2931 16.9999L17 14.293M-0.707031 15.9999L16.0002 -0.707153M8.00017 -0.707153L-0.706882 7.9999' stroke='{$encoded_color}'/%3E%3C/svg%3E\")",
				'leaves'        => "url(\"data:image/svg+xml,%3Csvg width='16' height='16' viewBox='0 0 16 16' fill='none' xmlns='http://www.w3.org/2000/svg'%3E%3Cg clip-path='url(%23clip0_2356_5631)'%3E%3Cpath d='M15 1C10.5 1 9 2.5 9 7C13.5 7 15 5.5 15 1Z' stroke='{$encoded_color}'/%3E%3Cpath d='M1 1C5.5 1 7 2.5 7 7C2.5 7 1 5.5 1 1Z' stroke='{$encoded_color}'/%3E%3Cpath d='M15 15C10.5 15 9 13.5 9 9C13.5 9 15 10.5 15 15Z' stroke='{$encoded_color}'/%3E%3Cpath d='M1 15C5.5 15 7 13.5 7 9C2.5 9 1 10.5 1 15Z' stroke='{$encoded_color}'/%3E%3C/g%3E%3Cdefs%3E%3CclipPath id='clip0_2356_5631'%3E%3Crect width='16' height='16' fill='white'/%3E%3C/clipPath%3E%3C/defs%3E%3C/svg%3E\")",
			);

			// Mask CSS string.
			$mask_css = '';

			// Color variable used by Spectra.
			$color_var = 'var(--spectra-separator-color, currentColor)';

			if ( $is_custom_svg ) {
				$declarations['height']           = $separator_height;
				$declarations['background-color'] = $color_var;
				$declarations['border-top']       = 'none';

				// Add masks via style_attr to bypass Style Engine filtering.
				$mask_url = isset( $custom_svg_patterns[ $separator_style ] ) ? $custom_svg_patterns[ $separator_style ] : '';
				if ( $mask_url ) {
					$mask_css .= "mask: {$mask_url};";
					$mask_css .= 'mask-repeat: repeat-x;';
					$mask_css .= 'mask-position: center;';
					$mask_css .= 'mask-size: var(--spectra-separator-size, 5px) 100%;';
					$mask_css .= "-webkit-mask: {$mask_url};";
					$mask_css .= '-webkit-mask-repeat: repeat-x;';
					$mask_css .= '-webkit-mask-position: center;';
					$mask_css .= '-webkit-mask-size: var(--spectra-separator-size, 5px) 100%;';
				}
			} elseif ( 'solid' === $separator_style ) {
				$declarations['height']           = $separator_height;
				$declarations['background-color'] = $color_var;
				$declarations['border-top']       = 'none';

				$mask_css = 'mask: none; -webkit-mask: none;';
			} else {
				// For border styles, use CSS variable for height that will be set by responsive controls.
				$declarations['border-top']       = "var(--spectra-separator-height, 3px) {$separator_style} {$color_var}";
				$declarations['background-color'] = 'transparent';
				$declarations['height']           = '0px';

				$mask_css = 'mask: none; -webkit-mask: none;';
			}

			$css_rules[] = array(
				'selector'     => $selector . ' .spectra-separator-line',
				'declarations' => $declarations,
			);

			if ( ! empty( $mask_css ) ) {
				$css_rules[] = array(
					'selector'   => $selector . ' .spectra-separator-line',
					'style_attr' => $mask_css,
				);
			}
		}

		// Special handling for spectra/container shape divider responsive attributes.
		if ( 'spectra/container' === $block_name ) {
			// Get topType and bottomType from original block_attrs (they don't change per device).
			$top_type    = $block_attrs['topType'] ?? 'none';
			$bottom_type = $block_attrs['bottomType'] ?? 'none';

			// Handle top shape divider dimensions.
			// Use direct child selector (>) to prevent targeting nested container shape dividers.
			if ( 'none' !== $top_type ) {
				$top_width  = ! empty( $attrs['topWidth'] ) ? $attrs['topWidth'] : '100%';
				$top_height = ! empty( $attrs['topHeight'] ) ? $attrs['topHeight'] : '100px';

				$top_declarations = array(
					'--spectra-shape-divider-top-width'  => $top_width,
					'--spectra-shape-divider-top-height' => $top_height,
				);

				$css_rules[] = array(
					'selector'     => $selector . ' > .spectra-container__shape-top svg',
					'declarations' => $top_declarations,
				);
			}

			// Handle bottom shape divider dimensions.
			// Use direct child selector (>) to prevent targeting nested container shape dividers.
			if ( 'none' !== $bottom_type ) {
				$bottom_width  = ! empty( $attrs['bottomWidth'] ) ? $attrs['bottomWidth'] : '100%';
				$bottom_height = ! empty( $attrs['bottomHeight'] ) ? $attrs['bottomHeight'] : '100px';

				$bottom_declarations = array(
					'--spectra-shape-divider-bottom-width' => $bottom_width,
					'--spectra-shape-divider-bottom-height' => $bottom_height,
				);

				$css_rules[] = array(
					'selector'     => $selector . ' > .spectra-container__shape-bottom svg',
					'declarations' => $bottom_declarations,
				);
			}

			// Handle responsive gradient angle/location overrides for normal gradient.
			$has_gradient_override = isset( $attrs['advBgGradientAngle'] ) || isset( $attrs['advBgGradientLocation1'] ) || isset( $attrs['advBgGradientLocation2'] );
			if ( $has_gradient_override ) {
				$base_gradient = \SpectraBlocks\Helpers\Core::get_advanced_gradient_value(
					$block_attrs['enableAdvBgGradient'] ?? true,
					$block_attrs['advBgGradient'] ?? '',
					$block_attrs['backgroundGradient'] ?? '',
					$block_attrs['enableAdvGradients'] ?? false
				);
				if ( ! empty( $base_gradient ) ) {
					$overridden = self::build_gradient_with_overrides(
						$base_gradient,
						isset( $attrs['advBgGradientAngle'] ) ? intval( $attrs['advBgGradientAngle'] ) : null,
						isset( $attrs['advBgGradientLocation1'] ) ? intval( $attrs['advBgGradientLocation1'] ) : null,
						isset( $attrs['advBgGradientLocation2'] ) ? intval( $attrs['advBgGradientLocation2'] ) : null
					);
					if ( $overridden ) {
						$css_rules[] = array(
							'selector'   => '::before',
							'style_attr' => 'background:' . $overridden . ' !important;',
						);
					}
				}
			}

			// Handle responsive gradient angle/location overrides for hover gradient.
			$has_hover_override = isset( $attrs['advBgGradientHoverAngle'] ) || isset( $attrs['advBgGradientHoverLocation1'] ) || isset( $attrs['advBgGradientHoverLocation2'] );
			if ( $has_hover_override ) {
				$base_hover_gradient = \SpectraBlocks\Helpers\Core::get_advanced_gradient_value(
					$block_attrs['enableAdvBgGradientHover'] ?? true,
					$block_attrs['advBgGradientHover'] ?? '',
					$block_attrs['backgroundGradientHover'] ?? '',
					$block_attrs['enableAdvGradients'] ?? false
				);
				if ( ! empty( $base_hover_gradient ) ) {
					$overridden_hover = self::build_gradient_with_overrides(
						$base_hover_gradient,
						isset( $attrs['advBgGradientHoverAngle'] ) ? intval( $attrs['advBgGradientHoverAngle'] ) : null,
						isset( $attrs['advBgGradientHoverLocation1'] ) ? intval( $attrs['advBgGradientHoverLocation1'] ) : null,
						isset( $attrs['advBgGradientHoverLocation2'] ) ? intval( $attrs['advBgGradientHoverLocation2'] ) : null
					);
					if ( $overridden_hover ) {
						$css_rules[] = array(
							'selector'   => ':hover::before',
							'style_attr' => 'background:' . $overridden_hover . ' !important;',
						);
					}
				}
			}
		}

		foreach ( $defs as $attr => $def ) {
			// The key being painted, for formatters whose behaviour depends on
			// which attribute a value came from (`format_colour` resolves a
			// palette slug only for the attributes core stores one in).
			if ( is_array( $def ) ) {
				$def['attribute'] = $attr;
			}

			// Get attribute value or use default if not set.
			$value = isset( $attrs[ $attr ] ) ? $attrs[ $attr ] : ( $def['default'] ?? null );

			// `reset_only` defaults exist for cross-breakpoint RESET
			// semantics — they must not emit when the attribute is
			// authored on NO breakpoint at all (an unauthored per-block
			// `height: auto` at (0,4,0) overrides author/source CSS).
			// Render-defaults (google-map 400px, button svg 16px) keep
			// the original always-emit behaviour.
			if (
				null !== $value
				&& ! isset( $attrs[ $attr ] )
				&& ! empty( $def['reset_only'] )
				&& ! self::attr_authored_on_any_device( $attr, $block_attrs )
			) {
				$value = null;
			}

			// Skip if value is null (no attribute and no default).
			if ( null === $value && ! isset( $def['formatter'] ) ) {
				continue;
			}

			// Handle formatted attributes (complex values that need processing).
			if ( isset( $def['formatter'] ) ) {
				$formatter = $def['formatter'];
				$formatted = null;

				// Convert string formatter to callable if it's a method in this class.
				if ( is_string( $formatter ) && method_exists( __CLASS__, $formatter ) ) {
					$formatter = array( __CLASS__, $formatter );
					// Pass special parameters for specific formatters.
					if ( 'format_background' === $formatter[1] && ! empty( $background_selector ) ) {
						$formatted = call_user_func( $formatter, $value, $def, $background_selector, $block_attrs );
					} elseif ( 'format_slider_height' === $formatter[1] ) {
						$formatted = call_user_func( $formatter, $value, $def, $selector );
					} elseif ( 'format_slider_arrow_distance' === $formatter[1] ) {
						$formatted = call_user_func( $formatter, $value, $def, $selector );
					} elseif ( 'format_popup_builder_height' === $formatter[1] ) {
						$formatted = call_user_func( $formatter, $value, $def, $selector, $block_attrs );
					} else {
						$formatted = call_user_func( $formatter, $value, $def, $block_attrs );
					}
				} elseif ( is_callable( $formatter ) ) {
					$formatted = call_user_func( $formatter, $value, $def );
				}

				// Skip if formatter was invalid or returned null.
				if ( null === $formatted ) {
					continue;
				}

				if ( is_array( $formatted ) ) {
					// Handle single rule or multiple rules returned by formatter.
					if ( isset( $formatted['selector'] ) && ( isset( $formatted['declarations'] ) || isset( $formatted['style_attr'] ) ) ) {
						$css_rules[] = $formatted;
					} elseif ( isset( $formatted[0] ) && is_array( $formatted[0] ) && isset( $formatted[0]['selector'] ) ) {
						// Multiple rules - add them all.
						foreach ( $formatted as $rule ) {
							$css_rules[] = $rule;
						}
					} else {
						$css_rules[] = array(
							'selector'     => self::build_full_selector( $selector, $def ),
							'declarations' => $formatted,
						);
					}
					continue;
				}

				// Single property formatters return a formatted value.
				$value = $formatted;
			}

			// Skip if no CSS property is defined for this attribute.
			if ( ! isset( $def['property'] ) ) {
				continue;
			}

			// Add standard CSS rule.
			// WP Style Engine requires string values — cast numeric values to string.
			$string_value = is_string( $value ) ? $value : (string) $value;
			if ( is_array( $def['property'] ) ) {
				$declarations = array();
				foreach ( $def['property'] as $property ) {
					$declarations[ $property ] = $string_value;
				}
				$css_rules[] = array(
					'selector'     => self::build_full_selector( $selector, $def ),
					'declarations' => $declarations,
				);
				continue;
			} else {
				$css_rules[] = array(
					'selector'     => self::build_full_selector( $selector, $def ),
					'declarations' => array(
						$def['property'] => $string_value,
					),
				);
			}
		}

		// Separate rules with style_attr from regular rules.
		$style_attr_css = '';
		$regular_rules  = array();

		/*
		 * Container overlay image, per band.
		 *
		 * The stylesheet paints the overlay with
		 * `.has-container-overlay:not(.has-video-background)::after`. Those
		 * classes are emitted once per ELEMENT from the union of every band's
		 * background type, so a video at any one breakpoint carries
		 * `.has-video-background` at every width and the overlay never paints —
		 * including at breakpoints whose background is an image. The overlay
		 * is a per-band concern, so the band paints it: a non-video band gets
		 * the overlay rules directly, a video band hides the pseudo-element.
		 * The variables (`--spectra-overlay-*`) are already emitted per band.
		 */
		if ( 'spectra/container' === $block_name && self::has_overlay_on_any_band( $block_attrs ) ) {
			$band_background = isset( $attrs['background'] ) && is_array( $attrs['background'] ) ? $attrs['background'] : array();

			if ( 'video' === ( $band_background['type'] ?? '' ) ) {
				$css_rules[] = array(
					'selector'   => '::after',
					'style_attr' => 'display: none;',
				);
			} else {
				$css_rules[] = array(
					'selector'   => '',
					'style_attr' => 'position: relative; isolation: isolate;',
				);
				$css_rules[] = array(
					'selector'   => '::after',
					'style_attr' => 'content: ""; display: block; position: absolute; top: 0; left: 0; right: 0; bottom: 0; background-image: var(--spectra-overlay-image, none); background-position: var(--spectra-overlay-position, center); background-attachment: var(--spectra-overlay-attachment, scroll); background-repeat: var(--spectra-overlay-repeat, no-repeat); background-size: var(--spectra-overlay-size, cover); opacity: var(--spectra-overlay-opacity-value, 0); pointer-events: none; z-index: 1; border-radius: inherit; mix-blend-mode: var(--spectra-overlay-blend-mode, normal); background-blend-mode: var(--spectra-overlay-blend-mode, normal);',
				);

				/*
				 * Lift the container's own children above the overlay — but NOT
				 * the video wrapper, which belongs BEHIND them.
				 *
				 * The wrapper is a direct child too, and it is positioned by
				 * `absolute; inset: 0` so it fills the container. Sweeping it up
				 * with the content made it `position: relative`, which collapsed
				 * it to height 0: a container with an image at base and a video
				 * at Mobile played that video at 290x0 and showed nothing on
				 * phones. Only breakpoints carrying the overlay emitted this, so
				 * the failure looked mobile-specific while the cause sat in the
				 * base band. The static twin of this rule and the two in
				 * `format_background()` all exclude it; this one did not.
				 */
				$css_rules[] = array(
					'selector'   => ' > *:not(.spectra-container__shape):not(.spectra-background-video__wrapper)',
					'style_attr' => 'position: relative; z-index: 2;',
				);
			}
		}

		/* @var array<int, array<string, mixed>> $css_rules */ // phpcs:ignore Squiz.Commenting.InlineComment.InvalidEndChar
		foreach ( $css_rules as $rule ) {
			if ( isset( $rule['style_attr'] ) ) {
				// Handle rules with style_attr directly.
				$full_selector   = self::compose_selector( $selector, (string) ( $rule['selector'] ?? '' ) );
				$style_attr_css .= $full_selector . '{' . $rule['style_attr'] . '}';
			} else {
				$regular_rules[] = $rule;
			}
		}

		// Generate optimized CSS using WordPress Style Engine for regular rules.
		$style_engine_css = '';
		if ( ! empty( $regular_rules ) ) {
			$style_engine_css = wp_style_engine_get_stylesheet_from_css_rules(
				$regular_rules,
				array(
					'prettify' => false, // Output minified CSS.
				)
			);
		}

		// Combine both CSS outputs.
		return $style_engine_css . $style_attr_css;
	}

	/**
	 * Build full CSS selector with optional parts from definition.
	 *
	 * @param string $base_selector The base CSS selector.
	 * @param array  $def The attribute definition.
	 * @return string Complete CSS selector.
	 */
	private static function build_full_selector( string $base_selector, array $def ): string {
		$selector = $def['selector'] ?? '';
		$state    = $def['state'] ?? '';

		if ( '' === trim( $selector ) ) {
			return self::compose_selector( $base_selector, $state );
		}

		// A descendant selector's leading space is significant and `trim()` eats it.
		$needs_space = 0 === strpos( $selector, ' ' );
		$combined    = array();

		foreach ( self::split_selector_list( $selector ) as $part ) {
			if ( $needs_space && 0 !== strpos( $part, ' ' ) ) {
				$part = ' ' . $part;
			}

			$combined[] = self::compose_selector( $base_selector, $part . $state );
		}

		return implode( ', ', $combined );
	}

	/**
	 * Join a suffix onto a base selector, distributing it across a selector list.
	 *
	 * A suffix appended to a comma-separated selector binds to the LAST item
	 * only: `'.a, .b' . ':hover'` is `.a, .b:hover`, which leaves `.a`
	 * unconditional. Blocks whose base selector is a list therefore painted
	 * every state at rest.
	 *
	 * Measured on `spectra-pro/loop-builder-child-filter-button`, whose base
	 * selector arrives from `spectra_blocks_responsive_css_selector` as the
	 * button plus its siblings — filter buttons are generated per term, so the
	 * rule has to reach all of them. Its hover and active colours applied to an
	 * unhovered, inactive button.
	 *
	 * @since 1.0.13
	 * @param string $base_selector The block's selector, possibly a list.
	 * @param string $suffix        Suffix to append to each item — a state, a descendant, or both.
	 * @return string The composed selector.
	 */
	private static function compose_selector( string $base_selector, string $suffix ): string {
		if ( '' === $suffix ) {
			return $base_selector;
		}

		$bases = self::split_selector_list( $base_selector );

		if ( count( $bases ) < 2 ) {
			return $base_selector . $suffix;
		}

		return implode(
			', ',
			array_map(
				static function ( $base ) use ( $suffix ) {
					return $base . $suffix;
				},
				$bases
			)
		);
	}

	/**
	 * Split a selector list on its top-level commas.
	 *
	 * `explode( ',', … )` is wrong here: a comma inside `:where()`, `:not()`,
	 * `:is()` or an attribute value is part of one selector, not a separator.
	 * `spectra/button` alone ships `:where(div, button, a)`, which a naive split
	 * would tear into three broken fragments.
	 *
	 * @since 1.0.13
	 * @param string $selector The selector, possibly a list.
	 * @return array<int, string> The trimmed items; a single empty string when there are none.
	 */
	private static function split_selector_list( string $selector ): array {
		$parts  = array();
		$buffer = '';
		$depth  = 0;
		$quote  = '';
		$length = strlen( $selector );

		for ( $i = 0; $i < $length; $i++ ) {
			$char = $selector[ $i ];

			if ( '' !== $quote ) {
				$buffer .= $char;

				if ( $char === $quote && ( 0 === $i || '\\' !== $selector[ $i - 1 ] ) ) {
					$quote = '';
				}

				continue;
			}

			if ( "'" === $char || '"' === $char ) {
				$quote   = $char;
				$buffer .= $char;
				continue;
			}

			if ( '(' === $char || '[' === $char ) {
				++$depth;
			} elseif ( ')' === $char || ']' === $char ) {
				$depth = max( 0, $depth - 1 );
			}

			if ( ',' === $char && 0 === $depth ) {
				$parts[] = $buffer;
				$buffer  = '';
				continue;
			}

			$buffer .= $char;
		}

		$parts[] = $buffer;

		$parts = array_values(
			array_filter(
				array_map( 'trim', $parts ),
				static function ( $part ) {
					return '' !== $part;
				}
			)
		);

		return empty( $parts ) ? array( '' ) : $parts;
	}

	/**
	 * Flatten a shadow object into a CSS shadow string.
	 *
	 * `shadowHover` is stored as `{x, y, blur, spread, color}` and each block
	 * flattens it before painting. The generator has to flatten it the SAME way
	 * per breakpoint, or a band emits the raw array and the browser drops the
	 * declaration — a shadow that works on desktop and silently vanishes on
	 * mobile. Kept byte-identical to the controllers' `sprintf()`.
	 *
	 * A shadow with no colour is not a shadow: both the controller and
	 * `render.js` bail on an empty colour, so this returns null to match rather
	 * than emitting `0px 4px 8px 0px `.
	 *
	 * RETURNS A RAW RULE, NOT A VALUE — deliberately.
	 *
	 * The obvious shape is `'property' => '--spectra-shadow-hover'` and a string
	 * return, letting the Style Engine emit the declaration. It silently drops
	 * it. `wp_style_engine_get_stylesheet_from_css_rules()` sanitises custom
	 * property VALUES and discards anything containing a colour function —
	 * measured on 7.1:
	 *
	 *   `0px 4px 8px 0px red`              -> emitted
	 *   `0px 4px 8px 0px #123456`          -> emitted
	 *   `0px 4px 8px 0px rgb(10, 20, 30)`  -> DROPPED
	 *   `0px 4px 8px 0px rgba(1, 2, 3, .5)`-> DROPPED
	 *
	 * The editor's own colour picker emits `rgb()` for any non-preset colour,
	 * and this block's default hover shadow is `rgba(0,0,0,0.2)`, so the common
	 * case is the dropped one — and it fails silently, with the rule simply
	 * absent. `style_attr` bypasses the engine, which is what the gradient and
	 * background paths in this class already do for the same reason.
	 *
	 * AND IT EMITS `box-shadow`, NOT A CUSTOM PROPERTY.
	 *
	 * The blocks paint these through a custom property that a class-gated rule
	 * consumes — `.spectra-box-shadow { box-shadow: var(--spectra-box-shadow) }`.
	 * That cannot survive the move to per-device, because registering an
	 * attribute as responsive STRIPS it from the root before render: measured,
	 * `$attributes['shadowHover']` is unset by the time `controller.php` runs.
	 * The controller therefore cannot emit the hook class, and a variable with
	 * no matching rule paints nothing — the value reaches the page and is never
	 * read.
	 *
	 * So the rule is emitted whole. `!important` matches what the stylesheet it
	 * replaces already used, so specificity against themes is unchanged.
	 *
	 * @since 1.0.13
	 * @param mixed                $val The stored shadow — object, or an already-flattened string.
	 * @param array<string, mixed> $def The attribute definition; `state` names the selector suffix.
	 * @return array<string, string>|null A raw rule for the block root, or null.
	 */
	private static function format_shadow( $val, $def = array() ) {
		// `$def` is free-form, so narrow rather than trust it — an array or null
		// here would otherwise reach `shadow_rule()` as a selector suffix.
		$state = isset( $def['state'] ) && is_string( $def['state'] ) ? $def['state'] : '';

		/*
		 * Container stores an already-flattened CSS string; Button stores the
		 * object. Both arrive here, so both are handled.
		 */
		if ( is_string( $val ) ) {
			return '' !== trim( $val ) && 'none' !== $val ? self::shadow_rule( $val, $state ) : null;
		}

		if ( ! is_array( $val ) ) {
			return null;
		}

		$color = $val['color'] ?? '';
		if ( ! is_string( $color ) || '' === trim( $color ) ) {
			return null;
		}

		return self::shadow_rule(
			sprintf(
				'%dpx %dpx %dpx %dpx %s',
				isset( $val['x'] ) ? intval( $val['x'] ) : 0,
				isset( $val['y'] ) ? intval( $val['y'] ) : 4,
				isset( $val['blur'] ) ? intval( $val['blur'] ) : 8,
				isset( $val['spread'] ) ? intval( $val['spread'] ) : 0,
				$color
			),
			$state
		);
	}

	/**
	 * Wrap a flattened shadow in a raw rule on the block root.
	 *
	 * @since 1.0.13
	 * @param string $shadow The flattened CSS shadow value.
	 * @param string $state  Selector suffix — `:hover` for a hover shadow.
	 * @return array<string, string> A rule the caller appends to `$css_rules`.
	 */
	private static function shadow_rule( string $shadow, string $state ): array {
		return array(
			'selector'   => $state,
			'style_attr' => 'box-shadow:' . $shadow . ' !important;',
		);
	}

	/**
	 * Emit a per-device hover border colour out of the stored border object.
	 *
	 * `borderHover` is an object, but only `color` is ever painted: the blocks
	 * deliberately leave width and style to core's own border support, which is
	 * already per-device. So this lifts the one member out and hands it to
	 * `format_colour()`, which owns the colour validation, the refusal of values
	 * carrying `;{}`, and the comma-list split that turns `:focus, :hover` into
	 * one correctly scoped rule each.
	 *
	 * Delegating rather than emitting here keeps the Style Engine bypass in one
	 * place. A hover border colour is almost always `rgb()`, straight from the
	 * editor's picker, and the engine drops those -- the measurement is written
	 * up on `format_colour()`.
	 *
	 * WHY THE DECLARATION IS EMITTED WHOLE.
	 *
	 * Registering an attribute as responsive strips it from the root before
	 * render, so `controller.php` never sees `borderHover` and never adds the
	 * `.spectra-border-hover` class that its stylesheet rule waits for. That
	 * rule is unreachable from here on, which is why the colour is painted
	 * directly instead of through `--spectra-border-hover-color`. `!important`
	 * is kept so specificity against a theme matches the rule it replaces.
	 *
	 * @since 1.0.17
	 * @param mixed                $val   The stored border object, or a bare colour string.
	 * @param array<string, mixed> $def   The attribute definition; carries `property` and `selector`.
	 * @param array<string, mixed> $attrs All attributes of the block being painted.
	 * @return array<string, string>|array<int, array<string, string>>|null A rule, a list of
	 *         them when the selector is a comma list, or null when there is nothing to paint.
	 */
	private static function format_border_hover_colour( $val, $def = array(), $attrs = array() ) {
		$colour = is_array( $val ) ? ( $val['color'] ?? '' ) : $val;
		$rules  = self::format_colour( $colour, $def, $attrs );

		if ( null === $rules ) {
			return null;
		}

		/*
		 * Kept `!important` so the rule outranks a rest border colour core
		 * paints inline or through a preset class, exactly as the gated rule it
		 * replaces did; `format_colour()` itself never adds importance.
		 */
		$important = static function ( array $rule ): array {
			$rule['style_attr'] = preg_replace( '/;$/', ' !important;', (string) ( $rule['style_attr'] ?? '' ) );
			return $rule;
		};

		if ( isset( $rules['style_attr'] ) ) {
			return $important( $rules );
		}

		$out = array();
		foreach ( $rules as $rule ) {
			if ( is_array( $rule ) ) {
				$out[] = $important( $rule );
			}
		}

		return $out;
	}

	/**
	 * Format SVG size value for CSS.
	 *
	 * Sets both width and height properties for SVG elements.
	 *
	 * The value goes through `format_length()` because the blocks that use this
	 * do not agree on storage: `spectra-pro/form-icon` keeps a full CSS length
	 * (`16px`) while `spectra-pro/mega-menu` keeps a bare number (`12`). Emitting
	 * the bare number produced `width:12`, which is not a length and was dropped
	 * by the parser, so a band silently did nothing.
	 *
	 * @param mixed $val The size value.
	 * @return array CSS properties for SVG sizing, empty when there is nothing to paint.
	 */
	private static function format_svg_size( $val ): array {
		$length = self::format_length( $val );

		if ( null === $length ) {
			return array();
		}

		return array(
			'width'  => $length,
			'height' => $length,
		);
	}

	/**
	 * Emit a per-device colour as a real CSS declaration.
	 *
	 * TWO REASONS THIS IS NOT THE ORDINARY `'property'` PATH.
	 *
	 * 1. The WordPress Style Engine DROPS any value containing a colour
	 *    function. Measured on 7.1.1, for real properties as well as custom
	 *    properties:
	 *
	 *        background-color: red               -> emitted
	 *        background-color: #123456           -> emitted
	 *        background-color: rgb(10, 20, 30)   -> DROPPED
	 *        background-color: rgba(1, 2, 3, .5) -> DROPPED
	 *
	 *    The editor's colour picker emits `rgb()` for every non-preset colour,
	 *    so the common case fails, silently, with the declaration simply absent.
	 *    `style_attr` bypasses the engine; the gradient and background paths in
	 *    this class already do the same, undocumented, presumably for this.
	 *
	 * 2. The value cannot be emitted as `--spectra-background-color` either.
	 *    That variable is read back by `.spectra-background-color { … }`, and
	 *    the class is emitted by the block's controller from the ROOT attribute
	 *    — which `remove_conflicting_core_attributes()` unsets for anything
	 *    registered as responsive. The variable would reach the page and never
	 *    be read. So the real property is emitted instead.
	 *
	 * The property comes from the definition and is REQUIRED: this emits `color`,
	 * `fill`, `background-color` and `opacity` across the batch, and guessing
	 * from the attribute name would be wrong often enough to matter — Spectra has
	 * `iconColor` painting `fill` on one block and `color` on another.
	 *
	 * `background-color` rather than the `background` shorthand wherever a block's
	 * own stylesheet uses the shorthand: the shorthand also resets
	 * `background-image`, which would wipe a gradient or image set alongside.
	 *
	 * The returned `selector` is a SUFFIX, not a full selector: rules carrying a
	 * `style_attr` are emitted as `$selector . $rule['selector']`, so returning
	 * the scoped selector here would produce `.sel .sel select`. Caught by the
	 * Pro case, which asserts the element each block paints on; the free case
	 * asserted only the declaration and missed it.
	 *
	 * @since 1.0.13
	 * @param mixed                $val   The stored colour.
	 * @param array<string, mixed> $def   The attribute definition; `property` is required.
	 * @param array<string, mixed> $attrs The block's attributes.
	 * @return array<string, string>|array<int, array<string, string>>|null One CSS
	 *         rule, a list of them when the selector is a comma list, or null when
	 *         there is nothing to paint.
	 */
	private static function format_colour( $val, $def = array(), $attrs = array() ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		$property = $def['property'] ?? '';

		if ( '' === $property ) {
			return null;
		}

		if ( 'opacity' === $property && is_numeric( $val ) ) {
			/*
			 * `opacity` is the one numeric member of this family. Gated on the
			 * property rather than on the value: without the gate a bare `123`
			 * was accepted as `background-color: 123`, which is not a colour and
			 * is dropped by the parser. Caught by `test_empty_emits_nothing()`.
			 */
			$colour = (string) $val;
		} elseif ( is_string( $val ) && '' !== trim( $val ) ) {
			$colour = trim( $val );
		} else {
			return null;
		}

		/*
		 * `style_attr` is emitted raw, so a value carrying `;` or `{}` could
		 * close this declaration and open another. Colours never need those
		 * characters, so anything containing them is refused rather than
		 * escaped — there is no legitimate value to preserve.
		 */
		if ( preg_match( '/[;{}<>]|\/\*/', $colour ) ) {
			return null;
		}

		$colour = self::resolve_palette_slug( $colour, $def );

		$suffix = ( $def['selector'] ?? '' ) . ( $def['state'] ?? '' );

		/*
		 * A COMMA LIST becomes one rule per part.
		 *
		 * Spectra's stylesheets routinely write a state as `&:focus, &:hover`,
		 * so a single colour belongs on both. Emission concatenates the block's
		 * scoped selector with whatever a rule carries, which would turn
		 * `:focus, :hover` into `.block:focus, :hover` — the second part losing
		 * its scope and matching every hovered element on the page. Splitting
		 * here keeps each part scoped.
		 */
		$style_attr = $property . ':' . $colour . ';';
		$parts      = array_values(
			array_filter(
				array_map( 'trim', explode( ',', $suffix ) ),
				static function ( $part ) {
					return '' !== $part;
				}
			)
		);

		if ( count( $parts ) > 1 ) {
			/*
			 * `trim()` above eats the descendant combinator, which is load
			 * bearing: ` .child` and `.child` are different selectors — the
			 * first matches a descendant, the second an element carrying both
			 * classes. When the suffix is a descendant, EVERY part is one, so
			 * the space goes back on all of them and not just the first.
			 */
			$combinator = ' ' === substr( $suffix, 0, 1 ) ? ' ' : '';
			$rules      = array();

			foreach ( $parts as $part ) {
				$rules[] = array(
					'selector'   => $combinator . $part,
					'style_attr' => $style_attr,
				);
			}

			return $rules;
		}

		return array(
			'selector'   => $suffix,
			'style_attr' => $style_attr,
		);
	}

	/**
	 * The attributes core stores a palette pick in as its SLUG.
	 *
	 * Core's colour support writes a palette pick to these as the slug and a
	 * custom pick to `style.color`; every other colour attribute registered
	 * here stores a CSS value. Resolution is limited to these two so a stored
	 * keyword that happens to share a name with a preset — core's default
	 * palette declares `black` and `white` — is never rewritten anywhere else.
	 *
	 * @since 1.0.17
	 * @var string[]
	 */
	private const CORE_SLUG_ATTRIBUTES = array( 'textColor', 'backgroundColor' );

	/**
	 * Palette slugs per site and theme, filled by `palette_slugs()`.
	 *
	 * @since 1.0.17
	 * @var array<string, array<string, true>>
	 */
	private static $palette_slugs = array();

	/**
	 * Resolve a palette slug to the preset property the theme defines for it.
	 *
	 * Core stores a palette pick as its SLUG — `textColor: 'vivid-cyan-blue'` —
	 * and paints it with a `has-vivid-cyan-blue-color` class rather than a
	 * value. Registering such an attribute here has
	 * `remove_conflicting_core_attributes()` strip it before the wrapper is
	 * built, so the class never appears and this generator is the only paint
	 * left. Emitted as the bare word, `color:vivid-cyan-blue` is not a colour
	 * and the parser drops it: the accordion's `textColor` lost its palette
	 * colour on the front end while the editor, which keeps core's class, still
	 * showed it.
	 *
	 * Resolved the way core itself resolves a slug: to the
	 * `--wp--preset--color--<slug>` property the theme's stylesheet declares,
	 * with the slug kebab-cased the way `WP_Theme_JSON` names the property —
	 * `base2` is declared as `--wp--preset--color--base-2`. Only a value on one
	 * of the attributes core stores a slug in is considered, and only a slug
	 * the theme declares is touched, so a keyword such as `transparent`, a
	 * named colour, a hex or a `var()` passes through as it always did, and a
	 * slug the theme does not know is left alone — on that theme the preset
	 * property would be undefined, so nothing is lost by not guessing.
	 *
	 * @since 1.0.17
	 * @param string               $colour The stored value, already trimmed and screened.
	 * @param array<string, mixed> $def    The attribute definition; `attribute` names the key being painted.
	 * @return string The preset `var()` for a known slug, otherwise `$colour` unchanged.
	 */
	private static function resolve_palette_slug( string $colour, array $def ): string {
		if ( ! in_array( $def['attribute'] ?? '', self::CORE_SLUG_ATTRIBUTES, true ) ) {
			return $colour;
		}

		if ( ! preg_match( '/^[A-Za-z0-9_-]+$/', $colour ) ) {
			return $colour;
		}

		$slugs = self::palette_slugs();

		if ( ! isset( $slugs[ $colour ] ) ) {
			return $colour;
		}

		$name = function_exists( '_wp_to_kebab_case' ) ? _wp_to_kebab_case( $colour ) : $colour;

		return "var(--wp--preset--color--{$name})";
	}

	/**
	 * The palette slugs the theme declares, keyed by slug.
	 *
	 * Read once per request, site and theme: `wp_get_global_settings()` merges
	 * theme.json with user global styles, which is not free, and this runs for
	 * every colour the generator paints. Keyed by site as well as stylesheet
	 * because the user palette is per site, so a request that renders two
	 * sites' content is never served the other site's slugs; and forgotten on
	 * `switch_theme` and `switch_blog` for the same reason.
	 *
	 * @since 1.0.17
	 * @return array<string, true> Slug map; empty when the theme declares none.
	 */
	private static function palette_slugs(): array {
		static $hooked = false;

		if ( ! $hooked && function_exists( 'add_action' ) ) {
			add_action( 'switch_theme', array( __CLASS__, 'reset_palette_slug_cache' ) );
			add_action( 'switch_blog', array( __CLASS__, 'reset_palette_slug_cache' ) );
			$hooked = true;
		}

		$key = ( function_exists( 'get_current_blog_id' ) ? get_current_blog_id() : 0 ) . '|' . ( function_exists( 'get_stylesheet' ) ? get_stylesheet() : '' );

		if ( isset( self::$palette_slugs[ $key ] ) ) {
			return self::$palette_slugs[ $key ];
		}

		$slugs    = array();
		$settings = function_exists( 'wp_get_global_settings' ) ? wp_get_global_settings( array( 'color', 'palette' ) ) : array();

		foreach ( is_array( $settings ) ? $settings : array() as $origin ) {
			foreach ( is_array( $origin ) ? $origin : array() as $preset ) {
				if ( is_array( $preset ) && isset( $preset['slug'] ) && is_string( $preset['slug'] ) && '' !== $preset['slug'] ) {
					$slugs[ $preset['slug'] ] = true;
				}
			}
		}

		self::$palette_slugs[ $key ] = $slugs;

		return $slugs;
	}

	/**
	 * Forget the cached palette slugs.
	 *
	 * Hooked to `switch_theme` and `switch_blog`. Also for anything that
	 * changes the palette mid-request through the `wp_theme_json_data_*`
	 * filters, tests included, after it has cleaned core's own cache with
	 * `wp_clean_theme_json_cache()`.
	 *
	 * @since 1.0.17
	 * @return void
	 */
	public static function reset_palette_slug_cache(): void {
		self::$palette_slugs = array();
	}

	/**
	 * Normalise a stored length into a CSS value.
	 *
	 * Blocks store these inconsistently: `barHeight` keeps a full CSS length,
	 * `barBorderRadius` an integer, `closeIconSize` a bare numeric string. Each
	 * block's controller appends its own unit, so the generator has to do the
	 * same or a band emits `9` where the base emitted `9px`.
	 *
	 * Returns null rather than a default when there is nothing stored, so an
	 * unauthored value emits no rule at all. `format_counter_margin()` answers
	 * `0px` in that case, which is why it is not reused here — a default emitted
	 * per block at the generator's specificity would override author CSS that
	 * previously won.
	 *
	 * @since 1.0.13
	 * @param mixed                $val The stored length.
	 * @param array<string, mixed> $def The attribute definition.
	 * @return string|null The CSS length, or null when there is nothing to paint.
	 */
	private static function format_length( $val, $def = array() ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		if ( is_null( $val ) || '' === $val ) {
			return null;
		}

		if ( is_string( $val ) && preg_match( '/(px|em|rem|%|vh|vw|ch|ex)$/', $val ) ) {
			return $val;
		}

		if ( ! is_numeric( $val ) ) {
			return null;
		}

		return $val . 'px';
	}

	/**
	 * Format counter margin values with px unit.
	 *
	 * Converts numeric margin values to CSS values with px unit.
	 *
	 * @since 3.0.0
	 *
	 * @param mixed $val The margin value (numeric).
	 * @param array $def The attribute definition (unused).
	 * @param array $block_attrs The block attributes (unused).
	 * @return string The formatted value with px unit.
	 */
	private static function format_counter_margin( $val, $def = array(), $block_attrs = array() ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		if ( is_null( $val ) ) {
			return '0px';
		}

		// If it's already a string with units, return as-is.
		if ( is_string( $val ) && preg_match( '/\d+(px|em|rem|%|vh|vw)$/', $val ) ) {
			return $val;
		}

		// Convert numeric value to px.
		return $val . 'px';
	}

	/**
	 * Format slider arrow distance for CSS.
	 *
	 * Sets the positioning of slider navigation arrows based on the distance value.
	 * Uses the base selector to ensure CSS is scoped to the specific slider instance,
	 * preventing conflicts when multiple sliders are on the same page.
	 *
	 * @since 3.0.0
	 *
	 * @param mixed  $val The distance value.
	 * @param array  $def The attribute definition.
	 * @param string $base_selector The scoped base selector for this block instance.
	 * @return array Array of CSS rule arrays.
	 */
	private static function format_slider_arrow_distance( $val, $def = array(), $base_selector = '' ): array {
		$val = is_null( $val ) ? '1px' : $val;
		return array(
			array(
				'selector'     => $base_selector . ' .swiper-button-prev',
				'declarations' => array(
					'left' => $val,
				),
			),
			array(
				'selector'     => $base_selector . ' .swiper-button-next',
				'declarations' => array(
					'right' => $val,
				),
			),
		);
	}

	/**
	 * Format slider pagination top margin for CSS.
	 *
	 * Sets CSS declarations based on the provided margin value.
	 *
	 * @since 3.0.0
	 *
	 * @param mixed $val The margin value.
	 * @return array CSS declarations.
	 */
	private static function format_slider_pagination_top_margin( $val ): array {
		$bottom_value = ! is_null( $val ) ? $val : '0%';

		// Return single rule with bottom property to match frontend CSS.
		return array(
			array(
				'selector'     => ' .swiper-pagination, .swiper-horizontal > .swiper-pagination-bullets, .swiper-pagination-bullets.swiper-pagination-horizontal, .swiper-pagination-custom, .swiper-pagination-fraction',
				'declarations' => array(
					'bottom' => $bottom_value,
				),
				'style_attr'   => 'bottom: ' . $bottom_value . ';',

			),
		);
	}

		/**
		 * Format slider height for CSS.
		 *
		 * Sets height on slides and min-height on slide content when slider has responsive height.
		 * Generates multiple CSS rules to handle both the slide height and content min-height.
		 * Uses the base selector to ensure CSS is scoped to the specific slider instance.
		 *
		 * @since 3.0.0
		 *
		 * @param mixed  $val The height value.
		 * @param array  $def The attribute definition.
		 * @param string $base_selector The scoped base selector for this block instance.
		 * @param array  $block_attrs The block attributes.
		 * @return array Array of CSS rule arrays.
		 */
	private static function format_popup_builder_height( $val, $def = array(), $base_selector = '', $block_attrs = array() ): array {
		$height_value = ! is_null( $val ) ? $val : 'auto';
		$rules        = array();

		$rules[] = array(
			'selector'     => $base_selector . ' .spectra-popup-builder__wrapper--banner',
			'declarations' => array(
				'height' => $height_value,
			),
		);

		if ( isset( $block_attrs['hasFixedHeight'] ) && $block_attrs['hasFixedHeight'] ) {
			$rules[] = array(
				'selector'     => $base_selector . ' .spectra-popup-builder__container.spectra-popup-builder__container--popup',
				'declarations' => array(
					'height' => $height_value,
				),
			);
			$rules[] = array(
				'selector'     => $base_selector . ' .spectra-popup-builder__container.spectra-popup-builder__container--banner',
				'declarations' => array(
					'height' => $height_value,
				),
			);
			$rules[] = array(
				'selector'     => $base_selector . ' .spectra-popup-builder__wrapper.spectra-popup-builder__wrapper--popup',
				'declarations' => array(
					'height' => $height_value,
				),
			);

		} else {
			$rules[] = array(
				'selector'     => $base_selector . ' .spectra-popup-builder__wrapper.spectra-popup-builder__wrapper--banner',
				'declarations' => array(
					'min-height' => $height_value,
					'height'     => 'auto',
				),
			);
			$rules[] = array(
				'selector'     => $base_selector . ' .spectra-popup-builder__container.spectra-popup-builder__container--popup',
				'declarations' => array(
					'max-height' => $height_value,
				),
			);
			$rules[] = array(
				'selector'     => $base_selector . ' .spectra-popup-builder__container.spectra-popup-builder__container--banner',
				'declarations' => array(
					'min-height' => $height_value,
				),
			);
			$rules[] = array(
				'selector'     => $base_selector . ' .spectra-popup-builder__wrapper.spectra-popup-builder__wrapper--popup',
				'declarations' => array(
					'max-height' => $height_value,
				),
			);

		}

		return $rules;
	}

	/**
	 * Format slider height for CSS.
	 *
	 * Sets height on the .swiper container and min-height on slider-child elements.
	 * Generates CSS rules that override default 250px min-height with responsive values.
	 * This ensures consistent slider height rendering between editor and frontend, including 100% values.
	 * Uses the base selector to ensure CSS is scoped to the specific slider instance.
	 *
	 * @since 3.0.0
	 *
	 * @param mixed  $val The height value.
	 * @param array  $def The attribute definition.
	 * @param string $base_selector The scoped base selector for this block instance.
	 * @return array Array of CSS rule arrays.
	 */
	private static function format_slider_height( $val, $def = array(), $base_selector = '' ): array {
		$height_value = ! is_null( $val ) ? $val : 'auto';
		$rules        = array();

		// Set height on the .swiper container (matches editor's inline style on .swiper element).
		$rules[] = array(
			'selector'     => $base_selector . ' .swiper',
			'declarations' => array(
				'height' => $height_value,
			),
		);

		// Set min-height on slider-child to override default 250px.
		if ( 'auto' !== $height_value ) {
			$rules[] = array(
				'selector'     => $base_selector . ' .wp-block-spectra-slider-child',
				'declarations' => array(
					'min-height' => $height_value,
				),
			);
		}

		// Set min-height on slide-content to override default 250px including for 100% values.
		if ( 'auto' !== $height_value ) {
			$rules[] = array(
				'selector'     => $base_selector . ' .wp-block-spectra-slider-child .slide-content',
				'declarations' => array(
					'min-height' => $height_value,
				),
			);
		}

		return $rules;
	}

	/**
	 * Whether the block configures a hover background — the one case where a
	 * no-background container still needs its `::before` scaffold (the pseudo
	 * is the hover paint surface).
	 *
	 * @since 1.0.0
	 *
	 * @param array $attrs Block attributes.
	 * @return bool True when a hover background color/gradient is configured.
	 */
	private static function has_hover_background( $attrs ): bool {
		return ! empty( $attrs['backgroundColorHover'] )
			|| ! empty( $attrs['backgroundGradientHover'] )
			|| ( ! empty( $attrs['enableAdvBgGradientHover'] ) && ! empty( $attrs['advBgGradientHover'] ) );
	}

	/**
	 * The band rule that removes an inherited background image.
	 *
	 * A breakpoint whose Background Type is None or Video must SAY that it has
	 * no image: the base band's `background-image: url(…)` is unbanded and keeps
	 * applying until a narrower band overrides the property. This branch used to
	 * emit only the video-wrapper hide and the colour/gradient variable resets,
	 * so "remove the background on tablet" left the desktop image painting at
	 * 768 px, and migrated 7.0.4 content whose cascade baked `@mobile { type:
	 * none }` showed the desktop image on phones. Same selector as the image
	 * rule, so the band wins on source order alone.
	 *
	 * @since 1.0.7
	 * @param string $selector The selector the image rule uses for this block.
	 * @return array{selector: string, style_attr: string} The reset rule.
	 */
	private static function background_image_reset( $selector ): array {
		return array(
			'selector'   => $selector,
			'style_attr' => 'background-image: none;',
		);
	}

	/**
	 * The selector the non-popup image rule targets for a block.
	 *
	 * Mirrors the computation inside `format_background()` so a reset lands on
	 * exactly the selector the image was painted with.
	 *
	 * @since 1.0.7
	 * @param string               $background_selector The low-specificity selector, or ''.
	 * @param array<string, mixed> $attrs               The block attributes.
	 * @return string The selector suffix.
	 */
	private static function image_rule_selector( $background_selector, $attrs ): string {
		if ( isset( $attrs['variantType'] ) && 'popup' === $attrs['variantType'] ) {
			return ' .spectra-popup-builder__wrapper--popup ';
		}

		return ! empty( $background_selector ) ? $background_selector : '';
	}

	/**
	 * Format background attribute for CSS.
	 *
	 * Generates actual background CSS properties for frontend, since style.scss no longer contains them.
	 * Handles complex background attributes including gradients, images, colors, and positioning.
	 *
	 * @since 3.0.0
	 *
	 * @param mixed  $val The background attribute value.
	 * @param array  $def The attribute definition (contains selector info).
	 * @param string $background_selector Optional. Low-specificity selector for background CSS.
	 * @param array  $attrs The block attributes.
	 * @return array CSS declarations for background properties or multiple rules.
	 */
	private static function format_background( $val, $def = array(), $background_selector = '', $attrs = array() ): array {
		$rules     = array();
		$has_image = false;
		$has_video = false;
		if ( isset( $attrs['popupId'] ) && isset( $attrs['variantType'] ) && 'popup' === $attrs['variantType'] ) {
			$background_selector = ' .spectra-popup-builder__wrapper--popup';
			// If background type is null, we need to generate video wrapper CSS
			// We need to generate video wrapper CSS even if background is null.
			// This ensures proper visibility control across breakpoints.
			if ( is_null( $val ) ) {
				// For null backgrounds, explicitly hide the video wrapper with !important.
				$rules[] = array(
					'selector'   => $background_selector . ' > .spectra-background-video__wrapper',
					'style_attr' => 'display: none !important;',
				);
				// For background type null and background set to some color. We need to add a opacity for it.
				$rules[] = array(
					'selector'   => $background_selector,
					'style_attr' => 'position: relative;',
				);

				// Create a new stacking context with z-index.
				$rules[] = array(
					'selector'   => $background_selector,
					'style_attr' => 'z-index: 0;',
				);

				$rules[] = array(
					'selector'   => $background_selector . '::before',
					'style_attr' => 'content: ""; position: absolute; top: 0; right: 0; bottom: 0; left: 0; z-index: -1; pointer-events: none; display: block;',
				);

				$rules[] = array(
					'selector'   => '.spectra-background-color-hover ' . $background_selector . ':hover::before',
					'style_attr' => 'content: ""; position: absolute; top: 0; right: 0; bottom: 0; left: 0; z-index: -1; pointer-events: none; display: block;',
				);
				return $rules;
			}

			// Return empty array if background is not an array.
			if ( ! is_array( $val ) ) {
				return array();
			}

			// Check for new background structure with type field.
			if ( isset( $val['type'] ) ) {
				if ( 'image' === $val['type'] ) {
					$has_image = true;
				} elseif ( 'video' === $val['type'] ) {
					$has_video = true;
				} elseif ( 'none' === $val['type'] ) {
					// For 'none' type, we still need to hide the video wrapper.
					$rules[] = self::background_image_reset( $background_selector );
					$rules[] = array(
						'selector'   => $background_selector . ' > .spectra-background-video__wrapper',
						'style_attr' => 'display: none !important;',
					);
					// For background type none and background set to some color. We need to add a opacity for it.
					$rules[] = array(
						'selector'   => $background_selector,
						'style_attr' => 'position: relative;',
					);

					// Create a new stacking context with z-index.
					$rules[] = array(
						'selector'   => $background_selector,
						'style_attr' => 'z-index: 0;',
					);

					$rules[] = array(
						'selector'   => $background_selector . '::before',
						'style_attr' => 'content: ""; position: absolute; top: 0; right: 0; bottom: 0; left: 0; z-index: -1; pointer-events: none; display: block;',
					);

					$rules[] = array(
						'selector'   => '.spectra-background-color-hover ' . $background_selector . ':hover::before',
						'style_attr' => 'content: ""; position: absolute; top: 0; right: 0; bottom: 0; left: 0; z-index: -1; pointer-events: none; display: block;',
					);
					return $rules;
				}
			}

			// Also check for backgroundImage.
			if ( isset( $val['backgroundImage'] ) && ! empty( $val['backgroundImage'] ) ) {
				$has_image = true;
			}

			// Also check if media exists without type (another possible structure).
			if ( ! $has_image && ! $has_video && isset( $val['media'] ) && ! empty( $val['media'] ) ) {
				// Assume image if media exists but no type specified.
				$has_image = true;
			}
			// Add device-specific overlay control for responsive backgrounds.
			// For responsive controls, we create the overlay dynamically per breakpoint.
			if ( $has_image || $has_video ) {
				if ( $has_video ) {
					// For video backgrounds, create overlay directly on wrapper::after when needed.
					$rules[] = self::background_image_reset( $background_selector );
					// Apply the background color/gradient to the overlay.
					$rules[] = array(
						'selector'   => $background_selector . ' > .spectra-background-video__wrapper::after',
						'style_attr' => 'content: ""; position: absolute; inset: 0; display: block; background: var(--spectra-background-gradient, var(--spectra-background-color)); opacity: var(--spectra-overlay-opacity, 1); z-index: 1;',
					);

					$rules[] = array(
						'selector'   => $background_selector . '::before',
						'style_attr' => 'content: ""; position: absolute; display: block; inset: 0;',
					);

					$rules[] = array(
						'selector'   => $background_selector . ' > .spectra-background-video__wrapper',
						'style_attr' => 'z-index: -1',
					);

					// Add hover rules for video with overlay - the overlay itself changes on hover.
					// Use empty selector to maintain current element context.
					$rules[] = array(
						'selector'   => '.spectra-background-color-hover ' . $background_selector . ':hover > .spectra-background-video__wrapper::after',
						'style_attr' => 'background: var(--spectra-background-color-hover);',
					);

					$rules[] = array(
						'selector'   => '.spectra-background-gradient-hover ' . $background_selector . ':hover > .spectra-background-video__wrapper::after',
						'style_attr' => 'background: var(--spectra-background-gradient-hover);',
					);

				} else {
					// For image backgrounds, create the overlay without depending on classes.
					// This creates a ::before pseudo-element dynamically.
					// Use style_attr for properties that WordPress style engine might filter out.
					$rules[] = array(
						'selector'   => $background_selector,
						'style_attr' => 'position: relative;',
					);

					// Create a new stacking context with z-index.
					$rules[] = array(
						'selector'   => $background_selector,
						'style_attr' => 'z-index: 0;',
					);

					$rules[] = array(
						'selector'   => $background_selector . '::before',
						'style_attr' => 'content: ""; position: absolute; top: 0; right: 0; bottom: 0; left: 0; z-index: -1; pointer-events: none; display: block;',
					);

					// Add hover rules for overlay scenarios - override overlay background on hover.
					// Use :where() for low specificity to allow Global Styles override.
					$rules[] = array(
						'selector'   => ':where(.spectra-background-color-hover) ' . $background_selector . ':hover::before',
						'style_attr' => 'background: var(--spectra-background-color-hover);',
					);

					$rules[] = array(
						'selector'   => ':where(.spectra-background-gradient-hover) ' . $background_selector . ':hover::before',
						'style_attr' => 'background: var(--spectra-background-gradient-hover);',
					);
				}
			} else {
				// No overlay for this breakpoint - hide any existing overlay.
				// Use :where() for low specificity to allow Global Styles override.
				$rules[] = array(
					'selector'   => $background_selector . ':where()::before',
					'style_attr' => 'display: none;',
				);

				// Also hide video overlay if present.
				$rules[] = array(
					'selector'   => $background_selector . ':where() > .spectra-background-video__wrapper::after',
					'style_attr' => 'display: none;',
				);

				// For backgrounds without overlay, we still need hover functionality.
				if ( $has_video ) {
					// Add hover overlay for video backgrounds without overlay.
					$rules[] = array(
						'selector'   => $background_selector . '::before',
						'style_attr' => 'content: ""; position: absolute; display: block; inset: 0;',
					);

					$rules[] = array(
						'selector'   => $background_selector . ' > .spectra-background-video__wrapper',
						'style_attr' => 'z-index: -1',
					);
				} elseif ( $has_image ) {
					// For image backgrounds without overlay, create hover pseudo-element.
					// Ensure container is positioned for hover overlay.
					$rules[] = array(
						'selector'   => $background_selector,
						'style_attr' => 'position: relative;',
					);

					// Create ::before pseudo-element for hover only.
					// Use :where() for low specificity to allow Global Styles override.
					$rules[] = array(
						'selector'   => ':where(.spectra-background-color-hover) ' . $background_selector . ':hover::before',
						'style_attr' => 'content: ""; position: absolute; top: 0; right: 0; bottom: 0; left: 0; z-index: -1; pointer-events: none; display: block;',
					);

					$rules[] = array(
						'selector'   => ':where(.spectra-background-gradient-hover) ' . $background_selector . ':hover::before',
						'style_attr' => 'content: ""; position: absolute; top: 0; right: 0; bottom: 0; left: 0; z-index: -1; pointer-events: none; display: block;',
					);

				}
			}

			// Build the background CSS based on what's set.
			$declarations = array();

			// Control video wrapper visibility based on background type.
			// IMPORTANT: We must generate CSS for both video and non-video cases
			// to ensure proper override behavior across breakpoints.
			// Using style_attr only for the display property to preserve !important.
			if ( $has_video ) {
				// Show video wrapper for video breakpoints.
				$rules[] = array(
					'selector'   => $background_selector . ' > .spectra-background-video__wrapper',
					'style_attr' => 'display: block !important;',
				);

				// Position video wrapper to respect borders.
				// The video wrapper should be positioned inside the border area.
				$rules[] = array(
					'selector'   => $background_selector . ' > .spectra-background-video__wrapper',
					'style_attr' => 'top: 0; right: 0; bottom: 0; left: 0; box-sizing: border-box;',
				);

			} else {
				/*
				 * Hide the video wrapper for non-video breakpoints.
				 *
				 * This is crucial — the rule has to be generated even when the band
				 * carries an image, colour or gradient, because a later band may show
				 * the wrapper and the cascade needs something to override.
				 *
				 * The selector must MATCH the show rule above, character for character.
				 * Both declarations are `!important`, and among `!important` rules the
				 * winner is decided by SPECIFICITY, not source order — so a hide rule
				 * carrying one extra class (this used to be prefixed with
				 * `.has-video-background`) outranked the show rule at every width,
				 * including inside the band that asked for the video. A popup with an
				 * image at base and a video at Mobile therefore rendered the `<video>`
				 * element, gave it the right `src`, and then kept its wrapper at
				 * `display: none` on the front end at every viewport. Symmetric
				 * selectors put the bands back in charge, which is what the generic
				 * (non-popup) branch below already does.
				 */
				$rules[] = array(
					'selector'   => $background_selector . ' > .spectra-background-video__wrapper',
					'style_attr' => 'display: none !important;',
				);
			}

			// Always ensure the container maintains position relative for proper stacking.
			if ( $has_image || $has_video ) {
				$declarations['position'] = 'relative';

				// Position direct children above any overlays.
				$rules[] = array(
					'selector'     => $background_selector . ' > *:not(.spectra-background-video__wrapper)',
					'declarations' => array(
						'position' => 'relative',
						'z-index'  => '1',
					),
				);
			}

			// Continue with regular background processing for all breakpoints.

			// Handle background properties (size, position, repeat) even without an image.
			// These can be set independently in responsive controls.
			if ( isset( $val['backgroundSize'] ) || isset( $val['backgroundPosition'] ) || isset( $val['backgroundRepeat'] ) || isset( $val['positionMode'] ) || isset( $val['positionX'] ) || isset( $val['positionY'] ) ) {
				$css_vars = array();

				if ( isset( $val['backgroundSize'] ) ) {
					// Handle custom background size with width.
					if ( 'custom' === $val['backgroundSize'] ) {
						$width      = isset( $val['backgroundWidth'] ) ? $val['backgroundWidth'] : '100%';
						$css_vars[] = '--spectra-background-size: ' . $width . ' auto';
					} else {
						$css_vars[] = '--spectra-background-size: ' . $val['backgroundSize'];
					}
				}

				if ( isset( $val['backgroundRepeat'] ) ) {
					$css_vars[] = '--spectra-background-repeat: ' . $val['backgroundRepeat'];
				}

				if ( isset( $val['backgroundPosition'] ) ) {
					$bg_position = 'center center';
					if ( is_array( $val['backgroundPosition'] ) && isset( $val['backgroundPosition']['x'] ) && isset( $val['backgroundPosition']['y'] ) ) {
						$bg_position = ( $val['backgroundPosition']['x'] * 100 ) . '% ' . ( $val['backgroundPosition']['y'] * 100 ) . '%';
					} elseif ( is_string( $val['backgroundPosition'] ) ) {
						$bg_position = $val['backgroundPosition'];
					}
					$css_vars[] = '--spectra-background-position: ' . $bg_position;
				}

				if ( ! empty( $css_vars ) ) {
					// Add the CSS variables to the container.
					// Use background_selector if provided, otherwise use empty selector for current element.
					$bg_selector = ! empty( $background_selector ) ? $background_selector : '';

					$rules[] = array(
						'selector'   => $background_selector,
						'style_attr' => implode( '; ', $css_vars ) . ';',
					);
				}
			}

			// Handle background image if set.
			if ( $has_image ) {
				$image_url = '';

					// Try multiple ways to extract image URL.
					// NOTE: esc_url_raw (not esc_url) — the URL goes into CSS
					// `url(...)` inside a `<style>` element, where the HTML
					// parser does NOT decode entities in RCDATA content. Using
					// esc_url would emit `&#038;` literally, which the CSS
					// parser leaves as-is, and the browser fetches a
					// malformed URL (Unsplash / CDN 404, Chrome ORB blocks).
					// esc_url_raw preserves `&` as-is for non-HTML contexts.
				if ( isset( $val['media']['url'] ) ) {
					// New structure with media.url.
					$image_url = 'url(' . esc_url_raw( $val['media']['url'] ) . ')';
				} elseif ( isset( $val['media'] ) && is_string( $val['media'] ) ) {
					// Media as direct string URL.
					$image_url = 'url(' . esc_url_raw( $val['media'] ) . ')';
				} elseif ( isset( $val['backgroundImage'] ) ) {
					// Legacy structure support.
					$bg_image = $val['backgroundImage'];

					if ( is_array( $bg_image ) ) {
						if ( isset( $bg_image['url'] ) ) {
							$image_url = 'url(' . esc_url_raw( $bg_image['url'] ) . ')';
						}
					} elseif ( is_string( $bg_image ) ) {
						$image_url = 'url(' . esc_url_raw( $bg_image ) . ')';
					}
				} elseif ( isset( $val['url'] ) ) {
					// Direct URL property.
					$image_url = 'url(' . esc_url_raw( $val['url'] ) . ')';
				}

				if ( $image_url ) {
					// Get background properties.
					$bg_size = 'cover';
					if ( isset( $val['backgroundSize'] ) ) {
						if ( 'custom' === $val['backgroundSize'] ) {
							$width   = isset( $val['backgroundWidth'] ) ? $val['backgroundWidth'] : '100%';
							$bg_size = $width . ' auto';
						} else {
							$bg_size = $val['backgroundSize'];
						}
					}
					$bg_repeat   = isset( $val['backgroundRepeat'] ) ? $val['backgroundRepeat'] : 'no-repeat';
					$bg_position = 'center center';

					if ( isset( $val['backgroundPosition'] ) ) {
						if ( is_array( $val['backgroundPosition'] ) && isset( $val['backgroundPosition']['x'] ) && isset( $val['backgroundPosition']['y'] ) ) {
							$bg_position = ( $val['backgroundPosition']['x'] * 100 ) . '% ' . ( $val['backgroundPosition']['y'] * 100 ) . '%';
						} elseif ( is_string( $val['backgroundPosition'] ) ) {
							$bg_position = $val['backgroundPosition'];
						}
					}

					// Use style_attr to ensure background properties are preserved.
					// Use background_selector if provided, otherwise use empty selector for current element.

					// Get background attachment.
					$bg_attachment = isset( $val['backgroundAttachment'] ) ? $val['backgroundAttachment'] : 'scroll';

					$rules[] = array(
						'selector'   => $background_selector,
						'style_attr' => sprintf(
							'background-image: %s; background-size: %s; background-position: %s; background-repeat: %s; background-attachment: %s;',
							$image_url,
							$bg_size,
							$bg_position,
							$bg_repeat,
							$bg_attachment
						),
					);
				}
			}

			// If we have main declarations, add them as first rule.
			if ( ! empty( $declarations ) ) {
				array_unshift(
					$rules,
					array(
						'selector'     => '',
						'declarations' => $declarations,
					)
				);
			}

			// Return rules if we have any, otherwise return declarations for backward compatibility.
			if ( ! empty( $rules ) ) {
				return $rules;
			}

			return ! empty( $declarations ) ? $declarations : array();
		}

		// If background type is null, we need to generate video wrapper CSS
		// We need to generate video wrapper CSS even if background is null.
		// This ensures proper visibility control across breakpoints.
		if ( is_null( $val ) ) {
			// For null backgrounds, explicitly hide the video wrapper with !important.
			// Use direct-child selector (>) so this rule only hides the CURRENT block's
			// own wrapper — not wrappers inside nested child blocks (e.g. slider-child
			// inside spectra/slider).
			$rules[] = array(
				'selector'   => ' > .spectra-background-video__wrapper',
				'style_attr' => 'display: none !important;',
			);
			// NOTE: no bare `position: relative;` stamp here. A null background
			// needs no stacking context of its own; the static container base
			// rule (0,1,0) already defaults to relative, and stamping it at the
			// per-block (0,4,0) selector silently overrides author/source CSS
			// (e.g. Global-Styles classes setting `position: absolute` at
			// (0,3,0)). Image/video branches emit their own guard when an
			// overlay actually exists.
			//
			// The `::before` scaffold below follows the same rationale
			// (2026-07-02): it is emitted ONLY when a hover background is
			// configured — the pseudo is the hover paint surface, and
			// pre-materializing it keeps hover transitions possible. For
			// plain no-background containers it stamped a full-inset pseudo
			// box at (0,4,0) on EVERY container instance and MERGED into
			// source-authored `::before` content (measured live: authored
			// `right: 0` corner triangle + scaffold `left: 0` → both set →
			// LTR resolves left → the triangle flips sides; 198 scaffold
			// rules for 31 of 33 containers on one imported page). The
			// hover rule is self-sufficient (it carries the full prop set),
			// so gating both merely drops dead rules when no hover exists.
			// When the non-responsive backgroundColor/gradient is set, emit a
			// self-contained ::before so the colour paints even when
			// .has-video-background is on the element (added whenever ANY breakpoint
			// uses video, which blocks the SCSS guard
			// :not(.has-video-background)::before on ALL viewports).
			// This is distinct from the hover-scaffold below — hover needs the paint
			// surface to exist unconditionally; this branch needs the actual colour.
			$has_non_responsive_color = ! empty( $attrs['backgroundColor'] ) || ! empty( $attrs['backgroundGradient'] );
			if ( $has_non_responsive_color ) {
				// No z-index on the colour scaffold. A negative z-index escaped the
				// layer behind an ancestor's background (#629); `isolation: isolate`
				// only masked that, at the cost of trapping child z-index (the #344
				// regression). Direct children are `position: relative` and paint
				// after `::before`, so they stay above it without either. See #1061.
				$rules[] = array(
					'selector'   => '::before',
					'style_attr' => 'content: ""; position: absolute; top: 0; right: 0; bottom: 0; left: 0; pointer-events: none; display: block; background: var(--spectra-background-gradient, var(--spectra-background-color)); opacity: var(--spectra-overlay-opacity, 1);',
				);
			} elseif ( self::has_hover_background( $attrs ) ) {
				$rules[] = array(
					'selector'   => '::before',
					'style_attr' => 'content: ""; position: absolute; top: 0; right: 0; bottom: 0; left: 0; pointer-events: none; display: block;',
				);

				$rules[] = array(
					'selector'   => '.spectra-background-color-hover:hover::before',
					'style_attr' => 'content: ""; position: absolute; top: 0; right: 0; bottom: 0; left: 0; pointer-events: none; display: block;',
				);
			}
			return $rules;
		}

		// Return empty array if background is not an array.
		if ( ! is_array( $val ) ) {
			return array();
		}

		// Check for new background structure with type field.
		if ( isset( $val['type'] ) ) {
			if ( 'image' === $val['type'] ) {
				$has_image = true;
			} elseif ( 'video' === $val['type'] ) {
				$has_video = true;
			} elseif ( 'none' === $val['type'] ) {
				// For 'none' type, we still need to hide the video wrapper.
				$rules[] = self::background_image_reset( self::image_rule_selector( $background_selector, $attrs ) );
				// Use direct-child selector (>) so this rule only hides the CURRENT block's
				// own wrapper — not wrappers inside nested child blocks.
				$rules[] = array(
					'selector'   => ' > .spectra-background-video__wrapper',
					'style_attr' => 'display: none !important;',
				);
				// Self-contained ::before for type='none' — only when the block has its OWN
				// overlay colour/gradient. Without this guard, CSS custom properties
				// (--spectra-background-gradient, --spectra-background-color) inherited from a
				// parent block leak into this ::before and paint the parent's gradient/colour
				// over blocks that are intentionally set to no background.
				$has_overlay = ! empty( $attrs['backgroundColor'] ) || ! empty( $attrs['backgroundGradient'] );
				if ( $has_overlay ) {
					// No z-index — see the colour scaffold above and #1061.
					$rules[] = array(
						'selector'   => '::before',
						'style_attr' => 'content: ""; position: absolute; top: 0; right: 0; bottom: 0; left: 0; pointer-events: none; display: block; background: var(--spectra-background-gradient, var(--spectra-background-color)); opacity: var(--spectra-overlay-opacity, 1);',
					);
				} else {
					// Reset inherited vars so parent gradient/color doesn't leak in.
					$rules[] = array(
						'selector'   => '',
						'style_attr' => '--spectra-background-gradient: initial; --spectra-background-color: transparent;',
					);
				}
				if ( self::has_hover_background( $attrs ) ) {
					$rules[] = array(
						'selector'   => '.spectra-background-color-hover:hover::before',
						'style_attr' => 'content: ""; position: absolute; top: 0; right: 0; bottom: 0; left: 0; pointer-events: none; display: block;',
					);
				}
				return $rules;
			}
		}

		// Also check for backgroundImage.
		if ( isset( $val['backgroundImage'] ) && ! empty( $val['backgroundImage'] ) ) {
			$has_image = true;
		}

		// Also check if media exists without type (another possible structure).
		if ( ! $has_image && ! $has_video && isset( $val['media'] ) && ! empty( $val['media'] ) ) {
			// Assume image if media exists but no type specified.
			$has_image = true;
		}

		// Add device-specific overlay control for responsive backgrounds.
		// For responsive controls, we create the overlay dynamically per breakpoint.
		if ( $has_image || $has_video ) {
			if ( $has_video ) {
				$rules[] = self::background_image_reset( self::image_rule_selector( $background_selector, $attrs ) );
				// Reset inherited background-color/gradient on this device's viewport so that
				// a colour set on an outer/ancestor container does not leak through as an
				// opaque overlay covering the video. The reset is intentionally in dynamic
				// CSS (inside this device's media query) rather than in static SCSS so it
				// does NOT apply on other breakpoints (e.g. mobile type='none') where the
				// user's own colour must remain visible.
				//
				// Specificity of this rule (0,4,0) — the triple-class $selector — is
				// intentionally lower than an inline style (1,0,0), so if the user
				// explicitly set `backgroundGradient` on this video container (→ emitted
				// as inline --spectra-background-gradient), that inline value wins and the
				// overlay colour is preserved.
				$rules[] = array(
					'selector'   => '',
					// Reset background-color to transparent so inherited colors (e.g. from an outer
					// container) don't leak into the video overlay. The gradient is reset to `initial`
					// (the guaranteed-invalid value) so that var(--spectra-background-gradient, fallback)
					// always falls through to --spectra-background-color. Using `transparent` for the
					// gradient would make it an explicit value and prevent the fallback from firing.
					'style_attr' => '--spectra-background-color: transparent; --spectra-background-gradient: initial;',
				);

				// For video backgrounds, create overlay directly on wrapper::after when needed.
				// Apply the background color/gradient to the overlay.
				$rules[] = array(
					'selector'   => ' > .spectra-background-video__wrapper::after',
					'style_attr' => 'content: ""; position: absolute; inset: 0; display: block; background: var(--spectra-background-gradient, var(--spectra-background-color)); opacity: var(--spectra-overlay-opacity, 1); z-index: 1;',
				);

				$rules[] = array(
					'selector'   => '::before',
					'style_attr' => 'content: ""; position: absolute; display: block; inset: 0;',
				);

				$rules[] = array(
					'selector'   => ' > .spectra-background-video__wrapper',
					'style_attr' => 'z-index: -1',
				);

				// Add hover rules for video with overlay - the overlay itself changes on hover.
				// Use empty selector to maintain current element context.
				$rules[] = array(
					'selector'   => '.spectra-background-color-hover:hover > .spectra-background-video__wrapper::after',
					'style_attr' => 'background: var(--spectra-background-color-hover);',
				);

				$rules[] = array(
					'selector'   => '.spectra-background-gradient-hover:hover > .spectra-background-video__wrapper::after',
					'style_attr' => 'background: var(--spectra-background-gradient-hover);',
				);

			} else {
				// For image backgrounds, create the overlay without depending on classes.
				// This creates a ::before pseudo-element dynamically.
				// Use style_attr for properties that WordPress style engine might filter out.
				$rules[] = array(
					'selector'   => '',
					'style_attr' => 'position: relative;',
				);

				// Always reset inherited CSS vars so a parent's gradient/color cannot
				// leak into this block's overlay via CSS custom-property inheritance.
				// When this block has its own overlay, its inline style="--spectra-background-gradient:..."
				// has specificity (1,0,0,0) and overrides this reset, so the correct
				// overlay still paints.
				$rules[] = array(
					'selector'   => '',
					'style_attr' => '--spectra-background-gradient: initial; --spectra-background-color: transparent;',
				);

				$has_overlay = ! empty( $attrs['backgroundColor'] ) || ! empty( $attrs['backgroundGradient'] );
				if ( $has_overlay ) {
					$rules[] = array(
						'selector'   => '::before',
						'style_attr' => 'content: ""; position: absolute; top: 0; right: 0; bottom: 0; left: 0; pointer-events: none; display: block; background: var(--spectra-background-gradient, var(--spectra-background-color)); opacity: var(--spectra-overlay-opacity, 1);',
					);
				} else {
					// Emit plain scaffold so hover overlay still has a paint surface.
					$rules[] = array(
						'selector'   => '::before',
						'style_attr' => 'content: ""; position: absolute; top: 0; right: 0; bottom: 0; left: 0; pointer-events: none; display: block;',
					);
				}

				// Add hover rules for overlay scenarios - override overlay background on hover.
				// Use :where() for low specificity to allow Global Styles override.
				$rules[] = array(
					'selector'   => ':where(.spectra-background-color-hover):hover::before',
					'style_attr' => 'background: var(--spectra-background-color-hover);',
				);

				$rules[] = array(
					'selector'   => ':where(.spectra-background-gradient-hover):hover::before',
					'style_attr' => 'background: var(--spectra-background-gradient-hover);',
				);

				if ( $has_image && isset( $attrs['variantType'] ) && 'popup' === $attrs['variantType'] ) {
						// For image backgrounds, create the overlay without depending on classes.
						// This creates a ::before pseudo-element dynamically.
						// Use style_attr for properties that WordPress style engine might filter out.
						$rules[] = array(
							'selector'   => ' .spectra-popup-builder__wrapper--popup',
							'style_attr' => 'position: relative;',
						);

						// Create a new stacking context with z-index.
						$rules[] = array(
							'selector'   => ' .spectra-popup-builder__wrapper--popup',
							'style_attr' => 'z-index: 0;',
						);

						$rules[] = array(
							'selector'   => ' .spectra-popup-builder__wrapper--popup::before',
							'style_attr' => 'content: ""; position: absolute; top: 0; right: 0; bottom: 0; left: 0; z-index: -1; pointer-events: none; display: block;',
						);

						// Add hover rules for overlay scenarios - override overlay background on hover.
						// Use :where() for low specificity to allow Global Styles override.
						$rules[] = array(
							'selector'   => ':where(.spectra-background-color-hover) .spectra-popup-builder__wrapper--popup:hover::before',
							'style_attr' => 'background: var(--spectra-background-color-hover);',
						);

						$rules[] = array(
							'selector'   => ':where(.spectra-background-gradient-hover) .spectra-popup-builder__wrapper--popup:hover::before',
							'style_attr' => 'background: var(--spectra-background-gradient-hover);',
						);
				}
			}
		} else {
			// No overlay for this breakpoint - hide any existing overlay.
			// Use :where() for low specificity to allow Global Styles override.
			$rules[] = array(
				'selector'   => ':where()::before',
				'style_attr' => 'display: none;',
			);

			// Also hide video overlay if present.
			$rules[] = array(
				'selector'   => ':where() > .spectra-background-video__wrapper::after',
				'style_attr' => 'display: none;',
			);

			// For backgrounds without overlay, we still need hover functionality.
			if ( $has_video ) {
				// Add hover overlay for video backgrounds without overlay.
				$rules[] = array(
					'selector'   => '::before',
					'style_attr' => 'content: ""; position: absolute; display: block; inset: 0;',
				);

				$rules[] = array(
					'selector'   => ' > .spectra-background-video__wrapper',
					'style_attr' => 'z-index: -1',
				);
			} elseif ( $has_image ) {
				// For image backgrounds without overlay, create hover pseudo-element.
				// Ensure container is positioned for hover overlay.
				$rules[] = array(
					'selector'   => '',
					'style_attr' => 'position: relative;',
				);

				// Create ::before pseudo-element for hover only.
				// Use :where() for low specificity to allow Global Styles override.
				$rules[] = array(
					'selector'   => ':where(.spectra-background-color-hover):hover::before',
					'style_attr' => 'content: ""; position: absolute; top: 0; right: 0; bottom: 0; left: 0; z-index: -1; pointer-events: none; display: block;',
				);

				$rules[] = array(
					'selector'   => ':where(.spectra-background-gradient-hover):hover::before',
					'style_attr' => 'content: ""; position: absolute; top: 0; right: 0; bottom: 0; left: 0; z-index: -1; pointer-events: none; display: block;',
				);

			}
		}

		// Build the background CSS based on what's set.
		$declarations = array();

		// Control video wrapper visibility based on background type.
		// IMPORTANT: We must generate CSS for both video and non-video cases
		// to ensure proper override behavior across breakpoints.
		// Using style_attr only for the display property to preserve !important.
		if ( $has_video ) {
			// Show video wrapper for video breakpoints.
			$rules[] = array(
				'selector'   => ' > .spectra-background-video__wrapper',
				'style_attr' => 'display: block !important;',
			);

			// Position video wrapper to respect borders.
			// The video wrapper should be positioned inside the border area.
			$rules[] = array(
				'selector'   => ' > .spectra-background-video__wrapper',
				'style_attr' => 'top: 0; right: 0; bottom: 0; left: 0; box-sizing: border-box;',
			);

		} else {
			// Hide video wrapper for non-video breakpoints.
			// Use direct-child selector (>) so this rule only hides the CURRENT block's
			// own wrapper — not wrappers inside nested child blocks (e.g. slider-child
			// inside spectra/slider when the slider shows an image at this breakpoint).
			$rules[] = array(
				'selector'   => ' > .spectra-background-video__wrapper',
				'style_attr' => 'display: none !important;',
			);
		}

		// Always ensure the container maintains position relative for proper stacking.
		if ( $has_image || $has_video ) {
			$declarations['position'] = 'relative';

			// Position direct children above any overlays.
			$rules[] = array(
				'selector'     => ' > *:not(.spectra-background-video__wrapper)',
				'declarations' => array(
					'position' => 'relative',
					'z-index'  => '1',
				),
			);
		}

		// Continue with regular background processing for all breakpoints.

		// Handle background properties (size, position, repeat, attachment) even without an image.
		// These can be set independently in responsive controls.
		if ( isset( $val['backgroundSize'] ) || isset( $val['backgroundPosition'] ) || isset( $val['backgroundRepeat'] ) || isset( $val['backgroundAttachment'] ) || isset( $val['positionMode'] ) || isset( $val['positionX'] ) || isset( $val['positionY'] ) ) {
			$css_vars = array();

			if ( isset( $val['backgroundSize'] ) ) {
				// Handle custom background size with width.
				if ( 'custom' === $val['backgroundSize'] ) {
					$width      = isset( $val['backgroundWidth'] ) ? $val['backgroundWidth'] : '100%';
					$css_vars[] = '--spectra-background-size: ' . $width . ' auto';
				} else {
					$css_vars[] = '--spectra-background-size: ' . $val['backgroundSize'];
				}
			}

			if ( isset( $val['backgroundRepeat'] ) ) {
				$css_vars[] = '--spectra-background-repeat: ' . $val['backgroundRepeat'];
			}

			if ( isset( $val['backgroundAttachment'] ) ) {
				$css_vars[] = '--spectra-background-attachment: ' . esc_attr( $val['backgroundAttachment'] );
			}

			if ( isset( $val['backgroundPosition'] ) || isset( $val['positionMode'] ) || isset( $val['positionX'] ) || isset( $val['positionY'] ) ) {
				$bg_position = 'center center';

				// Handle custom positioning mode with any unit.
				if ( isset( $val['positionMode'] ) && 'custom' === $val['positionMode'] ) {
					// If centralized position is enabled, force both to 50%.
					if ( isset( $val['positionCentered'] ) && $val['positionCentered'] ) {
						$bg_position = '50% 50%';
					} else {
						$x_pos       = isset( $val['positionX'] ) ? $val['positionX'] : '0%';
						$y_pos       = isset( $val['positionY'] ) ? $val['positionY'] : '0%';
						$bg_position = $x_pos . ' ' . $y_pos;
					}
				} elseif ( isset( $val['backgroundPosition'] ) ) {
					// Handle default focal point mode.
					if ( is_array( $val['backgroundPosition'] ) && isset( $val['backgroundPosition']['x'] ) && isset( $val['backgroundPosition']['y'] ) ) {
						$bg_position = ( $val['backgroundPosition']['x'] * 100 ) . '% ' . ( $val['backgroundPosition']['y'] * 100 ) . '%';
					} elseif ( is_string( $val['backgroundPosition'] ) ) {
						$bg_position = $val['backgroundPosition'];
					}
				}
				$css_vars[] = '--spectra-background-position: ' . $bg_position;
			}

			if ( ! empty( $css_vars ) ) {
				// Add the CSS variables to the container.
				// Use background_selector if provided, otherwise use empty selector for current element.
				$bg_selector = ! empty( $background_selector ) ? $background_selector : '';
				if ( isset( $attrs['variantType'] ) && 'popup' === $attrs['variantType'] ) {
					$bg_selector = ' .spectra-popup-builder__wrapper--popup ';
				}
				$rules[] = array(
					'selector'   => $bg_selector,
					'style_attr' => implode( '; ', $css_vars ) . ';',
				);
			}
		}

		// Handle background image if set.
		if ( $has_image ) {
			$image_url = '';

				// Try multiple ways to extract image URL.
				// esc_url_raw (not esc_url) — URL goes into CSS `url(...)`
				// where `&#038;` is not HTML-decoded; see the sibling block
				// above for the full rationale.
			if ( isset( $val['media']['url'] ) ) {
				// New structure with media.url.
				$image_url = 'url(' . esc_url_raw( $val['media']['url'] ) . ')';
			} elseif ( isset( $val['media'] ) && is_string( $val['media'] ) ) {
				// Media as direct string URL.
				$image_url = 'url(' . esc_url_raw( $val['media'] ) . ')';
			} elseif ( isset( $val['backgroundImage'] ) ) {
				// Legacy structure support.
				$bg_image = $val['backgroundImage'];

				if ( is_array( $bg_image ) ) {
					if ( isset( $bg_image['url'] ) ) {
						$image_url = 'url(' . esc_url_raw( $bg_image['url'] ) . ')';
					}
				} elseif ( is_string( $bg_image ) ) {
					$image_url = 'url(' . esc_url_raw( $bg_image ) . ')';
				}
			} elseif ( isset( $val['url'] ) ) {
				// Direct URL property.
				$image_url = 'url(' . esc_url_raw( $val['url'] ) . ')';
			}

			if ( $image_url ) {
				// Get background properties.
				$bg_size = 'cover';
				if ( isset( $val['backgroundSize'] ) ) {
					if ( 'custom' === $val['backgroundSize'] ) {
						$width   = isset( $val['backgroundWidth'] ) ? $val['backgroundWidth'] : '100%';
						$bg_size = $width . ' auto';
					} else {
						$bg_size = $val['backgroundSize'];
					}
				}
				$bg_repeat   = isset( $val['backgroundRepeat'] ) ? $val['backgroundRepeat'] : 'no-repeat';
				$bg_position = 'center center';

				// Handle background position based on mode.
				if ( isset( $val['positionMode'] ) && 'custom' === $val['positionMode'] ) {
					// Custom positioning mode with any unit support.
					// If centralized position is enabled, force both to 50%.
					if ( isset( $val['positionCentered'] ) && $val['positionCentered'] ) {
						$bg_position = '50% 50%';
					} else {
						$x_pos       = isset( $val['positionX'] ) ? $val['positionX'] : '0%';
						$y_pos       = isset( $val['positionY'] ) ? $val['positionY'] : '0%';
						$bg_position = $x_pos . ' ' . $y_pos;
					}
				} elseif ( isset( $val['backgroundPosition'] ) ) {
					// Default focal point mode.
					if ( is_array( $val['backgroundPosition'] ) && isset( $val['backgroundPosition']['x'] ) && isset( $val['backgroundPosition']['y'] ) ) {
						$bg_position = ( $val['backgroundPosition']['x'] * 100 ) . '% ' . ( $val['backgroundPosition']['y'] * 100 ) . '%';
					} elseif ( is_string( $val['backgroundPosition'] ) ) {
						$bg_position = $val['backgroundPosition'];
					}
				}

				// Use style_attr to ensure background properties are preserved.
				// Use background_selector if provided, otherwise use empty selector for current element.
				$bg_selector = ! empty( $background_selector ) ? $background_selector : '';
				if ( isset( $attrs['variantType'] ) && 'popup' === $attrs['variantType'] ) {
					$bg_selector = ' .spectra-popup-builder__wrapper--popup ';
				}

				// Get background attachment.
				$bg_attachment = isset( $val['backgroundAttachment'] ) ? $val['backgroundAttachment'] : 'scroll';

				$rules[] = array(
					'selector'   => $bg_selector,
					'style_attr' => sprintf(
						'background-image: %s; background-size: %s; background-position: %s; background-repeat: %s; background-attachment: %s;',
						$image_url,
						$bg_size,
						$bg_position,
						$bg_repeat,
						$bg_attachment
					),
				);
			}
		}

		// If we have main declarations, add them as first rule.
		if ( ! empty( $declarations ) ) {
			array_unshift(
				$rules,
				array(
					'selector'     => '',
					'declarations' => $declarations,
				)
			);
		}

		// Return rules if we have any, otherwise return declarations for backward compatibility.
		if ( ! empty( $rules ) ) {
			return $rules;
		}

		return ! empty( $declarations ) ? $declarations : array();
	}


	/**
	 * Format overlay position for CSS.
	 *
	 * Generates CSS custom properties for overlay background position.
	 * Supports string positions (legacy), focal point coordinates, and custom positioning mode.
	 *
	 * @since 3.0.0
	 * @param mixed $val The overlay position attribute value (e.g., 'center', 'top left', or focal point object).
	 * @param array $def The attribute definition.
	 * @return array CSS rules with CSS custom properties.
	 */
	private static function format_overlay_position( $val, $def = array() ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		global $current_block_attrs;
		if ( ! isset( $current_block_attrs['overlayType'] ) || 'image' !== $current_block_attrs['overlayType'] ) {
			return array();
		}

		$position_value = '50% 50%'; // Default center position.

		// Handle custom positioning mode with any unit.
		if ( isset( $current_block_attrs['overlayPositionMode'] ) && 'custom' === $current_block_attrs['overlayPositionMode'] ) {
			// If centralized position is enabled, force both to 50%.
			if ( isset( $current_block_attrs['overlayPositionCentered'] ) && $current_block_attrs['overlayPositionCentered'] ) {
				$position_value = '50% 50%';
			} else {
				$x_pos          = isset( $current_block_attrs['overlayPositionX'] ) ? $current_block_attrs['overlayPositionX'] : '0%';
				$y_pos          = isset( $current_block_attrs['overlayPositionY'] ) ? $current_block_attrs['overlayPositionY'] : '0%';
				$position_value = $x_pos . ' ' . $y_pos;
			}
		} elseif ( is_array( $val ) && isset( $val['x'] ) && isset( $val['y'] ) ) {
			// Handle focal point coordinates (default mode).
			$focal_x        = (float) $val['x'];
			$focal_y        = (float) $val['y'];
			$position_value = ( $focal_x * 100 ) . '% ' . ( $focal_y * 100 ) . '%';
		} elseif ( is_string( $val ) && ! empty( $val ) ) {
			// Handle string positions (legacy format).
			$position_value = $val;
		}

		return array(
			array(
				'selector'   => '',
				'style_attr' => '--spectra-overlay-position: ' . $position_value . ';',
			),
		);
	}

	/**
	 * Format overlay attachment for CSS.
	 *
	 * Generates CSS custom properties for overlay background attachment.
	 *
	 * @since 3.0.0
	 * @param mixed $val The overlay attachment attribute value (e.g., 'scroll', 'fixed').
	 * @param array $def The attribute definition.
	 * @return array CSS rules with CSS custom properties.
	 */
	private static function format_overlay_attachment( $val, $def = array() ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		if ( is_null( $val ) || '' === $val ) {
			return array();
		}
		global $current_block_attrs;
		if ( ! isset( $current_block_attrs['overlayType'] ) || 'image' !== $current_block_attrs['overlayType'] ) {
			return array();
		}
		return array(
			array(
				'selector'   => '',
				'style_attr' => '--spectra-overlay-attachment: ' . esc_attr( $val ) . ';',
			),
		);
	}

	/**
	 * Format overlay repeat for CSS.
	 *
	 * Generates CSS custom properties for overlay background repeat.
	 *
	 * @since 3.0.0
	 * @param mixed $val The overlay repeat attribute value (e.g., 'no-repeat', 'repeat').
	 * @param array $def The attribute definition.
	 * @return array CSS rules with CSS custom properties.
	 */
	private static function format_overlay_repeat( $val, $def = array() ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		if ( is_null( $val ) || '' === $val ) {
			return array();
		}
		global $current_block_attrs;
		if ( ! isset( $current_block_attrs['overlayType'] ) || 'image' !== $current_block_attrs['overlayType'] ) {
			return array();
		}
		return array(
			array(
				'selector'   => '',
				'style_attr' => '--spectra-overlay-repeat: ' . esc_attr( $val ) . ';',
			),
		);
	}

	/**
	 * Format overlay size for CSS.
	 *
	 * Generates CSS custom properties for overlay background size.
	 *
	 * @since 3.0.0
	 * @param mixed $val The overlay size attribute value (e.g., 'cover', 'contain', 'auto', 'custom').
	 * @param array $def The attribute definition.
	 * @param array $block_attrs The block attributes.
	 * @return array CSS rules with CSS custom properties.
	 */
	private static function format_overlay_size( $val, $def = array(), $block_attrs = array() ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		if ( is_null( $val ) || '' === $val ) {
			return array();
		}
		global $current_block_attrs;
		if ( ! isset( $current_block_attrs['overlayType'] ) || 'image' !== $current_block_attrs['overlayType'] ) {
			return array();
		}

		// Handle custom size with width.
		if ( 'custom' === $val ) {
			$width = isset( $current_block_attrs['overlayCustomWidth'] ) ? $current_block_attrs['overlayCustomWidth'] : '100%';
			return array(
				array(
					'selector'   => '',
					'style_attr' => '--spectra-overlay-size: ' . $width . ' auto;',
				),
			);
		}

		return array(
			array(
				'selector'   => '',
				'style_attr' => '--spectra-overlay-size: ' . $val . ';',
			),
		);
	}

	/**
	 * Format overlay blend mode for CSS.
	 *
	 * Generates CSS custom properties for overlay mix-blend-mode.
	 *
	 * @since 3.0.0
	 * @param mixed $val The overlay blend mode attribute value (e.g., 'normal', 'multiply', 'overlay').
	 * @param array $def The attribute definition.
	 * @return array CSS rules with CSS custom properties.
	 */
	private static function format_overlay_blend_mode( $val, $def = array() ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		global $current_block_attrs;

		// Check background type - if video, don't apply overlay.
		$background_type = $current_block_attrs['background']['type'] ?? null;
		if ( 'video' === $background_type ) {
			return array(
				array(
					'selector'   => '',
					'style_attr' => '--spectra-overlay-blend-mode: normal;',
				),
			);
		}

		// If overlayType is 'none' or not 'image', clear the overlay blend mode.
		if ( ! isset( $current_block_attrs['overlayType'] ) || 'image' !== $current_block_attrs['overlayType'] || 'none' === $current_block_attrs['overlayType'] ) {
			return array(
				array(
					'selector'   => '',
					'style_attr' => '--spectra-overlay-blend-mode: normal;',
				),
			);
		}

		if ( is_null( $val ) || '' === $val ) {
			$val = 'normal';
		}

		return array(
			array(
				'selector'   => '',
				'style_attr' => '--spectra-overlay-blend-mode: ' . esc_attr( $val ) . ';',
			),
		);
	}

	/**
	 * Format overlay opacity for CSS.
	 *
	 * Generates CSS custom properties for overlay opacity.
	 *
	 * @since 3.0.0
	 * @param mixed $val The overlay opacity attribute value (0-100).
	 * @param array $def The attribute definition.
	 * @return array CSS rules with CSS custom properties.
	 */
	private static function format_overlay_opacity( $val, $def = array() ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		global $current_block_attrs;

		// Check background type - if video, don't apply overlay.
		$background_type = $current_block_attrs['background']['type'] ?? null;
		if ( 'video' === $background_type ) {
			return array(
				array(
					'selector'   => '',
					'style_attr' => '--spectra-overlay-opacity-value: 0;',
				),
			);
		}

		// If overlayType is 'none' or not 'image', clear the overlay opacity.
		if ( ! isset( $current_block_attrs['overlayType'] ) || 'image' !== $current_block_attrs['overlayType'] || 'none' === $current_block_attrs['overlayType'] ) {
			return array(
				array(
					'selector'   => '',
					'style_attr' => '--spectra-overlay-opacity-value: 0;',
				),
			);
		}

		if ( is_null( $val ) || '' === $val || false === $val || ! is_numeric( $val ) ) {
			$val = 50;
		}

		$opacity_decimal = ( (float) $val ) / 100;

		// Ensure we don't generate NaN.
		if ( ! is_finite( $opacity_decimal ) ) {
			$opacity_decimal = 0.5; // Default to 50%.
		}

		return array(
			array(
				'selector'   => '',
				'style_attr' => '--spectra-overlay-opacity-value: ' . $opacity_decimal . ';',
			),
		);
	}

	/**
	 * Format overlay image for CSS.
	 *
	 * Generates CSS custom properties for overlay images.
	 *
	 * @param mixed $val The overlay image attribute value.
	 * @param array $def The attribute definition.
	 * @return array CSS rules with CSS custom properties.
	 */
	private static function format_overlay_image( $val, $def = array() ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		global $current_block_attrs;

		// Check background type - if video, don't apply overlay.
		$background_type = $current_block_attrs['background']['type'] ?? null;
		if ( 'video' === $background_type ) {
			return array(
				array(
					'selector'   => '',
					'style_attr' => '--spectra-overlay-image: none;',
				),
			);
		}

		// If overlayType is 'none' or not 'image', clear the overlay image.
		if ( ! isset( $current_block_attrs['overlayType'] ) || 'image' !== $current_block_attrs['overlayType'] || 'none' === $current_block_attrs['overlayType'] ) {
			return array(
				array(
					'selector'   => '',
					'style_attr' => '--spectra-overlay-image: none;',
				),
			);
		}

		if ( is_null( $val ) || empty( $val ) ) {
			return array(
				array(
					'selector'   => '',
					'style_attr' => '--spectra-overlay-image: none;',
				),
			);
		}

		$image_url = '';
		if ( is_array( $val ) && isset( $val['url'] ) ) {
			$image_url = $val['url'];
		} elseif ( is_string( $val ) ) {
			$image_url = $val;
		}

		if ( empty( $image_url ) ) {
			return array(
				array(
					'selector'   => '',
					'style_attr' => '--spectra-overlay-image: none;',
				),
			);
		}

		return array(
			array(
				'selector'   => '',
				'style_attr' => '--spectra-overlay-image: url("' . esc_url_raw( $image_url ) . '");',
			),
		);
	}

	/**
	 * Format overlay type for CSS.
	 *
	 * This formatter doesn't generate CSS directly but ensures overlayType is available
	 * in the global context for other overlay formatters to reference.
	 *
	 * @param mixed $val The overlay type attribute value.
	 * @param array $def The attribute definition.
	 * @return array Empty array - no CSS rules generated.
	 */
	private static function format_overlay_type( $val, $def = array() ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		// This formatter doesn't generate CSS but ensures overlayType is tracked
		// for use by other overlay formatters.
		return array();
	}

	/**
	 * Format image scale value for CSS object-fit property.
	 *
	 * Converts WordPress image scale values to CSS object-fit values. Returns
	 * null when no explicit value is set so the calling pipeline skips emitting
	 * a per-block `object-fit` rule — the previous `'fill'` fallback wrote a
	 * `object-fit: fill` rule on every core/image without an explicit `scale`,
	 * overriding any className-driven utility (e.g. Tailwind `object-cover`)
	 * authored on the `<figure>` and silently distorting aspect-mismatched
	 * images. UI users who pick a value via the block panel still emit as
	 * before.
	 *
	 * @since 3.0.0
	 *
	 * @param mixed $val The scale value.
	 * @return string|null CSS object-fit value, or null to skip emission.
	 */
	private static function format_image_scale( $val ): ?string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
		if ( is_null( $val ) ) {
			return null;
		}

		// Map WordPress scale values to CSS object-fit values.
		$scale_map = array(
			'cover'      => 'cover',
			'contain'    => 'contain',
			'fill'       => 'fill',
			'none'       => 'none',
			'scaleDown'  => 'scale-down',
			'scale-down' => 'scale-down',
		);

		return isset( $scale_map[ $val ] ) ? $scale_map[ $val ] : null;
	}

	/**
	 * The marker classes for every registered attribute a block has authored.
	 *
	 * One class per attribute with a value on any device, `spectra-has-{attr}`
	 * in kebab case. Consumer stylesheets gate the rules that read a parent's
	 * context carriers on these, so a chain like
	 * `var(--spectra-background-color-hover) !important` exists only where
	 * someone set that colour. Without the gate an unset custom property makes
	 * the declaration invalid at computed-value time, which computes to
	 * `unset`; with `!important` that wipes whatever was there, core's own
	 * block-supports background included.
	 *
	 * Registering an attribute strips it from the root before render, so the
	 * class the block's controller used to add from the inline paint is gone.
	 * This is its replacement, read from the same store the generator paints.
	 *
	 * @since 1.0.17
	 * @param string               $block_name The block name.
	 * @param array<string, mixed> $attrs      The block's attributes, store included.
	 * @return string[] The marker classes, possibly empty.
	 */
	public static function authored_marker_classes( string $block_name, array $attrs ): array {
		$definitions = apply_filters( 'spectra_blocks_responsive_attr_definitions', self::ATTR_DEFINITIONS );
		$block_defs  = is_array( $definitions ) ? ( $definitions[ $block_name ] ?? array() ) : array();
		$classes     = array();

		if ( ! is_array( $block_defs ) ) {
			return $classes;
		}

		foreach ( array_keys( $block_defs ) as $attr ) {
			if ( self::attr_authored_on_any_device( (string) $attr, $attrs ) ) {
				$classes[] = 'spectra-has-' . strtolower( (string) preg_replace( '/([a-z0-9])([A-Z])/', '$1-$2', (string) $attr ) );
			}
		}

		return $classes;
	}

	/**
	 * Whether an attribute is authored on the block at all — base attrs or
	 * ANY responsiveControls device slice. Gate for `reset_only` defaults:
	 * a cross-breakpoint reset is meaningful only when some breakpoint
	 * authored the attribute.
	 *
	 * @since 1.0.0
	 *
	 * @param string $attr        Attribute key.
	 * @param array  $block_attrs Full block attributes.
	 * @return bool
	 */
	private static function attr_authored_on_any_device( string $attr, array $block_attrs ): bool {
		if ( isset( $block_attrs[ $attr ] ) ) {
			return true;
		}
		$rc = $block_attrs['responsiveControls'] ?? array();
		if ( is_array( $rc ) ) {
			foreach ( $rc as $device_attrs ) {
				if ( is_array( $device_attrs ) && isset( $device_attrs[ $attr ] ) ) {
					return true;
				}
			}
		}

		return false;
	}

	/**
	 * Build a gradient string with per-device angle and stop-position overrides.
	 *
	 * Parses a CSS gradient string and replaces the angle (linear) or stop positions
	 * (both linear and radial) with the supplied override values.
	 *
	 * @since 1.0.0
	 *
	 * @param string   $base_gradient The base CSS gradient string.
	 * @param int|null $angle         Override angle (degrees). Null = keep original.
	 * @param int|null $location1     Override first stop position (%). Null = keep original.
	 * @param int|null $location2     Override second stop position (%). Null = keep original.
	 * @return string The modified gradient string, or the original if it cannot be parsed.
	 */
	public static function build_gradient_with_overrides( string $base_gradient, $angle = null, $location1 = null, $location2 = null ): string {
		if ( empty( $base_gradient ) ) {
			return $base_gradient;
		}

		if ( null === $angle && null === $location1 && null === $location2 ) {
			return $base_gradient;
		}

		$is_linear = ( 0 === strpos( $base_gradient, 'linear-gradient' ) );
		$is_radial = ( 0 === strpos( $base_gradient, 'radial-gradient' ) );

		if ( ! $is_linear && ! $is_radial ) {
			return $base_gradient;
		}

		// Extract inner content between the outermost parentheses.
		$start = strpos( $base_gradient, '(' );
		$end   = strrpos( $base_gradient, ')' );

		if ( false === $start || false === $end ) {
			return $base_gradient;
		}

		$inner = substr( $base_gradient, $start + 1, $end - $start - 1 );

		// Split on top-level commas (ignore commas inside parentheses, e.g. rgba()).
		$parts     = array();
		$depth     = 0;
		$buffer    = '';
		$inner_len = strlen( $inner );
		for ( $i = 0; $i < $inner_len; $i++ ) {
			$ch = $inner[ $i ];
			if ( '(' === $ch ) {
				++$depth;
			} elseif ( ')' === $ch ) {
				--$depth;
			}
			if ( ',' === $ch && 0 === $depth ) {
				$parts[] = trim( $buffer );
				$buffer  = '';
			} else {
				$buffer .= $ch;
			}
		}
		if ( '' !== trim( $buffer ) ) {
			$parts[] = trim( $buffer );
		}

		if ( count( $parts ) < 2 ) {
			return $base_gradient;
		}

		$first_idx = 0; // Index of the first color stop.

		// For linear-gradient, first part may be the angle; replace it if override provided.
		if ( $is_linear ) {
			if ( preg_match( '/^-?\d+(\.\d+)?deg$/i', $parts[0] ) || preg_match( '/^to\s+/i', $parts[0] ) ) {
				if ( null !== $angle ) {
					$parts[0] = (int) $angle . 'deg';
				}
				$first_idx = 1;
			} elseif ( null !== $angle ) {
				// No angle part; insert one if override is provided.
				array_unshift( $parts, (int) $angle . 'deg' );
				$first_idx = 1;
			}
		}

		// Apply location1 override to the first color stop.
		if ( null !== $location1 && isset( $parts[ $first_idx ] ) ) {
			// Replace trailing position value (e.g. "red 0%" → "red 10%").
			$parts[ $first_idx ] = preg_replace( '/-?\d+(\.\d+)?%\s*$/', (int) $location1 . '%', (string) $parts[ $first_idx ] ) ?? $parts[ $first_idx ];
		}

		// Apply location2 override to the last color stop.
		$last_idx = count( $parts ) - 1;
		if ( null !== $location2 && $last_idx > $first_idx ) {
			$parts[ $last_idx ] = preg_replace( '/-?\d+(\.\d+)?%\s*$/', (int) $location2 . '%', (string) $parts[ $last_idx ] ) ?? $parts[ $last_idx ];
		}

		$type = $is_linear ? 'linear-gradient' : 'radial-gradient';
		return $type . '(' . implode( ', ', $parts ) . ')';
	}
}
