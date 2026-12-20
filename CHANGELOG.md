# Changelog - Technodrome AI Content Assistant

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [6.0.4] - 2026-12-20

* Publish starts off. The result shows the status saved by WordPress and the article ID.
* A generation popup shows elapsed time, server progress, model changes and errors. Image errors leave the article intact.
* Duplicate requests, overlapping runs, repeated bulk topics and duplicate scheduled jobs are checked before the AI call.
* Scheduled articles are created only after generation succeeds. Draft, pending review and publish are distinct choices.
* Article models are filtered by provider. No automatic retry after a timeout, billing error or incomplete response.
* AI Image requires a fresh opt-in for each manual article. Automatic jobs ignore saved image switches. A failed image request does not discard article text.
* Check Model uses the provider catalog on demand. A saved key alone is no longer reported as a verified model.
* Wait for pending profile saves before starting manual or bulk generation. Preserve quotes and line breaks in stored profile JSON.
* Headings saved as lists are preserved in the article prompt.
* History pagination no longer repeats the first page. Mobile footer controls fit on narrow screens.

## [6.0.3] - 2026-11-29

### Fixed
- AI models updated (29.11.2026), newest first, with one proven model per provider: OpenAI GPT-6 Luna/Sol/Astra (+ GPT-5.6 Luna proven), Google Gemini 3.8 Flash, Gemini 4 Argon, 3.5 Flash-Lite (+ 3.6 Flash proven), DeepSeek Flash V4.1 and V4 Pro, Cohere Command A+, Mistral Large/Medium/Small (latest), GLM-5.1. Retired IDs in saved profiles are replaced automatically.
- When the chosen model fails, the proven model of the same provider is tried right away, then the others.
- Generation modes reduced to three: AI (uses the Content Rules tab automatically when it is filled), AI + Video, AI + YT Channel (test). Profiles saved with the old "AI + Rules" or "Only Rules" modes use "AI".
- Model list: only the checked catalog is shown again. 6.0.2 loaded the provider's full list once a key was entered (hundreds of Google models, old gpt-4o), and many of them cannot write articles.
- Models load by themselves as soon as the API key is entered, and the recommended model is selected and saved. No extra click on the dropdown.
- When a chosen model is removed or renamed by the provider, the next model of the same provider is tried automatically.

## [6.0.2] - 2026-11-29

### AI models (checked 29.11.2026)
- One model catalog (Joomla `Helper/ModelCatalog`, WordPress
  `TAICS_Model_Manager`, same list): newest text models plus one older,
  proven model per provider. Removed models that no longer work or do not
  write text: `deepseek-chat`/`deepseek-reasoner` (shut down 24.07.2026, were
  the DeepSeek default), Groq Llama 3.x (no longer on free/developer plans),
  `gemini-3.5-flash`, `gemini-2.5-pro`, `mistral-large-2512`, `ministral`,
  Mistral 7B/Zephyr on Hugging Face, `dall-e-2`, `gpt-image-1-mini`.
- Retired model IDs saved in old profiles are replaced automatically by
  their successor (no failed generations after the update).
- "Reload models" with an API key asks the provider for its live list and
  shows only text-generation models (recommended ones first), so the list
  no longer goes stale. Without a key the catalog is used.
- New API endpoints where the old ones were retired: Hugging Face router,
  MiniMax `api.minimax.io`, Cohere Chat v2. Reasoning models' `<think>`
  blocks are removed from the article. Gemini image generation tries the
  next image model when one is not available.

### Design
- New UI layer (`modern.css`, loaded last): calmer indigo header, clean
  underline tabs, card-style canvas, consistent inputs, visible keyboard
  focus, dark action bar with a clear Generate button, reduced-motion
  support. Fixed: truncated model field, the lock icon covering "YES" on the
  Credit switch, toasts covering the header (WordPress), three "loaded"
  toasts on every page load (WordPress).

### Fixed
- **Scheduling works on every site.** The plugin called `as_schedule_single_action()` but shipped only an empty placeholder of Action Scheduler, so scheduling was a fatal error unless another plugin (WooCommerce) provided it. `TAICS_Scheduler::schedule()` now uses Action Scheduler when present and WordPress cron otherwise; the stats list reads both.
- **Scheduled articles failed for unnamed profiles.** The scheduler rejected every profile without a name (the name is optional and empty by default). Scheduled articles are now also generated as their author (`wp_set_current_user`).
- **Generation Mode labels were swapped.** "AI Without Rules" sent `ai_with_rules` (rules applied) and "AI + Content Rules" sent `ai_only` (rules ignored). Values and labels now match; all three text modes are FREE, as in the license map.
- **"Only with Content Rules" writes a complete article** with tone and target length (the prompt asked only for an outline).
- **Web sources are read.** `fetch_web_sources()` downloads up to 3 pages with `wp_safe_remote_get`, keeps the main text (4000 characters each, cached 1 hour) and gives it to the model; before, the model only got the links.
- **Long articles were cut.** Output limits raised (minimum 4096 tokens, Gemini 16000 because thinking tokens count against it). Gemini now joins all text parts, skips thought parts, reports MAX_TOKENS clearly and receives the API key in the `x-goog-api-key` header instead of the URL.

### Security
- PREMIUM limits are enforced in `handle_generate_content()` (video modes, profiles 4-6, extended length, templates 4-6) via `TAICS_License_Manager::is_premium()`.
- Removed the unauthenticated `wp_ajax_nopriv_taics_validate_license` hook.

### Removed / cleaned
- Inline `<script>` blocks: the video-slot code moved to `features/layout-templates-tab/video-slots.js`; the header fallback was never reached.
- UTF-8 BOM removed from 5 scripts; empty files, the Action Scheduler placeholder, the non-existent `TAICS_Database` call, the `taics_daily_cleanup` event and the three "Not implemented" AJAX handlers removed.
- Uninstall now removes all options, user settings, transients and scheduled jobs (generated posts stay).
- readme.txt: "External services" section (required by WordPress.org). CHANGELOG.txt merged into this file.

## [6.0.1] - 2026-09-10

### Changed (mirrors Joomla 6.0.1)
- **Connection status (traffic light) moved into the AI Provider panel.** It
  replaced the provider name / "API Key manage" link row under the model
  select. The button keeps `#taics-api-status-btn` / `#taics-status-text` /
  `#taics-status-dot` so `api-status.js` works unchanged; new
  `.taics-provider-status-row` CSS spans the full panel width. The footer copy
  was removed (Clear Model Cache stays in the footer).
- **Removed the "This provider does (NOT) support AI image generation" line**
  under the AI Model row. The ring around the AI IMAGE switch already says it:
  red ring = locked, provider cannot make images (also the default until the
  provider is known); green ring = provider can make images; green ring +
  green track = switched on.
- **AI Image toggle stays beside the 🎨 AI IMAGE caption at every width**
  (desktop keeps them on one line; below 782px the model select wraps but
  toggle + caption remain adjacent in order 2/3).

### Licensing model: only FREE + PREMIUM (mirrors Joomla 6.0.0)

The PRO tier is gone. Everything that was PRO is FREE now: 3 profiles,
long length, templates 1-3, photos, web sources, content rules, generation
modes ai_only/ai_with_rules/rules_only. PREMIUM keeps 6 profiles, extended
length, templates 4-6, all photo positions, all video platforms, schedule
publishing and bulk generation. Old stored 'pro' values still pass as FREE
(test keys, pattern keys, component checksum, server license_type).

### Added
- Hugging Face catalog models (Mistral 7B Instruct, Llama 3.3 70B Instruct,
  Zephyr 7B); key validation via whoami, models via catalog (no list endpoint).
- Groq + Hugging Face added to the text provider dropdown.

### Fixed
- **Connection status text in the AI Provider panel was written one letter per
  line.** `footer.css` gives `.taics-status-text` `flex: 0`, which combined with
  `overflow-wrap: anywhere` gave the text zero width; it now reads
  horizontally and wraps only between words.
- **AI IMAGE switch stayed locked with no ring after the page or a profile
  loaded, even for Gemini and OpenAI.** Image capability was only evaluated when
  the user changed provider or model; it is now also evaluated on page load and
  whenever a profile is loaded.
- **Manual ZIP upload installed a second copy instead of updating.** With the
  plugin files at the ZIP root, WordPress names the plugin folder after the
  uploaded ZIP as saved on the server; when that name changed (e.g. a `-1`
  suffix) the upload became a new plugin with an "Activate" button. The plugin
  now renames the uploaded package folder to the installed folder
  (`upgrader_source_selection`), so an upload always offers "Replace current
  with uploaded". Takes effect for uploads made while 6.0.1 or newer is the
  installed version.
- Scheduling and bulk creation now reuse the feature gate; messages no longer
  mention PRO.
- WordPress 7.1: header/readme bumped to `Tested up to: 7.1`, no deprecated WP
  calls found in the plugin sources.

---
## [5.0.0] - 2026-08-09

### Major Release — Images in your articles

For the first time the plugin can generate an image for the article without
needing a separate, dedicated image provider. Version bumped to 5.0.0 because
the image pipeline is new behaviour, not a fix.

### Added (Auto mode — one call, text + image)
- New **Auto — use main AI model** option in the Image Model dropdown, and it is now the default. In Auto mode the same model that writes the article also produces the image, so the picture reflects the article that was just written instead of being drawn blind from a short prompt.
- **OpenAI**: uses the Responses API (`/v1/responses`) with the built-in `image_generation` tool, so a GPT model (GPT-5.6 and family) returns text and image data from a single request.
- **Google Gemini**: uses `generateContent` with `responseModalities: ["IMAGE"]` and reads the returned `inlineData` base64 payload. Gemini is now listed as an image-capable provider — previously selecting it disabled image generation entirely.
- Both paths reuse the existing Media Library code, so generated images are saved and attached as the featured image exactly as before.

### Added (resolution + quality controls)
- **Resolution** now offers 16:9 (1280x720) and 9:16 (720x1280) in addition to square/wide/tall.
- New **Quality** field (Low / Standard / High), separate from pixel resolution. It maps to the provider's own quality parameter — `low`/`medium`/`high` for the GPT Image family — so cost can be traded against detail without changing image size. The field hides itself for providers that do not support it.
- New **Image Description** box (2 rows) and **Style** picker, both saved in the profile. An empty description falls back to the article topic.

### Changed (model list brought up to date)
- **`dall-e-3` was retired by OpenAI on 2026-03-04** but was still the plugin's default image model — meaning image generation failed by default for anyone who had not changed it. It is now transparently remapped to `gpt-image-2` at generation time, so existing profiles keep working.
- Added **GPT Image 2** (released 2026-04-21) as the current dedicated image model. DALL-E 2 is kept in the list, labelled Legacy.
- Image capability is now decided **per provider** rather than by a hardcoded per-model whitelist, which went stale every time a new model shipped.

### Changed (UI reorganization)
- Moved **AI Image Generation** out of the Generate tab's AI Provider panel into the **Content Rules** tab, right column, directly **above Web Sources**.
- The image section is highlighted in light blue and marked **FREE** — it is not license-gated, unlike the PREMIUM fields around it. Styling is defined for both light and dark mode so labels, inputs and hints stay readable in each.
- Reordered the AI Provider panel into the logical setup sequence: **1. AI Provider → 2. API Key → 3. AI Model**. Models are fetched from the provider using the key, so the key now comes before the model list instead of after it.
- All new controls are constrained to the dashboard column ("fit to field") — long option labels are clipped rather than widening the column, hints wrap inside the field, and the description box resizes vertically only.

### Changed (switch and settings split by purpose)
- The plain **YES/NO switch** sits in the Generate tab, in row 3 next to the AI Model, because "do I want a picture for THIS article" is a generation-time decision. Row 3 reads left to right: **refresh models | AI Model | switch | AI IMAGE**. The refresh button is deliberately at the opposite end from the switch so the two cannot be mistaken for each other.
- All the **settings** (description, model, resolution, quality, style) stay in the Content Rules tab, since they are profile settings. That panel is dimmed rather than hidden while the switch is off, so settings remain readable and editable, and it shows an ON/OFF badge plus a hint pointing at the switch.
- The switch itself now signals **availability with a coloured ring**, separately from the on/off state: a **green ring** means this provider can generate images (shown even while the switch is off, so you know the option is there), a **green ring with a green track** means it is switched on, and a **red ring with a grey track** means the provider cannot make images and the switch is locked. The ring is drawn with `box-shadow`, so it adds no width and cannot push the row out of line.
- New **refresh button** reloads the provider's model list without a page reload, keeping the current selection when it still exists.
- Row 3 is laid out so only the model select shrinks; long model names are clipped instead of pushing the switch off the line, and the row wraps to two lines on narrow screens.

### Fixed
- **Auto mode produced no image and an error naming the old image model.** Two separate causes: the main model was read from `$args['model']`, but the selected model actually lives at `$args['ai_settings']['ai_model']` — so every Auto request silently went to a hardcoded fallback model instead of the user's; and the resolution list offered sizes (1792x1024, 1280x720, 720x1280) that the GPT Image models and DALL-E 2 reject outright, which is a hard API error.
- **Auto now always produces an image.** Testing confirmed the GPT-5.6 Luna/Terra/Sol chat models return no image from the Responses API image tool. Instead of failing the article, Auto now falls back to `gpt-image-2` when the chat model returns nothing or errors.
- Requested resolutions are clamped to the nearest ratio the chosen model actually supports (wide → 1536x1024, tall → 1024x1536, DALL-E 2 → square), so no dashboard choice can produce an API error.
- Removed the dead `build_image_prompt()` method and stale DALL-E wording left over from the old image pipeline.
- Per-article image settings are now sent with the generate request (`ai_image_options`), so changing a dropdown applies to that article even if autosave has not persisted the profile yet.
- Profile storage extended with the image `prompt` field and updated defaults (`model: auto`, `quality: standard`, `style: photo`), replacing the old `realistic` style value that no dropdown option matched.

---
## [4.9.1] - 2026-08-02

### Fixed
- **Critical: "Cannot modify header information - headers already sent" on activation.** A UTF-8 byte order mark (`EF BB BF`) preceded the opening `<?php` tag in 10 PHP files, including the main plugin file. PHP emitted those three bytes as output on line 1, before WordPress could send cookies/headers, breaking `wp-login.php` and `wp-admin` while the plugin was active. All BOMs removed; every non-empty PHP file now begins with the exact bytes `<?php`.
- Removed trailing `?>` close tags from 4 files. `includes/class-profile-manager.php` was a second active output source: its closing tag was followed by `


`, emitting 6 bytes on every `init`.
- Moved the `ABSPATH` direct-access guard to the top of the main plugin file so it runs before any other statement.

### Removed
- Deleted 4 empty (0-byte) dead files that were loaded on every request via `require_once`: `class-database.php`, `class-history-manager.php`, `class-security.php`, `class-websources.php`. Their `require_once` calls were removed from `load_dependencies()`. The only reference to any of them (`TAICS_Database`) is already guarded by `class_exists()`, so activation is unaffected.

---
## [4.9.0] - 2026-07-11

### Changed
- Aligned WordPress provider defaults and model catalog with the published Joomla 4.9.0 release line.
- Added a central HTTP transport layer for AI providers and dynamic model discovery, keeping SSL verification enabled and using a narrow IPv4 retry only after hosting-level connection failures.
- Updated Google default generation to `gemini-3.5-flash`, Anthropic default to `claude-sonnet-5`, and OpenAI default to the GPT-5.6 family.

### Fixed
- Restored the missing `TAICS_Photo_Manager` implementation so photo upload/delete no longer fatal-errors.
- Hardened image upload validation with server-side MIME detection, `getimagesize()`, `wp_check_filetype_and_ext()`, and server-selected extensions.
- Improved OpenAI image generation support for GPT Image models and both `url` and `b64_json` responses.
- Routed provider API errors through a shared parser so users see real network/API messages instead of generic failures.

### Removed
- Removed browser debug output from distributed assets and cleaned the stale video manager backup file.

---
## [4.8.6] - 2026-06-13

### Changed - WordPress 7.0 Compatibility Release

- Updated plugin version metadata from `4.2.3` to `4.8.6` so the WordPress release line matches Joomla
- Updated plugin headers and WordPress.org readme metadata to `Tested up to: 7.0`
- Aligned internal version markers and release documentation for cleaner maintenance
- Performed local compatibility audit of the plugin bootstrap/admin flow against WordPress 7.0 expectations; no immediate version-gated breakage found in the current codebase
- Replaced the old mixed model catalog with a June 2026 article-only shortlist for WordPress
- Removed `groq` and `glm` from the main provider dropdown for this release to reduce dead-end article selections
- Switched the default provider flow from Google to OpenAI and added legacy profile model/provider normalization

---

## [4.2.3] - 2026-05-10

### Changed - Model Catalog Update (All Providers)

- **OpenAI**: Dodani GPT-5.5, GPT-5.4, GPT-5.4 Pro, GPT-5.4 Mini na vrh liste
- **Google**: Dodani Gemini 3.1 Pro Preview i Gemini 3.1 Flash-Lite; Gemini 3 Pro označen kao deprecated (Mar 2026); uklonjen lažni Gemini 3 Flash-Lite
- **DeepSeek**: Dodani DeepSeek V4 Pro i V4 Flash; uklonjen nepostojeći V3.1
- **Cohere**: Dodan Command A 03-2025 (novi flagship); uklonjeni nepostojeći command-r7/command-r7-plus/command-r-08-2025; ispravni ID-jevi command-r-08-2024 i command-r-plus-08-2024
- **Groq**: Ispravljeni Llama 4 ID-jevi (bili potpuno pogrešni): `llama-4-maverick-17b-it` → `meta-llama/llama-4-maverick-17b-128e-instruct`; Scout ispravljen analogno; Maverick označen kao deprecated (Feb 2026); uklonjeni nepostojeći tool-use varijanti
- **Mistral**: Dodan `mistral-large-2512` (Mistral Large 3, nov flagship); dodani `ministral-14b-2512`, `ministral-8b-2512`, `ministral-3b-2512`, `codestral-2501`; uklonjeni nepostojeći `mistral-3-large/medium/small` i `codestral-v3`
- **GLM**: Dodani `glm-5.1` (novi flagship) i `glm-5-turbo`
- **Default modeli ažurirani**: openai→gpt-5.5, google→gemini-3.1-pro-preview, deepseek→deepseek-v4-pro, cohere→command-a-03-2025, groq→meta-llama/llama-4-scout-17b-16e-instruct, mistral→mistral-large-2512, glm→glm-5.1

---

## [4.2.1] - 2026-05-10

### Fixed
- **Anthropic Model IDs Corrected**: Replaced fake/speculative IDs (`claude-4-opus-20260210`, `claude-4-sonnet-20260120`, `claude-4-haiku-20260215`) with real Anthropic API IDs (`claude-opus-4-7`, `claude-sonnet-4-6`, `claude-haiku-4-5-20251001`)
- **Anthropic Incomplete IDs Fixed**: `claude-3.7-sonnet` → `claude-3-7-sonnet-20250219`, `claude-3-opus` → `claude-3-opus-20240229`, `claude-3-sonnet` → `claude-3-sonnet-20240229`, `claude-3-haiku` → `claude-3-haiku-20240307`
- **Anthropic Default Model Fixed**: `get_default_model('anthropic')` now returns `claude-opus-4-7` (was: non-existent `claude-4-opus-20260210`)

---

## [4.2.0] - 2026-05-10

### Changed - Single Source of Truth Refactor

This release completes the model catalog unification started in v4.1.5. Models are now defined in **only one place** (`TAICS_Model_Manager::get_hardcoded_models()`), eliminating drift between frontend and backend lists.

- **JS Model Duplicate Eliminated**: `features/generate-tab/ai-provider-select.js` no longer contains its own ~110-line hardcoded model list. Frontend now reads `TAICS_MODELS` JS object injected via `wp_localize_script` from the centralized `TAICS_Model_Manager`.
- **Provider Class Methods Wrap Model_Manager**: All 9 `TAICS_Provider_*::get_available_models()` static methods (OpenAI, Anthropic, Google, DeepSeek, Cohere, Groq, Together, Mistral, GLM) are now thin wrappers delegating to `TAICS_Model_Manager::get_hardcoded_models($provider)`. Removed ~700 lines of duplicate API-fetching code that was never called.
- **Generate.php Fallback Simplified**: Hardcoded `$taics_ai_models` fallback in `dashboard/modules/generate-tab/generate.php` removed; pulls directly from `TAICS_Model_Manager::get_all_models()`.
- **Master class `TAICS_AI_Providers::get_all_models()` populated**: Was returning empty arrays as a stub; now returns the full catalog via Model Manager.
- **`get_ai_models()` in main plugin**: Hardcoded ~130-line array replaced with a wrapper that combines `TAICS_Model_Manager::get_all_models()` with `TAICS_AI_Providers::get_provider_names()`.
- **Template safe for both formats**: `generate.php` model dropdown template now handles both legacy (string IDs) and new (`{id, name}` objects) formats via inline check.

### Result

- Adding a new model now requires editing **one file only**: `includes/class-model-manager.php` (was 5 files in v4.1.5).
- Net code reduction: **~950 lines removed** across PHP and JS, replaced by ~50 lines of delegation/wrapping.
- Frontend and backend lists can no longer drift apart.

### Migration

No DB or settings changes. Existing API keys and saved profiles work unchanged. Updating from 4.1.x is in-place.

---

## [4.1.5] - 2026-04-10

### Security
- **Autosave Nonce Fix**: Nonce verification now runs BEFORE any data processing in `handle_autosave_profile()` — prevents unauthenticated data parsing
- **Clear Cache Nonce Fix**: `handle_clear_model_cache()` now uses `taics_ajax_nonce` consistently with all other handlers (was using non-existent `taics_footer_nonce`)

### Added
- **3 New Video Platforms**: BiliBili, Dailymotion, and Rumble support in Video Manager (embed, validation, metadata, platform detection) — now matches Joomla's 8-platform support
- **Dynamic Model Loading**: Models are now fetched dynamically from provider APIs (OpenAI, DeepSeek, Groq, Mistral) with automatic fallback to hardcoded lists
- **Video Description in AI Context**: Video description from YouTube RSS is now passed to AI prompt for richer article generation in Channel Monitor mode
- **Channel Monitor Metadata**: `generate_article()` now passes full `video_context_metadata` (platform, author, title, description) to Content Generator

### Changed
- **Unified Model Source**: `get_ai_models()` in main plugin file now delegates to `TAICS_Model_Manager::get_all_models()` — single source of truth, no more duplicate model lists
- **Inline CSS Removed**: Demo notice and video attribution sections now use external CSS classes (`.taics-demo-notice`, `.taics-video-attribution`) instead of inline styles

### Removed
- **Dead Code**: Removed 4 unused `example_translation_function_1/2/3/4` methods from Content Generator

---

## [4.1.4] - 2026-03-21

### Fixed
- **Profile Image Preview Race Condition**: Images now display immediately on profile load — `renderExistingPhotos()` re-renders data stored before `$container` was initialized, skipping `loadPhotosFromUserMeta()` which was overwriting profile data

### Security
- **Nonce Removed from Console**: `console.log` exposing nonce value via `this.getNonce()` removed from autosave flow
- **Nonce Verification Standardized**: `ajax_autosave_profile()` now uses `check_ajax_referer()` consistent with all other handlers

### Cleanup
- Removed duplicate `isProfileSwitching` guard (unreachable dead code after first `return`)
- Removed unused `collectLayoutTemplateData()` function (superseded by `collectLayoutTemplateDataWithCanvas()`)
- Removed unused `collectLayoutTemplateDataDirectly()` function (old DOM-based approach, never called)
- Removed commented-out save button event listener block

---

## [4.1.3] - 2026-02-28

### Added
- **Blue Gradient Footer**: Footer now uses `linear-gradient(135deg, #1e3a8a → #3b82f6)` in light mode and `#0f172a → #1e3a8a` in dark mode
- **Contact Us Button**: Circular `?` button in header license area — links to technodrome.nasrpskom.com in a new tab
- Profile buttons updated to glass effect (semi-transparent white) on gradient footer background

---

## [4.1.2] - 2026-02-28

### Fixed
- **AI Content Truncation**: Articles no longer cut off mid-sentence/mid-word for non-English languages (Serbian, Croatian, Bosnian, etc.). Root cause: non-English text uses 2–2.5 tokens per word vs ~1.3 for English, plus HTML tag overhead — the `word_count * 3` formula was too low.

### Improved
- **`max_tokens` Multiplier**: Increased from `word_count × 3` to `word_count × 5` across all 9 AI providers — provides enough headroom for any language and HTML markup:
  - Short (400 words): 1,200 → 2,000 tokens
  - Medium (650 words): 1,950 → 3,250 tokens
  - Long (1,000 words): 3,000 → 5,000 tokens
  - Extended (1,500 words): 4,500 → 7,500 tokens
- **API Request Timeout**: Increased from 60s to 120s for all generation calls — prevents timeouts for longer content with slower models

### Providers Updated
OpenAI, Anthropic, Google (Gemini), DeepSeek, Cohere, Groq, Together AI, Mistral, GLM

---

## [4.1.1] - 2026-02-28

### Removed
- **Bottom Tab Navigation**: Removed duplicate bottom tab bar from dashboard (top tab bar is sufficient, cleaner UI)

### Fixed
- **Mode 5 Slot 2 Labels**: "Video URL" relabeled to "Channel URL", "Video Title" field hidden (not needed for channel monitoring)
- **Channel Monitor Field ID**: `channel-monitor.js` was reading `#taics-video-url-2` but HTML field has `id="video-url-2"` — channel URL was always empty
- **Video Data AJAX Handler**: Registered missing `taics_save_video_data` action — fixed "[VIDEO INLINE SCRIPT] AJAX error: Bad Request" console errors
- **YouTube @handle Scraping**: Added `externalChannelId`, `browseId`, and in-page `/channel/UC...` regex patterns for more reliable channel ID extraction
- **PHPCS Warnings**: Added `phpcs:ignore` for `error_log`/`print_r` in debug blocks, sanitized `$_POST['publish']` with `sanitize_text_field()`

## [4.1.0] - 2026-02-24

### Fixed
- **Mode 5 Channel Videos**: `channel_videos` and `channel_description` now properly forwarded through ContentGenerator to AI prompt
- **Mode 5 AI Prompt**: Channel name, channel type, description, and recent video list now included in prompt context for Mode 5
- **YouTube RSS Feed**: Replaced stub with real implementation - resolves @handle to channel ID, fetches RSS XML, extracts video titles/URLs/descriptions
- **Vimeo Channel Scraping**: Replaced stub with page scraping + oEmbed per video implementation
- **TikTok Profile Scraping**: Replaced stub with page scraping + TikTok oEmbed implementation
- **Frontend Slot Validation**: Generate button now validates Slot 2 has a Channel URL before attempting Mode 5 generation
- **Generation Mode Stats**: Mode 4 (`ai_with_video_url_context`) and Mode 5 (`ai_with_video_channel_context`) now tracked in profile stats

### Changed
- **Generate Content Button**: Changed from gradient blue to gradient red for better visual distinction from other UI elements

## [4.0.7] - 2026-02-21

### Fixed
- **Profile Switching Race Condition**: AutoSave timer now cleared when switching profiles, preventing old profile data from being saved to the new profile slot
- **Default Tone Field Styling**: Removed conflicting CSS overrides (`height: 36px`, `padding: 6px 10px`) from `generate.css` and hardcoded colors from `content-rules.css` - field now inherits `.taics-field` styles and looks identical to Content Type, Content Length, Category, Language and Generation Mode fields

## [4.0.4] - 2026-01-22

### Added
- **Video Slot Renaming**: Slots now show descriptive names in video context modes:
  - "GENERATE AI CONTENT FROM VIDEO URL" for Slot 1 in AI + Video URL Context mode
  - "GENERATE AI CONTENT FROM VIDEO CHANNEL" for Slot 2 in AI + Video Channel Context mode
- **UNDER CONSTRUCTION Overlay**: Added visual overlay on Slot 2 when in video context modes, indicating that channel mode is not yet implemented
- **Mode-Specific Transformation**: Video slot renaming and overlays only apply when in video context modes, keeping regular modes unchanged

### Changed
- Updated video-slot-transformation.js to handle slot renaming and UNDER CONSTRUCTION overlay
- Modified transformation logic to only apply in AI + Video URL Context and AI + Video Channel Context modes
- Added visual feedback with yellow/orange gradient UNDER CONSTRUCTION badge

### Improved
- Better user guidance in video context modes
- Clearer distinction between active and locked slots
- Consistent UI experience across all modes

## [4.0.3] - 2026-01-21

### Added
- **AI + Video URL Context (PREMIUM)**: New generation mode that generates articles from single video URLs (YouTube, Vimeo, TikTok)
- **AI + Video Channel Context (PREMIUM)**: New generation mode that generates articles from entire video channels
- **Video Slot Transformation System**: Smart slot locking mechanism that automatically locks/unlocks slots based on selected generation mode
- **Compact Notification**: New compact notification displayed above "Add Content Title" field when video context mode is active
- **Slot-Specific Activation**: Video URL Context activates Slot 1, Video Channel Context activates Slot 2

### Changed
- Updated generation mode dropdown to include two new video context options
- Modified video-slot-transformation.js to handle mutually exclusive slot activation
- Updated video-context-mode.js to properly manage notification visibility
- Modified inline script in layout-templates.php to skip execution when transformation mode is active

### Improved
- Integration with Joomla-style video context patterns
- Inline script compatibility with transformation mode
- UI feedback when video context mode is active
- CSS styling for video context notification

### Fixed
- Video context mode detection in generate-button.js (now checks for both `ai_with_video_url_context` and `ai_with_video_channel_context`)
- CSS styles for video context notification placement above title field
- Plugin registration for video-manager.js CSS file

### Updated
- Plugin version to 4.0.0
- readme.txt with new features and changelog
- Created CHANGELOG.md

## [3.8.3] - 2025-12-15

### Changed
- License Key Format Normalization
- Critical Bug Fixes
- Improved API stability

## [3.8.2] - 2025-11-20

### Changed
- Enhanced AI model compatibility
- Performance improvements

## [3.8.1] - 2025-11-01

### Fixed
- Language handler integration
- Added new AI models

## [3.8.0] - 2025-10-15

### Added
- 40+ language support
- Enhanced content rules system
- New layout templates

## Previous Versions

For changelog of versions prior to 3.8.0, please refer to the plugin's commit history.

---

## Generation Modes Reference

| Mode | Plan Required | Description |
|------|---------------|-------------|
| AI Without Rules | FREE | Standard AI generation without content rules |
| AI + Content Rules | PRO | AI skills combined with custom Content Rules |
| Only with Content Rules | PREMIUM | Uses only your rules (no AI creativity) |
| AI + Video URL Context | PREMIUM | Generate article from single video URL |
| AI + Video Channel Context | PREMIUM | Generate article from entire video channel |

## Video Slot Behavior

When using Video Context modes, only ONE video slot is active:

| Generation Mode | Slot 1 | Slot 2 |
|-----------------|--------|--------|
| AI + Video URL Context | 🔓 Active | 🔒 Locked |
| AI + Video Channel Context | 🔒 Locked | 🔓 Active |
| Regular modes | 🎬 Normal | 🎬 Normal |

---

## Older history (formerly CHANGELOG.txt)

## Version 5.0.0 - 2026-08-09

Major release - images in your articles.

SAFETY (why 4.9.1 could lock people out of wp-admin, and why 5.0.0 cannot)
- load_dependencies() used 16 bare require_once calls. If an update left ANY of those files missing or unreadable, PHP raised a fatal error on every single request - including wp-login.php and wp-admin - locking the owner out of their own site. Every dependency is now checked with is_readable() first; a missing file makes the plugin switch itself OFF and show an admin notice naming the missing files, instead of taking WordPress down.
- init_plugin() now aborts cleanly when dependencies are incomplete, so no hook is registered against a class that was never loaded.

- NEW: Auto mode - the same AI model that writes the article also generates the image, in one call. OpenAI via the Responses API image_generation tool, Google Gemini via native image output (responseModalities).
- NEW: Gemini is now an image-capable provider. Previously selecting it disabled image generation entirely.
- NEW: Resolution now includes 16:9 (1280x720) and 9:16 (720x1280) alongside square/wide/tall.
- NEW: Quality setting (Low / Standard / High), separate from pixel resolution, mapped to each provider's own quality scale.
- NEW: Image Description box (2 rows) and Style picker moved into the dashboard.
- FIX: dall-e-3 was retired by OpenAI on 2026-03-04 but was still the default image model, so image generation failed by default. Replaced with GPT Image 2; existing profiles are remapped transparently.
- CHANGED: AI Image Generation moved from the Generate tab to the Content Rules tab (right column, above Web Sources), highlighted as a FREE feature with light and dark mode styling.
- CHANGED: AI Provider panel reordered into 1. AI Provider - 2. API Key - 3. AI Model.
- CHANGED: Image capability is now detected per provider instead of a per-model whitelist that went stale with each model release.
- CHANGED: All new controls are constrained to the dashboard column, so longer option labels cannot widen or break the layout.
- CHANGED: The YES/NO switch sits in the Generate tab, row 3 next to AI Model (refresh | AI Model | switch | AI IMAGE); the settings stay in Content Rules and are dimmed, not hidden, while the switch is off.
- NEW: The AI Image switch shows availability with a coloured ring, separate from on/off: green ring = provider can make images (even while off), green ring + green track = on, red ring + grey track = locked.
- NEW: Refresh button reloads the provider's model list without a page reload, keeping the current selection.
- FIX: Auto mode produced no image and an error naming the old image model. The main model was read from the wrong array key, so every Auto request used a hardcoded fallback model; and the resolution list offered sizes the image models reject.
- FIX: Auto now falls back to gpt-image-2 when the chat model returns no image - the GPT-5.6 Luna/Terra/Sol variants do not drive the image tool.
- FIX: Requested resolutions are clamped to the nearest ratio the chosen model supports, so no dashboard choice can cause an API error.
- CLEANUP: Removed the dead build_image_prompt() method and stale DALL-E wording.
- FIX: Only gpt-4o-mini could write an article. The GPT-5 family and the o-series reject 'max_tokens' and custom 'temperature' - they require 'max_completion_tokens' - so every GPT-5.4/5.5/5.6 request returned HTTP 400. The payload is now built per model family, and only for OpenAI's own endpoint.
- FIX: Reasoning budget raised for the GPT-5 family. Reasoning tokens are billed against the same allowance, so a tight budget could be spent entirely on thinking and return an empty message with finish_reason "length". That case is now reported in plain words instead of "unexpected response format".
- FIX: OpenAI grants image-model access per PROJECT, so a valid key can answer "Project proj_... does not have access to model gpt-image-2". The image fallback now walks gpt-image-2 -> gpt-image-1 -> gpt-image-1-mini -> dall-e-2 instead of giving up on the first refusal.
- CHANGED: Auto is now the default image resolution and sends no size parameter at all - an explicit size is the only thing that can cause an "unsupported size" error, and the model's own default is also the cheapest in tokens.
- CHANGED: Claude Opus 5 added to the Anthropic model list (it was missing).
- CHANGED: Of the GPT-5.6 variants only Luna is offered. It is the cheapest and uses low reasoning effort, so it does not spend the token budget thinking before it writes.
- CHANGED: With the image description empty the picture is drawn from the subject - the video title in the video modes, the article title otherwise. With a description supplied, the subject is appended as extra context so the image is more precise, not less.

## Version 4.9.1 - 2026-08-02

- CRITICAL FIX: Removed UTF-8 BOM from 10 PHP files (including the main plugin file) that caused "Cannot modify header information - headers already sent" and broke wp-login.php and wp-admin.
- Removed trailing "?>" close tags from 4 files, including class-profile-manager.php which emitted 6 bytes of whitespace on every init.
- Moved ABSPATH guard to the top of the main plugin file.
- Removed 4 empty dead class files that were loaded on every request.

## Version 4.9.0 - 2026-07-11

- Provider defaults and central model catalog aligned with Joomla 4.9.0.
- Added central HTTP transport with SSL verification, WordPress proxy/CA behavior, and IPv4 retry for hosting-level connection failures.
- Fixed missing Photo Manager class and hardened image upload validation.
- Added GPT Image model handling for URL and base64 image responses.
- Removed console debug output and stale backup file from the package.
# Changelog - Technodrome AI Content Assistant

## Version 4.8.6 - 2026-06-13

### WORDPRESS 7.0 COMPATIBILITY + VERSION ALIGNMENT
- **Version Sync:** WordPress plugin version aligned to `4.8.6` to match the Joomla release line
- **Metadata Update:** `Tested up to` updated from `6.9` to `7.0`
- **Maintenance Cleanup:** Internal version markers and release notes synchronized for future updates
- **Audit:** Local bootstrap/admin compatibility review completed with no immediate WordPress 7.0 blockers found
- **Article-Only Catalog:** WordPress main dropdown now uses a curated June 2026 text/article shortlist
- **Provider Cleanup:** `Groq` and `GLM` removed from the main provider selector for this release
- **Safer Defaults:** Default provider switched from Google to OpenAI, with legacy profile selections normalized to supported article models

---

## Version 4.0.6 - 2026-02-15

### DYNAMIC AI MODELS (API FETCH)
- **OpenAI:** Already had API fetch (`/v1/models`)
- **Google Gemini:** Now fetches models from API (`/v1beta/models`) instead of hardcoded list
- **DeepSeek:** Now fetches models from API (`/v1/models`) instead of hardcoded list
- **Cohere:** Now fetches models from API (`/v1/models`) instead of hardcoded list
- **Groq:** Now fetches models from API (`/v1/models`) instead of hardcoded list
- **Together AI:** Now fetches models from API (`/v1/models`) instead of hardcoded list
- **Mistral:** Now fetches models from API (`/v1/models`) instead of hardcoded list
- **Anthropic:** No public API - still uses hardcoded list (only provider without API)
- **Result:** 7 of 8 providers now use dynamic API fetch - users always see latest models

### UI IMPROVEMENTS
- **Numbered Fields:** Added step numbers to AI Provider (1.), API Key (2.), AI Model (3.)

---

## Version 4.0.5 - 2026-02-15

### CODE QUALITY IMPROVEMENTS
- **Added PHP 8.0+ Type Hints:** All AJAX handler methods now have return type declarations (`: void`)
  - 29 static methods updated with proper return types
  - Improved code documentation and IDE support
  - Better type safety

---

## Version 4.0.5 - 2026-02-15

### WOOCOMMERCE HPOS COMPATIBILITY
- **Added WooCommerce HPOS Support:** Plugin now compatible with WooCommerce High-Performance Order Storage
  - Uses standard WordPress CRUD functions (wp_insert_post, get_post, get_post_meta)
  - No custom SQL queries that could break with HPOS
  - Tested with WooCommerce 7.0 - 9.0

---

## Version 4.0.5 - 2026-02-15

### CODE QUALITY IMPROVEMENTS
- **AJAX Handler Refactoring (DRY Principle):** Created centralized `sanitize_profile_data()` method to eliminate code duplication
  - Replaced 3 duplicate code blocks with single method call
  - Reduced ~100 lines of redundant code
  - Improved maintainability and consistency

- **Removed Fake View Data:** Replaced simulated random view counts with "N/A"
  - WordPress doesn't have built-in view counter (unlike Joomla)
  - Fake data was misleading to users
  - Now shows "N/A" when no analytics plugin tracks views
  - Files affected: class-ajax-handler.php, history.php

---

## Version 4.0.3 - 2026-01-21

### CRITICAL BUG FIXES
- **Structure Name Not Persisting + Profile Button Not Updating:** CRITICAL FIX - Structure Name now saves and updates profile button names
  - Problem: structure_name was collected and saved but profile buttons weren't being updated with the value
  - Root Cause: updateProfileButtonsStatus() didn't ažurirati button text; switchProfile() wasn't calling it
  - FIX #1: Enhanced updateProfileButtonsStatus() to extract structure_name from profile and display on button (max 7 chars, uppercase)
  - FIX #2: Added updateProfileButtonsStatus() call in switchProfile() to update button when profile changes
  - FIX #3: Fixed 500ms debounce for structure_name changes (was 3000ms) for faster response
  - FIX #4: Fixed save_profile() to properly handle update_user_meta false return (false = data identical, not an error)
  - Result: Structure Name now serves as profile nickname - type "SPORT" and button shows "SPORT" instead of "Profile 1"

- **Default Tone AutoSave:** Fixed Default Tone field not saving to profile
  - Added missing DefaultTone sync in loadCompleteProfileData()
  - Default Tone now persists correctly across profile switches

---

## Version 4.0.2 - 2026-01-21

### NEW FEATURES
- **Custom Profile Names:** Rename profiles (Profile 1-6) with custom 7-character labels for better organization
  - Type in Structure Name field → Profile button updates instantly
  - Examples: SPORT, NEWS, BLOG, TECH for quick identification
  - Names persist across sessions

### IMPROVEMENTS
- Enhanced profile navigation and identification
- Simplified profile management workflow

---

## Version 4.0.1 - 2026-01-21

### NEW FEATURES
- **Dual Tab Navigation:** Access tab controls from both top and bottom of dashboard
  - Better UX for long content areas
  - Automatic synchronization between top and bottom tabs
  - Smooth auto-scroll when clicking bottom navigation

### IMPROVEMENTS
- Visual enhancement with blue gradient active tab highlighting
- Improved navigation accessibility
- Enhanced visual feedback for tab selection

---

## Version 4.0.0 - 2025-12-28

### NEW FEATURES
- **Credit Toggle Control:** PRO/PREMIUM users can optionally hide Technodrome credits from generated articles
  - FREE users: Credits are mandatory (toggle disabled)
  - PRO/PREMIUM users: Can toggle credits YES/NO globally

- **Auto-Reset on License Changes:** Automatically resets to FREE tier when:
  - License key is removed
  - License key becomes invalid
  - License expires

### IMPROVEMENTS
- Better license management experience
- Cleaner article footer control for premium users
- Automated license state management

---

## Version 3.8.3 - 2026-01-04

### IMPROVEMENTS
- **License Key Format Flexibility:** License keys now accept multiple formats
  - Automatic format normalization (spaces → dashes)
  - Paste keys in any format, plugin handles conversion
  - Reduces validation errors and user frustration

---

## Version 3.8.0 - 2025-12-20

### IMPROVEMENTS
- Enhanced model availability system across all AI providers
- Improved model loading reliability

---

## Version 3.5.3 - 2025-12-28

### NEW FEATURES
- **License Expiration Monitoring:** Automatic detection of expired licenses
  - Auto-resets to free tier on page load when license expires
  - Displays expiration banner for awareness
  - Seamless transition without disrupting workflow

---

## Version 3.5.1 - 2025-12-16

### NEW FEATURES
- **Clear Model Cache:** One-click button to refresh AI model lists
  - Eliminates 24-hour wait for new models to appear
  - Useful when upgrading to new API plans or changing API keys

### IMPROVEMENTS
- Faster model availability updates
- Better support for API changes without waiting

---

## Version 3.5.0 - 2025-12-16

### IMPROVEMENTS
- Enhanced API key validation performance
- Reduced redundant API calls during profile operations
- Better error messaging for API issues
- Improved stability for all AI providers

---

## Version 3.3.3 - 2025-12-13

### BUG FIXES
- Fixed AI image generation toggle behavior
- Improved model capability detection accuracy

---

## Version 3.3.2 - 2025-12-13

### BUG FIXES
- Fixed article generation with custom layout templates
- Enhanced template initialization stability

---

## Version 3.3.1 - 2025-12-13

### BUG FIXES
- Fixed API key handling and validation across all providers
- Improved data integrity during profile operations

---

## Version 3.3.0 - 2025-12-13

### NEW FEATURES
- **AI Image Generation:** Automatically generate featured images for articles using DALL-E 3
  - Works with OpenAI API
  - Generated images auto-saved to WordPress Media Library
  - Images set as featured images for articles
  - Non-blocking: Article generation continues even if image generation fails

### IMPROVEMENTS
- Real-time model capability detection
- Visual indicators for image-capable models
- Better image generation error handling

---

## Version 3.2.9 - 2025-12-09

### IMPROVEMENTS
- Enhanced schedule publishing with full template support
- Scheduled articles now use selected layout templates
- Better category handling in scheduled posts

---

## Version 3.2.7 - 2025-11-22

### IMPROVEMENTS
- Production code cleanup
- Improved performance and code quality

---

## Version 3.2.6 - 2025-11-20

### NEW FEATURES
- **Global Video System:** 2 video slots for adding videos to custom layouts
  - Support for YouTube, Vimeo, TikTok, X/Twitter, Instagram
  - Auto-embed conversion for proper display
  - Videos persist globally across profiles

### BUG FIXES
- Fixed character encoding for international languages (Serbian Cyrillic, etc.)
- Improved UTF-8 handling across the plugin

---

## Version 3.2.5 - 2025-11-04

### IMPROVEMENTS
- Enhanced web sources integration for better AI research
- Improved URL validation and feedback
- Better integration of sources into AI prompts

---

## Version 3.2.3 - 2025-10-16

### BUG FIXES
- Fixed custom template layout persistence after login
- Improved canvas preview reliability across profile switches

---

## Version 3.2.2 - 2025-10-14

### NEW FEATURES
- **Full Interface Localization:** Complete translations for 8 languages
  - Spanish, French, Serbian, Russian, German, Japanese, Chinese
  - Automatic language switching based on WordPress settings
  - Fallback to English for missing translations

---

## Version 3.2.1 - 2025-10-13

### IMPROVEMENTS
- Enhanced template positioning and naming

---

## Version 3.2.0 - 2025-10-12

### NEW FEATURES
- **Bulk Article Generation:** Generate multiple articles in one session
  - Batch processing (1-5 articles at a time)
  - Real-time queue management with Pause/Resume/Cancel
  - Live statistics and progress tracking
  - Intelligent delays to prevent API throttling
  - Error recovery and tracking

### IMPROVEMENTS
- Enhanced queue visualization
- Better progress estimation
- Improved error handling for batch operations

---

## Version 3.1.1 - 2025-10-11

### BUG FIXES
- Improved custom template canvas persistence
- Better async module initialization handling

---

## Version 3.1.0 - 2025-10-10

### NEW FEATURES
- **Content Structure Builder:** Organize and structure AI-generated content
  - Custom structure naming
  - Writing guidelines editor for AI instructions
  - Web sources input with validation
  - Real-time structure preview

### IMPROVEMENTS
- Enhanced AI content quality with improved token management
- Better Unicode character support for international languages
- Improved template persistence across sessions

---

## Version 3.0.0 - 2025-10-09

### NEW FEATURES
- **Custom Builder (Template 6):** Revolutionary drag & drop canvas system
  - Create custom article layouts with multiple elements
  - Draggable components: AI Text, Photos, Custom Text, Videos, Embeds
  - Full canvas persistence in user profiles
  - Real-time preview and layout editing

### IMPROVEMENTS
- Enhanced progress notifications during generation (7-step detailed feedback)
- Better layout template organization
- Improved visual feedback during content creation

---

## Version 2.7.1 - 2024-10-08

### NEW FEATURES
- **Photo Links:** Make article images clickable with custom URLs
  - Images link to custom destinations
  - Automatic target="_blank" for new tab opening
  - Persistent across profile switches

---

## Version 2.6.1 - 2025-10-07

### IMPROVEMENTS
- **Dynamic History Tab:** Fully AJAX-powered history management
  - No page reloads needed for any action
  - Auto-switch to History tab after article generation
  - Instant inline deletion with animations
  - Real-time list updates

---

## Version 2.6.0 - 2025-10-06

### IMPROVEMENTS
- Robust HTML parsing for reliable image insertion
- Better photo position data handling
- Improved photo persistence across operations

---

## Version 2.5.0 - 2025-09-15

### NEW FEATURES
- **Schedule Publishing:** Automated content generation and publishing
  - Schedule articles for future dates and times
  - Set content generation parameters in advance
  - Automated publishing at scheduled time
  - PRO/PREMIUM feature

### IMPROVEMENTS
- Better scheduler statistics filtering
- Improved user-specific scheduling

---

## Version 2.4.2 - 2025-09-10

### IMPROVEMENTS
- Enhanced user interface for content title input
- Improved visual feedback for generate button

---

## Version 2.4.0 - 2025-09-05

### IMPROVEMENTS
- Simplified content generation logic
- Better data flow from profiles to generation
- Improved reliability and predictability

---

## Version 2.3.0 - 2025-08-28

### NEW FEATURES
- **Default Tone Selector:** Set consistent writing tone for content
  - Available for all generation modes
  - Persists across articles

### IMPROVEMENTS
- Better notification handling
- Enhanced dark mode support
- Visual refinements throughout

---

## Version 2.2.0 - 2025-08-20

### IMPROVEMENTS
- Enhanced footer with real-time profile statistics
- Better output escaping for security
- Improved plugin check compliance

---

## Version 2.1.0 - 2025-08-15

### IMPROVEMENTS
- Overhauled license validation system
- Unified nonce system across all AJAX calls
- Better error handling and initialization

---

## Version 2.0.0 - 2025-08-01

### MAJOR REWRITE
- Complete plugin architecture modernization
- Modular design with separated concerns
- Multiple AI provider integration (OpenAI, Anthropic, Google, DeepSeek, Cohere)
- User profile system (6 profiles)
- Layout templates with media integration
- Content rules system
- Schedule publishing and bulk generation
- Dark mode support
- Comprehensive license system
- Enhanced security measures

---

## Version 1.0.0 - 2025-07-01

### INITIAL RELEASE
- Basic AI article generation
- Simple profile management
- Basic layout and interface
