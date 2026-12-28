<?php
/**
 * The icon columns of a list table (edit, pin, add log...) get a header
 * with a visually hidden name, not an empty <th>.
 *
 * @package    web2project
 * @subpackage unit_tests
 */
class w2p_Output_ListTableHeaderTest extends CommonSetup
{
    public function testIconColumnsAreNamed()
    {
        $table = new w2p_Output_ListTable($this->_AppUI);
        $table->addBefore('edit', 'task_id');
        $table->addBefore('pin', 'task_id');
        $table->addAfter('other', 'task_id');
        $header = $table->buildHeader(array('task_name' => 'Name'));

        $this->assertStringNotContainsString('<th></th>', $header);
        $this->assertStringContainsString('<th><span class="visually-hidden">Edit</span></th><th><span class="visually-hidden">Pin</span></th><th>Name</th>', $header);
        $this->assertStringContainsString('<th><span class="visually-hidden">Actions</span></th></tr>', $header);
    }

    public function testAColumnWithNoTitleGetsAHiddenName()
    {
        $table = new w2p_Output_ListTable($this->_AppUI);
        $header = $table->buildHeader(array('task_percent_complete' => '', 'task_name' => 'Task Name'));

        $this->assertStringContainsString('<th><span class="visually-hidden">Percent Complete</span></th><th>Task Name</th>', $header);
    }

    public function testALinkColumnOpensWithoutAHandleOnThisTab()
    {
        $table = new w2p_Output_ListTable($this->_AppUI);
        $table->addAfter('url', 'link_url');
        $table->buildHeader(array('link_name' => 'Name'));
        $row = $table->buildRow(array('link_id' => 1, 'link_name' => 'Example', 'link_url' => 'https://example.com/a?b=1'));

        $this->assertStringContainsString('<td class="_url"><a href="https://example.com/a?b=1" target="_blank" rel="noopener" aria-label=', $row);
    }
}
