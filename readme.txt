=== Technodrome AI Content Assistant ===
Contributors: technodrome
Tags: ai, content, generator, openai, claude
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 8.0
Stable tag: 6.0.3
License: GPL v2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Generate high-quality AI content with curated article-first AI providers, custom profiles, templates, and content rules.

== Description ==

Technodrome AI Content Assistant is a powerful WordPress plugin that enables you to generate high-quality AI-powered content using curated article-first AI providers including OpenAI (GPT), Anthropic (Claude), Google (Gemini), DeepSeek, Cohere, Together AI, and Mistral AI.

### Key Features

*   **Curated AI Providers**: Choose from a smaller article-first provider lineup with carefully shortlisted text models
*   **Profile System**: Save and manage multiple content generation profiles with custom settings
*   **Layout Templates**: 6 professional templates with drag-and-drop builder for custom layouts
*   **Content Rules**: Create custom rules for headings, guidelines, and writing style
*   **40+ Languages**: Generate content in any language with native-quality output
*   **Article-Only Model Catalog**: Avoid confusing image, audio, reasoning-only, deprecated, and code-first model clutter
*   **AutoSave Revolution**: Automatic profile saving and content history

### NEW in v4.0.0 - AI + Video Context Generation

*   **AI + Video URL Context (PREMIUM)**: Generate articles from single video URLs (YouTube, Vimeo, TikTok)
*   **AI + Video Channel Context (PREMIUM)**: Generate articles from entire video channels
*   **Video Slot Transformation**: Smart slot locking based on selected generation mode
*   **Compact Notification**: Clear UI feedback when video context mode is active

== Installation ==

1.  Upload the plugin files to the `/wp-content/plugins/technodrome-ai-content-assistant` directory, or install the plugin through the WordPress plugins screen directly.
2.  Activate the plugin through the 'Plugins' screen in WordPress.
3.  Configure your AI provider API keys in the plugin settings.
4.  Start generating AI content!

== External services ==

This plugin connects to outside services only when you use a feature that needs them. Nothing is sent when the plugin is only installed.

= AI providers (article text and images) =
When you click Generate (or a scheduled or channel article runs), the article prompt you set up (topic, language, tone, content rules, the text of your web sources) is sent with your own API key to the provider selected in the profile. The provider returns the article text or image. Only the provider you selected is contacted.

* OpenAI - https://api.openai.com - [Terms](https://openai.com/policies/terms-of-use) - [Privacy](https://openai.com/policies/privacy-policy)
* Anthropic (Claude) - https://api.anthropic.com - [Terms](https://www.anthropic.com/legal/commercial-terms) - [Privacy](https://www.anthropic.com/legal/privacy)
* Google (Gemini) - https://generativelanguage.googleapis.com - [Terms](https://ai.google.dev/gemini-api/terms) - [Privacy](https://policies.google.com/privacy)
* DeepSeek - https://api.deepseek.com - [Terms](https://platform.deepseek.com/downloads/DeepSeek%20Open%20Platform%20Terms%20of%20Service.html) - [Privacy](https://platform.deepseek.com/downloads/DeepSeek%20Privacy%20Policy.html)
* Cohere - https://api.cohere.ai - [Terms](https://cohere.com/terms-of-use) - [Privacy](https://cohere.com/privacy)
* Groq - https://api.groq.com - [Terms](https://groq.com/terms-of-use/) - [Privacy](https://groq.com/privacy-policy/)
* Together AI - https://api.together.xyz - [Terms](https://www.together.ai/terms-of-service) - [Privacy](https://www.together.ai/privacy)
* Mistral AI - https://api.mistral.ai - [Terms](https://mistral.ai/terms) - [Privacy](https://mistral.ai/terms#privacy-policy)
* Hugging Face - https://huggingface.co - [Terms](https://huggingface.co/terms-of-service) - [Privacy](https://huggingface.co/privacy)
* Zhipu GLM - https://open.bigmodel.cn - [Terms and privacy](https://open.bigmodel.cn/)

= Web sources =
When a profile has web sources in Content Rules, the plugin downloads those pages (only the addresses you entered) to give the AI real material to write from.

= Video platforms =
When you add a video URL or subscribe to a channel, the plugin asks the platform for the public video title, author and thumbnail (YouTube, Vimeo, TikTok, Instagram, X/Twitter, Dailymotion, Rumble, Bilibili, or noembed.com as a fallback). Generated articles can embed the video player of that platform, which then loads in your visitors' browsers.

= Technodrome license server =
Only when you enter a license key: the key, your site domain, site name, site URL and the plugin version are sent to https://technodrome.nasrpskom.com to check the license. The answer is cached on your site. [Terms and privacy](https://technodrome.nasrpskom.com/)

== Changelog ==

= 6.0.3 (2026-11-29) =
*   **AI MODELS**: newest text models (GPT-6, Gemini 3.8 Flash / Gemini 4 Argon, Claude 5.5, DeepSeek Flash V4.1, Command A+, Mistral Large) plus one proven model per provider; the proven model is tried automatically when the chosen one fails.
*   **SIMPLER**: three generation modes - AI (uses your Content Rules when filled), AI + Video, AI + YT Channel (test). Models load and the recommended one is selected by itself.

= 6.0.2 (2026-11-29) =
*   **AI MODELS UPDATED (29.11.2026)**: current text models plus one proven older model per provider; retired models (DeepSeek chat/reasoner, Groq Llama, old Gemini/Mistral) removed and replaced automatically in saved profiles; "Reload models" shows the provider live list (text models only). Hugging Face works (new router), Cohere uses Chat v2.
*   **NEW DESIGN**: cleaner modern dashboard, readable model field, no toasts over the header.
*   **FIX - Scheduling works on every site**: it used Action Scheduler without shipping it (fatal error unless WooCommerce was active). Now it uses Action Scheduler when present, otherwise WordPress cron.
*   **FIX - Scheduled articles failed for profiles without a name** (the name is optional). Scheduled articles are generated as their author.
*   **FIX - Generation Mode labels were swapped**: "AI Without Rules" applied your Content Rules and "AI + Content Rules" ignored them. All three text modes are FREE.
*   **FIX - "Only with Content Rules" writes a full article** with tone and length (it asked only for an outline).
*   **FIX - Web sources are really read**: the text of each page is given to the AI (it only received the links before).
*   **FIX - Long articles were cut**: higher output limits; Gemini thinking models no longer run out of tokens; Gemini API key is sent in a header, not in the URL.
*   **SECURITY - PREMIUM limits are checked on the server** (video modes, profiles 4-6, extended length, templates 4-6).
*   **CLEANUP**: no inline scripts, BOM removed from 5 scripts, empty files and unused handlers removed, complete uninstall cleanup, External services section.


= 5.0.0 (2026-08-09) =
*   **NEW - Images in your articles**: new **Auto** mode lets the same AI model that writes the article also draw the picture, in a single call. OpenAI uses the Responses API `image_generation` tool; Google Gemini uses native image output (`responseModalities`). Gemini is now an image-capable provider - previously selecting it disabled image generation entirely.
*   **NEW - Resolution and Quality controls**: pick 1024x1024 / 1792x1024 / 1024x1792 / 1280x720 / 720x1280, plus a separate **Quality** setting (Low / Standard / High) that maps to the provider's own quality scale. Also a 2-row **Image Description** box and a **Style** picker.
*   **FIX - Retired default model**: `dall-e-3` was retired by OpenAI on 2026-03-04 but was still the default image model, so image generation failed by default. Replaced with **GPT Image 2**; old profiles holding `dall-e-3` are transparently remapped instead of erroring.
*   **CHANGED - UI**: **AI Image Generation** moved out of the Generate tab into the **Content Rules** tab (right column, above Web Sources) as a highlighted, FREE section with light and dark mode styling. The AI Provider panel is reordered into its logical setup sequence: **1. AI Provider - 2. API Key - 3. AI Model**.
*   **FIX - Auto mode failed with an error naming the old image model**: the main model was read from the wrong array key so Auto always used a hardcoded fallback, and the resolution list offered sizes the image models reject. Resolutions are now clamped to what the chosen model supports, and Auto falls back to `gpt-image-2` when the chat model returns no image (the GPT-5.6 Luna/Terra/Sol variants do not drive the image tool).
*   **CHANGED - Switch and settings split by purpose**: the plain YES/NO switch sits in the Generate tab, row 3 next to AI Model (refresh | AI Model | switch | AI IMAGE); the settings stay in Content Rules and are dimmed, not hidden, while the switch is off. A new refresh button reloads the provider's model list without a page reload.
*   **CHANGED - Capability detection**: image support is now decided per provider instead of a hardcoded per-model whitelist that went stale with every new model release.

= 4.9.1 (2026-08-02) =
*   **CRITICAL FIX**: Removed UTF-8 BOM from 10 PHP files (including the main plugin file) that emitted output on line 1 and caused "Cannot modify header information - headers already sent", breaking wp-login.php and wp-admin while the plugin was active.
*   **FIX**: Removed trailing `?>` close tags from 4 files; `class-profile-manager.php` was emitting 6 bytes of trailing whitespace on every request.
*   **HARDENING**: `ABSPATH` direct-access guard moved to the top of the main plugin file.
*   **CLEANUP**: Removed 4 empty dead class files that were loaded on every request via `require_once`.

= 4.9.0 (2026-07-11) =
*   **PROVIDER UPDATE**: Model catalog and defaults aligned with Joomla 4.9.0, including GPT-5.6, Claude 5, and Gemini 3.5 Flash defaults.
*   **CONNECTIVITY**: Added central HTTP transport with SSL verification and targeted IPv4 retry for hosting-level traffic/network failures.
*   **SECURITY**: Photo uploads now use server-side MIME/image validation and server-selected extensions.
*   **FIX**: Restored missing Photo Manager implementation and improved OpenAI image generation for URL/base64 responses.
= 4.8.6 (2026-06-13) =
*   **COMPATIBILITY**: Verified administrative plugin flow against WordPress 7.0 release expectations and updated plugin metadata to `Tested up to: 7.1`
*   **VERSION ALIGNMENT**: WordPress plugin version synchronized to `4.8.6` so it matches the Joomla release line
*   **MODEL CLEANUP**: Switched WordPress to a curated June 2026 article-only shortlist and removed confusing legacy providers/models from the main dropdown
*   **MAINTENANCE**: Internal version markers and changelog files aligned for cleaner future releases

= 4.2.3 (2026-05-10) =
*   **FIX**: Anthropic model IDs corrected (claude-opus-4-7, claude-sonnet-4-6, claude-haiku-4-5-20251001)
*   **NEW**: OpenAI GPT-5.5, GPT-5.4, GPT-5.4 Pro, GPT-5.4 Mini added
*   **NEW**: Google Gemini 3.1 Pro Preview, Gemini 3.1 Flash-Lite added; Gemini 3 Pro marked deprecated
*   **NEW**: DeepSeek V4 Pro and V4 Flash added
*   **NEW**: Cohere Command A 03-2025 added; removed non-existent command-r7 series
*   **FIX**: Groq Llama 4 model IDs corrected (meta-llama/llama-4-scout-17b-16e-instruct)
*   **NEW**: Mistral Large 3 (mistral-large-2512), Ministral 14B/8B/3B 2512, Codestral 2501 added
*   **NEW**: GLM-5.1 and GLM-5-Turbo added
*   **REFACTOR**: Single Source of Truth — model lists now maintained in one file only (class-model-manager.php)

= 4.1.5 (2026-04-10) =
*   **SECURITY**: Autosave nonce verification moved before data processing
*   **SECURITY**: Clear cache handler now uses correct nonce (taics_ajax_nonce)
*   **NEW**: BiliBili, Dailymotion, Rumble video platform support (8 platforms total)
*   **NEW**: Dynamic AI model loading from provider APIs with hardcoded fallback
*   **NEW**: Video description passed to AI for richer article context
*   **NEW**: Channel Monitor passes full video metadata to Content Generator
*   **IMPROVED**: Unified model list — single source in Model Manager (no more duplicates)
*   **IMPROVED**: Demo notice and video attribution use CSS classes instead of inline styles
*   **REMOVED**: 4 unused example_translation_function methods

= 4.1.4 (2026-03-21) =
*   **FIX**: Profile image preview now displays immediately on profile load (race condition fixed)
*   **SECURITY**: Removed nonce value from browser console logs
*   **SECURITY**: Standardized nonce verification to check_ajax_referer() in autosave handler
*   **CLEANUP**: Removed duplicate isProfileSwitching guard (unreachable dead code)
*   **CLEANUP**: Removed unused collectLayoutTemplateData() and collectLayoutTemplateDataDirectly() functions
*   **CLEANUP**: Removed commented-out save button event listener

= 4.1.3 (2026-02-28) =
*   **NEW**: Blue gradient footer (navy → blue) — light and dark mode
*   **NEW**: Contact Us button (? circle) in header license area — links to technodrome.nasrpskom.com
*   **IMPROVED**: Dashboard max-width increased for wider screens

= 4.1.2 (2026-02-28) =
*   **FIX**: AI content no longer truncates mid-sentence for non-English languages (Serbian, Croatian, etc.)
*   **IMPROVED**: `max_tokens` multiplier increased from x3 to x5 — non-English text uses more tokens per word
*   **IMPROVED**: API request timeout increased from 60s to 120s — prevents timeout on longer content generation
*   **AFFECTS**: All 9 providers: OpenAI, Anthropic, Google, DeepSeek, Cohere, Groq, Together AI, Mistral, GLM

= 4.1.1 (2026-02-28) =
*   **REMOVED**: Bottom tab navigation bar (duplicate of top tab bar, cleaner UI)
*   **FIX**: Mode 5 Slot 2 now shows "Channel URL" label instead of "Video URL"
*   **FIX**: Mode 5 Slot 2 hides "Video Title" field (not needed for channel monitoring)
*   **FIX**: Channel monitor now correctly reads channel URL from Slot 2 input field (was reading wrong ID)
*   **FIX**: Registered missing `taics_save_video_data` AJAX handler (fixed "Bad Request" console errors)
*   **IMPROVED**: YouTube @handle URL scraping with additional regex patterns (externalChannelId, browseId)
*   **FIX**: PHPCS warnings resolved in class-ajax-handler.php and class-channel-monitor.php

= 4.1.0 (2026-02-24) =
*   **FIX**: Mode 5 (AI + Video Channel Context) - channel videos and metadata now properly forwarded to AI prompt
*   **FIX**: YouTube channel RSS feed implementation - real video titles and URLs fetched from channel
*   **FIX**: Vimeo and TikTok channel video scraping implemented (replaced stubs)
*   **FIX**: Frontend validation - checks Slot 2 has Channel URL before generating in Mode 5
*   **FIX**: Generation mode stats now track Mode 4 (Video URL) and Mode 5 (Video Channel)
*   **IMPROVED**: Generate Content button changed to red gradient for better visibility

= 4.0.7 (2026-02-21) =
*   **FIX**: Profile switching race condition - AutoSave no longer corrupts profiles when switching rapidly
*   **FIX**: Default Tone field now same size and style as other fields (Content Type, Content Length, etc.)
*   **FIX**: Removed conflicting CSS overrides for Default Tone field from generate.css and content-rules.css

= 4.0.6 (2026-02-15) =
*   **NEW**: Dynamic AI Models - DeepSeek, Cohere, Groq, Together AI, Mistral now fetch models from API (always up-to-date)
*   **IMPROVED**: Numbered fields for clarity - 1. AI Provider, 2. API Key, 3. AI Model
*   **CODE QUALITY**: Added PHP 8.0+ Type Hints - 29 AJAX methods now have proper return types (`:void`)
*   **CODE QUALITY**: AJAX Handler refactoring - Created centralized sanitize_profile_data() method (DRY principle)
*   **CODE QUALITY**: Removed ~100 lines of duplicate code by reusing centralized method
*   **IMPROVED**: Replaced fake random view counts with "N/A" (WordPress has no built-in view counter)
*   **NEW**: Added WooCommerce HPOS compatibility (WooCommerce 7.0 - 9.0)
*   **FIX**: Structure Name no longer resets to "PROFILE" when switching profiles
*   **FIX**: Custom profile names persist correctly without being overwritten
*   **IMPROVED**: Better control flow for profile data synchronization

= 4.0.4 (2026-01-22) =
*   **NEW**: Video slot renamed to "GENERATE AI CONTENT FROM VIDEO URL" in AI + Video URL mode
*   **NEW**: Video slot renamed to "GENERATE AI CONTENT FROM VIDEO CHANNEL" in AI + Video Channel mode
*   **NEW**: UNDER CONSTRUCTION overlay on Slot 2 when in Video URL mode (channel not yet implemented)
*   **NEW**: UNDER CONSTRUCTION overlay on Slot 2 when in Video Channel mode
*   **IMPROVED**: Video slot transformation only applies in video context modes

= 4.0.3 (2026-01-21) =
*   **FIX**: Default Tone field now saves correctly with AutoSave
*   **IMPROVED**: Default tone is now properly persisted in profiles
*   **IMPROVED**: AutoSave event listener added for default tone changes

= 4.0.2 (2026-01-21) =
*   **NEW**: Custom Profile Names - Rename profiles for better organization
*   **IMPROVED**: Enhanced profile navigation with custom labels
*   **IMPROVED**: Simplified profile management workflow

= 4.0.1 (2026-01-21) =
*   **NEW**: Dual tab navigation for easier content navigation
*   **IMPROVED**: Enhanced visual feedback with gradient highlights
*   **IMPROVED**: Better tab accessibility

= 4.0.0 (2025-12-28) =
*   **NEW**: Credit Toggle - PRO users can hide Technodrome credits
*   **NEW**: Auto-Reset on License Changes
*   **IMPROVED**: Better license management experience

= 3.8.3 (2025-12-15) =
*   **IMPROVED**: License key format flexibility
*   **IMPROVED**: Better error handling

= 3.5.3 (2025-12-28) =
*   **NEW**: Automatic license expiration detection
*   **IMPROVED**: Seamless license state management

= 3.5.1 (2025-12-16) =
*   **NEW**: Clear Model Cache button
*   **IMPROVED**: Faster model availability updates

= 3.3.0 (2025-12-13) =
*   **NEW**: AI Image Generation with DALL-E 3
*   **IMPROVED**: Model capability detection

== Upgrade Notice ==

= 4.0.4 =
Video slot renaming and UNDER CONSTRUCTION overlay for video context modes.

= 4.0.2 =
Recommended update with new Custom Profile Names feature for better organization.

= 4.0.1 =
UI improvement with dual tab navigation for better content navigation.

= 4.0.0 =
Major update with new generation capabilities and improved license management. Recommended upgrade for all users.

== Frequently Asked Questions ==

= Do I need an API key? =

Yes, you need an API key from your chosen AI provider (OpenAI, Anthropic, Google, etc.).

= Is this plugin free? =

The core plugin is free. Video URL and Video Channel Context modes require a PREMIUM license.

= Which AI providers are supported? =

OpenAI (GPT), Anthropic (Claude), Google (Gemini), DeepSeek, Cohere, Together AI, and Mistral AI.

== Screenshots ==

1.  Dashboard overview with generation controls
2.  Layout templates with drag-and-drop builder
3.  AI provider and model selection
4.  Content rules configuration
5.  Generated content history

== License ==

This plugin is licensed under GPL v2 or later. See LICENSE file for details.


