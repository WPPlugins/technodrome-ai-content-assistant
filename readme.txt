=== Technodrome AI Content Assistant ===
Contributors: technodrome
Tags: ai, content, generator, openai, claude, gemini, wordpress
Requires at least: 6.0
Tested up to: 6.9
Requires PHP: 8.0
Stable tag: 4.0.0
License: GPL v2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Advanced AI content generation plugin with multiple AI providers, profile system, layout templates, content rules, and AI + Video Context generation modes.

== Description ==

Technodrome AI Content Assistant is a powerful WordPress plugin that enables you to generate high-quality AI-powered content using multiple AI providers including OpenAI (GPT), Anthropic (Claude), Google (Gemini), DeepSeek, Cohere, Groq, Together AI, and Mistral AI.

### Key Features

*   **Multiple AI Providers**: Choose from 8+ AI providers with access to the latest models (GPT-5, Claude 4, Gemini 2.5, DeepSeek R1, etc.)
*   **Profile System**: Save and manage multiple content generation profiles with custom settings
*   **Layout Templates**: 6 professional templates with drag-and-drop builder for custom layouts
*   **Content Rules**: Create custom rules for headings, guidelines, and writing style
*   **40+ Languages**: Generate content in any language with native-quality output
*   **Multi-Provider AI Models**: Access hundreds of AI models from different providers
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

== Changelog ==

= 4.0.0 (2026-01-07) =
*   **NEW**: Added "AI + Video URL Context (PREMIUM)" generation mode
*   **NEW**: Added "AI + Video Channel Context (PREMIUM)" generation mode
*   **NEW**: Video slot transformation system - slots automatically lock/unlock based on generation mode
*   **NEW**: Compact notification above "Add Content Title" field when video context mode is active
*   **NEW**: Video URL Context activates Slot 1, Video Channel Context activates Slot 2
*   **IMPROVED**: Integration with Joomla-style video context patterns
*   **IMPROVED**: Inline script compatibility with transformation mode
*   **FIXED**: Video context mode detection in generate-button.js
*   **FIXED**: CSS styles for video context notification
*   **UPDATED**: Version to 4.0.0

= 3.8.3 (2025-12-15) =
*   License Key Format Normalization
*   Critical Bug Fixes
*   Improved API stability

= 3.8.2 (2025-11-20) =
*   Enhanced AI model compatibility
*   Performance improvements

= 3.8.1 (2025-11-01) =
*   Fixed language handler integration
*   Added new AI models

= 3.8.0 (2025-10-15) =
*   Added 40+ language support
*   Enhanced content rules system
*   New layout templates

== Upgrade Notice ==

= 4.0.0 =
This update adds AI + Video Context generation modes. Please test in a staging environment before upgrading production sites.

== Frequently Asked Questions ==

= Do I need an API key? =

Yes, you need an API key from your chosen AI provider (OpenAI, Anthropic, Google, etc.).

= Is this plugin free? =

The core plugin is free. Video URL and Video Channel Context modes require a PREMIUM license.

= Which AI providers are supported? =

OpenAI (GPT), Anthropic (Claude), Google (Gemini), DeepSeek, Cohere, Groq, Together AI, and Mistral AI.

== Screenshots ==

1.  Dashboard overview with generation controls
2.  Layout templates with drag-and-drop builder
3.  AI provider and model selection
4.  Content rules configuration
5.  Generated content history

== License ==

This plugin is licensed under GPL v2 or later. See LICENSE file for details.
