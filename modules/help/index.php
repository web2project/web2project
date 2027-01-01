<?php
/** @var w2p_Core_CAppUI $AppUI */
if (!defined('W2P_BASE_DIR')) {
	die('You should not access this file directly.');
}

// The page the Help button was pressed on (#614): link to its module's
// page in the documentation, above the general links.
$hid = w2PgetParam($_GET, 'hid', '');
$topic = \Web2project\Help\HelpTopic::fromHelpId(is_string($hid) ? $hid : '');
if (null !== $topic) {
	echo '<div class="std p-2"><p>';
	echo '<strong>' . $AppUI->_('Help for this page') . '</strong><br />';
	echo '<a href="' . htmlspecialchars($topic->url, ENT_QUOTES) . '" target="_blank" rel="noopener">'
		. htmlspecialchars(sprintf($AppUI->_('The %s module in the online documentation'), $AppUI->_($topic->name)), ENT_QUOTES)
		. w2p_new_window_note() . '</a>';
	echo '</p></div>';
}

$inc = W2P_BASE_DIR . '/locales/' . $AppUI->user_locale . '/help.php';

if (!file_exists($inc)) {
	$inc = W2P_BASE_DIR . '/locales/en/help.php';
}

include $inc;