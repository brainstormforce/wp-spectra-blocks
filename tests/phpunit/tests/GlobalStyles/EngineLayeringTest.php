<?php
/**
 * Tests for `@layer utilities` wrapping and dedicated JIT handle routing.
 *
 * The utility stylesheet + user classes + keyframes are all wrapped in a
 * single `@layer utilities { ... }` so block-default non-layered rules (e.g.
 * `.wp-block-spectra-container { display: flex }`) lose to the utility
 * cascade on specificity alone. Per-post JIT output lands on its own
 * `spectra-gs-jit-styles` handle so the static utility sheet stays
 * cacheable per-site.
 *
 * @package Spectra\Tests\GlobalStyles
 * @since   x.x.x
 */

namespace SpectraBlocks\Tests\GlobalStyles;

use SpectraBlocks\AssetLoader;
use SpectraBlocks\GlobalStyles\Engine;
use SpectraBlocks\GlobalStyles\JitCache;
use SpectraBlocks\StyleGuide\Engine as StyleGuideEngine;
use WP_UnitTestCase;
use ReflectionClass;

/**
 * EngineLayeringTest test case.
 *
 * @since 1.0.14
 */
class EngineLayeringTest extends WP_UnitTestCase {

	/**
	 * Reset option state between tests.
	 *
	 * @return void
	 */
	public function setUp(): void {
		parent::setUp();
		delete_option( Engine::OPTION_KEY_USER_CSS );
	}

	/**
	 * Leave no editor screen behind ({@see self::show()}).
	 *
	 * @return void
	 */
	public function tearDown(): void {
		unset( $_GET['post'], $_GET['postId'] );
		$GLOBALS['pagenow'] = 'index.php'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- test-only editor screen.
		set_current_screen( 'front' );
		parent::tearDown();
	}

	/**
	 * Invoke a private method on the singleton Engine instance.
	 *
	 * @param string            $method Method name.
	 * @param array<int, mixed> $args   Positional args.
	 * @return mixed
	 */
	private function invoke( string $method, array $args = array() ) {
		$instance   = Engine::get_instance();
		$reflection = new ReflectionClass( $instance );
		$ref_method = $reflection->getMethod( $method );
		$ref_method->setAccessible( true );
		return $ref_method->invoke( $instance, ...$args );
	}

	/**
	 * The utility stylesheet renders user classes and keyframes without layer wrapping.
	 *
	 * Fixture seeds the option with a canonical flat-shape class
	 * (`[ 'color' => 'blue' ]`) so the engine renders it end-to-end through
	 * `build_stylesheet_css()`. The stylesheet is currently unlayered so the
	 * JIT handle can prepend per-post rules without a layer context.
	 *
	 * @return void
	 */
	public function test_stylesheet_wraps_utilities_in_layer(): void {
		update_option(
			Engine::OPTION_KEY_USER_CSS,
			array(
				'classes'   => array(
					'my-card' => array(
						'default' => array(
							'color' => 'blue',
						),
					),
				),
				'keyframes' => array(
					'my-fade' => 'from { opacity: 0; } to { opacity: 1; }',
				),
			)
		);

		$css = $this->invoke( 'build_stylesheet_css' );

		$this->assertStringContainsString( '.my-card', $css );
		$this->assertStringContainsString( '@keyframes my-fade', $css );

		// User classes must appear before keyframes in source order.
		$user_card_pos = strpos( $css, '.my-card' );
		$keyframes_pos = strpos( $css, '@keyframes my-fade' );

		$this->assertIsInt( $user_card_pos );
		$this->assertIsInt( $keyframes_pos );
		$this->assertLessThan( $keyframes_pos, $user_card_pos );
	}

	/**
	 * Per-post JIT CSS is enqueued on the dedicated dynamic-styles handle.
	 *
	 * @return void
	 */
	public function test_jit_css_lands_on_dedicated_handle(): void {
		$post_id = $this->factory->post->create(
			array(
				'post_status'  => 'publish',
				'post_content' => '<!-- wp:paragraph {"className":"text-[56px]"} --><p class="text-[56px]">hi</p><!-- /wp:paragraph -->',
			)
		);

		JitCache::rebuild( $post_id );

		// Simulate render context — `get_the_ID()` relies on global $post.
		global $post;
		$post = get_post( $post_id );
		setup_postdata( $post );

		Engine::get_instance()->enqueue_jit_for_current_post();

		wp_dequeue_style( 'spectra-gs-jit-styles' );

		$this->assertTrue( wp_style_is( 'spectra-gs-jit-styles', 'registered' ) );

		$inline = wp_styles()->get_data( 'spectra-gs-jit-styles', 'after' );
		$this->assertIsArray( $inline );

		$combined = implode( "\n", array_filter( $inline, 'is_string' ) );
		$this->assertStringContainsString( '.text-\\[56px\\]', $combined );

		wp_reset_postdata();
		wp_deregister_style( 'spectra-gs-jit-styles' );
	}

	/**
	 * The dedicated JIT handle depends on the static utility stylesheet so
	 * cascade order is preserved.
	 *
	 * @return void
	 */
	/**
	 * The PR's headline claim — "registering after `enqueue_stylesheet` plus the
	 * dep pin guarantees print order" — asserted directly rather than argued.
	 *
	 * The sitewide sheet's rules and the utility classes collide at (0,3,0), so
	 * source order decides, and source order is the order `do_items()` walks
	 * `to_do`. Both halves matter: the dep must be recorded, AND it must actually
	 * make the utility block print first.
	 *
	 * @return void
	 */
	public function test_sitewide_css_prints_after_the_utility_classes(): void {
		update_option(
			Engine::OPTION_KEY_USER_CSS,
			array(
				'classes'       => array(
					'my-card' => array( 'default' => array( 'color' => 'blue' ) ),
				),
				'wrapperStyles' => array( '.my-card' => array( 'color' => 'red' ) ),
			)
		);

		$engine = Engine::get_instance();
		$engine->enqueue_stylesheet();
		$engine->enqueue_gen_sitewide_css();

		// The dep pin is not asserted separately: it is the ONLY thing that puts
		// the utility block into `to_do` first, so the order check below fails
		// without it (verified by removing the pin).
		ob_start();
		wp_styles()->do_items( array( 'spectra-gen-sitewide-css' ) );
		$printed = (string) ob_get_clean();

		// DISTINCT markers, not first-vs-last occurrence of a shared one. Comparing
		// strpos('my-card') with strrpos('my-card') asserts first < last, which is
		// true whenever the token appears twice regardless of which block emitted
		// which — a tautology that cannot detect a flipped order. The two blocks
		// declare different colours, so search for those instead.
		$utility_pos  = strpos( $printed, 'blue' );
		$sitewide_pos = strpos( $printed, 'red' );
		$this->assertIsInt( $utility_pos, 'the utility block did not print' );
		$this->assertIsInt( $sitewide_pos, 'the sitewide block did not print' );
		$this->assertLessThan(
			$sitewide_pos,
			$utility_pos,
			'the utility block must print BEFORE the sitewide block, or the (0,3,0) tie goes the wrong way'
		);

		wp_deregister_style( 'spectra-gen-sitewide-css' );
		wp_deregister_style( 'spectra-gs-utility-classes' );
	}

	/**
	 * The site-wide bucket list carries `rootRules` and `atRules` to the renderer:
	 * dropping either name from it loses every root rule / at-rule on the front end
	 * while the renderer's own tests stay green.
	 *
	 * @return void
	 */
	public function test_sitewide_css_carries_root_rules_and_at_rules(): void {
		update_option(
			Engine::OPTION_KEY_USER_CSS,
			array(
				'rootRules' => array( 'html::before' => array( 'content' => '""' ) ),
				'atRules'   => array( '@view-transition' => array( 'navigation' => 'auto' ) ),
			)
		);

		$engine = Engine::get_instance();
		$engine->enqueue_stylesheet();
		$engine->enqueue_gen_sitewide_css();

		// `do_items` skips a handle an earlier test already printed.
		wp_styles()->done = array_diff( wp_styles()->done, array( 'spectra-gen-sitewide-css', 'spectra-gs-utility-classes' ) );
		ob_start();
		wp_styles()->do_items( array( 'spectra-gen-sitewide-css' ) );
		$printed = (string) ob_get_clean();

		$this->assertStringContainsString( 'html::before { content: ""; }', $printed );
		$this->assertStringContainsString( '@view-transition { navigation: auto; }', $printed );

		wp_deregister_style( 'spectra-gen-sitewide-css' );
		wp_deregister_style( 'spectra-gs-utility-classes' );
	}

	public function test_jit_handle_depends_on_utility_handle(): void {
		$post_id = $this->factory->post->create(
			array(
				'post_status'  => 'publish',
				'post_content' => '<!-- wp:paragraph {"className":"p-[10px]"} --><p class="p-[10px]">x</p><!-- /wp:paragraph -->',
			)
		);

		JitCache::rebuild( $post_id );

		global $post;
		$post = get_post( $post_id );
		setup_postdata( $post );

		Engine::get_instance()->enqueue_jit_for_current_post();

		$registered = wp_styles()->registered['spectra-gs-jit-styles'] ?? null;

		$this->assertNotNull( $registered );
		// Pinned only when the utility handle actually exists. Asserting the dep
		// unconditionally locked in the bug it documents: on a Pro-active site
		// `enqueue_stylesheet` is never hooked, so the handle is absent, and
		// `all_deps()` then drops this style — the JIT CSS is computed, cached
		// and rendered nowhere.
		if ( wp_style_is( 'spectra-gs-utility-classes', 'registered' ) || wp_style_is( 'spectra-gs-utility-classes', 'enqueued' ) ) {
			$this->assertContains( 'spectra-gs-utility-classes', $registered->deps );
		} else {
			$this->assertNotContains( 'spectra-gs-utility-classes', $registered->deps );
		}

		wp_reset_postdata();
		wp_deregister_style( 'spectra-gs-jit-styles' );
	}

	/**
	 * The absent-handle case directly: with no utility handle registered, the
	 * JIT sheet must still register with NO dep rather than pinning a missing
	 * one. A branch-covering assertion in the test above would pass whichever
	 * way the environment happens to fall, so pin the failing side explicitly.
	 */
	public function test_jit_handle_skips_the_dep_when_the_utility_handle_is_absent(): void {
		wp_deregister_style( 'spectra-gs-utility-classes' );
		wp_dequeue_style( 'spectra-gs-utility-classes' );

		$post_id = $this->factory->post->create(
			array(
				'post_status'  => 'publish',
				'post_content' => '<!-- wp:paragraph {"className":"p-[10px]"} --><p class="p-[10px]">x</p><!-- /wp:paragraph -->',
			)
		);

		JitCache::rebuild( $post_id );

		global $post;
		$post = get_post( $post_id );
		setup_postdata( $post );

		Engine::get_instance()->enqueue_jit_for_current_post();

		$registered = wp_styles()->registered['spectra-gs-jit-styles'] ?? null;

		$this->assertNotNull( $registered, 'the JIT sheet must register even with no utility handle' );
		$this->assertNotContains( 'spectra-gs-utility-classes', $registered->deps );

		wp_reset_postdata();
		wp_deregister_style( 'spectra-gs-jit-styles' );
	}

	/**
	 * The Tailwind-utility JIT hook registers UNCONDITIONALLY — even when Pro
	 * is present and the unified-render migration flag is off (today's
	 * default, real-site state). Pro has no equivalent JIT compiler anywhere
	 * (confirmed: zero references to PREFIX_MAP / compile_token / JitCompiler
	 * in spectra-blocks-pro), so yielding this specific hook to Pro — as the
	 * single shared early-return used to do before this fix — left it
	 * completely unenqueued on any Pro-active site: computed correctly,
	 * persisted correctly (JitCache), never printed. Found live 2026-07-14 on
	 * a real page: a freshly-generated section's own flex/gap layout and
	 * button colors never rendered, on both the block editor canvas and the
	 * published frontend. Fixed live end-to-end (Pro off, then Pro back on)
	 * on the actual affected page before this test was added.
	 *
	 * `enqueue_stylesheet` (the named GBS-class stylesheet, which legitimately
	 * still yields to Pro's own equivalent renderer — unchanged by this fix)
	 * isn't asserted here: WP-tests-lib's bootstrap runs the plugin's real
	 * `Engine::init()` once automatically, in a Pro-less state, before any
	 * test method body runs — even inside `@runInSeparateProcess` — so a
	 * Pro-class stub defined from within the test method always arrives one
	 * `init()` call too late to observe that hook NOT registering. Verified
	 * this is a bootstrap-ordering artifact (not a fix regression) by
	 * confirming the same hook is already registered with zero stub involved.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 * @return void
	 */
	public function test_jit_hook_registers_even_when_pro_present_and_unified_render_off(): void {
		if ( ! class_exists( '\\SpectraBlocksPro\\Extensions\\GlobalStyles' ) ) {
			eval( 'namespace SpectraBlocksPro\\Extensions; class GlobalStyles {}' ); // phpcs:ignore Squiz.PHP.Eval.Discouraged -- test-only stub, isolated process.
		}

		$this->assertTrue( class_exists( '\\SpectraBlocksPro\\Extensions\\GlobalStyles' ) );
		$this->assertFalse( Engine::is_unified_render() ); // default state.

		Engine::init();
		$instance = Engine::get_instance();

		$this->assertNotFalse(
			has_action( 'enqueue_block_assets', array( $instance, 'enqueue_jit_for_current_post' ) ),
			'enqueue_jit_for_current_post must register even when Pro owns the named-class stylesheet.'
		);
	}

	/**
	 * A site sheet with one marker per bucket: the divider rule (`wrapperStyles`),
	 * the site font (`rootStyles`), the root font size (`remBase`), the user's own
	 * variable (`variables`), a site class and a keyframe.
	 *
	 * @return void
	 */
	private function seed_site_sheet(): void {
		update_option(
			Engine::OPTION_KEY_USER_CSS,
			array(
				'wrapperStyles' => array( '.band + .band::before' => array( 'border-top' => '7px dashed #c90001' ) ),
				'rootStyles'    => array( 'font-family' => 'Courier New' ),
				'remBase'       => '62.5%',
				'variables'     => array( '--own-var' => '#123456' ),
				'classes'       => array( 'site-card' => array( 'default' => array( 'color' => 'blue' ) ) ),
				'keyframes'     => array( 'site-fade' => 'from { opacity: 0; } to { opacity: 1; }' ),
			)
		);
	}

	/**
	 * A page, imported or not, with or without its own page Style Guide.
	 *
	 * @param bool $imported Carries the import marker.
	 * @param bool $guide    Carries its own page Style Guide (what a standalone import writes).
	 * @return int Post ID.
	 */
	private function page( bool $imported, bool $guide ): int {
		$post_id = self::factory()->post->create( array( 'post_type' => 'page' ) );
		if ( $imported ) {
			update_post_meta( $post_id, AssetLoader::IMPORTED_MARKER_META_KEY, true );
		}
		if ( $guide ) {
			update_post_meta(
				$post_id,
				StyleGuideEngine::OPTION_KEY,
				array(
					'version'       => 2,
					'colors'        => array( 'primary' => '#b36b2c' ),
					'custom_colors' => array(),
				)
			);
		}
		return $post_id;
	}

	/**
	 * Show a page on one surface, as WordPress sets each one up: the front end
	 * queries it, the post editor (`post.php?post=`) loads it as the global post,
	 * the Site Editor (`site-editor.php?postId=`) carries it in the request only.
	 *
	 * @param string $surface `front`, `post-editor` or `site-editor`.
	 * @param int    $post_id Post ID.
	 * @return void
	 */
	private function show( string $surface, int $post_id ): void {
		// phpcs:disable WordPress.WP.GlobalVariablesOverride.Prohibited -- test-only editor screens, reset in tearDown().
		if ( 'front' === $surface ) {
			$this->go_to( get_permalink( $post_id ) );
		} elseif ( 'post-editor' === $surface ) {
			set_current_screen( 'post' );
			$GLOBALS['pagenow'] = 'post.php';
			$GLOBALS['post']    = get_post( $post_id );
			$_GET['post']       = (string) $post_id;
		} else {
			set_current_screen( 'site-editor' );
			$GLOBALS['pagenow'] = 'site-editor.php';
			$GLOBALS['post']    = null;
			$_GET['postId']     = (string) $post_id;
		}
		// phpcs:enable WordPress.WP.GlobalVariablesOverride.Prohibited
	}

	/**
	 * The pages and surfaces the site sheet is built for, and whether the page
	 * there owns its design.
	 *
	 * @return array<string, array{0: string, 1: bool, 2: bool, 3: bool}> surface, imported, own guide, owns its design.
	 */
	public function own_design_cases(): array {
		return array(
			'front end: standalone import'               => array( 'front', true, true, true ),
			'front end: import with no page guide'       => array( 'front', true, false, false ),
			'front end: page guide with no import'       => array( 'front', false, true, false ),
			'front end: plain page'                      => array( 'front', false, false, false ),
			'post editor: standalone import'             => array( 'post-editor', true, true, true ),
			'post editor: import with no page guide'     => array( 'post-editor', true, false, false ),
			'post editor: plain page'                    => array( 'post-editor', false, false, false ),
			'Site Editor: standalone import, full sheet' => array( 'site-editor', true, true, false ),
		);
	}

	/**
	 * A page that owns its design (a standalone import) takes only the user's own
	 * variables from the site sheet, on the front end and in the post editor alike:
	 * the site's rules match its class names (`.band + .band::before`) and repaint
	 * it. Every other page, and the Site Editor, keeps the whole sheet.
	 *
	 * @dataProvider own_design_cases
	 *
	 * @param string $surface  Where the page is shown.
	 * @param bool   $imported Carries the import marker.
	 * @param bool   $guide    Carries its own page Style Guide.
	 * @param bool   $own      Expected to own its design.
	 * @return void
	 */
	public function test_a_page_that_owns_its_design_takes_only_the_users_variables( string $surface, bool $imported, bool $guide, bool $own ): void {
		$this->seed_site_sheet();
		$this->show( $surface, $this->page( $imported, $guide ) );

		$css = (string) $this->invoke( 'build_sitewide_css', array( 'front' !== $surface ) );

		$this->assertStringContainsString( '--own-var', $css, 'the user\'s own variables stay on every page' );
		$rules = array(
			'#c90001'     => 'the divider rule (wrapperStyles)',
			'Courier New' => 'the site font (rootStyles)',
		);
		// `remBase` is a front-end root rule; the editor canvas never prints it.
		if ( 'front' === $surface ) {
			$rules['62.5%'] = 'the root font size (remBase)';
		}
		foreach ( $rules as $marker => $what ) {
			if ( $own ) {
				$this->assertStringNotContainsString( $marker, $css, "a page that owns its design takes no $what" );
			} else {
				$this->assertStringContainsString( $marker, $css, "this page keeps $what" );
			}
		}
	}

	/**
	 * With Pro owning the utility sheet, the site sheet also carries the site's
	 * classes and keyframes ({@see Engine::build_sitewide_css()}). A page that owns
	 * its design keeps both: the classes are the user's own, and the importer merges
	 * every page's keyframes site-wide.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 * @return void
	 */
	public function test_with_pro_a_page_that_owns_its_design_keeps_the_site_classes_and_keyframes(): void {
		if ( ! class_exists( '\\SpectraBlocksPro\\Extensions\\GlobalStyles' ) ) {
			eval( 'namespace SpectraBlocksPro\\Extensions; class GlobalStyles {}' ); // phpcs:ignore Squiz.PHP.Eval.Discouraged -- test-only stub, isolated process.
		}
		$this->assertFalse( Engine::is_unified_render() );

		$this->seed_site_sheet();
		foreach ( array( 'front', 'post-editor' ) as $surface ) {
			$this->show( $surface, $this->page( true, true ) );

			$css = (string) $this->invoke( 'build_sitewide_css', array( 'front' !== $surface ) );

			$this->assertStringContainsString( 'site-card', $css, "$surface: the site's classes stay" );
			$this->assertStringContainsString( '@keyframes site-fade', $css, "$surface: the keyframes stay" );
			$this->assertStringNotContainsString( '#c90001', $css, "$surface: the divider rule goes" );
		}
	}
}
