<?php
/**
 * Tests for w2p_Theme_TitleBlock.
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @category   w2p_Theme_TitleBlock_Test
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 * @link       http://www.web2project.net
 */

class w2p_Theme_TitleBlockTest extends CommonSetup
{
    /**
     * The HTML of the search box built for $search.
     */
    private function searchCell(mixed $search): string
    {
        $titleBlock = new w2p_Theme_TitleBlock('Departments', 'icon.png', 'departments');
        $titleBlock->addSearchCell($search);

        return $titleBlock->cells1[0][1];
    }

    /**
     * The search box gets the term as typed and escapes it, so quotes and
     *   ampersands are shown as typed and can't end the value attribute.
     */
    public function testAddSearchCellEscapesTheTerm(): void
    {
        $html = $this->searchCell('" autofocus onfocus="alert(1)');
        $this->assertStringContainsString('value="&quot; autofocus onfocus=&quot;alert(1)"', $html);
        $this->assertStringNotContainsString('" autofocus', $html);

        $html = $this->searchCell("O'Brien & Sons");
        $this->assertStringContainsString('value="O&#039;Brien &amp; Sons"', $html);
    }

    /**
     * Label and field are one cell, the label wrapping the field, so the row
     *   can't wrap between them (#552) and the field is named by the label.
     */
    public function testSearchAndFilterCellsWrapTheirFieldsInTheLabel(): void
    {
        $titleBlock = new w2p_Theme_TitleBlock('Departments', 'icon.png', 'departments');
        $titleBlock->addSearchCell('x');
        $titleBlock->addFilterCell('Owner', 'owner_filter_id', array(1 => 'Admin'), 1);

        $this->assertCount(2, $titleBlock->cells1);
        $this->assertMatchesRegularExpression('#<label>Search: <input [^>]*name="search_string"[^>]*/></label>#', $titleBlock->cells1[0][1]);
        $this->assertMatchesRegularExpression('#<label>Owner: <select id="owner_filter_id" .*</select></label>#s', $titleBlock->cells1[1][1]);
    }

    /**
     * Cells are drawn right to left, and written in the order they are seen
     *   (left to right), so the reading and Tab order matches the screen.
     */
    public function testCellsAreWrittenInScreenOrder(): void
    {
        global $a;
        $a = 'index';
        $titleBlock = new w2p_Theme_TitleBlock('Links', '', 'links');
        $titleBlock->addCell('first-added');
        $titleBlock->addCell('second-added');

        ob_start();
        $titleBlock->show();
        $html = ob_get_clean();

        $this->assertLessThan(strpos($html, 'first-added'), strpos($html, 'second-added'));
    }

    public function testCellPrefixAndSuffixStayInsideTheListItem(): void
    {
        global $a;
        $a = 'index';
        $titleBlock = new w2p_Theme_TitleBlock('Links', '', 'links');
        $titleBlock->addCell('<select name="x"></select>', '', '<form name="f">', '</form>');

        ob_start();
        $titleBlock->show();
        $html = ob_get_clean();

        $this->assertStringContainsString('<li class="right"><form name="f"><select name="x"></select></form></li>', $html);
        $this->assertStringNotContainsString('<ul class="crumb-right"><form', $html);
    }

    public function testAddSearchCellWithNonStrings(): void
    {
        $this->assertStringContainsString('value=""', $this->searchCell(array('x')));
        $this->assertStringContainsString('value=""', $this->searchCell(null));
        $this->assertStringContainsString('value="42"', $this->searchCell(42));
    }

    /*
     * The delete button sits at the bottom right of the record, not with the
     * buttons and crumbs under the title.
     */
    public function testDeleteButtonIsWrittenAfterTheRecord(): void
    {
        global $a;
        $a = 'index';
        $titleBlock = new w2p_Theme_TitleBlock('View Company', '', 'companies');
        $titleBlock->addCrumb('?m=companies', 'companies list');
        $titleBlock->addDeleteButton('delete company', true);

        ob_start();
        $titleBlock->show();
        $header = ob_get_clean();
        $this->assertStringNotContainsString('class="delete"', $header);

        ob_start();
        $titleBlock->showDeleteButton();
        $titleBlock->showDeleteButton();
        $footer = ob_get_clean();
        $this->assertSame(1, substr_count($footer, 'class="delete"'), 'written once');
        $this->assertStringStartsWith('<div class="w2p-record-actions"><a class="delete" href="javascript:delIt()"', $footer);
    }

    public function testShowDeleteButtonWithoutOneWritesNothing(): void
    {
        $titleBlock = new w2p_Theme_TitleBlock('Links', '', 'links');
        ob_start();
        $titleBlock->showDeleteButton();
        $this->assertSame('', ob_get_clean());
    }

    // Add-ons still get the delete crumb under the title.
    public function testAddCrumbDeleteStaysUnderTheTitle(): void
    {
        global $a;
        $a = 'index';
        $titleBlock = new w2p_Theme_TitleBlock('Notebook', '', 'notebook');
        $titleBlock->addCrumbDelete('delete note', true);
        ob_start();
        $titleBlock->show();
        $this->assertStringContainsString('<ul class="crumb-right"><li><a class="delete"', ob_get_clean());
    }

    // A core page that adds the button has to write it, or it disappears.
    //   Only core's modules: an Add On module installed next to them may
    //   keep addCrumbDelete() as its fallback for 5.0.
    public function testEveryPageThatAddsTheDeleteButtonShowsIt(): void
    {
        $pages = array();
        foreach (self::coreModuleFiles('*.php') as $file) {
            $code = file_get_contents($file);
            if (false !== strpos($code, '->addDeleteButton(')) {
                $pages[] = basename(dirname($file)) . '/' . basename($file);
                $this->assertStringContainsString('->showDeleteButton()', $code, $file);
                $this->assertGreaterThan(strpos($code, '->addDeleteButton('), strpos($code, '->showDeleteButton()'), $file);
            }
            $this->assertStringNotContainsString('->addCrumbDelete(', $code, $file . ' should use addDeleteButton()');
        }
        $this->assertCount(13, $pages);
    }

    // The list the test above walks matches what ships, so a module that's
    //   renamed or removed can't drop out of it unnoticed.
    public function testCoreModulesAreAllPresent(): void
    {
        foreach (self::CORE_MODULES as $module) {
            $this->assertDirectoryExists(W2P_BASE_DIR . '/modules/' . $module, $module);
        }
    }
}
