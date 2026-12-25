# Changelog

## 1.1.4 (plugin 1.2.4)
- Story editor: the "Connection lost. Saving has been disabled" message no longer blocks Publish/Update while a story is generating (heartbeat is slower and a lost connection is cleared right away).

## 1.1.3 (plugin 1.2.3)
- Theme and plugin author shown as Hassan El Ballary in Appearance → Themes and Plugins.

## 1.1.2 (plugin 1.2.2)
- Credit line in the wp-admin footer: made with love by Hassan El Ballary (the WordPress thank-you text is kept).

## 1.1.1 (plugin 1.2.1)
- Update-path test release: version bump only, no change in behaviour.
  Checks that a site on 1.1.0 is offered the update, installs it with one click and that the bundled
  Story Engine plugin is updated automatically (1.2.0 → 1.2.1). Stories, settings and ads are not touched.

## 1.1.0 (plugin 1.2.0)
- Automatic theme updates from GitHub (Dashboard → Updates) and automatic update of the bundled Story Engine plugin.
- Story Engine: Cloudflare Workers AI as a second provider, model fallback lists, paste-a-story improvements
  (automatic chapter titles, live split preview, prompt template for any chat AI), upgrade routine for safe data migrations.
