# Changelog

## AdminThemeBridge 1.10.0: the Save button at the top or at the bottom (2026-12-08)

Owner's request: a module setting to place the floating Save button (1.7.0) at the top of the page, as now, or at the bottom.

- **Setting**: Features > Save button position (`savePosition`): Top (default, unchanged) or Bottom.
- **Bottom**: the row of form buttons (Save and its menu, Publish, Save unpublished, Add New on the lists, the `content-head-buttons` slot) comes after the page body, sticky 8px above the bottom of the window while the form is longer than the window, and at its own place below the form once the page is scrolled to the end. `<body>` gets the class `pw-save-bottom`. Same buttons, ids and classes, same clicks: only the place changes. Modal windows keep their buttons in the dialog footer.
- **Menus open upwards** at the bottom: the native menu (its inline `top: 100%` from InputfieldSubmitDropdown is overridden); upstream's jQuery UI menus flip by themselves when there is no room below.
- **Notices** that float while the page is scrolled sit just below the masthead with the row at the bottom (below the row with it at the top, as before). **TinyMCE's sticky toolbar** stops below the masthead alone (`scripts/main.js` leaves the row out of `toolbar_sticky_offset`).
- **Where the rules live**: the three rules for the bottom are printed in the head (`<style data-pw-keep data-pw-save>`, `saveBottomCss()`, with the nonce) only where the setting is Bottom, not in theme.css: theme.css had 13 B of its gzip budget left, and sites with the default pay nothing. A copy of `_head.php` in `/site/templates/AdminThemeBridge/` needs the new line to print them.
- **Features fieldset** (owner's request): its twelve settings take a quarter of the width each (`columnWidth` 25, was 50), four to a row.
- **Surface**: the setting `savePosition` (settings 24 to 25). A minor release under ADR 0024; extension contract stays 1.0.
- Trimmed to stay in budget: `Array.prototype.slice.call(...)` is `Array.from(...)` and `Array.prototype.forEach.call(list, ...)` is `list.forEach(...)` on NodeLists in `main.js`, `page-save.js`, `drawers.js`, `list-filter.js` and `setup.js` (every supported browser has both).
- Budgets: theme.css 18419 of 18432 B gzip (unchanged), classic scripts 49106 of 49152 B (49144 before). No budget raised.
- Checks: smoke lines for the setting, its rules and the TinyMCE offset. On a static fixture (built theme.css, the printed rules, a 30-field form, Chromium 1280x800): Top is unchanged; with Bottom the row is 8px above the window's bottom at the top of the page and mid-page, the open menu sits above it, and at the end of the page the row is 20px below the form. Not run in the sandbox.

## AdminThemeBridge 1.9.4: white button text on Vibrant and Green (2026-12-08)

Owner's request: the Vibrant (cyan `#00BED7`) and Green (`#0aad77`) presets now take white text on buttons and other primary surfaces, like every other preset. Before, these two took near-black text (audit C21: white on them is 2.3 and 2.9 to 1).

- **Change**: the preset rule `[data-pw-variant="vibrant"], [data-pw-variant="green"] { --primary-foreground: #0a0a0a; }` is removed, so both fall back to the theme's `--primary-foreground: #fff`. Custom colours are unchanged: a very light custom colour (white under 2:1) still gets near-black text.
- Trims theme.css to 18419 of 18432 B gzip. Checks: a11y-check 7b now expects white text on Vibrant; not run in the sandbox.

## AdminThemeBridge 1.9.3: a TinyMCE toolbar no longer sticks to the left edge (2026-12-07)

Forum report (1.9.2, TinyMCE 6.8.2 with the sticky toolbar on, Chrome): on a multi-language TinyMCE field, scroll until its toolbar pins under the masthead, then open another language tab. The toolbar of the editor just shown is a thin strip at the left edge of the window (`position: fixed; left: 0; top: 109px; width: 0`) until the window is resized or the page scrolled back up. The same with any editor created hidden and shown after a scroll (a repeater item opened later).

- **Cause**: 1.7.0 gives TinyMCE a `toolbar_sticky_offset` (masthead plus the floating Save row). TinyMCE docks every editor's header on each scroll, hidden ones too, when its top is above the offset line. A hidden header measures 0x0 at the top of the viewport, so with an offset above 0 it is always above the line and gets pinned with left 0 and width 0, and TinyMCE only lets go of it once the page is scrolled back above the point where it was pinned. Without an offset (AdminThemeUikit) a hidden header is exactly on the line and is never pinned. Checked in TinyMCE 6.8.2's `themes/silver/theme.js` (Docking).
- **Fix**: a hidden editor (its container has no `offsetParent`) reads an offset of 0, through a wrapper on its `editor.options.get` set up by `InputfieldTinyMCE.onSetup`. It is never pinned while hidden; once shown it pins at the right place and width on the next scroll, below the masthead as before. An editor pinned while visible and then hidden comes back as before.
- **Not taken, the poster's suggestion to recompute on show** (a window resize, or a reset when a tab, a language tab or a repeater item opens): it repairs the state after the fact and needs a hook for every way a field can appear (language tabs, WireTabs, repeaters, collapsed fields, third-party modules); a window resize also runs every resize handler of the page.
- Trimmed to stay in budget: the `MutationObserver` and `ResizeObserver` feature checks in `scripts/main.js` (every supported browser has both). Budgets: `scripts/main.js` 13098 of 13312 B gzip, classic scripts 49144 of 49152 B. No budget raised.
- Checks: a smoke line. On a static fixture (TinyMCE 6.8.2, a 109 px fixed masthead, one visible and one hidden editor, the built `scripts/main.js`): before, the shown editor's header is `position: fixed; left: 0px; top: 109px; width: 0px` as reported; after, it stays in the editor and pins at its own left and width (202 px, 1036 px) on the next scroll. Not run in the sandbox.

## AdminThemeBridge 1.9.2: the Save menu opens over a notice (2026-11-27)

Owner's report: the menu of the floating Save button (Submit with its arrow) opened under the green notice that a save leaves below the row, and on the Bridge Customizer's settings under its preview panel (a fixed panel at z-index 59). The menu must stay above the page content whatever a module positions there.

- **Cause**: the floating Save row (1.7.0) is sticky with `z-index: 50`, which makes it a stacking context, so the menu inside it (`--pw-z-dropdown` 120) could not rise above the row; the notices sit at `--pw-z-notices` 60. The notice that floats below the row after a save in place (`#notices.pw-notices-fixed`) was drawn over the open menu.
- **Fix, notices**: the row stacks at 70, above the notices and still under the popups (80) and the masthead (90). The notices never cover the row by design (the floating notice is placed below it).
- **Fix, content of any module**: while the row's menu is open, `#pw-content-body` gets `isolation: isolate`, so every fixed or absolute element inside it (the Customizer preview, or anything at z-index 9999) stacks inside the page body and stays under the row and its menu. Only while the menu is open: a full-screen editor in the body (TinyMCE, CKEditor maximise) still covers the masthead the rest of the time. Elements a module appends to `<body>` itself are outside the page body and keep their own level (dialogs, pickers).
- Trimmed to stay in budget: the `100vh` fallbacks before `100dvh` in the floating notices, the full-screen dialog on phones and the drawers (every browser with `:has()` has `dvh`).
- Budgets: theme.css 18429 of 18432 B gzip. No budget raised.
- Checks: a smoke line for both rules. On a static fixture (row, open menu, floating notice, the Customizer's preview panel, an absolute element at z-index 9999 in the body) the menu is on top of all three; before, the notice, the panel (1.9.0) and the z-index 9999 element covered it; with the menu closed the body is not isolated.

## AdminThemeBridge 1.9.1: language tabs and repeater headers follow the error tint (2026-11-27)

Owner's report: in a field with an error (a required Title in a repeater item), the field turns pink but its selected language tab stayed white.

- **Language tab**: the active tab now takes the background of the field it sits in, through a private custom property `--pw-field-bg` (the card or the error tint). Light and dark.
- **File rows** (and the language tabs of their descriptions) have no background of their own any more, so a file field in error shows its tint under them instead of white strips (same look on a normal card).
- **Same sweep, error tint bleeding into the gutter**: the error rule set the `background` shorthand, which reset the card's `background-clip`, so every error card had a 10px tinted halo outside its outline (most visible in dark). It sets `background-color` now.
- **Same sweep, repeater item marked for deletion**: the header gets `ui-state-error` when an item is marked for deletion or its trash is hovered (as upstream), but the item header rule outranked it, so nothing showed except the strikethrough. The header now turns to the error tint with red text.
- Trimmed: the empty language tab rule matches `langTabEmpty` alone (core adds it beside `pw-empty`), the active tab rule drops `.langTabs > ul li.uk-active` (the configured `ul.pw-lang-tabs` covers it).
- Budgets: theme.css 18427 of 18432 B gzip, fields.css 5925 of 6144. No budget raised.
- Checks: a smoke line for the four rules; the empty-tab smoke regex follows the single class. Checked on a static fixture (error field, nested error fields, repeater with an item marked for deletion, file field in error) in light and dark.

## AdminThemeBridge 1.9.0: open page tree branches follow changes made in other tabs (2026-11-26)

Owner's request: when a branch of the page tree is open in tab A and tab B adds, deletes or renames pages in it, tab A's tree should update that branch by itself.

- **When**: on the return to the tab (`pw-tab-focus`, as the 1.6.0 change warnings), on the tree screen and a page's Children tab. Each open branch asks for its children again (the tree's own JSON, so the same access rules) and is drawn again only when the answer differs from what it shows: a page added, trashed, deleted, moved in or out, renamed, retitled, hidden or published elsewhere, by anyone, also by API scripts (no change log involved).
- **In place, nothing closes**: open rows that are still there keep their open branches below them (the same elements, not fetched again), the pagination page stays, the focused row keeps the focus, the remembered open branches (cookie) drop rows that went away. Nothing is drawn again when nothing changed.
- **Waits** while rows are dragged or selected or an Extras menu is open; a branch grown by More is left as it is. The tree drawer keeps its own refresh (it builds itself again on focus, 0.25.0).
- Footer: the "colours from AdminThemeBoss" note is gone (owner's request); the footer reads "based on ProcessWire 3.0.x". The `coloursFrom` shell label stays for site copies of `_footer.php` (the 1.x contract removes no keys).
- Also: the live search's two properties move from its trait to the module file (smoke AR1 passes again; failing since 1.8.0).
- Budgets: pagelist chunk 6331 of 8192 B gzip; no classic script or stylesheet changed.
- Checks: pagetree-check L (a focus with nothing changed draws nothing again; a title changed in a second tab shows on the return, the branch still open and paginated, the focus kept).

## AdminThemeBridge 1.8.2: a click on the "Choose file" label opens the file chooser (2026-11-25)

Owner's report: on a file field, clicking the text of the "Choose file" button did nothing; only part of the button around it reacted.

- **Cause**: the transparent file input over the button had `font-size: 100px` from Bridge and `margin: .25em 0` from the core's InputfieldFile.css, so it sat 25px below the button; the button clips it, and only its bottom few pixels were left to click. Every InputfieldFile field (native and legacy, every browser); image fields have no such margin and were fine.
- **Fix**: the input gets `margin: 0`, and the 100px font is gone (the input covers the button with `inset: 0` anyway). Covers the Customizer's slot and import pickers too, which use the same button. CSS only; theme.css 18384 of 18432 B gzip, smaller than before.
- Checks: image-file-check A and Q click the label of every visible "Choose file" on the native and legacy editors and expect the file chooser (fails on 1.8.1 for the file fields); a smoke line for the rule.

## AdminThemeBridge 1.8.1: the floating Save no longer pushes the page down in Firefox (2026-11-25)

Owner's report (paraavis): on the page editor, hovering an image thumbnail made the whole images field disappear, leaving a large empty space above. Firefox only.

- **Cause** (1.7.0): the floating head row was `float: right` and `position: sticky`, and the content body cleared it. Once the page was scrolled, Firefox laid the float out at its stuck place whenever something reflowed (the thumbnail's tooltip on hover is one), so the body cleared a float thousands of pixels down and everything moved by about the scroll distance.
- **Fix**: on screens with the floating row, `#content` is a wrapping flex box instead: breadcrumbs on their own line, the title beside the button row (the title wraps beside it as before), the body below. The row is no longer a float. CSS only; same look at the top of the page.
- Budgets: theme.css 18398 of 18432 B gzip. No budget raised.
- Checks: page-edit-check M0 (scrolled down on the field zoo page, reflows leave the body where it was; fails on 1.8.0 in Firefox); the smoke line for the row's rules follows the new ones.

## AdminThemeBridge 1.8.0: the live search looks in every text field, in every language (2026-11-25)

Owner's request: the masthead search should find a page by any text field, in any language, but not by textareas; each result names the field that matched, after the template.

- **What it searches**: every field whose type is Text or one of its kinds: Page Title, Email, URL, their multi-language versions and third-party types that extend `FieldtypeText`. Every language column of a multi-language field (`data`, `data<id>`) counts, whatever the user's language. `FieldtypeTextarea` and its kinds (Textarea (Multi-language), CKEditor and TinyMCE fields) stay out. This replaces the ProcessPageSearch setting "fields to search" for the live search; the `type:` prefixes, `field=value` searches and the full search page are as before.
- **The hint**: after the template name, the label of the first field that has the text (in the template's context, in the user's language), with the language in brackets when the match is in another one: `basic-page · Subtitle (Deutsch)`. No script change: it is the `template_label` the masthead already shows.
- **Access**: PageFinder checks page access as for any search (unpublished pages, trash for superusers only, users and repeater items left out, BridgeAdminAccessControl's `findReady` limits). A field with access control counts only on the templates where the user may view it, so its content cannot reveal a page.
- **Speed on big sites**: one join on a derived table, a `UNION` of one `SELECT` per field table with the search on every language column, instead of upstream's `title|subtitle|...` selector, which joins each table once per language and would reach MySQL's 61-table join limit. Matching is LIKE (`%=` for one word, all words for `~=`), as Email and URL columns have no fulltext index. The hint costs no query: the found pages are in memory.
- **How**: hooks on `ProcessPageSearchLive::getDefaultPageSearchFields` (PW 3.0.242+; older cores keep upstream's fields), `PageFinder::getQueryUnknownField` (the field name `bridge_search_text`, `AdminThemeBridge::searchField`) and `ProcessPageSearchLive::execute`, bound on ProcessPageSearch requests only (`lib/AdminThemeBridgeSearch.php`).
- Smoke lines: title searched and no textarea; the search field finds a page by its title; the hint names a field; an unknown value finds nothing.
- Budgets: no script or stylesheet changed (classic scripts 49137 of 49152 B gzip).

## AdminThemeBridge 1.7.0: one Save button, floating below the masthead (2026-11-25)

Owner's request: every edit screen showed Save twice, at the top and at the bottom of the form. The bottom one is gone and the top one stays in view while the page scrolls.

- **One set of form buttons**: outside modal windows, the head copies (Save and its menu, Publish, Save unpublished, Add New on the lists) are the only ones shown; the form's own buttons stay in the form, hidden, and the copies click them as before, so in-place saves, Shift+click (classic save), the wait for uploads, the menus and Ctrl+click on menu links work as they did. An `.InputfieldSubmit` row that held only those buttons is hidden with them. Modal windows keep their buttons (the dialog shows them in its footer).
- **Floating, not fixed**: the button row is `position: sticky`, 8px below the masthead, on the page's colour so text does not show between the buttons. Sticky keeps the row in its place at the top of the page (the title wraps beside it as before) and floats it only once the page scrolls; `position: fixed` would take it out of the flow (a long title runs under it), would need its right edge worked out against the centred, width-limited container, and on a phone would cover a strip of content from the start. To make sticky span the whole page, `#pw-content-head` is `display: contents` on those screens; the content body clears the row and keeps the head's 20px. CSS only, no script.
- **Phones**: the row is full width under the masthead, as it was at the top of the page.
- **Notices** that arrive while the page is scrolled (fixed below the masthead) now sit below the floating row, so they never cover Save.
- **TinyMCE's sticky toolbar** (stickybars) stops below the masthead and the floating row (`toolbar_sticky_offset`); before, its top part (the menu bar) hid under the masthead.
- **Delete tab** of the page editor: the floating Save stays, as AdminThemeUikit's head copy did; upstream's hiding of the other button rows finds none to hide.
- **For module authors** (`docs/contract.md`): the original buttons are `display: none`; a script that looks for a visible original (`:visible`, `offsetParent`) finds none and should look for its `<id>_copy`. The `content-head-buttons` slot floats with the row (`docs/extensions.md`).
- Trimmed: the field creator's dialog hid a head copy that modal windows never get (`scripts/setup.js`).
- Budgets: theme.css 18309 of 18432 B gzip, classic scripts 49137 of 49152 B. No budget raised.
- Checks: smoke lines for the rules and the TinyMCE offset; page-edit-check H0 (form row hidden, the copy floats below the masthead and takes the click at the end of the page); the browser checks click the head Save, as a user does.

## AdminThemeBridge 1.6.0: a warning on return to a tab when something changed elsewhere (2026-11-24)

Owner's request: when a user comes back to an admin tab, check whether changes made in other tabs, browsers or on other machines affect the open screen (the page's template changed, a file field's allowed types changed), and show what changed in a dialog. `docs/changes.md` explains.

- **Where it warns**: the page editor (users, roles and permissions too) when its template, a field on it (also as an override on this template), the template's field list, or the page itself changed, at any depth of repeater and FieldsetPage items; Add New when the chosen or the parent's template changed; the field and template editors when that field or template changed. The page tree, lists and module settings show nothing.
- **The dialog** (`<dialog class="pw-changes">`, `role="alertdialog"`): per changed object what, who ("you, in another tab" for the same user elsewhere) and when, the settings before and after, and what it means here when known (upload types no longer allowed; unsaved fields another save may overwrite). Reload page asks first over unsaved changes; Keep editing leaves the changes in a banner under the headline. Saves made in the same tab never warn.
- **When**: on `pw-tab-focus` only (a return to the tab), one GET of the screen's URL with `bridgeChanges=1` and the screen's snapshot (`script#pw-deps`); no timer.
- **The change log**: the table `bridge_changes` (made on install, or when missing after a plain-copy upgrade; dropped on uninstall), written by hooks on the core's field, template, fieldgroup, field-context and admin page saves, bound on every admin request whichever admin theme the saving user has. Page saves are logged for admin requests only; each saving tab sends its id (`_bridge_tab`, and `X-Bridge-Tab` on the XMLHttpRequest and fetch() POSTs to the admin: uploads, moves between file fields; in a modal frame every admin POST form, such as the image editor's save as copy). Rows go after 30 days, at most once an hour.
- **Who sees what**: the server re-checks access (the page still editable, else only "You can no longer save this page"; `field-admin` / `template-admin` for those editors). Users without the admin permission see the values of labels, descriptions, extensions, max files, required, column width, collapsed and the inputfield type; code-like settings by name only; the rest as a count.
- **Settings**: Features > Warn about changes made elsewhere (`changesWarn`, on) and Days the change log keeps (`changesDays`, 30). Off: no hook writes, no snapshot is printed, no chunk loads; the table stays.
- **Not covered**: saves outside the admin (API scripts, migrations, cron, the command line) change fields and templates without a warning; a page saved that way still shows as saved by someone else, without details.
- **Surface**: the hook `changeDeps()` (hooks 21 to 22), so a module can add ids a screen depends on, and the settings `changesWarn` and `changesDays` (settings 22 to 24). A minor release under ADR 0024; extension contract stays 1.0.
- **Runtime**: the chunk `util/changes.ts` (3513 B gzip, budget 8192), loaded only on screens that print a snapshot. Budgets: runtime.js + index chunk 15724 of 15872 B gzip; theme.css 18181 of 18432 B (the dialog and banner); fields.css 5925 of 6144 B and the classic scripts 49090 of 49152 B, unchanged. No budget raised. `chunks.json` lists the 1.6.0 set and keeps 1.5.1's as the release before.
- **Page tree**: Ctrl+click (Cmd+click) on a tree title selects the row again, as before 1.5.0; a middle click still opens the page's editor in a new tab (owner's request).
- Checks: smoke lines for the table, the hooks and diffs, the snapshot on the nesting fixture, the endpoint's permission and detail filters, the same-tab skip and the settings.

## AdminThemeBridge 1.5.1: the new-tab listener moves out of main.js (2026-11-24)

Owner's request: keep `scripts/main.js` within its size budget rather than raising it. 1.5.0's listener had pushed `scripts/main.js` to 13945 B gzip (budget 13312) and the classic scripts to 50007 B (budget 49152).

- **The listener is a runtime chunk now** (`runtime/src/util/new-tab.ts`, 1269 B gzip), loaded by the runtime entry on every admin page, as the risk warnings are. `scripts/main.js` keeps only `ProcessWireAdminTheme.newTab` with `add()`, so a kind of element added before the runtime loads still counts; `newTab.open()` arrives with the chunk. Behaviour is unchanged.
- Budgets: `scripts/main.js` 13028 B gzip (budget 13312), classic scripts 49090 B (budget 49152), `runtime.js` with its entry chunk 15690 B (budget 15872). No budget raised.
- `tools/new-tab-unit.js` loads the chunk next to `scripts/main.js`.

## AdminThemeBridge 1.5.0: Ctrl+click and middle click open admin buttons in a new tab (2026-11-24)

Owner's request: Ctrl+click on every link-like element in the admin should open it in a new tab; it did not on the module list's Settings, Install and Delete, which are buttons.

- **One listener for the whole admin** (`scripts/main.js`, `ProcessWireAdminTheme.newTab`), on window in the capture phase, so it runs before the theme's and core's own handlers, with or without the legacy stack. Ctrl (Cmd on a Mac) with the main button, or the middle button; Shift and Alt are left alone (Shift+click on Save keeps meaning the classic save).
- **Covered:** the module list's Settings (its settings page, `collapse_info=1` as a plain click); Install and Delete, which post in a new tab (`formtarget`) after the theme's confirm, while this tab stays as it was; a button inside a link (core's `InputfieldButton` with `href`, such as Add New, and its head copy); links that open a dialog (`.pw-modal`, `.pw-panel`, asmSelect edit links, PageTable rows), which open their page without `modal=`; a page title in the tree and a Lister row title, which open the page's editor (a plain click still opens the row). Items of a copied head-button menu keep the key.
- **For modules:** `data-pw-href` makes any element a link; `ProcessWireAdminTheme.newTab.add(selector, fn)` adds a kind of element; `ProcessWireAdminTheme.newTab.open(url)` opens a tab as a Ctrl+click on a link would. Additions only, so a minor release (ADR 0024); the extension contract stays 1.0.
- Check: `tools/new-tab-check.js` (in `tools/ci.sh`): every case with the key and with the middle button, posts stopped before the server, a plain click on Settings still in the same tab.

## AdminThemeBridge 1.4.0: a very light custom colour gets near-black text (2026-11-24)

A Bridge user's critique of the colour settings: free colour choice can leave text that cannot be read. The first part of the answer is in the theme; the rest (presets, key colours, contrast warnings) is Bridge Customizer's.

- **Text on a custom primary colour** (the theme's "Custom colour", a user's own colour from the user menu, an extension's `primaryColor` through `appearance()`): white, unless the colour is very light: when white's WCAG 2 contrast ratio against it is under 2 to 1, near-black (`#0a0a0a`). Before 1.4.0 it was always white, so a pale yellow such as `#ffd400` got white text (1.43 to 1). Mid-tones keep white even where near-black would measure higher (the owner's choice, for a consistent look): Bridge Customizer's seven preset colours all get white (Gold `#ff8f00` lowest, 2.29 to 1). The theme prints `--primary-foreground` beside `--pw-primary` on `<html style>`, and the user menu's live pick sets and removes it the same way. `docs/contract.md` 4.0 says so.
- **Which sites change**: only those with a very light custom colour (white under 2 to 1 on it, such as `#ffd400`, 1.43 to 1). Their buttons, checked switches, selections and other text on the primary colour turn near-black. The six presets keep their text colours in both schemes (near-black on `vibrant` and `green`, white on the others); with a preset the `<html>` attributes are as in 1.3.0.
- **Surface unchanged**: no token, hook, read or setting added; `--primary-foreground` and `--pw-on-primary` were already public. Extension contract stays 1.0.
- **Runtime**: the colours chunk grows from 1494 to 1831 B raw (748 to 924 B gzip, budget 8192 B). Its new name renames the index chunk and the chunks that import it (contents equal apart from chunk names), so `runtime.js` and `manifest.php` change by that name; `chunks.json` lists the 1.4.0 set and keeps 1.3.0's as the release before. Budgets: runtime.js + index chunk 15667 of 15872 B gzip (15659 in 1.3.0); theme.css 17997 of 18432 B and fields.css 5925 of 6144 B, both byte-identical to 1.3.0; classic scripts 49004 of 49152 B, unchanged from 1.3.0.
- Checks: smoke lines for the rule (`#171717`, the seven colours of the critique, the Customizer's seven presets, `#e83561` and `#00bed7` (2.25 to 1) get white; `#ffd400` and `#ffffff` get near-black; a non-colour gets white) and for the `<html>` attributes with a custom colour and with a preset; `tools/a11y-check.js` section 7b picks `#ffd400`, `#008fff` and `vibrant` in the user menu and reads the primary button's text colour. Section 7's count of the picker's controls is eight (it said seven since 1.1.0 added `red`).

## AdminThemeBridge 1.3.0: a live filter on the Modules, Fields and Templates lists (2026-11-20)

Owner's request: a text field that filters the Modules list while typing, without a reload, with a cross that clears it; then the same on the Fields and Templates lists, right of their Filters box's label, sharing the code.

- **Where**: on the Modules page beside each section select (`select.modules_section_select`: the Site, Core, Configurable and Install tabs); on the Fields and Templates lists in the header of the Filters box, right of its label (a click or a key in the field does not open or close the box).
- **Only on lists of ten or more**: a list gets the field only when it shows at least ten rows (`AdminThemeBridge::listFilterMinRows`), counted per list in the browser, so a Modules tab or a Fields list narrowed by its Filters to fewer rows has none. The script is not printed at all when the site has fewer than ten modules, fields or templates for that screen; its few CSS rules stay in theme.css.
- **What it matches**: modules by name, title and class; fields and templates by name and label. From three characters typed, a row stays when it contains the text, in any case; the other rows are hidden, and so is a section or tag box left without one. Fewer than three characters show everything. Typing reacts to each keystroke (the `input` event); Enter submits nothing.
- **The cross** beside the field shows from three characters; a click on it, or Escape in the field, empties the field and shows every row again.
- **While it filters** a list shows all its sections and tag boxes, also those the section select or a collapsed tag box hides; the select and the collapsed state apply again once the field is cleared. The Modules tabs' fields share their text, so a filter follows to another tab. When nothing matches, a line says so ("No modules match", "No fields match", "No templates match").
- **One script, `scripts/list-filter.js`**: one engine (field, cross, matching, hiding, the empty line) and a small adapter per list (where its field goes, its rows, its groups, the text a row matches on); another list is one more adapter. Printed on the three list screens in every mode, legacy stack included (`processAddonScripts()`, not on edit, add or tag screens). It hides by class, never by `style.display`, which the section select owns. Its words are seven runtime labels, translatable in the theme's textdomain.
- Budgets: the classic scripts' total raised from 46.5 to 48 KiB gzip for the new script (1568 B; 49004 B in all); theme.css 17997 of 18432 B. Extension surface and contract 1.0 unchanged.
- Checks: smoke lines for where the script prints, the adapters, the three-character rule, hiding by class and the labels; `tools/setup-check.js` A2 (Modules) and A3 (Fields, Templates) type in the fields with the keyboard.

## AdminThemeBridge 1.2.1: an upgrade from the Modules page no longer ends in an error (2026-11-16)

Seen on a site upgraded from 0.9.5 to 1.2.0 through ProcessWire's module download: the request that replaced the files had already loaded the 0.9.5 class, then rendered its page with the new template files, and `_main.php` called `shellLabel()`, which 0.9.5 lacks. The upgrade itself completed; the next request was fine.

- **`AdminThemeBridge::templateApi`** (1): what the template files need from the class. `default.php` and `init.php` compare it with their own copy; on an older class `default.php` prints one line with a link to Modules > Refresh, and `init.php` skips its settings. Raise it when a template file starts calling a method an older class lacks.
- Works for upgrades from any earlier version, since the check ships in the new files.

## AdminThemeBridge 1.2.0: untranslated language tabs faded, not italic; two tokens for them (2026-11-15)

Owner's request: an untranslated language's tab title should be faded rather than in italics by default, and the look should be settable (Bridge Customizer).

- **The tab of a language whose value is empty** (the core's `langTabEmpty`, Bridge's `pw-empty`) now shows its label in the text colour at half opacity, upright. Before 1.2.0 it was the muted colour in italics. At `.5` the text colour is about 4 to 1 on the card in both schemes; the muted colour at half opacity would be 2 to 1, which is why the colour changes too.
- **Tokens `--pw-lang-tab-empty-opacity`** (`.5`) **and `--pw-lang-tab-empty-style`** (`normal`), on the surface (tokens 79 -> 81): an extension sets them through `tokenOverrides()`, e.g. `italic` and `1` for the look before 1.2.0. A minor release under ADR 0024 (decision 6); extension contract stays 1.0.
- Budgets unchanged: theme.css 17790 of 18432 B gzip.
- Checks: a smoke line for the tokens and the rule; the token-count pins moved to 81; `docs/surface-1.0.md`'s line references for `00-tokens.css` refreshed; `scheme-scan` 0 findings in chromium.

## AdminThemeBridge 1.1.1: the default colour preset is named ProcessWire (2026-11-14)

Owner's request: the default colour should read as ProcessWire's, not as a generic red.

- The preset `red` (`#e83561`, the default since 1.1.0) is labelled **ProcessWire** in the theme's config screen ("ProcessWire (default)") and in the user menu's colour picker. Its value `red` (`data-pw-variant`, `getVariant()`) is unchanged, so nothing stored or hooked changes.
- A site whose config stores another preset keeps it: a theme setting saved before 1.1.0 holds `blue`, the default of that time. Choose ProcessWire under Appearance > Colour and save to switch.

## AdminThemeBridge 1.1.0: new default colours, list item background token (2026-11-14)

Owner's requests: make the background of list items settable from Bridge Customizer (page reference rows, repeater items), apart from the other muted surfaces; then take the colours set on the owner's site with Bridge Customizer as the theme's defaults. A minor release: one token and one preset added (ADR 0024, decision 6); defaults and visual design are not covered by the 1.0 promise.

- **New light defaults** (the owner's Customizer settings): page background `#edf0f4` (was white), cards and menus white as before, borders and control edges `#c9d2dd` (were `#e5e5e5`). The dark scheme is unchanged.
- **Preset `red`, `#e83561`, the new default colour** (the setting `variant` defaults to `red`, an invalid or missing value falls back to it); `blue` and the other presets stay, and a site that stored `blue` keeps it. Like Boss blue and pink it keeps white text on its buttons (4.1 to 1). In the theme's config screen, the user menu's colour picker and `data-pw-variant`.
- **Contrast on the grey page**: the focus ring is the primary mixed 75 % (was 80 %) with the text colour, so cyan stays at 3 to 1 or more; the primary tint of rows (`--pw-primary-bg`) mixes over the card instead of the page, as before in light.

- **Token `--pw-item-bg`**: in light the page background (the owner's rule: list items follow the background), in dark `var(--secondary)` as before. It is now the background of the selected rows of a page reference field (PageAutocomplete), asmSelect items, tag chips (selectize, InputfieldTextTags) and repeater item headers, which used `--secondary` or `--muted` directly. An extension sets it through `tokenOverrides()` without changing tabs, table hovers and the other surfaces those two colour.
- **Surface**: tokens 78 → 79 (`docs/extensions.md` 3, `docs/contract.md` 4.0, `docs/surface-1.0.md`). Extension contract stays 1.0; an extension that sets the token declares `requires AdminThemeBridge>=1.1.0`.
- Budgets unchanged: theme.css 17748 of 18432 B gzip, fields.css 5925 of 6144 B, runtime.js + index chunk 15659 of 15872 B.
- Checks: a smoke line for the token (on the surface, light and dark values, the background of the four kinds of items in the built CSS); the token-count, preset and control-edge pins follow; `tools/screens-check.js` G covers `red` (white text at 3.5 like blue and pink); `screens-check` 29/0 and `scheme-scan` 0 findings in chromium.

## AdminThemeBridge 1.0.0: the 1.0 compatibility promise, extension contract 1.0, out of beta (2026-11-13)

Owner's brief: this version of AdminThemeBridge deserves 1.0.0; first a short "1.0 readiness" sprint that lists the public surface, decides what 1.x keeps, freezes the extension contract as 1.0, drops the beta label and fixes the nits a 1.0 would otherwise freeze. The owner ruled on every open question and on each surface entry that was not plainly stable (all as recommended). Bundled modules keep their own versions (Bridge CSP 0.1.4, BridgeAdminAccessControl 0.1.1, BridgeDemo 0.3.0, BridgeSample 0.1.0): 1.0.0 is the theme's.

- **The 1.0 promise** ([ADR 0024](docs/decisions/0024-the-1-0-compatibility-promise.md)): from 1.0.0 the theme follows semantic versioning. 1.x keeps every `stable` entry of the surface and the documented client API (`ProcessWireAdminTheme.*`, `window.Bridge.*`), the documented parts of the component contract version 1, the upstream DOM ids, classes and JSON/AJAX contracts the shell keeps, each bundled module's class name, hookable names and `getModuleInfo()` keys, and the extension contracts the theme honours. Not covered, and free to change in any release: the classic scripts' internals and file names, custom properties not on `tokens`, the inside of the theme's own components, default values and the visual design, `tools/` and `tests/`, anything a doc calls internal. A job may move out of the theme class in a 1.x minor only behind a method of `AdminThemeBridge` with the same name, arguments and return, so `AdminThemeBridge::<name>` hooks keep firing (audit A1). A release is made only after the conformance suite ran against the current upstream dev core (audit A3). An entry leaves the surface only in a major, after a minor that logs its use to `bridge-extensions` and names it here. Hooks, reads, settings, tokens, slots and events may be added in a minor.
- **`docs/surface-1.0.md`** (new): every entry of the seven surface lists (hooks 21, reads 18, settings 22, slots 8, tokens 78, events 28, runtime 12) with where it is defined, where it is documented, who uses it and its status, the documented client API the lists do not name, and the maintainer's rulings.
- **Extension contract 1.0** (`extensionContract = '1.0'`, `extensionContracts` `0.1`, `0.2`, `1.0`): 0.2's surface, frozen. No manifest key and no surface key changed, so a manifest written for `^0.1` or `^0.2` stays compatible and gets the same surface; `contractSatisfies()` unchanged. `docs/extensions.md` is "contract 1.0" (title, sections 3 and 11 "Not in contract 1.0"); `BridgeExtension.php`, `runtime/src/extensions.ts` and the tools' comments say 1.0.
- **Surface changes** (the rulings on `docs/surface-1.0.md`): the read `themeAssetUrl` is off `reads` (19 → 18): the method stays, documented as internal, since the theme's file names are not part of the contract. Added to the lists, as the docs already promised them: the events `pw-scheme-change`, `pw-variant-change`, `pw-scale-change`, `pw-tabs-change` (24 → 28) and the tokens `--pw-range-fill`, `--pw-branch-max` (76 → 78), which `00-tokens.css` now declares with the values the rules used as fallbacks (`0%`; the page tree's `calc(100vh - var(--pw-masthead-h) - 40px)`), so nothing renders differently. Nine public entries that no doc described got a line each: the hook `renderBreadcrumbs`, the reads `extensionAllowed`, `nonceScriptTag`, `getVariant`, `getColorScheme`, `shellLabel`, `getHistorySteps` and the setting `extendedBreadcrumbs` in a table of `docs/extensions.md` 3, and `Bridge.version` in `docs/contract.md` 4.2. `--ring-50` stays internal: `docs/contract.md` 4.0 no longer says it "is kept for components" (use `--ring`).
- **Out of beta**: the README's status line is "AdminThemeBridge 1.0.0; the component contract is version 1, the extension contract is 1.0", and its Compatibility section links ADR 0024 and `docs/surface-1.0.md` and states the supported core, 3.0.227 and later on PHP 8.1 and later (the theme's `requires`). `docs/contract.md`: version 1 is frozen for all of 1.x; section 7 is "Not part of version 1", each item marked: header actions (`Inputfields.addHeaderAction()`), the rest of upstream's `Inputfields` API and the `InputfieldFormNoWidths` mode **may be added in 1.x**; `ProcessLister.results`/`.filters` as jQuery objects and a `<pw-field>` element **will not be added**. "Bridge" stays a working name.
- **Scaffold**: `tools/scaffold-extension.php` and the regenerated `BridgeSample` declare `contract` `^0.2 || ^1.0`, so a new extension also loads on a 0.29 or 0.30 theme. The other bundled manifests keep `^0.1`.
- **`masthead-right` below 768 px** (audit A1.3, documentation only): `docs/extensions.md` 4 says the part is cut with an ellipsis at 96 px (and may shrink further), to keep it to an icon or a short word, and to open a popup in a `<dialog>` or with `position: fixed`. The CSS is as in 0.30.1.
- **File move rollback, the page object** (audit A2.1): after a move, replace or swap whose target save throws, the target field of the same `$page` again holds the files the database holds, in order (a file a replace or swap took out goes back at its place), and is no longer tracked as changed, so a later `$page->save()` in the same request changes nothing. Before, the target stayed empty and tracked in memory. `___moveFiles()` unchanged.
- **History keys, slash forms** (audit A2.2): `edit?id=1` and `edit/?id=1` were two history rows. The six typed editors are now keyed by their path in the form core links to, whichever form was requested: `page/edit/`, `access/users/edit/`, `access/roles/edit/` and `access/permissions/edit/` with the slash, `setup/template/edit` and `setup/field/edit` without. Entries stored in the other form merge when read; a key a `historyEntry()` hook gave (`hookKey`) is still kept as stored; other screens keep their path as requested. `docs/contract.md` 4.1 (the drawer row) names the forms.
- Budgets unchanged: theme.css 17705 of 18432 B gzip (17679 B in 0.30.1: the two token declarations), 93304 B raw; fields.css 5922 of 6144 B, runtime.js + index chunk 15660 of 15872 B, classic scripts 47436 of 47616 B (`scripts/main.js` 12942 of 13312 B), all as in 0.30.1. No chunk added or removed.
- Checks: smoke lines for `docs/surface-1.0.md` (it names every hook, read, setting and slot of `extensionSurface()`, the rulings applied, the counts), ADR 0024 (its six decisions, linked from `docs/extensions.md` 3 and `docs/contract.md`), the contract constants and the ranges a 1.0 theme takes (`^0.1`, `^0.2`, `^1.0`, `^0.2 || ^1.0`, `~1.0`, `>=0.2`) and refuses (`^1.1`, `^2.0`, `>=1.1`), `themeAssetUrl` off the reads, the six names added, the nine doc lines, `--ring-50` internal, the compatibility checker against the built surface, the README out of beta and its Compatibility paragraph, the frozen contract intro and the section 7 marks, the `masthead-right` paragraph with its CSS rule, the file move rollback in the page object for a plain move, a replace and a swap, and the history keys in both slash forms with stored entries merging. The smoke test's "contract 0.2" pins turned to 1.0. No conformance entry changes: the screens' markup is as in 0.30.1.

**Upgrading from 0.x**: nothing to change. A site updates the theme as before; an extension that declares `^0.1` or `^0.2` stays compatible and gets the same surface (only one that declared the read `themeAssetUrl` is reported by the contract tests and the compatibility checker; the method still answers). A new extension written by the scaffold declares `^0.2 || ^1.0`. An extension that needs something a later 1.x minor adds declares `requires AdminThemeBridge>=<version>`.

## AdminThemeBridge 0.30.1: fixes from the audit of 2026-11-13 (2026-11-13)

Owner's brief: use the audit's findings as the sprint plan. Findings U1, B1, U5, S3, B2, S1, S2, U2, S4 and B3 of the audit report; the rest (CSS weight, budgets, architecture, history writes, tap targets) is left for later sprints. Also in this release: three tool fixes the owner asked for during the sprint, and what the sprint's own review found (A1.1, A1.2, B1.1, B1.3).

- **Phone and small tablet width** (U1, B1.3): every admin screen scrolled sideways at 375 px, and up to about 630 px, because the masthead search kept a fixed width (110 px below 768 px) while the items beside it could not shrink. Below 768 px the search is now its 32 px icon and opens over the masthead, full width and opaque, while the focus is in it (a tap on the icon, or Tab); it closes when the focus leaves, or on a second Escape. Below 768 px an extension's masthead part is cut with an ellipsis (at most 96 px, and less when there is no room), and below 480 px a long word in an admin data table breaks instead of widening the page. Core's search form and its ids are unchanged.
- **Escape in the search field** (`scripts/main.js`, one line, at every width): the first Escape closes the result list as before and the focus stays; an Escape with no list open now leaves the field (below 768 px it closes to its icon). Before, the field kept the focus. A script change, allowed by the owner: the phone search was first planned as CSS only.
- **History drawer** (B1, U5, S3, A1.1, A1.2): the same page no longer shows up as several rows. `c`, `changes` and `collapse_info`, which core adds after a save, are request-only parameters now, and the editor of one thing (page, template, field, user, role, permission; a path ending in `edit`) keeps only the parameters that name it in its key: `id`, and for a field also `fieldgroup_id` and `context_namespace` (the field edited in a template's context is another screen). Lister filters and search terms no longer reach those keys. Another action of those screens keeps its query (a field's change of type with its `type`, a template's fieldgroup and rename screens, a page's template change), so its row still opens it. Entries stored under an older key merge when read: the newest name and time, the visits added up. A key a `historyEntry()` hook returns in place of the theme's own is stored with `hookKey` and kept as the hook gave it, also when entries merge (a hook's key stored by an older version has no flag and merges once). A typed row shows its id (`span.pw-history-id`, `#123`) in the type cell, so same-named rows differ on touch, where the link's title cannot be seen. User meta key, fragment, Clear and the signature of `___historyEntry()` unchanged.
- **Logo link** (U2): the core's mark in the logo link was named "ProcessWire"; it now takes the home label, as a custom logo's alt text already did, and so does the text fallback. The mark is still the core's own file (ADR 0012).
- **Token values** (S4): `tokenCss()` drops a value with a `url(` whose path is not root-relative (`url(//host/x)`, `url(https://…)`, `url(x.png)`), so the admin never asks another host for a file. `docs/extensions.md` 13.
- **File move** (B3, B1.1): when the target field's save throws after the source's was saved, the files go back to the source at their old place (a file swapped in leaves it) and the source is saved again, instead of staying on disk with no field pointing to them; the error goes on to the client as before. A resize on the way in stays. A file a move replaces in the target now stays there, on disk, until the target is saved: before, its unlink ran during the source's save, so a failing target save left the target pointing to a missing file. After the target's save it goes through core's `Pagefiles::delete()` and a files save, so delete hooks run and core removes the file and its variations as before.
- **Bridge CSP 0.1.4** (S1): the mode's notes open with "Enforce does not protect every screen": screens that load the legacy stack (the login screen, page editors with CKEditor, TinyMCE or most third-party fields) get the same policy as report only. Behaviour unchanged.
- **Access control docs** (S2): `docs/access-control.md` opens by saying the rules guard the admin only (not the API, front-end editing or other modules) and are not a content-security boundary.
- **Smoke test** (B2): it no longer goes red when a third-party extension is installed in the sandbox. The installed extensions, their stylesheets, slot parts and drawers are checked as "the bundled ones are there", and the compatibility checker's runs name the repository's `modules/` (its default scan also reads `sandbox/*/app/modules`).
- **`tools/sandbox-extension.php --dependency`**: a module an extension requires that is not an extension itself (an Inputfield, a Fieldtype) goes in first with `--dependency`, which installs every module of its directory, and comes out last with `--remove`. A refused add (no module with a manifest) that installed nothing takes back the link it made, so it leaves nothing in the sandbox. `docs/extensions.md` 6.
- **`tools/pagetree-check.js` F**: the Hide and Unhide checks show the action's request and any failed request in their info, Hide is tried once more only when its request never reached the server (the Windows connect error), and Unhide is not run when Hide did not take. A CI run had seen Hide do nothing, then a 30 s timeout, with nothing to tell why.
- Budgets unchanged: theme.css 17679 of 18432 B gzip (17532 B in 0.30.0), fields.css 5922 of 6144 B, runtime.js + index chunk 15660 of 15872 B, classic scripts 47436 of 47616 B (47429 B in 0.30.0; `scripts/main.js` 12942 of 13312 B).
- Checks: smoke lines for the history keys (the editors, the other actions, a hook's key), the merge and the id cell, the built phone rules, the logo label, the token `url(` rule, the file move rollback (a hook that makes the target's save throw, for a plain move and a replace) and a successful replace through `delete()`, the CSP notes, the access-control opening and `tools/sandbox-extension.php`; `tools/a11y-check.js` section 8 measures 14 screens at 767, 700, 640, 600, 540, 480, 375 and 320 px and with a 120 px custom logo from 767 to 375 px, and at 540 and 375 px the search by keyboard, Enter, leaving it, and the two Escapes; `tools/drawers-check.js` D checks `?c=` and `?collapse_info=` visits as one row with its id; `tools/csp-check.js --enforce` checks per screen that the policy is enforced exactly where the server did not choose the legacy stack. No conformance entry changes: the screens' markup is the same at desktop width, apart from the logo's label.

## AdminThemeBridge 0.30.0: appearance seams for extensions, label size and control height (2026-11-11)

Owner's brief: Bridge Customizer, a site-wide appearance extension (colours, custom logo and more) built outside this repository, with the changes to Bridge it needs. ADR 0023, `docs/extensions.md` section 13.

- **`appearance()`** (hookable): the Appearance settings in effect, by default the stored ones (`variant`, `primaryColor`, `colorScheme`, `logoURL`, `logoURLDark`, `maxWidth`, `labelSize`, `controlHeight`). `siteVariant()`, `sitePrimaryColor()`, `getColorScheme()`, `getMaxWidth()`, `getLabelSize()`, `getControlHeight()` and `renderLogo()` ask it on every call and validate what they get as they do a stored value; a key a hook removes, or a return that is not an array, leaves the stored value. It sets the site's colour, so a user's own colour still wins. The theme's config screen shows and saves the stored values and notes each field an extension overrides, with the value in effect. `isLoginScreen()` is now a read on the surface, so a hook can give the login card another logo.
- **`tokenOverrides()`** (hookable) and **`tokenCss()`** (read): site-wide values for surface tokens in the groups `all`, `light` and `dark`. `tokenCss()` keeps an entry whose name is on the surface's `tokens` and whose value is 1 to 300 characters out of letters, digits, space and `# % ( ) , . / _ ? = + -` (so no `;`, `}`, `<`, quote, backslash or colon), and the theme prints the rest in one `<style data-pw-keep data-pw-tokens>` with the CSP nonce after `fields.css`, in every layout, the login screen included, and nothing when nothing is left. Selectors `:root:root`, `:root:not([data-pw-scheme=dark]),body.light-theme`, `:root[data-pw-scheme=dark],body.dark-theme`: they beat the theme's declarations in any order and, on pages with the UIkit layer, its scheme classes on `<body>`; an element with its own `data-pw-scheme` keeps the theme's colours. The pre-paint canvas colour of `_head.php` is `var(--background, #0a0a0a)`, so a site-wide dark background applies before the stylesheets.
- **`adminTitle($place)`** (hookable) and **`renderAdminTitle($place)`** (read): the admin's own name in the browser title (in place of `Bridge`, default title form only), after the logo in the masthead (`<span class='pw-admin-title'>`, hidden below 768 px) and in the login card. Plain text, trimmed and escaped; empty by default, and then nothing changes.
- **`faviconUrl()`** (hookable): when not empty, `<link rel='icon'>` right after `<title>`; a URL without `//` is relative to the site root. Empty by default: no icon link, as before.
- **Settings `labelSize`** (rem, 0.75 to 1.25, default 0.875) **and `controlHeight`** (rem, 1.75 to 3.5, default 2.25), entered and stored in rem like the rest of the theme's sizes (two `InputfieldFloat`, step 0.0625, in the Appearance fieldset of the theme's config screen); a value outside the range, or not a number, gives the default; a value other than the default is printed through `tokenOverrides()` as `--pw-label-size`/`--pw-control-height` (trailing zeros trimmed: `1rem`, `2.75rem`).
- **Body classes at render time**: `pw-variant-*` and `pw-scheme-*` are added by `getBodyClass()`, not in `init()`, so they follow an extension's `appearance()` whatever the order of the modules' `init()`. Same set of classes; the two now come last.
- **Tokens** `--pw-label-size` (`.875rem`, a field label's font size; its line height is the size plus `.375rem`), `--pw-control-height` (`2.25rem`, the minimum height of an input, a select, a textarea and the "Choose file" button; a button's line height is it minus 2px of borders) and `--pw-login-bg` (`var(--muted)`, the login page's background), on the surface's `tokens` (73 → 76) and in `docs/contract.md` 4.0. At the default values and 100 % scale every computed size and colour is as before (label 14/20px, input and button 36px). At another interface scale an input's minimum height now scales as the buttons do (it was a fixed 36px), and a button's height can differ by under 1px. Small controls, tabs and the nav keep their own sizes.
- **Budget**: theme.css 18 KiB gzip (was 17 KiB + 500 B in `runtime/scripts/check-css.mjs` and 17 KiB in the smoke test), raised by the owner for the appearance seams: the three tokens took the smoke test's 17 KiB line over (17445 B at gzip level 9; 17341 B before). The smoke test's raw limit for theme.css goes from 90 kB to 97 kB, also raised by the owner: the admin title rules took it over (92451 B raw; 92115 B before). Measured at the release: theme.css 17532 of 18432 B gzip (17414 B in 0.29.1), 92451 B raw; fields.css 5922 of 6144 B, runtime.js + index chunk 15660 of 15872 B, classic scripts 47429 of 47616 B (unchanged: no TypeScript or classic script changes).
- **Extension contract stays 0.2**: the surface grew within it (hooks 17 → 21: `tokenOverrides`, `appearance`, `adminTitle`, `faviconUrl`; reads 14 → 19: `tokenCss`, `getLabelSize`, `getControlHeight`, `isLoginScreen`, `renderAdminTitle`; settings 20 → 22; tokens 73 → 76), as 0.28.0 added `navCacheKey` within 0.1. An extension that needs the seams declares `requires AdminThemeBridge>=0.30.0`; the compatibility checker reports an entry an older surface lacks. Extension stylesheets and slots still print for signed-in users only; the login screen is reached through the seams (`docs/extensions.md` 11).
- **`tools/sandbox-extension.php <sandbox> <module dir> [--remove]`** (behind the sandbox guard): links an extension made outside the repository into a sandbox (a junction on Windows) and installs its modules with a manifest; `--remove` uninstalls them and removes the link only, never a file of the extension. A third-party extension stays installed only while its checks run (`docs/extensions.md` 6).
- **Docs**: `docs/extensions.md` section 3 (the additions), 11 (the login screen), 12, and the new section 13 "Appearance seams" (each hookable with its return, the selectors and the value rule, examples, saving a theme setting with `$modules->saveConfig()`, the two lines a site's own `_head.php` adds); `docs/contract.md` 4.0 (the tokens, the shell markup `style[data-pw-tokens]`, `.pw-admin-title` and the icon link); ADR 0023.
- Checks: the smoke test covers the surface entries, `tokenCss()` (exact output, the value table, wrong return types without a warning, the body selectors and their pairing in `scripts/uikit-layer.js`), the two settings and their tokens, `appearance()` on every reader with validation, the user's own colour over it, the config screen's stored values and notes, `getBodyClass()`, the admin title in the three places, the favicon in `assetPlan()`, the template files, `tools/sandbox-extension.php`'s source and the docs (section 13, ADR 0023). No new conformance entry: with no extension the screens are unchanged (conformance as before).

## AdminThemeBridge 0.29.1: leftovers of the last sprints (2026-11-11)

Owner's brief: five residual tasks of the previous sprints. No PHP of the theme changes; the shipped `assets/dist/chunks.json` changes shape, hence a patch release.

- **`BridgeAdminAccessControl` 0.1.1**: the save guard also hooks `Pages::saveFieldReady`, so `Pages::saveField()` and `Pages::saveFields()` on a denied page are stopped like a full save (they never fire `Pages::saveReady`). The remaining limit: a save made with the core's `noHooks` option passes no hook, so the guard does not see it (`docs/access-control.md`).
- **`tools/screens-check.js`**: the Add Page check no longer creates a page. With the theme's `pageAddSkipTemplate` on (as on the atispro sandbox) and a parent that allows one child template, opening `page/add/?parent_id=` quick-adds an `untitled-…` page and goes to its editor; the check now opens it with `&template_id=` (`ADD_TEMPLATE_ID`, printed by `tools/lib/sandbox-ids.php` and exported by `tools/ci.sh`), which shows the form, and says so when the form did not open. Section F measures the bar without the access-control fixture's top-level item `bridge-custom-menu`, removed from the page's DOM before measuring like the extension parts. New `tools/sandbox-clean.php <sandbox> [--delete]` (behind the sandbox guard) lists, and with `--delete` deletes, the `untitled-…` pages such runs left under `/bridge-native-parent/`; the eight on the atispro sandbox are gone.
- **Chunks**: the build no longer deletes the committed chunks of the release before. `chunks.json` is now `{ note, version, chunks, previous }`: a build deletes only a chunk that is neither its own nor listed, and never rewrites the list; `npm run release-chunks` after the build of a release moves the list on (`previous` = the last release's chunks) and prunes the rest; `scripts/prune-chunks.mjs --check` (list version = theme version, static imports listed, files = `chunks` + `previous`) runs in `tools/release-module.sh` before the split; `--self-test` (seven cases) runs in `npm run build`. README updated.
- **Docs** (`docs/extensions.md`): a site's own copy of `_head.php` that builds the head from `headPlan()` prints no extension stylesheets, and section 12 shows the loop over `extensionStyles()` it needs; section 6 says each relative or root-relative `styles` entry must be a file that exists (absolute URLs are noted); section 2 gives `styles` its own rule (no longer "resolved as `module` is") and says that an absolute or root-relative `module` URL also gets `?v=` unless it has a query.
- Budgets unchanged: theme.css 17414 of 17908 B gzip, fields.css 5922 of 6144 B, runtime.js + index chunk 15660 of 15872 B, classic scripts 47429 of 47616 B (no runtime source change).
- Checks: the smoke test covers the guard on `saveFieldReady` (outside admin, denied and allowed, a real `saveField()` on a denied page leaves the title unchanged) and its docs, `ADD_TEMPLATE_ID` in `sandbox-ids.php`, `screens-check.js` and `ci.sh`, section F's removal of the custom item, `sandbox-clean.php`'s guard and delete, the new `chunks.json` (shape, listed files exist, version = theme version, the release step and the `--check` in the release script), the `module` URL `?v=` probe and the three doc corrections. No conformance entry: no admin screen changes.

## AdminThemeBridge 0.29.0: extension contract 0.2, styling extensions (2026-11-09)

Owner's brief: a styling extension made outside the project (a community package: a stylesheet, a tree-guides script, body classes as switches) showed two gaps of the first extension contract (0.1). Its stylesheet lost every cascade tie with the theme, and the tokens it reads and sets were not on the surface. ADR 0022, `docs/extensions.md` (sections 2, 3 and the new 12).

- **Extension contract 0.2**: adds the manifest keys `styles` and `tokens`, the surface keys `contracts` and `tokens`, and the read `extensionStyles()`. It only adds, so the theme honours 0.1 and 0.2 (`AdminThemeBridge::extensionContracts`) and `^0.1` manifests keep working. An extension is compatible when its range takes any honoured version (the new `AdminThemeBridge::contractCompatible()`); `contractSatisfies()` and the range rules are unchanged (`^0.1` still does not take `0.2` by itself). Bridge CSP, ProcessBridgeDemo and BridgeAdminAccessControl stay at `^0.1` on purpose.
- **`styles`**: stylesheets of an extension, resolved as `module` is (relative to the module's directory with `?v=<module version>`, the file time in dev mode; absolute URLs and root-relative paths kept as given, without `?v=`). The theme prints one `<link rel='stylesheet' data-bridge-styles='<name>'>` per entry in `<head>`, after `theme.css` and `fields.css` and before the `head` slot, with the CSP nonce, in modal windows too; for signed-in users, the extensions they may have and whose contract the theme honours, as the slots (the login screen is not restyled). The style-order code of `scripts/main.js` (`setupStyleOrder()`) leaves these links in place, so they win cascade ties with the theme also after a field script adds a stylesheet (which still goes in front of `theme.css`). A stylesheet printed in the `head` slot keeps the old behaviour (moved in front of the theme); `data-pw-keep` stays internal. `AdminThemeBridgeAssetPlan` gains `extensionStyles`; `headPlan()` is unchanged.
- **`tokens`**: the surface lists the 73 custom properties extensions may read or set (`docs/contract.md` 4.0, from `runtime/src/styles/00-tokens.css`), among them, newly public, `--pw-font-size`, `--pw-line-height`, `--pw-field-pad` and `--pw-field-pad-bottom` (a styling extension cannot set type size and field spacing without them). Any other custom property the theme declares is internal. A manifest declares the tokens its stylesheets use. The build writes `contracts` and `tokens` into `assets/dist/extension-surface.json`.
- **Contract tests** (`tools/extension-check.php`): `styles` files exist, `tokens` are on the surface, the contract takes one of the honoured versions; a scan of the `styles` files fails a surface token the manifest does not declare and an internal token the built `theme.css` declares off the surface (names only `fields.css` declares are not scanned; file:line; a heuristic, no CSS parser); over HTTP each stylesheet is linked once after `fields.css` on the page tree and in a modal window. `--self-test` now proves six faults (an unknown token and a missing `styles` file added). `tools/extension-check.js` checks the links in a browser: once, after `link[data-pw-fields]`, loaded, still after it when a `<style>` is injected, and in `page/?modal=1`.
- **Compatibility checker** (`tools/extension-compat.php`): reads the target's `contracts` (a surface without them honours its `contract` alone), checks `tokens` against the surface and relative `styles` files like `module`; the problem text is `contract <range> takes none of <list>`.
- **Dev watcher** (`tools/extension-dev.js`): a changed `.css` file swaps the `href` of the matching `link[data-bridge-styles]` to a fresh `?v=`, without a module reload.
- **Scaffold** (`tools/scaffold-extension.php`): manifests say `^0.2`; `--styles` writes `<Name>.css` (one rule reading `--muted-foreground`), the `styles` and `tokens` keys, a check line and a README line. `modules/BridgeSample` is regenerated with `--styles` (`BridgeSample.css`, contract `^0.2`) and is the fixture of the `styles` checks.
- Budgets: `scripts/main.js` 12935 of 13312 B gzip (377 B left; 12928 B before), classic scripts 47429 of 47616 B; runtime.js + index chunk 15660 of 15872 B, theme.css 17414 of 17908 B and fields.css 5922 of 6144 B unchanged (no runtime TypeScript or CSS change).
- Checks: the smoke test covers the honoured contracts and `contractCompatible()`, `extensionInfo()`'s `styles` and `tokens` (dev mode included), `extensionStyles()` as guest and as user, the surface's `contracts` and `tokens` (each declared in `00-tokens.css`, the four metric ones in, internal ones out), the `_head.php` link and the style-order exception, the tools' new checks and the six-fault self-test (source), compat with an unknown token and a missing stylesheet, the regenerated BridgeSample, and the docs (section 3 word for word, the tokens `docs/contract.md` 4.0 names are on the surface). Conformance: BridgeSample's stylesheet is linked on every HTML screen.

## AdminThemeBridge 0.28.0: admin access control, the fourth bundled extension (2026-11-09)

Owner's brief: a Bridge extension for per-role access control to the page tree, any subtree in it and the top-level admin menus. Built through the extension kit; the model, the editor and the limits are in `docs/access-control.md`.

- **`BridgeAdminAccessControl` 0.1.0** (`modules/BridgeAdminAccessControl/`, optional, the fourth bundled extension). A rule belongs to a role and a page: allow or deny, with or without the descendants. Per role the nearest rule decides; across a user's roles any deny wins; an allow below a deny is an exception within its role. Rules only narrow what the core grants: templates, roles and permissions stay the only place where access is given. Superusers and the guest role are exempt. Without rules nothing changes.
- **Menus**: the four core top-level items (Pages, Setup, Modules, Access), recognised by id and name, can be denied to a role: the item leaves the menu and every screen under it is refused. Custom top-level items are never hidden or refused. With Pages denied, the admin home lands on the first remaining item and Bridge shows no page tree drawer.
- **Page tree**: the core's page predicates answer no for a denied page, so the tree, the page editor, adding, moving, sorting, cloning, trashing and the page actions follow; a denied page with an allowed page below it stays in the tree as the way there. The search, the live search, the autocomplete and the lister get the same limits through their selectors, with a group name that is random per request, so a posted filter cannot join it. A guard on saves, trashing and deleting in admin requests (setting `apiGuard`, on by default) stops a module saving a denied page on the user's behalf.
- **The editor** is the module's configuration screen, in core Inputfields: per role the four menus, the page rules and a form to add one. A delegated editor cannot deny Modules to a role of their own.
- **New hookable `AdminThemeBridge::navCacheKey()`** (default `'prnav'`), used for the session's menu cache: a surface addition, the extension contract stays 0.1 (`docs/extensions.md` 3). The extension hooks it, so a change of the rules shows in a signed-in user's menu on their next page load, with no new login. It also hooks the existing `drawerNames`.
- Sandbox fixtures (`tools/sandbox-admin.php`, `tools/sandbox-fixture.php`): the roles `acl-editor` and `acl-restricted`, the users `acl` and `acl2` (two roles, AdminThemeUikit), access on the fixture templates, and the custom top-level item `bridge-custom-menu`. `tools/sandbox-site.sh` junctions the module and `tools/sandbox-admin.php` installs it. `tools/sandbox-acl.php <sandbox> <preset>` writes a named set of rules (behind the sandbox guard).
- Budgets unchanged: theme.css 17414 of 17908 B gzip, fields.css 5922 of 6144 B, runtime.js + index chunk 15660 of 15872 B (no CSS and no runtime source change).
- Checks: `tools/acl-check.js` (new, in `tools/ci.sh`): rules set on the configuration screen reach an open session on its next load, refusals by direct URL and XHR, the find-based screens, an exception, a forged lister filter, the custom item under four denied menus, two roles, another admin theme, the cleanup. `tools/ci.sh` runs the extension checks on the fourth module. `tools/native-check.js --gate` runs at 1440 px, because six top-level items collapse the menu at 1280 px by design. `conformance/screens.txt` names the configuration screen. The smoke test covers the rules engine, the predicates, the menu gate and the menu array, the selector strings, the guard, the lockout guard, the theme's new hookable and the docs.

## AdminThemeBridge 0.27.1: content centred in draggable rows (2026-11-08)

Owner's report: in rows that are dragged to sort, the content sat high instead of in the middle of the row. Blast radius asked for: every text-only draggable row (text and icons, not image thumbnails).

- **Template field list** (Setup > Templates > edit, the asmSelect of fields): the field label column (`.asmListItemDesc`) hung from the top of the row (upstream `top:0; padding-top:3px`), 6.5 px above the row's centre. It is now centred like the status text and the trash icon already were (`top:50%`, `translateY(-50%)`). Also any asmSelect with a description.
- **Repeater item header** (Repeater, and Repeater Matrix through the same classes): the item controls (delete, on/off, clone, insert after, insert before, open/close) hung from the top (upstream: absolute, `margin-top:.5em`, icons floated right, the open/close icon 3 px lower), 7 px above the centre with the 0.27.0 header padding. They are now a flex row (`row-reverse`, the floats' order) spanning the header's height, centred; not on an out-of-bounds item, which upstream hides. On touch screens they already sat beside the label, centred; that rule now shares the flex part.
- Checked and already centred within 1.5 px, unchanged: asmSelect rows of page fields, PageAutocomplete rows, PageListSelectMultiple rows, file field rows (the header of each file), tag chips (TextTags, file tags), PageTable rows, page tree rows, a tree row while it is dragged. Measured in Chromium and Firefox on the sandbox: each visible child's centre against the centre of the row's content box, before and after.
- Budgets: theme.css 17414 of 17908 B gzip, fields.css 5922 of 6144 B. The smoke test checks the three rules.

## AdminThemeBridge 0.27.0: the extension kit (2026-11-07)

Owner's brief: extensions should be ProcessWire modules that use a published Bridge contract, with Bridge's own features built the same way, and a kit to build and check them (scaffold, contract tests, dev mode, a compatibility checker). Bridge being an admin theme on upstream's URLs, the contract is the theme's surface, not an API layer (ADR 0021, `docs/extensions.md`).

- **The extension contract, 0.1**: `AdminThemeBridge::extensionContract` (`'0.1'`), versioned apart from the module and from the component contract (`Bridge.contract` stays `'1'`). An extension declares itself in a manifest, either `getBridgeExtension()` of the new interface `BridgeExtension` (`modules/AdminThemeBridge/BridgeExtension.php`, declared defensively like `BridgeComponent`) or the same array as the `bridge` module info key (no code): `contract` (a range: `^ ~ >= > <= < =`, `||`), `name`, `module` (an ES module), `slots`, `hooks`, `reads`, `settings`, `permission`, `priority` (default 100, lower first). Discovery: installed modules that require the theme or carry a `bridge` key. `extensions()`, `extensionInfo()`, `extensionAllowed()`, `contractSatisfies()` and `contractRangeValid()` are public; `___extensionSurface()` lists the published surface (hooks, reads, settings, slots, events, runtime keys), and `docs/extensions.md` section 3 is that list word for word. `ProcessWire.config.AdminThemeBridge.extensions` gives a signed-in user the extensions they may have, with `compatible`. A manifest that throws is logged to `bridge-extensions` and left out.
- **Shell slots** (`docs/extensions.md` 4): `head`, `masthead`, `masthead-right`, `user-nav`, `content-head-buttons`, `footer`, `drawer`, `body`. Each extension's part is one element with `data-bridge-slot` and `data-bridge-extension`, printed only when filled, for signed-in users, for compatible extensions the user may have; in a modal window only `head` and `body`. The `drawer` slot gives an extension a drawer of its own beside the logo; `___drawerNames()` is hookable. A slot method that is missing, throws or returns something else is logged and left out: the page renders without it. Upstream's `addExtraMarkup()` regions keep working.
- **`Bridge.extensions`** (`docs/extensions.md` 5): the runtime imports each compatible extension's module through `Bridge.components.load()` and fires `pw-extension-loaded` per extension and `pw-extensions-ready` once; `list()`, `loaded()`, `reload(name)`. An extension's own events are bubbling `CustomEvent`s named `pw-<name>-<event>`: the bus is DOM events. The code is a chunk of its own (582 B gzip), loaded only on pages with extensions.
- **Scaffold** (`docs/extensions.md` 10): `tools/scaffold-extension.php <Name> [--dir=] [--slots=] [--module]` writes a module with its manifest and slot methods, the client module, its own checks and a README. `modules/BridgeSample` is its output (six slots and a client module), committed as the third bundled extension and the fixture of the checks; `tools/sandbox-site.sh` junctions it into sandboxes.
- **Contract tests** (`docs/extensions.md` 6): `tools/extension-check.php <sandbox> <Module>` checks the manifest, scans the module's PHP for theme methods off the surface or not declared and for includes of the theme's files, loads the page tree and the module's screens as the sandbox user, and runs the module's `<Name>.check.php`; `--self-test` proves it fails a bad module four times. `tools/extension-check.js` checks the client side in a browser: loaded without error, the events, the slot parts, `reload()` (also of an edited copy of the module).
- **Compatibility checker** (`docs/extensions.md` 8): `tools/extension-compat.php [--bridge=] [--surface=] [--verbose] [<dir>...]` reads manifests from the source without booting anything and reports which extensions break on a given Bridge (contract range, hooks, reads, settings, slots, module file); exit = number of incompatible. It finds modules as ProcessWire does (`ModulesFiles::findModuleFiles()`). The build writes the surface it reads, `assets/dist/extension-surface.json` (not budgeted: no page loads it).
- **Dev mode** (`docs/extensions.md` 9): the setting *Extension development* (Features, off by default) gives superusers `?v=<file time>` instead of the module version on the client modules of site modules, so an edited module is fetched fresh. `tools/extension-dev.js <module dir>` watches the directory and calls `Bridge.extensions.reload()` in an open admin page on each change. Not hot module replacement: an edited custom element class still takes a page load.
- **The bundled modules declare themselves as extensions** (`docs/extensions.md` 7). Bridge CSP 0.1.3 gives its manifest as the `bridge` module info key (contract `^0.1`, hooks `nonce`, reads `useLegacyStack`), so it still does not require the theme. ProcessBridgeDemo 0.3.0 implements `BridgeExtension` next to `BridgeComponent` (contract `^0.1`, its `ProcessBridgeDemo.mjs`, reads `nonceAttr`, permission `page-edit`): the runtime now imports that module on every admin page for users who may edit pages, not only on Setup > Bridge demo. Behaviour of both otherwise unchanged. `tools/extension-check.php` gets the module it checks without the permission check (a Process extension failed in the command line, where the user is a guest).
- Budgets unchanged: runtime.js + index chunk 15660 of 15872 B (15551 B in 0.26.1; the extensions code went into its own chunk because inline it came to 31 B over), theme.css 17385 of 17908 B (no CSS: slots use the `pw-*` classes).
- Checks: `tools/ci.sh` gets a step `extensions`: the compatibility checker over the checkout and `extension-check.php` and `extension-check.js` on BridgeCsp, BridgeDemo and BridgeSample. The smoke test covers the contract, discovery, the surface against the class and the doc, every slot (with a probe extension and with BridgeSample), the throwing and incompatible cases, the client code, the scaffold (it regenerates BridgeSample and compares), the harnesses' own lines, the checker's cases and dev mode on and off. `tools/drawers-check.js` and `tools/screens-check.js` measure the theme's own drawers and top bar without BridgeSample's parts.

## AdminThemeBridge 0.26.1: a picked page shows and saves in a repeater (2026-11-04)

User report: in 0.24.1 a page autocomplete (InputfieldPageAutocomplete) answered the search with the right pages, but the pick did not show in the field and was not saved.

- **The autocomplete menu floats over repeaters**: the suggestion menu hangs off `<body>`, and on a native page it had no z-index: only the legacy stack's `JqueryUI.css` lifts it with `.ui-front{z-index:100}`, and a native page never loads that file. Where it overlapped a repeater (`.InputfieldRepeater` is its own stacking context, `z-index:1`), it was drawn under it: the suggestions showed, but a click hit the repeater, so nothing was picked, the old label came back on blur and the save posted the old value. It hit a page autocomplete inside a repeater item (AJAX-loaded or added, in the page editor or in a modal tab) and one just above a repeater; elsewhere it worked. `.ui-autocomplete` now has `z-index: var(--pw-z-popup)`: over the fields, under the sticky masthead and the drawers. Under the legacy stack upstream's jQuery UI menu was already over repeaters; the rule now puts it at the same level as the native one (80, was 100). Native pages only, present since the native port of the field, at least since 0.24.1.
- Checks: `tools/autocomplete-check.js` (new, in `tools/ci.sh`): types, picks with a real click, saves and reloads, for the multiple and the single field, natively, under the legacy stack, after a handover, in a modal tab and in a repeater item there (existing and added); it also checks that the option is what a click at its place hits. `tools/sandbox-fixture.php` adds `bf_page_auto_one` and the page `/bridge-autocomplete/`. The smoke test checks the menu's z-index. Budget: theme.css raised by 500 B to 17908 B (17385 B used; 23 B were left after this rule). `tools/gate1.sh` starts the sandbox server with `PHP_CLI_SERVER_WORKERS=4`: the single-threaded `php -S` refused parallel static-file requests and a browser check failed on a console error now and then.

## AdminThemeBridge 0.26.0: history and tree polish, tabs open under a drag, fewer UIkit layers, touch selection (2026-11-03)

User request: the items left open after 0.25.0, in one release: the history drawer's rough edges and a way to clear it, one alert for a failed action on several tree rows, tabs that open under a dragged file, fewer screens loading the UIkit layer, and selecting several items on a touch screen.

- **History keys without request-only parameters**: `?reset=`, `?login=` and `?uninstalled=` (the modules screen after a refresh, a field list reached from login) no longer make a second entry for the same screen.
- **The current screen in the history drawer follows `___historyEntry()`**: the row marked as current is the key the hook returns for the running Process, so a hook that rewrites `url` keeps the mark; the plain URL when the screen records nothing.
- **Same-named rows in the history drawer carry their URL**: each name link's `title` is its admin-relative key, so two pages called "Home" can be told apart.
- **A failed history fetch is retried**: when the drawer's first fetch failed (the alert sentence), opening it again fetches again instead of keeping the alert for the rest of the page; the drawer body is `aria-busy` while a fetch runs.
- **The keyboard focus survives a drawer refresh**: when the tab comes back while a drawer is open with the focus inside it, the refreshed history table focuses the same link again (or the one at its place when that row is gone), and the rebuilt tree the same page's row once it is drawn (or its first row); the close button when nothing matches, never the page body.
- **A Clear button in the history drawer**: beside the close button; it asks first (the theme's own confirmation dialog), then empties the user's history on the server (a POST with the CSRF token; without a valid token the server refuses and nothing is cleared). The history fills again from the next visit.
- **A failed action on several tree rows shows one alert**: an extra action (Hide, Unpublish, Lock, Trash, ...) from the menu of several selected rows reports its failures once, after the last row: "2 of 3 failed:" and each failed page's title with the server's message on a line of its own, instead of one alert per row. A single row's action alerts as before.
- **A tab opens under a dragged file**: held for 600 ms over the header of a closed tab in the page editor (or any native WireTabs), a file or image moved between fields, or files dragged in from the desktop, open that tab, so a field on another tab can take the drop. Crossing a header quickly does nothing; the Delete tab never opens this way.
- **More UIkit classes without the UIkit layer**: the theme's compat rules now also draw AdminPageTool's pager (`uk-pagination`, `uk-disabled`), AdminPageDealers' tables and button groups (`uk-table-justify`, `uk-table-responsive`, `uk-button-group`, `uk-button-default`), PageTableNext's button row (`uk-divider`, `uk-child-width-expand@m`, `uk-margin-medium-top`) and AgentTools' lists and columns (`uk-list-bullet`, `uk-width-1-3@s`, `uk-width-2-3@s`), plus `uk-margin-large-top/bottom`, `uk-padding-remove-top` and `uk-text-italic`. Screens with only these classes no longer load the layer.
- **A drawn UIkit icon no longer loads the UIkit layer**: `uk-icon="icon: pencil"` (and `data-uk-icon`, and the `NAME` / `; ratio: ...` spellings) naming one of the icons the theme draws with a Font Awesome glyph is no reason for the layer, on the server and for content added later. PageTableNext's editor no longer loads UIkit for its rows. An unknown icon name still does. `uikit-covered.json` is now `{classes, icons}` (ADR 0017 addendum).
- **A script held back with the legacy stack no longer loads the UIkit layer**: a module's jQuery script that names `UIkit` (RockMigrations' admin-wide `RockMigrations.js`) asked for the layer on every screen, also where it is not printed because the stack is not. It now counts only where it runs; a late stack that runs it on the client finds the stand-in, which loads UIkit on the first call. On davinci 169 of 172 screens loaded the layer, now the 55 that print the stack. `uk-table-striped` is drawn too (RockMigrations' config screen).
- **The conformance runner checks who loads the UIkit layer**: every Bridge screen that prints it gets a `UIKIT <url> <reasons>` line and the summary a count; `--uikit-strict` (`UIKIT_STRICT=1` for `tools/gate1.sh`) fails a screen that `conformance/uikit-allow.txt` does not allow, by URL or by `reason:` glob. On eight sandboxes the only layer screens are RockMigrations' (allowed by reason); none from core, Fluency, PageTableNext, AgentTools, AdminPageTool or AdminPageDealers.
- **A touch hold without movement is a gesture of its own**: a finger held 400 ms on a sortable item (file rows, image tiles, repeater items, chips) or a tree row's title and lifted without moving past 8 px still starts and ends a drag that moves nothing, and now also calls `held(item, e)` (`Bridge.sortable()` option; the tree's moves the same), the hook for touch selection. A hold that moves drags as before. On touch screens a hold on a file row's header or an image tile neither selects text nor opens the browser's link or image menu, as tree titles already did.
- **Touch selects files, images and tree rows**: a finger held on a file row, an image tile or a tree row's title and lifted without moving adds it to the selection or removes it; the others stay selected. While something is selected, a tap on an item adds or removes it and does nothing else (no edit panel, no file link, the row does not open); the delete box and the image trash keep their tap and still set every selected item. A tap beside the list or outside clears; a swipe that scrolls does not. With nothing selected a tap does what it did. A hold that moves drags as before, the whole selection when the item is selected. In the page tree the menu of several rows, which the mouse opens by hovering, shows at the row just tapped and stays until fewer than two rows are selected (ADR 0018 addendum).
- **No console error for a page left early in Firefox**: Firefox rejects the pending lazy imports of a page that is being left, so leaving a screen before its risky-action warnings or the image upload chunk had loaded logged "Bridge: risky-action warnings" (and tried a notice). Both page-load imports now try once more after a second, as the field widgets and components already did; a page that is gone never gets there.
- Budgets: `scripts/drawers.js` 2 → 2.5 KiB and the classic scripts' total 46 → 46.5 KiB, for the history drawer's retry, kept focus and Clear button; theme.css 16.75 → 17 KiB for the compat classes for AdminPageTool, AdminPageDealers, PageTableNext, AgentTools (the smoke test's gzip cap follows). runtime.js + index chunk unchanged at 15872 B (15409 → 15551 B used).
- Checks: `tools/drawers-check.js` D and E (retry, kept focus, Clear with its confirm, refusal and refill), `tools/pagetree-check.js` H (one alert for a failed group action) and K (touch, new), `tools/image-file-check.js` V (tabs under a drag, new) and W (touch, new); W and K drive touch through Chromium's DevTools protocol (`tools/lib/touch.cjs`) and report themselves skipped in Firefox. `conformance/run.php` records the UIkit layer per screen. `tools/repeater-check.js` K waits for the dialog's footer buttons (a race with the frame's load); `tools/console-errors.js` reports the raw text of an error whose page is already gone; `tools/scheme-scan.js` scans the history drawer open and the tree's group menu. The smoke test covers the history keys and the current key, the rows' titles, the Clear POST with and without a token, the group failure label, the compat classes and icons, the deferred-script rule and the `held` and touch wiring.

## AdminThemeBridge 0.25.0: the page tree on every screen, the history of visited screens (2026-11-02)

User request: the page tree only on the Pages screen was too far away, and a way back to the screens just worked on.

- **Page tree on each page** (Features, on by default): a tree button right of the logo on every admin screen but the page tree itself opens the page tree in a drawer on the left (a native `<dialog>`: Escape, the backdrop and the close button close it, the focus goes back to the button). It is the native tree of the Pages screen (open, close, More, pagination, Edit and View links, extra actions, moves), started by the new `Bridge.pageTree(container)` from a `div[data-pw-tree]` that carries its own options, so the global `ProcessWire.config.ProcessPageList` stays the page editor's Children tab's. The drawer keeps its open branches in a cookie of its own for the whole admin (`bridge_tree_open`); the Pages screen and the Children tab keep `pagelist_open`. On pages with the legacy stack the drawer's tree stays native (upstream's script builds only `#PageListContainer`). `ProcessPageList.css` is printed where the drawer is.
- **Show history** (Features, on by default): a history button after it opens the admin screens the user visited, newest first: name (a link to the screen), type (page, template, field, module, user, role, permission, lister, page tree, screen) and visits, the current screen marked. A screen visited again moves to the top and counts the visit. Recorded after the Process ran, for plain GET requests only (not AJAX, `?modal=1`, `?render=`, POST); login, logout, search, the admin home and Add New are left out. The entries are kept with the user (`$user->meta('AdminThemeBridge.history')`), so they are the same on every device. `___historyEntry()` decides what a visit records.
- **History steps** (Features, 100 by default, 1 to 10000): never more entries than this; the oldest go first.
- **`pw-tab-focus`** on `document` (`scripts/main.js`): the tab came back after it was hidden or its window blurred, once per leave and at most once per `tabFocusDelay` ms (5 s), never at page load; the focus moving into an iframe of the page (CKEditor and TinyMCE frames, dialog iframes) and back is not a leave; `detail.hidden` is how long it was away. The general hook for anything that refreshes when the user returns to a tab. Both drawers use it: with several admin tabs open, the tab that gets the focus updates its history and its tree (with the branches open in the other tabs) in the background.
- The two buttons take 68 px of the top bar: on a site with many top-level sections the bar turns into the menu toggle that much earlier (owner's decision: kept). `tools/screens-check.js` starts its overflow case at 1100 px.
- Budgets, all for the drawers: theme.css 16.25 → 16.75 KiB; runtime.js + index chunk 15360 → 15872 B (`Bridge.pageTree`); main.js 12.5 → 13 KiB (the tab-focus bus); the classic scripts' total 45 → 46 KiB (`scripts/drawers.js`, 1.5 KiB). The smoke test's own theme.css caps follow (90 kB raw, 16.75 KiB gzip).
- Checks: `tools/drawers-check.js` (new, in `tools/ci.sh`): the bus, the drawers, the tree in the drawer (open branches after a reload, the Children tab untouched), the history (a visit again counts) and two tabs of one user. The smoke test covers the settings, the drawers' markup, the tree's options and the global config left as it was, the cookie, recording, the cap, the skipped requests and the history table's escaping.

## AdminThemeBridge 0.24.1: upstream's slide-in panels with the legacy stack (2026-11-02)

From a forum report: a module that opens its own panels (`pwPanels.addPanel($a)`) threw `pwPanels is not defined`, also with the legacy stack on every page.

- **`JqueryUI/panel.js` comes with the legacy stack.** AdminThemeUikit asks for it in its `init()` (`$jqueryUI->use('panel')`), Bridge did not, so `window.pwPanels` never existed. The theme now asks for it the same way. It is a core script under `wire/`, so it loads with the stack: printed where the stack is printed, deferred and loaded with it on demand otherwise. On a page without the stack nothing more is fetched, and `.pw-panel` links still open in the runtime's dialog.
- **`panel.css` goes with the stack's styles**: printed with the stack, else in `legacyStyles` beside the jQuery UI skin.
- With the stack, the Debug Mode Tools link now opens upstream's slide-in panel (as `scripts/debug-tools.js` already did whenever `pwPanels` was there); without it, the dialog as before.
- Checks: a smoke line for the request and the stylesheet's place.

## AdminThemeBridge 0.24.0: sorting for components, core file widgets for subclasses (2026-11-02)

From phlppschrr's proposal ([theoretic/bridge#3](https://github.com/theoretic/bridge/pull/3)), made while porting FieldtypeFlex to native Bridge support. The File/Image part takes a different shape from the PR's: a declaration on the server instead of a JavaScript call (ADR 0015 addendum).

- **`Bridge.sortable(list, options)`**: the field widgets' sorting (pointer, touch hold, Alt+ArrowUp/Down, Esc, reduced motion) for a list a component owns. The shared sortable chunk loads on the first call; the promise gives the function that removes it. Options as `util/sortable.ts` has them (`items`, `handle`, `cancel`, `axis`, `threshold`, `enabled`, `start`, `stop`, `update`); see the contract.
- **A handled Alt+arrow sort stays in its list.** In a list inside an item of another (a repeater in a repeater), the key moved the inner item and then the outer one too. Now the key goes no further once a list has used it.
- **A File or Image subclass may run on the core widget**: its native map entry carries `'widget' => 'InputfieldFile'` or `'InputfieldImage'` (a `nativeMap()` hook), the wrapper gets `data-bridge-widget` beside its own `data-bridge-component`, and the runtime starts the widget as for core, on load, for AJAX content and after a reload. Only for a class that is one of those; the core classes need none.
- **Moves between fields stay with the core classes**: a drag starts or lands only on an exact `InputfieldFile` / `InputfieldImage` (one selector, `CORE_FIELD` in `fields/file.ts`, also used by `files-move.ts`). A subclass may save its files its own way.
- **A file item rendered on its own** (`InputfieldFile::renderItem`, also in subclasses) gets the same inline-script treatment as a wrapper's output: the request's nonce for core's known scripts (ADR 0020). Core's items carry no script, so for core nothing changes.
- Checks: the smoke test stamps a borrowing subclass, one without the key, core itself and a non-file class; `tools/native-check.js` drives `Bridge.sortable` (sort, nested isolation, `enabled()`, cleanup) and starts a borrowing File and Image subclass through `Bridge.Inputfields.init()` without jQuery (the probe is phlppschrr's, adapted).
- `runtime.js` + index chunk: 15358 B gzip of the 15360 B budget. The next addition there needs a raise.

## AdminThemeBridge 0.23.1: no checkerboard around list-view thumbnails (2026-11-02)

Contributed by phlppschrr ([theoretic/bridge#2](https://github.com/theoretic/bridge/pull/2)).

- In an image field's list view the transparency checkerboard filled the thumbnail's padding as well, so opaque images sat in large grey triangles. `fields.css` repeats upstream's checkerboard rule for the thumbnail box but missed upstream's reset for the list view, and printed after `InputfieldImage.css` it won. The reset is back: the image keeps its checkerboard, the padding is clear. Grid and whole-thumbnail views are unchanged.
- `tools/image-file-check.js` checks both: no checkerboard on the list view's thumbnail box but one on its image, and the grid thumbnail keeps it.

## AdminThemeBridge 0.23.0: users' requests: scale in percent, tree pager, links, code (2026-11-02)

- **The scale in percent**, right of the "larger" button: 75 % to 150 %, rounded (112.5 % shows as 113 %). A click goes back to 100 %. Hidden on phones with the scale buttons.
- **A long branch's pagination stays top left** in the page tree. In a branch that scrolls (its scrollbar on the left, a right-to-left box) it sat on the right. It is now sticky: at the top of a branch that scrolls itself, else under the masthead while the page scrolls. Sticky rather than fixed, so it stays with its branch. `ProcessPageList.css` sets its margin with `!important`, so the theme's does too.
- **The fields list's checkboxes show on demand**: the checkbox column and Delete are hidden until **Select**, beside Delete, is pressed; it then reads Done, and pressing it again unchecks every field. The checked ids still go to Delete, Export and Import, as upstream has it. Without the setup script the list stays as upstream prints it.
- **Text links in the link colour**: a link without a class in the content, outside navigation, tabs, the page tree, pagination and headings, and every link in a data table (the name column included), is the primary mixed toward the text colour (`--pw-text-link`: 65 % in light, 80 % in dark; 4.5 to 1 or more on the page with every preset), underlined on hover. With the black preset, whose primary is the text colour, they are always underlined (`--pw-text-link-line`). Description and notes links keep their underline.
- **Code**: inline `<code>` has a muted ground, padding and small rounded corners; `<pre>` a muted ground, a hairline border, padding and rounded corners. Both in the monospace stack as before.
- `theme.css` gzip budget 16 to 16.25 KiB for these.

## AdminThemeBridge 0.22.1: the colour picker shows the colour in use (2026-11-01)

- The swatch of the colour in use has a ring, also when the user has no colour of their own and the site's colour applies. Before, only a colour the user had picked was marked, so with the site's colour nothing was.

## AdminThemeBridge 0.22.0: each user's own colour; neutral input borders again (2026-11-01)

- **Each user picks their own colour** at the end of the user menu: the five presets, each swatch in its own colour for the current scheme, a custom colour (the browser's colour picker, previewed while it moves) and "Site default". The page switches at once. The choice is kept with the user, in the user page's meta data (`AdminThemeBridge.colors`), so it is on every device and in the page before its first paint. The site's colour (Appearance > Colour) stays the default and is what the login screen shows. A new setting, Appearance > "Users choose their own colour", on by default, turns the picker off and makes everyone use the site's colour again.
- The picker saves with a POST to the admin, answered before the Process runs (`bridgeColors=1`, `variant`, `color`, the CSRF token). Its script is a runtime chunk loaded on the first pick; rich text editors follow a colour change as they follow a scheme change (`pw-variant-change` on document).
- **Input borders are neutral again** (`--input` `#e5e5e5`, and the light 15 % edge in the dark scheme), as before 0.20.1. The darker 3:1 edge of 0.20.1 is reverted: the owner's call. The colour never depended on the variant.
- `theme.css` gzip budget 15.75 to 16 KiB for the picker.

## AdminThemeBridge 0.21.1: no full icon font on every screen (2026-11-01)

Found by the benchmark rerun of the 2026-11-01 audit. The user menu's "smaller" button (`fa-search-minus`) was missing from the Font Awesome solid subset: the theme passes the icon's name bare to a helper, which the build's code scan does not see. Every admin screen therefore fetched the full solid face, 158 kB, on top of the 22 kB subset. `runtime/fa-icons.txt` now lists both scale icons, the subsets are cut again, and the smoke test checks that the two code points are in the subset.

Lighthouse on the atispro sandbox (desktop, median of 3, four screens), before and after: fonts 225 to 71 kB per screen, Largest Contentful Paint 1.0 to 0.9 s, score 96 to 97. The README table is from this run.

## AdminThemeBridge 0.21.0: one asset plan, shared helpers, type-checked classic scripts (2026-11-01)

From the 2026-11-01 audit (AR1, AR2, AR3, AR5). No change in what a page gets: the head of five screens was compared byte for byte before and after.

- **The head is an asset plan**: `AdminThemeBridge::assetPlan()` returns an `AdminThemeBridgeAssetPlan` with every URL in print order, the font and module preloads and which scripts are deferred; `_head.php` only escapes and prints it. `headPlan()` is now three steps (`headStyles()`, `headScripts()`, `headClientConfig()`) and keeps its array for copies of `_head.php` in `/site/templates/AdminThemeBridge/`. New `themeAssetUrl()` gives a built file's URL with its cache buster.
- **Properties in one place**: the module file declares every property before its methods, the deferred script list among them; the smoke test fails when a trait declares a property or a constant.
- **Shared helpers**: `stripQuery()` and `localScriptPath()`; one cached verdict path (`scriptVerdict()`) for "needs jQuery" and "names UIkit"; one parser for the native overrides setting; one place for an image field's portrait size limits. In the browser, the classic scripts take `$`, `$$` and `flash()` from `ProcessWireAdminTheme` instead of six copies, and the runtime has one `el()` and one file name reader (`util/dom.ts`).
- **The classic scripts are type-checked**: `runtime/tsconfig.classic.json` checks `src/classic/*.js` with their shared globals declared in `runtime/types/classic.d.ts`, as a build step. The fixes it asked for change no behaviour (string values for range inputs, `location.href`, declared fields).
- **`tools/ci.sh`** runs PHP lint, the runtime build, the smoke test, the browser checks (with `PW` set) and the conformance suite, and exits with the number of failed steps. `tools/lib/sandbox-ids.php` gives it the fixture pages' ids. The enforced CSP pass (`tools/csp-check.js --enforce`) is one of its browser checks, as ADR 0020 asked.
- Tools: `conformance/run.php` fails a run in which no screen rendered under either theme (another program's server on the port passed as 241 "same failures"); `tools/gate1.sh` no longer takes a running server for a dead one when `MSYS_NO_PATHCONV=1` is set.

## AdminThemeBridge 0.20.2: translated words, one rule for asking (2026-11-01)

From the 2026-11-01 audit (UX6, UX7).

- **The runtime's own words are translatable**: the image size slider, "Add" in the tag input, the date picker's month, year, hour, minute and second selects, an error without a message in the page picker, and the upload messages used when the file field gives none. New runtime labels: `thumbSize`, `add`, `month`, `year`, `hour`, `minute`, `second`, `error`, `badExt`, `tooBig`.
- **One rule for asking before the trash**: several pages always ask, whether they come from the menu of selected rows or from a drop on the Trash; one page asks while "Warn before risky actions" is on. A drop of several pages on the Trash asked only with the setting before.

## AdminThemeBridge 0.20.1: keyboard moves, less motion, touch, clearer edges (2026-11-01)

From the 2026-11-01 audit (UX2 to UX5).

- **The page tree from the keyboard**: Alt+Up and Alt+Down on a row's title move it one place among its siblings, with the selected rows of its list, and save it as a drop there would; the row keeps the focus.
- **Selections from the keyboard**: with the focus on an item, or a link or button in it, Ctrl+Space adds or removes it and Shift+Space selects the range from the last item toggled (file rows, image tiles, page tree rows). Ctrl+A works in a list that has the focus, not only in the one last clicked.
- **Reduced motion**: when the system asks for less motion, the runtime's flashes, fades and smooth scrolls are left out too, not only the CSS transitions (repeaters, asmSelect, icons, the page table, collapsed fields opened by a link, the Lister, logs, the template editor, link and image dialogs).
- **Touch**: a finger starts a drag in a sortable list after a 400 ms hold, as in the page tree, so a swipe over a long list scrolls the page again (asmSelect lists blocked it). The repeater's drag handle still drags at once.
- **Control edges at 3:1** against the background (WCAG 1.4.11): the `--input` token, the border of text inputs, selects and checkboxes, is darker in the light scheme (`#8c8c8c`) and lighter in the dark one. `--border`, used for dividers, is unchanged.
- **One stacking scale** (`--pw-z-*` tokens): the menu of several selected page rows sits over the notices instead of under them; the date picker takes its level from the scale.
- Field labels can be selected and copied again; only the headers that open and close their field are not selectable.
- The `theme.css` gzip budget goes from 15.5 to 15.75 KiB for the stacking scale.

## AdminThemeBridge 0.20.0: dialogs, the drawer and tabs from the keyboard (2026-11-01)

From the 2026-11-01 audit (UX1). Checked in a browser by the new `tools/a11y-check.js`.

- **The dialog** gives its page the focus once it has loaded, so Tab starts inside it. Its close button, Escape and a click on the backdrop now ask first when the page in it holds a form with unsaved changes; the page's own leave warning then stays quiet. Escape pressed while the focus is in the page closes the dialog too; it did nothing before. A click on the dialog's padding no longer counts as the backdrop.
- **Every dialog has a name**: the choice dialog (the repeater's copy and paste), the files move dialog, the lightbox (the image's title, else "Image", with its place in a gallery) and the Debug Mode Tools panel. The panel's sections open from the keyboard too.
- **The mobile menu** is a disclosure: opening it focuses its first link, Escape closes it and gives the focus back to the menu button, and the focus leaving it closes it.
- **WireTabs** (the page editor's tabs and every Process that uses them) and **language tabs** are tab lists for screen readers: tab roles, the selected tab, the panels they control. Left and Right, Home and End move between the tabs and open them, as in `<pw-tabs>`.
- **Names for controls that show only an icon**: the image field's three view buttons (pressed while on), the arrow next to a Save button, the remove sign of an asmSelect item, the tag remove sign, the date picker's calendar button, the page table's trash icons; the repeater's drag icon is hidden from screen readers (Alt+Up and Down sort the items), and its controls keep a name when the field's labels are missing. The tag input is a combobox with its list of suggestions.
- New runtime labels, translatable with the theme: `image`, `remove`, `moreActions`, `imageViewList`, `imageViewLeft`, `imageViewGrid`, `pickDate`.
- Gzip budgets raised for this work (`runtime/scripts/check-css.mjs`): `runtime.js` with its index chunk from 14,848 to 15,360 B, `main.js` from 12 to 12.5 KiB, the classic scripts together from 43.5 to 45 KiB.

## AdminThemeBridge 0.19.0: faster on the server (2026-11-01)

From the 2026-11-01 audit (PF1, PF2). Profiled with Xdebug on the atispro sandbox: Bridge drew far less in the browser than Uikit, but took longer on the server. Most of that was the main menu, built from every admin page and module on each request.

- **The main menu is kept in the session**, as AdminThemeUikit keeps its own, and dropped when an admin page is saved, the user's language changes, or modules are refreshed, installed or uninstalled. The current section is marked on each request.
- **The runtime's labels are kept in the session** per language: about sixty translation lookups less per request.
- Smaller savings on every request: the script-to-file lookups and the component class checks are remembered per request; a data table that cannot sort skips the backtrace that names its maker.
- In the browser, a node that only moves (each step of a drag, a table sorted by its header) is no longer treated as new content: no re-initialisation of the fields around it, no clean-up pass, no UIkit scan.

Server time to first byte, median of seven requests, sandbox server (PHP's built-in, single-threaded):

| Screen | 0.18.6 | 0.19.0 | Uikit |
|---|---|---|---|
| Page editor | 316 ms | 285 ms | 249 ms |
| Fields list | 204 ms | 171 ms | 150 ms |
| Page tree | 112 ms | 93 ms | 86 ms |

In the browser the same screens spend 1 to 7 ms on scripts under Bridge, and 30 to 83 ms under Uikit.

## AdminThemeBridge 0.18.6: listeners that outstayed their elements, escaped selectors (2026-11-01)

From the 2026-11-01 audit (BG6 to BG9).

- **The page tree's menu for several pages no longer leaves listeners behind** when the tree is reloaded (the editor's Children tab): each reload used to add another scroll and resize listener to the window.
- **The setup screens' embedded frames keep one size observer each**, instead of one more on every page loaded in them.
- **The image window takes its listener off the editor's fields once it ran.** It stayed on every field of the editor after each image insert.
- **Enter in the image window is blocked only where it would submit the form.** It now adds a line in a description and activates a focused link or button; upstream blocks it everywhere.
- A notice band's pause on hover and focus is set up once per band.
- A request failure that was closed in the notice band is shown again when it happens again; it used to be said once per page.
- Selectors built from a value (a field or option name) are escaped, so a quote in the value no longer throws.
- For developers: `tests/smoke.php` fails on a sandbox without the theme, Bridge CSP or the fixture pages instead of skipping the checks that need them. `docs/contract.md` says how requiredIf marks a field: the `required` class, as upstream.

## AdminThemeBridge 0.18.5: no screen stuck after a failure (2026-11-01)

From the 2026-11-01 audit (BG6).

- **A save the browser's own validation stops no longer turns the next save into a classic one.** The in-place save let the next submit through the classic way and forgot to take that back when no submit happened.
- **The Lister shows the answer to the last request.** A slow earlier answer arriving after a newer one used to replace it.
- **The page tree takes clicks again after an answer it cannot use.** A well-formed answer without the expected children left it ignoring clicks until a reload.
- **Escape stops a save that waits for uploads only when no dialog is open**, and the status then says the page was not saved. Closing a dialog with Escape used to stop the save without a word.
- **Adding an item to one repeater no longer blocks the others** for half a second.
- Content that went away while its request ran (a repeater item removed, a field reloaded) is left alone when the answer arrives.
- A field reload that fails is said in the notice band, not only in the console. The selector field's autocomplete clears its spinner whatever happens.
- Promises that could fail without a handler (lazy chunks, dependent page selects, the page list select's label) now report through the same notice.

## AdminThemeBridge 0.18.4: Trusted Types, an enforced policy on native screens (2026-11-01)

The Trusted Types part of ADR 0020, with the runtime items of the 2026-11-01 audit (SE6). Sites without a policy see no change.

- **Every HTML string the theme and the runtime write goes through one Trusted Types policy, `bridge`.** About 130 writes (innerHTML, insertAdjacentHTML, parsed documents, script text and script URLs) now pass `ProcessWireAdminTheme.trusted`, or the runtime's `util/trusted.ts`, which uses it. The policy lets everything through for now, so a sanitiser has one place to go. Without Trusted Types, or where the site's `trusted-types` directive does not list `bridge`, nothing changes. Clearing an element no longer writes an empty string, and text is written as text.
- **An enforced policy works on every screen without the legacy stack.** `tools/csp-check.js --enforce` passes in Chromium and Firefox on the page tree, the page editor, the Lister, Add New, fields, templates, logs, modules, users, roles and the profile. The browser checks of the page editor, saves, files and images, repeaters, the page tree, Setup, the image window and the other screens pass with Bridge CSP enforcing. Screens that load the legacy stack still break under an enforced policy, as the README's new Content-Security-Policy section says, and so does a legacy field that loads it late on a native screen.
- **The module list's Delete and Install ask in the theme's dialog.** Core asks with inline `onclick` handlers, which an enforced policy drops without a word, so Delete would remove a module's files without asking. On screens with the theme's setup script they become data attributes, and one listener asks before the click acts. ProcessRole's inherited permissions keep refusing a click the same way.
- **No `document.write` any more.** When a save answers with something other than the screen (an error page, a confirmation), the page shows the answer without running its scripts.
- Values that went into markup unescaped are escaped: the date picker's month and day names and button labels, the image upload's labels and preview address, the icon picker's option value, the image editor's crop preview address. HTML in a message is stripped in an inert document, where an `<img onerror>` cannot run.
- The dialog opens web pages only: a `javascript:` or `data:` address is refused.
- The theme's cookies (tabs, the module list's section) are encoded and `SameSite=Lax`, `Secure` on https.
- The selector field's inline `onclick` and the tag field's `javascript:` link are gone.
- For module authors: `ProcessWireAdminTheme.trusted` (`html`, `script`, `scriptURL`, `parse`, `text`) and `ProcessWireAdminTheme.setCookie()` (`docs/contract.md` 4.1).
- For developers: `npm run build` runs `runtime/scripts/check-sinks.mjs`, which fails on a sink written past the policy, a `document.write`, an inline handler or a `javascript:` URL in the sources. `tools/csp-check.js` fails on inline handlers and Trusted Types violations on native screens, and takes `--enforce`. The size budgets of `runtime.js` (14848 B), `page-save.js` (4 kB) and the classic scripts (43.5 kB) are raised for the wrapped writes.
- **Bridge CSP 0.1.2 enforces only where it can.** In enforce mode a screen that loads the legacy stack, the login screen among them, gets the policy report only, so an enforced policy cannot lock anyone out; the policy now goes out once the Process ran. Its settings say where enforcing still breaks.

## AdminThemeBridge 0.18.3: smaller fixes on the server side (2026-11-01)

From the 2026-11-01 audit (SE6, BG2 to BG5).

- **Add New's quick add (setting "Step 2 if template auto-selected") works only for a navigation from this site.** It creates a page on a plain address. A request from another site, such as an image tag pointing at it, now gets the Add New form instead, as without the setting. The theme reads the browser's fetch metadata, or else the referrer.
- **The `lang` attribute of the page is escaped**, and its translation is now looked up where the language tools file it (translate "en" in `lib/AdminThemeBridgeShell.php`).
- **User menu items print only real attribute names.** Core lets a module add `href`, `target`, `class`, `id`, `data-*` and `onclick` to an item; a key with other characters in it is now left out. `onclick` stays, as core documents it, but a Content-Security-Policy without `'unsafe-inline'` blocks it.
- **Another admin theme's assets are recognised by its module.** Bridge drops the styles and scripts other admin themes add to every admin page. A module whose name only starts with "AdminTheme" (AdminThemeCustomizer, say) kept nothing of its own before; now only installed admin themes and AdminThemeBoss lose theirs.
- The extended breadcrumbs recognise the page editor when the process field holds the module itself.
- The maximum content width is printed as the settings screen clamps it (0 to 4000 px).
- A new `printScripts` setting takes effect within the same request.
- An AJAX request for a field inside an AJAX-loaded fieldset is no longer taken for a placeholder, as core decides it.
- `tests/smoke.php` now watches more core strings the theme relies on: the search form, the debug panel, the login inputs and the window title.

## AdminThemeBridge 0.18.2: moves between file fields ask what saves ask (2026-11-01)

From the 2026-11-01 audit (security, SE3).

- **A move between file fields is checked as core's own AJAX saves are.** Besides the editable fields, demo mode, the lock and the token, it now asks `ProcessPageEdit::ajaxEditable()` for the page and for both fields. A site that narrows AJAX edits with a hook narrows moves too.
- **A swap checks the file going back** as a move the other way: `moveFileAllowed()` is asked for it as well, and an image going back to an image field is resized to that field's maximum as an upload would be.
- **A hook that throws in the middle of a move leaves the page's output formatting as it was.**
- **The answer no longer carries raw error text.** A refused move says why in the theme's words; a database or file error goes to the log, and the editor says the move failed. A refusal by permission answers with status 403.

## AdminThemeBridge 0.18.1: the nonce means what it says (2026-11-01)

From the 2026-11-01 audit (security, SE1 and SE2). Sites without a Content-Security-Policy see no change.

- **Core's inline scripts are known by their whole text.** 0.18.0 put the nonce on any inline script that only began like one of core's (the repeater's config, the submit dropdown, the LanguageTabs line, any `$(document).ready(…)` on a native screen, the vex and CKEditor lines, the data table line). Markup injected into a form that started its script the same way was vouched for. Each known script is now matched from start to end, allowing only what core puts in it (an id, a field name, a JSON value). Others get no nonce, also when the theme rewrites their jQuery `ready()` call.
- **Scripts of HTML loaded later run only with their response's nonce.** An AJAX field, a repeater item, Lister results and the in-place save run the inline scripts that came with them. Under a nonce-based policy with `'strict-dynamic'` a copy made by the theme's script ran whatever it said. On a page with a nonce, a script now runs only when it carries the nonce of the response it came in (the `X-Bridge-Nonce` header, or the saved page's own meta), and the copy gets the page's nonce. Others are skipped with one console warning. The Lister's script part follows the same rule.
- **The legacy stack, when it loads late, gets the page's nonce** on each of its script tags.
- **A failed pattern breaks nothing any more.** A regular expression that hits PCRE's backtrack limit on a large page returned nothing, which emptied the head's extra markup or a data table. It now leaves the markup as it was. A script scan that fails answers "needs jQuery" for that request and is not kept in the cache, where a wrong verdict used to stay.
- **Bridge CSP 0.1.1 adds its header next to a site's own policy** instead of replacing it; the browser enforces both. Its settings say so.
- For module authors: an inline script in markup that arrives over AJAX needs `$adminTheme->nonceAttr()` too, `<script src>` included (`docs/contract.md` 2.1). `ProcessWireAdminTheme.nonce()` returns the page's nonce.
- For developers: Setup > Bridge demo > csp/ (ProcessBridgeDemo 0.2.0) loads a field over AJAX holding one script with the response's nonce and one without, and `tools/csp-check.js` checks that only the first runs under the policy and both run without it. The size budgets of `runtime.js`, `main.js` and the classic scripts are raised as ADR 0020 planned.
- `tools/page-edit-check.js` K follows 0.12.0 and 0.15.0: a save during an upload waits, and a second click asks in the theme's dialog.

## AdminThemeBridge 0.18.0: a nonce for a Content-Security-Policy (2026-11-01)

First step of Trusted Types and CSP support, from [issue 1](https://github.com/theoretic/bridge/issues/1). Decision in `docs/decisions/0020-trusted-types-and-csp-nonce.md`. Sites without a policy see no change.

- **New hookable `AdminThemeBridge::nonce()`.** It returns `''` unless a site hooks it to return the nonce its `script-src` policy carries. With a nonce, the theme puts it on every script, style and module preload it prints, on the script tags of core and modules in the head, and on the core inline scripts it knows on native screens. It also prints `<meta property="csp-nonce">` and sends an `X-Bridge-Nonce` header, also with AJAX fragments. Unknown inline scripts never get the nonce.
- **New optional module Bridge CSP** (`modules/BridgeCsp/`). It makes a random nonce per request, gives it to the theme, and sends the policy: off (the default), report only, or enforced. The default policy needs the nonce with `'strict-dynamic'` for scripts and requires Trusted Types with the policy name `bridge`. It applies only to admin pages shown with Bridge.
- Under the report-only policy, no native screen reports a blocked script. Trusted Types are reported but not satisfied yet: the theme's scripts still write HTML strings, which 0.18.1 routes through the `bridge` policy. Use report only until then; enforcing now breaks the native screens. **Do not enforce yet** for a second reason too: core's module list asks before Delete and Install through inline `onclick` handlers, which an enforced policy blocks without a word, so those buttons would act without asking. 0.18.1 replaces them. Screens that load the legacy jQuery stack, CKEditor, TinyMCE or third-party modules keep reporting.
- For module authors: `$adminTheme->nonceAttr()` returns ` nonce='…'` or nothing, for inline scripts a module prints (`docs/contract.md` 2.1).
- For developers: `tools/csp-check.js` opens the admin under the report-only policy and lists every violation by screen. It fails when a native screen blocks a script. `tools/sandbox-csp.php` switches the sandbox's mode.

## AdminThemeBridge 0.17.0: data tables sort from 10 rows (2026-10-30)

- **New setting: Datatable sortable rows threshold** (Features, default 10). A data table sorts by its column headers only when it has at least this many rows; a shorter table shows no sort arrows and its headers are plain. This holds for every table, also those a module made sortable itself. A table split into pages counts the rows of its page. Set 0 to sort every table as before (core tables still need two rows).
- For module authors: `AdminThemeBridge::getDataTableSortRows()` returns the setting; `___sortableDataTable()` takes it into account before its hooks run, so a hook after can still opt a short table in.

## AdminThemeBridge 0.16.0: drag a page in the tree, no Move button (2026-10-30)

- **Pages in the tree are moved by dragging them, and the Move button is gone.** Press a page's title and drag it to its new place: between other pages, into an open page, or onto the trash (which asks first, as before). A click that does not move still opens or closes the page. On a touch screen, hold the title for a moment, then drag; a swipe still scrolls. Only pages that had Move before can be dragged (not the home page, nor pages you may neither sort nor move).
- **Selected pages are dragged together**: drag any selected page by its title and the others come along, as before with Move. Move is gone from the menu for several pages too. A press on a page's blank part still draws the rubber band, and Ctrl, Cmd or Shift with a click still select.
- A page dropped where it was saves nothing.
- With the legacy jQuery stack loaded on a screen, the tree is core's own and keeps its Move button.

## AdminThemeBridge 0.15.3: Copy for several pages copies each of them (2026-10-30)

- **Copy in the menu for several selected pages copies every one of them**, each as its own Copy would: a page without children is copied at once (an unpublished "(copy)" next to it), and for a page with children core's copy form opens (title, name, whether to copy the children), one page after another with Next page. The menu used to take the first selected page's kind for all, so a selection holding both kinds failed for some pages. Other actions are decided page by page the same way.

## AdminThemeBridge 0.15.2: no Edit in the menu for several pages (2026-10-30)

- **The menu for several selected pages in the tree no longer offers Edit**: pages are edited one at a time. Edit a page from its own menu, or with a plain click on it. The other actions (Move, New, Hide, Unpublish, Trash and the other extras) stay.

## AdminThemeBridge 0.15.1: rubber band beside the page tree (2026-10-30)

- **The page tree's rubber band starts beside the tree too**: a press in the empty space to the left or right of the tree, anywhere across the window but between the tree's top and bottom, draws the band, as a press on the tree's background does. Ctrl or Shift adds to the selection, a click there clears it. Links, buttons, the masthead and other lists keep their own clicks; above and below the tree nothing changes.

## AdminThemeBridge 0.15.0: a warning before risky actions (2026-10-30)

Decision in `docs/decisions/0019-risky-action-warnings.md`.

- **Warn before risky actions** (Features, on by default): before something is lost for good, a dialog says what goes, when, and whether it can be undone. Cancel has the focus; the red button names the action. It asks before:
  - a file or image replaces the one in a single-file field (dropped or chosen). The dialog says whether the old one goes when you save or right away, with the field's overwrite setting;
  - an upload overwrites a file of the same name in a field with overwrite on;
  - an image dropped on the big image of the edit panel replaces it;
  - Save and Replace in the image editor; Delete Checked in the variations window;
  - B&W, Sepia or Reduce 50% (they replace the original pixels at save);
  - a comment set to Delete; Uninstall (or Remove from the database) in a module's settings;
  - a published page saved under a new name when PagePathHistory is not installed (the old address stops working);
  - Trash in a page's menu in the page tree, or a page dropped on the Trash;
  - images moved to a plain file field (their sized copies are deleted);
  - a new, unsaved repeater item removed after something was entered in it.

  It works the same with and without the legacy script stack.
- **The theme's other confirmations use the same dialog**, whatever the setting: Trash for several selected pages, leaving a page with unsaved changes in the page-by-page dialog, saving while an upload runs, refreshing the Lister with unsaved edits, the role permission box, and `ProcessWire.confirm` on pages without jQuery.
- For module authors: `Bridge.confirm(opts)` asks with the theme's dialog, and `Bridge.guard(opts)` asks only while the setting is on. Both return a promise and also take callbacks.

## AdminThemeBridge 0.14.1: one menu for several selected pages (2026-10-30)

- **Selected pages in the tree read as one block**: next to each other, they share one band with rounded ends. The band's edges were cut off at the sides; they now show.
- **One menu for the selection**: with two or more pages selected, hovering any of them shows one menu for all of them, after their titles and centred on the band. The pages' own menus stay hidden meanwhile. It has the same actions as a page's own menu except View; an action that only some of the pages have shows how many.
- **Its actions apply to every selected page**: Hide, Unhide, Unpublish, Lock, Copy and the other extras run page by page, and the pages stay selected (Trash asks first). Edit (and New) open the pages one after another in the dialog, with a Next page button; closing the dialog ends the round.
- **Move from that menu makes the whole selection draggable**: press any of the selected pages and drag; they all go.

## AdminThemeBridge 0.14.0: select several items, drag them together or to another field (2026-10-30)

Decision in `docs/decisions/0018-multiselect-and-moves-between-fields.md`.

- **Select several items** of a file field, an image field or the page tree, as in a file manager: Ctrl+click (Cmd+click on a Mac) adds or removes one, Shift+click selects a range, a rubber band from the empty part of the list selects what it touches. Esc or a click outside clears the selection, Ctrl+A selects the whole list. A plain click still does what it did (an image's editor, opening a page in the tree).
- **Drag the selection together**: files and images sort as one block, in their order. The delete box or trash of a selected item marks every selected one. Alt+Arrow on a focused item moves its selection too (file rows; image tiles take no keyboard focus yet).
- **Move several pages at once** in the page tree: Move on a selected page moves all selected pages. A page the server refuses (a parent that takes no children, a missing permission) goes back where it was, and you are told once why.
- **Drag files and images to another field of the same page**: the field under the pointer shows whether it takes them (a ring), takes some of them (an amber ring) or none (a red ring). Where they would land is marked. The move is saved at once, with the files' unsaved descriptions and tags; files keep their names and dates. A field takes what it would take as an upload: its file types, its number of files, an image field's minimum size (larger images are resized, or refused where the field says so). An image moved to a file field becomes a plain file; a file that is an image can go to an image field.
- When not everything simply moves, a dialog says what happens to each item first. A single-file field that holds a file offers Replace (the old one is deleted), Swap (it goes to the other field) or Leave.
- Fields inside one repeater item exchange files the same way. Moves between the page and a repeater item are not offered yet.
- For module authors: `AdminThemeBridge::moveFiles()` does a move from PHP; `moveFileAllowed()` can refuse one; `filesMoved()` runs after one (`InputfieldFile::fileAdded` does not). Fields send `pw-files-moved`.
- Fixes found on the way: a cancelled drag (Esc) restores the order; the page tree puts a refused move back instead of leaving it in the wrong place.

## AdminThemeBridge 0.13.3: no dotted or dashed borders (2026-10-30)

The dotted and dashed lines the admin still drew are gone; each element got its own look:

- **A file dragged over a file or image field**: the dashed frame is a solid ring inside the field's rounded edge, on the same tinted background.
- **Data tables on a phone**: the dotted line between the cells of a row is solid, in the colour of the row lines on wider screens.
- **The gap a dragged image leaves** (image sorting with the legacy script stack): the dashed outline is gone; the gap is a tinted tile like the dragged page in the page tree.
- **The image crop tool's grid**: faint solid lines instead of dashed ones.
- **Empty key and value slots in a JSON field**: a solid outline with rounded corners instead of a dashed one.
- Image tiles and hidden images had a dashed border in a transparent colour; it is solid now (nothing changes on screen).

Rich-text editors (TinyMCE, CKEditor) keep their own dashed and dotted guides in the edited content (tables without borders, preformatted text).

## AdminThemeBridge 0.13.2: settings in four groups (2026-10-30)

- **The theme's settings are grouped**: Users (use for the login screen, change users to this theme by role), Appearance (colour, colour scheme, logos, maximum content width), Features (extended breadcrumbs, save without reload, step 2 if template auto-selected) and Legacy (legacy script stack, UIkit, scripts that never wait, native or legacy per class). Setting names and values are unchanged.

## AdminThemeBridge 0.13.1: dragged page tree item (2026-10-30)

- **The page tree item you drag is a rounded band one row high**: it had a dashed outline and was 20px high (upstream's `height: 1em`), so the Cancel button hung out of the coloured background and the content sat off centre. The dashed outline is gone; the band has rounded corners, room for the Cancel button and its content centred, and the title stays in line with the rows around it. The gap left by a legacy (jQuery UI) drag gets the same band.

## AdminThemeBridge 0.13.0: Add New skips the template step (2026-10-30)

- **New setting "Step 2 if template auto-selected"** (Appearance, off by default): when every page under the parent uses one template, or the parent allows only one, Add New creates the page with that template and opens it in the page editor, without the Add New form in between. A notice names the template and why it was chosen, and says where to turn this off (linked to the settings for superusers). It uses upstream's quick add: the page starts unpublished, its name is a placeholder (`untitled-…`) replaced from the title on the first save, and one left without saving goes to the trash after a day, the next time a page is added this way. A template chosen in the link (Add New shortcuts, Save + Publish + Add Another), the user screens and parents listed in `$config->pageAdd['noSuggestTemplates']` keep the form; parents with a name format for children keep upstream's own quick add.

## AdminThemeBridge 0.12.1: image tiles: thinner deletion frame, rounded buttons and overlay (2026-10-30)

- **An image marked for deletion gets a 2px red frame**: the tile's whole padding (about 6px) turned red, upstream's way. The tile now keeps its own background with a 2px red ring on its edge; the trash button stays red. The list view keeps its red row.
- **Rounded buttons on image tiles**: the trash button (and the other buttons on a tile) had square corners; they now have the theme's small radius.
- **Rounded hover overlay on image tiles**: the dark veil over a hovered image (and the selection ring and deletion tint drawn on the same layer) had square corners; it now has the theme's small radius.

## AdminThemeBridge 0.12.0: save waits for uploads (2026-10-29)

- **A save waits for uploads and other requests of the page**: Save clicked while files were uploading asked "Are you sure? An upload is currently in progress" and, if you said yes, posted the form the classic way, which cut the upload off. Now the save waits until the uploads, a repeater item being added, an AJAX-loaded field and any other request to the edit screen are done, then saves (in place, or the classic way where that is set). The button shows a spinner meanwhile; a second click saves at once (with the old confirm), Escape stops waiting. Works in the page editor (users, roles and permissions included), the field, template and module editors and the profile, with or without the legacy stack, from the head button copies too and in modal windows. Delete does not wait. New script `scripts/save-wait.js`; new label `saveWaiting`.
- **Image uploads: no spinner, a progress bar in your colour**: the spinning loader over an image being uploaded (or resized first) is gone; the strap along the bottom of its tile, upstream's fixed green, now shows the upload's progress in the primary colour of your theme variant on a tint of it, with bottom corners rounded like the thumbnail, and turns red on an error. Native and legacy image fields alike.
- The classic scripts' total gzip budget is 42.25 KiB (was 42 KiB) for `save-wait.js`.

## AdminThemeBridge 0.11.10: extras chevron centred (2026-10-29)

- **The page tree's extras chevron is centred in its pill**: when open, upstream gave the flipped icon 2px and 3px side margins, so it sat 1px left of centre and the pill grew 5px; the glyph also sat 1.5px high. It is now centred whether open or closed, and the pill keeps its width.

## AdminThemeBridge 0.11.9: focus outline back to 2px (2026-10-29)

- **The outline ring on links, tree items and buttons is 2px again**: at 1.5px, browsers round it down to 1px on screens at 100% or 125% scaling, half the old width. The halo around inputs, buttons and pills stays at 2px (was 3px before 0.11.8), so both rings now have the same width.

## AdminThemeBridge 0.11.8: thinner focus ring, skip link shows where it lands (2026-10-29)

- **Thinner keyboard focus ring**: links, tree items and buttons with an outline ring get 1.5px instead of 2px; inputs, buttons and pills with a halo get 2px instead of 3px. Both widths are tokens, `--ring-width` and `--ring-halo`. Browsers round widths down to whole device pixels, so on a screen at 100% scaling the outline draws 1px.
- **Skip to content shows where it lands**: the link only moved the starting point of the next Tab, with nothing on screen, so you knew where you were only after pressing Tab again. It now focuses `<main>` and rings the page head (breadcrumbs, head buttons, title) until the focus moves on; the next Tab goes to the first control in it. The URL keeps its hash (WireTabs reads it).

## AdminThemeBridge 0.11.7: arrows on cores before 3.0.265 (2026-10-28)

- **Breadcrumb separators, submenu arrows and page tree carets show on cores before 3.0.265**: those cores have no `$config->adminIcons`, so the admin loads Font Awesome 4.7 and the theme's own glyphs, which named only the Font Awesome 6 font, came out as empty boxes. They now fall back to the Font Awesome 4 font, which has the same code points. Sites on 3.0.265 or later always got Font Awesome 6 and are unchanged.

## AdminThemeBridge 0.11.6: nesting on phones, FieldsetPage (2026-10-28)

A sweep of every core field that nests (fieldsets in fieldsets, repeaters with depth in repeaters, FieldsetPage, page tables) and the core forms that nest fieldsets, at desktop and phone widths.

- **FieldsetPage has no frame inside its frame**: its single item, whose header upstream hides, drew a card of its own with no label; its fields now sit in the field's card as in a fieldset.
- **Repeater item controls no longer cover the label on touch screens**, where they always show: they sit beside the label, which shortens with an ellipsis, or on a line of their own when the label would get less than 6em. Mouse screens keep upstream's controls on hover.
- **Deep nesting keeps usable widths on phones**: cards inside fieldsets and repeaters keep 10px of padding instead of 16px, and each repeater depth level indents 16px instead of 50px (the inline indent, written by the runtime and by upstream, is overridden). At the deepest point of the new fixture, inputs went from 37px to full width.
- **Checkbox tables wrap their labels on phones**: a role's template permissions ran past their card, since upstream keeps those labels on one line.
- The theme.css gzip budget is 15.5 KiB (was 15 KiB).
- `tools/sandbox-fixture.php` adds `/bridge-nesting/`: fieldsets in fieldsets with columns and a collapsed one, a repeater with depth whose items hold a fieldset and a nested repeater with depth, and a FieldsetPage holding that repeater in a tab.

## AdminThemeBridge 0.11.5: nested repeater items, even tree focus ring (2026-10-28)

- **Nested repeater items start at their indent**: the depth indent is the item's inline left padding (upstream's, Repeater Matrix's too), which sat inside the card, so the frame spanned the full width with an empty strip on the left. An item with depth now draws its card on the header and content instead, as upstream clears the item's background for the same reason.
- **Collapsed repeater item headers are rounded all round**: a more specific header rule kept their bottom corners square.
- **The page tree's focus ring is even on items without children**: they kept the caret's room inside the link, so the ring had a wide left side; it is now a margin outside the link, and labels still line up.

## AdminThemeBridge 0.11.4: tree focus, Tab in tag fields, smaller notice band (2026-10-28)

- **The page tree's keyboard focus ring is whole and rounded**: a branch that limits its height clipped the ring's left side; it now keeps 4px for it, taken back from its indent, so rows do not move.
- **Tab leaves a tag field** (InputfieldTextTags, and the tags of file and image fields): with an option highlighted it still takes it, then moves on to the next field instead of keeping the focus.
- **A screen without notices has a narrow band** above the title (Setup, the page tree, listings): 32px instead of the reserved notice row. Closing or auto-hiding notices keeps the band, so the page never jumps; the page, field, template, module and profile editors keep it too, since their save brings the "Saved" notice in without a reload.
- **InputfieldPageListSelect**: the page's icon and status icons have room around the title, and Change no longer has a separator and a gap before it. **InputfieldPageListSelectMultiple**: the chosen pages and Add line up with the label (no list indent).
- **Sort arrows on table headers** are visible before a column is sorted.

## AdminThemeBridge 0.11.3: the menu toggle next to the logo (2026-10-27)

- **The menu toggle sits next to the logo** on small screens and whenever the top bar folds into the drawer, instead of at the right beside the display controls; the controls, user menu and search stay on the right.

## AdminThemeBridge 0.11.2: the rest of the audit plan (2026-10-27)

The items the 2026-10-27 audit plan listed that earlier releases left open.

- **Script verdict cache pruning works again**: since 0.9.9 its keys carry the file size as well, and pruning split them at the wrong `|`, so old verdicts piled up in the cache. Now the newest verdict per file is kept and verdicts for deleted files go, for the jQuery and the UIkit checks alike.
- **Each field is judged native or legacy once per request**: the render pass reuses the verdict of the ready hook instead of asking again.
- **The date picker's Today and Done** are translated (theme labels).
- **The head's asset plan is a method**: `AdminThemeBridge::headPlan()` (`lib/AdminThemeBridgeHead.php`, the tenth trait) decides styles, scripts, their order and the client config; `_head.php` only prints.
- **The core strings the theme depends on are listed next to the rewrites**: `AdminThemeBridge::upstreamNeedles()`, read by `tests/smoke.php`. The list now also covers the sortable-table seam and the AJAX-placeholder condition `isAjaxPlaceholder()` copies from `InputfieldWrapper`, so a core change there fails the smoke test.
- The UIkit setting has its own mode constants (`uikitAuto`, `uikitAlways`; stored values unchanged); a docblock that described the wrong method is back on its own.

Checked and left as they are: the head's second other-theme check when printing (one regular expression per URL, a guard against late additions), the login screen's stylesheets (cached after the first visit, and login extensions may use them), the inline `maxWidth` style, and `BridgeBootstrap::version` (public).

## AdminThemeBridge 0.11.1: light field borders again (2026-10-27)

- **Text inputs, selects, textareas, the search box, the login fields, selectize and inline editors** have the light border they had before 0.10.0 again, the line of the WYSIWYG editors and buttons. 0.10.0 had darkened them to a 3:1 edge (WCAG 1.4.11); the owner prefers the lighter look. Field edges keep their own token, `--pw-input-border`, so a site that wants the stronger edge sets it alone (for example `color-mix(in srgb, var(--foreground) 45%, var(--background))` in its admin CSS). The darker muted text from 0.10.0 stays.

## AdminThemeBridge 0.11.0: interface scale, display controls, settings per user (2026-10-27)

Asked for by the owner after the audit.

- **Interface scale**: two buttons left of the user menu make the whole admin smaller or larger, in steps from 75 % to 150 %. The scale is the root font size, and the theme's CSS now sizes everything in rem: text, spacing, controls, the masthead, dialogs, tables, the page tree (its icons too). A build step converts the sources' px (`runtime/vite.config.ts`); hairlines, border widths and media queries stay in px. The buttons turn off at either end; on phones (480 px and less) they give way to pinch zoom. Stylesheets of core and other modules that size in px keep their size.
- **The colour scheme switch** moved out of the user menu, next to the scale buttons, as an icon button that names the current scheme.
- **Scale and scheme are kept per user, in each browser**: in `localStorage` under a key the server derives from the user id with the site's secret salt (`AdminThemeBridge::prefsKey()`, an HMAC), so two users of one browser keep their own settings and nothing in the key names the user. They apply before first paint, to dialog windows too, and a change shows at once in other tabs and open dialogs. The login screen uses the last user's settings in that browser. The old browser-wide scheme (`pwScheme`) is taken over once.
- For module authors (`docs/contract.md` 4.0): the length tokens are rem; `ProcessWireAdminTheme.cssLength()` reads one in px; `pw-scale-change` fires on a scale change.

theme.css stays within its gzip budget (15,159 of 15,360 B): rem values compress as well as px.

## AdminThemeBridge 0.10.1: the module split by job, shared helpers (2026-10-27)

Fifth release from the 2026-10-27 audit: architecture. No change in behaviour, apart from the page tree fix below.

- **The theme class is split into nine traits** under `lib/` (shell, install health, legacy detection, script classification, inline rewrites, data tables, UIkit layer, components, config); the module file keeps `getModuleInfo()`, the constants, the properties, `init()`, install and uninstall (2,488 lines down to about 500). The class name and every hookable method are unchanged, so hooks such as `AdminThemeBridge::sortableDataTable` keep working. Strings in the traits are translated in their own file (`__('…', __FILE__)`), where the language translator finds them.
- **Runtime helpers in one place**: `util/html.ts` (escaping, six copies before), `util/pw.ts` (`ProcessWire.config` and the admin URL).
- **A field widget or component that fails to load** says so in a translated notice.
- **Page tree**: while a branch is dragged on a page without the legacy stack, branches are no longer cut to the screen height; the rule looked for a class nothing sets.
- **`tools/bootstrap-htaccess.php`**: writes the `.htaccess` for a layout from `bootstrap/` from the installation's own `htaccess.txt`, with every rule pointed at the real site and core directories (`app/`, `vendor/processwire/wire/`) and PHP under `vendor/` blocked. Copied unchanged, upstream's rules name `site/` and `wire/` and protect nothing in such a layout.
- Unused `closeLightbox()` removed.

Left as they are, on purpose: the hover classes the runtime sets in script (upstream's `ui-state-*` classes, which module CSS targets), and the four screen scripts that stay classic scripts rather than runtime chunks.

## AdminThemeBridge 0.10.0: keyboard, screen readers, contrast, motion, print (2026-10-27)

Fourth release from the 2026-10-27 audit: UI and accessibility.

**Seeing**
- **Form fields have a visible edge**: text inputs, selects, textareas, the search box, the login fields, selectize and inline editors are outlined at 3:1 against the page in both schemes (WCAG 1.4.11; it was 1.26:1). Buttons, dividers and table lines keep their light line. Muted text on muted backgrounds reaches 4.5:1.
- **A focus ring on every link** and focusable element that had none (nav, tabs, pager, page tree, dropdown items).
- **Reduced motion** (the system setting) stops transitions, animations and smooth scrolling everywhere, not only the page fade.
- **Phones**: data tables shown as rows use the theme's colours (upstream's light-only greys broke dark mode); page tree actions, repeater controls and field toggles have larger touch targets on touch screens.
- **Print**: every tab and every collapsed field is printed, in light colours throughout; dialogs, the lightbox and open pickers are not.

**Keyboard**
- **Dropdowns**: arrows move between the items of a menu, Escape closes it and returns to its toggle, tabbing out closes it; toggles say whether they are open (`aria-expanded`).
- **Collapsible fields** open and close from their toggle icon (Enter or Space).
- **Repeater item controls** (delete, on/off, clone, settings, insert) and the language-tabs toggle are buttons.
- **Every drag-sorted list** (repeater items, files and images, asmSelect, page autocomplete, page table rows) moves the focused item with Alt+ArrowUp / Alt+ArrowDown.

**Screen readers**
- A skip link to the content; the main navigation, breadcrumbs and pagination are named landmarks; the current section is marked (`aria-current`); the search is a search landmark with a named field.
- Notices, server and client, are a live region (`role=status`); a client-side notice can be closed.
- Icon-only links (page tree, edit next to a crumb) have names; a custom logo names its link; the login fields keep their label as name; the user menu toggle without a profile link is a button.
- Dialogs are named by their title (the frame too); the lightbox, the debug panel and the in-place save's error are translated; the page autocomplete is a combobox that tells which suggestion is active.

**Feedback**
- A field loaded by AJAX shows a spinner while it loads and a notice when it fails; a dialog is dimmed until its page arrives.
- The scheme toggle starts with the configured scheme's label; an invalid custom colour shows an error on the theme's settings instead of turning blue silently.

`tests/smoke.php` checks theme.css against 80 kB raw (was 75 kB); the gzip budget in `runtime/scripts/check-css.mjs` stays the binding one.

Not done: keyboard moving in the page tree (upstream has none either).

## AdminThemeBridge 0.9.11: less work per request and per keystroke (2026-10-27)

Third release from the 2026-10-27 audit: performance.

**Browser**
- **showIf / requiredIf**: a keystroke re-read and re-parsed every rule of the form. Rules are now parsed once per field (again only when the attribute changes), and a change re-checks only the fields whose rules name the changed control (all of them for an event from anything else).
- **New content** (AJAX fields, repeater items, dialogs) is sorted out in one linear pass (it compared every added node with every other), without options and other leaf nodes.
- The character counter updates once per keystroke (it listened to `keyup` as well) and writes only when its text changes.
- The page tree's fit to the screen, the notice band's measurement and the editors' colour sheet read the layout once per pass instead of once per branch, notice or token; the notice check on window resize waits for the next frame.

**Server**
- The script list's versioned URLs are computed once per content of the list, not about eight times per request.
- The build writes `assets/dist/manifest.php` (runtime chunks to preload, the icon font subset, the UIkit classes the theme covers); the head reads it instead of reading and scanning `runtime.js`, `fa.css` and `uikit-covered.json` on every request. It falls back to the files when the manifest is missing or older than `runtime.js`.
- The jQuery and UIkit script verdicts come from one cache query; a component's directory and version are looked up once per class; the breadcrumbs load their pages in one query; the login screen reads the logo once.
- **Browser caching**: the module's `.htaccess` marks its versioned and hashed files `immutable` for a year (Apache with `mod_headers`; the nginx rule is in `docs/install-live.md`).

Not done: loading the theme script (`scripts/main.js`) deferred. Inline scripts in the page and three other head scripts call it while the page is parsed; the gain would be on the first, uncached load only.

## AdminThemeBridge 0.9.10: failures shown, no leftovers, the rest of the audit's bugs (2026-10-27)

Second release from the 2026-10-27 audit.

**Requests that fail**
- **A repeater item that failed to load stayed empty for good**: it now loads again on the next open, and its spinner stops. An add, clone, paste or insert that fails no longer leaves a spinner placeholder in the list.
- **A page table no longer shows a server error page in place of its rows** after a failed reload; the rows stay.
- **The page list select** no longer leaves "Cancel" with no tree when the tree fails to load. **Page autocomplete** stops its spinner on an error.
- In each case the theme's notice band says the request failed, translated.

**Leftovers**
- **The date picker** is in the page only while open, and listens for outside clicks only then (one popup and one document listener per date field stayed behind, for every repeater item and selector row).
- **The autocomplete menu** likewise, with its resize listener.
- **The page tree** has one listener for `pageListRefresh` for all trees, not one per tree that stayed after the tree left (the editor's Children tab, dialogs).
- **Image upload previews** release their object URLs.
- **Repeater, image, file and page table fields** drop their state (observers, sortables) as soon as the field leaves the page, not at the next set-up.

**Server side**
- **Labels in the masthead and footer are translatable**: they were looked up in the module's translations while the translator filed them under the template.
- **Template copies in `/site/templates/AdminThemeBridge/`** find the theme's fonts, built files and preloads (they used their own directory).
- **The version is shown to signed-in users only**, in the footer and in `ProcessWire.config`.
- **The browser title names the product Bridge**, and in a modal window it is escaped. URLs printed into attributes are escaped.
- **Uninstall** removes the theme's cache entries (script verdicts, the cache-repair state).
- `tools/admin-theme-diag.php` reads AdminThemeBoss's unsaved settings as their default (on), as the theme does; a per-instance cache replaces method statics; `bootstrap/` compares paths without case on Windows and documents that `index.config.php` is not read; the dev router refuses `%5C..%5C`; the conformance diff no longer lets fields without an id overwrite each other.
- `_main.php` carries the MPL note for the lines it takes from AdminThemeUikit.

## AdminThemeBridge 0.9.9: every data table sorts, and the first audit fixes (2026-10-27)

From a full audit of the module, the runtime and the tools (bugs, UI, performance, architecture). This release has the table work and the fixes that could lose data or break a page; the rest follows in the next releases.

**Data tables**
- **Every core data table sorts by its headers without a reload**, also the ones core made unsortable: a log's entries, Sessions aside, a field's overrides, template and field tags, a page's redirects, Lister bookmarks, the page search without the Lister. A before-hook on `MarkupAdminDataTable::render` opts them in; `___sortableDataTable()` decides and can be hooked. Left out: the Lister (it sorts on the server by its own header links), InputfieldCheckboxes' table mode (its row order is posted), Sessions (replaced every few seconds), tables without a header or with one row, and third-party tables (their row order may be their value). A header without text (a checkbox or icon column) does not sort.
- **Headers show the order** (an arrow, dim until sorted), take the keyboard (Tab, Enter or Space) and say it to assistive technology (`aria-sort`, `aria-disabled`).
- **Sorting is right for more columns**: numbers, ISO dates (the log viewer's detail line) and text with numeric parts; `data-text` and the hidden keys core prints (`.sort-date`, `.pw-table-sort-value`) win over the visible text; empty cells go last both ways; rows keep their order on ties; colspan and several bodies are handled.
- **A paged table** (a log with more than 100 entries, Roles beyond 100) sorts the rows of its page and says so in the header's title. A table the log pager swaps in by AJAX is set up too.
- `AdminDataTable.sort(table, column, dir)` and `Bridge.tables.sort()`.

**Fixes**
- **A field value that contained `$(document).ready(function() { ` was changed on save** on every native screen: the rewrite of core's inline jQuery calls ran over the whole output, not only its scripts.
- An upload error message is escaped before it is shown.
- Values the runtime changes in code now send a bubbling `change` (`input` for the page name the title fills), so change tracking, the leave warning and `showIf` see them: repeater depth, sort and delete, file sort, page table sort, delete and orphan boxes, "Add new" clearing on page fields, the shift-click range in tables.
- A legacy field loaded by AJAX before the legacy stack arrives is no longer set up natively first and by upstream again after. The selector builder, datetime, page, page name, password, icon, tags and autocomplete widgets stop listening when upstream takes over (two rows per "Add", two calendars).
- Script URLs are mapped to files through the matching `$config->urls`/`$config->paths` pair, so jQuery scripts are recognised in layouts from `bootstrap/` and under `root/wire/` URLs. Verdicts are keyed by size too.
- The module-cache repair stops after five tries, waits twice as long after each, takes a database lock (two superuser requests no longer both rebuild), and tells superusers when it gives up.
- A Process placed directly in `site/modules/` no longer hides every other site script from the legacy check; field module directories are detected without `GLOB_BRACE`; `inputfields.js` and `main.js` are printed once even when a module registered them.
- The runtime's dialog labels are translated in the module's textdomain.

## AdminThemeBridge 0.9.8: the ports keep upstream's request contract (2026-10-26)

Found on a client site: typing a title on Add Page put a whole admin page under the name field. The name check fetched `./exists` without `X-Requested-With`, which jQuery's `$.get` adds, so `admin.php` answered with the full layout. Every port was then checked against the core script it replaces (06d11c1):
- **Add Page**: the name check sends the header and gets the status fragment again. `tools/screens-check.js` A checks that the status is the fragment.
- **Lister in minimal mode** (ProcessTemplate's "pages using this template", the selector's "(show)" window) loaded no results: `#lister_columns` is a hidden input there. Array values in `extraSubmitData` go as `key[]`, as `$.param` sends them.
- **Profile**: the current-password guard never ran under the in-place save, which stops the submit first (the server still refused the change). It now cancels `pw-form-save`.
- **In-place save**: a redirect elsewhere after a save no longer asks about unsaved changes.
- **Datetime**: on a translated admin the picker wrote month and day names in that language, which PHP's date parser cannot read, so the date was lost on save. The value gets English names; the calendar keeps the admin's language.
- **File fields collapsed with AJAX** got a stray empty list and no AJAX upload, sorting or drop after opening; a reloaded file field lost its sorting. Both are set up again.
- **Link dialog** on multi-language sites: the page picker passes the language, so a link inserted from another language's tab gets that language's path.
- **A file dropped outside a field** no longer opens in the browser, and a collapsed upload field opens when files are dragged over it.
- **TextTags**: a tags URL on another host no longer gets `X-Requested-With` (a CORS preflight a plain tags service may refuse), and an older answer never replaces a newer one.
- **Fields loaded with AJAX**: an error answer is not put in the field; an external script in the loaded markup runs before the scripts after it.
- **Smaller**: `Inputfields.reload(field, callback)` runs its callback; the `langTabsDC` cookie has jQuery.cookie's format (no path, secure on https); links in a `.pw-panel` window open in the main window; messages of a dialog that closes itself after saving go to SystemNotifications.

The runtime's gzip budget (`runtime.js` and its index chunk) was raised from 12 kB to 14000 B by the owner (b528b04).

## AdminThemeBridge 0.9.7: notes below a toggle's buttons (2026-10-26)

- **InputfieldToggle and InputfieldRadios** float their button group and wrap it in core's clearfix classes (`pw-clearfix`, `ui-helper-clearfix`). Bridge defined neither: jQuery UI's rule is in the deferred legacy stylesheet and AdminThemeUikit's in its own, so on a page without the legacy stack the field's notes flowed up beside the buttons (AgentTools' config, "Read-only mode"). `02-base.css` now defines both.

## AdminThemeBridge 0.9.6: core dialogs and stray output before the page (2026-10-25)

Found while checking AgentTools (Setup > Agent Tools > Migrations) on a clean sandbox site.
- **Core dialogs threw** on every page with the legacy stack since 0.9.5. Core's `ProcessWire.alert`, `confirm` and `prompt` (`templates-admin/scripts/main.js`) take their UIkit branch whenever `window.UIkit` exists, and the UIkit layer's stand-in is always there; that branch reads `ProcessWire.config.AdminThemeUikit.labels` without checking, and only AdminThemeUikit sets it. AgentTools' "Apply pending migrations" button did nothing. `_head.php` now sets those labels from the theme's own translated OK and Cancel, unless something set them already.
- **Text echoed before `<!DOCTYPE>`** by a module (AgentTools' site-map step after applying migrations, ryancramerdesign/AgentTools#16) left the admin unstyled: the parser opens `<body>` at the first text, `uikit-layer.js` in `<head>` set its scheme class on that body, and the parser then no longer merged the server's `<body class>`, so every `body.AdminThemeBridge` rule was lost. The scheme class now waits until the document is parsed. The stray text still shows, as under AdminThemeUikit.

## AdminThemeBridge 0.9.5: a UIkit layer for modules, fixes from the first user reports (2026-10-22)

Fixes for the first reports from users of the beta, reproduced on a clean sandbox site with the reported modules.
- **Nested navigation flyouts** (level 3 and deeper, e.g. Pages > Tree > a page with children) were drawn inside their parent list: the parent flyout scrolls, and a scroll box clips an absolute child. A flyout inside a flyout is now `position: fixed`, placed beside its item by `fitFlyout()` and placed again when its AJAX items arrive or its parent scrolls; on legacy pages too, where jQuery UI places the submenus. `tools/pagetree-check.js` J.
- **Add New in the content head did nothing** on Setup > Templates and the other list screens whose Add New is a button inside a link with no id. A button inside a link is now copied with its link, as AdminThemeUikit does; a copied button without an id clicks its original by reference. `tools/setup-check.js` C.
- **Debug Mode Tools** (`$config->debug`): core's `debug.inc` ends in a jQuery script that threw on every page without the legacy stack, so the whole panel stayed open below the footer and its link reopened the page in a dialog. `_footer.php` prints the panel without that script, and `scripts/debug-tools.js` opens it in a large dialog and folds its sections, on every page; an in-place save puts the saved page's request into it. If upstream changes the script, the panel is printed as before.
- **TracyDebugger's bar on a phone** no longer runs off the left edge: Bridge hides the labels Tracy marks `[hidden]`, which Tracy's own `.tracy-label` rule overrode. Screen x tool matrix in `conformance/RESULTS-2026-10-22-debug-tools.md`.
- **The View tab's menu** on a page editor without the legacy stack showed open below the form: upstream prints it after the form and names it from the toggle (`data-pw-dropdown`). The native dropdown code follows that name, places the menu under the tab inside the window, and `page-edit.js` hides it at load and after an in-place save. `tools/page-edit-check.js` G.

### A UIkit layer for modules written for AdminThemeUikit (ADR 0017)

Reported by the author of ProcessShowcase: modules that use UIkit looked broken, because AdminThemeUikit prints UIkit on every page and Bridge did not. Its UIkit page said "The active admin theme has not loaded UIkit".
- **The layer, on demand.** Pages that use UIkit get core's `uikit.min.js` and `uikit-icons.min.js`, plus `assets/dist/uikit.css` (32 kB gzip): UIkit 3.25's stylesheet without its Base component, its palette on the theme's tokens (both schemes), in `@layer uikit` so every unlayered sheet wins over it. Pages that do not use it load nothing more. UIkit's inverse rules (`.uk-light`, primary and secondary sections, tiles, cards) come after the theme's compat rules, unlayered; a small sheet (`src/styles/uikit-layer.css`) keeps button variants and media sizing.
- **When.** Setting `uikit` (auto, always, never). In auto mode the reasons are UIkit attributes and `uk-*` classes that `95-uikit-compat.css` does not cover in the rendered content, site scripts that name `UIkit`, UIkit assets a module added, and `$adminTheme->needUikit('Module')`. `uikitReasons()` is hookable. Core's own screens need it nowhere. Tooltips are no reason: `uk-tooltip` text becomes the element's `title` (core's module list, Fluency's translate icons).
- **Later content and late calls.** `scripts/uikit-layer.js` (before every module script): AJAX content with UIkit markup loads the layer, and `window.UIkit` is a stand-in that loads it on first use and replays the call (`UIkit.notification()`, `UIkit.modal.confirm().then()`).
- **AdminThemeUikit's scheme classes.** `<body>` carries `light-theme` or `dark-theme` in step with the scheme. On the layer's pages the tokens and AdminThemeUikit's custom properties also follow the class, so a preview iframe that sets it (ProcessShowcase's) gets the scheme.
- A module's stock `uikit.css` is replaced by the layer, and a module's UIkit script is no longer dropped as another theme's asset.
- Build: `runtime/scripts/build-uikit.mjs` (with `BRIDGE_WIRE`, in `npm run build`), `postcss` as a dev dependency; `check-css.mjs` checks the layer's budget and that every selector in it names UIkit.
- Classic scripts budget: the total for the scripts printed in `<head>` raised from 40 to 42 KiB gzip (40.5 kB used), owner's decision. `scripts/debug-tools.js` is no longer counted in it: `_footer.php` prints it, and only for superusers in debug mode.
- New checks (`tests/smoke.php`): the script test, the markup scan (covered classes, attributes, attribute values, titled tooltips), core's UIkit script is neither another theme's asset nor legacy, and a warning when core's UIkit differs from the layer's.
- ProcessShowcase (bridge-sandbox): every page renders its UIkit parts in both schemes, and its UIkit page compares the admin theme with stock UIkit.

## AdminThemeBridge 0.9.4: notices after a save at the bottom of a long page (2026-10-22)

An in-place save from the Save button at the bottom of a long editor showed its notices at the top of the page, out of view, and the page moved: the scroll was put back by its old position while notices in the flow and fields that set themselves up later grew the page above the button.
- Notices that arrive while their place is scrolled away are fixed just below the sticky masthead (`#notices.pw-notices-fixed`). They stay until closed or timed out, or until the page is scrolled back to the top, where they go back to their place. New `setupNoticeFloat()` and `floatNotices()` in `scripts/main.js`.
- After an in-place save the clicked Save button (or its copy in the head) stays where it was in the window, and is held there for a second while late layout settles, until the user scrolls. At the top of the page the scroll stays at the top and the notices show in their place.

## AdminThemeBridge 0.9.3: script warnings, Fluency and config screens (2026-10-21)

Fixes the script warnings that Gate 1 has counted since 0.8.8 (`conformance/RESULTS-2026-10-20.md`). A warning is a site script deferred with the legacy stack on a screen that stayed native, where it never runs.
- **Fluency** (`fluency.js`, deferred on 62 testfly and 69 txm screens, page editors among them, so its translation buttons were missing). It is vanilla apart from `$(field).trigger('change')` after each translation, and it sets itself up on window load, too early for a stack loaded later. The new hookable map `scriptNeeds()` lists such scripts as URL part => where they need jQuery: `'languages'` (a multi-language Inputfield) or an Inputfield class.
  - Where none of those fields render, the script is printed and runs without the stack (Fluency's admin menu item opens in a modal again).
  - Where one renders, it is a legacy reason (`Script:Fluency/fluency.js`), and the editor saves the classic way like every `Script:` page.
  - On multi-language sites with Fluency, page editors therefore load the stack: 70 of testfly's 125 screens are legacy. `printScripts` still prints a script everywhere.
- **A module's config screen** (ProcessModule `edit?name=X`): a jQuery script from X's own directory is a reason, whenever it was added. AdminOnSteroids (`aos_config.min.js`) and GeneralSettings (`Settings.js`) add theirs at ready and init when they see `?name=X`. That is before ProcessController::execute, so the "scripts the Process added" rule left them deferred by design. The field-module rule (A4) does not apply to them. New `moduleConfigUrl()`.
- **A Process that throws** keeps its reasons. ProcessHannaCode on testfly throws, under Uikit too (`TextformatterHannaCode::extractDefaultCodeAttrs` is missing). Core catches the exception and shows the error, so hookProcessExecute() never ran: no `Process:` reason, and `ProcessHannaCode.js` stayed deferred. `default.php` now calls `settleProcess()`, which records what the after hook would have recorded.
- `Script:` reasons name the module's directory under site/modules (`Script:Fluency/fluency.js`, `Script:AdminOnSteroids/aos_config.min.js`). Before, they named the script's own subdirectory (`scripts/`).
- `docs/contract.md` §3: the three rules and a `scriptNeeds` hook example.
- New checks (`tests/smoke.php`):
  - Fluency is in the map;
  - a map script is printed without its fields and is a reason with a multi-language field;
  - `moduleConfigUrl()` gives the module's directory on its own config screen only;
  - a module's jQuery script added before ProcessModule is a reason there and stays deferred on another module's screen;
  - a Process that threw keeps its `Process:` reason, and `settleProcess()` adds nothing after one that finished.
- Gate 1 on the five affected sandboxes: script warnings
  - testfly 63 to 0;
  - txm 69 to 0;
  - ofsla and paraavis 1 to 0;
  - davinci 116 to 113, only RockMigrations' admin-wide script, deferred on purpose.

  0 differ and 0 failed on each. Checked in the browser on testfly: on a page editor with a multi-language title, the stack loads and "Translate to all languages" shows. On the page tree, there is no jQuery, `fluency.js` is printed, and it runs without errors.

Checked on the atispro sandbox, each in Chromium and Firefox:
- conformance 162 of 163 identical, 0 differ, 0 script warnings
- Gate 2 70/70
- lister 26/26, page-edit 36/36, page-save 48/48, screens 27/27 (Firefox 26), setup 30/30, pagetree 21/21, repeater 35/35, form-save 19/19, image-select 20/20, image-file 34/34
- scheme scan 0 findings, dropdown stress 0 violations, smoke passes

## AdminThemeBridge 0.9.2: audit phase 8, tokens and contrast (2026-10-21)

Last phase of the 2026-10-20 audit.
- **Token layers** (`00-tokens.css`, audit C39), in this order:
  - light base values;
  - variant primaries;
  - dark values;
  - derived tokens (`--primary`, `--ring`, every `--pw-*` alias, every colour mix) declared on `:root`, `[data-pw-scheme]` and `[data-pw-variant]`.

  A custom property is computed where it is declared, so derived values declared on `:root` alone ignored a scheme or variant set on a subtree.
- **Contrast** (C21, re-rated in the audit: Boss's blue and pink stay, ADR 0010):
  - Text on the primary: near-black on cyan (`vibrant`) and `green`, where white was 2.25 and 2.89 to 1 (now 8.8 and 6.8). White stays on blue (3.7), pink (3.8), black and custom colours.
  - Focus ring: `--ring` is now the primary darkened toward the text colour, solid. `--ring-50` keeps its name and holds the same colour; at half opacity it was 1.5 to 2.2 to 1 against the page, now 3.4 or more.
  - Switch off track 1.3 to about 3 to 1 (`--pw-switch-off`).
  - Field toggle icon and language-tab toggle more opaque.
  - An empty language tab is italic in the plain muted colour (was 2.5 to 1).
  - Dark-scheme success and warning labels get dark text (white was 1.7).
- **rem metrics** (C25): font sizes and line heights are in rem, 68 literal px values converted, the same at the default 16px root. A larger browser font size now scales controls, buttons and the notice band (`--pw-notice-row`), not only the headings.
- **Token cleanup** (C29):
  - one status palette, `--pw-status-*` (notices, alerts and jQuery UI states read it, instead of a second hard-coded set in `14-notices.css`);
  - `--pw-notice-gap` and `--pw-notice-row` moved into the tokens;
  - the internal `--pw-text-muted-alt` merged into `--pw-text-muted`;
  - the `--pw-pointer-x` the theme script wrote and nothing read removed.

  Every public `--pw-*` name in `docs/contract.md` §4.0 stays.
- **Vendor versions** (C40) named in the recolouring headers, as checked: CKEditor 4.19.0, TinyMCE 6.8.2, selectize 0.12.4, jsoneditor 10.
- `docs/contract.md`: §4.0 on the new layers and tokens. §7 "Not covered yet" is rewritten (B26): what has been done since it was written, and what is still open (header actions, the rest of upstream's `Inputfields` API, `InputfieldFormNoWidths`). Three doc comments in `main.js` that had drifted from their functions are back above them.
- New checks:
  - `tools/screens-check.js` G: primary text and focus-ring contrast from computed colours, for every variant in both schemes. Text must reach 4.5 to 1 (3.5 for white on blue and pink), the ring 3 to 1. On 0.9.1 cyan and green failed both.
  - `runtime/scripts/check-css.mjs`: derived tokens on the three selectors, and no `var()` of an undeclared token (138 declared, 0 missing).
- Before and after screenshots of the field lab and the page editor in five variants and two schemes (`drafts/screenshots/audit-p8/`, not in the repository). The differences are the button text on cyan and green, the toggles, the switch tracks and the empty language tab.

Checked on the atispro sandbox, each in Chromium and Firefox:
- conformance 162 of 163 identical, 0 differ, 0 script warnings
- Gate 2 70/70
- lister 26/26, page-edit 36/36, page-save 48/48, screens 27/27 (Firefox 26), setup 30/30, pagetree 21/21, repeater 35/35, form-save 19/19, image-select 20/20, image-file 34/34 (upload case skipped)
- scheme scan 0 findings, dropdown stress 0 violations, smoke passes

## AdminThemeBridge 0.9.1: audit phase 7, one hookable native map (2026-10-20)

- **One map of what is native** (`$nativeBase`, `nativeMap()`; audit A19). Seven hand-kept lists and an if-chain are now one table, class => `kind` plus Process details:
  - kinds: `wrapper`, `type`, `field`, `process`;
  - `pageWidget`: Page field widgets;
  - `scripts`: a Process's stand-in scripts;
  - `scriptsAlways`: those scripts print with the stack too;
  - `saveInPlace`: the edit form saves without a reload.
  `isNativeInputfield()`, `isNativeProcess()`, `nativeProcessScripts()` (through the new `processScripts($class, $legacy)`) and `saveInPlaceProcess()` read it.
- **Wrappers by exact class** (ADR 0015 addendum): `InputfieldWrapper`, `Form`, `Fieldset`, `FieldsetOpen`, `FieldsetClose`, `FieldsetTabOpen` and `Markup` are native. Every `instanceof InputfieldWrapper` used to count, so a third-party subclass that adds scripts (`InputfieldSeoNeoPreview extends InputfieldMarkup`, seven sites) was native by inheritance. A subclass is now legacy unless the map or an override says otherwise.
- **Hookable**: `___nativeMap()` (a module adds its classes, see `docs/contract.md` §3), `___isNativeInputfield()`, `___isNativeProcess()`.
- **Per-class override in the settings**: "Native or legacy, per class" (`nativeOverrides`, one `ClassName=native` or `ClassName=legacy` per line) wins over the map, the Page field's widget and `BridgeComponent`. Lines that do not parse are shown as an error on the field. `legacyStack=always` is unchanged.
- ADR 0015 and 0016 addenda, `docs/contract.md` §3.
- New checks (`tests/smoke.php`):
  - `FieldsetOpen` and `FieldsetTabOpen` are native, a subclass of `InputfieldMarkup` is not;
  - a `nativeMap` hook makes a class native;
  - an override wins both ways, for Inputfields and Processes, and reports the lines it ignores;
  - the stand-in scripts per Process equal the 0.9.0 if-chain, with the stack too;
  - the save-in-place screens are unchanged.

- `conformance/run.php`: the script-warning check asks the page's own `legacy` flag whether a screen is native. The printed list it read before never holds the stack's scripts (they are theme assets for the comparison). The counts are unchanged: nothing is deferred on a legacy screen.
- Gate 1 on all nine sandboxes (`conformance/RESULTS-2026-10-20.md`): 0 differ and 0 failed everywhere. The script warnings point at Fluency (`fluency.js`, deferred on 62 and 69 native screens of testfly and txm, so its translation buttons are missing there) and at three module config screens; both are open, see the results file.

Checked on the atispro sandbox, each in Chromium and Firefox:
- conformance 162 of 163 identical, 0 differ
- Gate 2 70/70
- lister 26/26, page-edit 36/36, page-save 48/48, screens 26/26 (Firefox 25), setup 30/30, pagetree 21/21, repeater 35/35, form-save 19/19, image-select 20/20, image-file 34/34 (upload case skipped)
- scheme scan 0 findings, dropdown stress 0 violations, smoke passes

## AdminThemeBridge 0.9.0: audit phase 6, built classic scripts, asset loading (2026-10-20)

- **The theme's classic scripts are built** (`runtime/scripts/build-classic.mjs`, audit B20, C32). Their sources moved to `runtime/src/classic/`; their history up to 0.8.9 stays under the old path (`git log -- modules/AdminThemeBridge/scripts/main.js`), which now holds the built file. `npm run build` minifies them with esbuild into `modules/AdminThemeBridge/scripts/` under the same names, so `_head.php`, the sandboxes' junctions and `nativeProcessScripts()` keep their paths. Each file stays a plain classic script (no bundle wrapper), so its top-level globals stay globals. Source maps go to `runtime/.maps/` (not committed). Together they drop from about 75 kB to 38 kB gzip (`main.js` 20.4 to 10.1 kB). `npm run watch:classic` rebuilds on change.
- **Budgets for them** (`check-css.mjs`): each script has a gzip budget about 15 % over its 0.9.0 size, and all of them together have 40 kB. A file that is not minified (edited in place) fails the build. The CSS check now also catches `@import` and `}&` left in the output.
- **Five scripts are deferred**: `setup.js`, `screens.js`, `link.js`, `image-select.js`, `page-save.js`. Inline core code never calls them while the page parses. The rest stay blocking because inline code needs them at once: `main.js` (stand-ins, `InputfieldSubmitDropdown.init()`), `lister.js` (`ProcessLister.initialized`, Bookmarks), `page-edit.js` and `wire-tabs.js` (the editor's inline init).
- **The runtime is preloaded** (`<link rel=modulepreload>` for `runtime.js` and the chunk it imports, read from `runtime.js`; B21). It was discovered only by `import()` at the end of the body, after `main.js` ran.
- **Font Awesome subsets carry a content hash** (`fa-solid-900-subset.8d4d8a3a.woff2`, `fa-subset.mjs`; C31). A re-cut subset under the same name was served from the browser cache without its new glyphs, so those icons rendered blank. `_head.php` reads the preload name from `fa.css`.
- **Chunks of the previous build stay one more release** (`scripts/prune-chunks.mjs`, Vite `emptyOutDir: false`; B27). A tab left open across a deploy imports its runtime's lazy widget chunks, which `emptyOutDir` had deleted ("field widget failed"). The build keeps the chunks named by its own manifest and by the previous build's list (`assets/dist/chunks.json`), and removes the rest.
- **The real browser baseline** (C30): `cssTarget` is Chrome 111, Safari 16.2, Firefox 121 (`color-mix()`, `:has()`), was Chrome 108, Safari 16, Firefox 110. The README states it.
- **Lighthouse bench in the repository** (`tools/bench/`): `bench.mjs`, `summary.mjs`, `regzip.mjs`, and `switch-theme.php`, which refuses a directory outside `sandbox/` and no longer sets `HTTP_HOST`, a setting that left cached URLs behind in the sandbox. Lighthouse is its own dependency (`cd tools/bench && npm install`). Bridge only, three runs:
  - average score 98 (0.8.4: 97);
  - LCP 854 ms (908);
  - JS per screen 28, 42, 38 and 42 kB gzip (32, 51, 44, 52 at 0.8.3);
  - no full Font Awesome file fetched.
- `tests/smoke.php` reads the classic sources from `runtime/src/classic/` and checks the build: every `scripts/*.js` is the minified build of its source, the head preloads the runtime, the subsets are hashed, the chunk list exists.
- Not in this release:
  - a Geist latin-ext subset (C35: needs the font file from Fontsource, a download);
  - converting the classic scripts to TypeScript and sharing helpers with the runtime (B23, the codebase half). The sources now live next to the runtime, so they can move file by file.

Checked on the atispro sandbox, each in Chromium and Firefox, all on the first run:
- conformance 162 of 163 identical, 0 differ
- Gate 2 70/70
- lister 26/26, page-edit 36/36, page-save 48/48, screens 26/26 (Firefox 25), setup 30/30, pagetree 21/21, repeater 35/35, form-save 19/19, image-select 20/20, image-file 34/34 (upload case skipped)
- scheme scan 0 findings, dropdown stress 0 violations, smoke passes

## AdminThemeBridge 0.8.9: audit phase 5, layout and CSS (2026-10-20)

- **Notices never cover the head buttons** (`setupNotices()`, `body.pw-notices-static`): a single message or warning laid over the notice band covered the breadcrumbs, the title and the copied Save when it wrapped (a phone, a long text, debug prefixes). The theme script now measures each row and puts a list that does not fit into the flow. The band's change animates.
- **Touch opens menus instead of following them**: a tap on a top-bar toggle fired a compatibility `mouseover` (which opened the menu) and then a click that followed the link. On a phone the user menu went straight to the profile, and Logout and the scheme toggle were out of reach. Touch and pen taps now skip the hover: the first tap opens, a second one follows.
- **The top bar becomes the drawer when it does not fit** (`setupNavFit()`, `body.pw-nav-overflow`): with seven or eight sections or at 200 % zoom, items ran under the search box and the user menu. Below 960px the drawer has `100dvh`, wrapping labels and no stray flyouts.
- **Flyouts fit the screen**: a submenu's height is the room below its own top and it opens to the left at the right edge. Arrow Down on a toggle opens its menu at the first item, and focus keeps a flyout open. On legacy pages, upstream's floating menus close on scroll, and below 960px upstream no longer turns the drawer's sections into floating menus.
- **No stacked tabs before the script runs** (`body.pw-init .WireTab`, as AdminThemeUikit's `pw-init.less`), nor button menus as lists.
- **Focus**:
  - the Save split button had no focus ring (a later `box-shadow: none` won); it has one again;
  - "Choose file" shows focus;
  - under Windows high contrast (forced colours), where shadows are not drawn, every focus shows as an outline and pills and switches get borders.
- **Specificity**: `body.AdminThemeBridge a` and `.fa` outranked component rules. Their default colour and size now have no specificity (`:where()`), so breadcrumbs, link buttons (`a.ui-button`, `a.uk-button-primary`) and `.fa-lg`/`.fa-2x` keep their own. Links inside descriptions, notes and notices are underlined. With both logos configured the light scheme showed both; it shows one.
- **Smaller screens and long content**:
  - table headers wrap and a Lister that is still too wide scrolls inside its results;
  - dialogs fill a phone's screen (were 262 / 150 px);
  - head buttons wrap;
  - long titles break;
  - the logo is capped at 40vw;
  - markup tables no longer overflow their card at phone padding (`--pw-field-pad` and `--pw-field-pad-bottom` tokens);
  - the modal Lister holds 60vh, not 100vh, while its results load.
- **Repeater item headers** finally get the theme's padding over upstream's more specific rule, end long labels in an ellipsis, and show their controls on keyboard focus and on touch screens.
- Smaller fixes:
  - `#hash` targets clear the sticky masthead (`scroll-padding-top`);
  - dark `<select>` option lists;
  - stylesheets that arrive in the body (AJAX field markup) move to the same place as head ones, one copy each;
  - the page tree does not clip a dragged item;
  - `[hidden]` and `div.alert p` are scoped to upstream markup;
  - `uk-icon` matches whole names (`link` no longer matches `linkedin`), with no glyph next to Uikit's own SVG;
  - `uk-width-*@m` classes;
  - a print stylesheet (light, no masthead or notices);
  - `<meta name="color-scheme">` and the dark canvas before the stylesheets arrive.
- Not in this release: the per-component file split (C26, C34) and token-level contrast (Phase 8).
- Font Awesome subset re-cut by the build: 310 icons (`fa-exclamation-circle`, used by the runtime's notice since 0.8.7, was missing from the subset). The subset file name carries no version yet, so a browser with the old file cached shows a blank icon there until its cache expires; Phase 6 adds content hashes (C31).
- New checks:
  - `tools/screens-check.js` F, all six of which fail without the new theme script where they test it:
    - a notice that wraps goes into the flow;
    - a touch tap opens the user menu without leaving the page;
    - an overfull top bar becomes the drawer;
    - the Save toggle's focus ring;
    - a focus outline under forced colours (Chromium).
  - `tests/smoke.php`: the new rules are in `theme.css`, the scripts in `main.js`, the colour-scheme meta.
- Before and after screenshots of seven screens at 1280 and 375 px (`drafts/screenshots/audit-p5/`, not in the repository). The only differences are intended: breadcrumbs in their own muted colour, and the user icon at its 18px mobile size.

Checked on the atispro sandbox, each in Chromium and Firefox:
- conformance 162 of 163 identical, 0 differ
- Gate 2 70/70
- lister 26/26, with the layout shift at 0.009. Two first cuts shifted it to 0.454, and the gate caught both: `overflow-x` on the empty results, and hiding every tab panel during `pw-init`.
- page-edit 36/36
- page-save 48/48. Closing upstream menus on any scroll closed them right after an in-place save; now it takes 40px.
- screens 26/26 (Firefox 25: the forced-colours case is Chromium only), setup 30/30, pagetree 21/21, repeater 35/35, form-save 19/19, image-select 20/20, image-file 34/34 (upload case skipped)
- scheme scan 0 findings, dropdown stress 0 violations, smoke passes

## AdminThemeBridge 0.8.8: audit phase 4, PHP theme correctness (2026-10-20)

- **Site scripts are classified by what they run, not by what they mention** (`isJqueryScript()`, `needsJquery()`). Comments no longer count, and a script that checks for jQuery (`window.jQuery`, `typeof jQuery`) runs without it and is printed. The demo's own `ProcessBridgeDemo.js` ("No jQuery." in a comment) was deferred with the stack, so the AJAX button on the native demo page was dead. SeoNeo's guarded script had the same fate. Verdicts are now kept per file and modification time in one WireCache entry, instead of reading every site script (up to 512 kB) on every request. The new setting "Site scripts that never wait for the legacy stack" (`printScripts`, URL parts) prints a script whatever it contains.
- **A field module's script with no legacy Inputfield is a legacy reason** (ADR 0015 §3). A jQuery script from a directory holding an Inputfield or Fieldtype module was taken as that Inputfield's business. When the Fieldtype renders a core native Inputfield (FieldtypeOptionsColor with core Select or Radios), nobody recorded a reason, the script was deferred and the colour swatches never worked. It is now a `Script:` reason unless a legacy Inputfield from the same directory was rendered.
- **Inline jQuery in native markup is a legacy reason** (`Inline:InputfieldMarkup`): a markup field's `<script>` that calls jQuery (PageTableNext's config screen prints `$('#…').iFrameResize()`) threw `$ is not defined`.
- **AdminThemeBoss defaults**: a Boss install whose settings were never saved has "enable" and "activate for all users" on (`AdminThemeBossConfig::getDefaults()`). Bridge read only saved settings, so it neither warned about nor blocked the switch back to Uikit. The same applies in `tools/deploy-local.php` and `tools/sandbox-admin.php`.
- **Navigation like Uikit's**:
  - breadcrumbs are translated and use a Process's `titleMarkup`; none for guests;
  - user menu items keep `id`, `class`, `target`, `data-*` and `on*` (core 3.0.248 API);
  - the name links to the profile only with `profile-edit`.
- **Component Processes by exact class**: a subclass of a BridgeComponent Process is legacy (it may add jQuery), as for Inputfields. A relative component `module` URL resolves against the declaring class's directory.
- **`BridgeComponent` without the theme**: the interface file and the theme's include are guarded with `interface_exists()`. The snippet in `docs/contract.md` (and the demo modules) declares the one-method interface itself when the theme is not installed, instead of a fatal `require_once`.
- Smaller fixes:
  - escaped translated strings in attributes (masthead menu label, demo tabs);
  - translatable footer;
  - `maxWidth` validated (0..4000);
  - `legacyStack` limited to auto/always in the body class;
  - bootstrap errors that name server paths go to the error log, not the page;
  - `tools/deploy-local.php` takes the site directory from the config;
  - `tools/admin-theme-diag.php` handles an empty log;
  - `conformance/run.php` nullable parameter (PHP 8.4);
  - the dead Children-tab hook removed;
  - translated labels for the runtime's dialogs (`config.AdminThemeBridge.labels`).
- **Conformance shows what a matching digest hid**: deferred scripts are recorded apart from printed ones. A deferred site script on a native screen and a script outside `wire/` printed before `inputfields.js` are now reported as `WARN` lines with a count. The `_head.php` comment now states Bridge's order: the shared scripts go after the last core script, which is a superset of Uikit's order.
- New checks:
  - `tests/smoke.php`:
    - the content test (comment, guard, `$` alias);
    - the A4 rule both ways;
    - a subclass of the demo Process is not native;
    - Boss defaults and the interface guard;
    - every string the theme rewrites in core output still occurs in its core file (ProcessTemplate, ProcessField, MarkupAdminDataTable, ProcessPageEdit, LanguageTabs, ProcessPageEditImageSelect).
  - `tools/native-check.js` demo-button: the demo script is printed and its button loads the legacy field.
- `docs/contract.md` §3 (reasons), README (the new setting).

Checked on the atispro sandbox, each in Chromium and Firefox:
- conformance 162 of 163 identical, 0 differ, 0 script warnings
- Gate 2 70/70
- lister 26/26, page-edit 36/36, page-save 48/48, screens 21/21, setup 30/30, pagetree 21/21, repeater 35/35, form-save 19/19, image-select 20/20, image-file 34/34 (upload case skipped)
- scheme scan 0 findings, dropdown stress 0 violations, smoke passes

davinci (Gate 1): 159 of 171 identical, 0 differ, 11 fail identically under both themes (site). The one failure is an `Uncaught ValueError` on a page editor under Uikit only. The 116 warnings are RockMigrations' admin-wide script, deferred on native screens as designed.

## AdminThemeBridge 0.8.7: audit phase 3, who owns the page, placeholders, init once (2026-10-20)

- **AJAX placeholders no longer load the legacy stack** (`legacy.needsStack()`): the theme marks an AJAX-collapsed legacy field `data-bridge-legacy` when it renders, but only its content needs the stack. An in-place save, a repeater item or `Inputfields.reload()` that inserted such a placeholder loaded jQuery, jQuery UI and every core script mid-session and switched the runtime off. Now only the content arriving does.
- **One announcer for legacy content** (`legacy.initElement()`): an AJAX field, a repeater item or a reload with legacy fields got upstream's `reloaded` twice (the runtime's loader and the theme's observer), so field scripts without a guard bound twice. The runtime's loaders now leave legacy fields to the theme. Without jQuery `initElement()` runs the runtime's init and a native `reloaded` per field, which contract 4.3 promised after an in-place save and nothing sent.
- **Repeater items**: `reloaded` comes after the item's scripts ran, as upstream does.
- **Who owns the page** (`ProcessWireAdminTheme.upstream()`): the native dropdowns, the runtime (collapse, dependencies, dialogs), the stand-ins and the Inputfields facade decided by `window.jQuery`. A site module that loads its own jQuery switched all of them off, with no upstream script to take over. Now it takes the theme's legacy flag or upstream's `ProcessWireAdmin`.
- **A late stack no longer doubles the screen scripts** (`ProcessWireAdminTheme.handover`): upstream's `ProcessPageLister.js`, `ProcessPageEdit.js`, `ProcessField.js`, `ProcessLogger.js` … are in the deferred list. Loaded late, they bound the same controls as Bridge's `lister.js`, `page-edit.js`, `setup.js`, `screens.js`, so one Lister refresh posted twice. Those scripts' listeners now end at `pw-legacy-handover`.
- **TextTags with a late stack**: the native control carries the original's classes, as selectize's does, so upstream's `InputfieldTextTags()` tried to build a control from it and threw (`JSON.parse` of a missing `data-opts`). The control is marked `selectized` too. A field saved with tags threw at render (`insertBefore`: the chips went in before the typing input was in the box).
- **One body observer** (`ProcessWireAdminTheme.observe(fn)`): the theme's legacy watch, its page-tree fit and the runtime shared the page with three `MutationObserver`s on `<body>` for the page's lifetime. Now there is one; the legacy watch unregisters once the stack is there.
- **Batched re-init**: the runtime initialised every added node's parent on its own, and once more for each `reloaded` that followed. A repeater item with W fields meant W full rescans plus one per field. Now there is one `Inputfields.init()` per distinct root per batch, and none for a `reloaded` right after an init that covered the field.
- Smaller fixes:
  - selector builder: preview and count per builder, so two on one page no longer suppress each other; an older count answer no longer overwrites a newer one; failed requests clear the spinner.
  - Logs: polling survives a failed request and pauses while the tab is hidden.
  - `Bridge.dialog.open()` on an open dialog tells the first opener it was closed (`abort`).
  - TinyMCE editors are re-created on an OS scheme switch only once none has focus (`pw-scheme-change` `detail.source`: `toggle` or `system`).
  - A component module that fails to load shows a warning notice and dispatches `pw-component-failed`.
  - A dynamic import is retried once after a second: Firefox rejects pending imports while a page is being left.
- **Console errors are counted**: `tools/console-errors.js` collects `console.error` from every page of a check (`IGNORE_ERRORS` honoured), and every harness ends with "no console errors". It found the TextTags and Firefox import cases above.
- New checks:
  - `tools/native-check.js`: placeholder (an inserted AJAX placeholder loads nothing, its content does) and foreign-jquery (a site's own jQuery leaves collapse and dropdowns working).
  - `tools/lister-check.js` M: after a late stack load a refresh posts once.
  - `tools/repeater-check.js` B: each field of a loaded item hears `reloaded` once.
  - `tests/smoke.php`: one body observer, ownership asked of the theme, placeholder rule, hand-over signal in the screen scripts.
- `docs/contract.md` 4.1 and 4.2.

Checked on the atispro sandbox, each in Chromium and Firefox, now with "no console errors" in every harness:
- conformance 162 of 163 identical, 0 differ
- Gate 2 68/68
- lister 26/26, page-edit 36/36, page-save 48/48, screens 21/21, setup 30/30, pagetree 21/21, repeater 35/35, form-save 19/19, image-select 20/20, image-file 34/34 (upload case skipped)
- scheme scan 0 findings, dropdown stress 0 violations, smoke passes

The sandbox's missing upload files (its copy has no `assets/files`) are left out of the console count by the gate (`IGNORE_ERRORS`).

## AdminThemeBridge 0.8.6: audit phase 2, one script runner, stand-ins, Enter guard (2026-10-20)

- **One inline-script runner** (`ProcessWireAdminTheme.runScripts(rootOrScripts, {legacy})`, `runtime/src/util/scripts.ts`): the Lister, the in-place save, AJAX-collapsed fields, repeater items and `Inputfields.reload()` each had their own, differing in what they copied and skipped. Data scripts (`application/json`, `text/x-template`, `ld+json`) no longer run as JavaScript and throw, attributes such as `type=module` are kept, a `src` already on the page is not loaded twice, and `Inputfields.reload()` of a legacy field now waits for the legacy stack as the others did. The Lister runs every inline script of fresh results, as upstream's `.html(data)` does (column and extension markup lost theirs), and the field scripts of refreshed rows.
- **Stand-ins for `Inputfields`, `Bridge` and `AdminDataTable`** on pages without jQuery (`scripts/main.js`, `runtime/src/util/stubs.ts`): the runtime arrives by `import()`, which does not hold up `DOMContentLoaded`, while inline code calls these at once or at `DOMContentLoaded`. The field editor with `?focus=` (the link after a field was added to a template) threw `Inputfields is not defined` and did not focus the field. The theme script now defines a recording stand-in for each global that is still undefined; the runtime, the Inputfields facade and AdminDataTable replace it and replay its calls in order. Calls return `undefined` (the existing `|| fallback` code keeps working); `pwStub` tells a stand-in apart.
- **Enter in a text field no longer saves the page in place** (`scripts/page-save.js`): the in-place save listens in `<head>`, before upstream's and the runtime's Enter guard, and saved the page on Enter in a form with several buttons (an unpublished page's Publish / Save unpublished, users and roles), where upstream only moves the focus to the nearest button. An implicit submission (the focus in a text field, not on the submitter) is now left to the guard.
- Language tabs: the "all languages" toggle no longer calls a `stopPropagation()` that did not stop the field header's collapse (both listen on `document`); collapse skips the toggle itself, as before.
- `docs/contract.md` §4.1 (`runScripts`, the stand-ins) and §4.3 (Enter).
- New checks: `tools/setup-check.js` B `?focus=label` (no page error, the label field focused; on 0.8.5 `Inputfields is not defined`) and the stand-ins replaced; `tools/page-save-check.js` L (Enter in the title of a two-button editor saves nothing and moves the focus to a button, on a legacy and a native editor; on 0.8.5 the page was saved); `tests/smoke.php`: the runner and stand-ins in the theme script, no other runner in the classic scripts and the runtime, the Enter step-aside.

Checked on the atispro sandbox, each in Chromium and Firefox: conformance 162 of 163 identical, 0 differ; Gate 2 62/62; lister 22/22; page-edit 35/35; page-save 47/47; screens 20/20; setup 29/29; pagetree 20/20; repeater 33/33; form-save 18/18; image-select 19/19; image-file 33/33 (upload case skipped, as in 0.8.5); scheme scan 0 findings; dropdown stress 0 violations; smoke passes. With the stand-ins and the Enter step-aside switched off, setup B and page-save L fail as described.

## AdminThemeBridge 0.8.5: audit phase 1, outage and safety paths (2026-10-20)

First phase of the 2026-10-20 audit (bugs, performance, layout, architecture; findings ranked with file:line, fixed in phases).
- **Module info cache repair bounded** (`ready()`, `canRepairModuleCache()`): the 0.8.1 repair ran a full `Modules::refresh()` on every request while the cache was stale, front end and CLI included; if the rebuild that left it stale died (a module running out of memory in it, as StaticPages 0.8.0 does on a module install), it died again on every request. It now runs only for a superuser in the admin, at most once per 10 minutes (WireCache flag set before the rebuild), inside `try/catch(\Throwable)`; other requests log once per interval. The stale state itself stays harmless (`init()` sits the request out).
- **`requires ProcessWire>=3.0.227`** (was 3.0.200): `FilenameArray::urls()` is 3.0.227 and `ModulesInfo::moduleInfoCache()` 3.0.218; on an older core the theme installed and then broke every admin page once selected.
- **Legacy loader survives a missing file** (`scripts/main.js legacy.load()`): one script that failed to load rejected the loader for the session: ready handlers held forever, `pw-legacy-loading` stuck, upstream's admin never initialised, native widgets already stepped aside. Each failure is now a `console.warn` and the rest loads (as a missing file would be with the stack printed upstream); it rejects only if jQuery itself is missing, and then a later call retries. The scripts are appended at once (`async=false` keeps their order), not one after the other's load event. `ProcessWireAdmin.init()` throwing no longer keeps `pw-legacy-loaded` from firing.
- **Lister: core's `ProcessListerScript` payload handled without jQuery** (`scripts/lister.js`): the results carry jQuery code (`$.getScript` chains, `$.extend(config, configAdd)`) whenever the session's record of loaded files was reset, a Lister reset in another tab or a second Lister on the same session. Bridge ran it on pages without jQuery (`$ is not defined`), and found it by a character offset that an output filter dropping attribute quotes shifted by one (`.getScript(`: the page error reported since 0.8.3 on the sandbox, whose OutputTransformer copy was 0.4.2). It is now found by id; with jQuery it runs as upstream; without, its config is merged into `ProcessWire.config` (shallow, as `$.extend`; the theme's own key kept), its stylesheets appended and its scripts added to the deferred legacy list. A failed results request is no longer injected into the page.
- **In-place save never posts twice** (`scripts/page-save.js`, ADR 0013 amended): a response without a redirect is shown as it came (as the other editors already did) instead of posting the form again classically, which saved twice after a 500 or a hook's own answer; a request with no answer at all gets a message, not a second post.
- `tools/sandbox-admin.php` refuses a directory outside `sandbox/` (it drops cache rows and creates superusers).
- New checks: `tools/lister-check.js` L (a reset elsewhere in the session, then a refresh: the payload throws nothing, its config arrives; on the old script it fails with `$ is not defined`) and the login race fix (the check requested `?reset=1` while the page after login was still posting for its results, which made "no page errors" fail at random); `tools/native-check.js` legacy-404 (one core legacy script answers 404 while the stack loads late; on the old loader the stack stayed stuck); `tests/smoke.php`: repair refused under CLI, the 3.0.227 floor, and source checks for the three client fixes.

Checked on the atispro sandbox, rebuilt from the live site (OutputTransformer 0.5.0, StaticPages 0.8.1), each in Chromium and Firefox: conformance 162 of 163 identical, 0 differ (the 163rd fails the same under both themes, a site issue); Gate 2 62/62; lister 22/22; page-edit 35/35; page-save 41/41; screens 20/20; setup 27/27; pagetree 20/20; repeater 33/33; form-save 18/18; image-select 19/19; image-file 33/33 (upload case skipped: atispro's own upload hook, see 0.7.x); scheme scan 0 findings; dropdown stress 0 violations; smoke passes.

## AdminThemeBridge 0.8.4: Font Awesome from small subsets (2026-10-20)

An admin screen fetched about 180–300 kB of Font Awesome fonts (solid 155 kB and regular 25 kB on every screen, brands 116 kB on Modules) for a few dozen icons. Now it is 30–34 kB (all fonts with Geist: 63–74 kB instead of about 244 kB; Lighthouse, atispro sandbox), and the icons render pixel for pixel as before.
- **`runtime/scripts/fa-subset.mjs`, part of `npm run build`** (with `BRIDGE_WIRE` set to core's `wire/`):
  - finds the icons in use: `fa-*` names and `icon` keys and tables in core, Bridge and `BRIDGE_FA_SCAN` trees; raw code points in CSS and JS; core's v4 to v6 name map (`wire/core/Functions/fa.php`); `runtime/fa-icons.txt` and `BRIDGE_FA_ICONS` lists. Icon pickers and name maps (over 150 icons in one file) are skipped as catalogs.
  - writes woff2 subsets (via `subset-font`) and copies of core's full files to `assets/fonts/fa-<version>/`, and `fa.css`: core's `all.min.css` with its `@font-face` rules replaced by rules with explicit `unicode-range`. Each code point keeps the face core would use, from the subset when it holds the glyph, else from the full file.
  - **Why the rules are replaced, not added to:** core's faces have no range, so any character in a Font Awesome element (a space inside `<i class="fa">`) made the browser fetch a full face to look for it. With explicit ranges nothing else fetches a font. The space stays in each family's main subset range, so the line box keeps Font Awesome's metrics: without it icons sat a pixel lower.
- **`_head.php`** prints `fa.css` instead of core's `all.min.css` for the version it was built from (core's stylesheet otherwise), and preloads Geist latin and the solid subset.
- **`runtime/fa-icons.txt`**: icons of the modules, templates, fields and admin pages of ten production sites that core and Bridge do not use (101 names).
- **`tools/fa-icons-site.php <webroot>`** lists a site's database icons for a per-site build; **`tools/fa-coverage.js`** reports the screens that still fetch a full file.
- `check-css.mjs` budgets: `fa.css` 28 kB gzip (25.3), subsets 48 kB (36.3).

Checked on the atispro sandbox: 144 screens, none fetches a full file; 9 screens in both schemes pixel-identical to core's Font Awesome; Gate 2 61/61 in Chromium and Firefox; screens, setup, page tree and page editor checks pass; scheme scan 0 findings in both browsers. `lister-check.js` is 19/20: a page error on the first Lister load after login (`Failed to execute 'appendChild' on 'Node': Unexpected token '.'`) that the 0.8.2 build and core's Font Awesome show as well, so it comes from the sandbox's state, not from this change; open. `fa.css` is 25 kB gzip against core's 21 kB.

## AdminThemeBridge 0.8.3: the Lister loads without layout shift (2026-10-20)

Lighthouse (desktop) gave the Lister 81 against 95+ on the other screens: cumulative layout shift 0.335. Two shifts, both after the first paint:
- **The filters grew** (0.194): the selector builder hid the preview the module renders (the current selector) and showed it again a moment later in `changeAny()`. A preview with a value now stays visible from the start, already in its final `<code>` form; empty or disabled previews still hide (`fields/selector.ts`).
- **The footer jumped** (0.141): the results arrive by AJAX in an empty `#ProcessListerResults`, so the footer sat in the viewport and was pushed down when they landed. While empty, the results div keeps `min-height: 100vh`, so the footer starts below the fold (`styles/41-process.css`).

Result on the atispro sandbox: CLS 0.335 → 0.01, Lighthouse score 81 → 95. `tools/lister-check.js` check K measures the layout shift of a fresh Lister load (Chromium; reported as skipped where the browser has no layout-shift API): 20/20 in Chromium, Firefox 20/20 with K skipped. Gate 2 61/61 in both browsers, smoke passes.

## AdminThemeBridge 0.8.2: AdminThemeBoss "all users" no longer lets Bridge be selected (testfly.me, 2026-10-18)

On testfly.me, selecting Bridge in the profile ended in `Class "SiteIndex" not found` from a site hook. `docs/install-live.md` has the full account.
- **Cause:** AdminThemeBoss with "activate for all users" on. On the next request its `init()` saved the user back to Uikit. That save ran at boot, before any template file, so the site's `Pages::saved` hook ran without the autoloader its prepend file registers. The install warning about this setting is shown once and is easy to miss.
- **While that setting is on, the profile and user editors refuse Bridge:**
  - the user is saved with Uikit, which Boss would have restored anyway, so Boss has nothing to save at boot;
  - an error says why and what to switch off.
  - Tested on the testfly sandbox: with "all users" on, the superuser stays on Uikit and gets the error. With it off, Bridge is saved.
- `bossForcesUikit()` (new, public): the check behind the install warning and the refusal.

## AdminThemeBridge 0.8.1: first live install (atis.pro, 2026-10-17)

The first install on a live site left the admin without its menu, legacy scripts or font. The theme's templates rendered, but none of its set-up ran: no body classes, hooks or jQuery stack. `docs/install-live.md` has the full account and the checklist for the next live installs.
- **Cause:** a site module (StaticPages 0.6.3) ran out of memory in the module cache rebuild that ends an install. The `modules` row stayed and the module info cache had no entry for the theme. The loader then took `autoload` as `true` and initialised the theme at boot, before the page was known. Its `useAsLogin` made it current for every request, and its own set-up, which checks the page, was skipped. Modules > Refresh couldn't repair it: on 3.0.274 it skips the rebuild while no module file changed.
- **The theme repairs this itself:**
  - when it finds itself loaded at boot, it sits that request out (no `useAsLogin` takeover);
  - its new `ready()` forces a full rebuild (`repairModuleCache()`) and logs it to `admin-theme-bridge`;
  - from the next request it loads on admin pages only.
  - Tested on the atispro sandbox: with the cache entry removed, 0.8.0 rendered exactly what atis.pro showed. 0.8.1 renders Uikit on the first request and Bridge with all its set-up from the second.
- **Install warns about AdminThemeBoss "activate for all users":** that setting resets every user's theme to Uikit on each request.
- **`tools/admin-theme-diag.php` (new):** a read-only report of the installed themes, what the loader reads from the module info cache, AdminThemeBoss's settings, users' themes and the cache state. It runs on servers as the web server user.
- **`tools/deploy-local.php`:**
  - forces a full module rebuild before installing;
  - documented for servers too (atis.pro was repaired with it).
- `tests/smoke.php`: the module info cache has the conditional autoload.
- PLAN.md section 2: the core facts on module loading and refresh.

## Unreleased (phase 3, milestones 3.1 to 3.9)

Milestone 3.9, image select, Crop and Variations (`tools/image-select-check.js`: 21/21 in Chromium and Firefox on atispro, and in Chromium on davinci, testfly and sla.events):
- **ProcessPageEditImageSelect native** (`scripts/image-select.js`):
  - native resize handles and crop box in place of jQuery UI resizable and the jQuery Cropper v0.7.8 plugin, in the same markup, so their CSS still applies;
  - the size inputs, alignment, caption, min/max and HiDPI;
  - variations with the native lightbox.
- **Crop and Variations on a native page editor** open the native dialog, so the page stays without jQuery. A crop saved as a copy, or a replace, reloads the field in place (`setupProcessSave()` through `Inputfields.reload()`) and closes the dialog.
- **The rich text editors' image window** is native too. CKEditor's pwimage plugin on a legacy page still drives it through its own jQuery: choose, resize and insert all work.
- Upstream's window globals (`setupProcessSave()`, `closePWImageDialog()` and the others) answer an opener with or without jQuery.
- image-file-check's Crop case now expects the native dialog (it used to expect the stack to load).
- **Gate 3, VersionControl (ofsla sandbox, enabled there for two templates):**
  - its page-editor scripts load the stack;
  - revisions and the History tab work in Chromium and Firefox.
  - Its field revision toggles were lost after a save without reload, because its script binds at document ready. A page with such a module script (`Script:` legacy reason) now saves the classic way.
  - Field modules' own scripts (ColorPicker, PageTableNext) no longer count as `Script:` reasons: their `Inputfield:` reason covers them, and they re-initialise on `reloaded`.

Milestone 3.8, save without reload where possible (`tools/form-save-check.js`: 18/18 in Chromium and Firefox on atispro, and in Chromium on davinci, testfly and sla.events):
- **Saving in place** now covers the field, template and module editors, the profile, and the user, role and permission editors, as well as the page editor, under the same "Save without reload" setting, on pages without jQuery:
  - the screen is swapped in place and set up again;
  - its tab, open fields, scroll and focus stay;
  - a redirect elsewhere is followed, and a response without one is shown, never posted twice;
  - Save + Exit, Delete, Uninstall and Shift+click stay classic.
- **Events** `pw-form-save` (cancelable) and `pw-form-saved`; `saveInPlaceProcess()` on the server.
- `scripts/setup.js` binds its document listeners once, so its set-up can run again after a save.

Milestone 3.7, the remaining core screens (`tools/screens-check.js`: 20/20 in Chromium and Firefox on atispro and davinci):
- **ProcessPageAdd, ProcessProfile, ProcessLogger native** (`scripts/screens.js`):
  - the add form's sibling-name check and Publish buttons;
  - the profile's current-password guard;
  - the log's AJAX filter, pager and polling (global `ProcessLogger`).
- **ProcessPageEditLink native** (`scripts/link.js`): the rich text editors' link window, with the native page picker.
- **ProcessRecentPages, ProcessPageClone, ProcessPageTrash native** (no scripts of their own).
- **Gate 3 audit:**
  - a jQuery script that a site module adds while the Process runs is now a legacy reason (`Script:<dir>/<file>`). Before, BatchChildEditor's UI was left without its script on a native page editor;
  - SettingsFactory, ProcessGeneralSettings, AgentTools, ProcessWireUpgrade and the selector testers load the stack for their Process, without errors.
- `Inputfields` name lookup skips matches outside any Inputfield (the masthead search's `q`).
- ProcessPageEditImageSelect (image insert, Crop, Variations) moves to milestone 3.9.
- **Two more sandboxes**, testfly and sla.events, run the behaviour checks in both browsers:
  - testfly: all six harnesses pass;
  - sla.events: everything passes except its page tables (PageTable isn't installed there), which are skipped;
  - one sla.events Chromium run failed setup-check's Modules part; two reruns passed.

  sla.events' own OutputTransformer strips quotes inside inline scripts on admin pages, under Uikit as well. Its JS errors are site errors.
- Harnesses: page-edit-check takes `ADMIN` and `IGNORE_ERRORS`; repeater-check skips the page table parts where FieldtypePageTable is not installed.

Milestone 3.6, the setup and access screens (`tools/setup-check.js`: 27/27 in Chromium and Firefox):
- **ProcessModule, ProcessField, ProcessTemplate, ProcessUser, ProcessRole, ProcessPermission native** (exact classes): `scripts/setup.js` stands in for their scripts. Modules, Fields, Templates, Users, Roles and Permissions load no jQuery.
  - Tabs on the module lists and the field and template editors.
  - The template editor's field list: column width rows, widths dragged and saved, sorts saved at once, "create a new field" in a dialog with "Close and Add".
  - Column width slider, the role's permission tree, the user's roles, import/export.
- **InputfieldIcon and InputfieldPassword native** (`fields/icon.ts`, `fields/password.ts`): icon search; password strength (upstream's complexify, Unicode classes instead of XRegExp), confirm and mask.
- **asmSelect edit links** open the native dialog with the edit page's buttons. A save writes the field's status and description back into the item (`asmItemUpdated`).
- **The native Inputfields facade** gains `Inputfields.reload()`, `hashAction()` (`#find-<field>`) and `highlight()`. Field names resolve as upstream; a field on another WireTab shows that tab.
- **The native dialog** gains `Bridge.dialog.close()` and the options `onButton` and `moreButtons`.
- Inline jQuery in these screens is rewritten to run without it (`nativeInlineScripts()`).

Fixed: AJAX submenus (Access > Users, Roles, Permissions and other navJSON menus) showed their labels' markup as text, e.g. `<span class='PageListStatusSystemID PageListStatusSystem'>guest</span>`. Core sends labels as entity-encoded HTML, which upstream inserts as is; `loadNavJSON()` escaped them a second time.

Milestone 3.5, the Lister (`tools/lister-check.js`: 19/19 in Chromium and Firefox):
- **ProcessPageLister native** (exact class; ListerPro keeps its script): `scripts/lister.js` keeps the global `ProcessLister` and its API (refreshRow, refreshRows, refreshAll, ...). The Find screen loads no jQuery.
  - Tabs over filters, columns and bookmarks, with refresh and reset as icon tabs.
  - Results by POST after a filter or column change, pager, column sort (reversed on a second click).
  - Row actions and extras, AJAX actions with the row refreshed and its message shown, the ProcessListerScript part and inline scripts.
- **MarkupAdminDataTable native** (`fields/datatable.ts`): sortable columns (tablesorter's classes), mobile labels, shift-click ranges; a `window.AdminDataTable` stand-in. Its inline `initTable($('#id'))` passes the element where jQuery is absent (`hookDataTableRender()`).
- **`Bridge.lightbox(items, index)`** opens the native lightbox, loaded on demand (the Lister's image columns).


Milestone 3.4, the page tree (`tools/pagetree-check.js`: 20/20 in Chromium and Firefox):
- **ProcessPageList native** (`fields/pagelist.ts`, 6 kB), "actions" mode on upstream's markup and JSON endpoint: the Pages screen and the page editor's Children tab load no jQuery.
  - Open and close (the home page closes the rest), remembered open items with their pre-rendered data, hover actions, qty types, More and pagination.
  - Extra actions over AJAX (hide, unhide, publish, lock, trash, ...), with the item updated in place.
  - Move by dragging among the visible items, also into an open item without visible children; order and parent saved, counts adjusted.
  - `pageListRefresh`, `pageListChildrenDone`, `pageMoved` as upstream.
- **`pagelist_open` is written as CSV** (`1-0,1568-0`): the server parses it as a CSV list, so the JSON array upstream's jquery.cookie writes never reopened anything. It is also written when the children arrive, not 250 ms later.
- **Native dialog:** `.pw-modal-longclick` (followed on a click, dialog on a 600 ms press: the tree's Edit and View) and `.pw-modal-dblclick` as in modal.js; before, any `.pw-modal` click opened the dialog.
- Fixture: `/bridge-tree/` with 60 children (pagination, More, moves).
- `tools/page-edit-check.js`: the Children tab now shows its tree without loading jQuery.


Milestone 3.3, Repeater and PageTable (`tools/repeater-check.js`: 33/33 in Chromium and Firefox):
- **InputfieldRepeater and InputfieldPageTable native** (exact class). atispro's real home page (a repeater of native fields) now opens without jQuery.
- **Repeater** (`fields/repeater.ts`, 6.8 kB):
  - item controls, items loaded and added by AJAX, insert before / after, copy / clone / paste through a native choice dialog (`util/choose.ts`, in place of vex);
  - drag sort by the handle, depth by a sideways drag, family-friendly children;
  - min / max items, remembered open items, accordion, family open/close; upstream's events.
- **PageTable** (`fields/pagetable.ts`): add and edit in the native dialog, table reload after a save, row sort, delete marks, double click to edit.
- **Native dialog with modal.js parity** (`elements/pw-dialog.ts`): `data-buttons` in the dialog's footer, `data-autoclose` after a save without errors, `data-close`, `.pw-modal-cancel`, the link's title; `pw-modal-closed` on the link and on document with `abort`; options for scripts (`Bridge.dialog.open(url, size, options)`). Each opening gets a fresh iframe: a reopen right after a close raced the blank page in Firefox.
- `util/sortable.ts` reports the pointer offset (`move`, `stop`).
- Fixture: two repeaters (one with depth 2, min 1, max 5) and a page table whose rows live under their own parent; repeater depth set with `setDepth()` (it is the item name's leading dashes).
- Note for checks on atispro: every save there cleans the site's static cache (about 5 s), so the harnesses wait on states, not times.


Milestone 3.2, File and Image (`tools/image-file-check.js`: atispro 33/33, davinci 38/38, Chromium and Firefox):
- **InputfieldFile and InputfieldImage native** (exact class; subclasses such as third-party image fields stay legacy). The fixture editor with three image fields' worth of content and files loads no jQuery.
  - Shared AJAX upload (`fields/upload.ts`) on upstream's contract: file input, drop on the field; progress rows, server markup placed as upstream places it, errors.
  - Files (`fields/file.ts`): drag sort, delete box (double click: all), tags as the native tag control.
  - Images (`fields/image.ts`, 5.6 kB): list / left / grid modes and the size range, kept in upstream's `InputfieldImage` cookie; edit panel; drag sort; trash; rename; action note; width classes; full-size lightbox (`util/lightbox.ts`, in place of Magnific Popup).
  - Image uploads (`fields/image-upload.ts`, on demand): also a drop between images and a drop on the edit panel's image (replace), browser-side resizing with upstream's PWImageResizer.
  - Focus point and zoom (`fields/image-focus.ts`, on demand) with pointer events.
- **Crop and Variations** open windows that call `parent.jQuery`: on a page without the stack a click loads it first, then upstream's modal opens. The new `pw-legacy-handover` event lets the native File and Image widgets give their fields back to upstream before its ready handlers run.
- **Site scripts written against jQuery are deferred** with the stack (`isJqueryScript()`): RockMigrations' admin script threw `$ is not defined` on every native page of davinci.
- `util/sortable.ts`: a drag threshold (a press that does not move stays a click) and an `enabled` check; the browser's own drag of images and links inside items is blocked during a sort.
- `util/cookie.ts`: cookies in jquery.cookie's format (JSON values), shared with upstream scripts.
- Sandboxes: `vendor/autoload.php` loads the site's Composer packages (`tools/sandbox-site.sh`); the fixture page gets images, a single image and files; the fixture creates its files directory explicitly.
- Found on the way, outside Bridge:
  - atispro's own image upload hook (`site/shared/hooks/pageimage.lqip.php` via `lqipStyle.php`) fails on every image upload: FileCompiler turns `Config::fromArray()` (imported with `use Atispro\Img\Config`) into `\ProcessWire\Config::fromArray()`. It fails the same under every admin theme, so the harness skips the image upload there (`NO_IMAGE_UPLOAD=1`) and runs it on davinci.
  - On davinci, Fluency loads `fluency.bundle.js` from a relative URL (the upstream issue prepared in `docs/upstream/`); the harness ignores its page error there (`IGNORE_ERRORS`).
- Regression: page-edit 35/35, page-save 41/41, Gate 2 61/61 (both browsers), conformance 0 differ (atispro 158 screens, davinci 166), smoke passes.


Phase 3 re-scoped (ADR 0016, owner decision): the core Process screens go native by contract, like the fields. Upstream PHP, hookables and markup stay; the theme stands in for their scripts. Page editor first.

Milestone 3.1, the page editor frame (`tools/page-edit-check.js`: 35/35 in Chromium and Firefox):
- **Native Process status** by exact class (`$nativeProcesses`, `isNativeProcess()`); ProcessPageEdit is the first. A page editor whose fields are all native loads no jQuery; one legacy field still loads the stack, and upstream's scripts then run as before.
- **WireTabs without jQuery** (`scripts/wire-tabs.js`): same options, markup, cookie, `?WireTab=` and `#hash`. jQuery's `wiretabclick` is still sent when jQuery is there, plus a native `pw-wiretabs-change`.
- **Page editor without jQuery** (`scripts/page-edit.js`), standing in for `ProcessPageEdit.js`. Upstream's inline `initPageEditForm()` call falls back to it (`hookPageEditExecute()`). It covers:
  - tabs, Delete with its confirm box, the upload guard;
  - the after-save dropdowns, off while the template is changed;
  - the View menu, the Delete tab hiding the other buttons;
  - the headline following the title.
- **Page name and title native** (runtime `fields/pagename.ts`): the URL preview and sanitizing, and the title filling the name.
- **Children tab:** its page tree stays legacy until the page tree is native (3.4). The field is marked `data-bridge-legacy="ProcessPageList"` (`hookPageEditChildren()`), and the stack loads when the tab opens.
- **Save without reload** works on the native editor too; the tab and the open fields are restored without jQuery.
- **Shared fixes found on the way:**
  - AJAX-loaded field content runs its inline scripts (legacy content once the stack is there).
  - An AJAX tab loads when it opens.
  - A late-loaded stack queues jQuery ready handlers until its last script (upstream ProcessPageList.js calls its plugin before defining it).
  - Head-button copies get their dropdown menu on pages without jQuery.
  - `.pw-panel` links open in the native dialog.
- **Image field:** the Crop, Focus and Variations buttons and the actions select wrap as one flex row with a 12px row gap, so a select that wraps below the buttons no longer touches them; its 3px focus ring is clear. The theme's buttons have no bottom margin, and upstream relied on one. Narrow fields stay centred. A scan for buttons touching a control above or below them found no other case on atispro, txm and davinci (page editors, all tabs, image modes, repeater items, setup screens), at 1400, 900 and 390 px in Chromium and Firefox.
- **Fixtures** (`tools/sandbox-fixture.php`): `/bridge-native/`, a native-only page with a custom tab, and `/bridge-native-parent/` with two children.
- **Budget check:** the runtime is now measured as `runtime.js` plus the chunks it imports. Since the widget split the entry was a stub and its core chunk was checked against the widget budget.
- **Regression:** page-save 41/41, native-check gate 61/61 (both browsers), conformance 158 screens with 0 differ, dropdown stress 0 violations on the native and the legacy editor, smoke passes.

## Phase 2 (milestones 2.1 to 2.4)

Phase 2 complete: Gate 2 passed, `tools/native-check.js --gate` 61/61 in Chromium and Firefox. File, Image, Repeater and PageTable moved to Phase 3 (owner decision): they need a page behind them and are built with the native page editor.

After Gate 2:
- Notices from a page save (in place, or classic: the editor reloaded with `?s=1`) fade out after 10 s (`setupNoticeTimeout()` in `scripts/main.js`). Pointer over them or focus inside pauses the countdown, which resumes with the time left. Notices that include an error stay until closed; other screens keep their notices. The fade (also on close) is skipped under `prefers-reduced-motion`.
- Notices sit in a reserved band below the masthead (`#main` top padding: one notice row and 8px gaps, `--pw-notice-row`, `--pw-notice-gap`), so a single notice appearing or going away no longer moves the page. Their edges follow the container's max width.
- Errors, more than one notice, and an expanded notice group go back into the flow and push the page down, so they never cover the content head buttons (the Save dropdown). Expanding or collapsing a group by hand moves the page; the first row stays put.

Milestone 2.4, third batch (`tools/native-check.js --gate`: 61/61 in Chromium and Firefox):
- **Datetime** (`fields/datetime.ts`, 4.6 kB): the text type's picker without jQuery UI or the timepicker add-on.
  - Modes: on focus, on a button (`a.pw-ui-datepicker-trigger`), and inline.
  - jQuery UI's `dateFormat` tokens for formatting and parsing, with month/year selects and the year range, the button pane, other-month days, and a time row of selects.
  - Names and the first weekday come from ProcessWire's datepicker defaults/options or from `Intl`.
  - Only one popup is open at a time.
  - The "select" type's validation and year-range extension are ported.
  - jQuery UI's datepicker structure CSS (absent on native pages) is in `fields.css`.
  - Not ported: `numberOfMonths` > 1.
- `InputfieldDatetime` is native in all three types.
- **TextTags** (`fields/texttags.ts`, 2.8 kB): a tag control on selectize's DOM, so `fields.css` styles it as before.
  - Both upstream modes: free tags in a delimited input, and a select with a tag list, user tags, `tagsUrl` lookups and the page field's "_" ids.
  - Single and maximum counts, close-after-select, create-on-blur.
  - The first matching tag is highlighted and "Add …" is used only when nothing matches, as selectize does.
  - Remove links, Backspace, arrow keys, drag sorting, and an auto-growing typing input.
  - `InputfieldTextTags` is native, also as a Page field widget.
- **Sorting helper:** an `axis: 'xy'` mode for inline items that wrap, such as chips.
- **Selector** (`fields/selector.ts`, 3.4 kB): the selector builder on its markup and the module's AJAX actions (`opval`, `subfield-opval`, `autocomplete`, `test`):
  - rows, subfields and the names/labels toggle;
  - OR values and OR fields, template-limited field options, quoting, `_custom` groups;
  - the preview and match counter;
  - value autocomplete on the shared menu;
  - value widgets arriving over AJAX are initialised by the registry.
- `InputfieldSelector` is native.

Milestone 2.4, second batch: field widgets loaded on demand (`tools/native-check.js --gate`: 47/47 in Chromium and Firefox):
- **Widget registry** (`runtime/src/fields/registry.ts`):
  - each widget is its own chunk (`assets/dist/chunks/`), imported only when its markup is on the page;
  - each chunk has an 8 kB gzip budget in `check-css.mjs`;
  - a shared pointer-based sorting helper (`runtime/src/util/sortable.ts`) replaces jQuery UI sortable.
- **asmSelect** (`fields/asmselect.ts`, 4.2 kB): a port of upstream's MIT-licensed `jquery.asmselect.js`, keeping its options, markup, classes and `change` detail:
  - pick, sort and remove, with the hidden original select kept in order;
  - parent/child options, the field-list fieldset mode, and deleted-item marking;
  - edit links in the native dialog.

  Not ported: copying status and description back from the edit dialog.
- **Page field** (`fields/page.ts`, 1.4 kB): the "add new" toggle and dependent selects reloaded from `page/search/for`.
- **PageAutocomplete** (`fields/pageautocomplete.ts`, 2.9 kB), on a shared jQuery-UI-free autocomplete menu (`util/autocomplete.ts`, jQuery UI's menu markup and classes):
  - list mode: template clone, sorting, remove or mark deleted, maximum;
  - single-value mode with its clear icon;
  - adding new pages with Enter;
  - status icons, disabled characters, AND words.

  The search box gets room for its status icon, and autocomplete menu items take the whole row (both under upstream's script too).
- **PageListSelect and PageListSelectMultiple** (`fields/pagelistselect.ts`, 2.6 kB): ProcessPageList's "select" mode on its markup and JSON endpoint:
  - the header with the current page (and its path) and a Change/Cancel toggle;
  - the tree from the root page, with a title opening its item and loading its children, and a More link;
  - Select and Unselect setting the value (`change` and `pageSelected`);
  - the multiple variant's sortable, removable list, with chosen pages marked "Selected".
- **vex config:** on pages that defer the legacy stack, the inline vex config that `JqueryUI::useVex()` puts in the head waits for the stack (`deferLegacyInline()`, `legacy.later()`).
- **Native dialogs:** `ProcessWire.alert`, `confirm` and `prompt` exist on native pages as plain browser dialogs; upstream's vex versions replace them when the stack loads.
- **BridgeDemo:** the legacy example field is InputfieldIcon now.
- **Native rules:**
  - `InputfieldAsmSelect` and `InputfieldSelectMultiple` are native;
  - `InputfieldPage` is native when its widget is (Select, Radios, Checkboxes, SelectMultiple, asmSelect, PageAutocomplete, PageListSelect, PageListSelectMultiple);
  - `InputfieldPageAutocomplete`, `InputfieldPageListSelect` and `InputfieldPageListSelectMultiple` are native.
- **Late jQuery:** if the legacy stack arrives later on a native page, upstream's `$.fn.asmSelect` skips selects the runtime built (`legacy.guardNative()`, called after each legacy script).

Milestone 2.4, first batch: fields with scripts of their own (`tools/native-check.js --gate`: 32/32 in Chromium and Firefox; the lab still loads no jQuery):
- **Toggle** (`runtime/src/inputfields/toggle.ts`): the checked classes (`InputfieldToggleChecked`, `InputfieldToggleCurrent`) and click-again-to-deselect in `.InputfieldToggleUseDeselect`. Colours stay with `fields.css`.
- **Checkboxes** (`checkboxes.ts`): shift-click selects or clears a range, dispatching `change` per box. Columns are dropped when labels would wrap.
- **Language tabs** (`langtabs.ts`): upstream's markup and classes with jQuery UI off:
  - tab switching (`LanguageSupportCurrent`, the active li class);
  - the header toggle that shows every language;
  - a second click on the open tab opens that language form-wide, remembered in `langTabsDC`.

  LanguageTabs' inline `setupLanguageTabs($('#form'))` now runs only where jQuery is (`hookFormRender`). Tabs set up natively keep working if the stack arrives later (`data-pw-native`).
- **Native classes:**
  - `InputfieldToggle` and `InputfieldCheckboxes` join the native types;
  - multi-language fields of the native types are native too;
  - on the page editor (legacy) upstream still sets up the tabs, and switching works there.
- **Collapse:** a click on the header's language toggle no longer collapses the field.
- **Size:** `runtime.js` is at 8.3 of 12 kB gzip.

Milestones 2.2 and 2.3 (Gate 2 passed: `tools/native-check.js --gate` 25/25 in Chromium and Firefox; the field lab loads no jQuery):
- **2.3, scriptless core fields native.** The theme treats `InputfieldText`, `Textarea`, `Checkbox`, `Radios`, `Select`, `Integer`, `Float`, `URL`, `Email` and `Name` as native, by exact class.
  - A multi-language field stays legacy while language tabs need `LanguageTabs.js`.
  - Pages whose Process is native (BridgeDemo today, the Phase 3 screens later) render them without jQuery.
  - The upstream page editor still loads the stack for its own sake.
- **Native Text counter** (`runtime/src/inputfields/counter.ts`): `showCount` characters or words, min/max notes, upstream labels; the over-limit part takes the destructive colour.
- **2.2, form behaviours in the runtime** (`runtime/src/inputfields/forms.ts`), with the same classes and events as upstream:
  - change tracking (`InputfieldStateChanged`, `changed`);
  - the leave warning (`InputfieldFormConfirm`, `InputfieldFormSubmitted`);
  - the Enter guard for multi-button forms;
  - invalid controls open their collapsed parents and tab.
- **`window.Inputfields` facade** (`facade.ts`) on pages without jQuery, for the calls core and third-party scripts make; upstream replaces it when the stack loads.
- **BridgeDemo:** the "load a legacy field" example is now `InputfieldPageListSelect`, since Text is native.
- **`tools/native-check.js`:** `PW_STATE=<file>` reuses a saved login, because repeated logins trip ProcessWire's login throttle.
- **Size:** `runtime.js` is at 6.7 of 12 kB gzip.

Milestone 2.1 (groundwork):


- Phase 2 re-scoped (ADR 0015): core fields go native by contract, not through same-named replacement modules. Gate 2 becomes a native field lab.
- Native status is decided per exact class: a subclass of a component is legacy, since it may add jQuery scripts of its own (`isNativeInputfield`, smoke checks).
- AJAX-collapsed legacy fields are marked from `Inputfield::renderReadyHook`. Before, they got no mark, because core only runs the before-render hooks for the placeholder. They no longer count as a legacy need on the page that shows only their placeholder (`isAjaxPlaceholder` mirrors core's condition). Opening one on a native page loads the legacy stack and initialises it: the observer now also catches content inserted into a marked field, and it stops once the stack is on the page (upstream then initialises what it loads).
- `InputfieldSubmitDropdown` stand-in (scripts/main.js): on pages without jQuery the inline `InputfieldSubmitDropdown.init()` that core prints after a button with dropdown items no longer throws. The items open as a native click dropdown and fill the hidden input before submitting.
- Field lab: Setup > Bridge demo > `fields/` lists one field of each Phase 2 core type, with the shared behaviours set up. The demo page also gains an AJAX-collapsed legacy field (InputfieldIcon).
- `tools/native-check.js`: 23 behaviour checks on the lab:
  - collapse (plain and AJAX), showIf/requiredIf and columns;
  - the counter, change tracking, the Enter guard and invalid-open;
  - the leave warning, submit dropdown items and a save round trip.

  `--gate` also requires no jQuery and no legacy reasons. Baseline with upstream jQuery: 23/23 in Chromium and Firefox.
- `runtime.js` gets a gzip budget of 12 kB; it is at 4.9 kB now.

## Unreleased (phase 1, milestones 1.7 Basecoat look and 1.8 owner test pass)

- AdminThemeBridge 0.7.0: Basecoat UI's "vega" look hand-ported onto the own token CSS (ADR 0011); no Basecoat, Tailwind or reset shipped.
  - **Tokens:** shadcn names (`--background`, `--foreground`, `--card`, `--popover`, `--primary`, `--muted`, `--accent`, `--destructive`, `--border`, `--input`, `--ring`, `--radius`, shadows). The `--pw-*` names remain as aliases.
  - **Colours:** the Boss variants and the custom hex feed `--primary`.
  - **Dark scheme:** vega's dark neutrals.
  - **Typography:** sentence case, 14 px controls, 600 headings. Geist self-hosted (variable woff2, latin + cyrillic, 44 kB, OFL) replaces Roboto Condensed; the platform UI font is the fallback. CSS budget 12 kB gzip (11.3 kB used).
  - **Controls:** 36 px inputs and selects with focus rings, shadcn switches, default/outline/ghost buttons, outline image and file buttons, secondary chips.
  - **Surfaces:**
    - Hairline cards with gaps.
    - Popover menus for every dropdown kind, with flyouts aligned to their parent item.
    - Segmented WireTabs and language tabs.
    - Quiet tables, bordered alerts for notices, outline badges for page tree and Lister actions.
    - A calendar-style datepicker, a shadcn dialog and a card login.
  - **Third-party modules:** PageTableNext icon buttons and the Uikit compat classes follow the tokens.
  - Page tree rows keep a fixed line, so the action buttons shown on hover no longer shift the rows below.
  - Gate on nine sandboxes: 0 theme-caused differences.
- Tabs: WireTabs, `<pw-tabs>` and language tabs share one tab design (hairline baseline, top-rounded tabs, the active tab merging into the baseline in its surface colour) instead of the segmented pill bar.
- Notices and SystemNotifications alerts carry a result class next to the upstream one (`pw-notice-success` for messages, `pw-notice-warning`, `pw-notice-error`) and use Basecoat's alert palette: light tint, darker border, dark tinted text, strong icon; dark-scheme variants; debug notices stay neutral.
- Login screen: no masthead; the ProcessWire mark (or the site's logo) is the card title, the "Login" headline stays for screen readers only; name, password and button in one full-width column on the same edges; notices (e.g. a failed login) inside the card, below the mark; borderless full-width card on phones.
- InputfieldFloatRange: the slider and its value box share one centre line with a 12 px gap. The box gets back its left border, and the slider takes the theme look (track `--input`, thumb ringed in the primary), visible in dark mode too. The track fills in the primary up to the thumb in every browser: `setupRangeFill` (scripts/main.js) keeps `--pw-range-fill` on each range input, including values set from the value box without an event.
- Page tree: a branch that would run past the bottom of the screen scrolls like a dropdown menu (thin scrollbar, no frame). `setupTreeFit` (scripts/main.js) fits it to the space below its top when branches open or close and on resize, at least about six rows and at most the screen below the masthead. Only the deepest open branch scrolls, so scroll areas never nest; opening a sub-branch moves the scroll there. (A first version capped branches at the screen height only, which never triggered for a branch starting halfway down.) A branch that does scroll gets `.pw-branch-scrolls`: its scrollbar is on the left, where it also separates the branch from its parents. The branch box reaches 18 px into its indent and pads it back, so the bar sits in the indent, clear of the chevrons (an overlay scrollbar had covered them and swallowed their clicks); with overlay scrollbars the rows keep their usual position.
- CSS budget for `theme.css` raised from 12 to 15 kB gzip (smoke test: 75 kB raw), owner's decision.
- Footer: "based on ProcessWire 3.0.x, colours from AdminThemeBoss", the last linking to the AdminThemeBoss repository (the colour variants are its presets, ADR 0010 and 0011).
- PageAutocomplete: the selected pages are asmSelect rows (same chip, 36 px row, padding, radius, centred handle and remove icon) and are listed below the search input, as asmSelect lists them below its select. Owner's report: they sat above the input, indented, square and cramped.
- asmSelect rows: the remove icon and the status text are centred on the row; upstream pins them to the top and nudges the icon by hand.
- Select chevron: Basecoat's SVG chevron (Lucide chevron-down) in the scheme's muted colour, one data URI per scheme in the `--pw-chevron` token. It replaces the two-gradient drawing, whose arms did not meet (owner's asmSelect report; every single select had it).
- AdminThemeBridge 0.8.0: fields follow the colour scheme (ADR 0014). The owner saw white Tags and CKEditor fields in dark mode.
  - **`fields.css`:** a second stylesheet, 3.3 kB gzip of a 6 kB budget, printed after `theme.css`. It recolours the inside of field modules with the tokens, in both schemes:
    - selectize (TextTags, file and image tags);
    - the image grid, tooltip, edit panel and checkerboard;
    - file rows;
    - InputfieldToggle and InputfieldIcon;
    - the CKEditor skin (toolbar, panels, dialogs, inline editors);
    - TinyMCE's inline editors and dialog buttons;
    - jsoneditor;
    - SeoNeo, FieldtypeImageReference, FieldtypeMatrix, FieldtypeColor, PageTableNext.
  - **AdminThemeUikit's custom properties** map to the tokens, so modules styled with them (Fluency, SeoNeo) follow too. `.ui-widget-content` surfaces become cards.
  - **Editing areas:** CKEditor and TinyMCE iframes get the scheme's colours. CKEditor is rewritten live. TinyMCE uses the shipped `oxide-dark` skin and is re-created on a switch, keeping its text.
  - **Event:** `pw-scheme-change` fires on a live switch.
  - **Stylesheet order:** stylesheets that modules append to `<head>` at runtime are moved in front of the theme sheets, so they no longer win ties.
  - **Tests:**
    - `tools/sandbox-fixture.php` adds a field-zoo page to a sandbox.
    - `tools/scheme-scan.js` lists light backgrounds in dark mode and low-contrast text in both modes, in the page and in editor iframes, after a live switch too.
    - **Results:** findings on atispro went from 87 to 0 in Chromium and Firefox; davinci and tandem-chegem show only colour swatches and the Tracy bar, which are allowlisted.
    - **Regressions:** page-save 41/41 and dropdown stress 0 violations, both browsers; conformance 0 differ.
- Save without reload in the page editor (ADR 0013, `scripts/page-save.js`): Save, Publish and Save + Keep Unpublished post the form with fetch and swap the fresh editor in place (form children, content head, notices), re-running the editor's own initialisation and keeping tab, scroll, opened fields and focus. After-save actions, Delete, template changes, uploads in progress, modal windows and Shift+click keep the classic submit; setting `pageSaveInPlace` (on by default). Events `pw-page-save` (cancelable) and `pw-page-saved`. `tools/page-save-check.js`: 41 checks (title, notices, change tracking, repeated saves, head copy, validation error, CKEditor, image description, repeater add and delete, unpublish and publish, rename, tab kept, dropdowns, classic paths) pass in Firefox and Chromium.
- Upstream race fixed on the way: the form Save button and its head copy share one dropdown menu, and one toggle's 1 s leave timer could close the menu just opened from the other; dropdown menus no longer fade out while the menu or any of its toggles is hovered.
- Dropdown hover reliability (Firefox first, Chromium too), measured with `tools/dropdown-stress.js` (Playwright, random pointer paths):
  - Upstream main.js hid a hover menu the instant the pointer left it, even onto its own toggle (blink), and its toggle mouseleave timer never cancelled, so a path grazing a toggle hid the menu just reopened under a resting pointer. Both handlers are replaced on legacy pages by versions with a grace period that re-check toggle and menu.
  - Flyouts shown by CSS :hover closed instantly on a diagonal path; they now hide after 300 ms (jQuery UI's submenu delay), the hovered branch on top.
  - Top-bar links get a hit area as tall as the masthead; the toggle-to-menu hover bridge no longer overlaps the toggle.
- Masthead: the ProcessWire mark from the installed core (read at runtime, unmodified, not copied into the repository) replaces Bridge's own mark and wordmark (ADR 0012); custom logo settings unchanged.
## Unreleased (phase 1, milestone 1.6: visual layer)

- UI audit after the owner's test on the real sites (2026-10-14):
  - Notices sit in the page flow above the content (no longer over the head buttons); remove and group toggle side by side, the group toggle opens its children without jQuery too.
  - Head buttons: a main button and its dropdown toggle form one button group; the copies keep the originals' jQuery dropdown data.
  - Primary nav uses Uikit's markup (`pw-dropdown`, `pw-has-items`, `pw-has-ajax-items`): dropdowns open on mouseover, nested and AJAX-loaded flyouts work with and without jQuery; long flyouts scroll; the mobile panel gets an explicit height (the masthead's backdrop-filter made it the containing block).
  - Image field: neutral white upload button, thin size slider, no permanent hover overlay, info tooltip no longer clipped.
  - Page tree and Lister: action pills, open/closed carets, quiet move placeholders; pager with visible borders and primary current page.
  - Structural parity with Uikit's `pw-*.less`: unlabeled markup fields no longer hidden, hidden-header fields padded, `InputfieldHidden` and `[hidden]` hidden, submit buttons side by side, border-box inside forms, sized inputs and the datepicker input at their own width, file lists without bullets, Inputfields inside data tables without cards, scrollable autocomplete, read-only forms without buttons, and smaller items (see `runtime/src/styles/20-inputfields.css`).
  - jQuery UI: link colours inside state classes, dialog close button, Font Awesome icons keep their weight under `.ui-priority-secondary`; dark scheme gives native controls `color-scheme: dark`.
  - `95-uikit-compat.css`: the Uikit utility classes third-party modules emit (PageTableNext, Fluency, AgentTools, ...), with Font Awesome glyphs standing in for `uk-icon` (Uikit's JS is not loaded; `uk-tooltip`, `uk-switcher`, `uk-modal` stay inert).
  - CSS budget raised from 8 to 11 kB gzip for the compat layer and the parity rules (11.0 kB now).
- Dropdown pass (owner's second report):
  - Flyout submenus line up with their parent item on all three paths (native `:hover`, jQuery UI menu, upstream navJSON positioning): nested menus have no vertical padding and sit at `top: 0`. Font Awesome chevron for items with children; tighter item padding.
  - Head-button copies are made before `ProcessWireAdmin.init()`, as AdminThemeUikit does, so upstream binds each copied toggle to itself (a later copy inherited the original's 1 s hide timer and closed its menu).
  - Menu pointer follows the toggle (`--pw-pointer-x`), keeps an 8 px gap below it, disappears when the menu flips above its toggle or overlays it on purpose (the View tab menu); an invisible bridge keeps hover menus open across the gap.
  - Live search in the masthead (`setupSearch`, framework-free): ProcessPageSearch's JSON results grouped by type, keyboard navigation; AdminThemeUikit had it in its own script, Bridge had none. The search field no longer widens on focus (it pushed the nav into the user menu).
- AdminThemeBridge 0.6.0: own token-based stylesheet with the AdminThemeBoss look (ADR 0010). `runtime/src/styles/*.css` built by Vite into `assets/dist/theme.css` (7.6 kB gzip, budget 8 kB enforced by `runtime/scripts/check-css.mjs`); Roboto Condensed self-hosted (OFL).
- Settings: colour variant (blue, vibrant, black, pink, green, custom hex), colour scheme (auto, light, dark; user toggle in the user menu, applied before first paint), logo and dark-scheme logo, extended breadcrumbs.
- Control classes per Inputfield type (`pw-input`, `pw-select`, `pw-textarea`, `pw-checkbox`, `pw-radio`, `pw-button`), never on the wrapper; config keys for WireTabs, LanguageTabs (no jQuery UI), data tables, pager, page tree, image buttons, selector, SystemNotifications.
- JqueryUI.css is part of the legacy stack (printed with it or inserted before theme.css by the lazy loader); other admin themes' assets are dropped (AdminThemeBoss loaded its Uikit build on every admin page).
- Login: labels become placeholders through ProcessLogin's skipLabel; centred card.
- Mobile: masthead collapses to a menu panel below 960 px, columns stack below 768 px.
- Runner: `Inputfield_` (nameless field) and theme paths in TemplateFile errors normalised.
- `tests/smoke.php`: theme asset checks.

## Unreleased (phase 1, gate 1)

- Gate 1 passed on nine site sandboxes: 950 screens, 0 theme-caused differences or failures, 46 of 47 local modules covered, browser pass complete (`conformance/RESULTS-2026-10-14.md`).
- `tools/sandbox-site.sh <site> <port>` (generic sandbox builder: rewrites literal `/site/` paths in all their forms, copies web-root helper files, clears compiled files, creates users without save hooks), `tools/gate1.sh` (serves every sandbox, runs the suite on each).
- Runner: a failure identical under both themes is classed `SITE`; JSON endpoints requested with the AJAX header; profile screen normalisation.
- AdminThemeBridge: `inputfieldColumnWidthSpacing = 0`, `InputfieldWrapper useColumnWidth = 2`, so row breaks match Uikit.
- `conformance/modules.txt`: coverage status per module.
- Directory top set (TracyDebugger, RockMigrations, RockFrontend, AdminOnSteroids) on the davinci sandbox via `tools/sandbox-modules.php`; `{admin-process-pages}` screen placeholder renders every module-provided admin screen. 156 screens, 0 theme-caused differences.

## Milestone 1.5

- `conformance/run.php`: HTTP conformance runner (two sandbox logins, screen digests, diff, `--json`), `conformance/README.md`, `conformance/RESULTS-2026-10-14.md`. atispro sandbox: 94 of 95 screens identical, the last one a site bug under both themes.
- AdminThemeBridge 0.5.0: Font Awesome 6.7.2 icon set (`getConfigAdminIcons`), matching Uikit's icon pickers.
- `tools/sandbox-site.sh` rewrites atispro's literal `/site/` paths to the sandbox layout.

## Milestone 1.4

- Contract version 1 (`docs/contract.md`). `getBridgeComponent()` keys `tag`, `module`, `version`; the theme resolves `module` to a URL, writes `data-bridge-module` / `data-bridge-version` on the wrapper and the Process descriptor into `ProcessWire.config.AdminThemeBridge.process`.
- Runtime 1.0.0: `Bridge.components` imports declared modules once (page load, AJAX, dialogs), `pw-component-loaded` event, `Bridge.contract`.
- BridgeDemo: `<pw-text>` reference element (`pw-text.js`), `ProcessBridgeDemo.mjs`.
- AdminThemeBridge 0.4.0.

## Milestone 1.3

- `runtime/` (TypeScript, Vite) builds `modules/AdminThemeBridge/assets/dist/runtime.js` (12.8 kB, committed), imported by `scripts/main.js` on every admin page. On pages without the legacy stack it provides, on upstream markup: collapse/expand with AJAX-collapsed fields, `showIf`/`requiredIf` dependencies (upstream selector syntax), column-width redistribution when a column hides; it goes passive when jQuery arrives. Custom elements `<pw-tabs>` (hash state, keyboard) and `<pw-dialog>` (native dialog + iframe, handles `.pw-modal` links without jQuery UI). `window.Bridge` API.
- Inputfield rows are flex now (equal heights from CSS, no height spacers).
- AdminThemeBridge 0.3.0; demo page shows collapsed, showIf/requiredIf, tabs, dialog.

## Milestone 1.2

- `modules/AdminThemeBridge` 0.2.0: `BridgeComponent` interface; legacy detection (Inputfield render hooks, ProcessController hook) with `data-bridge-component` / `data-bridge-legacy` markers; `legacyStack=auto` default prints the jQuery stack only when needed and hands the deferred URLs to the client; `scripts/main.js` lazy-loads the stack on inserted legacy markup, native dropdown/notice handlers until jQuery exists.
- `modules/BridgeDemo`: `ProcessBridgeDemo` + `InputfieldBridgeText`, the native-page proof and lazy-load fixture (Setup > Bridge demo in the sandbox).
- `docs/contract.md` v0.

## Milestone 1.1

- `modules/AdminThemeBridge` 0.1.0: empty shell. Own page frame (masthead, primary/user nav, breadcrumbs, add-new, notices, content, footer), upstream legacy stack (jQuery, jQuery UI, inputfields.js, main.js) on every page, structural Inputfield CSS, `controller.php` for legacy `site/templates/admin.php`.
- `tools/router.php`: PHP built-in server router for the sandbox; aliases `/wire/` to the layout's wire directory because upstream themes hardcode `root/wire/` URLs.
- `tools/sandbox-admin.php`: installs the theme, creates sandbox superusers `bridge` (AdminThemeBridge) and `uikit` (AdminThemeUikit), neutralises AdminThemeBoss "all users", drops stale WireCache rows. Called from `tools/sandbox-site.sh`.
- `.claude/launch.json`: `bridge-sandbox` server on port 8089.

## Phase 0

- Repository, LICENSE (MIT for own code), ADRs 0001-0009, PLAN.md, CLAUDE.md.
- `bootstrap/Bootstrap.php` + `bootstrap/index.php`: boot ProcessWire from an explicit folder layout (`project.php`) without `ProcessWire::buildConfig()`. Verified on 3.0.274.
- `tools/sandbox-site.sh`: builds a sandbox (atispro site copy as `app/`, upstream `wire/` under `vendor/processwire/`, private DB `atispro_bridge`).
- `tests/smoke.php`: gate 0 checks, 36 passing.
- `conformance/`: upstream pin, module list, screen list.
- `docs/upstream/buildConfig-wireDir.md`: two upstream proposals (`wireDir` and `assetsDir` options; a hook point for extra module directories).
