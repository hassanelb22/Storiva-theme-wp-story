# Storiva — WordPress story theme

A complete theme for story websites: chaptered reader, locked chapters with ad-unlock, likes & saves, reader library, statistics, light/dark mode, image logo, categories, responsive header/footer and ad placements everywhere.

## Install (3 steps)

1. Download this repo as a ZIP and upload it in **Appearance → Themes → Add Theme → Upload Theme**. Activate it.
2. You land on **Appearance → Storiva Setup**. Click **Install & activate** — the required **Storiva Story Engine** plugin ships inside the theme (`bundled/storiva-story-engine.zip`), nothing to download.
3. Optional: **Import demo content** — 3 finished stories with all chapter images, 4 categories, the logo, default settings and ready-made ad units named "DEMO". Remove the demo stories any time with one click.

Then open **Storiva → Settings** and paste your OpenRouter API key to start generating stories.

If you ever see the popup "One more step to finish your site", it means the plugin is not active yet — click the button.

## What ships with it
- `bundled/storiva-story-engine.zip` — the plugin (story generator, reader, lock/unlock, likes/saves, statistics, ads, 39 bundled style previews, default settings, demo ad units).
- `demo/` — demo stories, images and categories (imported only if you ask).
- Header/footer/home are block-editable in **Appearance → Editor**. Logo, dark logo, per-device sizes and default colour mode: **Appearance → Story Theme**.

## Updating the plugin
When a newer plugin version is bundled with a theme update, **Storiva Setup** shows an **Update plugin** button.

## Requirements
WordPress 6.5+, PHP 8.0+. Server must allow WordPress to write to `wp-content/plugins` (normal on most hosts); otherwise upload the zip from `bundled/` via Plugins → Add New → Upload.
