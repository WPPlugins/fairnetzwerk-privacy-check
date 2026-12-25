=== Fairnetzwerk Privacy Check ===
Contributors: heimundmobil
Donate link: https://paypal.me/olivereickelmann
Tags: privacy, gdpr, cookies, google fonts, consent
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Shows as a traffic light what your site loads from other servers and which cookies it sets – and how to fix it.

== Description ==

Many sites show a cookie banner they would not need – or need one and do not know it. The reason is usually hidden in the page: Google Fonts from a theme, a YouTube video, a map, an analytics snippet, profile pictures from Gravatar, emoji images from wordpress.org.

Fairnetzwerk Privacy Check opens your pages like a first-time visitor and shows you, as a traffic light:

* **Green** – nothing is loaded from other servers, no cookies are set.
* **Yellow** – files from other servers or cookies. Usually easy to fix.
* **Red** – services that usually need your visitors' consent before they load: tracking, embedded videos and maps, fonts from third parties.
* **Grey** – a page could not be opened, so there is no result.

For every finding you get a short explanation in plain words and what you can do about it.

= What it recognizes =

* Tracking: Google Analytics, Google Tag Manager, Google Ads, Facebook Pixel, Hotjar, Microsoft Clarity, LinkedIn, TikTok, Pinterest, Jetpack Stats, Matomo Cloud
* Embedded content: YouTube (also "no-cookie"), Vimeo, Google Maps, OpenStreetMap, reCAPTCHA, X, Instagram, Facebook, Spotify, SoundCloud, Gravatar, Stripe and PayPal
* Fonts: Google Fonts, Adobe Fonts, Font Awesome, Bunny Fonts
* Files from public CDNs (jsDelivr, cdnjs, unpkg, Google Hosted Libraries, jQuery CDN, Bootstrap CDN) and the WordPress emoji images
* Any other external server, and every cookie your pages set

= One-click fix =

* Switch off the emoji images WordPress loads from wordpress.org (modern browsers show emoji by themselves).

= Fair by design =

* The check runs on your own server. It sends nothing anywhere and loads nothing from other servers.
* No cookies, no tracking, no account.
* No upsell notices in your dashboard. All features are free.

This is a technical overview, not legal advice.

== Installation ==

1. Install and activate the plugin.
2. Open Tools > Privacy Check and click "Check now".

== Frequently Asked Questions ==

= Which pages are checked? =

The home page, the newest post and the newest page. You can add up to 10 more pages of your site, for example the contact page or a page with a map.

= Does it find everything? =

It sees what the pages load at first, including fonts and images named in your theme's stylesheets (up to 30 files). Things that scripts load later, or cookies that scripts set in the browser, can be missing. The tracking services that do this are recognized by their script, though.

= Does a green light mean I need no consent banner? =

Green means the check found nothing that is loaded from other servers and no cookies. Whether you need a banner can also depend on things a program cannot see, so this is not legal advice.

== Screenshots ==

1. The traffic light with everything your pages load from other servers, and what you can do about it.
2. Details for every finding, the checked pages and a field for more pages.
3. Green: nothing is loaded from other servers and no cookies are set.

== Changelog ==

= 1.0.1 =
* The check follows redirects one step at a time and only opens addresses of your own site.
* Translations now come from translate.wordpress.org.

= 1.0.0 =
* First version: traffic light, stylesheet check, plain-language advice, extra pages, emoji fix.
