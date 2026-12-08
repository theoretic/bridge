<?php namespace ProcessWire;

// a module may have declared the interface already (docs/contract.md 2)
if(!interface_exists('ProcessWire\\BridgeComponent', false)) require_once(__DIR__ . '/BridgeComponent.php');
if(!interface_exists('ProcessWire\\BridgeExtension', false)) require_once(__DIR__ . '/BridgeExtension.php');
// the class, split by job into traits (lib/, audit PA1)
require_once(__DIR__ . '/lib/AdminThemeBridgeShell.php');
require_once(__DIR__ . '/lib/AdminThemeBridgeHealth.php');
require_once(__DIR__ . '/lib/AdminThemeBridgeLegacy.php');
require_once(__DIR__ . '/lib/AdminThemeBridgeScripts.php');
require_once(__DIR__ . '/lib/AdminThemeBridgeRewrites.php');
require_once(__DIR__ . '/lib/AdminThemeBridgeTables.php');
require_once(__DIR__ . '/lib/AdminThemeBridgeUikit.php');
require_once(__DIR__ . '/lib/AdminThemeBridgeComponents.php');
require_once(__DIR__ . '/lib/AdminThemeBridgeConfig.php');
require_once(__DIR__ . '/lib/AdminThemeBridgeAssetPlan.php');
require_once(__DIR__ . '/lib/AdminThemeBridgeHead.php');
require_once(__DIR__ . '/lib/AdminThemeBridgePageAdd.php');
require_once(__DIR__ . '/lib/AdminThemeBridgeFiles.php');
require_once(__DIR__ . '/lib/AdminThemeBridgeCsp.php');
require_once(__DIR__ . '/lib/AdminThemeBridgeUserColors.php');
require_once(__DIR__ . '/lib/AdminThemeBridgeDrawers.php');
require_once(__DIR__ . '/lib/AdminThemeBridgeHistory.php');
require_once(__DIR__ . '/lib/AdminThemeBridgeChanges.php');
require_once(__DIR__ . '/lib/AdminThemeBridgeExtensions.php');
require_once(__DIR__ . '/lib/AdminThemeBridgeSearch.php');

/**
 * AdminThemeBridge
 *
 * The Bridge admin shell. Renders its own page frame (masthead, navigation, breadcrumbs,
 * notices, content, footer) and leaves every Inputfield and Process module exactly as
 * upstream renders it.
 *
 * Legacy stack (jQuery, jQuery UI, inputfields.js, main.js and everything registered by the
 * Jquery* modules):
 *  - `legacyStack = always`: printed on every page (milestone 1.1 behaviour).
 *  - `legacyStack = auto`: printed only when the page rendered an Inputfield or ran a Process
 *    that does not implement BridgeComponent. Otherwise the URLs are handed to the client
 *    (ProcessWire.config.AdminThemeBridge.legacyScripts) and scripts/main.js loads them the
 *    moment legacy markup appears in the DOM (AJAX-loaded fields, modals).
 *
 * Original work, MIT. Extends the core AdminThemeFramework (wire/core/Admin/).
 */
class AdminThemeBridge extends AdminThemeFramework implements Module, ConfigurableModule {

	use AdminThemeBridgeShell;
	use AdminThemeBridgeHealth;
	use AdminThemeBridgeLegacy;
	use AdminThemeBridgeScripts;
	use AdminThemeBridgeRewrites;
	use AdminThemeBridgeTables;
	use AdminThemeBridgeUikit;
	use AdminThemeBridgeComponents;
	use AdminThemeBridgeConfig;
	use AdminThemeBridgeHead;
	use AdminThemeBridgePageAdd;
	use AdminThemeBridgeFiles;
	use AdminThemeBridgeCsp;
	use AdminThemeBridgeUserColors;
	use AdminThemeBridgeDrawers;
	use AdminThemeBridgeHistory;
	use AdminThemeBridgeChanges;
	use AdminThemeBridgeExtensions;
	use AdminThemeBridgeSearch;

	public static function getModuleInfo() {
		return array(
			'title' => 'Bridge',
			'version' => '1.10.0',
			'summary' => 'Native-component admin shell that still runs every existing Inputfield and Process module.',
			'author' => 'Alexei Tarasov',
			'autoload' => 'template=admin',
			// FilenameArray::urls() is 3.0.227, ModulesInfo::moduleInfoCache() 3.0.218
			'requires' => 'ProcessWire>=3.0.227, PHP>=8.1',
			'icon' => 'cubes',
			'href' => 'https://github.com/theoretic/bridge',
		);
	}

	/**
	 * Version of the extension contract (BridgeExtension, docs/extensions.md), semver'd apart from
	 * the module version and from the component contract (`Bridge.contract`). Frozen for 1.x: entries
	 * may be added in a minor, none removed or changed before 2.0 (ADR 0024)
	 *
	 */
	const extensionContract = '1.0';

	/**
	 * The extension contract versions this theme honours, the current one last. A manifest is
	 * compatible when its range takes any of them (contractCompatible()), so an additive contract
	 * keeps the manifests written for the older ones. A contract that removes or changes something
	 * drops the older versions from this list.
	 *
	 */
	const extensionContracts = array('0.1', '0.2', '1.0');

	/**
	 * What the theme's template files (default.php, _main.php, init.php...) need from this class.
	 * Raise it when a template file starts calling a method that an older class lacks. The files
	 * compare it with their own copy: when a module upgrade replaces the files during a request that
	 * already loaded the older class (ProcessWire's module download or upload), the new files would
	 * otherwise call methods the class in memory does not have.
	 *
	 */
	const templateApi = 1;

	/**
	 * The fewest rows a list needs to get the live filter (scripts/list-filter.js, 1.3.0): the
	 * Modules, Fields and Templates lists; the script has its own copy (MIN_ROWS)
	 *
	 */
	const listFilterMinRows = 10;

	const legacyAlways = 'always';
	const legacyAuto = 'auto';
	// the uikit setting's modes (the same stored values as the legacy stack's, plus never)
	const uikitAlways = 'always';
	const uikitAuto = 'auto';
	const uikitNever = 'never';

	// WireCache name of the module info cache rebuild state (ready()): the time of the last try and
	// the number of tries; the wait after a try doubles from repairInterval (seconds), and after
	// repairAttempts tries the theme stops and tells superusers (audit B7)
	const repairFlag = 'AdminThemeBridge.moduleCacheRepair';
	const repairInterval = 600;
	const repairAttempts = 5;

	/**
	 * The native map (ADR 0015, 0016; audit A19): every class the theme runs without the legacy
	 * stack, by exact class name, never by inheritance (a subclass may add jQuery scripts of its
	 * own). One place instead of seven lists; read through nativeMap(), which hooks can extend,
	 * and the nativeOverrides setting, which wins over everything.
	 *
	 * kind:
	 *  - wrapper: structure; markup is the theme's (setMarkup), behaviour (collapse, showIf) the shell's
	 *  - type: a core Inputfield that ships no JavaScript
	 *  - field: a core Inputfield whose script the runtime replaces (milestones 2.3 to 3.9)
	 *  - process: a core Process the theme's scripts stand in for
	 * pageWidget: the Page field (InputfieldPage) stays native with this widget (its own script, add
	 *   new and dependent selects, is the runtime's)
	 * scripts: a Process's stand-ins, printed after the theme script on a page without the stack
	 * scriptsAlways: printed with the stack too (the image window answers an opener without jQuery)
	 * saveInPlace: its edit form saves without a reload (scripts/page-save.js, milestone 3.8)
	 * widget: a subclass of InputfieldFile or InputfieldImage that runs on the runtime's widget for
	 *   it, 'InputfieldFile' or 'InputfieldImage' (0.24.0): the wrapper gets data-bridge-widget beside
	 *   its own data-bridge-component; moves between fields stay with the core classes. Added by a
	 *   hook on nativeMap(), never by inheritance
	 *
	 * @var array class => entry
	 *
	 */
	protected $nativeBase = array(
		// structure (core 3.0.274's InputfieldWrapper family)
		'InputfieldWrapper' => array('kind' => 'wrapper'),
		'InputfieldForm' => array('kind' => 'wrapper'),
		'InputfieldFieldset' => array('kind' => 'wrapper'),
		'InputfieldFieldsetOpen' => array('kind' => 'wrapper'),
		'InputfieldFieldsetClose' => array('kind' => 'wrapper'),
		'InputfieldFieldsetTabOpen' => array('kind' => 'wrapper'),
		'InputfieldMarkup' => array('kind' => 'wrapper'),
		// no script of their own
		'InputfieldSubmit' => array('kind' => 'type'),
		'InputfieldButton' => array('kind' => 'type'),
		'InputfieldHidden' => array('kind' => 'type'),
		// 2.3: what they need from inputfields.js (change tracking, leave warning, Enter guard,
		// invalid-open, showIf/requiredIf, collapse, columns, the Text counter) is the runtime's
		'InputfieldText' => array('kind' => 'field'),
		'InputfieldTextarea' => array('kind' => 'field'),
		'InputfieldCheckbox' => array('kind' => 'field'),
		'InputfieldRadios' => array('kind' => 'field', 'pageWidget' => true),
		'InputfieldSelect' => array('kind' => 'field', 'pageWidget' => true),
		'InputfieldInteger' => array('kind' => 'field'),
		'InputfieldFloat' => array('kind' => 'field'),
		'InputfieldURL' => array('kind' => 'field'),
		'InputfieldEmail' => array('kind' => 'field'),
		'InputfieldName' => array('kind' => 'field'),
		// 2.4: Toggle, Checkboxes and the selection widgets, their scripts replaced; language tabs
		'InputfieldToggle' => array('kind' => 'field'),
		'InputfieldCheckboxes' => array('kind' => 'field', 'pageWidget' => true),
		'InputfieldSelectMultiple' => array('kind' => 'field', 'pageWidget' => true),
		'InputfieldAsmSelect' => array('kind' => 'field', 'pageWidget' => true),
		'InputfieldPageAutocomplete' => array('kind' => 'field', 'pageWidget' => true),
		'InputfieldPageListSelect' => array('kind' => 'field', 'pageWidget' => true),
		'InputfieldPageListSelectMultiple' => array('kind' => 'field', 'pageWidget' => true),
		'InputfieldDatetime' => array('kind' => 'field'),
		'InputfieldTextTags' => array('kind' => 'field', 'pageWidget' => true),
		'InputfieldSelector' => array('kind' => 'field'),
		// 3.1 to 3.6
		'InputfieldPageTitle' => array('kind' => 'field'),
		'InputfieldPageName' => array('kind' => 'field'),
		'InputfieldFile' => array('kind' => 'field'),
		'InputfieldImage' => array('kind' => 'field'),
		'InputfieldRepeater' => array('kind' => 'field'),
		'InputfieldPageTable' => array('kind' => 'field'),
		'InputfieldIcon' => array('kind' => 'field'),
		'InputfieldPassword' => array('kind' => 'field'),
		// Processes (ADR 0016): what a screen renders keeps its own reasons (fields, scripts other
		// modules add)
		'ProcessPageEdit' => array('kind' => 'process', 'scripts' => array('scripts/wire-tabs.js', 'scripts/page-edit.js'), 'saveInPlace' => true),
		'ProcessPageList' => array('kind' => 'process'),
		'ProcessPageLister' => array('kind' => 'process', 'scripts' => array('scripts/wire-tabs.js', 'scripts/lister.js')),
		// 3.6: setup and access; users, roles and permissions are ProcessPageType lists (a Lister)
		// with ProcessPageEdit as their editor
		'ProcessModule' => array('kind' => 'process', 'scripts' => array('scripts/wire-tabs.js', 'scripts/setup.js'), 'saveInPlace' => true),
		'ProcessField' => array('kind' => 'process', 'scripts' => array('scripts/wire-tabs.js', 'scripts/setup.js'), 'saveInPlace' => true),
		'ProcessTemplate' => array('kind' => 'process', 'scripts' => array('scripts/wire-tabs.js', 'scripts/setup.js'), 'saveInPlace' => true),
		'ProcessUser' => array('kind' => 'process', 'scripts' => array('scripts/wire-tabs.js', 'scripts/page-edit.js', 'scripts/lister.js', 'scripts/setup.js'), 'saveInPlace' => true),
		'ProcessRole' => array('kind' => 'process', 'scripts' => array('scripts/wire-tabs.js', 'scripts/page-edit.js', 'scripts/lister.js', 'scripts/setup.js'), 'saveInPlace' => true),
		'ProcessPermission' => array('kind' => 'process', 'scripts' => array('scripts/wire-tabs.js', 'scripts/page-edit.js', 'scripts/lister.js', 'scripts/setup.js'), 'saveInPlace' => true),
		// 3.7: the remaining core screens; Recent, Clone and Trash have no scripts of their own
		'ProcessPageAdd' => array('kind' => 'process', 'scripts' => array('scripts/screens.js')),
		'ProcessProfile' => array('kind' => 'process', 'scripts' => array('scripts/screens.js'), 'saveInPlace' => true),
		'ProcessLogger' => array('kind' => 'process', 'scripts' => array('scripts/screens.js')),
		'ProcessRecentPages' => array('kind' => 'process'),
		'ProcessPageClone' => array('kind' => 'process'),
		'ProcessPageTrash' => array('kind' => 'process'),
		'ProcessPageEditLink' => array('kind' => 'process', 'scripts' => array('scripts/wire-tabs.js', 'scripts/link.js')),
		// 3.9: image select, Crop and Variations
		'ProcessPageEditImageSelect' => array('kind' => 'process', 'scripts' => array('scripts/image-select.js'), 'scriptsAlways' => true),
	);

	/**
	 * nativeMap() after hooks, for the request
	 *
	 * @var array|null
	 */
	protected $nativeMapCache = null;

	/**
	 * The nativeOverrides setting, parsed
	 *
	 * @var array|null class => 'native'|'legacy'
	 */
	protected $nativeOverridesCache = null;

	/**
	 * Set once something on the page needs the legacy stack (auto mode)
	 *
	 * @var bool
	 *
	 */
	protected $legacyNeeded = false;

	/**
	 * Why: 'Inputfield:ClassName' / 'Process:ClassName' => count
	 *
	 * @var array
	 *
	 */
	protected $legacyReasons = array();

	/**
	 * Script URLs in $config->scripts when the Process started (hookProcessExecuteBefore)
	 *
	 * @var array|null
	 *
	 */
	protected $scriptsBeforeProcess = null;

	/**
	 * Site scripts added on every admin page that call jQuery only for certain fields: printed
	 * where none of those fields render (they run without it there), a legacy reason where one
	 * does. Read through scriptNeeds(), which hooks can extend; the printScripts setting still
	 * prints a script everywhere.
	 *
	 * Key: a part of the script URL. Value: where it needs jQuery, 'languages' (a multi-language
	 * Inputfield, useLanguages) or an Inputfield class name (exact class).
	 *
	 * @var array URL part => condition
	 *
	 */
	protected $scriptNeedsBase = array(
		// Fluency: translation buttons on multi-language fields, set up on window load (so it cannot
		// wait for a stack loaded later); each translation ends in `$(field).trigger('change')`.
		// Its admin menu tweak (the Fluency item opens in a modal) is vanilla.
		'/Fluency/assets/bundle/scripts/fluency.js' => 'languages',
	);

	/**
	 * scriptNeeds() after hooks, for the request
	 *
	 * @var array|null
	 */
	protected $scriptNeedsCache = null;

	/**
	 * Conditions of scriptNeeds() met on this request: 'languages' and the classes of the
	 * Inputfields rendered
	 *
	 * @var array condition => true
	 */
	protected $renderedNeeds = array();

	/**
	 * scriptNeeds() keys already settled (their script was registered when the condition was met)
	 *
	 * @var array URL part => true
	 */
	protected $settledNeeds = array();

	/**
	 * Field module directories whose jQuery script the Process added (needScriptsAddedByProcess):
	 * the script is that module's Inputfield's business, unless no legacy Inputfield from the
	 * directory was rendered (its Fieldtype renders a core native Inputfield: audit A4)
	 *
	 * @var array dir => 'Script:dir/file.js'
	 */
	protected $pendingScriptReasons = array();

	/**
	 * Module directories of the legacy Inputfields recorded on this request
	 *
	 * @var array dir => true
	 */
	protected $legacyInputfieldDirs = array();

	/**
	 * componentInfo(): directory URL of the declaring class and module version, by class
	 *
	 */
	protected $componentBase = array();
	protected $componentVersion = array();

	/**
	 * extensionDevVersion(): the file time of a client module under site modules, by URL (dev mode)
	 *
	 */
	protected $extensionDevTimes = array();

	/**
	 * bossForcesUikit() and printScriptsList() answers, per instance (audit B12: method statics
	 * were shared by every instance)
	 *
	 */
	protected $bossForces = null;
	protected $printScriptsList = null;

	/**
	 * isFieldModuleDir() answers for this request
	 *
	 * @var array dir => bool
	 */
	protected $fieldModuleDirs = array();

	/**
	 * isJqueryScript() verdicts: 'file|mtime|size' => bool, kept in WireCache across requests
	 *
	 * @var array|null
	 */
	protected $jqueryVerdicts = null;
	protected $jqueryVerdictsChanged = false;
	const jqueryVerdictsCache = 'AdminThemeBridge.jqueryScripts';

	/**
	 * Why this request needs the UIkit layer (ADR 0017): 'Markup:uk-grid', 'Script:path',
	 * 'Asset:url', 'Module:Name' => count
	 *
	 * @var array
	 *
	 */
	protected $uikitReasons = array();

	/**
	 * useUikit() for this request, once the head asked (null before)
	 *
	 * @var bool|null
	 */
	protected $uikitDecided = null;

	/**
	 * uk-* classes the theme's own compat rules style (assets/dist/uikit-covered.json)
	 *
	 * @var array|null class => true
	 */
	protected $uikitCovered = null;

	/**
	 * uk-icon names the theme's own compat rules draw (assets/dist/uikit-covered.json)
	 *
	 * @var array|null name => true
	 */
	protected $uikitIcons = null;

	/**
	 * Script verdicts for UIkit: 'file|mtime' => bool (does it name the UIkit global?), in WireCache
	 *
	 * @var array|null
	 */
	protected $uikitVerdicts = null;
	protected $uikitVerdictsChanged = false;
	const uikitVerdictsCache = 'AdminThemeBridge.uikitScripts';

	/**
	 * Colour presets (Boss's variants); 'custom' uses primaryColor
	 *
	 * @var array
	 *
	 */
	protected $variants = array('red', 'blue', 'vibrant', 'black', 'pink', 'green', 'custom');

	/**
	 * The user page's meta key of the user's own colour (userColors(), 0.22.0)
	 *
	 */
	const userColorsMeta = 'AdminThemeBridge.colors';

	/**
	 * The user page's meta key of the admin screens the user visited (the history drawer, 0.25.0)
	 *
	 */
	const historyMeta = 'AdminThemeBridge.history';

	/**
	 * The cookie of the branches open in the page tree drawer: one for the whole admin, apart from
	 * the tree screen's `pagelist_open` (per path, upstream's) (0.25.0)
	 *
	 */
	const treeDrawerCookie = 'bridge_tree_open';

	/**
	 * The change log behind "changed elsewhere" warnings (1.6.0, lib/AdminThemeBridgeChanges.php):
	 * its table, the WireCache name of its last prune, and the most bytes of a row's diff
	 *
	 */
	const changesTable = 'bridge_changes';
	const changesPruneCache = 'AdminThemeBridge.changesPrune';
	const changesDiffMax = 4096;

	/**
	 * The live search's one field for every text field (lib/AdminThemeBridgeSearch.php, 1.8.0): no
	 * field has this name
	 *
	 */
	const searchField = 'bridge_search_text';

	/**
	 * The change log's state for this request: hooks bound, the table known to exist (null before
	 * it is asked), rows waiting for their save to finish ("kind:id" => data), and the row written
	 * for each page saved (page id => row id)
	 *
	 */
	protected $changesHooked = false;
	protected $changesTableOk = null;
	protected $changesPending = array();
	protected $changesPageRows = array();

	/**
	 * The live search's state for this request (lib/AdminThemeBridgeSearch.php): the text fields
	 * this user may search (name => [Field, template ids or null for all, multi-language], null
	 * before it is asked) and what the search asked for ([operator, values], once its query was built)
	 *
	 */
	protected $searchText = null;
	protected $searchAsked = null;

	/**
	 * Query parameters that belong to the request, not to the screen: left out of a history entry's URL
	 *
	 * @var array
	 *
	 */
	protected $historyDropParams = array('modal', 'render', 'renderInputfieldAjax', 'nonce', '_', 's', 'n', 'open', 'pw_notice', 'bridgeHistory', 'bridgeColors', 'reset', 'login', 'uninstalled', 'c', 'changes', 'collapse_info');

	/**
	 * userColors() for this request: null before it is asked, false when the user has none
	 *
	 * @var array|false|null
	 *
	 */
	protected $userColorsValue = null;

	/**
	 * Control classes added to Inputfields by type (hookInputfieldRender); never on the wrapper
	 *
	 * @var array class => array(control class, content class)
	 *
	 */
	protected $controlClasses = array(
		'InputfieldTextarea' => array('pw-textarea', ''),
		'InputfieldCheckboxes' => array('pw-checkbox', 'pw-controls-text'),
		'InputfieldCheckbox' => array('pw-checkbox', 'pw-controls-text'),
		'InputfieldRadios' => array('pw-radio', 'pw-controls-text'),
		'InputfieldAsmSelect' => array('pw-select-asm', ''),
		'InputfieldSubmit' => array('pw-button', ''),
		'InputfieldButton' => array('pw-button', ''),
		'InputfieldPassword' => array('pw-input', ''),
		'InputfieldText' => array('pw-input', ''),
		'InputfieldSelect' => array('pw-select', ''),
	);

	/**
	 * renderNativeLogo() for this request
	 *
	 * @var string|null
	 *
	 */
	protected $nativeLogo = null;

	/**
	 * manifest() data for this request
	 *
	 * @var array|null
	 *
	 */
	protected $manifestData = null;

	/**
	 * True when this request loaded the theme at boot instead of on admin pages only
	 *
	 * @var bool
	 *
	 */
	protected $loadedAtBoot = false;

	/**
	 * assetUrls() answers
	 *
	 * @var array
	 *
	 */
	protected $urlsMemo = array();

	/**
	 * Per-request memos (audit PF1): componentClass() by class, urlToFile() by path and its
	 * URL/path pairs
	 *
	 */
	protected $componentClasses = array();
	protected $urlFiles = array();
	protected $urlPairs = null;

	/**
	 * isOtherThemeModule() answers for this request: module name => bool
	 *
	 * @var array
	 */
	protected $otherThemeModules = array();

	/**
	 * extensions() for this request (null before it is asked)
	 *
	 * @var array|null
	 *
	 */
	protected $extensionsList = null;

	/**
	 * slotParts() for this request: slot name => (extension name => output)
	 *
	 * @var array
	 *
	 */
	protected $slotPartsCache = array();

	/**
	 * extensionModule() for this request: module class => instance (false: not available)
	 *
	 * @var array
	 *
	 */
	protected $extensionModules = array();

	/**
	 * cspNonce() for this request, once asked (null before; ADR 0020)
	 *
	 * @var string|null
	 *
	 */
	protected $nonceValue = null;

	/**
	 * Theme scripts printed with `defer` (assetPlan()): no inline code calls them while the page
	 * parses, so they run in order before DOMContentLoaded. main.js (stand-ins,
	 * InputfieldSubmitDropdown), lister.js (ProcessLister.initialized), page-edit.js and wire-tabs.js
	 * (the editor's inline init) are not among them
	 *
	 * @var array paths relative to the theme's directory
	 *
	 */
	protected $deferrableScripts = array('scripts/setup.js', 'scripts/screens.js', 'scripts/link.js', 'scripts/image-select.js', 'scripts/save-wait.js', 'scripts/page-save.js', 'scripts/drawers.js', 'scripts/list-filter.js');

	public function __construct() {
		parent::__construct();
		$this->set('legacyStack', self::legacyAuto);
		$this->set('uikit', self::uikitAuto);
		$this->set('maxWidth', 1600);
		$this->set('variant', 'red');
		$this->set('primaryColor', '');
		$this->set('colorScheme', 'auto');
		$this->set('logoURL', '');
		$this->set('logoURLDark', '');
		$this->set('extendedBreadcrumbs', 1);
		$this->set('pageTreeDrawer', 1);
		$this->set('history', 1);
		$this->set('historySteps', 100);
		$this->set('pageSaveInPlace', 1);
		$this->set('savePosition', 'top');
		$this->set('pageAddSkipTemplate', 0);
		$this->set('dangerWarn', 1);
		$this->set('changesWarn', 1);
		$this->set('changesDays', 30);
		$this->set('userColors', 1);
		$this->set('dataTableSortRows', 10);
		$this->set('printScripts', '');
		$this->set('nativeOverrides', '');
		$this->set('extensionDev', 0);
		$this->set('labelSize', 0.875);
		$this->set('controlHeight', 2.25);
		$this->setClasses(array(
			'input' => 'pw-input',
			'input-small' => 'pw-input pw-input-small',
			'input-checkbox' => 'pw-checkbox',
			'input-radio' => 'pw-radio',
			'input-password' => 'pw-input',
			'select' => 'pw-select',
			'select-asm' => 'pw-select-asm',
			'select-small' => 'pw-select pw-select-small',
			'textarea' => 'pw-textarea',
			'table' => 'pw-table',
			'dl' => 'pw-dl',
		));
	}

	public function ___install() {
		parent::___install();
		$this->changeTableReady(true);
		if($this->bossForcesUikit()) {
			$this->warning($this->_('AdminThemeBoss has "activate for all users" on: it switches every user back to Uikit on each request. Turn it off in its module settings, then select Bridge in your profile.'));
		}
	}

	/**
	 * Uninstall: the theme's WireCache entries (script verdicts, kept forever, and the module-cache
	 * repair state) go with it (audit B13), and the change log's table (1.6.0)
	 *
	 */
	public function ___uninstall() {
		parent::___uninstall();
		$this->wire()->cache->delete('AdminThemeBridge.*');
		$this->changeTableDrop();
	}

	public function init() {
		if(!$this->wire()->page) {
			// loaded at boot (see moduleCacheIsStale): useAsLogin would make this theme current for
			// every request, logged in or not, with none of its set-up below. Sit this request out;
			// ready() repairs the cache, and from the next request the theme loads on admin pages only.
			$this->loadedAtBoot = true;
			$this->set('useAsLogin', false);
		}
		parent::init();
		$page = $this->wire()->page;
		if(!$page || $page->template->name !== 'admin') return;
		// whichever theme is current: the profile and user editors are where this theme is chosen
		if($this->bossForcesUikit()) $this->addHookBefore('Pages::saveReady', $this, 'hookUserThemeSave');
		// whichever theme is current: a colleague on another theme changing a field still warns a
		// Bridge user (the change log, 1.6.0, lib/AdminThemeBridgeChanges.php); the changesWarn
		// setting off: nothing is written
		if($this->changesWarn) $this->hookChangeLog();
		if(!$this->isCurrent()) return;

		$this->addBodyClass('AdminThemeBridge');
		if($this->legacyStack !== self::legacyAlways) $this->set('legacyStack', self::legacyAuto);
		$this->addBodyClass('pw-legacy-' . $this->legacyStack);
		// pw-variant-* and pw-scheme-* are added when the page renders: getBodyClass() (0.30.0)
		// upstream's slide-in panels (JqueryUI/panel.js, window.pwPanels), as AdminThemeUikit::init()
		// asks for them: modules call pwPanels.addPanel() themselves. A core script under wire/, so it
		// loads with the legacy stack (printed or deferred); panel.css goes with the stack's styles
		// (headStyles()). Without the stack the runtime opens .pw-panel links in its dialog
		$jqueryUI = $this->wire()->modules->get('JqueryUI');
		if($jqueryUI) $jqueryUI->use('panel');

		// marking happens in both modes so the client can tell legacy and native markup apart;
		// the flag only matters in auto mode
		// login form: labels hidden, placeholders instead (ProcessLogin does both when skipLabel is set)
		$this->addHookBefore('ProcessLogin::buildLoginForm', function(HookEvent $event) {
			$event->object->set('skipLabel', Inputfield::skipLabelHeader);
		});
		// without a visible label the inputs keep their label as accessible name (audit SU5)
		$this->addHookAfter('ProcessLogin::buildLoginForm', function(HookEvent $event) {
			$form = $event->return;
			if(!$form instanceof InputfieldForm) return;
			foreach(array('login_name', 'login_pass') as $name) {
				$f = $form->getChildByName($name);
				if($f && $f->label && !$f->attr('aria-label')) $f->attr('aria-label', $f->label);
			}
		});

		// the primary nav kept in the session goes when what it shows may have changed (PF1)
		$this->wire()->pages->addHookAfter('saved', $this, 'hookClearNavCache');
		foreach(array('refresh', 'install', 'uninstall') as $method) $this->wire()->modules->addHookAfter($method, $this, 'hookClearNavCache');
		$this->addHookBefore('Inputfield::render', $this, 'hookInputfieldRender');
		$this->addHookBefore('Inputfield::renderValue', $this, 'hookInputfieldRender');
		// AJAX-collapsed fields are rendered as a placeholder without render(): mark them when
		// they get ready, so opening one later loads the legacy stack it needs
		$this->addHookAfter('Inputfield::renderReadyHook', $this, 'hookInputfieldReady');
		$this->addHookBefore('ProcessController::execute', $this, 'hookProcessExecuteBefore');
		// a user's own colour, saved from the user menu (0.22.0)
		if($this->userColors) $this->addHookBefore('ProcessController::execute', $this, 'hookUserColorsSave');
		$this->addHookAfter('ProcessController::execute', $this, 'hookProcessExecute');
		// the screens each user visits, for the history drawer (0.25.0, lib/AdminThemeBridgeHistory.php)
		if($this->history) {
			$this->addHookBefore('ProcessController::execute', $this, 'hookHistoryFragment');
			$this->addHookAfter('ProcessController::execute', $this, 'hookHistoryRecord');
		}
		// the check on tab focus: what changed elsewhere since the screen rendered (1.6.0,
		// lib/AdminThemeBridgeChanges.php); answered before the Process boots
		// the saving tab's id goes with each POST form we render, so a tab is not warned about itself
		if($this->changesWarn) {
			$this->addHookBefore('ProcessController::execute', $this, 'hookChangesFragment');
			$this->addHookAfter('InputfieldForm::render', $this, 'hookChangeTabInput');
		}
		// LanguageTabs appends `setupLanguageTabs($('#form'))` to each form with language tabs; on a
		// page without jQuery the runtime sets them up itself (milestone 2.4). On every wrapper, as
		// the repeater's AJAX item is one: its config script and the Lister's bookmark line get the
		// request's nonce there (ADR 0020)
		$this->addHookAfter('InputfieldWrapper::render', $this, 'hookFormRender', array('priority' => 200));
		// a file or image item renders outside a wrapper too (an upload's answer, a subclass's own
		// transport): its scripts get the same treatment (0.24.0, theoretic/bridge#3). Core's items
		// carry no script, so for them it is one strpos per item
		$this->addHookAfter('InputfieldFile::renderItem', $this, 'hookFormRender', array('priority' => 200));
		// the page editor (milestone 3.1): its inline init call falls back to the native editor, and
		// the page tree in its Children tab stays legacy until the page tree is native (3.4)
		$this->addHookAfter('ProcessPageEdit::execute', $this, 'hookPageEditExecute');
		// files and images dragged between the file fields of a page (0.14.0, lib/AdminThemeBridgeFiles.php)
		$this->addHookBefore('ProcessPageEdit::ajaxSave', $this, 'hookPageEditAjaxSave');
		// Add New with a known template goes straight to the editor (setting, off by default)
		if($this->pageAddSkipTemplate) $this->addHookBefore('ProcessPageAdd::buildForm', $this, 'hookPageAddBuildForm');
		// tables print `AdminDataTable.initTable($('#id'))`: without jQuery the runtime's
		// AdminDataTable (milestone 3.5) takes the element instead
		$this->addHookAfter('MarkupAdminDataTable::render', $this, 'hookDataTableRender');
		// every core data table sorts by its headers, also those core made unsortable (0.9.9), once
		// it has as many rows as the dataTableSortRows setting (0.17.0)
		$this->addHookBefore('MarkupAdminDataTable::render', $this, 'hookDataTableRenderBefore');
		// inline jQuery code in a native markup field (a module's config screen, notes): A5
		$this->addHookAfter('InputfieldMarkup::render', $this, 'hookMarkupRender');
		$this->addHookAfter('InputfieldMarkup::renderValue', $this, 'hookMarkupRender');
		// the masthead's live search: every text field, every language (1.8.0, lib/AdminThemeBridgeSearch.php)
		if($page->process == 'ProcessPageSearch') $this->hookSearch();
	}

	/**
	 * Set a property; a new nativeOverrides or printScripts value drops its parsed copy
	 * (getNativeOverrides(), printScriptsList(); audit BG2)
	 *
	 * @param string $key
	 * @param mixed $value
	 * @return $this
	 *
	 */
	public function set($key, $value) {
		if($key === 'nativeOverrides') $this->nativeOverridesCache = null;
		if($key === 'printScripts') $this->printScriptsList = null;
		return parent::set($key, $value);
	}

	/**
	 * Most entries the history keeps (the historySteps setting), 1..10000; anything else is 100
	 *
	 * @return int
	 *
	 */
	public function getHistorySteps() {
		$n = (int) $this->get('historySteps');
		return $n >= 1 && $n <= 10000 ? $n : 100;
	}

}
