<?php
/**
 * loadWithoutHooks() leaves an object as load() does, without what load()'s
 *   hooks add (a task's and a project's budget), and refuses the same rows.
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 */

class LoadWithoutHooksTest extends CommonSetup
{
    protected function setUp(): void
    {
        parent::setUp();
        // A name with a backslash and a quote, which stripping would change.
        $this->insertRow('companies', array('company_id' => 99951, 'company_name' => 'Load \\ "Co"'));
        $this->insertRow('departments', array('dept_id' => 99951, 'dept_company' => 99951, 'dept_name' => 'Load dept'));
        $this->insertRow('contacts', array('contact_id' => 99951, 'contact_first_name' => 'Lo', 'contact_last_name' => 'Ad',
            'contact_display_name' => 'Lo Ad'));
        $this->insertRow('projects', array('project_id' => 99951, 'project_name' => 'Load \\ project',
            'project_company' => 99951, 'project_owner' => 1, 'project_status' => 3));
        $this->insertRow('tasks', array('task_id' => 99951, 'task_name' => 'Load \\ task', 'task_parent' => 99951,
            'task_project' => 99951, 'task_owner' => 1, 'task_path_enumeration' => '99951'));
        $this->insertRow('budgets_assigned', array('budget_project' => 99951, 'budget_task' => 0,
            'budget_category' => '1', 'budget_amount' => 10));
        $this->insertRow('budgets_assigned', array('budget_project' => 0, 'budget_task' => 99951,
            'budget_category' => '1', 'budget_amount' => 5));
    }

    protected function tearDown(): void
    {
        $this->deleteRows('budgets_assigned', 'budget_project = 99951 OR budget_task = 99951');
        $this->deleteRows('tasks', 'task_id = 99951');
        $this->deleteRows('projects', 'project_id = 99951');
        $this->deleteRows('contacts', 'contact_id = 99951');
        $this->deleteRows('departments', 'dept_id = 99951');
        $this->deleteRows('companies', 'company_id = 99951');
        parent::tearDown();
    }

    /**
     * The object's public fields, without the ones the hooks set.
     *
     * @return array<string, mixed>
     */
    private function fields(w2p_Core_BaseObject $obj): array
    {
        $fields = get_object_vars($obj);
        unset($fields['budget']);
        foreach (array_keys($fields) as $field) {
            if ('_' === $field[0]) {
                unset($fields[$field]);
            }
        }

        return $fields;
    }

    /**
     * @return array<string, array{0: class-string<w2p_Core_BaseObject>, 1: string, 2: string}>
     */
    public static function classes(): array
    {
        return array('companies' => array('CCompany', 'companies', 'company_id'),
            'contacts' => array('CContact', 'contacts', 'contact_id'),
            'tasks' => array('CTask', 'tasks', 'task_id'),
            'projects' => array('CProject', 'projects', 'project_id'),
            'departments' => array('CDepartment', 'departments', 'dept_id'));
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('classes')]
    public function testTheSameObjectWithoutTheHooks(string $class, string $table, string $key): void
    {
        foreach (array(99951, '99951', 999999, 0) as $id) {
            $loaded = new $class();
            $light = new $class();
            $this->assertSame($loaded->load($id), $light->loadWithoutHooks($id), $class . ' ' . $id);
            $this->assertSame($loaded->getFailure(), $light->getFailure());
            $this->assertSame($this->fields($loaded), $this->fields($light), $class . ' ' . $id);
        }
    }

    public function testNoBudgetQuery(): void
    {
        $taskId = 99951;
        $loaded = new CTask();
        $loaded->load($taskId);
        $this->assertNotEmpty($loaded->budget);

        $before = $this->queriesSoFar();
        $this->assertTrue((new CTask())->loadWithoutHooks($taskId));
        $light = $this->queriesSoFar() - $before;
        $before = $this->queriesSoFar();
        $this->assertTrue((new CTask())->load($taskId));
        $this->assertSame($light + 1, $this->queriesSoFar() - $before);
    }

    private function queriesSoFar(): int
    {
        global $db;
        $row = $db->GetRow("SHOW SESSION STATUS LIKE 'Questions'");

        return is_array($row) && isset($row['Value']) && is_numeric($row['Value']) ? (int) $row['Value'] : -1;
    }
}
