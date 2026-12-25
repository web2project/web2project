<?php
/**
 * This class encapsulates the PHP mail() function.
 *
 * Example
 * <code>
 * $m = new w2p_Utilities_Mail(); // create the mail
 * $m->From( "leo@isp.com" );
 * $m->To( "destination@somewhere.fr" );
 * $m->Subject( "the subject of the mail" );
 *
 * $message= "Hello world!\nthis is a test of the Mail class\nplease ignore\nThanks.";
 * $m->Body( $message);    // set the body
 * $m->Cc( "someone@somewhere.fr");
 * $m->Bcc( "someoneelse@somewhere.fr");
 * $m->Priority(4) ;    // set the priority to Low
 * $m->Attach( "/home/leo/toto.gif", "image/gif" ) ;    // attach a file of type image/gif
 * $m->Send();    // send the mail
 * echo "the mail below has been sent:<br><pre>", $m->Get(), "</pre>";
 * </code>
 *
 * @package web2project\utilities
 * @author  Leo West - lwest@free.fr
 * @author  Emiliano Gabrielli - emiliano.gabrielli@dearchitettura.com
 * @author  Pedro Azevedo - pedroa@web2project.net
 */

class w2p_Utilities_Mail extends PHPMailer
{

    /**
     *    List of To addresses
     *
     *    @var array
     */
    public $ato = array();

    /**
     *    @var array
     */
    public $acc = array();

    /**
     *    @var array
     */
    public $abcc = array();
    /**
     *    Paths of attached files
     *
     *    @var array
     */

    /**
     *    Request a read receipt
     *
     *    @var bool
     */
    public $receipt = false;
    /** @var bool */
    public $useRawAddress = true;
    public $defer;
    /** @var bool Whether headers can be quoted-printable encoded with imap_8bit() */
    public $canEncode = false;
    /** @var bool Whether the mbstring functions are available */
    public $hasMbStr = false;
    /** @var string The body's character set (lower case) */
    public $charset = 'utf-8';

    /**
     *    The recipients actually handed to PHPMailer, by kind. PHPMailer keeps
     *    its own lists private, so this copy is what a queued mail is
     *    rebuilt from when the queue sends it.
     *
     *    @var array
     */
    public $queuedRecipients = array('to' => array(), 'cc' => array(), 'bcc' => array(), 'ReplyTo' => array());

    /**
     *    Mail constructor
     */
    public function __construct()
    {
        $this->defer = w2PgetConfig('mail_defer');
        $this->canEncode = function_exists('imap_8bit') && 'us-ascii' != $this->charset;
        $this->hasMbStr = function_exists('mb_substr');

        $this->Mailer = (w2PgetConfig('mail_transport', 'php') == 'smtp' ? 'smtp' : 'mail');
        $this->Port = w2PgetConfig('mail_port', '25');
        $this->Host = w2PgetConfig('mail_host', 'localhost');
        $this->Hostname = w2PgetConfig('mail_host', 'localhost');
        $this->SMTPAuth = w2PgetConfig('mail_auth', false);
        $this->SMTPSecure = w2PgetConfig('mail_secure', '');
        $this->SMTPDebug = w2PgetConfig('mail_debug', false);
        $this->Username = w2PgetConfig('mail_user');
        $this->Password = w2PgetConfig('mail_pass');
        $this->Timeout = w2PgetConfig('mail_timeout', 0);
        $this->charset = 'utf-8';
        $this->Encoding = $this->charset != 'us-ascii' ? '8bit' : '7bit';
        //The from clause is fixed for all emails so that the users do not reply to one another
        $this->From(w2PgetConfig('admin_email', 'admin@web2project.net'), w2PgetConfig('company_name'));
    }

    /**
     * Does nothing.
     *
     * @deprecated since 3.2
     * @return bool
     */
    public function autoCheck() {   return true;    }

    /**
     *    Define the subject line of the email
     *
     *    @param string $subject any monoline string
     *
     * @return bool
     */
    public function Subject($subject)
    {
        $this->Subject = w2PgetConfig('email_prefix') . ' ' . $subject;
        return true;
    }

    /**
     *    Set the sender of the mail
     *
     *    @param string $from     should be an email address
     *    @param string $fromname the sender's name
     *
     *    @return bool false when $from isn't a string
     */
    public function From($from, $fromname = '')
    {
        if (!is_string($from)) {
            return false;
        }
        $this->From = $from;
        $this->FromName = $fromname;
        if ($this->receipt) {
            $this->ConfirmReadingTo = $from;
        }
        return true;
    }

    /**
     *    Set the Reply-to header
     *
     *    @param string $address should be an email address
     *
     * @return bool
     */
    public function ReplyTo($address)
    {
        if (!is_string($address)) {
            return false;
        }
        $this->AddReplyTo($address);
        if ($this->receipt) {
            $this->ConfirmReadingTo = $address;
        }
        return true;
    }

    /**
     *    Add a receipt to the mail ie.  a confirmation is returned to the "From" address (or "ReplyTo" if defined)
     *    when the receiver opens the message.
     *
     *    @warning this functionality is *not* a standard, thus only some mail clients are compliants.
     *
     * @return bool
     */
    public function Receipt()
    {
        $this->receipt = true;
        return true;
    }

    /**
     *    Set the mail recipient
     *
     *    The optional reset parameter is useful when looping through records to send individual mails.
     *    This prevents the 'to' array being continually stacked with additional addresses.
     *
     *    @param string|array<string> $to email address, accept both a single address or an array of addresses
     *    @param bool $reset resets the current array
     *
     * @return bool
     */
    public function To($to, $reset = false)
    {
        if (is_array($to)) {
            $this->ato = $to;
        } else {
            if (preg_match("/^(.*)\<(.+)\>$/D", $to, $regs)) {
                $to = $regs[2];
            }
            if ($reset) {
                unset($this->ato);
                $this->ato = array();
                $this->ClearAddresses();
                $this->ClearAttachments();
            }
            $this->ato[] = $to;
        }

        $this->CheckAddresses($this->ato);

        foreach ($this->ato as $to_address) {
            if (strpos($to_address, '<') !== false) {
                preg_match('/^.*<([^@]+\@[a-z0-9\._-]+)>/i', $to_address, $matches);
                if (isset($matches[1])) {
                    $to_address = $matches[1];
                }
            }
            $this->AddAddress($to_address);
        }
        return true;
    }

    /**
     *    Cc()
     *    set the CC headers ( carbon copy )
     *    $cc : email address(es), accept both array and string
     *
     * @return bool
     */
    public function Cc($cc)
    {

        $this->acc = array_filter(array_map('trim', is_array($cc) ? $cc : explode(',', $cc)));

        $this->CheckAddresses($this->acc);

        foreach ($this->acc as $cc_address) {
            if (strpos($cc_address, '<') !== false) {
                preg_match('/^.*<([^@]+\@[a-z0-9\._-]+)>/i', $cc_address, $matches);
                if (isset($matches[1])) {
                    $cc_address = $matches[1];
                }
            }
            $this->AddCC($cc_address);
        }

        return true;
    }

    /**
     *    Set the Bcc headers ( blank carbon copy ).
     *    $bcc : email address(es), accept both array and string
     *
     * @return bool
     */
    public function Bcc($bcc)
    {

        $this->abcc = array_filter(array_map('trim', is_array($bcc) ? $bcc : explode(',', $bcc)));

        $this->CheckAddresses($this->abcc);

        foreach ($this->abcc as $bcc_address) {
            if (strpos($bcc_address, '<') !== false) {
                preg_match('/^.*<([^@]+\@[a-z0-9\._-]+)>/i', $bcc_address, $matches);
                if (isset($matches[1])) {
                    $bcc_address = $matches[1];
                }
            }
            $this->AddBCC($bcc_address);
        }

        return true;
    }

    /**
     *        Set the body (message) of the mail
     *        define the charset if the message contains extended characters (accents)
     *        default to us-ascii
     *        $mail->Body( "m?l en fran?ais avec des accents", "iso-8859-1" );
     *
     * @return void
     */
    public function Body($body, $charset = '')
    {
        $this->Body = w2PHTMLDecode($body);

        if (!empty($charset)) {
            @($this->charset = strtolower($charset));
            if ($this->charset != 'us-ascii') {
                $this->Encoding = '8bit';
            }
        }
    }

    /**
     *  Set the Organization header
     *
     * @return void
     */
    public function Organization($org)
    {
        if ('' != trim($org)) {
            // PHPMailer encodes custom header values when it builds the message.
            $this->AddCustomHeader('Organization: ' . trim($org));
        }
    }

    /**
     *        Set the mail priority
     *        $priority : integer taken between 1 (highest) and 5 ( lowest )
     *        ex: $mail->Priority(1) ; => Highest
     *
     * @return bool
     */
    public function Priority($priority = 5)
    {
        $priority = max(1, (int) $priority);
        $priority = min(5, $priority);

        $this->Priority = $priority;
        return true;
    }

    /**
     *    Overload the Send method from PHPMailer to provide deferred mails
     */
    public function Send()
    {
        try {
            if ($this->defer) {
                return $this->QueueMail();
            } else {
                return PHPMailer::Send();
            }
        } catch (Exception $exc) {
            error_log($exc->getMessage());
        }
    }

    /**
     *    SendSeparatelyTo is a workaround method to provide a way to send emails to a set of addresses in a separate way.
     *    PHPMailer does not support this natively so we have to workaround it.
     *    It picks the $to array parameter first, if it is not present, it will try to pick the $ato array property from this class
     *    that has been filled by calls to the To method.
     *    If you don't want the emails to be sent to each recipient individually, you should use the To and then the Send method instead.
     *    The To method stacks recipients in the ato array property, and Send sends them all in one email only.
     *    The SendSeparatelyTo method sends one email per recipient, and only one recipient shows in the To field.
     *
     *    @param array $to with email addresses
     *
     * @return bool
     */
    public function SendSeparatelyTo($to = array())
    {
        if (is_array($to) && count($to)) {
            $newArray = array_flip($to) + array_flip($this->ato);
            $this->ato = array_keys($newArray);
        } else {
            //There is no email addresses to process, so lets just leave.
            return false;
        }

        $this->CheckAddresses($this->ato);

        foreach ($this->ato as $to_address) {
            if (strpos($to_address, '<') !== false) {
                preg_match('/^.*<([^@]+\@[a-z0-9\._-]+)>/i', $to_address, $matches);
                if (isset($matches[1])) {
                    $to_address = $matches[1];
                }
            }
            $this->ClearAddresses();
            $this->AddAddress($to_address);
            $this->Send();
        }
        return true;
    }

    /**
     * The server's host name, or its address in brackets.
     */
    public function getHostName()
    {
        // Grab the server address, return a hostname for it.
        if ($host = gethostbyaddr($_SERVER['SERVER_ADDR'])) {
            return $host;
        } else {
            return '[' . $_SERVER['SERVER_ADDR'] . ']';
        }
    }

    /**
     * Queue mail to allow the queue manager to trigger
     * the email transfer.
     */
    private function QueueMail()
    {
        $ec = new w2p_System_EventQueue();
        // The queue stores plain data only; objects (such as an open SMTP
        // connection) aren't restored when the mail is sent.
        $vars = array_filter(get_object_vars($this), function ($value) {
            return !is_object($value);
        });
        return $ec->add(array('w2p_Utilities_Mail', 'SendQueuedMail'), $vars, 'w2p_Utilities_Mail', true);
    }

    /** {@inheritDoc} */
    public function AddAddress($address, $name = '')
    {
        return $this->rememberRecipient('to', parent::AddAddress($address, $name), $address, $name);
    }

    /** {@inheritDoc} */
    public function AddCC($address, $name = '')
    {
        return $this->rememberRecipient('cc', parent::AddCC($address, $name), $address, $name);
    }

    /** {@inheritDoc} */
    public function AddBCC($address, $name = '')
    {
        return $this->rememberRecipient('bcc', parent::AddBCC($address, $name), $address, $name);
    }

    /** {@inheritDoc} */
    public function AddReplyTo($address, $name = '')
    {
        return $this->rememberRecipient('ReplyTo', parent::AddReplyTo($address, $name), $address, $name);
    }

    /** {@inheritDoc} */
    public function ClearAddresses()
    {
        $this->queuedRecipients['to'] = array();
        return parent::ClearAddresses();
    }

    /** {@inheritDoc} */
    public function ClearCCs()
    {
        $this->queuedRecipients['cc'] = array();
        return parent::ClearCCs();
    }

    /** {@inheritDoc} */
    public function ClearBCCs()
    {
        $this->queuedRecipients['bcc'] = array();
        return parent::ClearBCCs();
    }

    /** {@inheritDoc} */
    public function ClearReplyTos()
    {
        $this->queuedRecipients['ReplyTo'] = array();
        return parent::ClearReplyTos();
    }

    /** {@inheritDoc} */
    public function ClearAllRecipients()
    {
        $this->queuedRecipients['to'] = array();
        $this->queuedRecipients['cc'] = array();
        $this->queuedRecipients['bcc'] = array();
        return parent::ClearAllRecipients();
    }

    /**
     * Keeps an address that was added, by kind (to, cc, bcc, ReplyTo); returns
     * $added.
     */
    private function rememberRecipient($kind, $added, $address, $name)
    {
        if ($added) {
            $this->queuedRecipients[$kind][] = array($address, $name);
        }
        return $added;
    }

    /**
     * Dequeue the email and transfer it.  Called from the queue manager.
     */
    public function SendQueuedMail($notUsed, $notUsed2, $notUsed3, $notUsed4, &$args)
    {

        foreach ($args as $key => $value) {
            // Entries queued before 5.1 can hold objects, which come back as
            // __PHP_Incomplete_Class; keep this mailer's own instead.
            if ('queuedRecipients' != $key && !is_object($value)) {
                $this->$key = $value;
            }
        }

        // PHPMailer's own recipient lists are private and were not stored,
        // so add the recipients again.
        $this->ClearAllRecipients();
        $this->ClearReplyTos();
        $recipients = isset($args['queuedRecipients']) ? $args['queuedRecipients'] : array();
        foreach (array('to' => 'AddAddress', 'cc' => 'AddCC', 'bcc' => 'AddBCC', 'ReplyTo' => 'AddReplyTo') as $kind => $method) {
            $list = isset($recipients[$kind]) ? $recipients[$kind] : array();
            foreach ($list as $recipient) {
                $this->$method($recipient[0], $recipient[1]);
            }
        }

        // The stored copy was taken while deferring; send it this time
        // instead of queueing it again.
        $this->defer = false;
        ('smtp' == $this->Mailer) ? $this->IsSMTP() : $this->IsMail();

        return $this->Send();
    }

    /**
     *    Returns the whole e-mail , headers + message
     *
     *    Can be used for displaying the message in plain text or logging it
     *
     *    @return string
     */
    public function Get()
    {
        $mail = $this->CreateHeader();
        $mail .= $this->CreateBody();
        return $mail;
    }

    /**
     *    Check an email address validity
     *
     *    @param string $address : email address to check
     *
     *    @return bool True if the email address is ok
     */
    /**
     * Q-encodes a header value (RFC 2047), as PHPMailer::EncodeQ() does.
     *
     * The bundled PHPMailer 5.1 does this with preg_replace()'s /e modifier,
     * which PHP 7 removed: the call fails and returns '', so a header that
     * is mostly ASCII with a few accented characters (most subjects in
     * Latin-script languages) was sent empty. Same rules, with callbacks.
     *
     * @param string $str      the text to encode
     * @param string $position 'phrase', 'comment' or 'text' (see the RFC)
     *
     * @return string
     */
    public function EncodeQ($str, $position = 'text')
    {
        $hex = function ($matches) {
            return '=' . sprintf('%02X', ord($matches[1]));
        };

        // There should not be any EOL in the string
        $encoded = preg_replace('/[\r\n]*/', '', (string) $str);

        // 'text': every high ascii, control, =, ? and _ character
        $text = '\000-\011\013\014\016-\037\075\077\137\177-\377';
        switch (strtolower($position)) {
            case 'phrase':
                $pattern = '/([^A-Za-z0-9!*+\/ -])/';
                break;
            case 'comment':
                // the 'text' characters plus ( ) and ", in one pass (5.1 ran
                // two, so the = of the first pass's =28 became =3D28)
                $pattern = '/([\(\)"' . $text . '])/';
                break;
            case 'text':
            default:
                $pattern = '/([' . $text . '])/';
                break;
        }
        $encoded = preg_replace_callback($pattern, $hex, $encoded);

        // Replace every spaces to _ (more readable than =20)
        return str_replace(' ', '_', $encoded);
    }

    /**
     * Whether the address (or "Name <address>") is a valid e-mail address.
     *
     * @return bool
     */
    public function ValidEmail($address)
    {
        // A missing address (a contact or setting without one) isn't valid.
        $address = (string) $address;
        if (preg_match('/^(.*)\<(.+)\>$/D', $address, $regs)) {
            $address = $regs[2];
        }
        return (bool) preg_match('/^[^@ ]+@([-a-zA-Z0-9..]+)$/D', $address);
    }

    /**
     * Use CheckAddresses().
     *
     *    @deprecated
     */
    public function CheckAdresses($aad)
    {
        trigger_error("CheckAdresses() has been deprecated in v3.0 and will be removed by v4.0. Please use CheckAddresses() instead.", E_USER_NOTICE);
        return $this->CheckAddresses($aad);
    }

    /**
     *    Check validity of email addresses
     *
     *    @param array $aad -
     *
     *    @return bool False if any address is invalid
     */
    public function CheckAddresses($aad)
    {
        foreach ($aad as $ad) {
            if (!$this->ValidEmail($ad)) {
                return false;
            }
        }
        return true;
    }
}