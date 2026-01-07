# Changelog - Technodrome AI Content Assistant

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [4.0.0] - 2026-01-07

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
