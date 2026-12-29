=== Pigeon SEO – Lightweight SEO, Schema, Sitemap & IndexNow ===
Contributors: clickwebstudio
Tags: seo, schema, sitemap, indexnow, meta
Requires at least: 5.9
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.5.26
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Lightweight WordPress SEO plugin: meta titles, schema, XML sitemap, IndexNow, robots.txt and WebP image optimizer. Imports from Yoast SEO.

== Description ==

**Pigeon SEO is a lightweight WordPress SEO plugin.** It gives every post, page and term the metadata search engines read — meta titles, meta descriptions, focus keywords, social previews and schema markup — plus the site-wide plumbing: an XML sitemap, a robots.txt editor, an llms.txt file and IndexNow pings. It adds no JavaScript to your front end, so it does not slow your pages down.

Everything below works without an account, a licence key or an AI provider key. Switching from Yoast SEO takes one import.

= Meta titles, descriptions and previews =

* Edit the meta title, meta description and focus keyword for every post, page and term, with a live Google search preview
* Social previews for Facebook / Open Graph and X
* Title and description templates per post type and taxonomy, used whenever a post has none of its own
* SEO score and content analysis in the editor, and an SEO score column in your post lists
* Internal-link suggestions while you write

= Schema markup (structured data) =

* Schema.org JSON-LD output for posts, pages and WooCommerce products
* Site representation: tell search engines whether the site is an organisation or a person
* Breadcrumb schema

= XML sitemap, IndexNow and robots.txt =

* XML sitemap with automatic ping on publish
* IndexNow: tells Bing, Yandex, Seznam and Naver when you publish, update or remove a page, so they recrawl it sooner (off until you switch it on)
* robots.txt editor
* llms.txt, a plain-text guide to your site for AI crawlers
* Optional 404 logging: records which URLs are missed, and how often

= Image optimizer (WebP) =

Converts your JPEG and PNG images to WebP when you upload them and in bulk, and serves the WebP version to browsers that support it. It runs entirely on your site: no account, no service, nothing is sent anywhere. Free converts up to 5 images a day; Pigeon SEO Premium has no daily limit.

= Import from Yoast SEO =

Bring your existing titles, descriptions and focus keywords across in one pass, then deactivate the old plugin.

AI generation of titles, descriptions and keywords, redirects and an SEO audit are [Premium](https://seopigeon.com/pricing) features; compare Free and Premium below.

= Free vs Premium =

Pigeon SEO Premium is a separate plugin that includes everything in the free one and adds AI generation, bulk tools and redirects. AI generation runs on the seopigeon.com service, so there is no AI provider key to obtain or enter.

![Pigeon SEO Free vs Premium: the free plugin has every SEO essential (meta, previews, sitemap, IndexNow, robots.txt, llms.txt, schema, Yoast import) and 5 WebP conversions a day. Premium adds unlimited WebP, Image SEO, AI generation, SEO Audit, redirects and priority support.](https://ps.w.org/pigeon-seo/assets/comparison-free-vs-premium.png)

In short: everything under SEO essentials is in both plugins. Premium adds unlimited WebP conversion, Image SEO, AI generation (titles, descriptions, keywords, alt text, bulk and a posts generator), an SEO Audit, a redirects manager and priority support.

[See Pigeon SEO Premium and its pricing](https://seopigeon.com/pricing)

= External Services =

This plugin connects to the following third-party services. By installing and using this plugin you agree to their respective terms of service and privacy policies.

This plugin contacts one service, and only when you switch it on.

**1. IndexNow API (api.indexnow.org)**

Used for: Notifying participating search engines (Bing, Yandex, Seznam, Naver and others) when a post or page is published, updated or removed, so they can recrawl it sooner. Only active when the administrator enables IndexNow in Settings. When enabled, the public URL of the changed post/page (and nothing else) is submitted automatically on publish/update/delete.

* Service URL: https://www.indexnow.org
* Terms of Service: https://www.indexnow.org/faq
* Privacy Policy: https://www.bing.com/webmasters/help/indexnow-faq-c56f0c2c

No personal data about your site visitors is ever sent anywhere. Apart from IndexNow, this plugin makes no outbound requests at all: AI generation lives in Pigeon SEO Premium, which is a separate download.

== Installation ==

1. Upload the `pigeon-seo` folder to `/wp-content/plugins/`, or install directly from the WordPress Plugin Directory.
2. Activate the plugin from **Plugins > Installed Plugins**.
3. Go to **Pigeon SEO > Settings** to set your title and description defaults. No account or key is required.
4. Configure your post types and taxonomy SEO settings.

== Frequently Asked Questions ==

= Do I need an account to use this plugin? =

No. Everything in the free plugin — sitemap, robots.txt, schema, IndexNow and every meta field — works without one. An account matters only for Pigeon SEO Premium, whose AI generation runs on the seopigeon.com service.

= Does Pigeon SEO slow my site down? =

It adds no JavaScript to your front end. On the pages your visitors load, it prints your meta tags and schema as plain HTML in the page head. Its scripts and styles load only in the WordPress admin and the editor.

= Can I import my SEO data from Yoast SEO? =

Yes. Open the import screen from the Pigeon SEO dashboard and it copies your Yoast SEO titles, meta descriptions and focus keywords across, plus canonical and robots choices. Your Yoast data is left where it was, so you can compare before you deactivate it.

= Which search engines does IndexNow notify? =

Bing, Yandex, Seznam and Naver, through the shared IndexNow API. Google does not take part in IndexNow, so keep the XML sitemap submitted in Google Search Console as well. IndexNow is off until you enable it in Settings.

= What is llms.txt? =

A plain-text file at /llms.txt that describes your site and links to its main pages, for AI crawlers that look for one. Pigeon SEO generates it and lets you edit it. Nothing guarantees any AI service will read it.

= Does it add schema markup? =

Yes: Schema.org JSON-LD for your site (as an organisation or a person), breadcrumbs, posts and pages, and WooCommerce products.

= What are tokens? =

Tokens meter AI generation on the seopigeon.com service, which is a Premium feature. The free plugin never spends them, because it makes no generation requests.

= Does this plugin send data to external servers automatically? =

This download contains no AI generation code, so it makes no such calls and needs no key. Updates come from WordPress.org like any other plugin. The one outbound call it can make is IndexNow: if you enable it in Settings, the URL of a post or page is submitted to the IndexNow API whenever you publish, update or remove it. IndexNow is off by default and can be disabled at any time.

= What happens to my data if I delete the plugin? =

Deleting it (not just deactivating) removes the plugin's own settings, its cached values, its scheduled clean-up job and its 404 log table.

The SEO titles, descriptions, keywords and robots choices you saved on posts and terms are left in place. They are work you typed, and a plugin deleted by accident should not take them with it — reinstalling picks them straight back up. If you want a clean sweep, define SEOPIGEON_REMOVE_ALL_DATA as true in wp-config.php before you delete:

`define( 'SEOPIGEON_REMOVE_ALL_DATA', true );`

= Is this plugin GDPR compliant? =

The plugin stores nothing that identifies a visitor: no IP addresses, no browser user-agent strings, no referring URLs, and it sends nothing about them anywhere.

404 logging is the one feature that writes anything about incoming traffic, and it is off until you switch it on in Settings. When it is on it records the address that was requested and how many times, and nothing else; entries are deleted after 30 days.

Versions before 1.5.14 logged every 404 automatically and also stored the referring URL, the full user-agent string and a hashed IP address. A hashed IP is not anonymous — the same visitor produces the same value every time — so 1.5.14 stops recording all three and empties those columns on upgrade.

This download contains no AI generation code, so no content is sent to an AI service. See the External Services section for full details.

= Can I use my own OpenAI API key? =

No. There is nowhere to enter one. AI generation belongs to Pigeon SEO Premium and runs on the seopigeon.com service; this plugin has no AI code and contacts no AI provider.

= Is the Redirects feature free? =

Redirects is a Premium feature available in Pigeon SEO Premium. The free version includes a clear upgrade path.

= Is there a limit on the Image Optimizer? =

Yes: this plugin converts up to 5 images a day. One image counts as one, thumbnails included, and new uploads converted automatically count too. The count starts again at midnight in your site's timezone. Pigeon SEO Premium has no daily limit.

== Screenshots ==

1. The Pigeon SEO dashboard: quick links to the XML sitemap, meta title defaults, categories and robots.txt
2. SEO score and meta description columns on the posts list, so weak pages stand out
3. XML sitemap: its address, how many URLs it holds, what goes in it and how often it rebuilds
4. Meta title and description templates per post type, used when a post has none of its own
5. Settings: XML sitemap, IndexNow instant indexing and optional 404 logging
6. The SEO panel in the post editor: live Google preview, focus keyword, SEO title and meta description with length checks
7. Image Optimizer: convert JPEG and PNG images to WebP, with a daily counter and a choice of how WebP is served
8. Site representation: schema markup that tells search engines whether your site is an organization or a person
9. robots.txt editor with a rule analysis, quick templates and a bot rule picker

== Changelog ==

= 1.5.26 =
* Fix: SEO title, description and noindex on categories, tags and other term pages are saved. The form said it saved but stored nothing.
* Fix: term pages print one meta description tag instead of two, and none that is empty.
* Fix: WebP images are delivered on nginx servers. The image optimizer settings show the nginx rule and warn when WebP is not returned.

= 1.5.25 =
* Site Representation: the example text in the name fields is generic ("Acme Manufacturing") instead of a real company name.
* The plugin description no longer mentions a 404 monitor, which was removed in 1.5.17.
* Readme: clearer title, tags and short description, new FAQ entries and four more screenshots.

= 1.5.24 =
* The Free vs Premium comparison in the description is a bordered table now, with a bar for each area and Yes / No in centred columns.

= 1.5.23 =
* Fix: the Free vs Premium comparison in the description showed as a run of broken lines on the plugin page, because wordpress.org does not render table markup. It is a plain aligned table now.

= 1.5.22 =
* Image Optimizer: Free converts up to 5 images a day, per site, counted from midnight in your site's timezone. The limit applies to every way an image gets converted: the Convert button, Convert All, and automatic conversion of new uploads. A bulk run is cut to what is left today and stops when the day's images are used; the screen shows how many are left and when you can convert again. Pigeon SEO Premium has no daily limit.
* Posts Generator, Image SEO, SEO Audit and Tokens are listed in the menu, locked like Redirects: each opens a page that says what Premium adds. None of them runs in this plugin.

= 1.5.21 =
* New: the description now compares Free and Premium side by side, with a link to Premium.
* New: Image Optimizer. WebP conversion of new uploads and of your existing library in bulk, with a quality setting and a choice of how WebP is served (server rewrite rules or <picture> tags). It runs entirely on your site. Find it under Pigeon SEO → Image Optimizer.

= 1.5.20 =
* Removed the SEO audit's REST endpoints (/audit and /audit/quick-fix) and the unused audit template. The SEO audit is part of Pigeon SEO Premium; the free plugin contained the code for it but never showed it.

= 1.5.19 =
* Fix: llms.txt never listed the sitemap index. It was included only when a sitemap.xml file existed on disk, and no such file is ever written — the sitemap is served by a rewrite rule — so the line was missing for everyone. It now follows whether the sitemap is switched on.

= 1.5.18 =
* Fix: "URLs in sitemap" always read 0. The count was taken from /sitemap.xml, which is an index — it lists post-sitemap.xml, page-sitemap.xml and the rest and contains no URL entries of its own. The sitemaps it points at are now added up.
* Refreshed the screenshots: they showed an older interface, and a WordPress update notice across the top of every one.

= 1.5.17 =
* The readme no longer advertises a "404 monitor". The plugin logs 404s but ships no screen to read them, so it was promising something you cannot look at.
* Deleting the plugin now clears up after it. Its settings, transients, scheduled job and 404 log table are removed; the titles, descriptions and keywords saved against your posts and terms are kept, because deleting a plugin should not quietly destroy work you typed. To remove those too, define SEOPIGEON_REMOVE_ALL_DATA as true in wp-config.php before deleting.

= 1.5.16 =
* Redirects: one call to action instead of two. The button in the page header is gone; the one at the foot of the feature list is larger and centred.

= 1.5.15 =
* The WordPress menu now carries the Pigeon SEO mark instead of a generic dashicon, so Free and Premium look like one plugin in the one place you always see.
* Removed the second card on the Redirects page — the feature list above it already said what Premium adds — and moved its link to the foot of that list.

= 1.5.14 =
* Privacy: 404 logging no longer records anything about the visitor. Every 404 used to store the referring URL, the full browser user-agent string and a hashed IP address — a hashed IP is stable per visitor, so it identifies them — and it was kept indefinitely with no screen to view it, export it or delete it, while this readme said no visitor data was collected.
* 404 logging is now off unless you turn it on in Settings, records only the requested address and a hit count, and deletes entries after 30 days.
* On upgrade, the referrer, user_agent and ip_address columns written by earlier versions are emptied.
* Fix: pressing Save Settings without changing anything reported "Failed to save settings."

= 1.5.13 =
* Fix: the llms.txt editor could not save. Its validator allowed no brackets or parentheses, so the markdown links the plugin itself writes — "- [Title](https://…)" — were rejected as invalid characters. Non-English site names failed for the same reason.
* The robots.txt editor had the same restriction and now accepts comments containing brackets, and non-English paths.

= 1.5.12 =
* Fix: Import from Yoast had no way in. Taking it out of the menu in 1.5.0 left the page reachable only by typing its address; it is linked from the Dashboard now.
* The upgrade notes no longer list a 404 monitor among what Premium adds. Premium logs 404s but ships no screen to read them, so it was promising something you cannot look at.

= 1.5.11 =
* The icons are out of the Import from Yoast markup, not merely hidden — headings and both buttons.

= 1.5.10 =
* The icons in panel and page headings are gone. They repeated what the heading said and were the last thing on those screens still drawn in WordPress's own style.

= 1.5.9 =
* The first row of the Settings card has room above it; it was sitting on the card's top edge.

= 1.5.8 =
* Fix: buttons on the plugin's own pages stood 45px tall, because WordPress gives them a line-height of more than twice the font size. They are the size the rest of the plugin uses now.
* The dashicon in those page headings is gone; it said nothing the heading did not.

= 1.5.7 =
* Fix: the plugin's own pages were 40px wider than the space they sit in, so they were clipped on the right. Nothing showed it because the overflow was hidden.

= 1.5.6 =
* Fix: the icon inside buttons like Start Import sat low and hard against the label.
* Settings no longer carries the Import from Yoast card.

= 1.5.5 =
* There is one Settings screen now, the one the menu points at. A second copy lived inside the app with different options, and the two wrote the same stored setting in different ways.
* Fix: saving from that second screen replaced the whole settings record, so it wiped the sitemap setting the main screen had written. Saving now merges.
* The controls it offered for a default title template and description length are gone. Neither was ever saved, and nothing in the plugin read them.
* Import from Yoast is linked from Settings.

= 1.5.4 =
* Fix: the plugin screens ran over the WordPress footer, so "Thank you for creating with WordPress" appeared through the bottom of the page.

= 1.5.3 =
* Every plugin screen outside the main app now shows the same brand bar. Redirects was drawing its own, which was nearly but not quite the one Settings and Import from Yoast have.
* The Redirects page lists AI generation among what Premium adds.

= 1.5.2 =
* Settings and Import from Yoast open with the same brand bar the rest of the plugin has, and keep the page gutter WordPress gives every other admin screen. They were sitting flush against the admin menu.
* The PRO badge keeps its colour when Redirects is the page you are on.

= 1.5.1 =
* Redirects carries a PRO badge in the WordPress menu, so it says what it is before you open it.
* The Settings screen is laid out like the rest of the plugin: the two options sit in a card as a list with separators, rather than as two loose columns of stock WordPress form markup.

= 1.5.0 =
* Redirects no longer repeats the plugin's sidebar. It is opened from the WordPress menu, so the menu is the navigation; the page now shows a slim brand bar instead, as the equivalent screens in Premium do.
* Import from Yoast has left the menu. It is something you do once, on the day you switch, so it now lives on the Settings screen — the page itself is unchanged and still answers at its own address.

= 1.4.9 =
* AI Features now says what Premium's AI writes. The screen called "AI Features" covered only llms.txt, so the buttons in the post editor were the only hint that generation exists at all.
* Redirects opens inside the plugin, with the sidebar, instead of a bare WordPress panel — the one page advertising Premium was the one page that did not look like the product.
* Fix: the admin app loaded whichever compiled bundle sorted last in its folder rather than the newest one. On an install with a leftover file from an earlier version, that meant serving the older app.

= 1.4.8 =
* The Generate with AI buttons carry a padlock, so they say what they are before you press one.
* Pressing one now opens a dialog listing what Premium's AI writes for you, instead of a sentence that appeared beside the button and vanished after eight seconds. Close it with the button, the backdrop or Escape.
* The buttons are no longer dimmed to 72%. They were the right colour underneath and looked disabled, when in fact they do something.

= 1.4.7 =
* Content Analysis is now a checklist, as it is in Premium: eight rules about the post — is the focus keyword in the title, in the opening paragraph, used in the body, how long the description is, internal and outbound links, image alt text, and word count — each with what to do about it.
* Fix: the old Content Analysis reported a keyword density of exactly "0.5%" for every post that had a focus keyword. It was a placeholder that was never replaced. The reading-time and paragraph counters went with it; neither said anything the word count did not.
* The tab strip, score badge and preview card in the editor panel now match Premium to the pixel.

= 1.4.6 =
* Every admin screen now uses the same components as Premium — page headings, cards, buttons, form controls, switches and toasts. Sitemap, Post Types, Categories &amp; tags, Robots.txt, Site Representation, AI Features and Settings were each drawn by hand before, in blue.
* Redirects has moved to the WordPress menu, where Premium keeps it, instead of sitting in the plugin's own sidebar.
* Import from Yoast and Redirects are styled like the rest of the plugin. They rendered as plain wp-admin pages before, because the branding stylesheet only existed in Premium.
* The app no longer sits 20px in from the WordPress menu, and its fonts load. Both were being enqueued from a file that runs too late in the page to reach it.
* The editor panel showed the Google preview twice; the second copy is gone. The surviving one uses today's search-result colours instead of the old blue-and-green.
* Fix: an SEO score between 34 and 66 read "Fair" on a red badge — the wording had three bands and the colour only two.
* Fix: the character bar under a too-short title was green, as though the length were fine.
* Fix: the meta description box rendered a single line tall.
* The bundle no longer ships Tailwind's utility classes into wp-admin, where WordPress uses the same names for its own elements.

= 1.4.5 =
* Fix: the sparkle never appeared on the Generate with AI buttons. The markup was right, but the escaper the template used removes SVG, so the icon was stripped on the way out and the button rendered as text with a gap where it should have been.
* The variable chips and the character counter under each field now match Premium too — the previous release styled class names this panel does not use, so those two carried on looking like the old design.

= 1.4.4 =
* The SEO panel on the post editor now matches the one in Premium: the same typefaces, the same bordered card, the same tabs, flat field rows instead of tinted boxes, and the score shown as "Good &middot; 67" on the header line rather than a sentence below it.
* The two typefaces ship with the plugin instead of being fetched from a font service. Latin and latin-ext, one variable file each, 96 KB in total.
* Fix: the panel was set in the system font. A later rule in its stylesheet was overriding the one that asked for the plugin's own face.
* Fix: the sparkle on the Generate with AI buttons was an image, so it kept its own colour instead of the button's and looked washed out. It is drawn inline now.

= 1.4.3 =
* The admin screens and the meta box now look like Pigeon SEO Premium rather than a different plugin: the same white shell, the same orange, one set of icons. Upgrading no longer changes the furniture.
* Fix: in the meta box, the note explaining that AI generation is a Premium feature was printed beside the button and ran underneath it, hiding its first words. It sits on its own line now.
* The fonts are the system UI stack; nothing is fetched from a font service.

= 1.4.2 =
* Fix: the settings screen still offered a Pigeon SEO Website Key field, which nothing in this plugin reads. Saving a key called a licence function that was removed with the AI code, so the screen fataled. The field and its save path are gone; a key already stored is left untouched.
* The readme no longer asks for a Website Key, since none is needed: this download uses no account, no licence and no AI provider key.

= 1.4.1 =
* AI generation is now a Premium feature, and this download no longer contains the code for it: no provider, no handlers, no endpoints, and nothing that contacts an AI service. The Generate with AI buttons stay in the meta box and explain what Premium adds.
* Removed the bulk SEO generator and keyword research screens, which existed only to drive AI generation.
* The free plugin needs no account, Website Key or API key, and the installation steps and External Services section now say so.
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
