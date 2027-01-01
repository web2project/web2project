<?php
/**
 * getTaskTree() gives the same tree as the one-query-per-task version it
 *   replaced (oldTaskTree() below), and lists tasks that tie on start, end
 *   and name by id.
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 */

class CTaskTreeTest extends CommonSetup
{
    private const PROJECT = 99971;

    protected function setUp(): void
    {
        parent::setUp();
        $this->insertRow('companies', array('company_id' => 99971, 'company_name' => 'Tree Co'));
        $this->insertRow('projects', array('project_id' => self::PROJECT, 'project_name' => 'Tree',
            'project_company' => 99971, 'project_owner' => 1, 'project_status' => 3));
        // id => parent, status, start date, name. 99981 and 99985 are top-level
        // (their own parent, and none); 99984 is done (status 1), so its
        // subtask 99986 is left out with it when only status 0 is asked for.
        $tasks = array(
            99981 => array(99981, 0, '2031-01-05', 'Alpha'),
            99982 => array(99981, 0, '2031-01-07', 'Alpha one'),
            99983 => array(99982, 0, '2031-01-06', 'Alpha one a'),
            99984 => array(99981, 1, '2031-01-06', 'Alpha two'),
            99985 => array(0, 0, '2031-01-01', 'Beta'),
            99986 => array(99984, 0, '2031-01-08', 'Alpha two a'),
            99987 => array(99985, 0, '2031-01-02', 'Beta one'),
            99988 => array(99985, 0, '2031-01-02', 'Beta one'),
        );
        foreach ($tasks as $id => $task) {
            $this->insertRow('tasks', array('task_id' => $id, 'task_name' => $task[3], 'task_parent' => $task[0],
                'task_project' => self::PROJECT, 'task_owner' => 1, 'task_status' => $task[1],
                'task_start_date' => $task[2] . ' 08:00:00', 'task_end_date' => '2031-02-01 17:00:00',
                'task_path_enumeration' => (string) $id));
        }
        $this->insertRow('user_tasks', array('user_id' => 1, 'task_id' => 99982, 'user_task_priority' => 2));
    }

    protected function tearDown(): void
    {
        $this->deleteRows('user_tasks', 'task_id BETWEEN 99981 AND 99988');
        $this->deleteRows('tasks', 'task_project = ' . self::PROJECT);
        $this->deleteRows('projects', 'project_id = ' . self::PROJECT);
        $this->deleteRows('companies', 'company_id = 99971');
        parent::tearDown();
    }

    /**
     * @return array<string, array{0: int, 1: int|null, 2: int}> task_id, task_status and the number of tasks given
     */
    public static function calls(): array
    {
        return array(
            'whole project, status 0' => array(0, 0, 6),
            'whole project, every status' => array(0, null, 8),
            'below Alpha, status 0' => array(99981, 0, 2),
            'below Alpha, every status' => array(99981, null, 4),
            'below Beta' => array(99985, 0, 2),
            'below a task without subtasks' => array(99983, 0, 0),
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('calls')]
    public function testSameTreeAsBefore(int $taskId, ?int $status, int $count): void
    {
        $expected = $this->oldTaskTree(new CTask(), self::PROJECT, $taskId, $status);
        $actual = (new CTask())->getTaskTree(self::PROJECT, $taskId, $status);

        $this->assertCount($count, $expected);
        $this->assertSame($expected, $actual);
    }

    public function testTiedTasksAreListedById(): void
    {
        // 99987 and 99988, both "Beta one" with the same dates, inserted with
        // the higher id first.
        $this->deleteRows('tasks', 'task_id IN (99987, 99988)');
        foreach (array(99988, 99987) as $id) {
            $this->insertRow('tasks', array('task_id' => $id, 'task_name' => 'Beta one', 'task_parent' => 99985,
                'task_project' => self::PROJECT, 'task_owner' => 1, 'task_status' => 0,
                'task_start_date' => '2031-01-02 08:00:00', 'task_end_date' => '2031-02-01 17:00:00',
                'task_path_enumeration' => (string) $id));
        }

        $tree = (new CTask())->getTaskTree(self::PROJECT, 99985, 0);
        $this->assertSame(array(99987, 99988), array_map('intval', array_keys($tree)));
    }

    /**
     * The getTaskTree() of 6144928a5: a query for each level.
     *
     * @return array<int|string, mixed>
     */
    private function oldTaskTree(CTask $task, int $project_id, int $task_id, ?int $task_status, int $depth = 1): array
    {
        $taskTree = [];
        $q = new w2p_Database_Query();
        $q->addTable('tasks');
        $q->addQuery('tasks.*, p.project_name, p.project_owner, p.project_company, task_pinned');
        $q->addWhere('task_project = ' . $project_id);
        if (null !== $task_status) {
            $q->addWhere('task_status = ' . $task_status);
        }
        $q->addJoin('projects', 'p', 'p.project_id = task_project');
        $q->addQuery('user_task_priority');
        $q->addJoin('user_tasks', 'ut', 'ut.task_id = tasks.task_id');
        $q->addJoin('user_task_pin', 'utp', 'tasks.task_id = utp.task_id');
        if ($task_id) {
            $q->addWhere('task_parent = ' . $task_id);
            $q->addWhere('tasks.task_id != ' . $task_id);
        } else {
            $q->addWhere('(tasks.task_id = task_parent OR task_parent = 0)');
        }
        // The task id was added to the order after 6144928a5, so that ties
        // come out the same way every time; the rest is as it was.
        $q->addOrder('task_start_date, task_end_date, task_name, tasks.task_id');
        $rows = $q->loadHashList('task_id');
        $this->assertIsArray($rows);
        foreach ($rows as $row) {
            $this->assertIsArray($row);
            $children = $this->oldTaskTree($task, $project_id, (int) $row['task_id'], $task_status, $depth + 1);
            $row['depth'] = $depth;
            $row['children'] = count($children);
            $taskTree[$row['task_id']] = $row;
            $taskTree = arrayMerge($taskTree, $children);
        }

        return $taskTree;
    }
}
