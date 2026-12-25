<?php
/** @var w2p_Core_CAppUI $AppUI */
if (!defined('W2P_BASE_DIR')) {
	die('You should not access this file directly.');
}

$field_id = (int) w2PgetParam($_GET, 'field_id', 0);
$module_id = (int) w2PgetParam($_GET, 'module', 0);

// check permissions
$perms = $AppUI->acl();
if (!canEdit('system')) {
	$AppUI->redirect(ACCESS_DENIED);
}

// load the record data
$field = new w2p_Core_CustomFieldManager();
$field->field_id = $field_id;
$obj = $AppUI->restoreObject($field);
if ($obj) {
    $field = $obj;
    $field_id = $field->field_id;
} else {
    $field->load($field_id);
}
$module = new w2p_System_Module();
$module->load($module_id);

$ttl = $field_id ? 'Edit Custom Fields' : 'Add Custom Fields';
$ttl = $AppUI->_($ttl).' - '.$AppUI->_($module->mod_name).' '.$AppUI->_('Module');
$titleBlock = new w2p_Theme_TitleBlock($ttl, 'customfields.png', $m);
$titleBlock->addCrumb('?m=system', 'system admin');
$titleBlock->addCrumb('?m=system&u=customfields', 'custom fields');
$titleBlock->show();

$html_types = $field->getTypes();

$custom_fields = new w2p_Core_CustomFields($module->mod_directory, 'addedit', null, 'edit');

// Defaults for a new field; overwritten below when editing one.
$field_name = '';
$field_description = '';
$field_htmltype = 'textinput';
$field_extratags = '';
$field_order = 0;
$field_published = 0;

if ($field_id) {
    $cf = $custom_fields->fieldWithId($field_id);

	if (is_object($cf)) {
		$field_name = $cf->fieldName();
		$field_description = $cf->fieldDescription();
		$field_htmltype = $cf->fieldHtmlType();
		$field_extratags = $cf->fieldExtraTags();
		$field_order = $cf->fieldOrder();
		$field_published = $cf->fieldPublished();

		if ($field_htmltype == 'select') {
			$select_options = new w2p_Core_CustomOptionList($field_id);
			$select_options->load();
			$select_items = $select_options->getOptions();
		}
	} else {
		//No such field exists with this ID
		$AppUI->setMsg('Couldnt load the Custom Field, It might have been deleted somehow.', UI_MSG_ERROR);
        $AppUI->redirect('m=system&u=customfields');
	}
}

?>
<script language="javascript" type="text/javascript">
function submitIt() {
	var f = document.addEditForm;
	f.submit();
}
function filterFieldName(field) {
    field.value=field.value.replace(/[^a-z|^A-Z|^0-9]*/gi,"");
}

function showAttribs() {
    var selobj = document.getElementById('field_htmltype').value;

    if (selobj == 'select') {
        document.getElementById('datarow').style.display = '';
    } else {
        document.getElementById('datarow').style.display = 'none';
    }
}

function addItem() {
    var itemList = $('#optionlist');
    var value = document.getElementById('select_newitem').value;
    value = value.replace(/<\/?[^>]+>/gi, '');

    if ('' === value) {
        return;
    }
    $.post('?m=system&u=customfields',
        {field_id: "<?php echo $field_id; ?>", field_value: value, dosql: "do_customselect_aed", __nonce: "<?php echo $AppUI->getFormToken(); ?>"},
        null, 'json'
    ).done(function(data) {
        if (!data || !data.ok) {
            alert(<?php echo json_encode($AppUI->_('The option could not be saved.', UI_OUTPUT_RAW), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>);
            return;
        }
        document.getElementById('select_newitem').value = '';
        var id = parseInt(data.id, 10);
        var link = $('<a>').attr('href', 'javascript:deleteItem(' + id + ')')
            .append($('<img>').attr('src', <?php echo json_encode(w2PfindImage('remove.png'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>)
                .attr('alt', <?php echo json_encode($AppUI->_('Remove', UI_OUTPUT_RAW), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>));
        $('<li>').attr('id', 'listitem_' + id).append(link).append('\u00a0').append(document.createTextNode(value))
            .insertBefore(itemList.children('li').last());
    }).fail(function() {
        alert(<?php echo json_encode($AppUI->_('The option could not be saved.', UI_OUTPUT_RAW), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>);
    });
}

function deleteItem(id) {
    $.post('?m=system&u=customfields',
        {field_id: "<?php echo $field_id; ?>", list_option_id: id,
            dosql: "do_customselect_aed", del: 1, __nonce: "<?php echo $AppUI->getFormToken(); ?>"
        },
        null, 'json'
    ).done(function(data) {
        if (data && data.ok) {
            $('#listitem_' + id).remove();
        }
    }).fail(function() {
        alert(<?php echo json_encode($AppUI->_('The option could not be deleted.', UI_OUTPUT_RAW), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>);
    });
}

</script>
<form method="post" action="?m=system&u=customfields" id="addEditForm" name="addEditForm" accept-charset="utf-8">
    <input type="hidden" name="field_id" value="<?php echo $field_id; ?>" />
    <input type="hidden" name="module" value="<?php echo $module_id ?>" />
    <input type="hidden" name="dosql" id="dosql" value="do_customfield_aed" />
    <div class="std addedit well">
        <div class="column left w2p-wide">
            <h2 class="h6 border-bottom pb-1"><?php echo $ttl; ?></h2>
            <p>
                <label for="field_name"><?php echo $AppUI->_('Field Name/Identifier') ?>:&nbsp;<?php echo $AppUI->_('(No Spaces)') ?></label>
                <input type="text" class="text" name="field_name" id="field_name" maxlength="100" value="<?php echo w2PformSafe($field_name); ?>" onblur="javascript:filterFieldName(this)" />
            </p>
            <p>
                <label for="field_description"><?php echo $AppUI->_('Field Description') ?>:</label>
                <input type="text" class="text" name="field_description" id="field_description" size="40" maxlength="250" value="<?php echo w2PformSafe($field_description); ?>" />
            </p>
            <p>
                <label for="field_htmltype"><?php echo $AppUI->_('Field Display Type') ?>:</label>
                <?php echo arraySelect($html_types, 'field_htmltype', 'class="text" onChange="javascript:showAttribs()"', $field_htmltype); ?>
            </p>
            <p>
                <label for="field_published"><?php echo $AppUI->_('Field Published') ?>:</label>
                <?php $publishedOptions = w2PgetSysVal('GlobalYesNo'); echo arraySelect($publishedOptions, 'field_published', 'class="text"', $field_published); ?>
            </p>
            <p>
                <label for="field_order"><?php echo $AppUI->_('Field Display Order') ?>:</label>
                <input type="text" class="text" name="field_order" id="field_order" size="4" maxlength="3" value="<?php echo (int) $field_order ?>" />
            </p>
            <p>
                <label for="field_extratags"><?php echo $AppUI->_('HTML Tag Options') ?>:</label>
                <input type="text" class="text" name="field_extratags" id="field_extratags" size="80" value="<?php echo w2PformSafe($field_extratags); ?>" />
            </p>
            <div id="datarow" class="d-flex flex-wrap gap-2">
                <label><?php echo $AppUI->_('List of Options'); ?></label>
                <div>
            <?php
                if ($field_htmltype == 'select') {
                    echo '<ul id="optionlist">';
                    $select_options = new w2p_Core_CustomOptionList($field_id);
                    $select_options->load();
                    $select_items = $select_options->getOptions();

                    foreach ($select_items as $id => $item) {
                        echo '<li id="listitem_' . (int) $id . '">';
                        echo '<a href="javascript:deleteItem(' . (int) $id . ')">';
                        echo '<img src="' . w2PfindImage('remove.png') . '" alt="' . $AppUI->_('Remove') . '" /></a>&nbsp;';
                        echo htmlspecialchars((string) $item, ENT_QUOTES, 'UTF-8') . '</li>';
                    }
                    echo '<li><input type="text" name="select_newitem" id="select_newitem" class="text" aria-label="' . $AppUI->_('List of Options', UI_OUTPUT_HTML) . '" />&nbsp;
                            <input type="button" value="'.$AppUI->_('Add').'" onclick="javascript:addItem()" class="text" /></li>';
                    echo '</ul>';
                }
            ?>
                </div>
            </div>
        </div>
        <div class="w2p-form-actions">
            <input type="button" class="cancel button btn btn-danger" name="cancel" value="<?php echo $AppUI->_('cancel'); ?>" onclick="javascript:if(confirm('<?php echo $AppUI->_('Are you sure you want to cancel?', UI_OUTPUT_JS); ?>')){location.href = './index.php?m=system&u=customfields';}" />
            <input type="button" class="save button btn btn-primary" value="<?php echo $AppUI->_('save'); ?>" onclick="submitIt()" />
        </div>
    </div>
</form>