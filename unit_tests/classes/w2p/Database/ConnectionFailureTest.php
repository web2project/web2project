<?php
/**
 * w2p_Database_Connection::failureDescription(): what a failed statement
 *   may write to a log or a page.
 *
 * @package    web2project
 * @subpackage unit_tests
 */
class w2p_Database_ConnectionFailureTest extends CommonSetup
{
    private function connection($errno, $message = "Duplicate entry 'alice@example.com' for key 'email'")
    {
        $db = new class($errno, $message) {
            private $errno;
            private $message;
            public function __construct($errno, $message)
            {
                $this->errno = $errno;
                $this->message = $message;
            }
            public function ErrorNo()
            {
                return $this->errno;
            }
            public function ErrorMsg()
            {
                return $this->message;
            }
        };

        return new w2p_Database_Connection($db);
    }

    public function testNothingWhenTheLastStatementDidNotFail()
    {
        $this->assertSame('', $this->connection(0, '')->failureDescription('companies', 3));
    }

    public function testTheTableTheIdAndTheKindOnly()
    {
        $text = $this->connection(1062)->failureDescription('contacts', 12);
        $this->assertSame('contacts, id 12: duplicate value (1062)', $text);
        $this->assertStringNotContainsString('alice', $text);
    }

    public function testAnIdThatIsNotAWholeNumberIsLeftOut()
    {
        foreach (array(null, '', 'abc', "3' OR '1'='1", 2.5, array(1), '-4') as $id) {
            $this->assertSame('sysvals: bad syntax (1064)', $this->connection(1064)->failureDescription('sysvals', $id));
        }
        $this->assertSame('tasks, id 7: invalid value (1366)', $this->connection(1366)->failureDescription('tasks', '7'));
    }

    public function testWithoutATable()
    {
        $this->assertSame('unknown table (1146)', $this->connection(1146)->failureDescription());
        $this->assertSame('id 5: unknown column (1054)', $this->connection(1054)->failureDescription('', 5));
    }

    public function testKinds()
    {
        $kinds = array(
            1048 => 'invalid value', 1406 => 'invalid value', 1292 => 'invalid value', 1062 => 'duplicate value',
            1064 => 'bad syntax', 1146 => 'unknown table', 1054 => 'unknown column', 1451 => 'row still referenced',
            1452 => 'referenced row missing', 1050 => 'schema conflict', 1142 => 'permission denied',
            1213 => 'lock timeout or deadlock', 2006 => 'connection lost', 1234 => 'database error',
        );
        foreach ($kinds as $errno => $kind) {
            $this->assertSame($kind, w2p_Database_Connection::errorKind($errno), (string) $errno);
        }
    }
}
