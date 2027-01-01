<?php

/**
 * This class takes an array of items and allows us to paginate over them. This
 *   does not change the order of the elements, it just gets a subset.
 *
 * @package    web2project
 * @subpackage utilities
 */

class w2p_Utilities_Paginator
{
    /** @var array */
    protected $_itemList    = array();
    /** @var int */
    protected $_itemCount   = 0;
    /** @var int */
    protected $_pagesize    = 25;
    /** @var int */
    protected $_currentPage = 1;

    /**
     * Pages through the items, page_size at a time.
     *
     * @param array $items
     */
    public function __construct(array $items)
    {
        $this->_itemList = $items;
        $this->_itemCount = count($this->_itemList);
        $this->_pagesize = w2PgetConfig('page_size', $this->_pagesize);
    }

    /**
     * This method goes to the specified $page and gives you the next $pagesize
     *   items in an array. This keeps the original indexes intact so you can
     *   use the objects' ids safely.
     *
     * @param int $page
     *
     * @return array
     */
    public function getItemsOnPage($page = 1)
    {
        $this->_currentPage = (int) $page;
        $offset = $this->_pagesize * ($this->_currentPage - 1);

        return array_slice($this->_itemList, $offset, $this->_pagesize, true);
    }

    /**
     * This generates page navigation for lists that are sensitive to the
     *   user's language ($AppUI), the module ($m), and the active tab ($tab).
     * The $params are to add extra query parameters. This is especially
     *   necessary when you have pagination within a subview.
     *
     * @param w2p_Core_CAppUI $AppUI
     * @param string              $m
     * @param int                 $tab
     * @param array               $params
     * @param string              $position 'top' or 'bottom' (below the list)
     *
     * @return string
     */
    public function buildNavigation($AppUI, $m, $tab, $params = array(), $position = 'top')
    {
        $m .= count($params) ? '&amp;' . http_build_query($params, '', '&amp;') : '';

        return buildPaginationNav($AppUI, $m, $tab,
                    $this->_itemCount, $this->_pagesize, $this->_currentPage, $position);
    }

    /**
     * The query parameters of the current page that page links must carry so
     *   they stay on the same view (a=view, company_id, orderby and so on).
     *   m, tab and page are left out because buildNavigation() sets them.
     *
     * @param array $query  defaults to $_GET
     *
     * @return array
     */
    public static function currentQueryParams($query = null)
    {
        $query = is_array($query) ? $query : $_GET;

        $params = array();
        foreach ($query as $key => $value) {
            if (!in_array($key, array('m', 'tab', 'page'), true) && is_scalar($value) && '' !== (string) $value) {
                $params[$key] = (string) $value;
            }
        }

        return $params;
    }
}