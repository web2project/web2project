<?php
/** @var w2p_Core_CAppUI $AppUI */
if (!defined('W2P_BASE_DIR')) {
	die('You should not access this file directly.');
}

$company_id = (int) w2PgetParam($_POST, 'company_id', -1);
$billingcode_id = (int) w2PgetParam($_GET, 'billingcode_id', 0);

if (!canEdit('system')) {
	$AppUI->redirect(ACCESS_DENIED);
}

$bcode = new CSystem_Bcode();
$bcode->load($billingcode_id);
$billingcodes = $bcode->getBillingCodes($company_id, false);

// get a list of permitted companies
$company = new CCompany();
$companies = $company->getAllowedRecords($AppUI->user_id, 'company_id,company_name', 'company_name');
$companies = arrayMerge(array('0' => $AppUI->_('None specified')), $companies);
$companies = arrayMerge(array('-1' => $AppUI->_('All Codes')), $companies);
$billingCategory = w2PgetSysVal('BudgetCategory');
$billingCategory = arrayMerge(array('0' => $AppUI->_('None specified')), $billingCategory);

$titleBlock = new w2p_Theme_TitleBlock('Edit Billing Codes', 'myevo-weather.png', $m);
$titleBlock->addCrumb('?m=system', 'system admin');
$titleBlock->show();
?>
<script language="javascript" type="text/javascript">
function submitIt(){
	var form = document.frmAddcode;
	form.submit();
}


function delIt2(id) {
	document.frmDel.billingcode_id.value = id;
	document.frmDel.submit();
}
</script>

<form name="frmDel" action="./index.php?m=system" method="post" accept-charset="utf-8">
	<input type="hidden" name="dosql" value="do_billingcode_aed" />
	<input type="hidden" name="del" value="1" />
	<input type="hidden" name="company_id" value="<?php echo $company_id; ?>" />
	<input type="hidden" name="billingcode_id" value="" />
</form>
<form name="changeMe" action="./index.php?m=system&amp;a=billingcode" method="post" accept-charset="utf-8" class="mb-2">
    <label><?php echo $AppUI->_('Company'); ?>: <?php echo arraySelect($companies, 'company_id', 'size="1" class="text" data-w2p-autosubmit', $company_id, false); ?></label>
</form>
<?php

$form = new w2p_Output_HTML_FormHelper($AppUI);

?>
<form name="frmAddcode" action="./index.php?m=system" method="post" accept-charset="utf-8">
    <input type="hidden" name="dosql" value="do_billingcode_aed" />
    <input type="hidden" name="del" value="0" />
    <input type="hidden" name="billingcode_status" value="0" />
    <table class="std list">
        <tr>
            <th width="40"><span class="visually-hidden"><?php echo $AppUI->_('Actions'); ?></span></th>
            <th><?php echo $AppUI->_('Company'); ?></th>
            <th><?php echo $AppUI->_('Billing Code'); ?></th>
            <th><?php echo $AppUI->_('Value'); ?></th>
            <th><?php echo $AppUI->_('Description'); ?></th>
            <th><?php echo $AppUI->_('Billing Category'); ?></th>
        </tr>

        <?php
        foreach ($billingcodes as $code) {
            $category = (int) $code['billingcode_category'];
            ?><tr>
                <td>
                    <a href="?m=system&a=billingcode&billingcode_id=<?php echo $code['billingcode_id']; ?>" title="<?php echo $AppUI->_('edit'); ?>">
                        <img src="<?php echo w2PfindImage('icons/stock_edit-16.png'); ?>" alt="<?php echo $AppUI->_('Edit') . ' ' . w2PformSafe($code['billingcode_name']); ?>" />
                    </a>
                    <?php if (!$code['billingcode_status']) { ?>
                        <a href="javascript:delIt2(<?php echo $code['billingcode_id']; ?>);" title="<?php echo $AppUI->_('delete'); ?>">
                            <img src="<?php echo w2PfindImage('icons/stock_delete-16.png'); ?>" alt="<?php echo $AppUI->_('Delete') . ' ' . w2PformSafe($code['billingcode_name']); ?>" />
                        </a>
                    <?php } ?>
                </td>
                <td align="left">&nbsp;<?php echo (('' != $code['company_name']) ? $code['company_name'] : 'None specified'); ?></td>
                <td align="left">&nbsp;<?php echo htmlspecialchars((string) $code['billingcode_name'], ENT_QUOTES, 'UTF-8') . ($code['billingcode_status'] == 1 ? ' (deleted)' : ''); ?></td>
                <td nowrap="nowrap" align="center"><?php echo $code['billingcode_value']; ?></td>
                <td nowrap="nowrap"><?php echo htmlspecialchars((string) $code['billingcode_desc'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td nowrap="nowrap"><?php echo $billingCategory[$category]; ?></td>
            </tr><?php
        } ?>
        <tr>
            <td>&nbsp;<input type="hidden" name="billingcode_id" value="<?php echo $billingcode_id; ?>" /></td>
            <td>
                <?php
                    unset($companies[-1]);
                    echo arraySelect($companies, 'billingcode_company', 'size="1" class="text" aria-label="' . $AppUI->_('Company') . '"', $bcode->billingcode_company, false);
                ?>
            </td>
            <td><input type="text" class="text" name="billingcode_name" aria-label="<?php echo $AppUI->_('Billing Code'); ?>" value="<?php echo htmlspecialchars((string) $bcode->billingcode_name, ENT_QUOTES, 'UTF-8'); ?>" /></td>
            <td align="center"><input type="text" class="text" name="billingcode_value" aria-label="<?php echo $AppUI->_('Value'); ?>" value="<?php echo $bcode->billingcode_value; ?>" size="7" /></td>
            <td><input type="text" class="text" name="billingcode_desc" aria-label="<?php echo $AppUI->_('Description'); ?>" value="<?php echo htmlspecialchars((string) $bcode->billingcode_desc, ENT_QUOTES, 'UTF-8'); ?>" /></td>
            <td>
                <?php
                    echo arraySelect($billingCategory, 'billingcode_category', 'size="1" class="text" aria-label="' . $AppUI->_('Billing Category') . '"', $bcode->billingcode_category, false);
                ?>
            </td>
        </tr>
    </table>
    <div class="d-flex justify-content-between">
        <?php $form->showCancelButton(); ?>
        <input type="button" class="save button" value="<?php echo $AppUI->_('save'); ?>" onclick="submitIt()" />
    </div>
</form>