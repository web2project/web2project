<?php

/**
 * Builds the search index of uploaded files: the words of a file's text go
 * into files_index, which SmartSearch reads (CFile::hook_search()).
 */
class w2p_FileSystem_Indexer
{
    protected $query = null;

    /**
     * Indexes the words of files for search.
     *
     * @param \w2p_Database_Query $query
     */
    public function __construct(w2p_Database_Query $query)
    {
        $this->query = $query;
    }

    /**
     * Parse file for indexing
     *
     * @todo convert to using the FileSystem methods
     *
     * @param \CFile $file
     */
    public function index(CFile $file) {
        /* Workaround for indexing large files:
        ** Based on the value defined in config data,
        ** files with file_size greater than specified limit
        ** are not indexed for searching.
        ** Negative value :<=> no filesize limit
        */
        $index_max_file_size = w2PgetConfig('index_max_file_size', 0);
        if ($file->file_size > 0 && ($index_max_file_size < 0 || (int) $file->file_size <= $index_max_file_size * 1024)) {
            // get the parser application
            $parser = w2PgetConfig('parser_' . $file->file_type);
            if (!$parser) {
                $parser = w2PgetConfig('parser_default');
            }
            if (!$parser) {
                return false;
            }
            // buffer the file; a file missing from disk indexes no words
            $words = array();
            $filepath = w2p_FileSystem_Local::path($file->file_project, $file->file_real_filename);
            if (false !== $filepath && is_file($filepath)) {
                $x = file_get_contents($filepath);
                if (false === $x) {
                    return false;
                }

                $ignore = w2PgetSysVal('FileIndexIgnoreWords');
                $ignore = $ignore['FileIndexIgnoreWords'];
                $ignore = explode(',', $ignore);

                $x = strtolower($x);
                $x = preg_replace("/[^A-Za-z0-9 ]/", "", $x);
                foreach ($ignore as $ignoreWord) {
                    $x = str_replace(" $ignoreWord ", ' ', $x);
                }
                $x = str_replace('  ', ' ', $x);

                $words = explode(' ', $x);
                foreach ($words as $index => $word)
                {
                    if ('' == trim($word)) {
                        continue;
                    }
                    $q = $this->query;
                    $q->addTable('files_index');
                    $q->addInsert('file_id', $file->file_id);
                    $q->addInsert('word', $word);
                    $q->addInsert('word_placement', $index);
                    $q->exec();
                    $q->clear();
                }
            } else {
                //TODO: if the file doesn't exist.. should we delete the db record?
            }
        }

        $file->file_indexed = 1;
        $file->store();

        return isset($words) ? count($words) : 0;
    }

    /**
     * Removes a file's words from the index.
     */
    public function clear($file_id)
    {
        $q = $this->query;
        $q->setDelete('files_index');
        $q->addQuery('*');
        $q->addWhere('file_id = ' . (int) $file_id);

        return $q->exec();
    }
}