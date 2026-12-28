<?php
/**
 * CProject::departmentListsOf() gives each project's getDepartmentList(), by
 *   department id, in one query.
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 */

class CProjectDepartmentListsTest extends CommonSetup
{
    private function setDepartmentsActive(int $active): void
    {
        $q = new w2p_Database_Query();
        $q->addTable('modules');
        $q->addUpdate('mod_active', $active);
        $q->addWhere("mod_directory = 'departments'");
        $q->exec();
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->setDepartmentsActive(1);
        foreach (array(99912 => 'Second', 99911 => 'First', 99913 => 'Third') as $id => $name) {
            $this->insertRow('departments', array('dept_id' => $id, 'dept_company' => 1, 'dept_name' => $name,
                'dept_phone' => '555-' . $id, 'dept_parent' => 0, 'dept_owner' => 1));
        }
        // 99901: two departments, linked in the "wrong" order; 99902: one;
        // 99903: none; 99904: a department that doesn't exist.
        foreach (array(array(99901, 99912), array(99901, 99911), array(99902, 99913), array(99904, 99919)) as $link) {
            $this->insertRow('project_departments', array('project_id' => $link[0], 'department_id' => $link[1]));
        }
    }

    protected function tearDown(): void
    {
        $this->deleteRows('project_departments', 'project_id BETWEEN 99901 AND 99904');
        $this->deleteRows('departments', 'dept_id BETWEEN 99911 AND 99913');
        $this->setDepartmentsActive(0);
        parent::tearDown();
    }

    public function testEachProjectsDepartmentList()
    {
        $project = new CProject();
        $lists = $project->departmentListsOf(array(99901, 99902, 99903, 99904));
        $this->assertNotNull($lists);
        $this->assertSame(array(99901, 99902, 99903, 99904), array_keys($lists));

        foreach ($lists as $projectId => $list) {
            $one = new CProject();
            $one->project_id = $projectId;
            $expected = $one->getDepartmentList();
            ksort($expected);
            $this->assertSame($expected, $list, (string) $projectId);
        }
        $this->assertSame(array(99911, 99912), array_map('intval', array_keys($lists[99901])));
        $this->assertSame('555-99913', $lists[99902][99913]['dept_phone']);
        $this->assertSame(array(), $lists[99903]);
        $this->assertSame(array(), $lists[99904]);
        $this->assertSame(array(), $project->departmentListsOf(array()));
    }

    public function testNothingWhenDepartmentsIsInactive()
    {
        $this->setDepartmentsActive(0);
        $project = new CProject();
        $project->project_id = 99901;
        $this->assertNull($project->getDepartmentList());
        $this->assertNull($project->departmentListsOf(array(99901)));
    }
}
