<?php
/**
 * Behaviour probes for w2p_Database_Query: each one uses the class the way
 *   code in web2project (or an add-on) could, and returns what it saw. See
 *   Recorder.php.
 *
 * LICENSE: This source file is subject to Clear BSD License. Please see the
 *   LICENSE file in root of site for further details
 *
 * @package    web2project
 * @subpackage unit_tests
 * @license    Clear BSD
 */

class w2p_QueryBehaviour_Item
{
    public $id = null;
    public $name = null;
    public $qty = null;
    public $price = null;
    public $note = null;
    public $created = null;
    public $_hidden = 'h';
    public $extra = 'x';
}

class w2p_QueryBehaviour_Prefixed
{
    public $item_id = null;
    public $item_name = null;
    public $name = 'unset';
}

$T = w2p_QueryBehaviour_Recorder::TABLE;
$O = w2p_QueryBehaviour_Recorder::OTHER;
$p = array();

/*
 * The object itself.
 */
$p['construct: default state'] = function ($h) {
    return $h->state($h->q());
};
$p['construct: with a prefix'] = function ($h) {
    return $h->state($h->q('pfx_'));
};
$p['construct: with a prefix and the connection'] = function ($h) {
    return $h->state(new w2p_Database_Query('', $GLOBALS['db']));
};
$p['construct: empty prefix'] = function ($h) {
    return $h->state($h->q(''));
};
$p['clear: after building a select'] = function ($h) {
    $q = $h->q();
    $q->addTable('a', 'x');
    $q->addQuery('x.f');
    $q->addWhere('x.f = 1');
    $q->addOrder('x.f');
    $q->addGroup('x.f');
    $q->addHaving('count(*) > 1');
    $q->leftJoin('b', 'y', 'y.id = x.id');
    $q->setLimit(5, 10);
    $q->includeCount();
    $r = $q->clear();
    return array($r, $h->state($q));
};
$p['clear: keeps the prefix'] = function ($h) {
    $q = $h->q('pfx_');
    $q->addTable('a');
    $q->clear();
    $q->addTable('b');
    $q->addQuery('*');
    return $h->sql($q);
};
$p['clearQuery: after building'] = function ($h) {
    $q = $h->q();
    $q->addTable('a');
    $q->addQuery('f');
    $q->addWhere('f = 1');
    $s1 = $q->prepare();
    $r = $q->clearQuery();
    return array($s1, $r, $h->state($q));
};
$p['duplicate: copy is separate'] = function ($h) {
    $q = $h->q();
    $q->addTable('a', 'x');
    $q->addQuery('x.f');
    $q->addWhere('x.f = 1');
    $d = $q->duplicate();
    $d->addWhere('x.g = 2');
    return array(get_class($d), $d === $q, $h->sql($q), $h->sql($d));
};
$p['duplicate: of an empty query'] = function ($h) {
    $q = $h->q();
    $d = $q->duplicate();
    return array(get_class($d), $h->state($d));
};

/*
 * SELECT.
 */
$p['select: table only'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    return $h->sql($q);
};
$p['select: star'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addQuery('*');
    return $h->sql($q);
};
$p['select: alias and fields'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks', 't');
    $q->addQuery('t.task_id');
    $q->addQuery('t.task_name, t.task_owner');
    return $h->sql($q);
};
$p['select: fields as an array'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks', 't');
    $q->addQuery(array('task_id', 'task_name'));
    $q->addQuery('task_owner');
    return $h->sql($q);
};
$p['select: empty field'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addQuery('');
    return $h->sql($q);
};
$p['select: null field'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addQuery(null);
    return $h->sql($q);
};
$p['select: two tables'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks', 't');
    $q->addTable('projects', 'p');
    $q->addQuery('t.task_id, p.project_id');
    $q->addWhere('t.task_project = p.project_id');
    return $h->sql($q);
};
$p['select: same table twice'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks', 'a');
    $q->addTable('tasks', 'b');
    $q->addQuery('a.task_id');
    return $h->sql($q);
};
$p['select: same alias twice'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks', 'a');
    $q->addTable('projects', 'a');
    $q->addQuery('*');
    return $h->sql($q);
};
$p['select: table with empty alias'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks', '');
    $q->addQuery('*');
    return $h->sql($q);
};
$p['select: table name with backticks'] = function ($h) {
    $q = $h->q();
    $q->addTable('`tasks`', 't');
    $q->addQuery('*');
    return $h->sql($q);
};
$p['select: table with a prefix'] = function ($h) {
    $q = $h->q('pfx_');
    $q->addTable('tasks', 't');
    $q->addTable('projects');
    $q->addQuery('*');
    $q->leftJoin('users', 'u', 'u.user_id = t.task_owner');
    $q->addJoin('contacts', '', 'contact_id = user_contact', 'inner');
    return $h->sql($q);
};
$p['select: no table'] = function ($h) {
    $q = $h->q();
    $q->addQuery('1 + 1');
    return $h->sql($q);
};
$p['select: nothing at all'] = function ($h) {
    return $h->sql($h->q());
};
$p['select: where strings'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addQuery('task_id');
    $q->addWhere('task_id = 1');
    $q->addWhere('task_owner = 2 OR task_owner = 3');
    return $h->sql($q);
};
$p['select: where array'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addQuery('task_id');
    $q->addWhere(array('task_id = 1', 'task_owner = 2'));
    $q->addWhere('task_status = 0');
    return $h->sql($q);
};
$p['select: where nested array'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addQuery('task_id');
    $q->addWhere(array('a = 1', array('b = 2', 'c = 3')));
    return $h->sql($q);
};
$p['select: where keyed array'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addQuery('task_id');
    $q->addWhere(array('x' => 'a = 1', 'y' => 'b = 2'));
    return $h->sql($q);
};
$p['select: where empty string'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addQuery('task_id');
    $q->addWhere('');
    return $h->sql($q);
};
$p['select: where empty string then real'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addQuery('task_id');
    $q->addWhere('');
    $q->addWhere('task_id = 1');
    $q->addWhere('   ');
    return $h->sql($q);
};
$p['select: where null'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addQuery('task_id');
    $q->addWhere(null);
    return $h->sql($q);
};
$p['select: where empty array'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addQuery('task_id');
    $q->addWhere(array());
    return $h->sql($q);
};
$p['select: where zero'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addQuery('task_id');
    $q->addWhere(0);
    $q->addWhere('0');
    return $h->sql($q);
};
$p['select: where with newlines'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addQuery("task_id,\n task_name");
    $q->addWhere("task_id = 1\n AND task_owner = 2");
    return $h->sql($q);
};
$p['select: order strings'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addQuery('task_id');
    $q->addOrder('task_name');
    $q->addOrder('task_id DESC');
    return $h->sql($q);
};
$p['select: order with commas'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addQuery('task_id');
    $q->addOrder('task_name, task_id DESC');
    return $h->sql($q);
};
$p['select: order array'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addQuery('task_id');
    $q->addOrder(array('a', 'b DESC'));
    return $h->sql($q);
};
$p['select: order empty and null'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addQuery('task_id');
    $q->addOrder('');
    $q->addOrder(null);
    return $h->sql($q);
};
$p['select: order empty then real'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addQuery('task_id');
    $q->addOrder('');
    $q->addOrder('task_id');
    return $h->sql($q);
};
$p['select: group'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addQuery('task_owner, count(*)');
    $q->addGroup('task_owner');
    $q->addGroup('task_project');
    return $h->sql($q);
};
$p['select: group array and empty'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addQuery('task_owner');
    $q->addGroup(array('a', 'b'));
    $q->addGroup('');
    return $h->sql($q);
};
$p['select: having'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addQuery('task_owner, count(*) AS c');
    $q->addGroup('task_owner');
    $q->addHaving('c > 1');
    $q->addHaving('c < 9');
    return $h->sql($q);
};
$p['select: having array and empty'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addQuery('task_owner');
    $q->addHaving(array('a > 1', 'b > 2'));
    $q->addHaving('');
    return $h->sql($q);
};
$p['select: having without group'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addQuery('task_owner');
    $q->addHaving('task_owner > 1');
    return $h->sql($q);
};
$p['select: every clause'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks', 't');
    $q->addQuery('t.task_owner, count(*) AS c');
    $q->leftJoin('projects', 'p', 'p.project_id = t.task_project');
    $q->addWhere('t.task_status = 0');
    $q->addGroup('t.task_owner');
    $q->addHaving('c > 0');
    $q->addOrder('c DESC');
    $q->setLimit(10, 20);
    return $h->sql($q);
};

/*
 * Joins.
 */
$p['join: left'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks', 't');
    $q->addQuery('*');
    $q->leftJoin('projects', 'p', 'p.project_id = t.task_project');
    return $h->sql($q);
};
$p['join: right'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks', 't');
    $q->addQuery('*');
    $q->rightJoin('projects', 'p', 'p.project_id = t.task_project');
    return $h->sql($q);
};
$p['join: inner'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks', 't');
    $q->addQuery('*');
    $q->innerJoin('projects', 'p', 'p.project_id = t.task_project');
    return $h->sql($q);
};
$p['join: addJoin default and types'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks', 't');
    $q->addQuery('*');
    $q->addJoin('a', 'aa', 'aa.x = t.x');
    $q->addJoin('b', 'bb', 'bb.x = t.x', 'inner');
    $q->addJoin('c', 'cc', 'cc.x = t.x', 'right');
    $q->addJoin('d', 'dd', 'dd.x = t.x', 'LEFT');
    $q->addJoin('e', 'ee', 'ee.x = t.x', 'cross');
    $q->addJoin('f', 'ff', 'ff.x = t.x', 'natural');
    $q->addJoin('g', 'gg', 'gg.x = t.x', '');
    return $h->sql($q);
};
$p['join: empty alias'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks', 't');
    $q->addQuery('*');
    $q->addJoin('projects', '', 'project_id = task_project');
    return $h->sql($q);
};
$p['join: using a field list'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks', 't');
    $q->addQuery('*');
    $q->addJoin('projects', 'p', array('project_id'));
    $q->addJoin('users', 'u', array('a', 'b'), 'inner');
    return $h->sql($q);
};
$p['join: same alias twice'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks', 't');
    $q->addQuery('*');
    $q->leftJoin('projects', 'p', 'p.a = t.a');
    $q->leftJoin('projects', 'p', 'p.b = t.b');
    return $h->sql($q);
};
$p['join: without a table'] = function ($h) {
    $q = $h->q();
    $q->addQuery('*');
    $q->leftJoin('projects', 'p', 'p.a = 1');
    return $h->sql($q);
};
$p['join: with a where'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks', 't');
    $q->addQuery('t.task_id');
    $q->innerJoin('projects', 'p', 'p.project_id = t.task_project');
    $q->leftJoin('users', 'u', 'u.user_id = t.task_owner');
    $q->addWhere('p.project_status = 3');
    $q->addOrder('t.task_id');
    return $h->sql($q);
};

/*
 * LIMIT and paging.
 */
foreach (array(
    'limit 1' => array(1),
    'limit 5 at 10' => array(5, 10),
    'limit 0' => array(0),
    'limit 0 at 0' => array(0, 0),
    'limit string' => array('5'),
    'limit -1' => array(-1),
    'limit 3 at -1' => array(3, -1),
    'limit 3 at 0' => array(3, 0),
    'limit null' => array(null),
    'limit 3 at string' => array(3, '7'),
) as $label => $args) {
    $p['limit: ' . $label] = function ($h) use ($args) {
        $q = $h->q();
        $q->addTable('tasks');
        $q->addQuery('task_id');
        $r = call_user_func_array(array($q, 'setLimit'), $args);
        return array($r, $h->sql($q));
    };
}
$p['limit: set twice'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addQuery('task_id');
    $q->setLimit(5, 10);
    $q->setLimit(2);
    return $h->sql($q);
};
foreach (array(
    'page 0 size 0' => array(0, 0),
    'page 1 size 10' => array(1, 10),
    'page 3 size 10' => array(3, 10),
    'page 0 size 10' => array(0, 10),
    'page 2 size 0' => array(2, 0),
    'defaults' => array(),
    'page string' => array('2', '5'),
) as $label => $args) {
    $p['page: ' . $label] = function ($h) use ($args) {
        $q = $h->q();
        $q->addTable('tasks');
        $q->addQuery('task_id');
        $r = call_user_func_array(array($q, 'setPageLimit'), $args);
        return array($r, $h->sql($q));
    };
}
$p['includeCount: with a limit'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addQuery('task_id');
    $r = $q->includeCount();
    $q->setLimit(5);
    return array($r, $h->sql($q));
};
$p['includeCount: without a limit'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addQuery('task_id');
    $q->includeCount();
    return $h->sql($q);
};
$p['includeCount: on an update'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addUpdate('task_name', 'x');
    $q->includeCount();
    $q->setLimit(1);
    return $h->sql($q);
};

/*
 * INSERT.
 */
$p['insert: one value'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addInsert('task_name', 'abc');
    return $h->sql($q);
};
$p['insert: several values and types'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addInsert('a', 'text');
    $q->addInsert('b', 12);
    $q->addInsert('c', 1.5);
    $q->addInsert('d', null);
    $q->addInsert('e', true);
    $q->addInsert('f', false);
    $q->addInsert('g', '');
    $q->addInsert('h', "O'Brien \"quoted\" back\\slash");
    $q->addInsert('i', '0');
    return $h->sql($q);
};
$p['insert: value omitted'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addInsert('a');
    return $h->sql($q);
};
$p['insert: func'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addInsert('a', 'NOW()', false, true);
    $q->addInsert('b', "'raw'", false, true);
    return $h->sql($q);
};
$p['insert: set with arrays'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addInsert(array('a', 'b'), array('1', 'two'), true);
    return $h->sql($q);
};
$p['insert: set with arrays and func'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addInsert(array('a', 'b'), array('NOW()', 'x'), true, true);
    return $h->sql($q);
};
$p['insert: set with a string'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addInsert('a', 'v', true);
    return $h->sql($q);
};
$p['insert: arrays without set'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addInsert(array('a', 'b'), array('1', '2'));
    return $h->sql($q);
};
$p['insert: same field twice'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addInsert('a', '1');
    $q->addInsert('a', '2');
    return $h->sql($q);
};
$p['insert: with a prefix'] = function ($h) {
    $q = $h->q('pfx_');
    $q->addTable('tasks');
    $q->addInsert('a', '1');
    return $h->sql($q);
};
$p['insert: two tables'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addTable('projects');
    $q->addInsert('a', '1');
    return $h->sql($q);
};
$p['insert: with a where'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addInsert('a', '1');
    $q->addWhere('x = 1');
    return $h->sql($q);
};
$p['insert: table with alias'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks', 't');
    $q->addInsert('a', '1');
    return $h->sql($q);
};
$p['insert: after addQuery'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addQuery('a');
    $q->addInsert('a', '1');
    return $h->sql($q);
};
$p['insert: then addQuery'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addInsert('a', '1');
    $q->addQuery('a');
    return $h->sql($q);
};
$p['insertSelect: basic'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks', 't');
    $q->addQuery('t.task_id, t.task_name');
    $q->addWhere('t.task_id > 3');
    $r = $q->addInsertSelect('tasks_copy');
    return array($r, $h->sql($q));
};
$p['insertSelect: with prefix and order'] = function ($h) {
    $q = $h->q('pfx_');
    $q->addTable('tasks');
    $q->addQuery('*');
    $q->addOrder('task_id');
    $q->addInsertSelect('tasks_copy');
    return $h->sql($q);
};
$p['insertSelect: fields set first'] = function ($h) {
    $q = $h->q();
    $q->addInsertSelect('tasks_copy');
    $q->addTable('tasks');
    $q->addQuery('task_id');
    return $h->sql($q);
};

/*
 * REPLACE.
 */
$p['replace: values'] = function ($h) {
    $q = $h->q();
    $q->addTable('user_tasks');
    $q->addReplace('user_id', 2);
    $q->addReplace('task_id', '5');
    $q->addReplace('perc', null);
    return $h->sql($q);
};
$p['replace: func and set'] = function ($h) {
    $q = $h->q();
    $q->addTable('user_tasks');
    $q->addReplace('a', 'NOW()', false, true);
    $q->addReplace(array('b', 'c'), array('1', '2'), true);
    return $h->sql($q);
};
$p['replace: then insert'] = function ($h) {
    $q = $h->q();
    $q->addTable('user_tasks');
    $q->addReplace('a', 1);
    $q->addInsert('b', 2);
    return $h->sql($q);
};

/*
 * UPDATE.
 */
$p['update: values and where'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addUpdate('task_name', "it's");
    $q->addUpdate('task_owner', 3);
    $q->addUpdate('task_parent', null);
    $q->addUpdate('task_percent', 1.25);
    $q->addUpdate('task_dynamic', false);
    $q->addUpdate('task_milestone', true);
    $q->addWhere('task_id = 1');
    return $h->sql($q);
};
$p['update: value omitted'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addUpdate('task_name');
    return $h->sql($q);
};
$p['update: func'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addUpdate('task_updated', "'2020-01-01'", false, true);
    $q->addUpdate('n', 'n + 1', false, true);
    return $h->sql($q);
};
$p['update: set with arrays'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addUpdate(array('a', 'b'), array('1', 'two'), true);
    $q->addWhere('x = 1');
    return $h->sql($q);
};
$p['update: set with arrays and func'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addUpdate(array('a', 'b'), array('x + 1', 'NOW()'), true, true);
    return $h->sql($q);
};
$p['update: with alias, join, order and limit'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks', 't');
    $q->leftJoin('projects', 'p', 'p.project_id = t.task_project');
    $q->addUpdate('t.task_name', 'x');
    $q->addWhere('p.project_id = 1');
    $q->addOrder('t.task_id');
    $q->setLimit(3);
    return $h->sql($q);
};
$p['update: two tables'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks', 't');
    $q->addTable('projects', 'p');
    $q->addUpdate('t.a', '1');
    $q->addWhere('t.x = p.x');
    return $h->sql($q);
};
$p['update: same field twice'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addUpdate('a', '1');
    $q->addUpdate('a', '2');
    return $h->sql($q);
};
$p['update: with prefix'] = function ($h) {
    $q = $h->q('pfx_');
    $q->addTable('tasks');
    $q->addUpdate('a', '1');
    $q->addWhere('id = 1');
    return $h->sql($q);
};
$p['update: no fields'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addUpdate(array(), array(), true);
    return $h->sql($q);
};

/*
 * DELETE.
 */
$p['delete: where'] = function ($h) {
    $q = $h->q();
    $q->setDelete('tasks');
    $q->addWhere('task_id = 1');
    return $h->sql($q);
};
$p['delete: everything'] = function ($h) {
    $q = $h->q();
    $r = $q->setDelete('tasks');
    return array($r, $h->sql($q));
};
$p['delete: with a prefix, order and limit'] = function ($h) {
    $q = $h->q('pfx_');
    $q->setDelete('tasks');
    $q->addWhere('a = 1');
    $q->addOrder('task_id');
    $q->setLimit(2);
    return $h->sql($q);
};
$p['delete: with addTable too'] = function ($h) {
    $q = $h->q();
    $q->addTable('projects', 'p');
    $q->setDelete('tasks');
    $q->addWhere('a = 1');
    return $h->sql($q);
};
$p['delete: with a join'] = function ($h) {
    $q = $h->q();
    $q->setDelete('tasks');
    $q->leftJoin('projects', 'p', 'p.project_id = task_project');
    $q->addWhere('p.project_id IS NULL');
    return $h->sql($q);
};
$p['delete: twice'] = function ($h) {
    $q = $h->q();
    $q->setDelete('tasks');
    $q->setDelete('projects');
    return $h->sql($q);
};

/*
 * CREATE, DROP and ALTER.
 */
$p['create: table only'] = function ($h) {
    $q = $h->q();
    $r = $q->createTable('t1');
    return array($r, $h->sql($q));
};
$p['create: with a definition'] = function ($h) {
    $q = $h->q();
    $q->createTable('t1', '( id int )');
    return $h->sql($q);
};
$p['create: definition set separately'] = function ($h) {
    $q = $h->q();
    $q->createTable('t1');
    $r = $q->createDefinition('( id int NOT NULL, PRIMARY KEY (id) )');
    return array($r, $h->sql($q));
};
$p['create: if not exists'] = function ($h) {
    $q = $h->q();
    $r = $q->createTableIfNotExists('t1', '( id int )');
    return array($r, $h->sql($q));
};
$p['create: if not exists, definition later'] = function ($h) {
    $q = $h->q();
    $q->createTableIfNotExists('t1');
    $q->createDefinition('( id int )');
    return $h->sql($q);
};
$p['create: with a prefix'] = function ($h) {
    $q = $h->q('pfx_');
    $q->createTable('t1', '( id int )');
    return $h->sql($q);
};
$p['create: database'] = function ($h) {
    $q = $h->q();
    $r = $q->createDatabase('newdb');
    return array($r, $h->sql($q));
};
$p['create: temporary'] = function ($h) {
    $q = $h->q();
    $r = $q->createTemp('t1');
    $q->addTable('tasks');
    $q->addQuery('task_id');
    return array($r, $h->sql($q));
};
$p['create: temporary with a definition'] = function ($h) {
    $q = $h->q();
    $q->createTemp('t1');
    $q->createDefinition('( id int )');
    return $h->sql($q);
};
$p['create: then select'] = function ($h) {
    $q = $h->q();
    $q->createTable('t1');
    $q->addTable('tasks');
    $q->addQuery('task_id');
    $q->addWhere('task_id > 1');
    return $h->sql($q);
};
$p['drop: table'] = function ($h) {
    $q = $h->q();
    $r = $q->dropTable('t1');
    return array($r, $h->sql($q));
};
$p['drop: temporary'] = function ($h) {
    $q = $h->q();
    $r = $q->dropTemp('t1');
    return array($r, $h->sql($q));
};
$p['drop: with a prefix'] = function ($h) {
    $q = $h->q('pfx_');
    $q->dropTable('t1');
    return $h->sql($q);
};
foreach (array(
    'add field' => array(array('addField', 'f1', 'int(11) NOT NULL')),
    'alter field' => array(array('alterField', 'f1', 'varchar(10)')),
    'drop field' => array(array('dropField', 'f1')),
    'add index' => array(array('addIndex', 'idx1', '(f1)')),
    'add primary' => array(array('addPrimary', 'f1')),
    'add primary list' => array(array('addPrimary', 'f1, f2')),
    'drop index' => array(array('dropIndex', 'idx1')),
    'drop primary' => array(array('dropPrimary')),
    'several' => array(
        array('addField', 'f1', 'int'),
        array('addField', 'f2', 'text'),
        array('dropField', 'f3'),
        array('alterField', 'f4', 'int'),
        array('addIndex', 'i1', '(f1)'),
        array('dropIndex', 'i2'),
        array('dropPrimary'),
        array('addPrimary', 'f1'),
    ),
    'nothing' => array(),
) as $label => $ops) {
    $p['alter: ' . $label] = function ($h) use ($ops) {
        $q = $h->q();
        $results = array($q->alterTable('t1'));
        foreach ($ops as $op) {
            $method = array_shift($op);
            $results[] = call_user_func_array(array($q, $method), $op);
        }
        return array($results, $h->sql($q));
    };
}
$p['alter: field ops without alterTable'] = function ($h) {
    $q = $h->q();
    $q->addTable('t1');
    $q->addField('f1', 'int');
    return $h->sql($q);
};
$p['alter: with a prefix'] = function ($h) {
    $q = $h->q('pfx_');
    $q->alterTable('t1');
    $q->addField('f1', 'int');
    return $h->sql($q);
};
$p['alter: addField array'] = function ($h) {
    $q = $h->q();
    $q->alterTable('t1');
    $q->addField(array('a', 'b'), 'int');
    return $h->sql($q);
};
// A definition given as text after alterTable() is one change to ADD, as
//   add-ons' setup classes use it (5.0.1, observed from outside).
foreach (array(
    'string' => 'f1 int',
    'string with COLUMN' => 'COLUMN `f1` int AFTER `f0`',
    'index string' => 'index i1 (a, b)',
    'empty string' => '',
) as $label => $definition) {
    $p['alter: createDefinition ' . $label] = function ($h) use ($definition) {
        $q = $h->q();
        $q->alterTable('t1');
        $q->createDefinition($definition);
        return array($h->sql($q), $h->state($q));
    };
}
$p['alter: createDefinition string with a prefix'] = function ($h) {
    $q = $h->q('pfx_');
    $q->alterTable('t1');
    $q->createDefinition('f1 int');
    return $h->sql($q);
};
$p['alter: createDefinition string then addField'] = function ($h) {
    $q = $h->q();
    $q->alterTable('t1');
    $q->createDefinition('f1 int');
    $q->addField('f2', 'int');
    return $h->sql($q);
};
$p['alter: createDefinition string then dropField'] = function ($h) {
    $q = $h->q();
    $q->alterTable('t1');
    $q->createDefinition('f1 int');
    $q->dropField('f2');
    return $h->sql($q);
};
$p['DDcreateTable'] = function ($h) {
    $q = $h->q();
    $r = $q->DDcreateTable('t1', 'id I NOTNULL PRIMARY, name C(20)', array());
    return array($r, $h->state($q));
};
$p['DDcreateIndex'] = function ($h) {
    $q = $h->q();
    $r = $q->DDcreateIndex('i1', 't1', 'name', array());
    return array($r, $h->state($q));
};

/*
 * The prepare* methods called directly.
 */
$p['prepareSelect: direct'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks', 't');
    $q->addQuery('t.task_id');
    $q->addWhere('t.task_id = 1');
    $q->addOrder('t.task_id');
    $q->setLimit(2, 4);
    return array($q->prepareSelect(), $h->state($q));
};
$p['prepareSelect: on an update'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addUpdate('a', '1');
    $q->addWhere('x = 1');
    return array($q->prepareSelect(), $h->state($q));
};
$p['prepareUpdate: direct'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addUpdate('a', '1');
    $q->addWhere('x = 1');
    return array($q->prepareUpdate(), $h->state($q));
};
$p['prepareUpdate: on a select'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addQuery('a');
    return array($q->prepareUpdate(), $h->state($q));
};
$p['prepareInsert: direct'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addInsert('a', '1');
    return array($q->prepareInsert(), $h->state($q));
};
$p['prepareInsert: on a select'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addQuery('a');
    return array($q->prepareInsert(), $h->state($q));
};
$p['prepareInsertSelect: direct'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addQuery('a');
    $q->addInsertSelect('copy');
    return array($q->prepareInsertSelect(), $h->state($q));
};
$p['prepareReplace: direct'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addReplace('a', '1');
    return array($q->prepareReplace(), $h->state($q));
};
$p['prepareDelete: direct'] = function ($h) {
    $q = $h->q();
    $q->setDelete('tasks');
    $q->addWhere('a = 1');
    return array($q->prepareDelete(), $h->state($q));
};
$p['prepareAlter: direct'] = function ($h) {
    $q = $h->q();
    $q->alterTable('t1');
    $q->addField('a', 'int');
    $q->dropField('b');
    return array($q->prepareAlter(), $h->state($q));
};
$p['prepare: clear'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addQuery('a');
    return $h->sql($q, true);
};
$p['prepare: twice'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addUpdate('a', '1');
    $q->addWhere('x = 1');
    return array($h->sql($q), $h->sql($q));
};
$p['prepare: insert twice'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addInsert('a', '1');
    return array($h->sql($q), $h->sql($q));
};
$p['prepare: unknown type'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addQuery('a');
    $q->type = 'bogus';
    return $h->sql($q);
};
$p['prepare: delete with clear'] = function ($h) {
    $q = $h->q();
    $q->setDelete('tasks');
    $q->addWhere('a = 1');
    return $h->sql($q, true);
};

/*
 * Clause helpers.
 */
foreach (array(
    'string' => 'a = 1',
    'array' => array('a = 1', 'b = 2'),
    'nested' => array('a = 1', array('b = 2')),
    'empty string' => '',
    'empty array' => array(),
    'null' => null,
    'array with empties' => array('', 'a = 1', null),
) as $label => $arg) {
    $p['make_where_clause: ' . $label] = function ($h) use ($arg) {
        return $h->q()->make_where_clause($arg);
    };
    $p['make_order_clause: ' . $label] = function ($h) use ($arg) {
        return $h->q()->make_order_clause($arg);
    };
    $p['make_group_clause: ' . $label] = function ($h) use ($arg) {
        return $h->q()->make_group_clause($arg);
    };
    $p['make_having_clause: ' . $label] = function ($h) use ($arg) {
        return $h->q()->make_having_clause($arg);
    };
}
$p['make_join: from addJoin'] = function ($h) {
    $q = $h->q();
    $q->leftJoin('projects', 'p', 'p.a = t.a');
    $q->innerJoin('users', 'u', array('user_id'));
    $q->addJoin('companies', '', 'company_id = x', 'right');
    return array($q->make_join($q->join), $h->state($q));
};
foreach (array(
    'string' => 'LEFT JOIN x ON 1',
    'empty array' => array(),
    'null' => null,
    'one array' => array(array('table' => 'projects', 'alias' => 'p', 'condition' => 'p.a = 1', 'type' => 'left')),
) as $label => $arg) {
    $p['make_join: ' . $label] = function ($h) use ($arg) {
        return $h->q()->make_join($arg);
    };
}
foreach (array(
    '5, 0' => array(5, 0),
    '5, 10' => array(5, 10),
    '0, 0' => array(0, 0),
    '5, -1' => array(5, -1),
    'null, null' => array(null, null),
    "'5', '2'" => array('5', '2'),
    '-1, 3' => array(-1, 3),
) as $label => $args) {
    $p['make_limit_clause: ' . $label] = function ($h) use ($args) {
        return call_user_func_array(array($h->q(), 'make_limit_clause'), $args);
    };
}

/*
 * Other builders.
 */
$p['concat'] = function ($h) {
    $q = $h->q();
    return array($q->concat(), $q->concat('a'), $q->concat('a', 'b'), $q->concat('a', "' '", 'c'));
};
$p['ifNull'] = function ($h) {
    $q = $h->q();
    return array($q->ifNull('a', 0), $q->ifNull('a.b', "''"), $q->ifNull('x', 'y'));
};
$p['addMap'] = function ($h) {
    $q = $h->q();
    $r = $q->addMap('where', 'a', 'b');
    $r2 = $q->addMap('order_by', 'c', 'd');
    $r3 = $q->addMap('newvar', 'e', 'f');
    $q->addTable('tasks');
    return array($r, $r2, $r3, $h->sql($q));
};
$p['addMap: twice on the same name'] = function ($h) {
    $q = $h->q();
    $q->addMap('where', 'a', 'b');
    $q->addMap('where', 'c', 'b');
    $q->addMap('where', 'e', null);
    return $h->state($q);
};
$p['addClause'] = function ($h) {
    $q = $h->q();
    $r = array(
        $q->addClause('where', 'a = 1'),
        $q->addClause('where', array('b = 2', 'c = 3')),
        $q->addClause('order_by', 'x'),
        $q->addClause('newvar', 'v'),
        $q->addClause('newvar', 'w'),
        $q->addClause('flat', array('p', 'q'), false),
        $q->addClause('flat', 'r', false),
        $q->addClause('nulls', null),
        $q->addClause('empties', ''),
    );
    $q->addTable('tasks');
    return array($r, $h->sql($q));
};
$p['addTable: array name'] = function ($h) {
    $q = $h->q();
    $q->addTable(array('a', 'b'));
    $q->addQuery('*');
    return $h->sql($q);
};
$p['addTable: null and empty'] = function ($h) {
    $q = $h->q();
    $q->addTable(null);
    $q->addTable('');
    $q->addTable('tasks');
    $q->addQuery('*');
    return $h->sql($q);
};
$p['addTable: numeric alias'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks', 0);
    $q->addTable('projects', '1');
    $q->addQuery('*');
    return $h->sql($q);
};
$p['returns of the builders'] = function ($h) {
    $q = $h->q();
    return array(
        $q->addTable('tasks', 't'),
        $q->addQuery('a'),
        $q->addWhere('a = 1'),
        $q->addOrder('a'),
        $q->addGroup('a'),
        $q->addHaving('a > 0'),
        $q->leftJoin('x', 'x', 'x.a = t.a'),
        $q->innerJoin('y', 'y', 'y.a = t.a'),
        $q->rightJoin('z', 'z', 'z.a = t.a'),
        $q->addJoin('w', 'w', 'w.a = t.a'),
        $q->setLimit(1),
        $q->includeCount(),
        $q->setPageLimit(1, 2),
        $q->createDefinition('x'),
    );
};
$p['returns of the write builders'] = function ($h) {
    $q = $h->q();
    $q2 = $h->q();
    $q3 = $h->q();
    return array(
        $q->addInsert('a', '1'),
        $q2->addUpdate('a', '1'),
        $q3->addReplace('a', '1'),
        $h->q()->setDelete('x'),
        $h->q()->addInsertSelect('x'),
    );
};

/*
 * Quoting.
 */
$p['quote'] = function ($h) {
    $q = $h->q();
    return array(
        $q->quote('plain'), $q->quote("it's"), $q->quote('a "b"'), $q->quote('back\\slash'),
        $q->quote(''), $q->quote(null), $q->quote(0), $q->quote(12), $q->quote(1.5), $q->quote(true),
        $q->quote(false), $q->quote("line\nbreak"), $q->quote("nul\0byte"), $q->quote('ünïcödé'),
    );
};
$p['quote: array'] = function ($h) {
    return $h->q()->quote(array('a', "b'"));
};
$p['quote_db'] = function ($h) {
    $q = $h->q();
    return array(
        $q->quote_db('plain'), $q->quote_db('tasks'), $q->quote_db('a`b'), $q->quote_db(''),
        $q->quote_db(null), $q->quote_db('t.col'), $q->quote_db(5),
    );
};
foreach (array('contains', 'starts', 'ends', 'exact', 'other', '') as $match) {
    $p['quoteLike: ' . ($match ?: 'empty match')] = function ($h) use ($match) {
        $q = $h->q();
        $out = array();
        foreach (array('abc', "O'Bri", '50%', 'a_b', 'back\\slash', '', null, 12, '%', '\\%') as $term) {
            $out[] = $q->quoteLike($term, $match);
        }
        return $out;
    };
}
$p['quoteLike: default match'] = function ($h) {
    return $h->q()->quoteLike('abc');
};
$p['quoteLike: array'] = function ($h) {
    return $h->q()->quoteLike(array('a'));
};

/*
 * Database functions.
 */
$p['dbfnNow'] = function ($h) {
    return $h->q()->dbfnNow();
};
$p['dbfnNowWithTZ'] = function ($h) {
    return $h->q()->dbfnNowWithTZ();
};
$p['dbfnNowWithTZ: follows the system time zone'] = function ($h) {
    $q = $h->q();
    $tz = date_default_timezone_get();
    $before = $GLOBALS['w2Pconfig']['system_timezone'] ?? null;
    $GLOBALS['w2Pconfig']['system_timezone'] = 'Pacific/Auckland';
    $a = $q->dbfnNowWithTZ();
    $GLOBALS['w2Pconfig']['system_timezone'] = 'America/Indiana/Indianapolis';
    $b = $q->dbfnNowWithTZ();
    $GLOBALS['w2Pconfig']['system_timezone'] = '';
    $c = $q->dbfnNowWithTZ();
    $GLOBALS['w2Pconfig']['system_timezone'] = $before;
    date_default_timezone_set($tz);
    // The difference between the zones, in hours, is what can be compared.
    $ta = strtotime($a);
    $tb = strtotime($b);
    $tc = strtotime($c);
    $utc = (new DateTime('now', new DateTimeZone('UTC')))->getTimestamp();
    $auck = (new DateTime('now', new DateTimeZone('Pacific/Auckland')))->getOffset();
    $indy = (new DateTime('now', new DateTimeZone('America/Indiana/Indianapolis')))->getOffset();
    return array(
        'format' => (bool) preg_match('/^\d{4}-\d\d-\d\d \d\d:\d\d:\d\d$/', $a),
        'a matches Auckland' => abs($ta - ($utc + $auck)) < 5,
        'b matches Indianapolis' => abs($tb - ($utc + $indy)) < 5,
        'c offset from UTC (hours)' => round(($tc - $utc) / 3600),
        'tz unchanged' => date_default_timezone_get() === $tz,
    );
};
foreach (array(
    'both' => array("'2026-01-10'", "'2026-01-01'"),
    'first only' => array("'2026-01-10'"),
    'none' => array(),
    'fields' => array('a.x', 'b.y'),
    'second only' => array('', "'2026-01-01'"),
) as $label => $args) {
    $p['dbfnDateDiff: ' . $label] = function ($h) use ($args) {
        return call_user_func_array(array($h->q(), 'dbfnDateDiff'), $args);
    };
}
foreach (array(
    'days' => array("'2026-01-10'", 5),
    'negative' => array('t.d', -3, 'MONTH'),
    'default unit and interval' => array('t.d'),
    'empty date' => array('', 2, 'DAY'),
    'string interval' => array('NOW()', '7', 'WEEK'),
    'lower-case unit' => array('t.d', 1, 'day'),
) as $label => $args) {
    $p['dbfnDateAdd: ' . $label] = function ($h) use ($args) {
        return call_user_func_array(array($h->q(), 'dbfnDateAdd'), $args);
    };
}

/*
 * Running queries.
 */
$p['exec: select returns a result set'] = function ($h) use ($T) {
    $q = $h->q();
    $q->addTable($T);
    $q->addQuery('id, name');
    $q->addOrder('id');
    $rs = $q->exec();
    $rows = array();
    while ($rs && !$rs->EOF) {
        $rows[] = $rs->fields;
        $rs->MoveNext();
    }
    return array(($rs), $rows, $h->state($q));
};
foreach (array('num' => ADODB_FETCH_NUM, 'assoc' => ADODB_FETCH_ASSOC, 'both' => ADODB_FETCH_BOTH, 'default' => ADODB_FETCH_DEFAULT, 'QUERY_STYLE_NUM' => QUERY_STYLE_NUM) as $label => $style) {
    $p['exec: fetch style ' . $label] = function ($h) use ($T, $style) {
        $q = $h->q();
        $q->addTable($T);
        $q->addQuery('id, name');
        $q->addWhere('id = 1');
        $q->exec($style);
        return array($q->fetchRow(), $q->fetchRow(), $GLOBALS['ADODB_FETCH_MODE']);
    };
}
$p['exec: debug'] = function ($h) use ($T) {
    $q = $h->q();
    $q->addTable($T);
    $q->addQuery('id');
    $q->addWhere('id = 1');
    $rs = $q->exec(ADODB_FETCH_BOTH, true);
    return array(($rs), $q->fetchRow());
};
$p['exec: update'] = function ($h) use ($T) {
    $q = $h->q();
    $q->addTable($T);
    $q->addUpdate('qty', 9);
    $q->addWhere('id = 2');
    $r = $q->exec();
    return array(($r), $h->rows(), $h->state($q));
};
$p['exec: insert'] = function ($h) use ($T) {
    $q = $h->q();
    $q->addTable($T);
    $q->addInsert('name', 'epsilon');
    $q->addInsert('qty', 5);
    $r = $q->exec();
    return array(($r), $h->rows(), $GLOBALS['db']->Insert_ID());
};
$p['exec: delete'] = function ($h) use ($T) {
    $q = $h->q();
    $q->setDelete($T);
    $q->addWhere('qty = 3');
    $r = $q->exec();
    return array(($r), $h->rows());
};
$p['exec: replace'] = function ($h) use ($T) {
    $q = $h->q();
    $q->addTable($T);
    $q->addReplace('id', 2);
    $q->addReplace('name', 'beta2');
    $r = $q->exec();
    return array(($r), $h->rows());
};
$p['exec: insert select'] = function ($h) use ($T, $O) {
    $q = $h->q();
    $q->addTable($T);
    $q->addQuery('id, name, 1');
    $q->addWhere('id < 3');
    $q->addInsertSelect($O);
    $r = $q->exec();
    return array(($r), $h->rows($O));
};
$p['exec: create, alter and drop'] = function ($h) {
    $out = array();
    $q = $h->q();
    $q->createTable('qb_made', '( id int NOT NULL, PRIMARY KEY (id) )');
    $out[] = ($q->exec());
    $out[] = $h->definition('qb_made');
    $q->clear();
    $q->alterTable('qb_made');
    $q->addField('label', 'varchar(10) NOT NULL DEFAULT \'\'');
    $q->addIndex('lbl', '(label)');
    $out[] = ($q->exec());
    $out[] = $h->definition('qb_made');
    $q->clear();
    $q->alterTable('qb_made');
    $q->alterField('label', 'varchar(20) NULL');
    $out[] = ($q->exec());
    $q->clear();
    $q->alterTable('qb_made');
    $q->dropIndex('lbl');
    $q->dropField('label');
    $out[] = ($q->exec());
    $out[] = $h->definition('qb_made');
    $q->clear();
    $q->alterTable('qb_made');
    $q->dropPrimary();
    $out[] = ($q->exec());
    $q->clear();
    $q->alterTable('qb_made');
    $q->addPrimary('id');
    $out[] = ($q->exec());
    $out[] = $h->definition('qb_made');
    $q->clear();
    $q->createTableIfNotExists('qb_made', '( id int )');
    $out[] = ($q->exec());
    $q->clear();
    $q->dropTable('qb_made');
    $out[] = ($q->exec());
    $out[] = $h->definition('qb_made');
    return $out;
};
$p['exec: temporary table'] = function ($h) use ($T) {
    $q = $h->q();
    $q->createTemp('qb_tmp');
    $q->addTable($T);
    $q->addQuery('id, name');
    $out = array(($q->exec()));
    $q->clear();
    $q->addTable('qb_tmp');
    $q->addQuery('count(*)');
    $out[] = $q->loadResult();
    $q->clear();
    $q->dropTemp('qb_tmp');
    $out[] = ($q->exec());
    return $out;
};
$p['exec: failure'] = function ($h) {
    $q = $h->q();
    $q->addTable('qb_no_such_table');
    $q->addQuery('x');
    $r = $q->exec();
    return array(($r), $h->state($q));
};
$p['exec: failure, then fetchRow'] = function ($h) {
    $q = $h->q();
    $q->addTable('qb_no_such_table');
    $q->addQuery('x');
    $q->exec();
    return $q->fetchRow();
};
$p['exec: syntax error'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addQuery('SELECT SELECT');
    return ($q->exec());
};
$p['exec: direct_query off'] = function ($h) use ($T) {
    $q = $h->q();
    $q->direct_query = false;
    $q->addTable($T);
    $q->addQuery('id');
    $q->addWhere('id = 3');
    $r = $q->exec();
    return array(($r), $q->fetchRow(), $h->state($q));
};
$p['exec: direct_query off, failure'] = function ($h) {
    $q = $h->q();
    $q->direct_query = false;
    $q->addTable('qb_no_such_table');
    $q->addQuery('x');
    return ($q->exec());
};
$p['exec: twice'] = function ($h) use ($T) {
    $q = $h->q();
    $q->addTable($T);
    $q->addQuery('count(*)');
    $q->exec();
    $a = $q->fetchRow();
    $q->exec();
    $b = $q->fetchRow();
    return array($a, $b);
};
$p['exec: nothing built'] = function ($h) {
    $q = $h->q();
    return ($q->exec());
};
$p['exec: with a limit and count'] = function ($h) use ($T) {
    $q = $h->q();
    $q->addTable($T);
    $q->addQuery('id');
    $q->addOrder('id');
    $q->includeCount();
    $q->setLimit(2, 1);
    $rows = $q->loadList();
    return array($rows, $q->foundRows(), $h->state($q));
};
$p['foundRows: without includeCount'] = function ($h) use ($T) {
    $q = $h->q();
    $q->addTable($T);
    $q->addQuery('id');
    $q->setLimit(1);
    $q->loadList();
    return $q->foundRows();
};
$p['foundRows: before running'] = function ($h) {
    return $h->q()->foundRows();
};
$p['fetchRow: before exec'] = function ($h) {
    return $h->q()->fetchRow();
};
$p['fetchRow: through the rows'] = function ($h) use ($T) {
    $q = $h->q();
    $q->addTable($T);
    $q->addQuery('id, name');
    $q->addOrder('id');
    $q->exec(ADODB_FETCH_ASSOC);
    $rows = array();
    for ($i = 0; $i < 6; $i++) {
        $rows[] = $q->fetchRow();
    }
    return $rows;
};

/*
 * Loading results.
 */
$p['loadList: all'] = function ($h) use ($T) {
    $q = $h->q();
    $q->addTable($T);
    $q->addQuery('*');
    $q->addOrder('id');
    return array($q->loadList(), $h->state($q));
};
$p['loadList: maxrows'] = function ($h) use ($T) {
    $q = $h->q();
    $q->addTable($T);
    $q->addQuery('id, name');
    $q->addOrder('id');
    return array($q->loadList(2), $q->loadList(0), $q->loadList(10));
};
$p['loadList: index'] = function ($h) use ($T) {
    $q = $h->q();
    $q->addTable($T);
    $q->addQuery('id, name, qty');
    $q->addOrder('id');
    return array($q->loadList(-1, 'qty'), $q->loadList(-1, 'name'), $q->loadList(2, 'id'), $q->loadList(-1, 'nope'));
};
$p['loadList: empty'] = function ($h) use ($T) {
    $q = $h->q();
    $q->addTable($T);
    $q->addQuery('id');
    $q->addWhere('id > 100');
    return $q->loadList();
};
$p['loadList: failure'] = function ($h) {
    $q = $h->q();
    $q->addTable('qb_no_such_table');
    $q->addQuery('x');
    return $q->loadList();
};
$p['loadList: fetch mode afterwards'] = function ($h) use ($T) {
    $q = $h->q();
    $q->addTable($T);
    $q->addQuery('id');
    $q->setLimit(1);
    $GLOBALS['ADODB_FETCH_MODE'] = ADODB_FETCH_NUM;
    $r = $q->loadList();
    return array($r, $GLOBALS['ADODB_FETCH_MODE']);
};
$p['loadList: types'] = function ($h) use ($T) {
    $q = $h->q();
    $q->addTable($T);
    $q->addQuery('id, qty, price, note, created, qty * 2 AS dbl, NULL AS n');
    $q->addWhere('id IN (1, 3)');
    $q->addOrder('id');
    $rows = $q->loadList();
    $types = array();
    foreach ($rows as $row) {
        $types[] = array_map('gettype', $row);
    }
    return array($rows, $types);
};
$p['loadHashList: two columns'] = function ($h) use ($T) {
    $q = $h->q();
    $q->addTable($T);
    $q->addQuery('id, name');
    $q->addOrder('id');
    return $q->loadHashList();
};
$p['loadHashList: one column'] = function ($h) use ($T) {
    $q = $h->q();
    $q->addTable($T);
    $q->addQuery('name');
    $q->addOrder('id');
    return $q->loadHashList();
};
$p['loadHashList: three columns'] = function ($h) use ($T) {
    $q = $h->q();
    $q->addTable($T);
    $q->addQuery('id, name, qty');
    $q->addOrder('id');
    return $q->loadHashList();
};
$p['loadHashList: index'] = function ($h) use ($T) {
    $q = $h->q();
    $q->addTable($T);
    $q->addQuery('id, name, qty');
    $q->addOrder('id');
    return array($q->loadHashList('qty'), $q->loadHashList('name'), $q->loadHashList('nope'));
};
$p['loadHashList: index with two columns'] = function ($h) use ($T) {
    $q = $h->q();
    $q->addTable($T);
    $q->addQuery('id, name');
    $q->addOrder('id');
    return $q->loadHashList('name');
};
$p['loadHashList: duplicate keys'] = function ($h) use ($T) {
    $q = $h->q();
    $q->addTable($T);
    $q->addQuery('qty, name');
    $q->addOrder('id');
    return $q->loadHashList();
};
$p['loadHashList: null keys'] = function ($h) use ($T) {
    $q = $h->q();
    $q->addTable($T);
    $q->addQuery('price, name');
    $q->addOrder('id');
    return $q->loadHashList();
};
$p['loadHashList: empty'] = function ($h) use ($T) {
    $q = $h->q();
    $q->addTable($T);
    $q->addQuery('id, name');
    $q->addWhere('id > 100');
    return $q->loadHashList();
};
$p['loadHashList: failure'] = function ($h) {
    $q = $h->q();
    $q->addTable('qb_no_such_table');
    $q->addQuery('x, y');
    return $q->loadHashList();
};
$p['loadHash'] = function ($h) use ($T) {
    $q = $h->q();
    $q->addTable($T);
    $q->addQuery('*');
    $q->addOrder('id');
    return array($q->loadHash(), $h->state($q));
};
$p['loadHash: no row'] = function ($h) use ($T) {
    $q = $h->q();
    $q->addTable($T);
    $q->addQuery('*');
    $q->addWhere('id > 100');
    return $q->loadHash();
};
$p['loadHash: failure'] = function ($h) {
    $q = $h->q();
    $q->addTable('qb_no_such_table');
    $q->addQuery('x');
    return $q->loadHash();
};
$p['loadArrayList'] = function ($h) use ($T) {
    $q = $h->q();
    $q->addTable($T);
    $q->addQuery('id, name');
    $q->addOrder('id');
    return $q->loadArrayList();
};
$p['loadColumn'] = function ($h) use ($T) {
    $q = $h->q();
    $q->addTable($T);
    $q->addQuery('name, id');
    $q->addOrder('id');
    return array($q->loadColumn(), $h->state($q));
};
$p['loadColumn: empty and failure'] = function ($h) use ($T) {
    $q = $h->q();
    $q->addTable($T);
    $q->addQuery('name');
    $q->addWhere('id > 100');
    $a = $q->loadColumn();
    $q2 = $h->q();
    $q2->addTable('qb_no_such_table');
    $q2->addQuery('x');
    return array($a, $q2->loadColumn());
};
$p['loadResult'] = function ($h) use ($T) {
    $q = $h->q();
    $q->addTable($T);
    $q->addQuery('name, id');
    $q->addOrder('id');
    return array($q->loadResult(), $h->state($q));
};
$p['loadResult: count and null'] = function ($h) use ($T) {
    $q = $h->q();
    $q->addTable($T);
    $q->addQuery('count(*)');
    $a = $q->loadResult();
    $q->clear();
    $q->addTable($T);
    $q->addQuery('price');
    $q->addWhere('id = 4');
    $b = $q->loadResult();
    return array($a, $b);
};
$p['loadResult: no row and failure'] = function ($h) use ($T) {
    $q = $h->q();
    $q->addTable($T);
    $q->addQuery('name');
    $q->addWhere('id > 100');
    $a = $q->loadResult();
    $q2 = $h->q();
    $q2->addTable('qb_no_such_table');
    $q2->addQuery('x');
    return array($a, $q2->loadResult());
};
$p['loadResult: with fetch mode num'] = function ($h) use ($T) {
    $q = $h->q();
    $q->addTable($T);
    $q->addQuery('name');
    $q->addWhere('id = 3');
    $GLOBALS['ADODB_FETCH_MODE'] = ADODB_FETCH_NUM;
    return $q->loadResult();
};
$p['loadObject: stdClass'] = function ($h) use ($T) {
    $q = $h->q();
    $q->addTable($T);
    $q->addQuery('*');
    $q->addWhere('id = 3');
    $o = new stdClass();
    $r = $q->loadObject($o);
    return array($r, $o);
};
$p['loadObject: class'] = function ($h) use ($T) {
    $q = $h->q();
    $q->addTable($T);
    $q->addQuery('*');
    $q->addWhere('id = 3');
    $o = new w2p_QueryBehaviour_Item();
    $r = $q->loadObject($o);
    return array($r, $o);
};
$p['loadObject: bindAll'] = function ($h) use ($T) {
    $q = $h->q();
    $q->addTable($T);
    $q->addQuery('id, name, qty AS extra, 5 AS unknown_col');
    $q->addWhere('id = 1');
    $o = new w2p_QueryBehaviour_Item();
    $r = $q->loadObject($o, true);
    return array($r, $o);
};
$p['loadObject: no strip'] = function ($h) use ($T) {
    $q = $h->q();
    $q->addTable($T);
    $q->addQuery('*');
    $q->addWhere('id = 3');
    $o = new w2p_QueryBehaviour_Item();
    $r = $q->loadObject($o, true, false);
    return array($r, $o);
};
$p['loadObject: null object'] = function ($h) use ($T) {
    $q = $h->q();
    $q->addTable($T);
    $q->addQuery('*');
    $q->addWhere('id = 2');
    $o = null;
    $r = $q->loadObject($o);
    return array($r, $o);
};
$p['loadObject: no row'] = function ($h) use ($T) {
    $q = $h->q();
    $q->addTable($T);
    $q->addQuery('*');
    $q->addWhere('id > 100');
    $o = new w2p_QueryBehaviour_Item();
    $r = $q->loadObject($o);
    $n = null;
    $r2 = $q->loadObject($n);
    return array($r, $o, $r2, $n);
};
$p['loadObject: failure'] = function ($h) {
    $q = $h->q();
    $q->addTable('qb_no_such_table');
    $q->addQuery('x');
    $o = new w2p_QueryBehaviour_Item();
    return array($q->loadObject($o), $o);
};
$hashes = array(
    'plain' => array('id' => 7, 'name' => 'n', 'qty' => '2', 'unknown' => 'u', '_hidden' => 'over'),
    'slashes' => array('name' => "O\\'Brien", 'note' => 'a\\\\b', 'qty' => 1),
    'nulls' => array('name' => null, 'price' => null),
    'numeric keys' => array(0 => 'a', 1 => 'b', 'name' => 'c'),
    'prefixed' => array('item_id' => 4, 'item_name' => 'pn', 'name' => 'plain', 'other' => 'o'),
);
foreach ($hashes as $label => $hash) {
    foreach (array(
        'defaults' => array(),
        'prefix item_' => array('item_'),
        'notUsed false' => array(null, false),
        'bindAll' => array(null, true, true),
        'bindAll, no strip' => array(null, false, true),
        'prefix and bindAll' => array('item_', true, true),
    ) as $mode => $args) {
        $p['bindHashToObject: ' . $label . ', ' . $mode] = function ($h) use ($hash, $args) {
            $q = $h->q();
            $o = new w2p_QueryBehaviour_Item();
            $o2 = new w2p_QueryBehaviour_Prefixed();
            $s = new stdClass();
            $r = call_user_func_array(array($q, 'bindHashToObject'), array_merge(array($hash, &$o), $args));
            $r2 = call_user_func_array(array($q, 'bindHashToObject'), array_merge(array($hash, &$o2), $args));
            $r3 = call_user_func_array(array($q, 'bindHashToObject'), array_merge(array($hash, &$s), $args));
            return array($r, $o, $r2, $o2, $r3, $s);
        };
    }
}
foreach (array('string hash', 'null hash', 'null object', 'string object') as $case) {
    $p['bindHashToObject: ' . $case . ' (separate process)'] = function ($h) use ($case) {
        $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/subprocess.php') . ' ' .
            escapeshellarg('bindHashToObject: ' . $case) . ' 2>&1';
        exec($cmd, $lines, $status);
        return array('output' => $lines, 'status' => $status);
    };
}
$p['execXML'] = function ($h) use ($T) {
    $q = $h->q();
    $q->addTable($T);
    $q->addQuery('id');
    return $q->execXML();
};

/*
 * Writing arrays and objects.
 */
$p['insertArray'] = function ($h) use ($T) {
    $q = $h->q();
    $hash = array('name' => "it's", 'qty' => 4, 'price' => null, 'note' => '', 'created' => '2026-02-03 04:05:06');
    $r = $q->insertArray($T, $hash);
    return array($r, $hash, $h->rows(), $h->state($q));
};
$p['insertArray: with an id'] = function ($h) use ($T) {
    $q = $h->q();
    $hash = array('id' => 20, 'name' => 'twenty');
    $r = $q->insertArray($T, $hash);
    return array($r, $hash, $h->rows());
};
$p['insertArray: empty, unknown column and failure'] = function ($h) use ($T) {
    $q = $h->q();
    $a = array();
    $b = array('nope' => 1);
    $c = array('id' => 1, 'name' => 'dup');
    return array(
        $q->insertArray($T, $a), $a,
        $q->insertArray($T, $b), $b,
        $q->insertArray($T, $c), $c,
        $h->rows(),
    );
};
$p['insertArray: arrays and objects inside'] = function ($h) use ($T) {
    $q = $h->q();
    $hash = array('name' => 'nested', 'note' => array('x'), 'qty' => 1);
    return array($q->insertArray($T, $hash), $h->rows());
};
$p['updateArray'] = function ($h) use ($T) {
    $q = $h->q();
    $hash = array('id' => 2, 'name' => "b'2", 'qty' => 8, 'price' => null);
    $r = $q->updateArray($T, $hash, 'id');
    return array($r, $hash, $h->rows(), $h->state($q));
};
$p['updateArray: missing key, no match and failure'] = function ($h) use ($T) {
    $q = $h->q();
    $a = array('name' => 'nokey');
    $b = array('id' => 99, 'name' => 'none');
    $c = array('id' => 1, 'nope' => 2);
    $d = array('id' => 1);
    return array(
        $q->updateArray($T, $a, 'id'), $a,
        $q->updateArray($T, $b, 'id'), $b,
        $q->updateArray($T, $c, 'id'), $c,
        $q->updateArray($T, $d, 'id'), $d,
        $h->rows(),
    );
};
$p['insertObject'] = function ($h) use ($T) {
    $q = $h->q();
    $o = new w2p_QueryBehaviour_Item();
    $o->name = 'obj';
    $o->qty = 6;
    $o->note = "n'o";
    unset($o->extra);
    $r = $q->insertObject($T, $o, 'id');
    return array($r, $o, $h->rows(), $h->state($q));
};
$p['insertObject: without a key'] = function ($h) use ($T) {
    $q = $h->q();
    $o = new stdClass();
    $o->name = 'nokey';
    $o->qty = 1;
    $r = $q->insertObject($T, $o);
    return array($r, $o, $h->rows());
};
$p['insertObject: verbose'] = function ($h) use ($T) {
    $q = $h->q();
    $o = new stdClass();
    $o->name = 'verbose';
    $o->qty = 2;
    $r = $q->insertObject($T, $o, 'id', true);
    return array($r, $o);
};
$p['insertObject: key already set'] = function ($h) use ($T) {
    $q = $h->q();
    $o = new stdClass();
    $o->id = 30;
    $o->name = 'thirty';
    $r = $q->insertObject($T, $o, 'id');
    return array($r, $o, $h->rows());
};
$p['insertObject: nulls, empties, arrays and objects'] = function ($h) use ($T) {
    $q = $h->q();
    $o = new stdClass();
    $o->name = 'mixed';
    $o->qty = '';
    $o->price = null;
    $o->note = array('x');
    $o->created = new stdClass();
    $o->_internal = 'skip';
    $r = $q->insertObject($T, $o, 'id');
    return array($r, $o, $h->rows());
};
$p['insertObject: failure'] = function ($h) use ($T) {
    $q = $h->q();
    $o = new stdClass();
    $o->nope = 'x';
    $r = $q->insertObject($T, $o, 'id');
    return array($r, $o, $h->rows());
};
$p['insertObject: only nulls'] = function ($h) use ($T) {
    $q = $h->q();
    $o = new stdClass();
    $o->name = null;
    $r = $q->insertObject($T, $o, 'id');
    return array($r, $o, $h->rows());
};
$p['updateObject'] = function ($h) use ($T) {
    $q = $h->q();
    $o = new w2p_QueryBehaviour_Item();
    $o->id = 3;
    $o->name = 'upd';
    $o->qty = 10;
    $o->price = null;
    $o->note = null;
    unset($o->extra, $o->created);
    $r = $q->updateObject($T, $o, 'id');
    return array($r, $o, $h->rows(), $h->state($q));
};
$p['updateObject: updateNulls false'] = function ($h) use ($T) {
    $q = $h->q();
    $o = new stdClass();
    $o->id = 3;
    $o->name = 'upd2';
    $o->price = null;
    $o->note = '';
    $r = $q->updateObject($T, $o, 'id', false);
    return array($r, $o, $h->rows());
};
$p['updateObject: arrays, objects and underscores'] = function ($h) use ($T) {
    $q = $h->q();
    $o = new stdClass();
    $o->id = 1;
    $o->name = 'u3';
    $o->note = array('x');
    $o->created = new stdClass();
    $o->_private = 'p';
    $r = $q->updateObject($T, $o, 'id');
    return array($r, $o, $h->rows());
};
$p['updateObject: no match, missing key, failure'] = function ($h) use ($T) {
    $q = $h->q();
    $a = new stdClass();
    $a->id = 99;
    $a->name = 'none';
    $b = new stdClass();
    $b->name = 'nokey';
    $c = new stdClass();
    $c->id = 1;
    $c->nope = 'x';
    $d = new stdClass();
    $d->id = 1;
    return array(
        $q->updateObject($T, $a, 'id'),
        $q->updateObject($T, $b, 'id'),
        $q->updateObject($T, $c, 'id'),
        $q->updateObject($T, $d, 'id'),
        $h->rows(),
    );
};

/*
 * Methods that don't exist.
 */
$p['undefined method'] = function ($h) {
    return $h->q()->noSuchMethod('a', 1);
};

/*
 * Sequences the core uses.
 */
$p['sequence: reuse after clear for a different type'] = function ($h) use ($T) {
    $q = $h->q();
    $q->addTable($T);
    $q->addQuery('count(*)');
    $a = $q->loadResult();
    $q->clear();
    $q->addTable($T);
    $q->addUpdate('qty', 1);
    $q->addWhere('id = 1');
    $q->exec();
    $q->clear();
    $q->setDelete($T);
    $q->addWhere('id = 2');
    $q->exec();
    $q->clear();
    $q->addTable($T);
    $q->addInsert('name', 'z');
    $q->exec();
    $q->clear();
    return array($a, $h->rows(), $h->state($q));
};
$p['sequence: reuse without clear'] = function ($h) use ($T) {
    $q = $h->q();
    $q->addTable($T);
    $q->addQuery('id');
    $q->addWhere('id = 1');
    $a = $q->loadResult();
    $q->addWhere('qty = 3');
    $b = $q->loadResult();
    return array($a, $b, $h->state($q));
};
$p['sequence: state after each load'] = function ($h) use ($T) {
    $out = array();
    foreach (array('loadList', 'loadHashList', 'loadHash', 'loadColumn', 'loadResult') as $method) {
        $q = $h->q();
        $q->addTable($T);
        $q->addQuery('id, name');
        $q->addWhere('id < 3');
        $q->$method();
        $out[$method] = $h->state($q);
    }
    return $out;
};
$p['sequence: quoted values round trip'] = function ($h) use ($T) {
    $q = $h->q();
    $values = array("O'Brien", 'back\\slash', "two\nlines", '"dq"', "nul\0x", 'ünï', '%_');
    foreach ($values as $i => $v) {
        $q->clear();
        $q->addTable($T);
        $q->addInsert('id', 50 + $i);
        $q->addInsert('name', $v);
        $q->exec();
    }
    $q->clear();
    $q->addTable($T);
    $q->addQuery('id, name');
    $q->addWhere('id >= 50');
    $q->addOrder('id');
    return $q->loadHashList();
};

/*
 * One call per fresh query, for the calls above that share a query (each
 *   load clears the query it ran).
 */
foreach (array(
    'loadList()' => array('loadList', array()),
    'loadList(2)' => array('loadList', array(2)),
    'loadList(0)' => array('loadList', array(0)),
    'loadList(10)' => array('loadList', array(10)),
    'loadList(1, id)' => array('loadList', array(1, 'id')),
    'loadList(-1, qty)' => array('loadList', array(-1, 'qty')),
    'loadList(-1, name)' => array('loadList', array(-1, 'name')),
    'loadList(-1, nope)' => array('loadList', array(-1, 'nope')),
    'loadList(2, qty)' => array('loadList', array(2, 'qty')),
    'loadList(-5)' => array('loadList', array(-5)),
    'loadList(null, null)' => array('loadList', array(null, null)),
    'loadHashList(qty)' => array('loadHashList', array('qty')),
    'loadHashList(name)' => array('loadHashList', array('name')),
    'loadHashList(nope)' => array('loadHashList', array('nope')),
    'loadHashList(0)' => array('loadHashList', array(0)),
    'loadHashList(1)' => array('loadHashList', array(1)),
    'loadHashList(empty string)' => array('loadHashList', array('')),
    'loadHash()' => array('loadHash', array()),
    'loadColumn()' => array('loadColumn', array()),
    'loadResult()' => array('loadResult', array()),
) as $label => $call) {
    foreach (array('one column' => 'name', 'two columns' => 'id, name', 'three columns' => 'id, name, qty') as $cols => $fields) {
        $p['fresh: ' . $label . ', ' . $cols] = function ($h) use ($T, $call, $fields) {
            $q = $h->q();
            $q->addTable($T);
            $q->addQuery($fields);
            $q->addOrder('id');
            $r = call_user_func_array(array($q, $call[0]), $call[1]);
            return array($r, $h->state($q), $q->fetchRow(), $q->foundRows());
        };
    }
    $p['fresh: ' . $label . ', failure'] = function ($h) use ($call) {
        $q = $h->q();
        $q->addTable('qb_no_such_table');
        $q->addQuery('x, y');
        $r = call_user_func_array(array($q, $call[0]), $call[1]);
        return array($r, $h->state($q));
    };
    $p['fresh: ' . $label . ', no rows'] = function ($h) use ($T, $call) {
        $q = $h->q();
        $q->addTable($T);
        $q->addQuery('id, name');
        $q->addWhere('id > 100');
        $r = call_user_func_array(array($q, $call[0]), $call[1]);
        return array($r, $h->state($q));
    };
    $p['fresh: ' . $label . ', nothing built'] = function ($h) use ($call) {
        $q = $h->q();
        $r = call_user_func_array(array($q, $call[0]), $call[1]);
        return array($r, $h->state($q));
    };
    $p['fresh: ' . $label . ', fetch mode num before'] = function ($h) use ($T, $call) {
        $q = $h->q();
        $q->addTable($T);
        $q->addQuery('id, name');
        $q->addOrder('id');
        $GLOBALS['ADODB_FETCH_MODE'] = ADODB_FETCH_NUM;
        return call_user_func_array(array($q, $call[0]), $call[1]);
    };
    $p['fresh: ' . $label . ', after an exec'] = function ($h) use ($T, $call) {
        $q = $h->q();
        $q->addTable($T);
        $q->addQuery('id, name');
        $q->addOrder('id');
        $q->exec();
        $first = $q->fetchRow();
        $r = call_user_func_array(array($q, $call[0]), $call[1]);
        return array($first, $r, $h->state($q));
    };
    $p['fresh: ' . $label . ', direct_query off'] = function ($h) use ($T, $call) {
        $q = $h->q();
        $q->direct_query = false;
        $q->addTable($T);
        $q->addQuery('id, name');
        $q->addOrder('id');
        $r = call_user_func_array(array($q, $call[0]), $call[1]);
        return array($r, $h->state($q));
    };
}
foreach (array('insertArray', 'updateArray', 'insertObject', 'updateObject') as $method) {
    foreach (array(
        'plain' => array('id' => 2, 'name' => 'p', 'qty' => 5),
        'null value' => array('id' => 2, 'name' => 'n', 'price' => null),
        'empty value' => array('id' => 2, 'name' => '', 'note' => ''),
        'no key' => array('name' => 'k'),
        'no match' => array('id' => 99, 'name' => 'm'),
        'only key' => array('id' => 2),
        'unknown column' => array('id' => 2, 'nope' => 1),
        'quote and slash' => array('id' => 2, 'name' => "a'b\\c"),
        'numbers' => array('id' => '2', 'qty' => 4.0, 'price' => 3.25),
        'bools' => array('id' => 2, 'qty' => true, 'price' => false),
        'array value' => array('id' => 2, 'note' => array('x'), 'name' => 'arr'),
        'underscore' => array('id' => 2, '_x' => 'u', 'name' => 'under'),
    ) as $label => $data) {
        $p['fresh write: ' . $method . ', ' . $label] = function ($h) use ($T, $method, $data) {
            $q = $h->q();
            if ('insertArray' === $method || 'updateArray' === $method) {
                $arg = $data;
                if ('insertArray' === $method) {
                    $r = $q->insertArray($T, $arg);
                } else {
                    $r = $q->updateArray($T, $arg, 'id');
                }
            } else {
                $arg = new stdClass();
                foreach ($data as $k => $v) {
                    $arg->$k = $v;
                }
                if ('insertObject' === $method) {
                    $r = $q->insertObject($T, $arg, 'id');
                } else {
                    $r = $q->updateObject($T, $arg, 'id');
                }
            }
            return array($r, $arg, $h->rows(), $h->state($q), $GLOBALS['db']->Insert_ID());
        };
    }
}
$p['fresh write: updateObject, updateNulls false with nulls'] = function ($h) use ($T) {
    $q = $h->q();
    $o = new stdClass();
    $o->id = 1;
    $o->name = null;
    $o->price = null;
    $o->qty = 0;
    $r = $q->updateObject($T, $o, 'id', false);
    return array($r, $o, $h->rows(), $h->state($q));
};
$p['fresh write: updateObject, updateNulls false only nulls'] = function ($h) use ($T) {
    $q = $h->q();
    $o = new stdClass();
    $o->id = 1;
    $o->name = null;
    $r = $q->updateObject($T, $o, 'id', false);
    return array($r, $o, $h->rows(), $h->state($q));
};
$p['fresh write: insertObject, no key given'] = function ($h) use ($T) {
    $q = $h->q();
    $o = new stdClass();
    $o->name = 'nk';
    $r = $q->insertObject($T, $o);
    return array($r, $o, $h->rows(), $h->state($q));
};
$p['fresh write: insertObject, key is empty string'] = function ($h) use ($T) {
    $q = $h->q();
    $o = new stdClass();
    $o->id = '';
    $o->name = 'es';
    $r = $q->insertObject($T, $o, 'id');
    return array($r, $o, $h->rows());
};
$p['fresh write: insertObject, key is zero'] = function ($h) use ($T) {
    $q = $h->q();
    $o = new stdClass();
    $o->id = 0;
    $o->name = 'zero';
    $r = $q->insertObject($T, $o, 'id');
    return array($r, $o, $h->rows());
};
$p['fresh write: insertObject, private and protected'] = function ($h) use ($T) {
    $q = $h->q();
    $o = new class {
        public $name = 'pp';
        protected $qty = 9;
        private $price = 1;
        public $id = null;
    };
    $r = $q->insertObject($T, $o, 'id');
    return array($r, $o->id, $h->rows());
};
$p['fresh write: insertObject, verbose without key'] = function ($h) use ($T) {
    $q = $h->q();
    $o = new stdClass();
    $o->name = 'vk';
    return array($q->insertObject($T, $o, null, true), $o);
};
$p['fresh write: insertObject, verbose failure'] = function ($h) use ($T) {
    $q = $h->q();
    $o = new stdClass();
    $o->nope = 'vk';
    return array($q->insertObject($T, $o, 'id', true), $o);
};
$p['fresh write: insertObject then reuse'] = function ($h) use ($T) {
    $q = $h->q();
    $o = new stdClass();
    $o->name = 'r1';
    $a = $q->insertObject($T, $o, 'id');
    $s = $h->state($q);
    $q->addTable($T);
    $q->addQuery('count(*)');
    return array($a, $s, $q->loadResult());
};
$p['fresh write: insertArray on a prefixed query'] = function ($h) use ($T) {
    $q = $h->q('qb_');
    $a = array('name' => 'pre');
    return array($q->insertArray('items', $a), $h->rows(), $h->state($q));
};

/*
 * Debug output and settings.
 */
foreach (array(0, 1, 10) as $level) {
    foreach (array(false, true) as $display) {
        $p['debug ' . $level . ($display ? ', displayed' : '')] = function ($h) use ($T, $level, $display) {
            $GLOBALS['w2Pconfig']['debug'] = $level;
            $GLOBALS['w2Pconfig']['display_debug'] = $display;
            $q = $h->q();
            $q->addTable($T);
            $q->addQuery('id');
            $q->addWhere('id = 1');
            $a = $q->loadResult();
            $q2 = $h->q();
            $q2->addTable('qb_no_such_table');
            $q2->addQuery('x');
            $b = $q2->loadList();
            $q3 = $h->q();
            $q3->addTable($T);
            $q3->addQuery('id');
            $c = $q3->exec(ADODB_FETCH_BOTH, true);
            return array($a, $b, $c);
        };
    }
}
foreach (array(
    'select' => array('id, name', 'id < 3'),
    'one row' => array('id', 'id = 4'),
    'no rows' => array('id', 'id > 100'),
) as $label => $parts) {
    $p['exec debug: ' . $label] = function ($h) use ($T, $parts) {
        $q = $h->q();
        $q->addTable($T);
        $q->addQuery($parts[0]);
        $q->addWhere($parts[1]);
        $r = $q->exec(ADODB_FETCH_ASSOC, true);
        return array($r, $q->fetchRow());
    };
}
$p['exec debug: failure'] = function ($h) {
    $q = $h->q();
    $q->addTable('qb_no_such_table');
    $q->addQuery('x');
    return $q->exec(ADODB_FETCH_ASSOC, true);
};
$p['exec debug: update'] = function ($h) use ($T) {
    $q = $h->q();
    $q->addTable($T);
    $q->addUpdate('qty', 1);
    $q->addWhere('id = 1');
    return array($q->exec(ADODB_FETCH_ASSOC, true), $h->rows());
};
$p['performance counters (separate process)'] = function ($h) {
    $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/subprocess.php') . ' ' .
        escapeshellarg('performance') . ' 2>&1';
    exec($cmd, $lines, $status);
    return array('output' => $lines, 'status' => $status);
};
$p['setPageLimit: page from $tpl'] = function ($h) {
    $before = $GLOBALS['tpl'] ?? null;
    $out = array();
    foreach (array(null, 0, 1, 4, '3') as $page) {
        $GLOBALS['tpl'] = (object) array('page' => $page);
        $q = $h->q();
        $q->addTable('tasks');
        $q->addQuery('task_id');
        $q->setPageLimit(0, 10);
        $out[] = $q->prepare();
        $q2 = $h->q();
        $q2->addTable('tasks');
        $q2->addQuery('task_id');
        $q2->setPageLimit(2, 10);
        $out[] = $q2->prepare();
    }
    $GLOBALS['tpl'] = $before;
    return $out;
};
$p['setPageLimit: state'] = function ($h) {
    $before = $GLOBALS['tpl'] ?? null;
    $GLOBALS['tpl'] = (object) array('page' => 2);
    $q = $h->q();
    $q->setPageLimit(3, 7);
    $s = $h->state($q);
    $GLOBALS['tpl'] = $before;
    return array($s, $GLOBALS['tpl'] ?? null);
};
$p['construct: another connection object'] = function ($h) {
    $conn = new stdClass();
    $q = new w2p_Database_Query('', $conn);
    $q2 = new w2p_Database_Query(null, $conn);
    $q3 = new w2p_Database_Query('x_', null);
    return array($q->_db === $conn, $q2->_db === $conn, $q3->_db === $GLOBALS['db'], $h->state($q));
};
$p['construct: prefix from the settings'] = function ($h) {
    $GLOBALS['w2Pconfig']['dbprefix'] = 'cfg_';
    $q = $h->q();
    $q->addTable('tasks');
    $q->addQuery('*');
    $a = $q->prepare();
    $q2 = $h->q(null);
    $q2->addTable('tasks');
    $q2->addQuery('*');
    $b = $q2->prepare();
    $q3 = $h->q('arg_');
    $q3->addTable('tasks');
    $q3->addQuery('*');
    $c = $q3->prepare();
    return array($a, $b, $c);
};
foreach (array('mysql', 'mysqli', 'MySQLi ', 'oci8', 'oracle', 'postgres', 'pgsql', 'sqlite', 'mssql', '') as $dbtype) {
    $p['dbtype ' . $dbtype] = function ($h) use ($dbtype) {
        $GLOBALS['w2Pconfig']['dbtype'] = $dbtype;
        $q = $h->q();
        $out = array(
            $q->dbfnNow(),
            $q->dbfnDateDiff('a', 'b'),
            $q->dbfnDateDiff(),
            $q->dbfnDateAdd('d', 2, 'DAY'),
            $q->dbfnDateAdd('', 2, 'MONTH'),
            $q->quote("x'y"),
            $q->quoteLike('a%b', 'starts'),
            $q->make_limit_clause(5, 10),
            $q->ifNull('a', 'b'),
            $q->concat('a', 'b'),
            $q->quote_db('t'),
        );
        $q->addTable('tasks', 't');
        $q->addQuery('t.task_id');
        $q->addWhere('t.task_id = 1');
        $q->setLimit(5, 10);
        $out[] = $q->prepare();
        return $out;
    };
}
$p['dbfnNowWithTZ: sources'] = function ($h) {
    global $AppUI;
    $tz = date_default_timezone_get();
    $prefs = $AppUI->user_prefs;
    $cfg = $GLOBALS['w2Pconfig']['system_timezone'] ?? null;
    $utc = (new DateTime('now', new DateTimeZone('UTC')))->getTimestamp();
    $offset = function ($s) use ($utc) {
        return (int) round((strtotime($s . ' UTC') - $utc) / 3600);
    };
    $zones = array('UTC', 'Asia/Tokyo', 'America/Los_Angeles');
    $out = array();
    foreach ($zones as $default) {
        date_default_timezone_set($default);
        foreach (array(null, 'Asia/Kolkata', 'Pacific/Auckland', 'bogus/zone') as $pref) {
            if (null === $pref) {
                unset($AppUI->user_prefs['TIMEZONE']);
            } else {
                $AppUI->user_prefs['TIMEZONE'] = $pref;
            }
            foreach (array(null, '', 'Europe/Berlin') as $system) {
                $GLOBALS['w2Pconfig']['system_timezone'] = $system;
                $q = $h->q();
                $out[] = array($default, $pref, $system, $offset($q->dbfnNowWithTZ()), date_default_timezone_get());
            }
        }
    }
    $AppUI->user_prefs = $prefs;
    $GLOBALS['w2Pconfig']['system_timezone'] = $cfg;
    date_default_timezone_set($tz);
    // Offsets that move with daylight saving are compared as they stand today.
    foreach ($out as &$row) {
        foreach (array('Asia/Kolkata' => 0, 'Pacific/Auckland' => 0, 'Europe/Berlin' => 0, 'Asia/Tokyo' => 0, 'America/Los_Angeles' => 0, 'UTC' => 0) as $zone => $unused) {
            $off = (int) round((new DateTime('now', new DateTimeZone($zone)))->getOffset() / 3600);
            if ($row[3] === $off) {
                $row[3] = $zone;
                break;
            }
        }
    }
    return $out;
};
$p['fetchRow: after a write'] = function ($h) use ($T) {
    $q = $h->q();
    $q->addTable($T);
    $q->addUpdate('qty', 1);
    $q->addWhere('id = 1');
    $q->exec();
    return array($q->fetchRow(), $q->foundRows());
};
$p['foundRows: after exec with includeCount'] = function ($h) use ($T) {
    $q = $h->q();
    $q->addTable($T);
    $q->addQuery('id');
    $q->includeCount();
    $q->setLimit(1);
    $q->exec();
    return array($q->fetchRow(), $q->foundRows(), $h->state($q));
};
$p['foundRows: after loadHashList with includeCount'] = function ($h) use ($T) {
    $q = $h->q();
    $q->addTable($T);
    $q->addQuery('id, name');
    $q->includeCount();
    $q->setLimit(2);
    return array($q->loadHashList(), $q->foundRows());
};
$p['foundRows: includeCount without a limit'] = function ($h) use ($T) {
    $q = $h->q();
    $q->addTable($T);
    $q->addQuery('id');
    $q->includeCount();
    return array(count($q->loadList()), $q->foundRows());
};
$p['update: set with a string'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addUpdate('a', 'v', true);
    $q->addUpdate('b', "it's", true);
    return $h->sql($q);
};
$p['update: set with an array field and a string'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addUpdate(array('a', 'b'), 'v', true);
    return $h->sql($q);
};
$p['insert: set with an array field and a string'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addInsert(array('a', 'b'), 'v', true);
    return $h->sql($q);
};
$p['insert: set with more values than fields'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addInsert(array('a'), array('1', '2'), true);
    return $h->sql($q);
};
$p['insert: set with fewer values than fields'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addInsert(array('a', 'b'), array('1'), true);
    return $h->sql($q);
};
$p['insert: numeric strings and floats'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    foreach (array('1', '01', '-3', '1e3', ' 5', '5 ', '0x1A', 2.0, -0.5, 1e20, PHP_INT_MAX, '12345678901234567890') as $i => $v) {
        $q->addInsert('f' . $i, $v);
    }
    return $h->sql($q);
};
$p['update: numeric strings and floats'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    foreach (array('1', '01', '-3', '1e3', ' 5', 2.0, -0.5, 0, '0', '') as $i => $v) {
        $q->addUpdate('f' . $i, $v);
    }
    return $h->sql($q);
};
$p['replace: numeric strings and floats'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    foreach (array('1', '01', 2.0, 0, '', null, true) as $i => $v) {
        $q->addReplace('f' . $i, $v);
    }
    return $h->sql($q);
};
$p['delete: then select parts'] = function ($h) {
    $q = $h->q();
    $q->setDelete('tasks');
    $q->addQuery('x');
    return $h->sql($q);
};
$p['delete: alias table and setDelete with prefix'] = function ($h) {
    $q = $h->q('pfx_');
    $q->setDelete('tasks');
    $q->addTable('tasks', 't');
    return $h->sql($q);
};
$p['select: limit on a join with group'] = function ($h) {
    $q = $h->q();
    $q->addTable('a');
    $q->addQuery('x');
    $q->addGroup('x');
    $q->setLimit(1);
    $q->includeCount();
    return $h->sql($q);
};
$p['select: fields with array and empties'] = function ($h) {
    $q = $h->q();
    $q->addTable('a');
    $q->addQuery(array('x', '', 'y'));
    $q->addQuery('');
    $q->addQuery('z');
    return $h->sql($q);
};
$p['select: alias equals table name'] = function ($h) {
    $q = $h->q('p_');
    $q->addTable('tasks', 'tasks');
    $q->addQuery('*');
    return $h->sql($q);
};
$p['select: table list set directly'] = function ($h) {
    $q = $h->q();
    $q->table_list = 'tasks';
    $q->addQuery('*');
    return $h->sql($q);
};
$p['select: where set directly as a string'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addQuery('*');
    $q->where = 'a = 1';
    $q->order_by = 'b';
    $q->group_by = 'c';
    $q->having = 'd';
    return $h->sql($q);
};
$p['select: query set directly as a string'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->query = 'a, b';
    return $h->sql($q);
};
$p['addQuery: after query set as a string'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->query = 'a';
    $q->addQuery('b');
    return $h->sql($q);
};
$p['addWhere: after where set as a string'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks');
    $q->addQuery('*');
    $q->where = 'a = 1';
    $q->addWhere('b = 2');
    return $h->sql($q);
};
$p['exec: style kept in _old_style'] = function ($h) use ($T) {
    $q = $h->q();
    $q->addTable($T);
    $q->addQuery('id');
    $GLOBALS['ADODB_FETCH_MODE'] = ADODB_FETCH_NUM;
    $q->exec(ADODB_FETCH_ASSOC);
    $a = array($h->state($q), $GLOBALS['ADODB_FETCH_MODE']);
    $q->clear();
    return array($a, $h->state($q), $GLOBALS['ADODB_FETCH_MODE']);
};
$p['clear: after an exec'] = function ($h) use ($T) {
    $q = $h->q();
    $q->addTable($T);
    $q->addQuery('id');
    $GLOBALS['ADODB_FETCH_MODE'] = ADODB_FETCH_NUM;
    $q->exec(ADODB_FETCH_ASSOC);
    $q->clear();
    return array($h->state($q), $GLOBALS['ADODB_FETCH_MODE'], $q->fetchRow());
};
$p['clearQuery: after an exec'] = function ($h) use ($T) {
    $q = $h->q();
    $q->addTable($T);
    $q->addQuery('id');
    $GLOBALS['ADODB_FETCH_MODE'] = ADODB_FETCH_NUM;
    $q->exec(ADODB_FETCH_ASSOC);
    $q->clearQuery();
    return array($h->state($q), $GLOBALS['ADODB_FETCH_MODE'], $q->fetchRow());
};
$p['clear: every kind of state'] = function ($h) {
    $q = $h->q('pfx_');
    $q->addTable('a');
    $q->addInsert('x', 1);
    $q->createTable('t');
    $q->createDefinition('(x int)');
    $q->createTableIfNotExists('u');
    $q->alterTable('v');
    $q->addField('f', 'int');
    $q->includeCount();
    $q->addHaving('h');
    $q->direct_query = false;
    $q->clear();
    return $h->state($q);
};
$p['duplicate: after an exec'] = function ($h) use ($T) {
    $q = $h->q();
    $q->addTable($T);
    $q->addQuery('id');
    $q->addOrder('id');
    $q->exec();
    $d = $q->duplicate();
    return array($h->state($d), $d->fetchRow(), $q->fetchRow());
};
$p['duplicate: prefix and flags'] = function ($h) {
    $q = $h->q('pfx_');
    $q->addTable('a');
    $q->addInsert('x', 1);
    $q->includeCount();
    $q->direct_query = false;
    $d = $q->duplicate();
    return array($h->state($d), $d->prepare());
};
$p['loadObject: on a prefixed key object with bindAll'] = function ($h) use ($T) {
    $q = $h->q();
    $q->addTable($T);
    $q->addQuery('id AS item_id, name AS item_name, qty');
    $q->addWhere('id = 3');
    $o = new w2p_QueryBehaviour_Prefixed();
    return array($q->loadObject($o, true), $o, $h->state($q));
};
$p['loadObject: slashes and strip'] = function ($h) use ($T) {
    $out = array();
    foreach (array(array(false, true), array(false, false), array(true, true), array(true, false)) as $flags) {
        $q = $h->q();
        $q->addTable($T);
        $q->addQuery('*');
        $q->addWhere('id = 3');
        $o = new w2p_QueryBehaviour_Item();
        $out[] = array($q->loadObject($o, $flags[0], $flags[1]), $o);
    }
    return $out;
};
$p['loadObject: two rows'] = function ($h) use ($T) {
    $q = $h->q();
    $q->addTable($T);
    $q->addQuery('*');
    $q->addOrder('id');
    $o = new w2p_QueryBehaviour_Item();
    return array($q->loadObject($o), $o, $q->fetchRow(), $h->state($q));
};
$p['loadObject: null object, no row'] = function ($h) use ($T) {
    $q = $h->q();
    $q->addTable($T);
    $q->addQuery('*');
    $q->addWhere('id > 100');
    $o = null;
    return array($q->loadObject($o), $o);
};
$p['loadObject: object passed as non-null scalar'] = function ($h) use ($T) {
    $q = $h->q();
    $q->addTable($T);
    $q->addQuery('*');
    $q->addWhere('id = 1');
    $o = 0;
    return array($q->loadObject($o), $o);
};
$p['loadHashList: one column with repeated values'] = function ($h) use ($T) {
    $q = $h->q();
    $q->addTable($T);
    $q->addQuery('qty');
    $q->addOrder('id');
    return $q->loadHashList();
};
$p['loadHashList: assoc keys'] = function ($h) use ($T) {
    $q = $h->q();
    $q->addTable($T);
    $q->addQuery('name AS k, id AS v');
    $q->addOrder('id');
    return $q->loadHashList();
};
$p['loadList: duplicate column names'] = function ($h) use ($T, $O) {
    $q = $h->q();
    $q->addTable($T, 'i');
    $q->addQuery('i.id, t.tag_item AS id, i.name');
    $q->innerJoin($O, 't', 't.tag_item = i.id');
    $q->addOrder('t.tag_id');
    return $q->loadList();
};

foreach (array('oci8', 'oracle') as $dbtype) {
    $p['dbtype ' . $dbtype . ': statements'] = function ($h) use ($dbtype) {
        $GLOBALS['w2Pconfig']['dbtype'] = $dbtype;
        $out = array();
        $q = $h->q();
        $q->addTable('tasks');
        $q->addTable('projects', 'p');
        $q->addQuery('*');
        $q->leftJoin('users', 'u', 'u.a = p.a');
        $q->innerJoin('companies', '', 'x = y');
        $q->addWhere('a = 1');
        $q->addGroup('g');
        $q->addHaving('h');
        $q->addOrder('o');
        $out[] = $q->prepare();
        $q = $h->q('pfx_');
        $q->addTable('tasks', 't');
        $q->addQuery('t.x');
        $q->includeCount();
        $out[] = $q->prepare();
        $q = $h->q();
        $q->addTable('tasks');
        $q->addUpdate('a', 1);
        $q->addWhere('b = 2');
        $out[] = $q->prepare();
        $q = $h->q();
        $q->addTable('tasks');
        $q->addInsert('a', 'x');
        $out[] = $q->prepare();
        $q = $h->q();
        $q->setDelete('tasks');
        $q->addWhere('a = 1');
        $out[] = $q->prepare();
        $q = $h->q();
        $q->addQuery('1');
        $out[] = $q->prepare();
        $q = $h->q();
        $q->addTable('tasks');
        $q->addQuery('x');
        $q->addInsertSelect('copy');
        $out[] = $q->prepare();
        $q = $h->q();
        $q->createTemp('tmp');
        $q->addTable('tasks');
        $q->addQuery('x');
        $out[] = $q->prepare();
        return $out;
    };
}

class w2p_QueryBehaviour_Mixed
{
    public $a = 'A';
    public $b = 'B';
    public $p_a = 'PA';
    public $p_b = 'PB';
    public $p_p_a = 'PPA';
    protected $c = 'C';
}
foreach (array(
    'plain keys' => array('a' => 1, 'b' => 2),
    'prefixed keys' => array('p_a' => 1, 'p_b' => 2),
    'both' => array('a' => 1, 'p_a' => 2, 'p_b' => 3, 'b' => 4),
    'double prefix' => array('p_p_a' => 9, 'p_a' => 8),
    'protected' => array('c' => 'set', 'p_c' => 'pset'),
    'types' => array('a' => 7, 'b' => 1.5, 'p_a' => true, 'p_b' => false),
    'array and object' => array('a' => array(1), 'b' => (object) array('x' => 1)),
    'nulls' => array('a' => null, 'p_a' => null, 'b' => ''),
) as $label => $hash) {
    foreach (array(null, '', 'p_', 'x_') as $prefix) {
        foreach (array(array(true, false), array(false, false), array(true, true), array(false, true)) as $flags) {
            $name = 'bind detail: ' . $label . ', prefix ' . var_export($prefix, true) . ', strip ' . var_export($flags[0], true) . ', bindAll ' . var_export($flags[1], true);
            $p[$name] = function ($h) use ($hash, $prefix, $flags) {
                $o = new w2p_QueryBehaviour_Mixed();
                $r = $h->q()->bindHashToObject($hash, $o, $prefix, $flags[0], $flags[1]);
                $all = (function () { return get_object_vars($this); })->call($o);
                return array($r, $all);
            };
        }
    }
}
$p['prepareInsertSelect: with values'] = function ($h) {
    $q = $h->q();
    $q->addTable('tasks', 't');
    $q->addQuery('t.a, t.b');
    $q->addInsert('a', '1');
    $q->addInsert('b', 2);
    $q->addInsertSelect('copy');
    return array($q->prepareInsertSelect(), $q->prepare(), $h->state($q));
};
$p['prepareInsertSelect: with values, no table'] = function ($h) {
    $q = $h->q();
    $q->addInsert('a', '1');
    $q->addInsertSelect('copy');
    return array($q->prepareInsertSelect(), $h->state($q));
};
$p['prepareInsertSelect: insert type'] = function ($h) {
    $q = $h->q('pfx_');
    $q->addTable('tasks');
    $q->addQuery('x');
    $q->addInsert('a', 'v');
    return array($q->prepareInsertSelect(), $h->state($q));
};
$p['performance counters, direct_query off (separate process)'] = function ($h) {
    $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/subprocess.php') . ' ' .
        escapeshellarg('performance indirect') . ' 2>&1';
    exec($cmd, $lines, $status);
    return array('output' => $lines, 'status' => $status);
};
$p['create: temporary, nothing else'] = function ($h) {
    $q = $h->q();
    $q->createTemp('t1');
    return $h->sql($q);
};
$p['create: states'] = function ($h) {
    $out = array();
    foreach (array('createTable', 'createTableIfNotExists', 'createTemp', 'dropTable', 'dropTemp', 'alterTable', 'createDatabase') as $method) {
        $q = $h->q();
        try {
            $q->$method('t1');
        } catch (Throwable $e) {
            $out[$method] = get_class($e);
            continue;
        }
        $out[$method] = $h->state($q);
    }
    return $out;
};
$p['alter: states'] = function ($h) {
    $q = $h->q();
    $q->alterTable('t1');
    $q->addField('f1', 'int');
    $q->dropField('f2');
    $q->addIndex('i', '(f1)');
    $q->dropPrimary();
    return $h->state($q);
};
$p['alter: field ops without alterTable, state'] = function ($h) {
    $q = $h->q();
    $q->addTable('t1');
    $q->addField('f1', 'int');
    $q->alterField('f2', 'int');
    return $h->state($q);
};
$p['create: definition then drop'] = function ($h) {
    $q = $h->q();
    $q->createDefinition('( x )');
    $q->dropTable('t1');
    return $h->sql($q);
};
$p['create: table then alter'] = function ($h) {
    $q = $h->q();
    $q->createTable('t1', '( x )');
    $q->alterTable('t2');
    $q->addField('f', 'int');
    return $h->sql($q);
};
$p['join: states'] = function ($h) {
    $q = $h->q();
    $q->addJoin('projects', '', 'a = b');
    $q->addJoin('users', null, 'c = d', 'INNER');
    $q->leftJoin('x', 'xx', array('k'));
    return $h->state($q);
};
$p['addWhere: states'] = function ($h) {
    $out = array();
    foreach (array(null, '', array(), array('a'), array('k' => 'a'), 0, false, true, array(array('n'))) as $v) {
        $q = $h->q();
        $q->addWhere($v);
        $q->addOrder($v);
        $q->addGroup($v);
        $q->addHaving($v);
        $q->addQuery($v);
        $out[] = $h->state($q);
    }
    return $out;
};
$p['loadObject: object afterwards, every case'] = function ($h) use ($T) {
    $out = array();
    foreach (array('id = 1' => 'qb_items', 'id > 100' => 'qb_items', 'x' => 'qb_no_such_table') as $where => $table) {
        foreach (array('object', 'null', 'stdClass') as $kind) {
            $q = $h->q();
            $q->addTable($table);
            $q->addQuery('*');
            $q->addWhere($where);
            $o = ('object' === $kind) ? new w2p_QueryBehaviour_Item() : (('null' === $kind) ? null : new stdClass());
            $r = $q->loadObject($o);
            $out[] = array($where, $kind, $r, $o, $h->state($q), $GLOBALS['ADODB_FETCH_MODE']);
        }
    }
    return $out;
};
$p['fetch mode after each call'] = function ($h) use ($T) {
    $out = array();
    foreach (array('exec', 'loadList', 'loadHashList', 'loadHash', 'loadColumn', 'loadResult', 'loadObject') as $method) {
        foreach (array('ok' => $T, 'fail' => 'qb_no_such_table', 'empty' => null) as $case => $table) {
            $GLOBALS['ADODB_FETCH_MODE'] = ADODB_FETCH_NUM;
            $q = $h->q();
            if ($table) {
                $q->addTable($table);
                $q->addQuery('id, name');
            }
            if ('loadObject' === $method) {
                $o = new stdClass();
                $q->loadObject($o);
            } else {
                $q->$method();
            }
            $out[] = array($method, $case, $GLOBALS['ADODB_FETCH_MODE'], $h->state($q));
        }
    }
    return $out;
};

foreach (array('insertArray', 'updateArray', 'insertObject', 'updateObject') as $method) {
    foreach (array(
        'zeros' => array('id' => 2, 'qty' => 0, 'name' => '0', 'price' => 0.0),
        'empty int' => array('id' => 2, 'qty' => '', 'name' => 'ei'),
        'empty date' => array('id' => 2, 'created' => '', 'name' => 'ed'),
        'empty decimal' => array('id' => 2, 'price' => '', 'name' => 'ep'),
        'html' => array('id' => 2, 'name' => '&amp;<b>'),
    ) as $label => $data) {
        $p['fresh write: ' . $method . ', ' . $label] = function ($h) use ($T, $method, $data) {
            $q = $h->q();
            if ('insertArray' === $method || 'updateArray' === $method) {
                $arg = $data;
                if ('insertArray' === $method) {
                    unset($arg['id']);
                    $r = $q->insertArray($T, $arg);
                } else {
                    $r = $q->updateArray($T, $arg, 'id');
                }
            } else {
                $arg = new stdClass();
                foreach ($data as $k => $v) {
                    if ('insertObject' === $method && 'id' === $k) {
                        continue;
                    }
                    $arg->$k = $v;
                }
                if ('insertObject' === $method) {
                    $r = $q->insertObject($T, $arg, 'id');
                } else {
                    $r = $q->updateObject($T, $arg, 'id');
                }
            }
            return array($r, $arg, $h->rows(), $h->state($q), $GLOBALS['db']->Insert_ID());
        };
    }
}
$p['select: table list set directly, with a prefix'] = function ($h) {
    $q = $h->q('pfx_');
    $q->table_list = 'tasks';
    $q->addQuery('*');
    return array($h->sql($q), $q->prepareUpdate(), $q->prepareDelete());
};
$p['insert: table list set directly'] = function ($h) {
    $q = $h->q('pfx_');
    $q->table_list = 'tasks';
    $q->addInsert('a', 1);
    return $h->sql($q);
};
$p['subclass: messages and class names'] = function ($h) {
    $q = new w2p_Mocks_Query();
    $q->addField('a', 'b');
    $q->addTable('qb_no_such_table');
    $q->addQuery('x');
    $r = $q->loadList();
    $d = $q->duplicate();
    return array($r, get_class($d));
};

return $p;
