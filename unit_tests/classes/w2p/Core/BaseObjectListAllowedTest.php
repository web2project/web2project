<?php

class w2p_Core_BaseObjectListAllowedTest extends CommonSetup
{
    private int $lastProject = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->lastProject = $this->maxId('projects', 'project_id');
    }

    /**
     * The projects the tests saved go again.
     */
    protected function tearDown(): void
    {
        $this->deleteRows('project_departments', 'project_id > ' . $this->lastProject);
        $this->deleteRows('project_contacts', 'project_id > ' . $this->lastProject);
        $this->deleteRows('projects', 'project_id > ' . $this->lastProject);
        parent::tearDown();
    }

    /**
     * @return array{id: string, name: string}
     */
    private function createProject(string $name): array
    {
        $previousAcl = $GLOBALS['acl'];
        $GLOBALS['acl'] = new w2p_Mocks_Permissions();

        try {
            $project = new CProject();
            $project->bind(array(
                'project_id' => 0,
                'project_creator' => 1,
                'project_contacts' => '',
                'project_name' => $name,
                'project_parent' => '',
                'project_owner' => 1,
                'project_company' => 1,
                'project_location' => '',
                'project_start_date' => '20260101',
                'project_end_date' => '20261231',
                'project_target_budget' => 0,
                'project_actual_budget' => 0,
                'project_scheduled_hours' => 0,
                'project_worked_hours' => 0,
                'project_task_count' => 0,
                'project_url' => '',
                'project_demo_url' => '',
                'project_priority' => 0,
                'project_short_name' => 't' . substr(md5($name), 0, 10),
                'project_color_identifier' => 'FFFFFF',
                'project_type' => 0,
                'project_status' => 0,
                'project_description' => '',
                'email_project_owner' => 0,
                'email_project_contacts' => 0,
            ));
            $this->assertTrue((bool) $project->store(), implode('; ', $project->getError()));
            $id = $project->project_id;
            if (!(is_int($id) || (is_string($id) && ctype_digit($id)))) {
                throw new \RuntimeException('The project was not assigned a numeric ID.');
            }

            return array('id' => (string) $id, 'name' => $name);
        } finally {
            $GLOBALS['acl'] = $previousAcl;
        }
    }

    /**
     * @param array<int, array<string, list<string>>> $allowed
     * @param array<int, array<string, list<string>>> $denied
     *
     * @return w2p_Extensions_Permissions
     */
    private function policyPermissions(array $allowed, array $denied = array()): w2p_Extensions_Permissions
    {
        $acl = new class extends w2p_Extensions_Permissions {
            /** @var array<int, array<string, list<string>>> */
            public array $allowedByUser = array();
            /** @var array<int, array<string, list<string>>> */
            public array $deniedByUser = array();
            /** @var list<string> */
            private array $items = array();

            /**
             * @param string   $module
             * @param int|null $uid
             *
             * @return list<string>
             */
            public function &getAllowedItems($module, $uid = null)
            {
                $this->items = $this->allowedByUser[(int) $uid][$module] ?? array();

                return $this->items;
            }

            /**
             * @param string   $module
             * @param int|null $uid
             *
             * @return list<string>
             */
            public function &getDeniedItems($module, $uid = null)
            {
                $this->items = $this->deniedByUser[(int) $uid][$module] ?? array();

                return $this->items;
            }
        };
        $acl->allowedByUser = $allowed;
        $acl->deniedByUser = $denied;

        return $acl;
    }

    private function listableProject(): CProject
    {
        return new CProject();
    }

    public function testListAllowedAppliesAdminMemberAndOutsiderAcl(): void
    {
        global $AppUI;
        /** @var w2p_Core_CAppUI $AppUI */

        $suffix = bin2hex(random_bytes(5));
        $visible = $this->createProject('ACL Visible ' . $suffix);
        $denied = $this->createProject('ACL Denied ' . $suffix);
        $acl = $this->policyPermissions(array(
            1 => array('projects' => array('0'), 'companies' => array('0'), 'departments' => array('0')),
            2 => array('projects' => array($visible['id'], $denied['id']),
                'companies' => array('0'), 'departments' => array('0')),
        ), array(
            2 => array('projects' => array($denied['id'])),
        ));
        $previousAcl = $GLOBALS['acl'];
        $previousUserId = $AppUI->user_id;
        $GLOBALS['acl'] = $acl;

        try {
            $AppUI->user_id = 1;
            $adminPage = $this->listableProject()->listAllowed(array('name' => $visible['name']), 'name', 10, null);
            $this->assertSame(array($visible['id']), array_column($adminPage['items'], 'project_id'));

            $AppUI->user_id = 2;
            $memberPage = $this->listableProject()->listAllowed(array(), 'name', 10, null);
            $this->assertSame(array($visible['id']), array_column($memberPage['items'], 'project_id'));

            $AppUI->user_id = 3;
            $outsiderPage = $this->listableProject()->listAllowed(array(), 'name', 10, null);
            $this->assertSame(array(), $outsiderPage['items']);
            $this->assertNull($outsiderPage['nextCursor']);
        } finally {
            $AppUI->user_id = $previousUserId;
            $GLOBALS['acl'] = $previousAcl;
        }
    }

    public function testListAllowedReturnsStableCursorPages(): void
    {
        global $AppUI;
        /** @var w2p_Core_CAppUI $AppUI */

        $suffix = bin2hex(random_bytes(5));
        $projects = array(
            $this->createProject('Cursor ' . $suffix),
            $this->createProject('Cursor ' . $suffix),
            $this->createProject('Cursor ' . $suffix),
        );
        $ids = array_column($projects, 'id');
        $previousAcl = $GLOBALS['acl'];
        $previousUserId = $AppUI->user_id;
        $GLOBALS['acl'] = $this->policyPermissions(array(
            1 => array('projects' => $ids, 'companies' => array('0'), 'departments' => array('0')),
        ));

        try {
            $AppUI->user_id = 1;
            $model = $this->listableProject();
            $firstPage = $model->listAllowed(array(), 'name', 2, null);

            $this->assertSame(
                array($ids[0], $ids[1]),
                array_column($firstPage['items'], 'project_id')
            );
            $this->assertNotNull($firstPage['nextCursor']);

            $secondPage = $model->listAllowed(array(), 'name', 2, $firstPage['nextCursor']);
            $this->assertSame(array($ids[2]), array_column($secondPage['items'], 'project_id'));
            $this->assertNull($secondPage['nextCursor']);

            $descendingPage = $model->listAllowed(array(), '-name', 2, null);
            $this->assertSame(array($ids[2], $ids[1]), array_column($descendingPage['items'], 'project_id'));
            $descendingNextPage = $model->listAllowed(array(), '-name', 2, $descendingPage['nextCursor']);
            $this->assertSame(array($ids[0]), array_column($descendingNextPage['items'], 'project_id'));

            try {
                $model->listAllowed(array('active' => 1), 'name', 2, $firstPage['nextCursor']);
                $this->fail('A cursor must not be reusable with different filters.');
            } catch (\Web2project\Exceptions\Validation $exception) {
                $this->assertArrayHasKey('cursor', $exception->getErrors());
            }
        } finally {
            $AppUI->user_id = $previousUserId;
            $GLOBALS['acl'] = $previousAcl;
        }
    }

    public function testListAllowedRejectsUnlistedInputsAndBoundsLimit(): void
    {
        $model = $this->listableProject();

        foreach (array(
            array(array('project_name' => 'anything'), 'name', 10, null),
            array(array(), 'project_name DESC', 10, null),
            array(array(), 'name', 201, null),
            array(array('name' => array('not', 'scalar')), 'name', 10, null),
        ) as $arguments) {
            try {
                $model->listAllowed($arguments[0], $arguments[1], $arguments[2], $arguments[3]);
                $this->fail('Expected invalid list input to throw Validation.');
            } catch (\Web2project\Exceptions\Validation $exception) {
                $this->assertNotEmpty($exception->getErrors());
            }
        }
    }
}
