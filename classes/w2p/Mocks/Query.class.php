<?php

/**
 * @package web2project\mocks
 * @author  D. Keith Casey, Jr. <caseydk@users.sourceforge.net>
 */

class w2p_Mocks_Query extends w2p_Database_Query
{
    /** @var array */
    protected $hash = array();
    protected $result = '';
    /** @var array */
    protected $list = array();
    /** @var array */
    protected $hashlist = array();

    /**
     * Queues a row for the next loadHash().
     *
     * @param array $array
     *
     * @return void
     */
    public function stageHash(array $array)
    {
        $this->hash[] = $array;
    }
    /** {@inheritDoc} */
    public function loadHash()
    {
        return array_shift($this->hash);
    }
    /**
     * Clears the queued rows.
     *
     * @return void
     */
    public function clearHash()
    {
        $this->hash = array();
    }

    /**
     * Sets what loadResult() returns.
     *
     * @return void
     */
    public function stageResult($value)
    {
        $this->result = $value;
    }
    /** {@inheritDoc} */
    public function loadResult()
    {
        return $this->result;
    }

    /**
     * Queues a list for the next loadList().
     *
     * @param array $array
     *
     * @return void
     */
    public function stageList(array $array)
    {
        $this->list[] = $array;
    }
    /** {@inheritDoc} */
    public function loadList($maxrows = -1, $index = -1)
    {
        return $this->list;
    }
    /**
     * Clears the queued lists.
     *
     * @return void
     */
    public function clearList()
    {
        $this->list = array();
    }

    /**
     * Sets an entry of what loadHashList() returns.
     *
     * @return void
     */
    public function stageHashList($index, $value)
    {
        $this->hashlist[$index] = $value;
    }
    /** {@inheritDoc} */
    public function loadHashList($index = null)
    {
        return $this->hashlist;
    }
    /**
     * Clears what loadHashList() returns.
     *
     * @return void
     */
    public function clearHashList()
    {
        $this->hashlist = array();
    }

    /** {@inheritDoc} */
    public function loadObject(&$object, $bindAll = false, $strip = true)
    {
        $hash = $this->loadHash();

        $this->bindHashToObject($hash, $object, null, $strip, $bindAll);
    }

    /** {@inheritDoc} */
    public function bindHashToObject($hash, &$obj, $prefix = null, $notUsed = true, $bindAll = false)
    {
        foreach (get_object_vars($obj) as $k => $notUsed2) {
            if (isset($hash[$k])) {
                if (is_array(w2PHTMLDecode($hash[$k]))) {
                    $obj->$k = w2PHTMLDecode($hash[$k]);
                } else {
                    $obj->$k = w2PHTMLDecode($hash[$k]);
                }
            }
        }
    }


    /** {@inheritDoc} */
    public function &exec($style = ADODB_FETCH_BOTH, $debug = false)
    {
        return $this->result;
    }

    /** {@inheritDoc} */
    public function insertObject($table, &$object, $keyName = null, $verbose = false)
    {
        $object->{$keyName} = 1;
        return true;
    }

    /** {@inheritDoc} */
    public function updateObject($table, &$object, $keyName, $updateNulls = true)
    {
        return true;
    }
}