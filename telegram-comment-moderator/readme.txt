=== Telegram Comment Moderator ===
Contributors: YOUR_USERNAME
Tags: comments, moderation, telegram, bot, notifications
Requires at least: 6.0
Tested up to: 6.5
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A powerful plugin that allows you to manage WordPress comments instantly via Telegram.

== Description ==

Telegram Comment Moderator is a powerful moderation plugin that allows you to manage your WordPress comments instantly through Telegram.

= Features =

* Instant Telegram notifications
* Multiple moderator support
* Smart batching system
* Secure token encryption
* Detailed logging system
* WooCommerce support
* BuddyPress integration
* Akismet integration
* Quick moderation with inline buttons

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/` directory or install via WordPress plugin search
2. Activate "Telegram Comment Moderator" from WordPress admin panel
3. Go to "Settings > Telegram Comment Moderator" page
4. Enter your bot token from @BotFather and test the connection
5. Set up the webhook
6. Add moderator Chat IDs

== Frequently Asked Questions ==

= How do I get my Chat ID? =

You can get your Chat ID using @userinfobot. Send a message to the bot and it will give you your Chat ID.

= Is the bot token secure? =

Yes, the bot token is protected using AES-256 encryption with WordPress AUTH_KEY and SECURE_AUTH_KEY.

= When is batching used? =

Batching automatically activates when it reaches the threshold you set or when the waiting period expires. This feature is useful for high-comment-volume sites.

= Is Akismet supported? =

Yes, the plugin works integrated with Akismet. Spam score and Akismet result are included in notifications.

= Which plugins are compatible? =

The plugin is fully compatible with WooCommerce and BuddyPress. It also works integrated with Akismet spam detection.

== Upgrade Notice ==

= 1.0.0 =
Initial release.
