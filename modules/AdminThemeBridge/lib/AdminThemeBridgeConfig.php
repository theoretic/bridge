<?php namespace ProcessWire;

/**
 * AdminThemeBridge: Module configuration screen
 *
 * Part of the AdminThemeBridge class, split by job into traits (audit PA1); `$this` is the theme.
 * Constants and properties stay in AdminThemeBridge.module.php.
 *
 */
trait AdminThemeBridgeConfig {

	/**
	 * A note on each Appearance field whose value an extension's appearance() hook sets for the
	 * admin (0.30.0): the field keeps the stored value, which applies when no extension sets one
	 *
	 * @param InputfieldWrapper $fs The Appearance fieldset
	 *
	 */
	protected function appearanceNotes(InputfieldWrapper $fs) {
		$sanitizer = $this->wire()->sanitizer;
		$stored = $this->storedAppearance();
		$values = $this->appearanceValues();
		$trim = function($v) { return is_scalar($v) ? trim((string) $v) : ''; };
		// each value as the admin uses it: validated as the readers do
		$effective = array(
			'variant' => array($this->validVariant($stored['variant'], $stored['primaryColor']), $this->validVariant($values['variant'], $values['primaryColor'])),
			'primaryColor' => array(self::hexColor($trim($stored['primaryColor'])), self::hexColor($trim($values['primaryColor']))),
			'colorScheme' => array(self::validColorScheme($stored['colorScheme']), self::validColorScheme($values['colorScheme'])),
			'logoURL' => array($trim($stored['logoURL']), $trim($values['logoURL'])),
			'logoURLDark' => array($trim($stored['logoURLDark']), $trim($values['logoURLDark'])),
			'maxWidth' => array(self::validMaxWidth($stored['maxWidth']), self::validMaxWidth($values['maxWidth'])),
			'labelSize' => array(self::validLabelSize($stored['labelSize']), self::validLabelSize($values['labelSize'])),
			'controlHeight' => array(self::validControlHeight($stored['controlHeight']), self::validControlHeight($values['controlHeight'])),
		);
		foreach($effective as $name => $pair) {
			if((string) $pair[0] === (string) $pair[1]) continue;
			$f = $fs->getChildByName($name);
			if(!$f) continue;
			$shown = (string) $pair[1] === '' ? __('none', __FILE__) : (string) $pair[1];
			$note = sprintf(__('An extension sets this for the admin: %s. The value saved here applies when no extension sets one.', __FILE__), $sanitizer->entities($shown));
			$f->notes = trim((string) $f->notes) === '' ? $note : $f->notes . "\n" . $note;
		}
	}

	public function getModuleConfigInputfields(InputfieldWrapper $inputfields) {
		parent::getModuleConfigInputfields($inputfields);
		$modules = $this->wire()->modules;

		// the two settings AdminThemeFramework adds (login screen, users by role) go first, in Users
		/** @var InputfieldFieldset $fs */
		$fs = $modules->get('InputfieldFieldset');
		$fs->attr('name', '_users');
		$fs->label = __('Users', __FILE__);
		$fs->icon = 'users';
		$inputfields->add($fs);
		foreach(array('useAsLogin', '_setAdminThemeRoleId') as $name) {
			$f = $inputfields->getChildByName($name);
			if(!$f) continue;
			$inputfields->remove($f);
			$fs->add($f);
		}

		/** @var InputfieldFieldset $fs */
		$fs = $modules->get('InputfieldFieldset');
		$fs->attr('name', '_appearance');
		$fs->label = __('Appearance', __FILE__);
		$fs->icon = 'paint-brush';
		$inputfields->add($fs);
		// the fields show and save the stored settings; an extension's appearance() hook may set
		// others for the admin, and the fields it overrides say so (0.30.0)
		$stored = $this->storedAppearance();

		/** @var InputfieldRadios $f */
		$f = $modules->get('InputfieldRadios');
		$f->attr('name', 'variant');
		$f->label = __('Colour', __FILE__);
		$f->addOption('red', __('ProcessWire (default)', __FILE__));
		$f->addOption('blue', __('Blue', __FILE__));
		$f->addOption('vibrant', __('Vibrant', __FILE__));
		$f->addOption('black', __('Black', __FILE__));
		$f->addOption('pink', __('Pink', __FILE__));
		$f->addOption('green', __('Green', __FILE__));
		$f->addOption('custom', __('Custom colour', __FILE__));
		$f->optionColumns = 1;
		$f->attr('value', in_array($stored['variant'], $this->variants, true) ? $stored['variant'] : 'red');
		$f->columnWidth = 50;
		$fs->add($f);

		/** @var InputfieldText $f */
		$f = $modules->get('InputfieldText');
		$f->attr('name', 'primaryColor');
		$f->label = __('Custom colour', __FILE__);
		$f->description = __('Hex value such as #3584EA. Hover, tints and shadows are derived from it.', __FILE__);
		$f->attr('placeholder', '#3584EA');
		$f->attr('value', (string) $stored['primaryColor']);
		// a value the theme cannot use falls back to blue: say so (audit SU9)
		$color = trim((string) $stored['primaryColor']);
		if($color !== '' && self::hexColor($color) === '') {
			$f->error(sprintf(__('Not a hex colour (#RRGGBB): %s. The blue preset is used instead.', __FILE__), $color));
		}
		$f->showIf = 'variant=custom';
		$f->columnWidth = 50;
		$fs->add($f);

		/** @var InputfieldCheckbox $f */
		$f = $modules->get('InputfieldCheckbox');
		$f->attr('name', 'userColors');
		$f->label = __('Users choose their own colour', __FILE__);
		$f->label2 = __('Users choose their own colour', __FILE__);
		$f->description = __('A colour picker in the user menu: each user can take another preset or a colour of their own, kept with the user and used on every device. The colour above stays the default and is what the login screen shows.', __FILE__);
		$f->attr('value', 1);
		if($this->userColors) $f->attr('checked', 'checked');
		$f->collapsed = Inputfield::collapsedNever;
		$fs->add($f);

		/** @var InputfieldRadios $f */
		$f = $modules->get('InputfieldRadios');
		$f->attr('name', 'colorScheme');
		$f->label = __('Colour scheme', __FILE__);
		$f->notes = __('Each user can override this from the user menu; the choice is kept in the browser.', __FILE__);
		$f->addOption('auto', __('Follow the operating system (default)', __FILE__));
		$f->addOption('light', __('Light', __FILE__));
		$f->addOption('dark', __('Dark', __FILE__));
		$f->attr('value', self::validColorScheme($stored['colorScheme']));
		$f->columnWidth = 50;
		$fs->add($f);

		/** @var InputfieldText $f */
		$f = $modules->get('InputfieldText');
		$f->attr('name', 'logoURL');
		$f->label = __('Logo URL', __FILE__);
		$f->description = __('Relative to the site root, e.g. site/templates/admin-logo.svg. Empty for the ProcessWire mark from the installed core.', __FILE__);
		$f->attr('value', (string) $stored['logoURL']);
		$f->columnWidth = 50;
		$fs->add($f);

		/** @var InputfieldText $f */
		$f = $modules->get('InputfieldText');
		$f->attr('name', 'logoURLDark');
		$f->label = __('Logo URL for the dark scheme', __FILE__);
		$f->description = __('Optional. Shown instead of the logo above when the dark scheme is on.', __FILE__);
		$f->attr('value', (string) $stored['logoURLDark']);
		$f->columnWidth = 50;
		$fs->add($f);

		/** @var InputfieldInteger $f */
		$f = $modules->get('InputfieldInteger');
		$f->attr('name', 'maxWidth');
		$f->label = __('Maximum content width (px), 0 for none', __FILE__);
		$f->attr('value', self::validMaxWidth($stored['maxWidth']));
		$f->attr('min', 0);
		$f->attr('max', 4000);
		$f->columnWidth = 50;
		$fs->add($f);

		// sizes in rem (1rem = 16px at 100 %), so the interface scale applies to them
		/** @var InputfieldFloat $f */
		$f = $modules->get('InputfieldFloat');
		$f->attr('name', 'labelSize');
		$f->label = __('Field label size (rem)', __FILE__);
		$f->description = __('0.75 to 1.25; the default 0.875 is 14px at 100 %.', __FILE__);
		$f->precision = 4;
		$f->inputType = 'number';
		$f->attr('min', 0.75);
		$f->attr('max', 1.25);
		$f->attr('step', 0.0625);
		$f->attr('value', self::validLabelSize($stored['labelSize']));
		$f->columnWidth = 50;
		$fs->add($f);

		/** @var InputfieldFloat $f */
		$f = $modules->get('InputfieldFloat');
		$f->attr('name', 'controlHeight');
		$f->label = __('Control height (rem)', __FILE__);
		$f->description = __('Height of inputs, selects and buttons: 1.75 to 3.5; the default 2.25 is 36px at 100 %.', __FILE__);
		$f->precision = 4;
		$f->inputType = 'number';
		$f->attr('min', 1.75);
		$f->attr('max', 3.5);
		$f->attr('step', 0.0625);
		$f->attr('value', self::validControlHeight($stored['controlHeight']));
		$f->columnWidth = 50;
		$fs->add($f);
		$this->appearanceNotes($fs);

		/** @var InputfieldFieldset $fs */
		$fs = $modules->get('InputfieldFieldset');
		$fs->attr('name', '_features');
		$fs->label = __('Features', __FILE__);
		$fs->icon = 'toggle-on';
		$inputfields->add($fs);

		/** @var InputfieldCheckbox $f */
		$f = $modules->get('InputfieldCheckbox');
		$f->attr('name', 'extendedBreadcrumbs');
		$f->label = __('Extended breadcrumbs', __FILE__);
		$f->description = __('Page tree shortcut, edit links on crumbs, hidden on the page tree and when there is only one crumb.', __FILE__);
		$f->attr('value', 1);
		if($this->extendedBreadcrumbs) $f->attr('checked', 'checked');
		$f->columnWidth = 25;
		$fs->add($f);

		/** @var InputfieldCheckbox $f */
		$f = $modules->get('InputfieldCheckbox');
		$f->attr('name', 'pageTreeDrawer');
		$f->label = __('Page tree on each page', __FILE__);
		$f->description = __('A tree button beside the logo on every admin screen but the page tree itself opens the page tree in a drawer.', __FILE__);
		$f->attr('value', 1);
		if($this->pageTreeDrawer) $f->attr('checked', 'checked');
		$f->columnWidth = 25;
		$fs->add($f);

		/** @var InputfieldCheckbox $f */
		$f = $modules->get('InputfieldCheckbox');
		$f->attr('name', 'history');
		$f->label = __('Show history', __FILE__);
		$f->description = __('A history button beside the logo opens the admin screens the user visited, newest first, with how often each was visited. The history is kept with the user, so it is the same on every device.', __FILE__);
		$f->attr('value', 1);
		if($this->history) $f->attr('checked', 'checked');
		$f->columnWidth = 25;
		$fs->add($f);

		/** @var InputfieldInteger $f */
		$f = $modules->get('InputfieldInteger');
		$f->attr('name', 'historySteps');
		$f->label = __('History steps', __FILE__);
		$f->description = __('How many entries the history keeps; the oldest go first. Default 100.', __FILE__);
		$f->attr('value', $this->getHistorySteps());
		$f->attr('min', 1);
		$f->attr('max', 10000);
		$f->columnWidth = 25;
		$fs->add($f);

		/** @var InputfieldCheckbox $f */
		$f = $modules->get('InputfieldCheckbox');
		$f->attr('name', 'pageSaveInPlace');
		$f->label = __('Save without reload', __FILE__);
		$f->description = __('Save, Publish and Save + Keep Unpublished in the page editor update the page in place, and so does Save in the field, template, module, user, role, permission and profile editors (on pages without jQuery). Shift+click a save button for a classic save; other save actions, Delete, template changes and modal windows always reload.', __FILE__);
		$f->attr('value', 1);
		if($this->pageSaveInPlace) $f->attr('checked', 'checked');
		$f->columnWidth = 25;
		$fs->add($f);

		/** @var InputfieldRadios $f */
		$f = $modules->get('InputfieldRadios');
		$f->attr('name', 'savePosition');
		$f->label = __('Save button position', __FILE__);
		$f->description = __('Where Save, Publish and their menu stay in view on edit screens while the page scrolls: below the masthead at the top of the page, or at the bottom of the window, below the form at the end of the page. Modal windows keep their buttons in the dialog footer.', __FILE__);
		$f->addOption('top', __('Top (default)', __FILE__));
		$f->addOption('bottom', __('Bottom', __FILE__));
		$f->optionColumns = 1;
		$f->attr('value', $this->get('savePosition') === 'bottom' ? 'bottom' : 'top');
		$f->columnWidth = 25;
		$fs->add($f);

		/** @var InputfieldCheckbox $f */
		$f = $modules->get('InputfieldCheckbox');
		$f->attr('name', 'pageAddSkipTemplate');
		$f->label = __('Step 2 if template auto-selected', __FILE__);
		$f->description = __('When every page under the parent uses one template, or the parent allows only one, Add New creates the page with that template and opens it in the page editor, without the Add New form. A notice names the template. A template chosen in the link (such as Add New shortcuts) still shows the form.', __FILE__);
		$f->notes = __('The new page starts unpublished, with a placeholder name that the title replaces on the first save. A page left without saving stays unpublished; after a day it goes to the trash the next time a page is added this way.', __FILE__);
		$f->attr('value', 1);
		if($this->pageAddSkipTemplate) $f->attr('checked', 'checked');
		$f->columnWidth = 25;
		$fs->add($f);

		/** @var InputfieldCheckbox $f */
		$f = $modules->get('InputfieldCheckbox');
		$f->attr('name', 'dangerWarn');
		$f->label = __('Warn before risky actions', __FILE__);
		$f->description = __('A dialog names what is lost before it goes: a file or image that replaces the one in a single-file field, an upload that overwrites a file of the same name, Save and Replace in the image editor, deleted image variations, B&W, Sepia and Reduce 50%, a module uninstall, a comment set to Delete, a published page renamed without path history, a page sent to the trash from the page tree, images moved into a file field and a new repeater item removed with what was typed in it.', __FILE__);
		$f->notes = __('Confirmations the core and this theme already show stay either way.', __FILE__);
		$f->attr('value', 1);
		if($this->dangerWarn) $f->attr('checked', 'checked');
		$f->columnWidth = 25;
		$fs->add($f);

		/** @var InputfieldCheckbox $f */
		$f = $modules->get('InputfieldCheckbox');
		$f->attr('name', 'changesWarn');
		$f->label = __('Warn about changes made elsewhere', __FILE__);
		$f->description = __('When the user comes back to an admin tab, a dialog lists what changed since the screen opened, in another tab, browser or machine: on the page editor its page, template and fields (repeater and FieldsetPage items included), on Add New the template, on the field and template editors that field or template. It names who saved and when and, where the user may see them, the settings before and after.', __FILE__);
		$f->notes = __('Saves made outside the admin (API scripts, migrations, the command line) change fields and templates without a warning. Changes are logged on admin saves whichever admin theme the saving user has.', __FILE__);
		$f->attr('value', 1);
		if($this->changesWarn) $f->attr('checked', 'checked');
		$f->columnWidth = 25;
		$fs->add($f);

		/** @var InputfieldInteger $f */
		$f = $modules->get('InputfieldInteger');
		$f->attr('name', 'changesDays');
		$f->label = __('Days the change log keeps', __FILE__);
		$f->description = __('Changes older than this are removed from the log; a screen left open longer is no longer warned about them. Default 30.', __FILE__);
		$f->attr('value', $this->getChangesDays());
		$f->attr('min', 1);
		$f->attr('max', 3650);
		$f->showIf = 'changesWarn=1';
		$f->columnWidth = 25;
		$fs->add($f);

		/** @var InputfieldInteger $f */
		$f = $modules->get('InputfieldInteger');
		$f->attr('name', 'dataTableSortRows');
		$f->label = __('Datatable sortable rows threshold', __FILE__);
		$f->description = __('A data table sorts by its column headers only when it has at least this many rows; a shorter table shows no sort arrows. Default 10.', __FILE__);
		$f->notes = __('A table split into pages counts the rows of its page. Tables that never sort under this theme (the Lister\'s, which sorts on the server, and third-party tables made unsortable) stay so. 0 sorts every table.', __FILE__);
		$f->attr('value', $this->getDataTableSortRows());
		$f->attr('min', 0);
		$f->attr('max', 10000);
		$f->columnWidth = 25;
		$fs->add($f);

		/** @var InputfieldCheckbox $f */
		$f = $modules->get('InputfieldCheckbox');
		$f->attr('name', 'extensionDev');
		$f->label = __('Extension development', __FILE__);
		$f->description = __('For superusers only: the client module of an extension or component in the site modules is loaded by its file time instead of its module version, so an edited module is fetched fresh on the next page load. Leave it off on a live site.', __FILE__);
		$f->notes = __('With tools/extension-dev.js the page also reloads the module when its file changes.', __FILE__);
		$f->attr('value', 1);
		if($this->get('extensionDev')) $f->attr('checked', 'checked');
		$f->columnWidth = 25;
		$fs->add($f);

		/** @var InputfieldFieldset $fs */
		$fs = $modules->get('InputfieldFieldset');
		$fs->attr('name', '_legacy');
		$fs->label = __('Legacy', __FILE__);
		$fs->icon = 'history';
		$inputfields->add($fs);

		/** @var InputfieldRadios $f */
		$f = $modules->get('InputfieldRadios');
		$f->attr('name', 'legacyStack');
		$f->label = __('Legacy script stack (jQuery, jQuery UI, inputfields.js, main.js)', __FILE__);
		$f->addOption(self::legacyAuto, __('Load only when the page has a legacy Inputfield or Process (default)', __FILE__));
		$f->addOption(self::legacyAlways, __('Always load (every admin page)', __FILE__));
		$f->attr('value', $this->legacyStack);
		$f->columnWidth = 50;
		$fs->add($f);

		/** @var InputfieldRadios $f */
		$f = $modules->get('InputfieldRadios');
		$f->attr('name', 'uikit');
		$f->label = __('UIkit for modules written for AdminThemeUikit', __FILE__);
		$f->description = __('UIkit\'s script and a UIkit stylesheet in this theme\'s colours, for modules that use UIkit components (uk-grid, uk-modal, UIkit.notification(), ...).', __FILE__);
		$f->addOption(self::uikitAuto, __('Load only on pages that use UIkit (default)', __FILE__));
		$f->addOption(self::uikitAlways, __('Always load (every admin page)', __FILE__));
		$f->addOption(self::uikitNever, __('Never load', __FILE__));
		$mode = $this->get('uikit');
		$f->attr('value', in_array($mode, array(self::uikitAuto, self::uikitAlways, self::uikitNever), true) ? $mode : self::uikitAuto);
		$f->columnWidth = 50;
		$fs->add($f);

		/** @var InputfieldTextarea $f */
		$f = $modules->get('InputfieldTextarea');
		$f->attr('name', 'printScripts');
		$f->label = __('Site scripts that never wait for the legacy stack', __FILE__);
		$f->description = __('On pages without jQuery, a site module script that calls jQuery is held back until the stack loads. One URL part per line (such as a module directory name) for scripts that work without it although they mention jQuery.', __FILE__);
		$f->attr('rows', 3);
		$f->attr('value', (string) $this->get('printScripts'));
		$f->collapsed = Inputfield::collapsedBlank;
		$fs->add($f);

		/** @var InputfieldTextarea $f */
		$f = $modules->get('InputfieldTextarea');
		$f->attr('name', 'nativeOverrides');
		$f->label = __('Native or legacy, per class', __FILE__);
		$f->description = __('One "ClassName=native" or "ClassName=legacy" per line, for an Inputfield or Process class: "native" runs it without the legacy stack (it must need neither jQuery nor inputfields.js), "legacy" always loads the stack where it renders. Wins over the theme\'s own list and over BridgeComponent.', __FILE__);
		$f->notes = __('Example: InputfieldSeoNeoPreview=native', __FILE__);
		$f->attr('rows', 3);
		$f->attr('value', (string) $this->get('nativeOverrides'));
		$bad = $this->nativeOverrideErrors();
		if(count($bad)) $f->error(sprintf(__('Ignored (not ClassName=native|legacy): %s', __FILE__), implode(', ', $bad)));
		$f->collapsed = count($bad) ? Inputfield::collapsedNo : Inputfield::collapsedBlank;
		$fs->add($f);
	}
}
