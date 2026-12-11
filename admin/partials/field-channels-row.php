<?php
/**
 * Publish to Apple News partials: One row of the additional channels table
 *
 * phpcs:disable VariableAnalysis.CodeAnalysis.VariableAnalysis.UndefinedVariable
 *
 * @global string                $apple_news_channel_index The row's index in the submitted array.
 * @global string                $apple_news_channel_id    The channel ID, or empty for a new row.
 * @global array<string, string> $apple_news_channel       The saved channel, or an empty array for a new row.
 *
 * @package Apple_News
 */

$apple_news_channel_name = 'apple_news_channels[' . $apple_news_channel_index . ']';
?>
<tr class="apple-news-channel-row">
	<td>
		<input type="text" name="<?php echo esc_attr( $apple_news_channel_name . '[label]' ); ?>" value="<?php echo esc_attr( $apple_news_channel['label'] ?? '' ); ?>" aria-label="<?php esc_attr_e( 'Label', 'apple-news' ); ?>" />
	</td>
	<td>
		<input type="file" class="apple-news-channel-papi-file" accept=".papi" aria-label="<?php esc_attr_e( 'Channel configuration file', 'apple-news' ); ?>" />
		<textarea class="apple-news-channel-papi-input" aria-label="<?php esc_attr_e( 'Channel configuration file contents', 'apple-news' ); ?>"></textarea>
		<input type="hidden" class="apple-news-channel-id" name="<?php echo esc_attr( $apple_news_channel_name . '[channel]' ); ?>" value="<?php echo esc_attr( $apple_news_channel_id ); ?>" />
		<input type="hidden" class="apple-news-channel-key" name="<?php echo esc_attr( $apple_news_channel_name . '[key]' ); ?>" value="<?php echo esc_attr( $apple_news_channel['key'] ?? '' ); ?>" />
		<input type="hidden" class="apple-news-channel-secret" name="<?php echo esc_attr( $apple_news_channel_name . '[secret]' ); ?>" value="" />
		<?php if ( '' !== $apple_news_channel_id ) : ?>
			<p class="description">
				<?php
				// translators: %s is the Apple News channel ID.
				echo esc_html( sprintf( __( 'Channel ID: %s', 'apple-news' ), $apple_news_channel_id ) );
				?>
			</p>
		<?php endif; ?>
	</td>
	<td>
		<button type="button" class="button-secondary apple-news-channel-remove"><?php esc_html_e( 'Remove', 'apple-news' ); ?></button>
	</td>
</tr>
