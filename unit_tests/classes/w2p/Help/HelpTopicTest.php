<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Web2project\Help\HelpTopic;

/**
 * The Help button's link to the docs page for the current module (#614).
 */
final class HelpTopicTest extends TestCase
{
    public function testHelpIdIsModuleAndAction(): void
    {
        $this->assertSame('projects.view', HelpTopic::helpId('projects', 'view'));
        $this->assertSame('projects', HelpTopic::helpId('projects'));
    }

    /**
     * The Help button links to the module's docs page, with the action as
     *   the fragment, not to the local help page.
     */
    public function testDocsUrlIsTheModulePageWithTheActionAsFragment(): void
    {
        $this->assertSame('https://docs.web2project.net/modules/projects.html#view', HelpTopic::docsUrl('projects', 'view'));
        $this->assertSame('https://docs.web2project.net/modules/events.html#month_view', HelpTopic::docsUrl('calendar', 'month_view'));
        $this->assertSame('https://docs.web2project.net/modules/system-admin.html#addeditpref', HelpTopic::docsUrl('system', 'addeditpref'));
        $this->assertSame('https://docs.web2project.net/modules/tasks.html', HelpTopic::docsUrl('tasks'));
    }

    public function testDocsUrlFallsBackToTheDocsFrontPage(): void
    {
        $this->assertSame('https://docs.web2project.net/', HelpTopic::docsUrl('nosuchmodule', 'view'));
        $this->assertSame('https://docs.web2project.net/', HelpTopic::docsUrl(''));
        $this->assertSame('https://docs.web2project.net/', HelpTopic::docsUrl('projects', 'a"b'));
    }

    /**
     * @return array<string, array{string, string, string, string}>
     */
    public static function knownPages(): array
    {
        return array(
            'module and action' => array('projects.view', 'projects', 'view', 'https://docs.web2project.net/modules/projects.html'),
            'module only' => array('tasks', 'tasks', '', 'https://docs.web2project.net/modules/tasks.html'),
            'calendar is the events page' => array('calendar.month_view', 'calendar', 'month_view', 'https://docs.web2project.net/modules/events.html'),
            'system admin' => array('system.addeditpref', 'system', 'addeditpref', 'https://docs.web2project.net/modules/system-admin.html'),
            'user admin' => array('admin.viewuser', 'admin', 'viewuser', 'https://docs.web2project.net/modules/users.html'),
            'project designer' => array('projectdesigner', 'projectdesigner', '', 'https://docs.web2project.net/modules/project_designer.html'),
        );
    }

    #[DataProvider('knownPages')]
    public function testKnownModuleLinksToItsPage(string $helpId, string $module, string $action, string $url): void
    {
        $topic = HelpTopic::fromHelpId($helpId);

        $this->assertNotNull($topic);
        $this->assertSame($module, $topic->module);
        $this->assertSame($action, $topic->action);
        $this->assertSame($url, $topic->url);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function noPage(): array
    {
        return array(
            'empty, as the header sent before' => array(''),
            'module without a docs page' => array('nosuchmodule.view'),
            'not a module name' => array('../projects'),
            'markup' => array('projects"><script>'),
            'too many parts' => array('projects.view.extra'),
        );
    }

    #[DataProvider('noPage')]
    public function testOtherHelpIdsGiveNoTopic(string $helpId): void
    {
        $this->assertNull(HelpTopic::fromHelpId($helpId));
    }
}
