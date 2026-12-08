<?php
/**
 * Tests for Search abilities: SearchPostsByBlock, SearchPostContent.
 *
 * @package SpectraBlocks\Tests\Abilities
 */

use SpectraBlocks\Abilities\SearchPostsByBlock;
use SpectraBlocks\Abilities\SearchPostContent;

/**
 * Search abilities test case.
 */
class SearchAbilitiesTest extends WP_UnitTestCase {

	/**
	 * Set up test — ensure current user is editor.
	 */
	public function set_up() {
		parent::set_up();
		$user_id = self::factory()->user->create( array( 'role' => 'editor' ) );
		wp_set_current_user( $user_id );
	}

	// -------------------------------------------------------------------------
	// SearchPostsByBlock
	// -------------------------------------------------------------------------

	/**
	 * Test SearchPostsByBlock metadata.
	 */
	public function test_search_posts_by_block_metadata() {
		$ability = SearchPostsByBlock::instance();

		$this->assertSame( 'spectra-blocks/search-posts-by-block', $ability->get_name() );
		$this->assertSame( 'spectra-blocks-discovery', $ability->get_category() );
	}

	/**
	 * Test SearchPostsByBlock permission grants editors.
	 */
	public function test_search_posts_by_block_permission() {
		$this->assertTrue( SearchPostsByBlock::instance()->check_permission() );
	}

	/**
	 * Test SearchPostsByBlock permission denies subscribers.
	 */
	public function test_search_posts_by_block_permission_subscriber() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'subscriber' ) ) );

		$result = SearchPostsByBlock::instance()->check_permission();
		$this->assertWPError( $result );
	}

	/**
	 * Test SearchPostsByBlock execute returns matching posts.
	 */
	public function test_search_posts_by_block_execute_success() {
		self::factory()->post->create(
			array(
				'post_content' => '<!-- wp:spectra/container {"block_id":"test"} --><div></div><!-- /wp:spectra/container -->',
				'post_status'  => 'publish',
			)
		);

		$result = SearchPostsByBlock::instance()->execute(
			array( 'block_name' => 'container' )
		);

		$this->assertIsArray( $result );
		$this->assertArrayHasKey( 'posts', $result );
		$this->assertArrayHasKey( 'total', $result );
		$this->assertGreaterThanOrEqual( 1, $result['total'] );

		$post = $result['posts'][0];
		$this->assertArrayHasKey( 'id', $post );
		$this->assertArrayHasKey( 'title', $post );
		$this->assertArrayHasKey( 'type', $post );
		$this->assertArrayHasKey( 'url', $post );
	}

	/**
	 * Test SearchPostsByBlock auto-adds spectra prefix.
	 */
	public function test_search_posts_by_block_auto_prefix() {
		self::factory()->post->create(
			array(
				'post_content' => '<!-- wp:spectra/buttons {"block_id":"test"} --><div></div><!-- /wp:spectra/buttons -->',
				'post_status'  => 'publish',
			)
		);

		$result = SearchPostsByBlock::instance()->execute(
			array( 'block_name' => 'buttons' )
		);

		$this->assertIsArray( $result );
		$this->assertGreaterThanOrEqual( 1, $result['total'] );
	}

	/**
	 * Test SearchPostsByBlock fails without block_name.
	 */
	public function test_search_posts_by_block_missing_param() {
		$result = SearchPostsByBlock::instance()->execute( array() );

		$this->assertWPError( $result );
		$this->assertSame( 'spectra_blocks_missing_param', $result->get_error_code() );
	}

	/**
	 * Test SearchPostsByBlock returns empty for non-existent block.
	 */
	public function test_search_posts_by_block_no_results() {
		$result = SearchPostsByBlock::instance()->execute(
			array( 'block_name' => 'nonexistent-block-xyz' )
		);

		$this->assertIsArray( $result );
		$this->assertSame( 0, $result['total'] );
	}

	/**
	 * Test SearchPostsByBlock input schema.
	 */
	public function test_search_posts_by_block_input_schema() {
		$schema = SearchPostsByBlock::instance()->get_input_schema();

		$this->assertSame( 'object', $schema['type'] );
		$this->assertContains( 'block_name', $schema['required'] );
	}

	// -------------------------------------------------------------------------
	// SearchPostContent
	// -------------------------------------------------------------------------

	/**
	 * Test SearchPostContent metadata.
	 */
	public function test_search_post_content_metadata() {
		$ability = SearchPostContent::instance();

		$this->assertSame( 'spectra-blocks/search-post-content', $ability->get_name() );
		$this->assertSame( 'spectra-blocks-discovery', $ability->get_category() );
	}

	/**
	 * Test SearchPostContent execute returns matching posts.
	 */
	public function test_search_post_content_execute_success() {
		self::factory()->post->create(
			array(
				'post_content' => '<p>This is a unique test keyword xylophone123</p>',
				'post_status'  => 'publish',
			)
		);

		$result = SearchPostContent::instance()->execute(
			array( 'keyword' => 'xylophone123' )
		);

		$this->assertIsArray( $result );
		$this->assertArrayHasKey( 'posts', $result );
		$this->assertArrayHasKey( 'total', $result );
		$this->assertArrayHasKey( 'total_found', $result );
		$this->assertGreaterThanOrEqual( 1, $result['total'] );

		$post = $result['posts'][0];
		$this->assertArrayHasKey( 'id', $post );
		$this->assertArrayHasKey( 'title', $post );
		$this->assertArrayHasKey( 'excerpt', $post );
	}

	/**
	 * Test SearchPostContent fails without keyword.
	 */
	public function test_search_post_content_missing_keyword() {
		$result = SearchPostContent::instance()->execute( array() );

		$this->assertWPError( $result );
		$this->assertSame( 'spectra_blocks_missing_param', $result->get_error_code() );
	}

	/**
	 * Test SearchPostContent input schema.
	 */
	public function test_search_post_content_input_schema() {
		$schema = SearchPostContent::instance()->get_input_schema();

		$this->assertSame( 'object', $schema['type'] );
		$this->assertContains( 'keyword', $schema['required'] );
		$this->assertArrayHasKey( 'keyword', $schema['properties'] );
	}

	/**
	 * Test SearchPostContent output schema.
	 */
	public function test_search_post_content_output_schema() {
		$schema = SearchPostContent::instance()->get_output_schema();

		$this->assertSame( 'object', $schema['type'] );
		$this->assertArrayHasKey( 'posts', $schema['properties'] );
		$this->assertArrayHasKey( 'total', $schema['properties'] );
		$this->assertArrayHasKey( 'total_found', $schema['properties'] );
	}

	// =========================================================================
	// Additional SearchPostsByBlock tests
	// =========================================================================

	/**
	 * Test SearchPostsByBlock with full spectra/ prefix already provided.
	 */
	public function test_search_posts_by_block_with_full_prefix() {
		self::factory()->post->create(
			array(
				'post_content' => '<!-- wp:spectra/container {"block_id":"fp"} --><div></div><!-- /wp:spectra/container -->',
				'post_status'  => 'publish',
			)
		);

		$result = SearchPostsByBlock::instance()->execute(
			array( 'block_name' => 'spectra/container' )
		);

		$this->assertIsArray( $result );
		$this->assertGreaterThanOrEqual( 1, $result['total'] );
	}

	/**
	 * Test SearchPostsByBlock output schema.
	 */
	public function test_search_posts_by_block_output_schema() {
		$schema = SearchPostsByBlock::instance()->get_output_schema();

		$this->assertSame( 'object', $schema['type'] );
		$this->assertArrayHasKey( 'posts', $schema['properties'] );
		$this->assertArrayHasKey( 'total', $schema['properties'] );
	}

	/**
	 * Test SearchPostsByBlock with custom post_type filter.
	 */
	public function test_search_posts_by_block_custom_post_type() {
		$block = '<!-- wp:spectra/separator {"block_id":"ptype"} --><hr/><!-- /wp:spectra/separator -->';

		// Create one post and one page with the block.
		self::factory()->post->create(
			array(
				'post_type'    => 'post',
				'post_content' => $block,
				'post_status'  => 'publish',
			)
		);
		self::factory()->post->create(
			array(
				'post_type'    => 'page',
				'post_content' => $block,
				'post_status'  => 'publish',
			)
		);

		// Search only pages.
		$result = SearchPostsByBlock::instance()->execute(
			array(
				'block_name' => 'separator',
				'post_type'  => array( 'page' ),
			)
		);

		$this->assertIsArray( $result );
		foreach ( $result['posts'] as $post ) {
			$this->assertSame( 'page', $post['type'] );
		}
	}

	/**
	 * Test SearchPostsByBlock respects limit parameter.
	 */
	public function test_search_posts_by_block_respects_limit() {
		$block = '<!-- wp:spectra/buttons {"block_id":"lim"} --><div></div><!-- /wp:spectra/buttons -->';
		for ( $i = 0; $i < 5; $i++ ) {
			self::factory()->post->create(
				array(
					'post_content' => $block,
					'post_status'  => 'publish',
				)
			);
		}

		$result = SearchPostsByBlock::instance()->execute(
			array(
				'block_name' => 'buttons',
				'limit'      => 2,
			)
		);

		$this->assertIsArray( $result );
		$this->assertLessThanOrEqual( 2, $result['total'] );
	}

	/**
	 * Test SearchPostsByBlock includes draft posts.
	 *
	 * Editors need to locate blocks in unpublished drafts, so the search covers
	 * publish, draft, pending, private and future statuses.
	 */
	public function test_search_posts_by_block_includes_drafts() {
		$draft_id = self::factory()->post->create(
			array(
				'post_content' => '<!-- wp:spectra/counter {"block_id":"draft"} --><div></div><!-- /wp:spectra/counter -->',
				'post_status'  => 'draft',
			)
		);

		$result = SearchPostsByBlock::instance()->execute(
			array( 'block_name' => 'counter' )
		);

		$this->assertIsArray( $result['posts'] );
		$this->assertSame( 1, $result['total'] );
		$found_ids = wp_list_pluck( $result['posts'], 'id' );
		$this->assertContains( $draft_id, $found_ids );
	}

	// =========================================================================
	// Additional SearchPostContent tests
	// =========================================================================

	/**
	 * Test SearchPostContent denies subscribers.
	 */
	public function test_search_post_content_permission_subscriber() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'subscriber' ) ) );

		$result = SearchPostContent::instance()->check_permission();
		$this->assertWPError( $result );
	}

	/**
	 * Test SearchPostContent respects limit.
	 */
	public function test_search_post_content_respects_limit() {
		for ( $i = 0; $i < 5; $i++ ) {
			self::factory()->post->create(
				array(
					'post_content' => '<p>Unique limit test keyword unicorn987</p>',
					'post_status'  => 'publish',
				)
			);
		}

		$result = SearchPostContent::instance()->execute(
			array(
				'keyword' => 'unicorn987',
				'limit'   => 2,
			)
		);

		$this->assertIsArray( $result );
		$this->assertLessThanOrEqual( 2, count( $result['posts'] ) );
		$this->assertGreaterThanOrEqual( 2, $result['total_found'] );
	}

	/**
	 * Test SearchPostContent excerpt starts with "..." when match is deep in content.
	 */
	public function test_search_post_content_excerpt_context() {
		$padding = str_repeat( 'word ', 50 ); // ~250 chars of padding.
		self::factory()->post->create(
			array(
				'post_content' => "<p>{$padding}deepkeyword999</p>",
				'post_status'  => 'publish',
			)
		);

		$result = SearchPostContent::instance()->execute(
			array( 'keyword' => 'deepkeyword999' )
		);

		if ( ! empty( $result['posts'] ) && ! empty( $result['posts'][0]['excerpt'] ) ) {
			$this->assertStringStartsWith( '...', $result['posts'][0]['excerpt'] );
		}
	}

	/**
	 * Test SearchPostContent returns empty for unmatched keyword.
	 */
	public function test_search_post_content_no_results() {
		$result = SearchPostContent::instance()->execute(
			array( 'keyword' => 'absolutelynonexistentterm999xyz' )
		);

		$this->assertIsArray( $result );
		$this->assertSame( 0, $result['total'] );
		$this->assertSame( 0, $result['total_found'] );
		$this->assertEmpty( $result['posts'] );
	}

	/**
	 * Test SearchPostContent grants editors.
	 */
	public function test_search_post_content_permission_editor() {
		$this->assertTrue( SearchPostContent::instance()->check_permission() );
	}

	/**
	 * Test SearchPostContent with custom post_type filter.
	 */
	public function test_search_post_content_post_type_filter() {
		self::factory()->post->create(
			array(
				'post_type'    => 'post',
				'post_content' => '<p>TypeFilter keyword ptypefilter789</p>',
				'post_status'  => 'publish',
			)
		);
		self::factory()->post->create(
			array(
				'post_type'    => 'page',
				'post_content' => '<p>TypeFilter keyword ptypefilter789</p>',
				'post_status'  => 'publish',
			)
		);

		$result = SearchPostContent::instance()->execute(
			array(
				'keyword'   => 'ptypefilter789',
				'post_type' => array( 'page' ),
			)
		);

		$this->assertIsArray( $result );
		foreach ( $result['posts'] as $post ) {
			$this->assertSame( 'page', $post['type'] );
		}
	}

	/**
	 * Test SearchPostsByBlock grants editors.
	 */
	public function test_search_posts_by_block_permission_editor() {
		$this->assertTrue( SearchPostsByBlock::instance()->check_permission() );
	}

	/**
	 * Test SearchPostContent output schema post items structure.
	 */
	public function test_search_post_content_output_schema_items() {
		$schema = SearchPostContent::instance()->get_output_schema();
		$items  = $schema['properties']['posts']['items']['properties'];

		$this->assertArrayHasKey( 'id', $items );
		$this->assertArrayHasKey( 'title', $items );
		$this->assertArrayHasKey( 'type', $items );
		$this->assertArrayHasKey( 'url', $items );
		$this->assertArrayHasKey( 'excerpt', $items );
	}

	// =========================================================================
	// Per-post visibility
	// =========================================================================

	/**
	 * Create a post that contains the probe block.
	 *
	 * @param array $args Post arguments merged over the defaults.
	 * @return int Post ID.
	 */
	private function create_probe_post( array $args ): int {
		return self::factory()->post->create(
			array_merge(
				array(
					'post_content' => '<!-- wp:spectra/visibility-probe {"block_id":"vis"} --><div></div><!-- /wp:spectra/visibility-probe -->',
					'post_status'  => 'publish',
				),
				$args
			)
		);
	}

	/**
	 * Run SearchPostsByBlock for the probe block and return the sorted post IDs.
	 *
	 * @param array $params Extra ability input.
	 * @return int[] Post IDs.
	 */
	private function find_probe_post_ids( array $params = array() ): array {
		$result = SearchPostsByBlock::instance()->execute(
			array_merge( array( 'block_name' => 'visibility-probe' ), $params )
		);

		$this->assertIsArray( $result );
		$ids = wp_list_pluck( $result['posts'], 'id' );
		sort( $ids );

		return $ids;
	}

	/**
	 * A contributor finds published posts and their own draft, never other users'
	 * draft, pending, private or scheduled posts.
	 */
	public function test_search_posts_by_block_hides_others_unpublished_posts_from_contributor() {
		$admin       = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$contributor = self::factory()->user->create( array( 'role' => 'contributor' ) );

		$published = $this->create_probe_post( array( 'post_author' => $admin ) );
		$own_draft = $this->create_probe_post(
			array(
				'post_author' => $contributor,
				'post_status' => 'draft',
			)
		);
		foreach ( array( 'draft', 'pending', 'private' ) as $status ) {
			$this->create_probe_post(
				array(
					'post_author' => $admin,
					'post_status' => $status,
				)
			);
		}
		$this->create_probe_post(
			array(
				'post_author' => $admin,
				'post_status' => 'future',
				'post_date'   => gmdate( 'Y-m-d H:i:s', strtotime( '+1 month' ) ),
			)
		);
		$this->create_probe_post(
			array(
				'post_author' => $admin,
				'post_status' => 'draft',
				'post_type'   => 'page',
			)
		);

		wp_set_current_user( $contributor );

		$expected = array( $published, $own_draft );
		sort( $expected );
		$this->assertSame( $expected, $this->find_probe_post_ids() );
	}

	/**
	 * An author finds their own private post but not another user's.
	 */
	public function test_search_posts_by_block_hides_others_private_posts_from_author() {
		$admin  = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$author = self::factory()->user->create( array( 'role' => 'author' ) );

		$own_private = $this->create_probe_post(
			array(
				'post_author' => $author,
				'post_status' => 'private',
			)
		);
		$this->create_probe_post(
			array(
				'post_author' => $admin,
				'post_status' => 'private',
			)
		);

		wp_set_current_user( $author );

		$this->assertSame( array( $own_private ), $this->find_probe_post_ids() );
	}

	/**
	 * An editor still finds other users' unpublished posts in every status.
	 */
	public function test_search_posts_by_block_editor_finds_others_unpublished_posts() {
		$admin    = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$expected = array();

		foreach ( array( 'publish', 'draft', 'pending', 'private' ) as $status ) {
			$expected[] = $this->create_probe_post(
				array(
					'post_author' => $admin,
					'post_status' => $status,
				)
			);
		}
		$expected[] = $this->create_probe_post(
			array(
				'post_author' => $admin,
				'post_status' => 'future',
				'post_date'   => gmdate( 'Y-m-d H:i:s', strtotime( '+1 month' ) ),
			)
		);
		sort( $expected );

		$this->assertSame( $expected, $this->find_probe_post_ids() );
	}

	/**
	 * The limit applies to posts the user may see, so newer hidden posts do not
	 * crowd visible ones out of the result.
	 */
	public function test_search_posts_by_block_limit_counts_only_visible_posts() {
		$admin       = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$contributor = self::factory()->user->create( array( 'role' => 'contributor' ) );

		$visible = array();
		for ( $i = 1; $i <= 2; $i++ ) {
			$visible[] = $this->create_probe_post(
				array(
					'post_author' => $admin,
					'post_date'   => "2020-01-0{$i} 10:00:00",
				)
			);
		}
		for ( $i = 1; $i <= 3; $i++ ) {
			$this->create_probe_post(
				array(
					'post_author' => $admin,
					'post_status' => 'draft',
					'post_date'   => "2024-01-0{$i} 10:00:00",
				)
			);
		}
		sort( $visible );

		wp_set_current_user( $contributor );

		$this->assertSame( $visible, $this->find_probe_post_ids( array( 'limit' => 2 ) ) );
	}

	/**
	 * Post types the user cannot read, post types hidden from REST and unknown
	 * post types are skipped.
	 */
	public function test_search_posts_by_block_skips_post_types_the_user_cannot_read() {
		register_post_type(
			'spectra_vis_admin',
			array(
				'show_in_rest' => true,
				'capabilities' => array(
					'edit_post'          => 'manage_options',
					'read_post'          => 'manage_options',
					'delete_post'        => 'manage_options',
					'edit_posts'         => 'manage_options',
					'edit_others_posts'  => 'manage_options',
					'publish_posts'      => 'manage_options',
					'read_private_posts' => 'manage_options',
				),
			)
		);
		register_post_type( 'spectra_vis_no_rest', array( 'public' => true ) );

		$admin     = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$admin_cpt = $this->create_probe_post(
			array(
				'post_author' => $admin,
				'post_status' => 'draft',
				'post_type'   => 'spectra_vis_admin',
			)
		);
		$this->create_probe_post(
			array(
				'post_author' => $admin,
				'post_type'   => 'spectra_vis_no_rest',
			)
		);

		$params = array( 'post_type' => array( 'spectra_vis_admin', 'spectra_vis_no_rest', 'spectra_vis_unknown' ) );

		// The editor from set_up() lacks manage_options.
		$this->assertSame( array(), $this->find_probe_post_ids( $params ) );

		wp_set_current_user( $admin );
		$this->assertSame( array( $admin_cpt ), $this->find_probe_post_ids( $params ) );

		unregister_post_type( 'spectra_vis_admin' );
		unregister_post_type( 'spectra_vis_no_rest' );
	}

	/**
	 * A contributor never gets a password-protected post's content, or a match
	 * on it, from SearchPostContent.
	 */
	public function test_search_post_content_hides_password_protected_posts_from_contributor() {
		$admin       = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$contributor = self::factory()->user->create( array( 'role' => 'contributor' ) );

		$public = self::factory()->post->create(
			array(
				'post_author'  => $admin,
				'post_content' => '<p>protectedprobe42 public text</p>',
			)
		);
		self::factory()->post->create(
			array(
				'post_author'   => $admin,
				'post_password' => 'secret',
				'post_content'  => '<p>protectedprobe42 the vault code is 4711</p>',
			)
		);

		wp_set_current_user( $contributor );

		$result = SearchPostContent::instance()->execute( array( 'keyword' => 'protectedprobe42' ) );

		$this->assertSame( array( $public ), wp_list_pluck( $result['posts'], 'id' ) );
		$this->assertSame( 1, $result['total_found'] );
		$this->assertStringNotContainsString( '4711', (string) wp_json_encode( $result ) );
	}

	/**
	 * An editor, who can edit the protected post, still finds it.
	 */
	public function test_search_post_content_editor_finds_password_protected_post() {
		$admin     = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$protected = self::factory()->post->create(
			array(
				'post_author'   => $admin,
				'post_password' => 'secret',
				'post_content'  => '<p>protectedprobe43 the vault code is 4711</p>',
			)
		);

		$result = SearchPostContent::instance()->execute( array( 'keyword' => 'protectedprobe43' ) );

		$this->assertSame( array( $protected ), wp_list_pluck( $result['posts'], 'id' ) );
		$this->assertStringContainsString( '4711', $result['posts'][0]['excerpt'] );
	}

	/**
	 * SearchPostContent skips post types the user cannot read and does not fall
	 * back to posts when none are left.
	 */
	public function test_search_post_content_skips_unreadable_post_types() {
		self::factory()->post->create( array( 'post_content' => '<p>typeprobe44 in a post</p>' ) );
		$contributor = self::factory()->user->create( array( 'role' => 'contributor' ) );
		wp_set_current_user( $contributor );

		$result = SearchPostContent::instance()->execute(
			array(
				'keyword'   => 'typeprobe44',
				'post_type' => array( 'wp_template', 'spectra_vis_unknown' ),
			)
		);

		$this->assertSame( array(), $result['posts'] );
		$this->assertSame( 0, $result['total_found'] );
	}
}
