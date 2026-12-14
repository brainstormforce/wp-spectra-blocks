/**
 * External dependencies.
 */
import Swiper from 'swiper';
import { applyFilters } from '@wordpress/hooks';
import { __, _n, _x, sprintf } from '@wordpress/i18n';

/**
 * Selector for focusable elements used throughout the slider.
 *
 * @type {string}
 */
const FOCUSABLE_SELECTOR =
       'a[href], button:not([disabled]), input:not([disabled]), textarea:not([disabled]), select:not([disabled]), details, [tabindex]:not([tabindex="-1"])';

/**
 * Utility to focus the first focusable element inside a slide.
 *
 * @param {Element} slide Slide element to search within.
 */
const focusFirstFocusable = ( slide ) => {
       if ( ! slide ) {
               return;
       }
       const firstFocusable = slide.querySelector( FOCUSABLE_SELECTOR );
       if ( firstFocusable ) {
               firstFocusable.focus();
       }
};

/**
 * Trigger animations for elements in a slide.
 *
 * @param {Element} slide The slide element to animate.
 */
const triggerSlideAnimations = ( slide ) => {
	if ( ! slide ) {
		return;
	}

	// First, ensure all non-animated elements are visible (fallback for elements without animations)
	const allElements = slide.querySelectorAll( '*' );
	allElements.forEach( ( element ) => {
		if ( ! element.hasAttribute( 'data-aos' ) && element.style.visibility === 'hidden' ) {
			element.style.visibility = 'visible';
		}
	} );
	
	// Handle animated elements
	const animatedElements = slide.querySelectorAll( '[data-aos]' );
	
	animatedElements.forEach( ( element ) => {
		// Get animation properties from data attributes
		const animationType = element.getAttribute( 'data-aos' );
		const animationDelay = parseInt( element.getAttribute( 'data-aos-delay' ) ) || 0;
		const animationDuration = parseInt( element.getAttribute( 'data-aos-duration' ) ) || 1000;
		const animationEasing = element.getAttribute( 'data-aos-easing' ) || 'ease';
		
		if ( ! animationType ) {
			// If no animation type, just show the element
			element.style.visibility = 'visible';
			return;
		}
		
		// Initialize animation timeouts object
		if ( ! element.animationTimeouts ) {
			element.animationTimeouts = {};
		}
		
		// Clear previous timeouts to prevent conflicts
		clearTimeout( element.animationTimeouts.start );
		clearTimeout( element.animationTimeouts.end );
		
		// Reset animation state but keep element hidden until animation starts
		element.classList.remove( 'aos-animate' );
		element.style.transitionDuration = '0s';
		element.style.transitionTimingFunction = animationEasing;
		
		// Start animation sequence with proper timing
		element.animationTimeouts.start = setTimeout( () => {
			// Show element and start animation
			element.style.visibility = 'visible';
			element.style.transitionDuration = `${ animationDuration / 1000 }s`;
			element.classList.add( 'aos-animate' );
		}, animationDelay );
		
		// Clean up after animation completes
		element.animationTimeouts.end = setTimeout( () => {
			// Keep the animation state but clean up temporary styles
			element.style.transitionDuration = '';
			element.style.transitionTimingFunction = '';
		}, animationDelay + animationDuration );
	} );
};

/**
 * Initialize the slider.
 *
 * @param {string} sliderId The ID of the slider.
 */
const initSlider = ( sliderId ) => {
	// Get the slider element.
	const sliderElement = document.getElementById( sliderId );
	if ( ! sliderElement ) {
		return;
	}

	// Get the Swiper parameters.
	let params = {};
	try {
		params = JSON.parse( sliderElement.dataset.swiper || '{}' );
	} catch ( e ) {
		return;
	}

	// Get the Swiper container.
	const swiperContainer = sliderElement.querySelector( '.swiper' );

	// Get the next and previous buttons.
	const nextEl = sliderElement.querySelector(
		'.spectra-slider-container .swiper-button-next'
	);
	const prevEl = sliderElement.querySelector(
		'.spectra-slider-container .swiper-button-prev'
	);
	const paginationEl = sliderElement.querySelector( '.swiper-pagination' );

	// Counted before Swiper starts, so it is the slides the page printed.
	const slideCount = swiperContainer
		? swiperContainer.querySelectorAll( ':scope > .swiper-wrapper > .swiper-slide' ).length
		: 0;

	// The standalone swiper-bundle.min.js pre-registers all standard modules
	// (Navigation, Pagination, Autoplay, HashNavigation, A11y, etc.).
	// Only custom/third-party modules from extensions need to be passed here.
	const modules = applyFilters( 'spectra.sliderModules', [], params );
	params = applyFilters( 'spectra.sliderParams', params, params );

	// Sanitize slidesPerView values - convert 'auto' to numeric 1 for legacy data.
	const sanitizeSlidesPerView = ( value ) => {
		if ( 'auto' === value || ! value ) {
			return 1;
		}
		const numValue = parseFloat( value );
		return isNaN( numValue ) ? 1 : numValue;
	};

	// Sanitize main slidesPerView.
	if ( params.slidesPerView ) {
		params.slidesPerView = sanitizeSlidesPerView( params.slidesPerView );
	}

	// Sanitize breakpoints slidesPerView values.
	if ( params.breakpoints ) {
		Object.keys( params.breakpoints ).forEach( ( breakpoint ) => {
			if ( params.breakpoints[ breakpoint ].slidesPerView ) {
				params.breakpoints[ breakpoint ].slidesPerView = sanitizeSlidesPerView(
					params.breakpoints[ breakpoint ].slidesPerView
				);
			}
		} );
	}

	// A visitor who asked for less motion gets no autoplay and no slide animation:
	// a slide changes in place. Read once when the slider starts.
	const reduceMotion = !! window.matchMedia?.( '(prefers-reduced-motion: reduce)' )?.matches;

	// Create the Swiper configuration.
	const config = {
		...( modules.length > 0 ? { modules } : {} ),
		...params,
		...( reduceMotion ? { speed: 0 } : {} ),
		// Base slider settings.
		slidesPerView: params.slidesPerView || 1,
		spaceBetween: 'number' === typeof( params?.spaceBetween ) ? params.spaceBetween : 30,
		loop: params.loop === true,
		watchOverflow: true,
		// Populate swiper.visibleSlides / .swiper-slide-visible so focus
		// management can expose every on-screen slide, not just the active one.
		watchSlidesProgress: true,
		allowTouchMove: params.allowTouchMove !== false,
		keyboard: {
			enabled: true,
			onlyInViewport: true,
		},
		
		// Screen reader messages. Swiper fills `{{index}}` and `{{slidesLength}}`
		// in the bullet and slide labels only; it sets the carousel's own label as
		// written, so that one is built here from the slide count (#1242).
		a11y: {
			enabled: true,
			prevSlideMessage: __( 'Previous slide', 'spectra-blocks' ),
			nextSlideMessage: __( 'Next slide', 'spectra-blocks' ),
			firstSlideMessage: __( 'This is the first slide', 'spectra-blocks' ),
			lastSlideMessage: __( 'This is the last slide', 'spectra-blocks' ),
			/* translators: Keep {{index}} as written; it is replaced with the slide number. */
			paginationBulletMessage: __( 'Go to slide {{index}}', 'spectra-blocks' ),
			/* translators: Keep {{index}} and {{slidesLength}} as written; they are replaced with the slide number and the number of slides. */
			slideLabelMessage: __( 'Slide {{index}} of {{slidesLength}}', 'spectra-blocks' ),
			/* translators: %d: Number of slides in the slider. */
			containerMessage: sprintf( _n( 'Slider with %d slide', 'Slider with %d slides', slideCount, 'spectra-blocks' ), slideCount ),
			containerRoleDescriptionMessage: _x( 'carousel', 'screen reader name for the slider', 'spectra-blocks' ),
			itemRoleDescriptionMessage: _x( 'slide', 'screen reader name for one slide of the slider', 'spectra-blocks' ),
		},
		
		// Navigation settings.
		navigation: params.navigation ? {
			nextEl,
			prevEl,
			enabled: true,
			clickable: true,
			disabledClass: 'swiper-button-disabled',
		} : false,

		// Pagination settings.
		pagination: params.pagination ? {
			el: paginationEl,
			clickable: true,
			type: 'bullets',
		} : false,

		// Autoplay settings - Fixed configuration
		autoplay: params.autoplay && ! reduceMotion ? {
			delay: params.autoplay.delay || 3000,
			disableOnInteraction: params.autoplay.disableOnInteraction,
			pauseOnMouseEnter: params.autoplay.pauseOnMouseEnter,
		} : false,

		// Hash navigation.
		hashNavigation: params.hashNavigation || false,

		// Responsive breakpoints.
		breakpoints: params.breakpoints || {},

		// Event handlers for accessibility.
		on: {
			init( swiper ) {
				setTimeout( () => {
					swiper.update();
					// Set the initial focus state so visible slides are exposed
					// before any navigation happens.
					manageSlideFocus( swiper );
					// Initialize AOS for the initial slide.
					if ( typeof window.AOS !== 'undefined' ) {
						window.AOS.init();
					}
					
					// Hide all animated elements by default across all slides
					swiper.slides.forEach( ( slide ) => {
						const animatedElements = slide.querySelectorAll( '[data-aos]' );
						animatedElements.forEach( ( element ) => {
							// Ensure animated elements are hidden by default
							element.style.visibility = 'hidden';
							element.classList.remove( 'aos-animate' );
							// Reset any previous animation styles
							element.style.transitionDuration = '';
							element.style.transitionTimingFunction = '';
							element.style.transform = '';
							element.style.opacity = '';
						} );
					} );
					
					// Then trigger animations for the currently active slide
					const activeSlide = swiper.slides[ swiper.activeIndex ];
					if ( activeSlide ) {
						// Small delay to ensure clean initialization
						setTimeout( () => {
							triggerSlideAnimations( activeSlide );
						}, 50 );
					}
				}, 100 );
			},
			// Reset animations when slide transition starts.
			slideChangeTransitionStart( swiper ) {
				// Reset animations for all slides to ensure clean state
				swiper.slides.forEach( ( slide ) => {
					const animatedElements = slide.querySelectorAll( '[data-aos]' );
					animatedElements.forEach( ( element ) => {
						// Clear any running animation timeouts to prevent conflicts
						if ( element.animationTimeouts ) {
							clearTimeout( element.animationTimeouts.start );
							clearTimeout( element.animationTimeouts.end );
							element.animationTimeouts = {};
						}
						
						// Immediately hide animated elements to prevent visual glitches
						element.style.visibility = 'hidden';
						
						// Reset animation state and clear any applied styles
						element.classList.remove( 'aos-animate' );
						element.style.transitionDuration = '';
						element.style.transitionTimingFunction = '';
						element.style.transform = '';
						element.style.opacity = '';
					} );
				} );
			},
			// Trigger animations when slide transition ends.
			slideChangeTransitionEnd( swiper ) {
				const activeSlide = swiper.slides[ swiper.activeIndex ];
				if ( activeSlide ) {
					// Trigger animations for the active slide
					triggerSlideAnimations( activeSlide );
				}
				setTimeout( () => swiper.update(), 100 );
				setupAccessibilityFeatures( swiper );
				manageSlideFocus( swiper );
			},
			slideChange( swiper ) {
				manageSlideFocus( swiper );
			},
			// Breakpoints and resizes change how many slides are visible, so
			// re-evaluate which slides should be exposed.
			breakpoint( swiper ) {
				manageSlideFocus( swiper );
			},
			resize( swiper ) {
				manageSlideFocus( swiper );
			},
		},
	};

	// Create the Swiper instance.
	const swiper = new Swiper( swiperContainer, config );

	// Setup enhanced focus management.
	setupEnhancedFocusManagement( swiper, sliderElement, params, reduceMotion );

	// Dispatch event for extensions.
	const event = new CustomEvent( 'spectra-slider-init', {
		detail: {
			slider: swiper,
			config,
			element: sliderElement,
		}
	} );
	document.dispatchEvent( event );

	// Store the Swiper instance on the slider element.
	sliderElement.swiperInstance = swiper

	// Only add autoplay-related event listeners if autoplay is enabled: never under
	// reduced motion, where a mouse leaving the slider would otherwise start it.
	if ( params.autoplay && ! reduceMotion ) {
		// Touch events - only add custom pause/resume behavior when disableOnInteraction is false
		// When disableOnInteraction is true, Swiper handles it natively (stops permanently on interaction)
		if ( params.autoplay.disableOnInteraction === false ) {
			swiper.on( 'touchStart', () => {
				swiper.autoplay.stop();
			} );

			swiper.on( 'touchEnd', () => {
				swiper.autoplay.start();
			} );
		}

		// Mouse events - add pause/resume behavior when pauseOnMouseEnter is true.
		if ( params.autoplay.pauseOnMouseEnter === true ) {
			// With disableOnInteraction, autoplay stops for good once the visitor moves the
			// slider (an arrow, a dot, a swipe, the keyboard): a mouse leaving it afterwards
			// must not start it again. Swiper marks its own moves (autoplay, loop and hash
			// fixes) as internal, so any other move is the visitor's.
			let movedByVisitor = false;
			if ( params.autoplay.disableOnInteraction === true ) {
				swiper.on( 'beforeTransitionStart', ( _swiper, _speed, internal ) => {
					if ( ! internal ) {
						movedByVisitor = true;
					}
				} );
			}

			swiperContainer.addEventListener( 'mouseenter', () => {
				swiper.autoplay.stop();
			} );

			swiperContainer.addEventListener( 'mouseleave', () => {
				if ( ! movedByVisitor ) {
					swiper.autoplay.start();
				}
			} );
		}
	}

	return swiper;
};

/**
 * Setup accessibility features for the slider.
 *
 * @param {Object} swiper The Swiper instance.
 */
function setupAccessibilityFeatures( swiper ) {
	const slides = swiper.slides;

	// Swiper's own slide messages, translated in initSlider(), so these labels say the
	// same as Swiper's and follow the site language (#1242). Same strings as fallback.
	const a11y = swiper.params.a11y || {};
	const slideLabel = a11y.slideLabelMessage || __( 'Slide {{index}} of {{slidesLength}}', 'spectra-blocks' );
	const slideRole = a11y.itemRoleDescriptionMessage || _x( 'slide', 'screen reader name for one slide of the slider', 'spectra-blocks' );

	// Add proper ARIA attributes to slides.
	slides.forEach( ( slide, index ) => {
		// In loop mode Swiper moves the slide elements around, so a slide is numbered by
		// its own index (as Swiper's own labels are), never by where it sits now.
		const ownIndex = swiper.params.loop ? parseInt( slide.getAttribute( 'data-swiper-slide-index' ), 10 ) : index;
		const number = Number.isNaN( ownIndex ) ? index + 1 : ownIndex + 1;

		// Ensure proper role and aria attributes.
		slide.setAttribute( 'role', 'tabpanel' );
		slide.setAttribute( 'aria-roledescription', slideRole );
		slide.setAttribute(
			'aria-label',
			slideLabel.replace( /\{\{index\}\}/g, number ).replace( /\{\{slidesLength\}\}/g, slides.length )
		);

		// Add unique IDs if not present.
		if ( ! slide.id ) {
			slide.id = `slide-${ number }`;
		}
	} );
}

/**
 * Manage focus for slides and their focusable content.
 *
 * @param {Object} swiper The Swiper instance.
 */
function manageSlideFocus( swiper ) {
	const slides = swiper.slides;
	const activeIndex = swiper.activeIndex;
	const visibleSlides = swiper.visibleSlides || [];

	slides.forEach( ( slide, index ) => {
		const isActive = index === activeIndex;
		// A slide is exposed when it is on screen, not only when it is active.
		// Requires watchSlidesProgress in the Swiper config.
		const isVisible = isActive || visibleSlides.includes( slide );
               const focusableElements = slide.querySelectorAll( FOCUSABLE_SELECTOR );

		// aria-current marks the active slide only.
		if ( isActive ) {
			slide.setAttribute( 'aria-current', 'true' );
		} else {
			slide.removeAttribute( 'aria-current' );
		}

		if ( isVisible ) {
			// Visible slides: readable by screen readers and keyboard-reachable.
			slide.removeAttribute( 'aria-hidden' );

			// Restore original tabindex values for focusable elements.
			focusableElements.forEach( el => {
				const originalTabindex = el.getAttribute( 'data-original-tabindex' );
				if ( originalTabindex !== null ) {
					if ( originalTabindex === 'null' ) {
						el.removeAttribute( 'tabindex' );
					} else {
						el.setAttribute( 'tabindex', originalTabindex );
					}
					el.removeAttribute( 'data-original-tabindex' );
				}
			} );
		} else {
			// Off-screen slides: hide from screen readers and make content non-focusable.
			slide.setAttribute( 'aria-hidden', 'true' );

			// Store original tabindex and make elements non-focusable. Guard against
			// clobbering a previously stored value when a slide stays hidden across calls.
			focusableElements.forEach( el => {
				if ( el.getAttribute( 'data-original-tabindex' ) === null ) {
					const currentTabindex = el.getAttribute( 'tabindex' );
					el.setAttribute( 'data-original-tabindex', currentTabindex || 'null' );
				}
				el.setAttribute( 'tabindex', '-1' );
			} );
		}
	} );
}

/**
 * Setup enhanced focus management for proper keyboard navigation.
 *
 * @param {Object}  swiper        The Swiper instance.
 * @param {Element} sliderElement The slider container element.
 * @param {Object}  params        The slider configuration parameters.
 * @param {boolean} reduceMotion  The visitor asked for less motion: autoplay never starts.
 */
function setupEnhancedFocusManagement( swiper, sliderElement, params, reduceMotion ) {
	// Ensure navigation buttons are always focusable.
	const prevButton = sliderElement.querySelector( '.swiper-button-prev' );
	const nextButton = sliderElement.querySelector( '.swiper-button-next' );
	const paginationBullets = sliderElement.querySelectorAll( '.swiper-pagination-bullet' );
	
	// Make sure navigation buttons maintain proper tabindex.
	if ( prevButton ) {
		prevButton.setAttribute( 'tabindex', '0' );
	}
	
	if ( nextButton ) {
		nextButton.setAttribute( 'tabindex', '0' );
	}
	
	// Handle pagination bullets.
	paginationBullets.forEach( bullet => {
		bullet.setAttribute( 'tabindex', '0' );
	} );
	
	// Handle keyboard navigation on slider controls.
	sliderElement.addEventListener( 'keydown', ( event ) => {
		const { key, target } = event;
		
		// Arrow key navigation when focused on navigation buttons or pagination.
		if ( target.classList.contains( 'swiper-button-prev' ) || 
			 target.classList.contains( 'swiper-button-next' ) ||
			 target.classList.contains( 'swiper-pagination-bullet' ) ) {
			
			if ( key === 'ArrowLeft' || key === 'ArrowUp' ) {
				event.preventDefault();
				swiper.slidePrev();
				// After keyboard navigation, focus on first focusable element in new slide for accessibility.
                               setTimeout( () => {
                                       focusFirstFocusable( swiper.slides[ swiper.activeIndex ] );
                               }, 100 );
			} else if ( key === 'ArrowRight' || key === 'ArrowDown' ) {
				event.preventDefault();
				swiper.slideNext();
				// After keyboard navigation, focus on first focusable element in new slide for accessibility
                               setTimeout( () => {
                                       focusFirstFocusable( swiper.slides[ swiper.activeIndex ] );
                               }, 100 );
			}
		}
		
		// Home/End navigation.
		if ( key === 'Home' && event.ctrlKey ) {
			event.preventDefault();
			swiper.slideTo( 0 );
			// Focus on first focusable element in first slide.
                       setTimeout( () => {
                               const firstSlide = swiper.slides[ 0 ];
                               focusFirstFocusable( firstSlide );
                       }, 100 );
		} else if ( key === 'End' && event.ctrlKey ) {
			event.preventDefault();
			swiper.slideTo( swiper.slides.length - 1 );
			// Focus on first focusable element in last slide.
                       setTimeout( () => {
                               const lastSlide = swiper.slides[ swiper.slides.length - 1 ];
                               focusFirstFocusable( lastSlide );
                       }, 100 );
		}
	} );
	
	// Only add focus-based autoplay management if autoplay is enabled and disableOnInteraction is false
	// When disableOnInteraction is true, let Swiper handle it natively without any custom interference
	// Never under reduced motion, where focus leaving the slider would otherwise start autoplay.
	if ( params.autoplay && ! reduceMotion && params.autoplay.disableOnInteraction === false ) {
		// Pause autoplay when any interactive element gets focus.
	sliderElement.addEventListener( 'focusin', () => {
		if ( swiper.autoplay && swiper.autoplay.running ) {
			swiper.autoplay.stop();
		}
	} );
	
		// Resume autoplay when focus leaves the slider (with delay to handle focus transitions).
	sliderElement.addEventListener( 'focusout', () => {
		setTimeout( () => {
				// Only resume autoplay if focus has completely left the slider.
			if ( ! sliderElement.contains( sliderElement.ownerDocument.activeElement ) && 
				 swiper.autoplay &&  
				 swiper.autoplay.paused ) {
				swiper.autoplay.start();
			}
		}, 100 );
	} );
	}
}

// Initialize all sliders.
const initAllSliders = () => {
	const sliders = document.querySelectorAll( '.wp-block-spectra-slider[id]' );
	sliders.forEach( ( slider ) => {
		if ( slider.id && ! slider.swiperInstance ) {
			initSlider( slider.id );
		}
	} );
};

// Initialize on DOM content loaded.
if ( document.readyState === 'loading' ) {
	document.addEventListener( 'DOMContentLoaded', initAllSliders );
} else {
	initAllSliders();
}

// Re-init on dynamic content changes.
document.addEventListener( 'spectra-blocks-content-update', initAllSliders );

// Clean up on block removal.
document.addEventListener( 'spectra-blocks-content-remove', ( event ) => {
	const slider = event.target.closest( '.wp-block-spectra-slider' );
	if ( slider && slider.swiperInstance ) {
		slider.swiperInstance.destroy( true, true );
		delete slider.swiperInstance;
	}
} );
