<?php
/** @var w2p_Core_CAppUI $AppUI */
if (!defined('W2P_BASE_DIR')) {
    die('You should not access this file directly.');
}
?>
<div class="alert alert-warning">
    <?php echo $AppUI->_('Missing file. Possible Module "' . $m . '" missing!'); ?>
</div>
