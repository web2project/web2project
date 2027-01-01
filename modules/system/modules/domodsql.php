<?php
/** @var w2p_Core_CAppUI $AppUI */
if (!defined('W2P_BASE_DIR')) {
	die('You should not access this file directly.');
}
// @todo    remove database query

$perms = &$AppUI->acl();
if (!canEdit('system')) {
	$AppUI->redirect(ACCESS_DENIED);
}

##
## Activate or move a module entry
##
// Only from the View Modules page's forms (#677). These were links, so a
// crawler or prefetcher following them as an admin moved, disabled or
// removed modules.
if ('POST' !== strtoupper(isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : '')) {
	$AppUI->setMsg('Your form has expired or did not come from this site. Please try again.', UI_MSG_ERROR);
	$AppUI->redirect('m=system&u=modules');
}

$cmd = w2PgetParam($_POST, 'cmd', '0');
$mod_id = (int) w2PgetParam($_POST, 'mod_id', '0');
$mod_directory = w2PgetParam($_POST, 'mod_directory', '0');

$obj = new w2p_System_Module();
if ($mod_id) {
	$obj->load($mod_id);
} else {
	$obj->mod_directory = $mod_directory;
}

//check for a setup file
$ok = file_exists(W2P_BASE_DIR . '/modules/' . $obj->mod_directory . '/setup.php');
if (!$ok && $obj->mod_type != 'core') {
    $AppUI->setMsg('Module setup file could not be found', UI_MSG_ERROR);
    if ($cmd == 'remove') {
        $obj->remove();
        $AppUI->setMsg('Module has been removed from the modules list - please check your database for additional tables that may need to be removed', UI_MSG_ERROR);
    }
    $AppUI->redirect('m=system&u=modules');
}

if (file_exists(W2P_BASE_DIR . '/modules/' . $obj->mod_directory . '/setup.php')) {
    include W2P_BASE_DIR . '/modules/' . $obj->mod_directory . '/setup.php';
    $setupclass = $config['mod_setup_class'];
    if (!$setupclass) {
        if ($obj->mod_type != 'core') {
            $AppUI->setMsg('Module does not have a valid setup class defined', UI_MSG_ERROR);
            $AppUI->redirect('m=system&u=modules');
        }
    } else {
        $setup = new $setupclass($AppUI, $config, new w2p_Database_Query());
    }
}

/**
 * The setup class's errors, or a general message when it gave none.
 */
$setupError = function ($setup, $fallback) use ($AppUI) {
    $errors = isset($setup) ? $setup->getErrors() : null;
    if (empty($errors)) {
        return $AppUI->_($fallback);
    }

    return is_array($errors) ? implode(' ', $errors) : $errors;
};

switch ($cmd) {
	case 'moveup':
	case 'movedn':
	case 'movefirst':
	case 'movelast':
		$obj->move($cmd);
		$AppUI->setMsg('Module re-ordered', UI_MSG_OK);
		break;
	case 'toggle':
		// just toggle the active state of the table entry
		$obj->mod_active = 1 - $obj->mod_active;
        $obj->mod_ui_active = $obj->mod_active;
		$obj->store();
		$AppUI->setMsg('Module state changed', UI_MSG_OK);
		break;
	case 'toggleMenu':
		// just toggle the active state of the table entry
		$obj->mod_ui_active = 1 - $obj->mod_ui_active;
		$obj->store();
		$AppUI->setMsg('Module menu state changed', UI_MSG_OK);
		break;
	case 'install':
        // The module's requirements ($config['requirements']) are checked
        // here, so a module doesn't have to do it in its own install().
        $result = $setup->meetsRequirements() && $setup->install($config);

        if (!$result) {
            $AppUI->setMsg($setupError($setup, 'Module install failed'), UI_MSG_ERROR);
        } else {
            $obj->bind($config);
            // add to the installed modules table
            $obj->install();
            $AppUI->setMsg('Module installed', UI_MSG_OK, true);
        }
		break;
	case 'remove':
		$result = $setup->remove();

        if (!$result) {
            $AppUI->setMsg($setupError($setup, 'Module remove failed'), UI_MSG_ERROR);
        } else {
            $obj->bind($config);
            // remove from the installed modules table
            $obj->remove();
            $AppUI->setMsg('Module removed', UI_MSG_OK, true);
        }
		break;
	case 'upgrade':
        $result = $setup->meetsRequirements() && $setup->upgrade($obj->mod_version);

        if (!$result) {
            $AppUI->setMsg($setupError($setup, 'Module upgrade failed'), UI_MSG_ERROR);
        } else {
            $obj->bind($config);
            $obj->store();
            $AppUI->setMsg('Module upgraded', UI_MSG_OK, true);
        }
		break;
	case 'configure':
		$result = $setup->configure();

        if (!$result) { //returns true if configure succeeded
			$AppUI->setMsg('Module configuration failed', UI_MSG_ERROR);
		}
		break;
	default:
		$AppUI->setMsg('Unknown Command', UI_MSG_ERROR);
		break;
}
$AppUI->redirect('m=system&u=modules');