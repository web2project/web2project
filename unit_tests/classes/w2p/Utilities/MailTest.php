<?php
/**
 * Tests for w2p_Utilities_Mail.
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 * @link       http://www.web2project.net
 */

class w2p_Utilities_MailTest extends CommonSetup
{
    /**
     * Returns the encoded Subject header for a subject.
     */
    private function subjectHeader($subject)
    {
        $mail = new w2p_Utilities_Mail();
        $mail->From('a@example.com');
        $mail->To('c@example.com');
        $mail->Subject($subject);

        $this->assertSame(1, preg_match('/^Subject: (.*(?:\r?\n[ \t].*)*)/m', $mail->CreateHeader(), $matches));

        return trim($matches[1]);
    }

    /**
     * A mostly-ASCII subject with a few accented characters is Q-encoded,
     * not sent empty (the bundled PHPMailer's EncodeQ() used the removed
     * preg_replace() /e modifier).
     */
    public function testSubjectWithAFewAccentsIsNotEmpty()
    {
        $header = $this->subjectHeader('Ümlaut Corp');

        $this->assertNotSame('=?utf-8?Q??=', $header);
        $this->assertSame('Subject: [web2Project] Ümlaut Corp', iconv_mime_decode('Subject: ' . $header, 0, 'UTF-8'));
    }

    /**
     * Characters the Q encoding reserves (=, ?, _) survive the round trip.
     */
    public function testSubjectWithReservedCharacters()
    {
        $header = $this->subjectHeader('Task "Q3 = done?" für_alle');

        $this->assertSame('Subject: [web2Project] Task "Q3 = done?" für_alle', iconv_mime_decode('Subject: ' . $header, 0, 'UTF-8'));
    }

    public function testEncodeQPositions()
    {
        $mail = new w2p_Utilities_Mail();

        $this->assertSame('J=C3=BCrgen_=28Ops=29', $mail->EncodeQ('Jürgen (Ops)', 'phrase'));
        $this->assertSame('a=28b=29=22c=22_=C3=BC', $mail->EncodeQ('a(b)"c" ü', 'comment'));
        $this->assertSame('a=3Db=3F_c=5Fd_=C3=A9', $mail->EncodeQ("a=b? c_d\r\n é", 'text'));
    }

    /**
     * A deferred mail is queued as plain data: objects are left out, since
     * the queue doesn't rebuild them when the mail is sent.
     */
    public function testDeferredMailQueuesNoObjects()
    {
        $mail = new w2p_Utilities_MailTest_Mailer();
        $mail->defer = true;
        $mail->From('a@example.com');
        $mail->To('c@example.com');
        $mail->Subject('Queued');
        $mail->Body('Hello');

        try {
            $this->assertTrue($mail->Send());

            $q = new w2p_Database_Query();
            $q->addTable('event_queue');
            $q->addQuery('queue_data');
            $q->addWhere("queue_module = 'w2p_Utilities_Mail'");
            $q->addOrder('queue_id DESC');
            $q->setLimit(1);
            $args = w2p_System_EventQueue::unserializeArgs($q->loadResult());

            $this->assertStringEndsWith('Queued', $args['Subject']);
            $this->assertArrayNotHasKey('helper', $args);
            foreach ($args as $value) {
                $this->assertIsNotObject($value);
            }
        } finally {
            $q = new w2p_Database_Query();
            $q->setDelete('event_queue');
            $q->addWhere("queue_module = 'w2p_Utilities_Mail'");
            $q->exec();
        }
    }

    /**
     * A send that throws returns false, so callers can tell it failed.
     */
    public function testAThrownSendReturnsFalse(): void
    {
        $mail = new w2p_Utilities_MailTest_ThrowingMailer();
        $mail->From('a@example.com');
        $mail->To('c@example.com');
        $mail->Subject('Throws');
        $mail->Body('Hello');

        $this->assertFalse($mail->Send());
    }

    /**
     * The Clear wrappers empty the queued recipient lists and return nothing.
     */
    public function testClearWrappersEmptyTheQueuedRecipients(): void
    {
        $mail = new w2p_Utilities_Mail();
        $mail->To('to@example.com');
        $mail->Cc('cc@example.com');
        $mail->Bcc('bcc@example.com');
        $mail->AddReplyTo('reply@example.com');

        $mail->ClearAddresses();
        $this->assertSame(array(), $mail->queuedRecipients['to']);
        $mail->ClearCCs();
        $this->assertSame(array(), $mail->queuedRecipients['cc']);
        $mail->ClearBCCs();
        $this->assertSame(array(), $mail->queuedRecipients['bcc']);
        $mail->ClearReplyTos();
        $this->assertSame(array(), $mail->queuedRecipients['ReplyTo']);
        $mail->To('to@example.com');
        $mail->Cc('cc@example.com');
        $mail->Bcc('bcc@example.com');
        $mail->ClearAllRecipients();
        $this->assertSame(array(), $mail->queuedRecipients['to']);
        $this->assertSame(array(), $mail->queuedRecipients['cc']);
        $this->assertSame(array(), $mail->queuedRecipients['bcc']);
    }
}

class w2p_Utilities_MailTest_Mailer extends w2p_Utilities_Mail
{
    public $helper;

    public function __construct()
    {
        parent::__construct();
        $this->helper = new ArrayObject();
    }
}

class w2p_Utilities_MailTest_ThrowingMailer extends w2p_Utilities_Mail
{
    /**
     * PHPMailer's Send() catches phpmailerException only, so a plain Exception
     * from the mailer reaches w2p_Utilities_Mail::Send().
     *
     * @param string $header
     * @param string $body
     *
     * @return bool
     */
    protected function MailSend($header, $body)
    {
        throw new Exception('send failed');
    }
}
