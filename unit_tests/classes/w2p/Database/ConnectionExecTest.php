<?php
/**
 * w2p_Database_Connection::exec() (deprecated): runs a statement once.
 *
 * @package    web2project
 * @subpackage unit_tests
 */
/**
 * A database whose first statement fails and whose next one works: the
 *   case where exec() used to run the statement again and print a reload
 *   script.
 */
class w2p_Database_ConnectionExecTest_Db
{
    public int $runs = 0;

    public function Execute(string $sql): bool
    {
        ++$this->runs;

        return 1 !== $this->runs;
    }

    public function ErrorNo(): int
    {
        return 1 === $this->runs ? 1213 : 0;
    }

    public function ErrorMsg(): string
    {
        return 1 === $this->runs ? 'Deadlock found' : '';
    }
}

class w2p_Database_ConnectionExecTest extends CommonSetup
{
    public function testAFailingStatementRunsOnceAndPrintsNothing(): void
    {
        $db = new w2p_Database_ConnectionExecTest_Db();
        $connection = new w2p_Database_Connection($db);

        ob_start();
        $result = $connection->exec('UPDATE t SET a = 1', 0, 0);
        $output = ob_get_clean();

        $this->assertFalse($result);
        $this->assertSame(1, $db->runs);
        $this->assertSame('', $output);
    }

    public function testAWorkingStatementReturnsItsResult(): void
    {
        $db = new w2p_Database_ConnectionExecTest_Db();
        $db->runs = 1;
        $connection = new w2p_Database_Connection($db);

        $this->assertTrue($connection->exec('SELECT 1', 0, 0));
        $this->assertSame(2, $db->runs);
    }
}
