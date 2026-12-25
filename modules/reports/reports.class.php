<?php
/**
 * @package web2project\modules\misc
 */

class CReport {
    /** @var string */
    protected $reportFilename = '';
    /** @var string */
    protected $tempDir = '';
    /** @var int */
    protected $expiresIn = 30;

    /**
     * A report with a new file name, written to files/temp.
     */
    public function __construct()
    {
        $baseString = time();
        $this->reportFilename = md5($baseString);
        $this->tempDir = w2PgetConfig('root_dir').'/files/temp';
    }

    /**
     * The report's file name.
     */
    public function getFilename()
    {
        return $this->reportFilename;
    }

    /**
     * This cleanup task can be deleted once PDF generation is fully removed.
     *
     * @return void
     */
    public function hook_cron()
    {
        // number of seconds in $this->expiresIn days
        $expires = 60 * 60 * 24 * $this->expiresIn;

        if ($handle = opendir($this->tempDir)) {
            while (false !== ($file = readdir($handle))) {
                if ('.pdf' == substr($file, -4)) {
                    $fullPath = $this->tempDir.'/'.$file;
                    $fileAge = filemtime($fullPath);
                    if ((time() - $fileAge) >= $expires && is_writable($fullPath)) {
                        unlink ($fullPath);
                    }
                }
            }
        }
    }
}