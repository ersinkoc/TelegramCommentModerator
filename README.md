# Telegram Comment Moderator

A plugin that allows you to manage WordPress comments instantly via Telegram.

## Features

- Real-time Telegram notifications
- Multiple moderator support
- Smart batching
- Secure token encryption
- Detailed logging system
- WooCommerce support
- BuddyPress integration
- Akismet integration
- Quick moderation with inline buttons

## Installation

1. Upload the plugin folder to `/wp-content/plugins/`
2. Activate the plugin from the WordPress admin panel
3. Go to Settings > Telegram Comment Moderator page
4. Enter the bot token from @BotFather
5. Set up the webhook
6. Add moderators' Chat IDs

## Settings

### Bot Settings

1. Create a new bot with @BotFather
2. Copy the bot token
3. Enter the token in the settings page and test the connection
4. Set up the bot webhook using the webhook URL

### Adding Moderators

1. Go to @userinfobot
2. Get your Chat ID
3. Add the Chat ID in the settings page

### Notification Settings

- Pending comments
- Spam-marked comments
- Auto-approved comments

### Batch Settings

You can enable batch processing for high comment volume and configure:
- Threshold (how many comments to accumulate)
- Wait time (how long to wait)

## Usage

### Moderation in Telegram

When a new comment arrives, moderators receive a notification containing:
- Author information
- Email and IP address
- Comment content
- Post title and link
- Akismet spam score (if available)
- WooCommerce product information (if available)

You can manage comments using these inline buttons:
- Approve
- Reject
- Mark as spam
- View (redirects to WordPress admin)

### Batch Operations

When you receive a batch notification:
- Approve All
- Reject All
- Mark All as Spam
- View Details (separate notification for each comment)

## Integrations

### WooCommerce

For product reviews:
- Product name and price
- Star rating
- Additional notification details

### BuddyPress

For activity comments:
- Activity type
- Additional context information

### Akismet

For spam detection:
- Spam status
- Pro spam score (if available)

## Logs

All operations are logged:
- Comment queuing
- Notification sending
- Moderator actions
- Errors

You can view and export logs as CSV from Settings > TCM Logs page.

## Action and Filter Hooks

### Filters

- `tcm_should_send_notification` - Should notification be sent?
- `tcm_telegram_message_text` - Customize Telegram message text
- `tcm_telegram_buttons` - Customize action buttons
- `tcm_message_extras` - Customize message extra information

### Actions

- `tcm_before_send_telegram` - Before sending to Telegram
- `tcm_after_send_telegram` - After sending to Telegram
- `tcm_before_approve` - Before comment approval
- `tcm_comment_approved` - After comment approved
- `tcm_before_reject` - Before comment rejection
- `tcm_comment_rejected` - After comment rejected
- `tcm_before_spam` - Before marking as spam
- `tcm_comment_spammed` - After marking as spam
- `tcm_webhook_received` - When webhook received
- `tcm_comment_queued` - When comment added to queue

## Contributing

1. Fork the repository
2. Create a feature branch (`git checkout -b feature/amazing-feature`)
3. Commit your changes (`git commit -m 'Add some amazing feature'`)
4. Push to the branch (`git push origin feature/amazing-feature`)
5. Open a Pull Request

## License

GPLv2 or later

## Support

For questions, please use the GitHub Issues page.
