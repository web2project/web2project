<?php
/**
 * Tests for w2p_Output_PageTitle, which builds the page's <title>
 *
 * @category   w2p_Output_PageTitle
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 * @link       http://www.web2project.net
 */

class w2p_Output_PageTitleTest extends CommonSetup
{
    protected function setUp(): void
    {
        parent::setUp();
        w2p_Output_PageTitle::reset();
    }

    protected function tearDown(): void
    {
        w2p_Output_PageTitle::reset();
        parent::tearDown();
    }

    public function testNothingRecorded()
    {
        $this->assertSame('', w2p_Output_PageTitle::build('web2Project'));

        $page = '<html><head><title>web2Project :: tasks view</title></head></html>';
        $this->assertSame($page, w2p_Output_PageTitle::filter($page));
    }

    public function testBuild()
    {
        w2p_Output_PageTitle::setHeading('View Project');
        $this->assertSame('View Project - web2Project', w2p_Output_PageTitle::build('web2Project'));

        w2p_Output_PageTitle::setObjectName('Website Redesign');
        w2p_Output_PageTitle::setTab('Tasks');
        $this->assertSame('View Project: Website Redesign - Tasks - web2Project', w2p_Output_PageTitle::build('web2Project'));
        $this->assertSame('View Project: Website Redesign - Tasks', w2p_Output_PageTitle::build(''));
    }

    public function testFirstValueWins()
    {
        w2p_Output_PageTitle::setHeading('View Project');
        w2p_Output_PageTitle::setHeading('Tasks');
        w2p_Output_PageTitle::setTab('Tasks');
        w2p_Output_PageTitle::setTab('Details');
        $this->assertSame('View Project - Tasks - x', w2p_Output_PageTitle::build('x'));
    }

    public function testFilterEscapesOnce()
    {
        w2p_Output_PageTitle::setHeading('View Company');
        w2p_Output_PageTitle::setObjectName('Smith &amp; Sons <b>$1</b>');
        $page = "<html><head>\n<title>old</title>\n</head><body><title>not this</title></body></html>";
        $result = w2p_Output_PageTitle::filter($page);

        $this->assertStringContainsString('<title>View Company: Smith &amp; Sons &lt;b&gt;$1&lt;/b&gt; - ', $result);
        $this->assertStringContainsString('<title>not this</title>', $result);
        $this->assertStringNotContainsString('<title>old</title>', $result);
    }
}
