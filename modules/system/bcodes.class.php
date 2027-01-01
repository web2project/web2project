<?php
/**
 * @package web2project\modules\core
 */

class CSystem_Bcode extends w2p_Core_BaseObject
{

    public $_billingcode_id = null;
    public $billingcode_company = null;
    public $billingcode_id = null;
    public $billingcode_desc = null;
    public $billingcode_name = null;
    public $billingcode_value = null;
    public $billingcode_status = null;
    public $billingcode_category = null;

    /** {@inheritDoc} */
    public function __construct()
    {
        parent::__construct('billingcode', 'billingcode_id', 'system');
    }

    /**
     * This very specifically does not call the parent::delete() because we
     *    don't want to destroy the old data. We just want to deactivate the
     *    billing code.
     *
     * {@inheritDoc}
     */
    public function delete($unused = null)
    {
        $this->clearErrors();
        if (!$this->canDelete()) {
            return $this->fail(self::FAILURE_FORBIDDEN, 'noDeletePermission');
        }

        $q = $this->_getQuery();
        $q->addTable('billingcode');
        $q->addUpdate('billingcode_status', '1');
        $q->addWhere('billingcode_id = ' . (int) $this->billingcode_id);

        $result = $q->exec();
        if (!$result) {
            return $this->failDatabase('delete');
        }
        return $result;
    }

    /** {@inheritDoc} */
    public function canDelete($notUsed = null, $notUsed2 = null, $notUsed3 = null)
    {
        return $this->_perms->checkModuleItem('system', 'delete');
    }

    /** {@inheritDoc} */
    public function canEdit()
    {
        return canEdit('system');
    }

    /** {@inheritDoc} */
    public function canCreate()
    {
        return canAdd('system');
    }

    /** {@inheritDoc} */
    public function store($unused = null)
    {
        // Billing codes have always needed the system edit right, for new
        // codes too; refuse with a message rather than an empty false.
        $this->clearErrors();
        if (!$this->checkStoreRight(true)) {
            return false;
        }

        return parent::store();
    }

    /** {@inheritDoc} */
    public function isValid()
    {
        $q = $this->_getQuery();
        $q->addQuery('billingcode_id');
        $q->addTable('billingcode');
        $q->addWhere('billingcode_name = ' . $q->quote((string) $this->billingcode_name));
        $q->addWhere('billingcode_company = ' . (int) $this->billingcode_company);
        $q->addWhere('billingcode_id <> ' . (int) $this->billingcode_id);

        $found_id = $q->loadResult();

        if ($found_id) {
            $this->fieldError('billingcode_name', 'fieldInUse', 'Billing Code');
        }

        return (count($this->_error)) ? false : true;
    }

    /**
     * Billing codes with their company names, by id: of one company or all,
     * active only by default.
     *
     * @param bool $activeOnly
     */
    public function getBillingCodes($company_id = -1, $activeOnly = true)
    {
        $q = $this->_getQuery();
        $q->addTable('billingcode', 'bc');
        $q->addQuery('bc.*, c.company_name');
        $q->leftJoin('companies', 'c', 'c.company_id = bc.billingcode_company');
        $q->addOrder('company_name, billingcode_name ASC');
        if ($company_id > -1) {
            $q->addWhere('bc.billingcode_company = ' . (int) $company_id);
        }
        if ($activeOnly) {
            $q->addWhere('billingcode_status = 0');
        }

        return $q->loadHashList('billingcode_id');
    }

    /**
     * A task's logged costs in the period: totalCosts, otherCosts and
     * uncountedHours (hours with no billing code).
     *
     * @return array
     */
    public function calculateTaskCost($task_id, $start_date = null, $end_date = null)
    {
        $q = $this->_getQuery();
        $q->addTable('task_log', 'tl');
        $q->addQuery('task_log_hours, billingcode_value, billingcode_category');
        $q->leftJoin('billingcode', 'bc', 'bc.billingcode_id = tl.task_log_costcode');
        $q->addWhere('tl.task_log_task = ' . (int) $task_id);
        if ($start_date && $end_date) {
            $q->addWhere('tl.task_log_date >= ' . $q->quote((string) $start_date));
            $q->addWhere('tl.task_log_date <= ' . $q->quote((string) $end_date));
        }
        $logs = $q->loadList();

        // the reports read totalCosts and otherCosts even when nothing was logged
        $results = array('uncountedHours' => 0, 'totalCosts' => 0, 'otherCosts' => 0);
        foreach ($logs as $tasklog) {
            if (is_null($tasklog['billingcode_value'])) {
                $results['uncountedHours'] += $tasklog['task_log_hours'];
            } else {
                $category = ('' == ($tasklog['billingcode_category'])) ? 'otherCosts' : $tasklog['billingcode_category'];
                if (!isset($results[$category])) {
                    $results[$category] = 0;
                }
                $results[$category] += $tasklog['task_log_hours'] * $tasklog['billingcode_value'];
                $results['totalCosts'] += $tasklog['task_log_hours'] * $tasklog['billingcode_value'];
            }
        }

        return $results;
    }

    /**
     * A project's logged costs in the period: totalCosts, otherCosts and
     * uncountedHours (hours with no billing code).
     *
     * @return array
     */
    public function calculateProjectCost($project_id, $start_date = null, $end_date = null)
    {
        $q = $this->_getQuery();
        $q->addTable('task_log', 'tl');
        $q->addQuery('task_log_hours, billingcode_value, billingcode_category');
        $q->addJoin('tasks', 't', 't.task_id = tl.task_log_task');
        $q->leftJoin('billingcode', 'bc', 'bc.billingcode_id = tl.task_log_costcode');
        $q->addWhere('t.task_project = ' . (int) $project_id);
        if ($start_date && $end_date) {
            $q->addWhere('tl.task_log_date >= ' . $q->quote((string) $start_date));
            $q->addWhere('tl.task_log_date <= ' . $q->quote((string) $end_date));
        }
        $logs = $q->loadList();

        // the reports read totalCosts and otherCosts even when nothing was logged
        $results = array('uncountedHours' => 0, 'totalCosts' => 0, 'otherCosts' => 0);
        foreach ($logs as $tasklog) {
            if (is_null($tasklog['billingcode_value'])) {
                $results['uncountedHours'] += $tasklog['task_log_hours'];
            } else {
                $category = ('' == ($tasklog['billingcode_category'])) ? 'otherCosts' : $tasklog['billingcode_category'];
                if (!isset($results[$category])) {
                    $results[$category] = 0;
                }
                if (!isset($results['totalCosts'])) {
                    $results['totalCosts'] = 0;
                }
                $results[$category] += $tasklog['task_log_hours'] * $tasklog['billingcode_value'];
                $results['totalCosts'] += $tasklog['task_log_hours'] * $tasklog['billingcode_value'];
            }
        }

        return $results;
    }
}