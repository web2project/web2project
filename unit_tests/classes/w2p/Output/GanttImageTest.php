<?php
/**
 * w2p_Output_GanttImage: the Gantt chart <img> and its width (#543, #544).
 *
 * @package    web2project
 * @subpackage unit_tests
 */

class w2p_Output_GanttImageTest extends \PHPUnit\Framework\TestCase
{
    public function testTheUrlIsBuiltOnTheServerAndOnlyTheWidthInTheBrowser()
    {
        $html = w2p_Output_GanttImage::render(array('m' => 'tasks', 'a' => 'gantt', 'project_id' => 7,
            'caller' => "x'); alert(1);//<b>"), 0.95, 'Gantt "chart"');

        $this->assertMatchesRegularExpression('#^<img id="(w2pGanttChart\d+)" alt="Gantt &quot;chart&quot;" /><script>#', $html);
        $this->assertStringNotContainsString('document.write', $html);
        $this->assertStringContainsString(" + '&width=' + Math.round(w * 0.95); })();</script>", $html);
        // sized to the chart's container, not the window, so it fits beside the sidebar
        $this->assertStringContainsString('img.parentElement', $html);
        $this->assertStringNotContainsString('window.innerWidth || document.body.offsetWidth) *', $html);

        // The query is URL-encoded, then JSON-encoded with quotes and brackets as \u escapes.
        preg_match('#\.src = ("[^"]*")#', $html, $src);
        $this->assertSame('?m=tasks&a=gantt&project_id=7&caller=x%27%29%3B+alert%281%29%3B%2F%2F%3Cb%3E', json_decode($src[1]));
        $this->assertStringNotContainsString("'", $src[1]);
        $this->assertStringNotContainsString('<', $src[1]);
    }

    public function testEachChartOnAPageGetsItsOwnId()
    {
        preg_match('#id="([^"]+)"#', w2p_Output_GanttImage::render(array(), 0.9, ''), $first);
        preg_match('#id="([^"]+)"#', w2p_Output_GanttImage::render(array(), 0.9, ''), $second);
        $this->assertNotSame($first[1], $second[1]);
    }

    public function testTheWidthIsAWholeNumberOfPixelsInRange()
    {
        $this->assertSame(1330, w2p_Output_GanttImage::requestWidth('1330'));
        $this->assertSame(1400, w2p_Output_GanttImage::requestWidth('5000'));
        $this->assertSame(300, w2p_Output_GanttImage::requestWidth('120'));
        $this->assertSame(600, w2p_Output_GanttImage::requestWidth(null));
        $this->assertSame(600, w2p_Output_GanttImage::requestWidth(''));
        $this->assertSame(600, w2p_Output_GanttImage::requestWidth('0'));
        // What PHP 8.1 pages sent (#544): JpGraph got 0 and drew at its automatic width.
        $this->assertSame(600, w2p_Output_GanttImage::requestWidth("' + ((navigator.appName=='Netscape'?window.innerWidth:document.body.offsetWidth)*0.95) + '"));
        $this->assertSame(1262, w2p_Output_GanttImage::requestWidth('1262.7'));
    }
}
