<?php
/** @var w2p_Core_CAppUI $AppUI */
if (!defined('W2P_BASE_DIR')) {
    die('You should not access this file directly.');
}

$sortable = true;
$module   = 'companies';

include $AppUI->getTheme()->resolveTemplate('list');