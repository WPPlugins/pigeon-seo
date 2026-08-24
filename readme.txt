=== Pigeon SEO ===
Contributors: clickwebstudio
Tags: seo, meta tags, sitemap, schema, indexnow
Requires at least: 5.9
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.4.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Complete SEO toolkit: meta titles and descriptions, XML sitemap, robots.txt, schema, IndexNow and a 404 monitor. AI generation in Premium.

== Description ==

Pigeon SEO gives every post and term the metadata search engines read: titles, descriptions, focus keywords, social previews and schema, plus the site-wide plumbing — an XML sitemap, a robots.txt editor, IndexNow pings and a 404 monitor.

AI generation of titles, descriptions and keywords is a Premium feature; everything listed under Free features below works without an account.

**Free features include:**

* Meta title, description and focus keyword editing, with a live Google preview
* Social previews for Facebook / Open Graph and X
* XML sitemap with automatic ping on publish
* IndexNow — instant search engine notifications (Bing, Yandex, Seznam, Naver)
* Robots.txt editor
* 404 error monitor
* Site representation (organisation schema)
* Schema.org structured data output
* Import SEO data from Yoast SEO
* Post type and taxonomy SEO settings
* SEO score column in post lists

**Premium features (Pigeon SEO Premium):**

* Unlimited redirects manager (301 / 302)
* CSV import / export of redirects
* Import redirects from Yoast SEO
* Priority support

= External Services =

This plugin connects to the following third-party services. By installing and using this plugin you agree to their respective terms of service and privacy policies.

**1. Pigeon SEO API (seopigeon.com)**

Used for: AI content generation (meta titles, descriptions, alt text, keywords), token balance checks, licence activation, and plugin update checks.

All API calls are initiated by explicit user action (clicking a generate button) or by entering a Website Key in Settings. No data is sent automatically without user configuration.

* Service URL: https://seopigeon.com
* Terms of Service: https://seopigeon.com/terms
* Privacy Policy: https://seopigeon.com/privacy

**2. OpenAI API (api.openai.com)**

Used optionally for: AI content generation in Pigeon SEO Premium, when a direct OpenAI API key is configured by the site administrator in Settings. The free plugin does not contact this service.

* Service URL: https://platform.openai.com
* Terms of Service: https://openai.com/policies/terms-of-use
* Privacy Policy: https://openai.com/policies/privacy-policy

**3. IndexNow API (api.indexnow.org)**

Used for: Notifying participating search engines (Bing, Yandex, Seznam, Naver and others) when a post or page is published, updated or removed, so they can recrawl it sooner. Only active when the administrator enables IndexNow in Settings. When enabled, the public URL of the changed post/page (and nothing else) is submitted automatically on publish/update/delete.

* Service URL: https://www.indexnow.org
* Terms of Service: https://www.indexnow.org/faq
* Privacy Policy: https://www.bing.com/webmasters/help/indexnow-faq-c56f0c2c

No personal data about your site visitors is ever sent to any external service. Only post content (title, excerpt, HTML) is sent when generating SEO metadata, and only when explicitly triggered by the administrator. PageSpeed Insights receives only public page URLs.

== Installation ==

1. Upload the `seopigeon-free` folder to `/wp-content/plugins/`, or install directly from the WordPress Plugin Directory.
2. Activate the plugin from **Plugins > Installed Plugins**.
3. Go to **Pigeon SEO > Settings** to set your title and description defaults. A Website Key from [seopigeon.com](https://seopigeon.com) is only needed for Premium AI generation.
4. Configure your post types and taxonomy SEO settings.

== Frequently Asked Questions ==

= Do I need an account to use this plugin? =

No. Everything in the free plugin — sitemap, robots.txt, schema, IndexNow, the 404 monitor and every meta field — works without one. An account matters only for Premium, whose AI generation runs on seopigeon.com or on your own OpenAI key.

= What are tokens? =

Tokens meter AI generation on the seopigeon.com service, which is a Premium feature. The free plugin never spends them, because it makes no generation requests.

= Does this plugin send data to external servers automatically? =

The free plugin makes no AI generation calls at all — those endpoints refuse to run without Premium. Plugin update checks use the Website Key if you have entered one. The one automatic call is IndexNow: if you enable it in Settings, the URL of a post or page is submitted to the IndexNow API whenever you publish, update or remove it. IndexNow is off by default and can be disabled at any time.

= Is this plugin GDPR compliant? =

The plugin does not collect or transmit any visitor data. Only post content provided by the site administrator is sent to the AI service when explicitly requested. See the External Services section for full details.

= Can I use my own OpenAI API key? =

Yes, with Premium. In Pigeon SEO > Settings you can enter your own OpenAI API key, and generation requests then go directly to OpenAI instead of routing through seopigeon.com. The free plugin does not contact OpenAI.

= Is the Redirects feature free? =

Redirects is a Premium feature available in Pigeon SEO Premium. The free version includes a clear upgrade path.

== Screenshots ==

1. The Pigeon SEO dashboard, with quick links to the sitemap, post type defaults and redirects
2. SEO score and meta description columns on the posts list
3. Sitemap settings: regeneration schedule and the content included
4. Global SEO defaults: title template, description length and AI options

== Changelog ==

= 1.4.1 =
* AI generation is now a Premium feature, and this download no longer contains the code for it: no provider, no handlers, no endpoints, and nothing that contacts an AI service. The Generate with AI buttons stay in the meta box and explain what Premium adds.
* Removed the bulk SEO generator and keyword research screens, which existed only to drive AI generation.
* Fix: the SEO meta box loaded neither its stylesheet nor its script. Both were registered but missing from the package, and the inline copies the template printed as a fallback were added to handles that had already been printed, so WordPress discarded them.

= 1.4.0 =
* Removed the media AI generation feature from the free plugin; it is no longer part of this download.
* Removed the in-plugin token purchase screens. Buying tokens now takes you to the website, and the plugin no longer carries checkout code.
* Removed the PageSpeed column, which contacted Google with your page URLs without asking first.
* Keyword research now requires a form submission from the plugin's own screen, so a link cannot spend your API credit.
* Structured data output is now escaped so a value cannot break out of the script tag.
* REST endpoints check permission against the specific post being changed, rather than only that you can edit something.
* The 404 log can now only be modified by administrators.
* Breadcrumb styles are enqueued properly instead of being printed into post content.
* Fixed an output buffer that was opened and never closed on the bulk SEO screen.
* No longer assumes admin-ajax.php and sitemap.xml sit at fixed paths.

= 1.3.2 =
* Fix: /llms.txt was served with a full body but an HTTP 404 status, so AI crawlers that check the status code discarded the file.
* /llms.txt now has its own rewrite rule and query var, matching how /sitemap.xml is already handled, and the handler forces a 200 as a fallback for sites whose rewrite rules have not been flushed yet.
* Rewrite rules are now flushed automatically once per plugin version, so the rule lands on update and not only on a fresh activation.

= 1.3.0 =
* New: IndexNow integration — instantly notifies Bing, Yandex, Seznam and Naver when you publish, update or remove a post or page. Enable it in Pigeon SEO > Settings (off by default).
* Auto-generates and serves the IndexNow verification key file; submissions are batched and non-blocking so the editor is never slowed down.
* Added IndexNow (api.indexnow.org) to the External Services disclosure.

= 1.2.9 =
* WordPress.org review: replaced all inline <style> and <script> tags with wp_add_inline_style() and wp_add_inline_script()
* WordPress.org review: replaced all json_encode() calls with wp_json_encode()
* WordPress.org review: added External Services disclosure to readme (Google PageSpeed Insights)
* WordPress.org review: added .distignore for clean plugin zip builds
* WordPress.org review: fixed permission_callback in REST API registrations

= 1.2.6 =
* Added missing alt text bulk editor
* Added bulk image metadata generator
* SEO score improvements

= 1.1.6 =
* Fixed fatal error on activation (undefined function on first install)
* Redirects moved to Premium with upgrade modal in sidebar
* Tokens modal redesigned with gradient pack cards
* Author updated to Clickwebstudio Technologies Inc.

= 1.1.5 =
* Improved token balance sync
* Removed image metadata number prefix generation
* Minor bug fixes

= 1.1.0 =
* Initial public release

== Upgrade Notice ==

= 1.1.6 =
Important bug fix: fatal error on first activation. Please update immediately if you experienced activation issues.
