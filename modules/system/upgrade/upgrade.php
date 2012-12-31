<?php
if (!defined('W2P_BASE_DIR')) {
	die('You should not access this file directly.');
}

global $AppUI, $m, $a;

// let's see if the user has sys access
$canEdit = canEdit('system');
if (!$canEdit) {
	$AppUI->redirect(ACCESS_DENIED);
}

$titleBlock = new w2p_Theme_TitleBlock($AppUI->_('Upgrade In Place'), 'control-center.png', $m, $m . '.' . $a);
$titleBlock->addCrumb('?m=system', 'system admin');
$titleBlock->show();

//TODO: download zip file
//TODO: loop over zip file
//TODO: check permissions of each
$files = array(
    'base.php',
    'modules/projects/index.php',
    'install/sql/mysql/dp_to_w2p1.sql',
    'something/php',
);

$path = W2P_BASE_DIR . '/';

echo '<div class="std list">';
echo '<table>';
echo '<tr>';
echo '<th>filename</th><th>path</th><th>is dir?</th><th>exists?</th><th>is writable?';
echo '</tr>';
foreach ($files as $file) {
    echo '<tr>';
    echo '<td>x'.$file.'x</td>';
    echo '<td>x'.$path.$file.'x</td>';
    echo '<td>x'.is_dir($path.$file).'x</td>';
    echo '<td>x'.file_exists($path.$file).'x</td>';
    echo '<td>x'.is_writable($path.$file).'x</td>';
    echo '</tr>';
}
echo '</table>';
echo '</div>';