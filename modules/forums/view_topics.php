<?php
/** @var w2p_Core_CAppUI $AppUI */
if (!defined('W2P_BASE_DIR')) {
	die('You should not access this file directly.');
}
// @todo    remove database query

// retrieve any state parameters
if (isset($_GET['orderby'])) {
	$orderdir = $AppUI->getState('ForumVwOrderDir') ? ($AppUI->getState('ForumVwOrderDir') == 'asc' ? 'desc' : 'asc') : 'desc';
	$AppUI->setState('ForumVwOrderBy', w2PgetParam($_GET, 'orderby', null));
	$AppUI->setState('ForumVwOrderDir', $orderdir);
}
$orderby = w2PsafeOrderBy($AppUI->getState('ForumVwOrderBy'), 'latest_reply');
$orderdir = $AppUI->getState('ForumVwOrderDir') ? $AppUI->getState('ForumVwOrderDir') : 'desc';

// Topic filter, as on the forum list: 0 all, 1 watched, 2 active in the last
// 30 days. view.php set it until its empty filter select was removed.
$f = (int) w2PgetParam($_REQUEST, 'f', 0);

$items = __extract_from_forums_view_topics($AppUI, $forum_id, $f, $orderby, $orderdir);

$crumbs = array();
$crumbs['?m=forums'] = 'forums list';

$module = new w2p_System_Module();
$fields = $module->loadSettings('forums', 'view_topics');

if (0 == count($fields)) {
    $fieldList = array('message_name', 'message_author', 'replies', 'latest_reply');
    $fieldNames = array('Topics', 'Author', 'Replies', 'Last Post');

    $module->storeSettings('forums', 'view_topics', $fieldList, $fieldNames);

    $fields = array_combine($fieldList, $fieldNames);
}
?>
<br />
<?php echo $AppUI->getTheme()->styleRenderBoxTop(); ?>
<form name="watcher" action="?m=forums&a=view&forum_id=<?php echo $forum_id; ?>&f=<?php echo $f; ?>" method="post" accept-charset="utf-8">
    <input type="hidden" name="dosql" value="do_watch_forum" />
    <input type="hidden" name="watch" value="topic" />
    <?php

    $listHelper = new w2p_Output_ListTable($AppUI);
    $listHelper->addBefore('watch', 'message_id');

    echo $listHelper->startTable('topics-forums_view');
    echo $listHelper->buildHeader($fields);
    echo $listHelper->buildRows($items);
    echo $listHelper->endTable();

    ?>
    <div class="d-flex justify-content-between gap-2">
        <input type="submit" class="button" value="<?php echo $AppUI->_('update watches'); ?>" />

        <?php if ($canAuthor) { ?>
            <input type="button" class="button" value="<?php echo $AppUI->_('start a new topic'); ?>" onclick="javascript:window.location='./index.php?m=forums&a=view&forum_id=<?php echo $forum_id; ?>&post_message=1';" />
        <?php } ?>
    </div>
</form>