=== HashConnect – Listmonk Newsletter Integration ===
Contributors: hashbitstudio
Donate link: https://hashbitstudio.com/donate/
Tags: listmonk, newsletter, email marketing, woocommerce, subscribers
Requires at least: 6.0
Tested up to: 6.6
Requires PHP: 8.0
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Connect your self-hosted Listmonk newsletter server to WordPress. Sync subscribers, display forms, track campaigns, and integrate with WooCommerce.

== Description ==

**HashConnect** is the official plugin by HashTechWave for connecting WordPress and WooCommerce to your self-hosted **Listmonk** open-source newsletter platform.

= Key Features =

* **API Connection** - Securely connect to your Listmonk instance using API credentials
* **Subscriber Management** - View, sync, and manage subscribers directly from WordPress
* **Sync WordPress Users** - Automatically push WordPress users to Listmonk lists
* **Subscription Forms** - Shortcode-based forms for easy newsletter signups
* **WooCommerce Integration** - Checkout opt-ins to grow your email list
* **Campaign Tracking** - Monitor email campaign performance with built-in analytics
* **Bounce Management** - Track and clean bounce records
* **Transactional Emails** - Send transactional emails through Listmonk
* **Media Library** - Manage Listmonk media assets from WordPress
* **List Management** - Create and manage subscriber lists
* **Dashboard Stats** - Real-time statistics from your Listmonk server

= Why HashConnect? =

Unlike generic integrations, HashConnect is built specifically for WordPress and WooCommerce users who run their own Listmonk servers. It provides a seamless, white-labeled experience with:

* Professional admin interface matching WordPress design
* No external dependencies or third-party services
* Complete control over your subscriber data
* GDPR-friendly (data stays on your server)
* Active development by HashBitStudio

= Perfect For =

* Bloggers running HashTechWave-style content sites
* WooCommerce store owners
* Privacy-conscious marketers
* Self-hosted newsletter enthusiasts
* Anyone using Listmonk for email marketing

= What is Listmonk? =

Listmonk is a self-hosted newsletter and mailing list manager. It's fast, feature-rich, and completely open-source. Learn more at [listmonk.app](https://listmonk.app/).

== Installation ==

= Minimum Requirements =

* WordPress 6.0 or greater
* PHP 8.0 or greater
* A running Listmonk instance (v2.0+)
* Listmonk API credentials (username + API key)

= Automatic Installation =

1. Log in to your WordPress dashboard
2. Navigate to Plugins > Add New
3. Search for "HashConnect"
4. Click "Install Now" and then "Activate"

= Manual Installation =

1. Download the plugin ZIP file
2. Log in to WordPress and navigate to Plugins > Add New > Upload Plugin
3. Choose the ZIP file and click "Install Now"
4. Activate the plugin

= Configuration =

1. After activation, go to **HashConnect > Settings**
2. Enter your Listmonk API URL (e.g., `https://newsletter.yourdomain.com`)
3. Enter your API Username
4. Enter your API Key/Password (from Listmonk Settings > Users)
5. Click "Test Connection" to verify
6. Save your settings

== Frequently Asked Questions ==

= Do I need a Listmonk server to use this plugin? =

Yes. This plugin connects to your self-hosted Listmonk instance. You need to have Listmonk installed and running. Visit [listmonk.app](https://listmonk.app/) for installation instructions.

= Where do I get API credentials? =

Log in to your Listmonk admin panel, go to Settings > Users, and create a new API user or use your existing admin credentials. For security, we recommend creating a dedicated API user.

= Does this work with WooCommerce? =

Yes! HashConnect includes WooCommerce checkout integration, allowing customers to opt-in to your newsletter during checkout. Enable it in HashConnect > Settings > WooCommerce.

= Is my subscriber data secure? =

Absolutely. HashConnect connects directly to your self-hosted Listmonk server using encrypted HTTPS. No data passes through third-party services. Your subscriber information stays on your infrastructure.

= Can I use subscription forms on my site? =

Yes! Use the `[hashconnect_form]` shortcode to display subscription forms anywhere on your site. You can customize the form fields and styling via the shortcode attributes.

= What happens to my data if I uninstall the plugin? =

Your Listmonk data remains untouched on your Listmonk server. The plugin only removes its WordPress settings and cache. You can reinstall anytime without data loss.

= Does it support multiple languages? =

Yes! HashConnect is translation-ready and includes a .pot file for translators. We welcome community translations.

= Where can I get support? =

* Documentation: [hashtechwave.com/docs/hashconnect](https://hashtechwave.com/)
* Community Forum: WordPress.org support forum
* Premium Support: [hashbitstudio.com/support](https://hashbitstudio.com/support)

== Screenshots ==

1. **Dashboard** - Real-time statistics showing lists, subscribers, campaigns, and messages sent from your Listmonk instance
2. **Settings Page** - Easy connection setup with API credentials, sync options, and WooCommerce integration
3. **Subscriber Management** - View WordPress users and sync them to Listmonk with one click
4. **Campaign Analytics** - Monitor email campaign performance with detailed metrics
5. **Bounce Manager** - Track and manage email bounces directly from WordPress

== Changelog ==

= 1.1.0 - 2026-01-20 =
* Full CRUD functionality for Subscribers (Create, Read, Update, Delete)
* Full CRUD functionality for Campaigns (Create, Read, Update, Delete)
* New Campaign Editor with support for HTML Templates and Rich Text
* Real-time campaign controls (Start, Pause, Cancel)
* Real-time interface (disabled caching for administration panels)
* Fixed subscriber edit modal and list synchronization bugs
* Fixed campaign 404 and pagination issues

= 1.0.0 - 2026-01-18 =
* Initial release

== Upgrade Notice ==

= 1.0.0 =
Initial release of HashConnect. Welcome to seamless Listmonk integration!

== Privacy Policy ==

HashConnect connects to your self-hosted Listmonk server only. No data is sent to external servers or third-party services. All subscriber data remains on your infrastructure, ensuring GDPR compliance and complete privacy control.

== Credits ==

Developed by **HashBitStudio** ([hashbitstudio.com](https://hashbitstudio.com))  
Brought to you by **HashTechWave** ([hashtechwave.com](https://hashtechwave.com))

Special thanks to the Listmonk project and the WordPress community.
