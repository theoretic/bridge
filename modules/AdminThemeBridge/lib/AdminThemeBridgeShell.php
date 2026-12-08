<?php namespace ProcessWire;

/**
 * AdminThemeBridge: The shell: colours, logo, notices, title, labels, navigation, breadcrumbs, Add New
 *
 * Part of the AdminThemeBridge class, split by job into traits (audit PA1); `$this` is the theme.
 * Constants and properties stay in AdminThemeBridge.module.php.
 *
 */
trait AdminThemeBridgeShell {

	/**
	 * Current colour variant, validated: the user's own (0.22.0, userColors()), else the site's
	 *
	 * @return string
	 *
	 */
	public function getVariant() {
		$own = $this->userColors();
		return $own ? $own['variant'] : $this->siteVariant();
	}

	/**
	 * Custom primary colour as #rrggbb, or '' when unset or invalid: the user's own when they
	 * picked a custom colour, else the site's
	 *
	 * @return string
	 *
	 */
	public function getPrimaryColor() {
		$own = $this->userColors();
		return $own && $own['variant'] === 'custom' ? $own['color'] : $this->sitePrimaryColor();
	}

	/**
	 * Colour scheme setting: auto, light or dark
	 *
	 * @return string
	 *
	 */
	public function getColorScheme() {
		$values = $this->appearanceValues();
		return self::validColorScheme($values['colorScheme']);
	}

	/**
	 * The Appearance settings in effect: by default the stored ones (0.30.0)
	 *
	 * An extension hooks after this to set the admin's look site-wide without touching the stored
	 * settings: `$event->return['variant'] = 'custom'`. Keys: variant, primaryColor, colorScheme,
	 * logoURL, logoURLDark, maxWidth, labelSize, controlHeight; raw values, which every reader
	 * (siteVariant(), sitePrimaryColor(), getColorScheme(), renderLogo(), getMaxWidth(),
	 * getLabelSize(), getControlHeight()) validates as it does a stored one. A key the hook removes,
	 * or a return that is not an array, leaves the stored value. Asked on every read, never cached:
	 * a hook may answer otherwise on the login screen (isLoginScreen()). A user's own colour
	 * (userColors()) stays above the site's colour this sets.
	 *
	 * @return array
	 *
	 */
	public function ___appearance() {
		return $this->storedAppearance();
	}

	/**
	 * The Appearance settings as stored (what the config screen shows and saves)
	 *
	 * @return array
	 *
	 */
	protected function storedAppearance() {
		$out = array();
		foreach(array('variant', 'primaryColor', 'colorScheme', 'logoURL', 'logoURLDark', 'maxWidth', 'labelSize', 'controlHeight') as $key) {
			$out[$key] = $this->get($key);
		}
		return $out;
	}

	/**
	 * appearance(), each key it lacks (or all of them, when it is no array) taken from the stored settings
	 *
	 * @return array
	 *
	 */
	protected function appearanceValues() {
		$values = $this->storedAppearance();
		$hooked = $this->appearance();
		if(!is_array($hooked)) return $values;
		foreach($values as $key => $value) {
			if(array_key_exists($key, $hooked)) $values[$key] = $hooked[$key];
		}
		return $values;
	}

	/**
	 * A colour scheme value: auto, light or dark, else auto
	 *
	 * @param mixed $scheme
	 * @return string
	 *
	 */
	protected static function validColorScheme($scheme) {
		$scheme = is_scalar($scheme) ? (string) $scheme : '';
		return in_array($scheme, array('auto', 'light', 'dark'), true) ? $scheme : 'auto';
	}

	/**
	 * A maximum content width value: 0..4000 px
	 *
	 * @param mixed $px
	 * @return int
	 *
	 */
	protected static function validMaxWidth($px) {
		return max(0, min(4000, is_scalar($px) ? (int) $px : 0));
	}

	/**
	 * A size value in rem: a number within $min..$max, rounded to 4 decimals, else $default
	 *
	 * @param mixed $rem
	 * @param float $min
	 * @param float $max
	 * @param float $default
	 * @return float
	 *
	 */
	protected static function validRem($rem, $min, $max, $default) {
		if(is_string($rem)) $rem = trim($rem);
		if(is_bool($rem) || !is_numeric($rem)) return $default;
		$rem = round((float) $rem, 4);
		return $rem >= $min && $rem <= $max ? $rem : $default;
	}

	/**
	 * A label size value: 0.75..1.25 rem, else 0.875
	 *
	 * @param mixed $rem
	 * @return float
	 *
	 */
	protected static function validLabelSize($rem) {
		return self::validRem($rem, 0.75, 1.25, 0.875);
	}

	/**
	 * A control height value: 1.75..3.5 rem, else 2.25
	 *
	 * @param mixed $rem
	 * @return float
	 *
	 */
	protected static function validControlHeight($rem) {
		return self::validRem($rem, 1.75, 3.5, 2.25);
	}

	/**
	 * A rem value as CSS: trailing zeros trimmed (1rem, 0.9375rem, 2.75rem)
	 *
	 * @param float $rem
	 * @return string
	 *
	 */
	protected static function remCss($rem) {
		return rtrim(rtrim(sprintf('%.4F', $rem), '0'), '.') . 'rem';
	}

	/**
	 * Body classes, with the two that follow the Appearance settings (pw-variant-*, pw-scheme-*)
	 * added when the page renders, not at init(): an extension's appearance() hook may be attached
	 * after the theme's init() (0.30.0). Called again, it replaces the two instead of adding more.
	 *
	 * @return string
	 *
	 */
	public function getBodyClass() {
		$classes = array();
		foreach((array) $this->getClass('body', true) as $class) {
			if($class !== '' && strpos($class, 'pw-variant-') !== 0 && strpos($class, 'pw-scheme-') !== 0 && $class !== 'pw-save-bottom') $classes[] = $class;
		}
		$classes[] = 'pw-variant-' . $this->getVariant();
		$classes[] = 'pw-scheme-' . $this->getColorScheme();
		// Features > Save button position (1.10.0): saveBottomCss() and scripts/main.js read it
		if($this->get('savePosition') === 'bottom') $classes[] = 'pw-save-bottom';
		$this->addClass('body', implode(' ', $classes), true);
		return parent::getBodyClass();
	}

	/**
	 * Attributes for <html>: variant, scheme (when not auto) and the custom primary with its text
	 * colour (1.4.0: white unless the colour is very light, onPrimary())
	 *
	 * @return string
	 *
	 */
	public function renderHtmlAttributes() {
		$variant = $this->getVariant();
		$out = " data-pw-variant='$variant'";
		$scheme = $this->getColorScheme();
		if($scheme !== 'auto') $out .= " data-pw-scheme='$scheme'";
		if($variant === 'custom') {
			$color = $this->getPrimaryColor();
			$out .= " style='--pw-primary:$color;--primary-foreground:" . self::onPrimary($color) . "'";
		}
		return $out;
	}

	/**
	 * Is this URL an asset of another admin theme module (AdminThemeUikit, AdminThemeBoss, ...)?
	 *
	 * A path segment /AdminTheme<Name>/ names another theme when that installed module is an admin
	 * theme (extends AdminTheme) or AdminThemeBoss, a Uikit add-on that appends its full Uikit build
	 * on every admin request (audit BG4: a name prefix alone also dropped AdminThemeCustomizer and
	 * /AdminThemeBridgeX/). Core's shared wire/templates-admin/styles/AdminTheme.css is no theme
	 * module asset and is kept.
	 *
	 * @param string $url
	 * @return bool
	 *
	 */
	public function isOtherThemeAsset($url) {
		// UIkit's script, added by a module, is that module's request for UIkit (ADR 0017)
		if(self::isUikitScript($url)) return false;
		if(!preg_match_all('~/(AdminTheme[A-Za-z0-9_]+)/~', (string) $url, $m)) return false;
		foreach($m[1] as $name) {
			if($name !== $this->className() && $this->isOtherThemeModule($name)) return true;
		}
		return false;
	}

	/**
	 * Is this module name another admin theme, or AdminThemeBoss? Asked once per name and request.
	 *
	 * @param string $name
	 * @return bool
	 *
	 */
	protected function isOtherThemeModule($name) {
		if(isset($this->otherThemeModules[$name])) return $this->otherThemeModules[$name];
		$modules = $this->wire()->modules;
		$is = false;
		if($name === 'AdminThemeBoss') {
			$is = true;
		} else if($modules->isInstalled($name) && $modules->includeModule($name)) {
			$class = wireClassName($name, true);
			$is = class_exists($class, false) && is_subclass_of($class, __NAMESPACE__ . '\\AdminTheme');
		}
		return $this->otherThemeModules[$name] = $is;
	}

	/**
	 * Logo markup: the configured image (light and optional dark version) or the theme's own mark;
	 * the URLs come through appearance() (0.30.0)
	 *
	 * @return string
	 *
	 */
	public function renderLogo() {
		$config = $this->wire()->config;
		$sanitizer = $this->wire()->sanitizer;
		$out = '';
		$values = $this->appearanceValues(); // the settings, or what an extension sets (0.30.0)
		$urls = array();
		foreach(array('logoURL', 'logoURLDark') as $key) $urls[$key] = is_scalar($values[$key]) ? trim((string) $values[$key]) : '';
		$hasDark = $urls['logoURLDark'] !== '' && $urls['logoURL'] !== '';
		foreach(array('logoURL' => 'pw-logo-light', 'logoURLDark' => 'pw-logo-dark') as $key => $class) {
			$url = $urls[$key];
			if($url === '') continue;
			if(!$hasDark) $class = ''; // a single logo is shown in both schemes
			if(strpos($url, '//') === false) $url = $config->urls->root . ltrim($url, '/');
			// the logo is the only content of its link: it names the link (audit SU3)
			$out .= "<img class='pw-logo pw-logo-custom $class' src='" . $sanitizer->entities($url) . "' alt='" . $sanitizer->entities1($this->shellLabel('home')) . "' />";
		}
		if($out !== '') return $out;
		return $this->renderNativeLogo();
	}

	/**
	 * Notices with a result class next to the upstream one: messages (confirmations such as
	 * "saved") pw-notice-success, warnings pw-notice-warning, errors pw-notice-error. Upstream
	 * classes stay, so module CSS and JS that target NoticeMessage etc. keep working.
	 *
	 * @param Notices|bool $notices
	 * @param array $options
	 * @return string|array
	 *
	 */
	public function renderNotices($notices, array $options = array()) {
		$options = array_merge(array(
			'messageClass' => 'NoticeMessage pw-notice-success',
			'warningClass' => 'NoticeWarning pw-notice-warning',
			'errorClass' => 'NoticeError pw-notice-error',
			// announced to assistive technology (audit SU7); id and class as upstream
			'listMarkup' => "<ul class='pw-notices' id='notices' role='status' aria-live='polite'>{out}</ul><!--/notices-->",
		), $options);
		return parent::renderNotices($notices, $options);
	}

	/**
	 * Is this the login screen (ProcessLogin for a guest)? It gets no masthead; the mark sits in the
	 * card title instead.
	 *
	 * @return bool
	 *
	 */
	public function isLoginScreen() {
		return !$this->isLoggedIn && $this->wire()->process instanceof ProcessLogin;
	}

	/**
	 * Browser title: upstream's, escaped in modal windows too, with the product named Bridge
	 *
	 * A non-empty adminTitle('browser') takes the place of `Bridge` (0.30.0). Only the default form
	 * "Page • ProcessWire • host" is rewritten: a custom `$adminTheme->browserTitle` or a Process's
	 * own browser title without the ` • ProcessWire` part stays as it is.
	 *
	 * @return string
	 *
	 */
	public function getBrowserTitle() {
		$sanitizer = $this->wire()->sanitizer;
		$title = (string) parent::getBrowserTitle();
		$input = $this->wire()->input;
		// in a modal window upstream returns the Process headline as it is (audit B10)
		if($input->get('modal') && !strlen((string) $this->browserTitle) && !$this->wire('processBrowserTitle')) {
			$title = $sanitizer->entities1(strip_tags($title));
		}
		// the product is not ProcessWire (CLAUDE.md, ADR 0006): "Page • Bridge • host"
		$replace = array(' • Bridge', ' &bull; Bridge');
		$name = $this->adminTitleText('browser');
		if($name !== '') {
			$name = $sanitizer->entities($name);
			$replace = array(" • $name", " &bull; $name");
		}
		return str_replace(array(' • ProcessWire', ' &bull; ProcessWire'), $replace, $title);
	}

	/**
	 * The admin's own name for one place, by default none (0.30.0)
	 *
	 * Places: `browser` (takes the place of `Bridge` in the browser title, getBrowserTitle()),
	 * `masthead` (a line after the logo, inside the masthead's home link) and `login` (a line after
	 * the logo in the login card's title). Plain text: the theme escapes it. An empty return keeps
	 * the place as it is without a hook.
	 *
	 * @param string $place One of browser, masthead, login
	 * @return string
	 *
	 */
	public function ___adminTitle($place) {
		return '';
	}

	/**
	 * adminTitle($place) as trimmed text ('' when a hook returns no scalar)
	 *
	 * @param string $place
	 * @return string
	 *
	 */
	protected function adminTitleText($place) {
		$title = $this->adminTitle((string) $place);
		return is_scalar($title) ? trim((string) $title) : '';
	}

	/**
	 * The admin title of a place as markup: `<span class='pw-admin-title'>` with the escaped text,
	 * '' when adminTitle($place) is empty (0.30.0)
	 *
	 * @param string $place masthead or login (browser goes into getBrowserTitle())
	 * @return string
	 *
	 */
	public function renderAdminTitle($place) {
		$title = $this->adminTitleText($place);
		if($title === '') return '';
		return "<span class='pw-admin-title'>" . $this->wire()->sanitizer->entities($title) . "</span>";
	}

	/**
	 * The admin's favicon URL, by default none: no `<link rel='icon'>` is printed (0.30.0)
	 *
	 * A URL without `//` is relative to the site root (as the logo URLs are); assetPlan() puts
	 * `$config->urls->root` in front.
	 *
	 * @return string
	 *
	 */
	public function ___faviconUrl() {
		return '';
	}

	/**
	 * The ProcessWire mark, read at runtime from the installed core (the file AdminThemeUikit
	 * renders), inlined unmodified. Bridge does not ship a copy: MPL 2.0 section 2.3 grants no
	 * trademark rights, so the mark stays the core's own file (ADR 0012). Falls back to the
	 * home label as text when a future core moves the file.
	 *
	 * The mark is the only content of the logo link, which goes home (the admin, or the site on
	 * the login screen): it names the link "Home", as a custom logo's alt text does (0.30.1, audit
	 * U2; the product is never named ProcessWire).
	 *
	 * @return string
	 *
	 */
	public function renderNativeLogo() {
		if($this->nativeLogo !== null) return $this->nativeLogo; // the login screen prints it twice
		$file = $this->wire()->config->paths->wire . 'modules/AdminTheme/AdminThemeUikit/themes/default/logo.svg';
		$svg = is_file($file) ? trim((string) file_get_contents($file)) : '';
		$home = $this->wire()->sanitizer->entities1($this->shellLabel('home'));
		if(strpos($svg, '<svg') !== 0) return $this->nativeLogo = "<span class='pw-logo-text'>$home</span>";
		// accessible name only; shape, colour model (currentColor) and markup stay as shipped
		// (no preg_replace: a translated label could hold `$1` or a backslash)
		return $this->nativeLogo = "<svg role='img' aria-label='$home'" . substr($svg, 4);
	}

	/**
	 * Icon set: Font Awesome 6 with the v4 shims, as AdminThemeUikit does, so icon pickers
	 * (field and template "icon" selects) offer the same list under both themes. Cores before
	 * 3.0.265 never call this and load Font Awesome 4.7, so the theme's own glyphs (theme.css)
	 * name the FontAwesome font as a fallback.
	 *
	 * @return array
	 *
	 */
	protected function getConfigAdminIcons() {
		$icons = parent::getConfigAdminIcons();
		if(empty($icons['version'])) $icons['version'] = '6.7.2';
		return $icons;
	}

	/**
	 * Labels for the runtime's own dialogs and tables (ProcessWire.config.AdminThemeBridge.labels,
	 * runtime/src/util/labels.ts), translated in this file's textdomain
	 *
	 * @return array
	 *
	 */
	public function runtimeLabels() {
		return array(
			'ok' => __('OK', __FILE__),
			'cancel' => __('Cancel', __FILE__),
			'close' => __('Close', __FILE__),
			'sortsPage' => __('Sorts the rows on this page', __FILE__),
			'requestFailed' => __('A request to the server failed. Reload the page and try again.', __FILE__),
			'toggle' => __('Open or close', __FILE__),
			'previous' => __('Previous', __FILE__),
			'next' => __('Next', __FILE__),
			'today' => __('Today', __FILE__), // the date picker's buttons
			'done' => __('Done', __FILE__),
			'partFailed' => __('A part of this screen failed to load. Reload the page to try again.', __FILE__),
			'saveNoAnswer' => __('The save got no answer from the server. Check the page and save again if needed.', __FILE__),
			'saveWaiting' => __('Waiting for the uploads to finish, then saving. Click again to save now, Esc to stop.', __FILE__),
			'saveWaitStopped' => __('Stopped: the page was not saved.', __FILE__),
			// multi-select and moves between fields (0.14.0); %d and %s are filled in by the runtime
			'selectedCount' => __('%d selected', __FILE__),
			'moveTo' => __('Move to %s', __FILE__), // the dialog's title, %s is the field's label
			'moveButton' => __('Move %d', __FILE__), // the dialog's button, %d is how many files move
			'moveGoes' => __('Moves', __FILE__),
			'moveBadExt' => __('Stays: this field does not take .%s files', __FILE__),
			'moveNoRoom' => __('Stays: no room in this field', __FILE__),
			'moveReplace' => __('Replace %s (it is deleted)', __FILE__),
			'moveSwap' => __('Swap: %s goes to the other field', __FILE__),
			'moveSkip' => __('Leave it where it is', __FILE__),
			'moveWait' => __('Wait for the uploads to finish, then move the files.', __FILE__),
			'nextPage' => __('Next page', __FILE__), // the dialog that opens several selected pages in turn
			'discardChanges' => __('This page has unsaved changes. Leave it?', __FILE__),
			'trashPages' => __('Move %d pages to the trash?', __FILE__),
			'groupFailed' => __('%1$d of %2$d failed:', __FILE__), // an action on several selected pages; each failed page follows on its own line (0.26.0)
			'historyClearConfirm' => __('Clear the list of screens you visited? It is emptied on every device.', __FILE__), // the history drawer's Clear button (0.26.0)
			// names of controls that show only an icon or a sign (0.20.0)
			'image' => __('Image', __FILE__), // the lightbox, an image without a title
			'remove' => __('Remove', __FILE__),
			'moreActions' => __('More actions', __FILE__), // the arrow next to a Save button
			'select' => __('Select', __FILE__), // shows the checkboxes of the fields list (0.23.0)
			// the search field of the Modules, Fields and Templates lists (1.3.0)
			'filterModules' => __('Filter modules', __FILE__),
			'filterFields' => __('Filter fields', __FILE__),
			'filterTemplates' => __('Filter templates', __FILE__),
			'clearFilter' => __('Clear', __FILE__), // the cross that empties that field
			'noModulesMatch' => __('No modules match', __FILE__),
			'noFieldsMatch' => __('No fields match', __FILE__),
			'noTemplatesMatch' => __('No templates match', __FILE__),
			'imageViewList' => __('Show as a list with details', __FILE__),
			'imageViewLeft' => __('Show as a list with thumbnails', __FILE__),
			'imageViewGrid' => __('Show as a grid', __FILE__),
			// the runtime's own words (0.20.2)
			'thumbSize' => __('Thumbnail size', __FILE__), // the image field's size slider
			'add' => __('Add', __FILE__), // a new tag: "Add <tag>…"
			'month' => __('Month', __FILE__), // the date picker's selects
			'year' => __('Year', __FILE__),
			'hour' => __('Hour', __FILE__),
			'minute' => __('Minute', __FILE__),
			'second' => __('Second', __FILE__),
			'error' => __('Error', __FILE__),
			'badExt' => __('%s is not an allowed file extension. Use one of: %s', __FILE__),
			'tooBig' => __('The file is %d kB, more than the %d kB allowed', __FILE__),
			'pickDate' => __('Choose a date', __FILE__), // the calendar button next to a date input
			// risky action warnings (0.15.0, ADR 0019): a title, the risk, the OK button's verb;
			// each %s or %d is filled in order by the runtime
			'warnThisField' => __('This field', __FILE__), // a field without a label
			'warnReplaceTitle' => __('Replace %s?', __FILE__),
			'warnReplace' => __('%s holds one file. The new file takes the place of %s, which is deleted when you save the page.', __FILE__),
			'warnReplaceNow' => __('%s holds one file. The new file takes the place of %s, which is deleted right away. This can’t be undone.', __FILE__),
			'warnReplaceImage' => __('The image you dropped takes the place of %s, which is deleted when you save the page.', __FILE__),
			'warnOverwriteTitle' => __('Overwrite files in %s?', __FILE__),
			'warnOverwrite' => __('Files of these names are already in the field. The upload overwrites them right away, and the sized copies of an image go too. This can’t be undone.', __FILE__),
			'warnSaveReplaceTitle' => __('Replace the original image?', __FILE__),
			'warnSaveReplace' => __('The original file is overwritten with this version and its sized copies are made again. This can’t be undone.', __FILE__),
			'warnVariationTitle' => __('Delete this sized copy?', __FILE__),
			'warnVariationsTitle' => __('Delete %d sized copies?', __FILE__),
			'warnVariations' => __('They are deleted right away. Rich text that shows one of them loses the image.', __FILE__),
			'warnUninstallTitle' => __('Uninstall %s?', __FILE__),
			'warnUninstall' => __('The module’s uninstall step runs when you submit. It may remove its database tables, fields, templates or pages along with its settings. This can’t be undone.', __FILE__),
			'warnRemoveDbTitle' => __('Remove %s from the database?', __FILE__),
			'warnRemoveDb' => __('Its settings are removed. This can’t be undone.', __FILE__),
			'warnCommentTitle' => __('Delete this comment?', __FILE__),
			'warnComment' => __('The comment is deleted for good when you save the page. This can’t be undone.', __FILE__),
			'warnActionTitle' => __('%s: change the original image?', __FILE__), // %s is the action, e.g. Sepia
			'warnAction' => __('The action is applied when you save the page and replaces the original pixels. This can’t be undone.', __FILE__),
			'warnRenameTitle' => __('Change this page’s address?', __FILE__),
			'warnRename' => __('Its address goes from …/%s/ to …/%s/, and those of its subpages change too. Links and bookmarks to the old address stop working.', __FILE__),
			'warnTrashTitle' => __('Move %s to the trash?', __FILE__),
			'warnTrash' => __('It leaves the site right away. You can restore it from the trash.', __FILE__),
			'warnTrashMany' => __('They leave the site right away. You can restore them from the trash.', __FILE__),
			'warnTrashKids' => __('It leaves the site right away, with its %d subpages. You can restore it from the trash.', __FILE__),
			'warnMoveImagesTitle' => __('Move %d images to %s?', __FILE__),
			'warnMoveImages' => __('A file field keeps no sized copies: those of the moved images are deleted right away. Rich text that shows one of them loses the image.', __FILE__),
			'warnNewItemTitle' => __('Remove this new item?', __FILE__),
			'warnNewItem' => __('It is not saved yet. What you entered in it is lost.', __FILE__),
			'warnVerbReplace' => __('Replace', __FILE__),
			'warnVerbOverwrite' => __('Overwrite', __FILE__),
			'warnVerbDelete' => __('Delete', __FILE__),
			'warnVerbUninstall' => __('Uninstall', __FILE__),
			'warnVerbRemove' => __('Remove', __FILE__),
			'warnVerbApply' => __('Apply', __FILE__),
			'warnVerbSave' => __('Save', __FILE__),
			'warnVerbTrash' => __('Move to trash', __FILE__),
			'warnVerbMove' => __('Move', __FILE__),
			// changes made elsewhere (1.6.0, runtime util/changes.ts); each %s or %d is filled in order
			'changesTitle' => __('This page changed elsewhere', __FILE__),
			'changesAddTitle' => __('What this new page depends on changed elsewhere', __FILE__),
			'changesFieldTitle' => __('This field changed elsewhere', __FILE__),
			'changesTemplateTitle' => __('This template changed elsewhere', __FILE__),
			'changesPage' => __('This page', __FILE__),
			'changesField' => __('Field %s', __FILE__),
			'changesFieldIn' => __('Field %s on template %s', __FILE__), // a setting of the field on one template only
			'changesTemplate' => __('Template %s', __FILE__),
			'changesFieldgroup' => __('Fields of template %s', __FILE__),
			'changesYou' => __('you, in another tab', __FILE__), // who changed it, followed by when
			'changesSaved' => __('changed', __FILE__),
			'changesRenamed' => __('renamed', __FILE__),
			'changesDeleted' => __('deleted', __FILE__),
			'changesTrashed' => __('moved to the trash', __FILE__),
			'changesMoved' => __('moved', __FILE__),
			'changesProperty' => __('Setting', __FILE__), // the table's columns
			'changesBefore' => __('Before', __FILE__),
			'changesAfter' => __('After', __FILE__),
			'changesProps' => __('Changed: %s', __FILE__),
			'changesAdded' => __('Fields added: %d', __FILE__),
			'changesRemoved' => __('Fields removed: %d', __FILE__),
			'changesReordered' => __('Fields reordered', __FILE__),
			'changesNamed' => __('Also changed, not shown: %s', __FILE__),
			'changesHidden' => __('Other settings changed (%d)', __FILE__),
			'changesExtGone' => __('Uploads you add now are checked against the new types: %s no longer allowed.', __FILE__),
			'changesOverwrite' => __('Your unsaved changes to %s may overwrite this save.', __FILE__),
			'changesMore' => __('More changes were left out.', __FILE__),
			'changesReload' => __('Reload page', __FILE__),
			'changesKeep' => __('Keep editing', __FILE__),
		);
	}

	/**
	 * runtimeLabels(), kept in the session per language and per version of this file (audit PF1:
	 * about sixty translation lookups on every request). runtimeLabels() stays the one list, where
	 * the language tools find the strings.
	 *
	 * @return array
	 *
	 */
	public function sessionLabels() {
		$user = $this->wire()->user;
		$language = $user && $user->language ? (int) $user->language->id : 0;
		$key = 'labels-' . $language . '-' . (int) @filemtime(__FILE__);
		$session = $this->wire()->session;
		$labels = $session->getFor($this, $key);
		if(!is_array($labels)) {
			$labels = $this->runtimeLabels();
			$session->setFor($this, $key, $labels);
		}
		return $labels;
	}

	/**
	 * Labels the shell templates print (_masthead.php, _footer.php), translated in this file's
	 * textdomain: `$adminTheme->_()` in a template is looked up here while the language parser files
	 * it under the template, so a translation entered there was never used (audit B2)
	 *
	 * @param string $key
	 * @return string
	 *
	 */
	public function shellLabel($key) {
		switch($key) {
			// the admin's language code for <html lang>: translate "en" to the language's own code (audit SE6)
			case 'lang': return __('en', __FILE__);
			case 'menu': return __('Menu', __FILE__);
			case 'mainNav': return __('Main', __FILE__); // the main navigation landmark
			case 'breadcrumbs': return __('Breadcrumbs', __FILE__);
			case 'skip': return __('Skip to content', __FILE__);
			case 'search': return __('Search', __FILE__);
			case 'home': return __('Home', __FILE__);
			case 'pagination': return __('Pagination', __FILE__);
			case 'display': return __('Display', __FILE__); // the group of scale and scheme buttons
			case 'smaller': return __('Smaller', __FILE__);
			case 'larger': return __('Larger', __FILE__);
			case 'resetScale': return __('Back to 100 %', __FILE__); // the scale shown in percent, a button
			case 'basedOn': return __('based on ProcessWire %s', __FILE__); // %s is the core version
			case 'coloursFrom': return __('colours from %s', __FILE__); // %s is a link to AdminThemeBoss; unused since 1.9.0, kept for site copies of _footer.php
		}
		return $key;
	}

	/**
	 * Render primary navigation from the framework's nav array
	 *
	 * The markup is kept in the session, as AdminThemeUikit keeps its own (audit PF1: building it
	 * from every admin page and module took most of the theme's time on each request), and dropped
	 * when an admin page is saved, the user's language changes or modules are refreshed, installed
	 * or uninstalled (hookClearNavCache()). The current section is marked after, per request.
	 *
	 * @return string
	 *
	 */
	public function renderPrimaryNav() {
		$session = $this->wire()->session;
		$key = (string) $this->navCacheKey();
		$previous = (string) $session->getFor($this, 'prnavKey');
		if($previous !== $key) {
			if($previous !== '') $session->removeFor($this, $previous);
			$session->setFor($this, 'prnavKey', $key);
		}
		$out = (string) $session->getFor($this, $key);
		if($out === '') {
			foreach($this->getPrimaryNavArray() as $item) {
				$out .= $this->renderNavItem($item, 0);
			}
			$session->setFor($this, $key, $out);
		}
		return "<ul class='pw-primary-nav'>" . $this->markCurrentNavItem($out) . "</ul>";
	}

	/**
	 * The session key the primary nav is kept under (renderPrimaryNav()). A module that changes what
	 * a user's menu holds hooks this to add its own stamp: a changed key is a miss on that user's
	 * next request, which no code running in another user's request could do.
	 *
	 * @return string
	 *
	 */
	public function ___navCacheKey() {
		return 'prnav';
	}

	/**
	 * The top-level item of the current section gets pw-current and aria-current (audit SU1): the
	 * one whose admin page is the current page or one of its parents (the section's URL is then
	 * a prefix of this one, as the rendering used to compare)
	 *
	 * @param string $out Top-level items' markup, unmarked
	 * @param Page|null $page The admin page shown (default: the current one)
	 * @return string
	 *
	 */
	public function markCurrentNavItem($out, $page = null) {
		if($page === null) $page = $this->wire()->page;
		if(!$page || !$page->id) return $out;
		$adminRoot = (int) $this->wire()->config->adminRootPageID;
		foreach($page->parents()->and($page) as $p) {
			if((int) $p->id === $adminRoot) continue;
			$marked = preg_replace("~(<li class='pw-nav-item pw-nav-item-top page-{$p->id}-)([^']*')(><a )~",
				"\$1 pw-current\$2\$3aria-current='true' ", $out, 1, $n);
			if($n && is_string($marked)) return $marked;
		}
		return $out;
	}

	/**
	 * Hook after Pages::saved, Modules::refresh, ::install, ::uninstall: drop the primary nav kept in
	 * the session (renderPrimaryNav()), as AdminThemeUikit::hookClearCaches() does its own
	 *
	 * @param HookEvent $event
	 *
	 */
	public function hookClearNavCache(HookEvent $event) {
		$page = $event->arguments(0);
		if($page instanceof Page) {
			$changes = $event->arguments(1);
			$user = $this->wire()->user;
			$clear = $page->template->name === 'admin' || ($user && $page->id === $user->id && is_array($changes) && in_array('language', $changes));
			if(!$clear) return;
		}
		$this->wire()->session->removeFor($this, (string) $this->navCacheKey());
	}

	/**
	 * Render one nav item (and children) as list markup
	 *
	 * @param array $item
	 * @param int $level
	 * @return string
	 *
	 */
	protected function renderNavItem(array $item, $level) {
		// markup follows AdminThemeUikit::renderPrimaryNavItem() so upstream main.js drives hover,
		// flyout submenus (jQuery UI menu) and AJAX submenus (pw-has-ajax-items + data-json) on
		// legacy pages; scripts/main.js gives the same behaviour on native pages
		$sanitizer = $this->wire()->sanitizer;
		$title = $sanitizer->entities1($item['title']);
		$url = $sanitizer->entities($item['url']);
		$id = (int) $item['id'];
		$parentId = (int) $item['parent_id'];
		$icon = empty($item['icon']) ? '' : $this->renderNavIcon($item['icon']);
		$children = empty($item['children']) ? array() : $item['children'];
		if($level === 0) {
			// the current section is marked per request, after the session's copy (markCurrentNavItem())
			$class = "pw-nav-item pw-nav-item-top page-$id-";
			// top level is text only, as Uikit and Boss render it
			if(!count($children)) return "<li class='$class'><a href='$url'>$title</a></li>";
			$my = in_array($item['name'], array('access', 'page', 'module'), true) ? 'left top' : 'left-1 top';
			$out = "<li class='$class pw-nav-item-parent pw-dropdown'>" .
				"<a href='$url' id='prnav-page-$id' data-from='prnav-page-$parentId' class='pw-dropdown-toggle' aria-haspopup='true' aria-expanded='false'>$title</a>" .
				"<ul class='pw-dropdown-menu prnav' data-my='$my' data-at='left bottom' style='display:none'>";
			foreach($children as $child) $out .= $this->renderNavItem($child, $level + 1);
			return $out . "</ul></li>";
		}
		$out = "<li class='page-$id-'>";
		if(count($children)) {
			$out .= "<a class='pw-has-items' data-from='prnav-page-$parentId' href='$url'>$icon$title</a><ul>";
			foreach($children as $child) $out .= $this->renderNavItem($child, $level + 1);
			$out .= "</ul>";
		} else if(!empty($item['navJSON'])) {
			$json = $sanitizer->entities($item['navJSON']);
			$out .= "<a class='pw-has-items pw-has-ajax-items' data-from='prnav-page-$parentId' data-json='$json' href='$url'>$icon$title</a><ul></ul>";
		} else {
			$out .= "<a href='$url'>$icon$title</a>";
		}
		return $out . "</li>";
	}

	/**
	 * Render user navigation (view site, profile, logout)
	 *
	 * @return string
	 *
	 */
	public function renderUserNav() {
		$sanitizer = $this->wire()->sanitizer;
		$user = $this->wire()->user;
		$out = '';
		// attributes as AdminThemeUikit::renderUserNavItems() passes them (core 3.0.248 user nav
		// items may carry id, class, data-* and on* handlers): href, target, class, id, data-*, on*
		$allowAttrs = array('href', 'target', 'class', 'id');
		foreach($this->getUserNavArray() as $item) {
			if(isset($item['url'])) $item['href'] = $item['url'];
			$title = $sanitizer->entities1($item['title']);
			$icon = empty($item['icon']) ? '' : $this->renderNavIcon($item['icon']);
			$attrs = '';
			foreach($item as $name => $value) {
				if(!is_string($name) || is_array($value) || is_object($value)) continue;
				// an attribute name and nothing else (audit SE6); an on* handler is core's contract and
				// stays, but a Content-Security-Policy without 'unsafe-inline' blocks it
				if(in_array($name, $allowAttrs, true) || preg_match('/^(data-[a-z0-9_.-]+|on[a-z]+)$/', $name)) {
					if($value === '' || $value === null) continue;
					$attrs .= " $name='" . $sanitizer->entities((string) $value) . "'";
				}
			}
			$out .= "<li><a$attrs>$icon$title</a></li>";
		}
		$name = $sanitizer->entities1($user->name);
		// the name links to the profile when the user may edit it (touch: a second tap follows it);
		// otherwise it only opens the menu, a button (audit SU2)
		$profile = $user->hasPermission('profile-edit') ? " href='" . $this->wire()->sanitizer->entities($this->wire()->urls->admin . 'profile/') . "'" : " href='#' role='button'";
		return
			"<ul class='pw-user-nav'><li class='pw-dropdown'>" .
			"<a id='tools-toggle' class='pw-dropdown-toggle' aria-haspopup='true' aria-expanded='false'$profile>" .
			$this->renderNavIcon('user') . $name . "</a>" .
			"<ul class='pw-dropdown-menu' data-my='right top' data-at='right bottom' style='display:none'>$out" . $this->renderSlot('user-nav') . $this->renderColorPicker() . "</ul>" .
			"</li></ul>";
	}

	/**
	 * Display controls left of the user menu (0.11.0): interface scale (smaller, larger) and the
	 * colour scheme (auto, light, dark). scripts/main.js keeps both per user in this browser
	 * (prefs, under prefsKey()) and updates icons, names and the disabled ends.
	 *
	 * @return string
	 *
	 */
	public function renderViewControls() {
		$sanitizer = $this->wire()->sanitizer;
		$button = function($attrs, $icon, $label) use($sanitizer) {
			$label = $sanitizer->entities1($label);
			return "<button type='button' class='pw-view-button'$attrs title='$label' aria-label='$label'>" .
				"<i class='fa fa-fw fa-$icon' aria-hidden='true'></i></button>";
		};
		$labels = array(
			'auto' => __('Scheme: auto', __FILE__),
			'light' => __('Scheme: light', __FILE__),
			'dark' => __('Scheme: dark', __FILE__),
		);
		$attrs = ' data-pw-scheme-toggle';
		foreach($labels as $key => $label) $attrs .= " data-label-$key='" . $sanitizer->entities($label) . "'";
		// the configured scheme until scripts/main.js puts the user's own in its place (audit SU6)
		$scheme = $this->getColorScheme();
		$icons = array('auto' => 'adjust', 'light' => 'sun-o', 'dark' => 'moon-o');
		return "<div class='pw-view-controls' role='group' aria-label='" . $sanitizer->entities1($this->shellLabel('display')) . "'>" .
			$button(" data-pw-scale='-1'", 'search-minus', $this->shellLabel('smaller')) .
			$button(" data-pw-scale='1'", 'search-plus', $this->shellLabel('larger')) .
			// the scale in percent (0.23.0), filled in by scripts/main.js; a click goes back to 100 %
			"<button type='button' class='pw-view-button pw-view-scale' data-pw-scale-reset title='" .
				$sanitizer->entities1($this->shellLabel('resetScale')) . "'>100%</button>" .
			$button($attrs, $icons[$scheme] ?? 'adjust', $labels[$scheme] ?? $labels['auto']) .
			"</div>";
	}

	/**
	 * localStorage key of this user's display settings in this browser (scripts/main.js prefs):
	 * derived from the user id with the site's secret salt, so it names no user and differs
	 * between sites. Empty for a guest (the login screen uses the last user's settings).
	 *
	 * @return string
	 *
	 */
	public function prefsKey() {
		$user = $this->wire()->user;
		if(!$user || !$user->isLoggedin()) return '';
		$config = $this->wire()->config;
		$salt = (string) $config->userAuthSalt;
		if($salt === '') $salt = $config->paths->root . $config->dbName;
		return 'pwPrefs.' . substr(hash_hmac('sha256', 'AdminThemeBridge.prefs.' . $user->id, $salt), 0, 20);
	}

	/**
	 * Render breadcrumbs
	 *
	 * With extendedBreadcrumbs (default on, AdminThemeBoss's behaviour): hidden on the page tree,
	 * and when there are fewer than two crumbs except in the page editor; a quick link to the page
	 * tree first; an edit link after every crumb whose page the user may edit; in the page editor
	 * the parent crumb opens the tree at that page.
	 *
	 * @return string
	 *
	 */
	public function ___renderBreadcrumbs() {
		$breadcrumbs = $this->wire()->breadcrumbs;
		if(!$breadcrumbs || !count($breadcrumbs)) return '';
		if($this->isModal || !$this->isLoggedIn) return '';
		$sanitizer = $this->wire()->sanitizer;
		$extended = (bool) $this->extendedBreadcrumbs;
		// the process field may hold the module itself (instantiated): core compares its name (BG3)
		$process = (string) $this->wire()->page->process;
		$isPageEdit = $process === 'ProcessPageEdit';
		if($extended) {
			if($process === 'ProcessPageList') return '';
			if(count($breadcrumbs) < 2 && !$isPageEdit) return '';
		}
		$out = '';
		if($extended) {
			$treeUrl = $sanitizer->entities($this->wire()->urls->admin . 'page/');
			// icon-only links: named for assistive technology, not by their title alone (audit SU8)
			$treeLabel = $sanitizer->entities1(__('Page tree', __FILE__));
			$out .= "<li class='pw-breadcrumb-tree'><a href='$treeUrl' title='$treeLabel' aria-label='$treeLabel'>" . $this->renderIcon('sitemap') . "</a></li>";
		}
		$editPage = null;
		if($isPageEdit) {
			$p = $this->wire()->process;
			if($p && method_exists($p, 'getPage')) $editPage = $p->getPage();
		}
		// the pages behind the crumbs, loaded in one query (audit PP6)
		$crumbPages = array();
		if($extended) {
			$ids = array();
			foreach($breadcrumbs as $breadcrumb) {
				if(preg_match('/[?&]open=(\d+)/', (string) $breadcrumb->url, $m)) $ids[] = (int) $m[1];
			}
			if($editPage && $editPage->parent_id) $ids[] = (int) $editPage->parent_id;
			$ids = array_values(array_unique(array_filter($ids)));
			if(count($ids)) foreach($this->wire()->pages->getById($ids) as $p) $crumbPages[$p->id] = $p;
		}
		foreach($breadcrumbs as $breadcrumb) {
			// as AdminThemeUikit: markup a Process set for the crumb, else its title, translated
			$title = (string) $breadcrumb->get('titleMarkup');
			if($title === '') $title = $sanitizer->entities1($this->_($breadcrumb->title));
			$href = (string) $breadcrumb->url;
			$edit = '';
			if($extended) {
				$id = 0;
				if(preg_match('/[?&]open=(\d+)/', $href, $m)) $id = (int) $m[1];
				if(!$id && $editPage && $editPage->parent_id && strpos($href, '../') !== false) {
					$id = (int) $editPage->parent_id;
					$href .= (strpos($href, '?') === false ? '?' : '&') . "open=$id";
				}
				if($id) {
					$p = isset($crumbPages[$id]) ? $crumbPages[$id] : $this->wire()->pages->get($id);
					if($p->id && $p->editable()) {
						$editUrl = $sanitizer->entities($p->editUrl());
						$editLabel = $sanitizer->entities1(__('Edit', __FILE__)) . ': ' . $sanitizer->entities1(strip_tags($title));
						$edit = "<a class='pw-breadcrumb-edit' href='$editUrl' title='" .
							$sanitizer->entities1(__('Edit', __FILE__)) . "' aria-label='$editLabel'>" . $this->renderIcon('pencil') . "</a>";
					}
				}
			}
			$url = $sanitizer->entities($href);
			$out .= "<li><a href='$url'>$title</a>$edit</li>";
		}
		// a navigation landmark of its own (audit SU1); the list keeps its class for CSS and modules
		return "<nav class='pw-breadcrumbs-nav' aria-label='" . $sanitizer->entities1($this->shellLabel('breadcrumbs')) . "'><ul class='pw-breadcrumbs'>$out</ul></nav>";
	}

	/**
	 * Render the "Add New" button with its dropdown of templates (page tree only)
	 *
	 * @return string
	 *
	 */
	public function renderAddNewButton() {
		$actions = $this->getAddNewActions();
		if(!count($actions)) return '';
		$sanitizer = $this->wire()->sanitizer;
		$label = $sanitizer->entities1($this->getAddNewLabel());
		$items = '';
		foreach($actions as $action) {
			$url = $sanitizer->entities($action['url']);
			$title = $sanitizer->entities1($action['label']);
			$icon = empty($action['icon']) ? '' : $this->renderNavIcon($action['icon']);
			$items .= "<li><a href='$url'>$icon$title</a></li>";
		}
		return
			"<div class='pw-dropdown pw-add-new'>" .
			"<button type='button' class='ui-button pw-dropdown-toggle'>" . $this->renderIcon('plus-circle') . " $label</button>" .
			"<ul class='pw-dropdown-menu' data-my='right top' data-at='right bottom' style='display:none'>$items</ul>" .
			"</div>";
	}

	/**
	 * Maximum content width in px (0 = none), within 0..4000
	 *
	 * @return int
	 *
	 */
	public function getMaxWidth() {
		$values = $this->appearanceValues();
		return self::validMaxWidth($values['maxWidth']);
	}

	/**
	 * Field label size in rem, within 0.75..1.25, else the default 0.875 (0.30.0)
	 *
	 * @return float
	 *
	 */
	public function getLabelSize() {
		$values = $this->appearanceValues();
		return self::validLabelSize($values['labelSize']);
	}

	/**
	 * Height of inputs, selects and buttons in rem, within 1.75..3.5, else the default 2.25 (0.30.0)
	 *
	 * @return float
	 *
	 */
	public function getControlHeight() {
		$values = $this->appearanceValues();
		return self::validControlHeight($values['controlHeight']);
	}
}
