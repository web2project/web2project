<?php
/**
 * Migration 084 drops the unused email_templates table.
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 */

class w2p_System_EmailTemplatesDroppedTest extends CommonSetup
{
    public function testMigration084DropsTheUnusedTable()
    {
        $sql = file_get_contents(W2P_BASE_DIR . '/install/sql/084_drop_email_templates.sql');

        $this->assertNotFalse($sql);
        $this->assertStringContainsString('DROP TABLE IF EXISTS `email_templates`', $sql);
    }

    public function testTheTestDatabaseHasNoEmailTemplatesTable()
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
        $this->assertGreaterThanOrEqual(84, (int) $row['v']);

        $tables = $link->query("SHOW TABLES LIKE 'email_templates'");
        $this->assertNotFalse($tables);
        $this->assertSame(0, $tables->num_rows);
        $link->close();
    }
}
