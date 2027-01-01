<?php
/** @var w2p_Core_CAppUI $AppUI */
if (!defined('W2P_BASE_DIR')) {
	die('You should not access this file directly.');
}

// Dead event-queue entries (#645): entries the scanner gave up on, after
// eight failed runs or at once when their callback no longer exists. Their
// queued data is never shown: deferred mail holds message bodies and
// addresses.
if (!canEdit('system')) {
	$AppUI->redirect(ACCESS_DENIED);
}

$queue = new w2p_System_EventQueue();
$entries = $queue->deadEntries();

$titleBlock = new w2p_Theme_TitleBlock('Event Queue', 'control-center.png', $m);
$titleBlock->addCrumb('?m=system', 'system admin');
$titleBlock->show();

$h = function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
?>
<div class="std">
    <p class="w2p-prose"><?php echo $AppUI->_('These entries failed too often, or can never run, so the event queue no longer runs them. Retry puts an entry back in the queue to run at the next scan; Delete removes it.'); ?></p>
<?php if (!count($entries)) { ?>
    <p><?php echo $AppUI->_('No event queue entries are dead.'); ?></p>
<?php } else { ?>
    <div class="table-responsive position-relative">
    <table class="tbl list">
        <caption class="visually-hidden"><?php echo $AppUI->_('Dead event queue entries'); ?></caption>
        <thead>
            <tr>
                <th scope="col"><?php echo $AppUI->_('Due'); ?></th>
                <th scope="col"><?php echo $AppUI->_('Module'); ?></th>
                <th scope="col"><?php echo $AppUI->_('Type'); ?></th>
                <th scope="col"><?php echo $AppUI->_('Callback'); ?></th>
                <th scope="col"><?php echo $AppUI->_('Failed runs'); ?></th>
                <th scope="col"><?php echo $AppUI->_('Last error'); ?></th>
                <th scope="col"><?php echo $AppUI->_('Actions'); ?></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($entries as $entry) {
            $id = (int) $entry['queue_id'];
            $due = $AppUI->formatTZAwareTime(gmdate('Y-m-d H:i:s', (int) $entry['queue_start']), '%Y-%m-%d %H:%M');
            ?>
            <tr>
                <td><?php echo $h($due); ?></td>
                <td><?php echo $h($entry['queue_module']); ?></td>
                <td><?php echo $h($entry['queue_type']); ?></td>
                <td><code><?php echo $h($entry['queue_callback']); ?></code></td>
                <td><?php echo (int) $entry['queue_attempts']; ?></td>
                <td><?php echo $h($entry['queue_last_error']); ?></td>
                <td>
                    <form action="./index.php?m=system" method="post" accept-charset="utf-8" class="d-inline">
                        <input type="hidden" name="dosql" value="do_event_queue_aed" />
                        <input type="hidden" name="queue_action" value="retry" />
                        <input type="hidden" name="queue_id" value="<?php echo $id; ?>" />
                        <button type="submit" class="button btn btn-primary btn-sm"><?php echo $AppUI->_('Retry'); ?><span class="visually-hidden"> <?php echo $AppUI->_('entry'); ?> <?php echo $id; ?></span></button>
                    </form>
                    <form action="./index.php?m=system" method="post" accept-charset="utf-8" class="d-inline"
                          onsubmit="return window.confirm('<?php echo $AppUI->_('Delete this event queue entry? It will not run again.', UI_OUTPUT_JS); ?>');">
                        <input type="hidden" name="dosql" value="do_event_queue_aed" />
                        <input type="hidden" name="queue_action" value="delete" />
                        <input type="hidden" name="queue_id" value="<?php echo $id; ?>" />
                        <button type="submit" class="button btn btn-danger btn-sm"><?php echo $AppUI->_('Delete'); ?><span class="visually-hidden"> <?php echo $AppUI->_('entry'); ?> <?php echo $id; ?></span></button>
                    </form>
                </td>
            </tr>
        <?php } ?>
        </tbody>
    </table>
    </div>
<?php } ?>
</div>
