<?php
/**
 * Migration 087 drops the indexes that repeat another one, and only those.
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 */

class w2p_System_DuplicateIndexesTest extends CommonSetup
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
        // As the migrations leave it: event_owner, and no idx_ev1.
        $this->link->query('ALTER TABLE `events` ADD INDEX `event_owner` (`event_owner`)');
        $this->runMigration();
        $this->link->close();
        parent::tearDown();
    }

    /**
     * The table's indexes, name => columns.
     *
     * @return array<string, string>
     */
    private function indexes(string $table): array
    {
        $result = $this->link->query("SELECT index_name, GROUP_CONCAT(column_name ORDER BY seq_in_index) AS cols
            FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = '" . $table . "'
            GROUP BY index_name ORDER BY index_name");
        $this->assertNotFalse($result);

        return array_column($result->fetch_all(MYSQLI_ASSOC), 'cols', 'index_name');
    }

    private function runMigration(): void
    {
        $sql = file_get_contents(W2P_BASE_DIR . '/install/sql/087_drop_duplicate_indexes.sql');
        $this->assertNotFalse($sql);
        $this->assertTrue($this->link->multi_query($sql), $this->link->error);
        do {
            if ($result = $this->link->store_result()) {
                $result->free();
            }
        } while ($this->link->more_results() && $this->link->next_result());
        $this->assertSame('', $this->link->error);
    }

    public function testTheTestDatabaseHasNoDuplicates()
    {
        $version = $this->link->query('SELECT MAX(db_version) AS v FROM w2pversion');
        $this->assertGreaterThanOrEqual(87, (int) $version->fetch_assoc()['v']);

        $this->assertSame(array('event_end_date', 'event_owner', 'event_parent', 'event_project', 'event_recurs',
            'event_start_date', 'event_type', 'PRIMARY'), array_keys($this->indexes('events')));
        $this->assertSame(array('PRIMARY' => 'user_id,task_id', 'task_id' => 'task_id'), $this->indexes('user_tasks'));
        $this->assertSame(array('pref_name' => 'pref_name', 'PRIMARY' => 'pref_user,pref_name'), $this->indexes('user_preferences'));
        $this->assertArrayNotHasKey('user_password', $this->indexes('users'));
        $this->assertArrayHasKey('user_username', $this->indexes('users'));
    }

    public function testRunningItAgainChangesNothing()
    {
        $before = array();
        foreach (array('events', 'files', 'tasks', 'user_tasks', 'project_departments', 'users') as $table) {
            $before[$table] = $this->indexes($table);
        }
        $this->runMigration();
        foreach ($before as $table => $indexes) {
            $this->assertSame($indexes, $this->indexes($table), $table);
        }
    }

    public function testAnIndexWithoutACopyIsKept()
    {
        // A database with idx_ev1 but no other index on event_owner keeps
        // idx_ev1; once event_owner is there, idx_ev1 goes.
        $this->link->query('ALTER TABLE `events` DROP INDEX `event_owner`');
        $this->link->query('ALTER TABLE `events` ADD INDEX `idx_ev1` (`event_owner`)');
        $this->runMigration();
        $this->assertSame('event_owner', $this->indexes('events')['idx_ev1'] ?? null);
        $this->assertArrayNotHasKey('event_owner', $this->indexes('events'));

        $this->link->query('ALTER TABLE `events` ADD INDEX `event_owner` (`event_owner`)');
        $this->runMigration();
        $this->assertArrayNotHasKey('idx_ev1', $this->indexes('events'));
        $this->assertSame('event_owner', $this->indexes('events')['event_owner']);
    }

    public function testAUniqueIndexIsKept()
    {
        $this->link->query('ALTER TABLE `user_preferences` ADD UNIQUE INDEX `pref_user_2` (`pref_user`, `pref_name`)');
        $this->runMigration();
        $this->assertArrayHasKey('pref_user_2', $this->indexes('user_preferences'), 'two columns and unique: not a copy');
        $this->link->query('ALTER TABLE `user_preferences` DROP INDEX `pref_user_2`');
    }
}
