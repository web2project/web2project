<?php
/**
 * The <img> for a Gantt chart whose width follows the browser window.
 *
 * The chart scripts (m=tasks&a=gantt, m=projects&a=gantt) draw a PNG as wide
 * as their width parameter, which only the browser knows. The pages used to
 * write the <img> with document.write() and a URL concatenated into a
 * JavaScript string, which broke on PHP 8.1 (#544) and was unsafe for any
 * value with a quote in it (#542, #543). Here the server part of the URL is
 * built with http_build_query() and handed to JavaScript through
 * json_encode(), and only the width is added in the browser.
 *
 * The width is a share of the space the chart has on the page, not of the
 * window: with the sidebar open, a chart sized to the window ran past the
 * right edge of the content.
 *
 * @package web2project\output
 */

class w2p_Output_GanttImage
{
    /** @var int For a unique id when a page has more than one chart */
    private static $count = 0;

    /**
     * An <img> for a Gantt chart script, sized by a script to the space it
     * has.
     *
     * @param array  $params        the chart script's query parameters
     * @param float  $widthFraction the part of the available width the chart takes, e.g. 0.95
     * @param string $alt           the image's text alternative
     *
     * @return string the <img> and the <script> that sets its src
     */
    public static function render(array $params, $widthFraction, $alt)
    {
        $id = 'w2pGanttChart' . (++self::$count);
        $src = '?' . http_build_query($params);
        $json = JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP;

        // The available width is the content width of the image's container,
        // or of the nearest one that is shown when the chart starts out in a
        // collapsed section, and never more than the window.
        $script = '(function () {'
            . ' var img = document.getElementById(' . json_encode($id, $json) . '), box = img.parentElement, w = 0;'
            . ' while (box && !(w = box.clientWidth)) { box = box.parentElement; }'
            . ' if (box) { var cs = window.getComputedStyle(box); w -= (parseFloat(cs.paddingLeft) || 0) + (parseFloat(cs.paddingRight) || 0); }'
            . ' w = Math.min(w || Infinity, document.documentElement.clientWidth || window.innerWidth || document.body.offsetWidth);'
            . ' img.src = ' . json_encode($src, $json) . " + '&width=' + Math.round(w * " . json_encode((float) $widthFraction) . ');'
            . ' })();';

        return '<img id="' . $id . '" alt="' . htmlspecialchars((string) $alt, ENT_QUOTES, 'UTF-8') . '" />'
            . '<script>' . $script . '</script>';
    }

    /**
     * The width a chart script draws at, from its width parameter: a whole
     * number of pixels from 300 to 1400, or $default when the parameter is
     * missing or not a positive number. (Comparing the raw string with
     * min() let a non-numeric width through, and the chart came out at
     * JpGraph's automatic width.)
     *
     * @param mixed $value
     * @param int   $default
     *
     * @return int
     */
    public static function requestWidth($value, $default = 600)
    {
        $width = is_numeric($value) ? (int) $value : 0;
        if ($width <= 0) {
            $width = (int) $default;
        }

        return max(300, min($width, 1400));
    }
}
