<?php
/**
 * Publish to Apple News Tests: Multi_Channel class
 *
 * @package Apple_News
 */

namespace Apple_News\Tests;

use Apple_Actions\Index\Delete;
use Apple_Actions\Index\Get;
use Apple_Actions\Index\Push;
use Apple_News\Admin\Automation;
use Apple_News_Channels;

/**
 * Pins how publishing to more than one channel behaves.
 */
class Multi_Channel extends TestCase {
	/**
	 * Adds credentials for a second channel to the test settings.
	 */
	public function setUp(): void {
		parent::setUp();

		update_option(
			'apple_news_channels',
			[
				'foo2' => [
					'label'  => 'Secondary',
					'key'    => 'bar2',
					'secret' => 'baz2',
				],
			]
		);
	}

	/**
	 * Saved channel rows are keyed by channel ID, and rows without one or repeating the primary channel are dropped.
	 */
	public function test_save_channels_keeps_valid_rows(): void {
		Apple_News_Channels::save_channels(
			[
				[
					'label'   => 'Sports <b>Desk</b>',
					'channel' => 'foo3',
					'key'     => 'bar3',
					'secret'  => 'baz3',
				],
				[
					'label'   => 'Clash',
					'channel' => 'foo',
					'key'     => 'y',
					'secret'  => 'z',
				],
				[
					'label'   => 'Empty',
					'channel' => '',
					'key'     => '',
					'secret'  => '',
				],
			]
		);

		$this->assertSame(
			[
				'foo3' => [
					'label'  => 'Sports Desk',
					'key'    => 'bar3',
					'secret' => 'baz3',
				],
			],
			Apple_News_Channels::get_channels()
		);
	}

	/**
	 * Saving no rows turns multi-channel off.
	 */
	public function test_save_channels_with_no_rows_turns_multi_channel_off(): void {
		Apple_News_Channels::save_channels( [] );

		$this->assertFalse( Apple_News_Channels::is_enabled() );
	}

	/**
	 * Saving the settings form saves the channel rows submitted with it.
	 */
	public function test_settings_form_saves_channel_rows(): void {
		$this->become_admin();
		$_REQUEST['action']   = 'apple_news_options';
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'apple_news_options' );
		$_POST                = [
			'apple_news_channels_submitted' => '1',
			'apple_news_channels'           => [
				[
					'label'   => 'Sports',
					'channel' => 'foo3',
					'key'     => 'bar3',
					'secret'  => 'baz3',
				],
			],
		];

		( new \Admin_Apple_Settings_Section_API( 'apple-news-options' ) )->save_settings();

		$this->assertSame( [ 'foo3' ], array_keys( Apple_News_Channels::get_channels() ) );
	}

	/**
	 * The API settings section shows a row for each saved channel.
	 */
	public function test_api_settings_show_channel_rows(): void {
		ob_start();
		( new \Admin_Apple_Settings_Section_API( 'apple-news-options' ) )->after_section();
		$html = ob_get_clean();

		$this->assertStringContainsString( 'name="apple_news_channels_submitted"', $html );
		$this->assertStringContainsString( 'name="apple_news_channels[0][label]" value="Secondary"', $html );
		$this->assertStringContainsString( 'name="apple_news_channels[0][channel]" value="foo2"', $html );
	}

	/**
	 * The channel rows never print a saved secret.
	 */
	public function test_api_settings_do_not_print_channel_secret(): void {
		ob_start();
		( new \Admin_Apple_Settings_Section_API( 'apple-news-options' ) )->after_section();
		$html = ob_get_clean();

		$this->assertStringNotContainsString( 'baz2', $html );
	}

	/**
	 * A row submitted without a secret keeps the channel's saved one.
	 */
	public function test_save_channels_keeps_saved_secret_when_none_submitted(): void {
		Apple_News_Channels::save_channels(
			[
				[
					'label'   => 'Secondary',
					'channel' => 'foo2',
					'key'     => 'bar2',
					'secret'  => '',
				],
			]
		);

		$this->assertSame( 'baz2', Apple_News_Channels::get_channels()['foo2']['secret'] );
	}

	/**
	 * A row submitted with a new secret replaces the saved one.
	 */
	public function test_save_channels_replaces_secret_when_submitted(): void {
		Apple_News_Channels::save_channels(
			[
				[
					'label'   => 'Secondary',
					'channel' => 'foo2',
					'key'     => 'bar2',
					'secret'  => 'new-secret',
				],
			]
		);

		$this->assertSame( 'new-secret', Apple_News_Channels::get_channels()['foo2']['secret'] );
	}

	/**
	 * The template for new rows is an empty row whose fields use a placeholder index.
	 */
	public function test_api_settings_print_empty_row_template(): void {
		ob_start();
		( new \Admin_Apple_Settings_Section_API( 'apple-news-options' ) )->after_section();
		$html = ob_get_clean();

		$template = substr( $html, strpos( $html, '<template id="apple-news-channel-row-template">' ) );

		$this->assertStringContainsString( 'name="apple_news_channels[__INDEX__][label]" value=""', $template );
		$this->assertStringContainsString( 'name="apple_news_channels[__INDEX__][channel]" value=""', $template );
	}

	/**
	 * The channel rows can render more than once in a request.
	 */
	public function test_api_settings_render_channel_rows_twice(): void {
		$section = new \Admin_Apple_Settings_Section_API( 'apple-news-options' );

		ob_start();
		$section->after_section();
		$section->after_section();
		$html = ob_get_clean();

		$this->assertSame( 2, substr_count( $html, 'name="apple_news_channels[0][label]"' ) );
	}

	/**
	 * The settings page loads the script that manages the channel rows.
	 */
	public function test_settings_page_loads_channel_script(): void {
		( new \Admin_Apple_Settings() )->register_assets( 'apple-news_page_apple-news-options' );

		$this->assertTrue( wp_script_is( 'apple-news-channel-settings', 'enqueued' ) );
	}

	/**
	 * The API settings section has no fields for the old fixed secondary channel.
	 */
	public function test_api_settings_have_no_secondary_channel_fields(): void {
		$section = new \Admin_Apple_Settings_Section_API( 'apple-news-options' );

		$this->assertArrayNotHasKey( 'api_channel_2', $section->get_settings() );
		$this->assertContains( 'Upload Channel Configuration File:', array_column( $section->groups(), 'label' ) );
	}

	/**
	 * Settings defaults have no keys for the old fixed secondary channel.
	 */
	public function test_settings_defaults_have_no_secondary_channel_keys(): void {
		$this->assertArrayNotHasKey( 'api_channel_2', ( new \Apple_Exporter\Settings() )->all() );
	}

	/**
	 * Channel rows posted to any other admin request are ignored.
	 */
	public function test_channel_rows_without_settings_form_action_are_ignored(): void {
		$this->become_admin();
		$_POST = [
			'apple_news_channels_submitted' => '1',
			'apple_news_channels'           => [],
		];

		new \Admin_Apple_Settings_Section_API( 'apple-news-options' );

		$this->assertSame( [ 'foo2' ], array_keys( Apple_News_Channels::get_channels() ) );
	}

	/**
	 * A user who can't manage Apple News settings can't change the channels, even with a valid nonce.
	 */
	public function test_channel_rows_from_user_without_settings_capability_are_ignored(): void {
		wp_set_current_user( self::factory()->user->create( [ 'role' => 'editor' ] ) );
		$_REQUEST['action']   = 'apple_news_options';
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'apple_news_options' );
		$_POST                = [
			'apple_news_channels_submitted' => '1',
			'apple_news_channels'           => [],
		];

		new \Admin_Apple_Settings_Section_API( 'apple-news-options' );

		$this->assertSame( [ 'foo2' ], array_keys( Apple_News_Channels::get_channels() ) );
	}

	/**
	 * The plugin registers no per-channel post meta, since articles keep one ID whatever their channel.
	 */
	public function test_no_per_channel_post_meta_is_registered(): void {
		new \Admin_Apple_News();

		foreach ( [ 'apple_news_channel', 'apple_news_api_id_2', 'apple_news_sections_2' ] as $meta_key ) {
			$this->assertFalse( registered_meta_key_exists( 'post', $meta_key, 'post' ), $meta_key );
		}
	}

	/**
	 * Each channel keeps its own cached sections list.
	 */
	public function test_sections_are_cached_per_channel(): void {
		$this->add_sports_channel();
		set_transient( 'apple_news_sections', [ (object) [ 'id' => 'primary-section' ] ] );
		$this->add_http_response(
			'GET',
			'https://news-api.apple.com/channels/foo3/sections',
			wp_json_encode( [ 'data' => [ [ 'id' => 'sports-section' ] ] ] )
		);

		$sections = \Admin_Apple_Sections::get_sections( 'foo3' );

		$this->assertSame( 'sports-section', $sections[0]->id );
	}

	/**
	 * The automation page offers every configured channel, each with its own sections.
	 */
	public function test_automation_page_lists_channels_from_list(): void {
		$this->add_sports_channel();
		set_transient( 'apple_news_sections', [ 'primary-sections' ] );
		set_transient( 'apple_news_sections_foo2', [ 'secondary-sections' ] );
		set_transient( 'apple_news_sections_foo3', [ 'sports-sections' ] );

		ob_start();
		Automation::render_submenu_page();
		ob_end_clean();
		$data = wp_scripts()->get_data( 'apple-news-admin-settings', 'data' );

		$this->assertStringContainsString( '{"value":"foo3","label":"Sports"}', $data );
		$this->assertStringContainsString( '"foo3":["sports-sections"]', $data );
		$this->assertStringContainsString( '"foo2":["secondary-sections"]', $data );
	}

	/**
	 * Adds a third channel next to the secondary one.
	 */
	private function add_sports_channel(): void {
		update_option(
			'apple_news_channels',
			array_merge(
				get_option( 'apple_news_channels' ),
				[
					'foo3' => [
						'label'  => 'Sports',
						'key'    => 'bar3',
						'secret' => 'baz3',
					],
				]
			)
		);
	}

	/**
	 * A channel's label is the one saved with it.
	 */
	public function test_channel_label_comes_from_list(): void {
		update_option(
			'apple_news_channels',
			[
				'foo3' => [
					'label'  => 'Sports',
					'key'    => 'bar3',
					'secret' => 'baz3',
				],
			]
		);

		$this->assertSame( 'Sports', Apple_News_Channels::get_channel_label( 'foo3' ) );
	}

	/**
	 * An API client set from outside is the one the action uses.
	 */
	public function test_action_uses_injected_api(): void {
		$post_id = self::factory()->post->create();
		update_post_meta( $post_id, 'apple_news_api_id', 'article-1' );
		$api = new class( 'https://news-api.apple.com', new \Apple_Push_API\Credentials( 'k', 's' ) ) extends \Apple_Push_API\API {
			/**
			 * Returns a canned article.
			 *
			 * @param string $article_id The article ID.
			 * @return object
			 */
			public function get_article( $article_id ) {
				return (object) [ 'data' => (object) [ 'id' => $article_id ] ];
			}
		};

		$action = new Get( $this->settings, $post_id );
		$action->set_api( $api );

		$this->assertSame( 'article-1', $action->perform()->data->id );
	}

	/**
	 * Setting the channel key the action already has keeps its API client.
	 */
	public function test_setting_same_channel_key_keeps_api(): void {
		$post_id = self::factory()->post->create();
		update_post_meta( $post_id, 'apple_news_api_id', 'article-1' );
		$api = new class( 'https://news-api.apple.com', new \Apple_Push_API\Credentials( 'k', 's' ) ) extends \Apple_Push_API\API {
			/**
			 * Returns a canned article.
			 *
			 * @param string $article_id The article ID.
			 * @return object
			 */
			public function get_article( $article_id ) {
				return (object) [ 'data' => (object) [ 'id' => $article_id ] ];
			}
		};

		$action = new Get( $this->settings, $post_id );
		$action->set_api( $api );
		$action->set_channel_id( Apple_News_Channels::get_channel_for_post( $post_id ) );

		$this->assertSame( 'article-1', $action->perform()->data->id );
	}

	/**
	 * Clears the form submission a test may have set up.
	 */
	public function tearDown(): void {
		$_POST = [];
		unset( $_REQUEST['action'], $_REQUEST['_wpnonce'] );

		parent::tearDown();
	}

	/**
	 * Fakes a successful article creation on the given channel and runs the push.
	 *
	 * @param int         $post_id     The post to push.
	 * @param string      $channel_id  The Apple channel ID the request is expected to target.
	 * @param string|null $set_channel The channel ID to set on the action, or null to leave the default.
	 *
	 * @return array The arguments of the request sent to Apple.
	 */
	private function push_to_channel( int $post_id, string $channel_id, ?string $set_channel = null ): array {
		$this->add_http_response(
			'POST',
			'https://news-api.apple.com/channels/' . $channel_id . '/articles',
			wp_json_encode( $this->fake_article_response( [ 'title' => get_the_title( $post_id ) ] ) ),
			[],
			[
				'code'    => 201,
				'message' => 'Created',
			]
		);

		$action = new Push( $this->settings, $post_id );
		if ( null !== $set_channel ) {
			$action->set_channel_id( $set_channel );
		}
		$action->perform();

		return array_pop( $this->post_args );
	}

	/**
	 * Multi-channel is off on a site with only the primary channel.
	 */
	public function test_multi_channel_is_off_without_channels(): void {
		delete_option( 'apple_news_channels' );

		$this->assertFalse( Apple_News_Channels::is_enabled() );
	}

	/**
	 * Configuring a channel turns multi-channel on.
	 */
	public function test_multi_channel_is_on_with_a_channel(): void {
		$this->assertTrue( Apple_News_Channels::is_enabled() );
	}

	/**
	 * Any channel in the list with complete credentials counts as initialized.
	 */
	public function test_channel_in_list_is_initialized(): void {
		update_option(
			'apple_news_channels',
			[
				'foo3' => [
					'label'  => 'Sports',
					'key'    => 'bar3',
					'secret' => 'baz3',
				],
			]
		);

		$this->assertTrue( \Apple_News::is_channel_initialized( 'foo3' ) );
		$this->assertFalse( \Apple_News::is_channel_initialized( 'missing' ) );
	}

	/**
	 * Posts go to the primary channel unless a filter says otherwise.
	 */
	public function test_channel_for_post_defaults_to_primary(): void {
		$post_id = self::factory()->post->create();

		$this->assertSame( 'foo', Apple_News_Channels::get_channel_for_post( $post_id ) );
	}

	/**
	 * The apple_news_channel_for_post filter decides a post's channel.
	 */
	public function test_channel_for_post_follows_filter(): void {
		$post_id = self::factory()->post->create();
		add_filter( 'apple_news_channel_for_post', fn () => 'foo2' );

		$this->assertSame( 'foo2', Apple_News_Channels::get_channel_for_post( $post_id ) );
	}

	/**
	 * A push to the secondary channel uses the secondary channel ID and key.
	 */
	public function test_push_with_secondary_key_uses_secondary_credentials(): void {
		$post_id = self::factory()->post->create();

		$args = $this->push_to_channel( $post_id, 'foo2', 'foo2' );

		$this->assertStringContainsString( 'key=bar2;', $args['headers']['Authorization'] );
	}

	/**
	 * A push that never sets a channel goes to the post's channel.
	 */
	public function test_push_without_channel_key_uses_post_channel(): void {
		$post_id = self::factory()->post->create();
		add_filter( 'apple_news_channel_for_post', fn () => 'foo2' );

		$args = $this->push_to_channel( $post_id, 'foo2' );

		$this->assertStringContainsString( 'key=bar2;', $args['headers']['Authorization'] );
	}

	/**
	 * Publishing a post records which channel its article lives on.
	 */
	public function test_push_records_article_channel(): void {
		$post_id = self::factory()->post->create();

		$this->push_to_channel( $post_id, 'foo2', 'foo2' );

		$this->assertSame( 'foo2', get_post_meta( $post_id, 'apple_news_api_channel', true ) );
	}

	/**
	 * A post with an article stays on the article's channel when the filter now picks another one.
	 */
	public function test_channel_for_post_prefers_article_channel(): void {
		$post_id = self::factory()->post->create();
		update_post_meta( $post_id, 'apple_news_api_id', 'article-1' );
		update_post_meta( $post_id, 'apple_news_api_channel', 'foo2' );
		add_filter( 'apple_news_channel_for_post', fn () => 'foo' );

		$this->assertSame( 'foo2', Apple_News_Channels::get_channel_for_post( $post_id ) );
	}

	/**
	 * A stored channel without an article left on Apple News doesn't hold the post.
	 */
	public function test_channel_for_post_ignores_channel_without_article(): void {
		$post_id = self::factory()->post->create();
		update_post_meta( $post_id, 'apple_news_api_channel', 'foo2' );

		$this->assertSame( 'foo', Apple_News_Channels::get_channel_for_post( $post_id ) );
	}

	/**
	 * A stored channel that isn't configured, like the slugs earlier builds saved, falls back to the filter.
	 */
	public function test_channel_for_post_ignores_unknown_article_channel(): void {
		$post_id = self::factory()->post->create();
		update_post_meta( $post_id, 'apple_news_api_id', 'article-1' );
		update_post_meta( $post_id, 'apple_news_api_channel', 'secondary' );
		add_filter( 'apple_news_channel_for_post', fn () => 'foo2' );

		$this->assertSame( 'foo2', Apple_News_Channels::get_channel_for_post( $post_id ) );
	}

	/**
	 * A post whose article is on the primary channel stays there.
	 */
	public function test_channel_for_post_keeps_primary_article_channel(): void {
		$post_id = self::factory()->post->create();
		update_post_meta( $post_id, 'apple_news_api_id', 'article-1' );
		update_post_meta( $post_id, 'apple_news_api_channel', 'foo' );
		add_filter( 'apple_news_channel_for_post', fn () => 'foo2' );

		$this->assertSame( 'foo', Apple_News_Channels::get_channel_for_post( $post_id ) );
	}

	/**
	 * Updating an article goes through the channel it was published on, whatever the filter now says.
	 */
	public function test_update_uses_article_channel_when_filter_changes(): void {
		$post_id = self::factory()->post->create();
		update_post_meta( $post_id, 'apple_news_api_id', 'article-1' );
		update_post_meta( $post_id, 'apple_news_api_channel', 'foo2' );
		add_filter( 'apple_news_channel_for_post', fn () => 'foo' );
		$sent = [];
		add_filter(
			'apple_news_get_args',
			function ( $args ) use ( &$sent ) {
				$sent = $args;
				return $args;
			}
		);
		$this->add_http_response( 'GET', 'https://news-api.apple.com/articles/article-1', wp_json_encode( $this->fake_article_response() ) );

		( new Get( $this->settings, $post_id ) )->perform();

		$this->assertStringContainsString( 'key=bar2;', $sent['headers']['Authorization'] );
	}

	/**
	 * Deleting a post's article forgets the channel it was on.
	 */
	public function test_delete_forgets_article_channel(): void {
		$post_id = self::factory()->post->create();
		update_post_meta( $post_id, 'apple_news_api_id', 'article-1' );
		update_post_meta( $post_id, 'apple_news_api_channel', 'foo2' );

		// add_http_response() answers DELETE with null, which the API client rejects, so the delete would never succeed.
		add_filter(
			'pre_http_request',
			fn ( $preempt, $args ) => 'DELETE' === ( $args['method'] ?? '' )
				? [
					'body'     => '',
					'cookies'  => [],
					'headers'  => [],
					'response' => [
						'code'    => 204,
						'message' => 'No Content',
					],
				]
				: $preempt,
			20,
			2
		);

		( new Delete( $this->settings, $post_id ) )->perform();

		$this->assertSame( '', get_post_meta( $post_id, 'apple_news_api_channel', true ) );
	}

	/**
	 * Deleting a post's article uses the post's channel credentials.
	 */
	public function test_delete_uses_post_channel(): void {
		$post_id = self::factory()->post->create();
		update_post_meta( $post_id, 'apple_news_api_id', 'article-1' );
		add_filter( 'apple_news_channel_for_post', fn () => 'foo2' );
		$sent = [];
		add_filter(
			'apple_news_delete_args',
			function ( $args ) use ( &$sent ) {
				$sent = $args;
				return $args;
			}
		);
		$this->add_http_response( 'DELETE', 'https://news-api.apple.com/articles/article-1' );

		( new Delete( $this->settings, $post_id ) )->perform();

		$this->assertStringContainsString( 'key=bar2;', $sent['headers']['Authorization'] );
	}

	/**
	 * Fetching a post's article uses the post's channel credentials.
	 */
	public function test_get_uses_post_channel(): void {
		$post_id = self::factory()->post->create();
		update_post_meta( $post_id, 'apple_news_api_id', 'article-1' );
		add_filter( 'apple_news_channel_for_post', fn () => 'foo2' );
		$sent = [];
		add_filter(
			'apple_news_get_args',
			function ( $args ) use ( &$sent ) {
				$sent = $args;
				return $args;
			}
		);
		$this->add_http_response( 'GET', 'https://news-api.apple.com/articles/article-1', wp_json_encode( $this->fake_article_response() ) );

		( new Get( $this->settings, $post_id ) )->perform();

		$this->assertStringContainsString( 'key=bar2;', $sent['headers']['Authorization'] );
	}

	/**
	 * Publishing through the REST API goes to the post's channel, whatever channel the request names.
	 */
	public function test_rest_publish_ignores_requested_channel(): void {
		$this->become_admin();
		$post_id = self::factory()->post->create();
		add_filter( 'apple_news_channel_for_post', fn () => 'foo2' );
		$this->add_http_response(
			'POST',
			'https://news-api.apple.com/channels/foo2/articles',
			wp_json_encode( $this->fake_article_response() ),
			[],
			[
				'code'    => 201,
				'message' => 'Created',
			]
		);

		$this->post(
			rest_url( '/apple-news/v1/publish' ),
			[
				'id'      => $post_id,
				'channel' => 'foo',
			]
		)->assertOk();

		$this->assertStringContainsString( 'key=bar2;', array_pop( $this->post_args )['headers']['Authorization'] );
	}

	/**
	 * A push to any channel in the list uses that channel's ID and key.
	 */
	public function test_push_uses_credentials_from_channel_list(): void {
		update_option(
			'apple_news_channels',
			[
				'foo3' => [
					'label'  => 'Sports',
					'key'    => 'bar3',
					'secret' => 'baz3',
				],
			]
		);
		$post_id = self::factory()->post->create();

		$args = $this->push_to_channel( $post_id, 'foo3', 'foo3' );

		$this->assertStringContainsString( 'key=bar3;', $args['headers']['Authorization'] );
	}

	/**
	 * A channel ID that isn't configured has no credentials.
	 */
	public function test_unknown_channel_has_no_credentials(): void {
		$this->assertSame(
			[
				'channel' => '',
				'key'     => '',
				'secret'  => '',
			],
			Apple_News_Channels::get_credentials( 'missing', $this->settings )
		);
	}

	/**
	 * Automation rules apply only to posts on the rule's channel.
	 */
	public function test_automation_rule_applies_only_on_its_channel(): void {
		$term    = wp_insert_term( 'Channel Test', 'category' );
		$post_id = self::factory()->post->create( [ 'post_category' => [ $term['term_id'] ] ] );
		update_option(
			'apple_news_automation',
			[
				[
					'channel'  => 'foo2',
					'field'    => 'isHidden',
					'taxonomy' => 'category',
					'term_id'  => $term['term_id'],
					'value'    => 'true',
				],
			]
		);

		$this->assertSame( [], Automation::get_automation_for_post( $post_id ) );

		add_filter( 'apple_news_channel_for_post', fn () => 'foo2' );
		$this->assertCount( 1, Automation::get_automation_for_post( $post_id ) );
	}

	/**
	 * Rules saved with the old 'secondary' channel name apply to the channel that was the secondary one.
	 */
	public function test_automation_rule_with_secondary_alias_applies_to_old_secondary_channel(): void {
		$settings                  = get_option( 'apple_news_settings' );
		$settings['api_channel_2'] = 'foo2';
		update_option( 'apple_news_settings', $settings );
		$term    = wp_insert_term( 'Secondary Alias', 'category' );
		$post_id = self::factory()->post->create( [ 'post_category' => [ $term['term_id'] ] ] );
		update_option(
			'apple_news_automation',
			[
				[
					'channel'  => 'secondary',
					'field'    => 'isHidden',
					'taxonomy' => 'category',
					'term_id'  => $term['term_id'],
					'value'    => 'true',
				],
			]
		);

		$this->assertSame( [], Automation::get_automation_for_post( $post_id ) );

		add_filter( 'apple_news_channel_for_post', fn () => 'foo2' );
		$this->assertCount( 1, Automation::get_automation_for_post( $post_id ) );
	}

	/**
	 * Rules saved with the old 'primary' channel name apply to the primary channel.
	 */
	public function test_automation_rule_with_primary_alias_applies_to_primary(): void {
		$term    = wp_insert_term( 'Primary Alias', 'category' );
		$post_id = self::factory()->post->create( [ 'post_category' => [ $term['term_id'] ] ] );
		update_option(
			'apple_news_automation',
			[
				[
					'channel'  => 'primary',
					'field'    => 'isHidden',
					'taxonomy' => 'category',
					'term_id'  => $term['term_id'],
					'value'    => 'true',
				],
			]
		);

		$this->assertCount( 1, Automation::get_automation_for_post( $post_id ) );

		add_filter( 'apple_news_channel_for_post', fn () => 'foo2' );
		$this->assertSame( [], Automation::get_automation_for_post( $post_id ) );
	}

	/**
	 * Rules saved before channels existed apply to the primary channel.
	 */
	public function test_automation_rule_without_channel_applies_to_primary(): void {
		$term    = wp_insert_term( 'Legacy Rule', 'category' );
		$post_id = self::factory()->post->create( [ 'post_category' => [ $term['term_id'] ] ] );
		update_option(
			'apple_news_automation',
			[
				[
					'field'    => 'isHidden',
					'taxonomy' => 'category',
					'term_id'  => $term['term_id'],
					'value'    => 'true',
				],
			]
		);

		$this->assertCount( 1, Automation::get_automation_for_post( $post_id ) );
	}
}
