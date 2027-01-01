<?php
/**
 * CContact::withProjects() names the contacts getProjects() gives projects
 *   for, in one query.
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 */

class CContactWithProjectsTest extends CommonSetup
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->insertRow('projects', array('project_id' => 99961, 'project_name' => 'With contacts',
            'project_company' => 1, 'project_owner' => 1, 'project_status' => 3));
        // 99971: a project; 99972: only a project that doesn't exist; 99973: none.
        $this->insertRow('project_contacts', array('project_id' => 99961, 'contact_id' => 99971));
        $this->insertRow('project_contacts', array('project_id' => 99962, 'contact_id' => 99972));
    }

    protected function tearDown(): void
    {
        $this->deleteRows('project_contacts', 'contact_id BETWEEN 99971 AND 99973');
        $this->deleteRows('projects', 'project_id = 99961');
        parent::tearDown();
    }

    public function testTheContactsGetProjectsGivesProjectsFor()
    {
        $ids = array(99971, 99972, 99973, 99971);
        $expected = array();
        foreach (array_unique($ids) as $id) {
            if (count(CContact::getProjects($id)) > 0) {
                $expected[] = $id;
            }
        }
        $this->assertSame(array(99971), $expected);
        $this->assertSame($expected, CContact::withProjects($ids));
        $this->assertSame(array(), CContact::withProjects(array()));
    }
}
