<?php
/**
 * array_csort() sorts as it did when it built its array_multisort() call
 *   with eval() (oldCsort() below), and says it is deprecated.
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 */

class ArrayCsortTest extends CommonSetup
{
    /**
     * The array_csort() of 6144928a5, without its end-date fill-in (the rows
     *   below all have end dates).
     *
     * @return array<int, mixed>
     */
    private static function oldCsort(...$args): array
    {
        $marray = array_shift($args);
        if (empty($marray)) {
            return array();
        }
        $i = 0;
        $msortline = 'return(array_multisort(';
        $sortarr = array();
        foreach ($args as $arg) {
            $i++;
            if (is_string($arg)) {
                for ($j = 0, $j_cmp = count($marray); $j < $j_cmp; $j++) {
                    if ('' == $arg) { continue; }
                    $sortarr[$i][] = $marray[$j][$arg];
                }
            } else {
                $sortarr[$i] = $arg;
            }
            if (!isset($sortarr[$i]) || !is_array($sortarr[$i])) {
                continue;
            }
            $msortline .= '$sortarr[' . $i . '],';
        }
        $msortline .= '$marray));';
        eval($msortline);

        return $marray;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function calls(): array
    {
        $rows = array(
            array('task_id' => 3, 'task_name' => 'b', 'task_start_date' => '2031-01-02', 'task_end_date' => '2031-01-09'),
            array('task_id' => 1, 'task_name' => 'a', 'task_start_date' => '2031-01-02', 'task_end_date' => '2031-01-05'),
            array('task_id' => 2, 'task_name' => 'c', 'task_start_date' => '2031-01-01', 'task_end_date' => '2031-01-09'),
            array('task_id' => 4, 'task_name' => 'a', 'task_start_date' => '2031-01-03', 'task_end_date' => '2031-01-04'),
        );

        return array(
            'one column' => array($rows, 'task_start_date'),
            'two columns' => array($rows, 'task_start_date', 'task_name'),
            'with flags' => array($rows, 'task_name', SORT_DESC, 'task_id', SORT_ASC),
            'no columns' => array($rows),
            'an empty column name' => array($rows, '', 'task_id'),
            'no rows' => array(array(), 'task_id'),
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('calls')]
    public function testSortsAsBefore(...$args): void
    {
        $notices = array();
        set_error_handler(function ($errno, $errstr) use (&$notices) {
            $notices[] = $errstr;

            return true;
        }, E_USER_NOTICE | E_WARNING);
        try {
            $sorted = array_csort(...$args);
        } finally {
            restore_error_handler();
        }
        $this->assertSame(self::oldCsort(...$args), $sorted);
        $this->assertCount(1, $notices);
        $this->assertStringContainsString('array_csort() has been deprecated in v5.1', $notices[0]);
    }
}
