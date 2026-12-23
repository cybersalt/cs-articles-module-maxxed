# Changelog

All notable changes to **CS Articles Modules Maxxed** are documented here.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.6.0] - 2026-12-22

### 🔒 Security

- Security hardening of the Image source order setting, the Joomla-update notice and the plugin's log.

### 🚀 New

- **Skip works with any layout.** The plugin now leaves the articles out of the module's list before the layout gets it, instead of trimming the finished HTML. Template overrides that use `<div>`s, cards or their own markup work too.
- **Both settings are in the front-end module editor** (Joomla's "Edit module" button on the site). Before, saving a module there dropped its Skip and Image source order.

### 🔧 Improvements

- **New name:** the plugin is now called CS Articles Modules Maxxed (it was Cybersalt Articles Module Maxxed). Your settings, modules and updates carry on as before.
- **First image in the text** now skips pictures the page itself may not show: in HTML comments, and between a content plugin's opening and closing tags, such as `{accesslevel ...}` ... `{/accesslevel}`.
- **Support tab:** when the plugin is disabled, the tab shows your saved settings and says to enable the plugin before sending a message.
- The settings page works on sites with a Content Security Policy that needs a nonce.
- Ready for Joomla 7: no deprecated plugin constructor on Joomla 5.4 and later.

### 🐛 Fixed

- A stray `</div>` in an article's intro text no longer makes a module with Skip lose articles.
- A module with nothing left after skipping no longer leaves an empty column in the template.
- An image whose description contains `>` is found, and sizes in percent are no longer passed on as pixels.
- The Joomla-update notice can't be sent twice when two people open the administrator at the same moment.
- Installing from the command line (`php cli/joomla.php extension:install`) no longer fails when Debug System is on. The install message is shown only in the administrator.

## [1.5.1] - 2026-12-11

### 🔍 Security

- Security hardening of the Image source order setting.
- The plugin's log no longer records email addresses.

## [1.5.0] - 2026-12-11

### 🚀 New

- **Image source order for the Articles module** (`mod_articles`, Joomla 5.2+/6; [GitHub #1](https://github.com/cybersalt/cs-articles-module-maxxed/issues/1)). A new **Image source order** setting sits right under the module's own *Show Intro/Full Image* setting. Pick where each article's picture comes from and in what order, for example *first image in the text, then intro image, then full article image*, or *full article image, then intro image, then first image in the text*. The module uses the first image the article actually has; an article with none of the listed images shows no image. Nine orders are offered (all six orders of the three sources, intro/full in either order, and first image in the text only). "First image in the text" is the first picture in the article's intro text, then its full text; its alt text is kept (an `alt=""` picture stays decorative), its width and height are passed on, and `data:` images are skipped. The picture shows in the place the module already uses (intro or full image layout, with its float class), so template overrides built on the core layout keep working. Default: *Use the setting above only (no fallback)*, which is exactly the old behaviour. Hidden when *Show Intro/Full Image* is *No*. Works with grouping, Skip and module caching. Not added to Articles - Category or Articles - Latest, which show no article images.
- **File check on the plugin's settings page** (Basic tab). The plugin now ships a list of its own files with their sizes and SHA-256 hashes (`integrity.json`, from the Joomla-Brain integrity tools). If an install or update didn't finish, for example a file left at 0 bytes by server security software, the File check shows a red "Installation incomplete" alert naming the files; changed files get a yellow alert. When everything matches it says so in one green line.
- **Send a message to support from the plugin's Support tab.** Pick a type (bug report, feature request, question, idea, other), write a subject and message, and it goes to the saved Support email through the site's own mail settings, with your reply-to address. The tab lists the site details sent along (site, plugin, Joomla and PHP versions, which modules the plugin applies to, how many modules use Skip; no passwords or keys), plus links to the documentation, the changelog, GitHub issues and the support request form. If the site can't send mail, the full text is shown so you can copy it into your own email. Only users who may edit plugin settings can send, one message a minute. Free-version note: support is on a best-effort basis.

### 🔧 Improvements

- **"Apply to modules" is now a pick-from-a-list field with removable pills** (Joomla's fancy-select), instead of a column of checkboxes. Saved choices carry over. A site that never saved the plugin settings shows all three modules picked, as they really are. At least one module must stay picked; to turn the setting off everywhere, disable the plugin (before, clearing every box silently turned all three back on).
- **Joomla's Changelog button now works for this plugin.** The manifest (and the legacy GitHub `updates.xml`) carry a `<changelogurl>` pointing at the Joomla-format changelog XML that Cybersalt Release Manager serves, so the Changelog button on System → Manage → Extensions, and mySites.guru's release notes, show what changed.

### 🐛 Fixes

- **The settings-tab header subtitle no longer shows a raw language constant in the 16 translated languages.** Its two strings existed only in English; they are now in every language file.

### 🌐 Languages

- All new strings (File check, Support tab form, the "Apply to modules" hint, Image source order) are in all 17 languages. The 16 non-English ones are machine translations, like the rest of those files; native-speaker corrections are welcome.
- The plugin description (Extensions list and install screen) and the "Apply to modules" hint now mention the Image source order setting as well as Skip, in all 17 languages.

### 📦 Build

- **New `build.ps1`** builds the install zip with 7-Zip after writing `integrity.json`. A test build gets a date-time suffix; `-Release` gives the plain release name. It never overwrites an existing zip. The CI zip now also writes `integrity.json` and ships `LICENSE` + `NOTICE` like the release zip.
- **CI checks that every translation has every en-GB key.**
- **Joomla-Brain is now a git submodule** at `.joomla-brain/` (the shared Cybersalt standards and build tools). It is never part of the install package.

## [1.4.0] - 2026-10-20

### 🐛 Fixes

- **Grouped modules now skip correctly.** With *Grouping* turned on (by month, year, author, category or tag in the Articles module, or grouping in Articles - Category), the module renders one list per group. 1.3.x only trimmed a single list that held more than N items, so on grouped modules it usually trimmed nothing and showed the very articles it was meant to skip. The skip now counts articles across all groups in the order the module displays them, and a group left with no articles is removed together with its heading.
- **Skipping as many articles as exist (or more) no longer shows them all.** If a module had N or fewer articles to show, 1.3.x left the list untouched, so every article it should have skipped appeared. Now they are all skipped, and when nothing is left the module is not shown at all (Joomla hides a module with empty output).

### 🎨 Admin

- **The Skip field now sits directly under the module's own article count** ("Articles to Display" in Articles and Articles - Latest, "Count" on the Filtering Options tab of Articles - Category). It used to be added at the end of the Module tab.
- **Plugin name follows Joomla's plugin naming convention:** *System - Cybersalt Articles Module Maxxed* (was *Cybersalt - System - Articles Module Maxxed*). The type word stays translated in each language.
- **"Apply to modules" label corrected:** the unified Articles module (`mod_articles`) ships with Joomla 5.2 and later, not only Joomla 6.
- **The "Email Super Users when Joomla is updated" switch shows its state correctly.** Its Yes/No options were in the wrong order for Joomla's switcher, so "Yes" was drawn in the grey "off" style.

### 🔧 Other

- **The Support URL setting is now used.** It appears after the support email in the one-time "Joomla was updated" email. Its default is now the Cybersalt support request form.

### 📦 Compatibility

- Joomla 5.0+ and Joomla 6.0+ native (the Articles module needs Joomla 5.2+).
- PHP 8.1+.

## [1.3.1] - 2026-06-17

### 🔁 Update server

- **Update polling switched from GitHub raw to Cybersalt Release Manager.** The plugin's `<updateservers>` URL in the manifest now points at `https://www.cybersalt.com/index.php?option=com_csreleasemanager&task=api.updatexml&format=raw&element=csarticlesmodulemaxxed` instead of the previous `https://raw.githubusercontent.com/cybersalt/cs-articles-module-maxxed/main/updates.xml`. Release Manager handles version metadata and serves the ZIP via its `api.userdownload` task. Existing v1.1.x – v1.3.0 installs will keep polling the old GitHub raw URL until they upgrade once more; that final hop installs v1.3.1 and from then on they poll Release Manager. The legacy `updates.xml` on GitHub raw is preserved so the cutover is gradual rather than a hard cliff.

### 📦 Compatibility

- Joomla 5.0+ and Joomla 6.0+ native.
- PHP 8.1+.

## [1.3.0] - 2026-06-17

### 🎨 Brand polish

- **Dark-mode white disc behind the logo on every branded surface.** The cobalt+orange artwork loses contrast against Atum's dark slate-800 background. Every Cybersalt-branded surface in this plugin (install card header, Basic-tab page-info-logo injection, Support-tab brand header) now wraps the logo in a white circular disc in dark mode — same pattern the cs-siteground-cache header uses. Light mode unchanged.
- **Branded headers on both plugin-settings tabs.** A new custom form field type, `BrandheaderField`, ships two render variants:
  - **`variant="page-info-logo"`** (on the Basic tab) emits no visible row and instead injects a tiny inline JS snippet that prepends the 44px extension logo to Joomla's existing plugin-name `<h2>` heading at the top of the tab. The logo ends up to the left of "Cybersalt - System - Articles Module Maxxed" without duplicating the title. Idempotent (uses a `data-cs-logo-injected` flag) and scoped to `.col-lg-9 > h2` so it can't match an unrelated heading.
  - **default** (on the Support tab) renders a full brand-header card: 48px logo + plugin name + "Support contact information" subtitle. Title uses Joomla's default body text colour so it sits natively against Atum's light or dark surface; only the card background and the muted subtitle swap on dark mode.
- **Logo wired into the install package.** The cs-articles-module-maxxed brand logo (Tabler "news" newspaper in cobalt + orange "maxxed" lightning bolt) now installs to `media/plg_system_csarticlesmodulemaxxed/` via a manifest `<media>` block. Same logo appears in the README header.
- **Post-install card rebuilt to the locked-in Cybersalt brand spec** (Joomla-Brain `JOOMLA-EXTENSION-WISHLIST.md` v2026-05-06):
  - Extension logo at 56px next to the title in the header
  - Plain-English description paragraph below the title (mirrors the plugin manager listing description)
  - Action buttons in Cybersalt orange (`#dc6b1a`) so the eye knows where to click
  - CSS-variable theme switching: white header + cobalt title in light Atum; slate header + brand orange title in dark Atum (both `data-bs-theme="dark"` and `data-color-scheme="dark"` selectors)
  - Footer line with vendor link + bug-report link
  - All CSS scoped to `.cs-install-card` to avoid leaking into the rest of the admin frame

### 📦 Compatibility

- Joomla 5.0+ and Joomla 6.0+ native.
- PHP 8.1+.

## [1.2.1] - 2026-06-17

### 🐞 Fix — Regular Labs Advanced Module Manager compatibility

- **Skip field now appears under AMM.** Regular Labs Advanced Module Manager (AMM) entirely replaces Joomla's core `com_modules` with `com_advancedmodules` — its module edit form is named `com_advancedmodules.module` rather than `com_modules.module`. The plugin's `onContentPrepareForm` handler was doing a strict equality match on `com_modules.module`, so the Skip field never appeared on sites using AMM. The check is now `str_ends_with($formName, '.module')`, which accepts both Joomla core's and AMM's module edit forms. The existing `isTargetEnabled()` whitelist still confines injection to the three supported articles modules, so the looser form-name match doesn't open the field up to other unrelated forms.

### 📦 Compatibility

- Joomla 5.0+ and Joomla 6.0+ native.
- Compatible with Regular Labs Advanced Module Manager (any version that fires `onContentPrepareForm` from the module edit form).
- PHP 8.1+.

## [1.2.0] - 2026-06-17

### 🐞 Fix — Joomla 6 compatibility

- **Skip field now appears on the article module edit form on Joomla 6.** The plugin's `onContentPrepareForm`, `onAfterModuleList`, and `onAfterRenderModule` handlers were reading event arguments via the legacy generic-event API (`$event->getArguments()['subject']` etc.). On Joomla 6 the dispatcher delivers these as concrete typed events (`PrepareFormEvent`, `AfterModuleListEvent`, `AfterRenderModuleEvent`), and reaching into the underlying arguments array was unreliable. Handlers now use the typed-event getter methods (`getForm()`, `getData()`, `getModules()`, `getModule()`) with a generic-event fallback for any rare legacy caller.
- **`$autoloadLanguage = true`.** Joomla only auto-loads a plugin's `.sys.ini` globally; the `.ini` only loaded inside the plugin's own settings page on J5 and not at all reliably on J6. With this flag set, the plugin's `.ini` is loaded automatically every time the plugin's events fire, so the Skip field's label and description render correctly on the module edit form on both J5 and J6.
- **Defensive try/catch around all three module-form/render handlers.** A throwable in the plugin can no longer break the module edit form or a frontend page render — failures are logged to `plg_system_csarticlesmodulemaxxed` and the handler bails out silently.

### 📦 Compatibility

- Joomla 5.0+ and Joomla 6.0+ native — confirmed against the typed-event API in both versions.
- PHP 8.1+.

## [1.1.1] - 2026-05-06

### 🔐 Security / Hardening

- **Defence-in-depth on the params writer.** If `#__extensions.params` is ever non-empty but contains invalid JSON (only possible via direct DB tampering — Joomla itself never produces this state), `writeLastSeenJoomlaVersion()` now logs a warning and bails out instead of overwriting the corrupted-but-real settings blob with a minimal `{"last_seen_joomla":"..."}` object. Empty params row → still safely treated as `[]` and written as before. Identified as INFO-2 in the v1.1.0 pre-announcement security review.

## [1.1.0] - 2026-05-06

### 🚀 New

- **Joomla-version-change watch** — when Joomla itself is upgraded on the site, the plugin sends a one-time email to every active Super User reminding them to verify the plugin still works on the new Joomla version. The email includes what to check, where to grab a newer plugin version (GitHub releases), how to file an issue (GitHub issues), and how to contact the configured support address. Steady-state cost is one in-memory string compare per admin request; DB+email work runs only on the rare moment Joomla actually changes versions.
- **Notify opt-out** — *Email Super Users when Joomla is updated* toggle in the plugin's basic settings (default Yes).
- **17-language coverage** — translations now ship for the full Cybersalt-target language list: en-GB (native), nl-NL, de-DE, es-ES, fr-FR, it-IT, pt-BR, ru-RU, pl-PL, ja-JP, zh-CN, tr-TR, el-GR, cs-CZ, sv-SE, **nb-NO** (new), **nn-NO** (new). Non-English files are AI-translated with native-speaker review welcome via PR.

### 🌍 Norwegian

- Added Norwegian Bokmål (nb-NO) and Nynorsk (nn-NO) — partly a Cybersalt-customer language, partly a tribute to **Bjørn Ove Bremnes**, the Norwegian whose original "wouldn't it be nice if Joomla's articles module had this" wish became this plugin.

### 🔧 Improvements

- Provider now wires `DatabaseInterface` into the plugin so the new version-watch can query Super Users without going through `Factory::getDbo()`.

### 📦 Compatibility

- Joomla 5.0+ and Joomla 6.0+ native (no Backward-Compat plugin required).
- PHP 8.1+.

### 🙌 Credits

- **Bjørn Ove Bremnes** — for wishing an articles offset was a feature in Joomla's core articles module. This plugin (and the Norwegian translations in this release) is that wish, productionised.
- **The Basic Joomla Tutorials channel family** — for hosting and helping vibe-code this during a live stream.
- **Tim Davis ([Cybersalt](https://cybersalt.com))** — author / maintainer.

## [1.0.0] - 2026-05-06

### 🚀 New

- Initial release.
- System plugin that adds a **Skip first N articles** setting to Joomla 6's unified `mod_articles` plus the legacy `mod_articles_category` and `mod_articles_latest` modules.
- Per-module-type opt-out in the plugin's own settings (*Apply to modules* checkbox group).
- Count-bump on `onAfterModuleList` so the SQL fetches enough rows.
- DOMDocument-based render-strip on `onAfterRenderModule` so the first N items are removed from the visible output, scoped by the `mod-list` / `mod-articles-items` class selector so it never strips a list inside an article's introtext.
- Postflight install card pointing the user to the plugin settings + modules manager.
- Auto-enable on first install.
- Configurable Support contact (email / URL / label) for "contact support" messages.
- Update server broadcast — Joomla's Update Manager will detect new versions automatically.
- 15-language coverage: en-GB translated; nl-NL, de-DE, es-ES, fr-FR, it-IT, pt-BR, ru-RU, pl-PL, ja-JP, zh-CN, tr-TR, el-GR, cs-CZ, sv-SE shipped as `TRANSLATION PENDING` stubs (PRs welcome).
- GitHub Actions CI: PHP lint (8.1 + 8.3), manifest XML validation, language-file UTF-8/no-BOM check, zip-build smoke-test on every push.

### 🔐 Security

- Pre-publish security review passed with zero HIGH / zero MEDIUM findings.
- One LOW (HTML markup in install-card language strings, theoretical XSS neutered by `htmlspecialchars` but cosmetically broken) fixed before tagging.

### 📦 Compatibility

- Joomla 5.0+ and Joomla 6.0+ native (no `Behaviour - Backward Compatibility` plugin required).
- PHP 8.1+.
