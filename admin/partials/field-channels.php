<?php
/**
 * Publish to Apple News partials: Additional channels on the API settings section
 *
 * @global array<string, array<string, string>> $channels Saved extra channels, keyed by channel ID.
 *
 * @package Apple_News
 */

?>
<h3><?php esc_html_e( 'Additional Channels', 'apple-news' ); ?></h3>
<p class="description"><?php esc_html_e( 'Posts go to the channel above unless code using the apple_news_channel_for_post filter sends them to one of these by returning its channel ID.', 'apple-news' ); ?></p>
<input type="hidden" name="apple_news_channels_submitted" value="1" />
<table class="widefat apple-news-channels">
	<thead>
		<tr>
			<th scope="col"><?php esc_html_e( 'Label', 'apple-news' ); ?></th>
			<th scope="col"><?php esc_html_e( 'Configuration File', 'apple-news' ); ?></th>
			<th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'apple-news' ); ?></span></th>
		</tr>
	</thead>
	<tbody>
		<?php
		$apple_news_channel_count = 0;
		foreach ( $channels as $apple_news_channel_id => $apple_news_channel ) {
			$apple_news_channel_index = (string) $apple_news_channel_count++;
			$apple_news_channel_id    = (string) $apple_news_channel_id;
			require __DIR__ . '/field-channels-row.php';
		}
		?>
	</tbody>
</table>
<template id="apple-news-channel-row-template">
	<?php
	$apple_news_channel_index = '__INDEX__';
	$apple_news_channel_id    = '';
	$apple_news_channel       = [];
	require __DIR__ . '/field-channels-row.php';
	?>
</template>
<p><button type="button" class="button-secondary apple-news-channel-add"><?php esc_html_e( 'Add Channel', 'apple-news' ); ?></button></p>
