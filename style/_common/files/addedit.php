<?php
/** @var w2p_Core_CAppUI $AppUI */
if (!defined('W2P_BASE_DIR')) {
    die('You should not access this file directly.');
}

$form = new w2p_Output_HTML_FormHelper($AppUI);
$view = new w2p_Output_HTML_ViewHelper($AppUI);

?>
<form name="editFrm" action="?m=<?php echo $m; ?>" enctype="multipart/form-data" method="post" class="addedit files">
    <input type="hidden" name="dosql" value="do_file_aed" />
    <input type="hidden" name="cancel" value="0" />
    <input type="hidden" name="del" value="0" />
    <input type="hidden" name="file_id" value="<?php echo (int) $object->getId(); ?>" />
    <input type="hidden" name="file_parent" value="<?php echo ($object->file_parent) ? $object->file_parent : $file_parent; ?>" />
    <input type="hidden" name="file_version_id" value="<?php echo $object->file_version_id; ?>" />
    <input type="hidden" name="redirect" value="<?php echo $referrer; ?>" />
    <?php echo $form->addNonce(); ?>

    <div class="std addedit files">
        <div class="column left" style="width: 80%">
            <?php if ($object->file_id) { ?>
                <p>
                    <?php $form->showLabel('File Name'); ?>
                    <?php echo strlen((string) $object->file_name) == 0 ? 'n/a' : htmlspecialchars((string) $object->file_name, ENT_QUOTES, 'UTF-8'); ?>
                </p>
                <p>
                    <?php $form->showLabel('Type'); ?>
                    <?php echo htmlspecialchars((string) $object->file_type, ENT_QUOTES, 'UTF-8'); ?>
                </p>
                <p>
                    <?php $form->showLabel('Size'); ?>
                    <?php echo (int) $object->file_size; ?> <?php echo $AppUI->_('bytes'); ?>
                </p>
                <p>
                    <?php $form->showLabel('Uploaded By'); ?>
                    <?php $view->showField('file_owner', $object->file_owner); ?>
                </p>
            <?php } ?>
            <?php echo file_show_attr($AppUI, $form); ?>
            <p>
                <?php $form->showLabel('Description', 'file_description'); ?>
                <?php $form->showField('file_description', $object->file_description); ?>
            </p>
            <p>
                <?php $form->showLabel('Upload File', 'formfile'); ?>
                <input id="formfile" type="File" name="formfile" style="width:270px" />
            </p>
            <p>
                <?php $form->showCancelButton(); ?>
                <?php
                if (is_writable(W2P_BASE_DIR.'/files')) {
                    $form->showSaveButton();
                } else {
                    ?><span class="error">File uploads not allowed. Please check permissions on the /files directory.</span><?php
                }
                ?>
            </p>
        </div>
    </div>
</form>