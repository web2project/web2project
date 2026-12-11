<?php
/** @var w2p_Core_CAppUI $AppUI */
if (!defined('W2P_BASE_DIR')) {
	die('You should not access this file directly.');
}
// @todo    convert to template
// @todo    remove database query

$sort = ('desc' === strtolower((string) w2PgetParam($_REQUEST, 'sort', 'asc'))) ? 'desc' : 'asc';
$viewtype = w2PgetParam($_REQUEST, 'viewtype', 'normal');
$hideEmail = w2PgetConfig('hide_email_addresses', false);

// Shown inside view.php, which checks the forum; refuse a direct request.
$forum_id = isset($forum_id) ? (int) $forum_id : 0;
$forum = new CForum();
if (!$forum_id || !count($forum->filterViewable($AppUI->user_id, array($forum_id)))) {
	$AppUI->redirect(ACCESS_DENIED);
}
$messages = $forum->getMessages(null, $forum_id, $message_id, $sort);
$htmlHelper = new w2p_Output_HTMLHelper($AppUI);
?>
<script language="javascript" type="text/javascript">
<?php if ($viewtype != 'normal') { ?>
	function toggle(id) {
        <?php if ($viewtype == 'single') { ?>
		var elems = document.getElementsByTagName('div');
		for (var i=0, i_cmp=elems.length; i<i_cmp; i++)
			if (elems[i].className == 'message') {
				elems[i].style.display = 'none';
			}
			document.getElementById(id).style.display = 'block';

        <?php } elseif ($viewtype == 'short') { ?>
			vista = (document.getElementById(id).style.display == 'none') ? 'block' : 'none';
			document.getElementById(id).style.display = vista;
        <?php } ?>
	}
<?php
}
// security improvement:
// some javascript functions may not appear on client side in case of user not having write permissions
// else users would be able to arbitrarily run 'bad' functions
if ($canAuthor || $canEdit) {
?>
function delIt(id) {
	var form = document.messageForm;
	if (confirm( '<?php echo $AppUI->_('forumsDelete'); ?>' )) {
		form.del.value = 1;
		form.message_id.value = id;
		form.submit();
	}
}
<?php } ?>
</script>
<?php
$thispage = '?m=' . $m . '&a=view&forum_id=' . $forum_id . '&message_id=' . $message_id . '&sort=' . $sort;

?>
<br />
<?php
echo $AppUI->getTheme()->styleRenderBoxTop();
?>
<form name="messageForm" method="post" action="?m=forums&forum_id=<?php echo $forum_id; ?>" accept-charset="utf-8">
	<input type="hidden" name="dosql" value="do_post_aed" />
	<input type="hidden" name="del" value="0" />
	<input type="hidden" name="message_id" value="0" />
</form>

<div class="std view forums-message">
    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
        <form action="<?php echo $thispage; ?>" method="post" accept-charset="utf-8" class="me-auto">
            <?php // Applied with the button: the arrow keys move between radios and click them (WCAG 3.2.2). ?>
            <fieldset class="d-flex flex-wrap align-items-center gap-2 m-0 p-0 border-0">
                <legend class="float-start w-auto fs-6 m-0"><?php echo $AppUI->_('View') ?>:</legend>
                <label style="flex: none;"><input type="radio" name="viewtype" value="normal" <?php echo ($viewtype == 'normal') ? 'checked' : ''; ?> /> <?php echo $AppUI->_('Normal') ?></label>
                <label style="flex: none;"><input type="radio" name="viewtype" value="short" <?php echo ($viewtype == 'short') ? 'checked' : ''; ?> /> <?php echo $AppUI->_('Collapsed') ?></label>
                <label style="flex: none;"><input type="radio" name="viewtype" value="single" <?php echo ($viewtype == 'single') ? 'checked' : ''; ?> /> <?php echo $AppUI->_('Single Message at a time') ?></label>
                <input type="submit" class="button btn btn-sm btn-outline-secondary" value="<?php echo $AppUI->_('Apply'); ?>" />
            </fieldset>
        </form>
        <div class="d-flex flex-wrap gap-1">
            <input type="button" class="button" value="<?php echo $AppUI->_('Sort By Date') . ' (' . $AppUI->_($sort) . ')'; ?>" onclick="javascript:window.location='./index.php?m=forums&a=view&forum_id=<?php echo $forum_id; ?>&message_id=<?php echo $message_id; ?>&sort=<?php echo $sort; ?>'" />
            <?php if ($canAuthor) { ?>
                <input type="button" class="button" value="<?php echo $AppUI->_('Post Reply'); ?>" onclick="javascript:window.location='./index.php?m=forums&a=view&forum_id=<?php echo $forum_id; ?>&message_parent=<?php echo $message_id; ?>&post_message=1';" />
                <input type="button" class="button" value="<?php echo $AppUI->_('New Topic'); ?>" onclick="javascript:window.location='./index.php?m=forums&a=view&forum_id=<?php echo $forum_id; ?>&message_id=0&post_message=1';" />
            <?php } ?>
        </div>
    </div>

    <?php // Column headings for the Normal view's two columns; the other views are one line per message. ?>
    <?php if ($viewtype == 'normal') { ?>
    <div class="row g-0 border-bottom bg-body-tertiary fw-semibold px-2 py-1 d-none d-md-flex">
        <div class="col-md-3"><?php echo $AppUI->_('Author'); ?>:</div>
        <div class="col-md-9"><?php echo $AppUI->_('Message'); ?>:</div>
    </div>
    <?php } ?>

<?php
$x = false;

$date = new w2p_Utilities_Date();
$df = $AppUI->getPref('SHDATEFORMAT');
$tf = $AppUI->getPref('TIMEFORMAT');

if ($viewtype == 'single') {
	$s = '';
	$side = '';
	$first = true;
}

$new_messages = array();

$bbparser = new HTML_BBCodeParser();

foreach ($messages as $row) {
	// Find the parent message - the topic.
	if ($row['message_id'] == $message_id) {
		$topic = $row['message_title'];
    }

    $editor = __extract_from_forums_view_messages($row);

	$date = intval($row['message_datetime']) ? new w2p_Utilities_Date($row['message_datetime']) : null;
	if ($viewtype != 'single') {
		$s = '';
	}
	$style = $x ? 'background-color:#eeeeee' : '';

    
	//!!! Different table building for the three different views
	// To be cleaned up, and reuse common code at later stage.
    switch ($viewtype) {
        case 'normal':
            list($s, $new_messages) = __extract_from_view_messages4($s, $style, $row, $hideEmail, $editor, $AppUI, $new_messages, $bbparser, $m, $df, $tf, $canEdit, $canAdminEdit, $canDelete);
            break;
        case 'short':
            $s = __extract_from_view_messages1($s, $style, $row, $editor, $AppUI, $bbparser);
            break;
        case 'single':
            list($s, $side) = __extract_from_view_messages3($s, $style, $AppUI, $row, $df, $tf, $editor, $side, $bbparser, $first, $messages);
            break;
    }
    $first = false;

    if ($viewtype != 'single') {
		echo $s;
	}
	$x = !$x;

}
if ($viewtype == 'single') {
	echo '<div class="row g-2"><div class="col-md-5">' . $s . '</div><div class="col-md-7">' . $side . '</div></div>';
}
?>

    <div class="d-flex flex-wrap justify-content-end gap-1 mt-2">
            <input type="button" class="button" value="<?php echo $AppUI->_('Sort By Date') . ' (' . $AppUI->_($sort) . ')'; ?>" onclick="javascript:window.location='./index.php?m=forums&a=view&forum_id=<?php echo $forum_id; ?>&message_id=<?php echo $message_id; ?>&sort=<?php echo $sort; ?>'" />
            <?php if ($canAuthor) { ?>
                <input type="button" class="button" value="<?php echo $AppUI->_('Post Reply'); ?>" onclick="javascript:window.location='./index.php?m=forums&a=view&forum_id=<?php echo $forum_id; ?>&message_parent=<?php echo $message_id; ?>&post_message=1';" />
                <input type="button" class="button" value="<?php echo $AppUI->_('New Topic'); ?>" onclick="javascript:window.location='./index.php?m=forums&a=view&forum_id=<?php echo $forum_id; ?>&message_id=0&post_message=1';" />
            <?php } ?>
    </div>
</div>
<?php

foreach ($new_messages as $msg_id) {
    __extract_from_forums_view_messages2($AppUI, $forum_id, $msg_id, $date);
}