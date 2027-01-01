<?php
/**
 * Migration 086 indexes task_dependencies.dependencies_req_task_id, once.
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 */

class w2p_System_TaskDependenciesIndexTest extends CommonSetup
{
    private ?mysqli $link = null;

    protected function setUp(): void
    {
        parent::setUp();
        global $w2Pconfig;
        $this->link = new mysqli($w2Pconfig['dbhost'], $w2Pconfig['dbuser'], $w2Pconfig['dbpass'], $w2Pconfig['dbname']);
        $this->assertSame(0, $this->link->connect_errno, (string) $this->link->connect_error);
    }

    protected function tearDown(): void
    {
        // Put the migration's index back, whatever a test left.
        $this->link->query('ALTER TABLE `task_dependencies` DROP INDEX `w2ptest_req`');
        $this->runMigration();
        $this->link->close();
        parent::tearDown();
    }

    /**
     * The indexes of task_dependencies that start with the column.
     *
     * @return list<string>
     */
    private function indexesOnTheColumn(): array
    {
        $result = $this->link->query("SELECT index_name FROM information_schema.statistics WHERE table_schema = DATABASE()
            AND table_name = 'task_dependencies' AND column_name = 'dependencies_req_task_id' AND seq_in_index = 1
            ORDER BY index_name");
        $this->assertNotFalse($result);

        return array_column($result->fetch_all(MYSQLI_ASSOC), 'index_name');
    }

    private function runMigration(): void
    {
        $sql = file_get_contents(W2P_BASE_DIR . '/install/sql/086_task_dependencies_required_index.sql');
        $this->assertNotFalse($sql);
        $this->assertTrue($this->link->multi_query($sql), $this->link->error);
        do {
            if ($result = $this->link->store_result()) {
                $result->free();
            }
        } while ($this->link->more_results() && $this->link->next_result());
        $this->assertSame('', $this->link->error);
    }

    public function testTheTestDatabaseHasTheIndex()
    {
        $version = $this->link->query('SELECT MAX(db_version) AS v FROM w2pversion');
        $this->assertGreaterThanOrEqual(86, (int) $version->fetch_assoc()['v']);
        $this->assertSame(array('dependencies_req_task_id'), $this->indexesOnTheColumn());
    }

    public function testRunningItAgainChangesNothing()
    {
        $this->runMigration();
        $this->assertSame(array('dependencies_req_task_id'), $this->indexesOnTheColumn());
    }

    public function testAnIndexUnderAnotherNameIsKept()
    {
        $this->link->query('ALTER TABLE `task_dependencies` DROP INDEX `dependencies_req_task_id`');
        $this->link->query('ALTER TABLE `task_dependencies` ADD INDEX `w2ptest_req` (`dependencies_req_task_id`)');
        $this->runMigration();
        $this->assertSame(array('w2ptest_req'), $this->indexesOnTheColumn());
    }
}
