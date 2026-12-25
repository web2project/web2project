<?php

/**
 * @package web2project\modules\core
 */

class CSmartSearch
{
	public $table = null;
	public $table_alias = null;
	public $table_module = null;
	public $table_key = null; // primary key in searched table
	public $table_key2 = null; // primary key in parent table
	public $table_link = null; // first part of link
	public $table_link2 = null; // second part of link
	public $table_title = null;
	public $table_orderby = null;
    public $table_groupby = null;
	public $table_extra = null;
	/** @var array */
	public $search_fields = array();
	/** @var array */
	public $display_fields = array();
	/** @var array */
	public $table_joins = array();
	public $keyword = null;
	public $keywords = null;
	public $search_options = null;

	/**
	 * The checks beyond the module's item permission that the record's own
	 * page applies: a task's access setting (private, participant,
	 * protected), and the project and task of a file or link. Without them
	 * search listed records their pages refuse.
	 *
	 * @param int|string $id
	 *
	 * @return bool
	 */
	protected function canSeeRecord($id)
	{
		switch ($this->table_module) {
			case 'tasks':
				$task = new CTask();

				return $task->canAccessStored((int) $id);
			case 'files':
				$file = new CFile();

				return $file->load((int) $id) && $file->canView();
			case 'links':
				$link = new CLink();

				return $link->load((int) $id) && $link->canView();
		}

		return true;
	}

	/**
	 * The search's results for this module, as HTML; counts them in
	 * $record_count.
	 *
	 * @return string
	 */
	public function fetchResults(&$permissions, &$record_count)
    {
		/** @var w2p_Core_CAppUI $AppUI */
		global $AppUI;
        $outstring = '';

		$q = $this->_buildQuery();
		$results = null;
		if ($q) {
			$results = $q->loadList();
		}
		if ($results) {
			$outstring = '';
			$subrecord_count = 0;
			foreach ($results as $records) {
				// Added this line to strip out the alias that doesn't get loaded into the recordset array
				$_id = str_contains($this->table_key, '.') ? substr($this->table_key, 2) : $this->table_key;
                if ($permissions->checkModuleItem($this->table_module, 'view', $records[$_id])
                    && $this->canSeeRecord($records[$_id])) {
					//Don't count records for which the user does not have permission
					$record_count++;
					$subrecord_count++;
					// --MSy-
					$ii = 0;
					$display_val = '';
					foreach ($this->display_fields as $fld) {
						$ii++;
						if (!($this->search_options['display_all_flds'] == 'on') && ($ii > 2)) {
							break;
						}
						$display_val .= ' ' . $records[preg_replace('/^.*\.([^\.]+)$/', '$1', $fld)];
					}
					//--MSy-
					$tmplink = '';
					if (isset($this->table_link) && isset($this->table_key)) {
						$tmplink = $this->table_link . $records[preg_replace('/^.*\.([^\.]+)$/', '$1', $this->table_key)];
					}
					if (isset($this->table_link2) && isset($this->table_key2)) {
						$tmplink = $this->table_link . $records[preg_replace('/^.*\.([^\.]+)$/', '$1', $this->table_key)] . $this->table_link2 . $records[preg_replace('/^.*\.([^\.]+)$/', '$1', $this->table_key2)];
					}
					//--MSy--
					// highlight() escapes the record's values
					$outstring .= '<tr><td><a href="' . htmlspecialchars($tmplink, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">' . highlight($display_val, $this->keywords) . '</a></td></tr>';
				}
			}
			$outstring = '<tr><th><b>' . $AppUI->_($this->table_title) . ' (' . $subrecord_count . ')' . '</b></th></tr> ' . "\n" . $outstring;
		} else {
			if ($this->search_options['show_empty'] == 'on') {
				$outstring = '<tr><th><b>' . $AppUI->_($this->table_title) . ' (0)' . '</b></th></tr><tr><td>' . $AppUI->_('Empty') . '</td></tr>';
			}
		}
		return $outstring;
	}

	/**
	 * Sets the word to search for.
	 *
	 * @return void
	 */
	public function setKeyword($keyw)
    {
		$this->keyword = $keyw;
	}
	/**
	 * Sets the advanced search options and their keywords.
	 *
	 * @return void
	 */
	public function setAdvanced($search_opts)
    {
		$this->search_options = $search_opts;
		$this->keywords = $search_opts['keywords'];
	}

	/**
	 * The query for the search in this module's table.
	 */
	public function _buildQuery()
    {
		$q = new w2p_Database_Query;

		if ($this->table_alias) {
			$q->addTable($this->table, $this->table_alias);
		} else {
			$q->addTable($this->table);
		}
		$q->addQuery('DISTINCT('.$this->table_key.')');
		if (isset($this->table_key2)) {
			$q->addQuery($this->table_key2);
		}
		//--MSy--
		foreach ($this->table_joins as $join) {
			$q->addJoin($join['table'], $join['alias'], $join['join']);
		}

		foreach ($this->display_fields as $fld) {
			$q->addQuery($fld);
		}

		$q->addOrder($this->table_orderby);

        if ($this->table_groupby) {
            $q->addGroup($this->table_groupby);
        }

		if ($this->table_extra) {
			$q->addWhere($this->table_extra);
		}

        $ignore = w2PgetSysVal('FileIndexIgnoreWords');
        $ignore = explode(',', $ignore['FileIndexIgnoreWords']);
        $this->keywords = array_diff(array_keys($this->keywords), $ignore);

		// Every keyword goes into the SQL as a quoted literal. LIKE wildcards and
		// regular expression metacharacters typed by the user are escaped so they
		// match literally.
		$sql = '';
		foreach ($this->keywords as $keyword) {
			$sql .= '(';

			foreach ($this->search_fields as $field) {
				//OR treatment to each keyword
				// Search for semi-colons, commas or spaces and allow any to be separators
				$or_keywords = preg_split('/[\s,;]+/', $keyword, -1, PREG_SPLIT_NO_EMPTY) ?: array();
				foreach ($or_keywords as $or_keyword) {
					if ($this->search_options['ignore_specchar'] == 'on') {
						$pattern = $q->quote(recode2regexp_utf8(preg_quote($or_keyword)));
						if ($this->search_options['ignore_case'] == 'on') {
							$sql .= ' ' . $field . ' REGEXP ' . $pattern . ' or ';
						} else {
							$sql .= ' ' . $field . ' REGEXP BINARY ' . $pattern . ' or ';
						}
					} else {
						$pattern = $q->quote('%' . addcslashes($or_keyword, '\\%_') . '%');
						if ($this->search_options['ignore_case'] == 'on') {
							$sql .= ' ' . $field . ' LIKE ' . $pattern . ' or ';
						} else {
							$sql .= ' ' . $field . ' LIKE BINARY ' . $pattern . ' or ';
						}
					}
				}
			} // foreach $field
			$sql = substr($sql, 0, -4);

			if ($this->search_options['all_words'] == 'on') {
				$sql .= ') and ';
			} else {
				$sql .= ') or ';
			}

		} // foreach $keyword
		//--MSy--
		$sql = substr($sql, 0, -4);
		if ($sql) {
			$q->addWhere($sql);
			return $q;
		} else {
			return null;
		}
	}
}