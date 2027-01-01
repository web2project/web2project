<?php
/**
 * w2Pacl_check() answers module-level questions from the user's rows read in
 *   one query, with the same answer as the query for each question it
 *   replaced.
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 */

class PermissionsModuleRowsTest extends CommonSetup
{
    private const MODULE = 'w2ptestrows';
    private const USER_ID = 1;

    protected function tearDown(): void
    {
        $q = new w2p_Database_Query();
        $q->setDelete('gacl_permissions');
        $q->addWhere("module LIKE 'w2ptestrows%' OR module = 'w2pt\u{e9}strows'");
        $q->exec();
        w2p_Extensions_Permissions::forgetAnswers();
        parent::tearDown();
    }

    private function grant(string $module, string $action, int $access, int $aclId, int $userId = self::USER_ID): void
    {
        $row = array('user_id' => $userId, 'user_name' => 'admin', 'module' => $module,
            'item_id' => 0, 'action' => $action, 'access' => $access, 'acl_id' => $aclId);
        $q = new w2p_Database_Query();
        $q->insertArray('gacl_permissions', $row);
        w2p_Extensions_Permissions::forgetAnswers();
    }

    /**
     * The answer of the query for one question (the code before the rows
     *   were read together).
     *
     * @return mixed
     */
    private function queried(w2p_Extensions_Permissions $perms, string $op, int $userId, string $module)
    {
        $method = new ReflectionMethod($perms, 'queryModulePermission');

        return $method->invoke($perms, $op, $userId, $module);
    }

    public function testEveryQuestionGetsTheQueriedAnswer()
    {
        $q = new w2p_Database_Query();
        $q->addTable('gacl_permissions');
        $q->addQuery('DISTINCT user_id, module, action');
        $q->addWhere('item_id = 0');
        $questions = $q->loadList();
        $this->assertNotEmpty($questions);

        $users = array_unique(array_map(function ($row) { return (int) $row['user_id']; }, $questions));
        $perms = new w2p_Extensions_Permissions();
        $asked = 0;
        foreach ($questions as $row) {
            $this->assertSame($this->queried($perms, $row['action'], (int) $row['user_id'], $row['module']),
                $perms->w2Pacl_check('application', $row['action'], 'user', (int) $row['user_id'], 'app', $row['module']),
                $row['user_id'] . ' ' . $row['module'] . ' ' . $row['action']);
            $asked++;
        }
        // Questions with no row, for every user.
        foreach ($users as $userId) {
            foreach (array(array('nosuchmodule', 'view'), array('projects', 'nosuchaction'), array('', '')) as $question) {
                $this->assertSame($this->queried($perms, $question[1], $userId, $question[0]),
                    $perms->w2Pacl_check('application', $question[1], 'user', $userId, 'app', $question[0]));
            }
        }
        $this->assertGreaterThan(100, $asked);
    }

    public function testTheNewestRowWins()
    {
        $this->grant(self::MODULE, 'view', 0, 99001);
        $this->grant(self::MODULE, 'view', 1, 99003);
        $this->grant(self::MODULE, 'view', 0, 99002);

        $perms = new w2p_Extensions_Permissions();
        $this->assertSame('1', $perms->w2Pacl_check('application', 'view', 'user', self::USER_ID, 'app', self::MODULE));
        $this->assertSame($this->queried($perms, 'view', self::USER_ID, self::MODULE),
            $perms->w2Pacl_check('application', 'view', 'user', self::USER_ID, 'app', self::MODULE));
    }

    public function testCaseAndTrailingSpacesMatchAsInTheDatabase()
    {
        $this->grant(self::MODULE, 'view', 1, 99001);
        $perms = new w2p_Extensions_Permissions();
        foreach (array('W2PTESTROWS', self::MODULE . '  ', 'W2pTestRows ') as $module) {
            w2p_Extensions_Permissions::forgetAnswers();
            $this->assertSame($this->queried($perms, 'VIEW ', self::USER_ID, $module),
                $perms->w2Pacl_check('application', 'VIEW ', 'user', self::USER_ID, 'app', $module), $module);
        }
        $this->assertSame('1', $this->queried($perms, 'VIEW ', self::USER_ID, 'W2PTESTROWS'));
    }

    public function testOtherNamesAreAskedOfTheDatabase()
    {
        // The database matches an accented name to the plain one, and a
        // leading space or a % is never a plain name.
        $this->grant(self::MODULE, 'view', 1, 99001);
        $perms = new w2p_Extensions_Permissions();
        foreach (array("w2pt\u{e9}strows", ' ' . self::MODULE, 'w2ptestrow%') as $module) {
            w2p_Extensions_Permissions::forgetAnswers();
            $this->assertSame($this->queried($perms, 'view', self::USER_ID, $module),
                $perms->w2Pacl_check('application', 'view', 'user', self::USER_ID, 'app', $module), $module);
        }

        // A row that isn't a plain name: the user's questions all go to
        // the database.
        $this->grant("w2pt\u{e9}strows", 'view', 0, 99005);
        $this->assertSame($this->queried($perms, 'view', self::USER_ID, self::MODULE),
            $perms->w2Pacl_check('application', 'view', 'user', self::USER_ID, 'app', self::MODULE));
    }

    /**
     * The statements this connection has sent so far, this one included.
     */
    private function queriesSoFar(): int
    {
        global $db;
        $row = $db->GetRow("SHOW SESSION STATUS LIKE 'Questions'");

        return is_array($row) && isset($row['Value']) && is_numeric($row['Value']) ? (int) $row['Value'] : -1;
    }

    public function testOneQueryForTheUsersModuleQuestions()
    {
        $perms = new w2p_Extensions_Permissions();
        w2p_Extensions_Permissions::forgetAnswers();
        $before = $this->queriesSoFar();
        foreach (array('projects', 'tasks', 'companies', 'contacts', 'files') as $module) {
            foreach (array('access', 'view', 'add', 'edit') as $op) {
                $perms->w2Pacl_check('application', $op, 'user', self::USER_ID, 'app', $module);
            }
        }
        // The rows query, and the SHOW statement that counts.
        $this->assertSame(2, $this->queriesSoFar() - $before);
    }
}
