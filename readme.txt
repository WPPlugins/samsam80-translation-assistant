=== Translation Assistant with OpenAI and WPML ===
Contributors: samsam80
Tags: wpml, openai, ai translation, bulk translation, multilingual
Requires at least: 6.5
Tested up to: 7.1
Stable tag: 1.4.0
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

AI translation for WPML with OpenAI. Bulk translate WordPress content, SEO metadata and track API costs using your own OpenAI key.

== Description ==

**Translate your WPML website faster with OpenAI.**

Translation Assistant adds AI-powered translation directly to your existing WPML multilingual workflow.

Translate WordPress posts individually or in bulk, automatically connect translated content to the original WPML post, translate supported Yoast SEO and Rank Math metadata, and monitor OpenAI token usage and estimated API costs — all from your WordPress dashboard.

**You use your own OpenAI API key. No translation credits or external translation subscription are required by the plugin.**

Select your content and WPML languages in WordPress. Review the approximate OpenAI token usage and cost in USD before confirming. You can manually select additional target languages for the same run.

= Why use Translation Assistant? =

* **Bulk AI translation** — translate multiple WordPress posts using the built-in local translation queue.
* **WPML integration** — translated posts are automatically linked to their original content in WPML.
* **SEO metadata translation** — translate supported Yoast SEO and Rank Math titles and meta descriptions.
* **Use your own OpenAI API key** — API usage is billed directly through your OpenAI account.
* **OpenAI cost tracking** — monitor input and output tokens and estimated API costs from WordPress.
* **Translation history** — review completed translations and previous operations.
* **Draft or publish** — choose the publication status for translated content.
* **Duplicate protection** — check the existing WPML translation state before translating.

= Built for WPML websites =

Translation Assistant is designed for WordPress websites that already use WPML Multilingual CMS.

It does not replace WPML.

WPML continues to manage your site's languages and translation relationships, while Translation Assistant provides an OpenAI-powered workflow for translating WordPress content.

Translated posts are associated with their original content through WPML so that your existing multilingual site structure remains intact.

= Bulk AI translation =

Translate several WordPress posts without processing every article manually.

Select multiple posts, choose the source and target languages, and add the translations to the built-in local queue.

The WordPress.org edition does not impose an artificial plugin-level bulk translation limit.

Your actual OpenAI usage remains subject to the limits and charges associated with your own OpenAI account.

= Translate SEO metadata =

Translation Assistant can translate supported SEO metadata together with your WordPress content.

When compatible fields are available, the plugin can translate:

* Yoast SEO titles.
* Yoast SEO meta descriptions.
* Rank Math SEO titles.
* Rank Math SEO meta descriptions.

This helps keep your translated article and its search-engine metadata in the same translation workflow.

= Monitor OpenAI usage and estimated costs =

Translation Assistant tracks OpenAI usage directly from the WordPress dashboard.

You can monitor:

* Input tokens.
* Output tokens.
* Estimated OpenAI API cost.
* Completed translations.
* Translation queue activity.

This gives site administrators better visibility into AI translation usage without leaving WordPress.

= Translation history =

Completed translation operations are recorded in the translation history.

Use the history to review previous translations, check their status and access translated content.

= Draft or publish translated content =

Choose how newly translated posts should be created.

Depending on your workflow, translated content can be created as a draft for review or published directly.

This makes Translation Assistant suitable for both editorial review workflows and faster automated publishing processes.

= Duplicate translation protection =

Before starting a translation, Translation Assistant checks the WPML translation state of the selected content.

If a translation already exists, or WPML Translation Management is already processing the same language, the plugin can stop the operation.

This helps reduce accidental duplicate translations.

= Free and Premium =

The WordPress.org edition includes:

* Manual AI translation.
* Bulk translation queue processing.
* Translation history.
* Supported Yoast SEO metadata translation.
* Supported Rank Math metadata translation.
* OpenAI token usage tracking.
* Estimated API cost tracking.
* Draft or publish options.
* WPML translation relationship management.
* Duplicate translation protection.

A separate Premium add-on can provide additional functionality such as scheduled translation automations.

Premium code is not included in this WordPress.org plugin.

The WordPress.org edition remains fully functional on its own for manual and bulk translation workflows when WPML and an OpenAI API key are available.

= Requirements =

Translation Assistant requires:

* WordPress 6.5 or later.
* PHP 7.4 or later.
* WPML Multilingual CMS installed and active.
* An OpenAI API key supplied by the site administrator.
* An OpenAI account with API access.

OpenAI API usage may incur charges from OpenAI.

= External services =

Translation Assistant uses the OpenAI API to translate content.

When you start a translation, content from the selected WordPress post is sent to OpenAI so that OpenAI can return translated text.

Depending on the content of the post and enabled features, the information sent for translation may include:

* Post title.
* Post body content.
* Excerpt.
* Supported SEO titles.
* Supported SEO meta descriptions.
* Other text required by Translation Assistant to perform the requested translation.

The request is made only after the site administrator configures an OpenAI API key and starts or configures translation through the plugin.

OpenAI is an independent external service.

This service is provided by OpenAI and is subject to OpenAI's terms and privacy policy:

* OpenAI: https://openai.com/
* Terms of Use: https://openai.com/policies/terms-of-use/
* Privacy Policy: https://openai.com/policies/privacy-policy/

Translation Assistant also integrates with WPML Multilingual CMS installed on the same WordPress site.

WPML is a separate product and is not bundled with this plugin.

* WPML: https://wpml.org/

= Translation safety =

Before starting a translation, Translation Assistant checks the WPML translation state of the selected article.

If a translation already exists, or if WPML Translation Management is already processing that language, Translation Assistant can stop the operation to help avoid duplicate translations.

== Installation ==

1. Install and activate WPML Multilingual CMS.
2. Install and activate Translation Assistant with OpenAI and WPML.
3. Open the Translation Assistant settings in WordPress.
4. Enter your OpenAI API key.
5. Configure the source and target languages.
6. Choose whether newly translated posts should be created as drafts or published.
7. Select one or more WordPress posts.
8. Start the AI translation.

== Frequently Asked Questions ==

= Does Translation Assistant work without WPML? =

No.

Translation Assistant uses WPML to identify languages and associate translated posts with their original content.

WPML Multilingual CMS must be installed and active.

= Do I need an OpenAI API key? =

Yes.

Translation Assistant uses your own OpenAI API key.

The API key is configured by the site administrator in the plugin settings.

= Is OpenAI usage included with the plugin? =

No.

OpenAI is an independent external service.

API usage and any related charges are managed through your own OpenAI account.

= Do I need translation credits from the plugin? =

No.

Translation Assistant uses your own OpenAI API key rather than a plugin-specific translation credit system.

Your OpenAI account is responsible for API usage and billing.

= Can I translate several WordPress posts at once? =

Yes.

The WordPress.org edition supports manual bulk translation through the built-in local translation queue.

You can select multiple posts and process translations without an artificial plugin-imposed bulk limit.

= Does Translation Assistant translate Yoast SEO metadata? =

Yes.

When supported Yoast SEO fields are present, Translation Assistant can translate SEO titles and meta descriptions together with the WordPress content.

= Does Translation Assistant support Rank Math? =

Yes.

When supported Rank Math fields are present, Translation Assistant can translate SEO titles and meta descriptions.

= Can I monitor OpenAI API usage? =

Yes.

The dashboard tracks OpenAI input and output token usage and displays an estimated API cost.

= Can translated posts be created as drafts? =

Yes.

You can choose the publication status used for newly created translated posts.

This allows translated content to be reviewed before publication.

= Does Translation Assistant automatically connect translations to WPML? =

Yes.

Translated posts are associated with their original WordPress content through WPML.

= What happens if a translation already exists? =

Translation Assistant checks the existing WPML translation state before starting a translation.

If a translation already exists, the plugin can prevent another translation from being created.

= What happens if WPML is already translating the article? =

Translation Assistant can block the operation and ask you to cancel the in-progress WPML translation before starting the same translation with Translation Assistant.

This helps avoid conflicting translation operations.

= What data is sent to OpenAI? =

When a translation is requested, the text required to translate the selected WordPress content is sent to the OpenAI API.

Depending on the enabled features, this may include the post title, body, excerpt and supported SEO metadata.

See the External services section for more information.

= Is there a Premium edition? =

A separate Premium add-on can provide additional functionality such as scheduled translation automations.

Premium code is not included in the WordPress.org plugin.

The Free edition remains fully functional for manual translation, bulk queue processing, translation history, supported SEO metadata translation and OpenAI usage tracking.

== Screenshots ==

1. Configure and Launch AI Translations — Connect OpenAI, choose WPML languages and translate WordPress content individually or in bulk.
2. Translation Assistant Dashboard — Monitor AI translations, queue status, OpenAI token usage and estimated API costs at a glance.
3. Translation History — Review completed AI translations, filter previous operations and access translated WordPress content.

== Changelog ==

= 1.4.0 =
* Added individual and bulk SmartTranslate actions to the WordPress Posts and Pages screens.
* Added manual translation of pages and custom post types configured as translatable in WPML.
* Added support for Elementor Heading, Text Editor, Button, Image Box, Icon Box and Testimonial widgets with static text. Pages using unsupported widgets or dynamic text are rejected.
* Added static text support for Accordion, Tabs, Toggle, Nested Accordion and Nested Tabs. Updates match repeater items by ID to preserve the translated layout and order.
* Added translation of the Image Carousel accessible name, the heading, description and button label in Slides, and selected visible Elementor Pro Form labels, placeholders and messages. Media captions and form submission settings are preserved.
* Added a translation status column for the configured target language. Source changes are tracked for translations created by this release.
* Added language and translation status filters to the WordPress content lists for WPML-enabled post types.
* Added a manual update for out-of-date translations generated by SmartTranslate AI. Review the estimate and confirm to update the existing translation while keeping its URL and publication status. For supported Elementor widgets, matching text fields are updated in place while preserving the translated page layout.
* Added a token and cost estimate before confirmation, and manual translation into several target languages.
* Added retry links for failed translations in the history.
* Fixed the OpenAI request and cost tracking to use the configured model.

= 1.3.1 =
* Improved the WordPress.org plugin description and discoverability.
* Improved positioning for WPML, OpenAI bulk translation and SEO metadata translation.
* Updated tags, feature presentation, FAQ and screenshot descriptions.

= 1.3.0 =
* Added translation of supported Yoast SEO and Rank Math SEO title and meta-description fields when present.
* Added OpenAI input and output token tracking and estimated API cost on the dashboard.
* Improved the WordPress.org description and discovery terms while keeping the approved plugin name, existing settings and Freemius configuration unchanged.

= 1.2.4 =
* Fixed WordPress.org prefix compliance for localized admin JavaScript data.

= 1.2.3 =
* Prepared the plugin for WordPress.org review requirements.
* Removed artificial Free-edition limits from bulk translation and history.
* Moved settings-page JavaScript to an enqueued script.
* Updated plugin naming and WordPress.org metadata.

= 1.2.2 =
* Added official Translation Assistant website and support information.
* Updated plugin metadata for the WordPress.org release.