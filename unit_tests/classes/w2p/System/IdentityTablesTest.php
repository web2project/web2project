<?php
/**
 * Migration 085 adds the unused identity_providers and user_identities tables.
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 */

class w2p_System_IdentityTablesTest extends CommonSetup
{
    public function testMigration085CreatesTheIdentityTables()
    {
        $sql = file_get_contents(W2P_BASE_DIR . '/install/sql/085_identity_tables.sql');

        $this->assertNotFalse($sql);
        $this->assertStringContainsString('CREATE TABLE IF NOT EXISTS `identity_providers`', $sql);
        $this->assertStringContainsString('CREATE TABLE IF NOT EXISTS `user_identities`', $sql);
        $this->assertStringContainsString('UNIQUE KEY `provider_subject` (`provider_id`, `subject`)', $sql);
    }

    public function testTheTestDatabaseHasTheEmptyIdentityTables()
    {
        global $w2Pconfig;

        $link = new mysqli(
            $w2Pconfig['dbhost'],
            $w2Pconfig['dbuser'],
            $w2Pconfig['dbpass'],
            $w2Pconfig['dbname']
        );
        $this->assertSame(0, $link->connect_errno, (string) $link->connect_error);

        $version = $link->query('SELECT MAX(db_version) AS v FROM w2pversion');
        $this->assertNotFalse($version);
        $row = $version->fetch_assoc();
        $this->assertGreaterThanOrEqual(85, (int) $row['v']);

        foreach (array('identity_providers', 'user_identities') as $table) {
            $found = $link->query("SHOW TABLES LIKE '" . $table . "'");
            $this->assertNotFalse($found);
            $this->assertSame(1, $found->num_rows, $table);
            $count = $link->query('SELECT COUNT(*) AS n FROM `' . $table . '`');
            $this->assertNotFalse($count);
            $countRow = $count->fetch_assoc();
            $this->assertSame(0, (int) $countRow['n'], $table . ' starts empty');
        }
        $link->close();
    }
}
