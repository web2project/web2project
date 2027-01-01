<?php
namespace Web2project\Help;

/**
 * The documentation page for the screen the Help button was pressed on.
 *
 * The header's Help button links straight to docsUrl() for the current module
 * and action: the module's page on the documentation site, with the action as
 * the fragment (https://docs.web2project.net/modules/projects.html#view), or
 * the documentation's front page when the module has no page there.
 * fromHelpId() does the same lookup for ?m=help&hid=module.action, which the
 * help page still accepts.
 *
 * @package    web2project
 * @subpackage help
 * @license    Clear BSD
 */
final class HelpTopic
{
    public const DOCS_HOME = 'https://docs.web2project.net/';
    public const DOCS_URL = self::DOCS_HOME . 'modules/';

    /**
     * Module directory => [docs page, name shown]. The pages are the
     * _modules collection of the docs site (web2project.github.io).
     */
    private const PAGES = array(
        'admin' => array('users', 'User Administration'),
        'calendar' => array('events', 'Calendar'),
        'companies' => array('companies', 'Companies'),
        'contacts' => array('contacts', 'Contacts'),
        'departments' => array('departments', 'Departments'),
        'events' => array('events', 'Calendar'),
        'files' => array('files', 'Files'),
        'forums' => array('forums', 'Forums'),
        'help' => array('help', 'Help'),
        'history' => array('history', 'History'),
        'links' => array('links', 'Links'),
        'projectdesigner' => array('project_designer', 'Project Designer'),
        'projects' => array('projects', 'Projects'),
        'public' => array('public', 'Public'),
        'reports' => array('reports', 'Reports'),
        'resources' => array('resources', 'Resources'),
        'smartsearch' => array('smartsearch', 'Smartsearch'),
        'system' => array('system-admin', 'System Admin'),
        'tasks' => array('tasks', 'Tasks'),
        'users' => array('users', 'User Administration'),
        // Add-on modules with a page on the docs site.
        'documentation' => array('documentation', 'Documentation'),
        'dokuwiki' => array('dokuwiki', 'Dokuwiki'),
        'exporters' => array('exporters', 'Exporter Module'),
        'flexreports' => array('flexreports', 'Flexreports Module'),
        'helpdesk' => array('helpdesk', 'Helpdesk Module'),
        'holiday' => array('holiday', 'Holiday'),
        'importers' => array('importers', 'Project Importer'),
        'notebook' => array('notebook', 'Notebook Module'),
        'risks' => array('risks', 'Risk Management'),
        'taskimporter' => array('mailconverter', 'Mailconverter'),
        'timecard' => array('timecard', 'Timecard'),
        'todos' => array('todos', 'Todo Module'),
    );

    private function __construct(
        public readonly string $module,
        public readonly string $action,
        public readonly string $name,
        public readonly string $url,
    ) {
    }

    /**
     * Where the Help button goes from this module and action: the module's
     *   docs page with the action as the fragment, or the docs front page.
     */
    public static function docsUrl(string $module, string $action = ''): string
    {
        $topic = self::fromHelpId(self::helpId($module, $action));
        if (null === $topic) {
            return self::DOCS_HOME;
        }

        return ('' === $topic->action) ? $topic->url : $topic->url . '#' . $topic->action;
    }

    /**
     * The help id for a module and action: "module.action",
     *   or just "module" when there is no action.
     */
    public static function helpId(string $module, string $action = ''): string
    {
        return ('' === $action) ? $module : $module . '.' . $action;
    }

    /**
     * The topic for a help id, or null when its module has no docs page.
     */
    public static function fromHelpId(string $helpId): ?self
    {
        if (!preg_match('/^([a-z0-9_]+)(?:\.([a-z0-9_]+))?$/', $helpId, $parts)) {
            return null;
        }
        $module = $parts[1];
        if (!isset(self::PAGES[$module])) {
            return null;
        }
        [$page, $name] = self::PAGES[$module];

        return new self($module, $parts[2] ?? '', $name, self::DOCS_URL . $page . '.html');
    }
}
