<?php
/** @var w2p_Core_CAppUI $AppUI */
if (!defined('W2P_BASE_DIR')) {
	die('You should not access this file directly.');
}

if (!canView('system')) { // let's see if the user has sys access
	$AppUI->redirect(ACCESS_DENIED);
}

$titleBlock = new w2p_Theme_TitleBlock('PHP Info', 'control-center.png', $m);
$titleBlock->addCrumb('?m=system', 'system admin');
$titleBlock->show();

// phpinfo() prints a whole HTML page with its own styles. Keep only its
// body, move its headings below the page title, and give its tables the
// theme's table styles, so the page reads like the rest of System Admin.
ob_start();
phpinfo();
$info = (string) ob_get_clean();
if (preg_match('#<body[^>]*>(.*)</body>#is', $info, $match)) {
    $info = $match[1];
}
// The highlight.* settings are printed in their own colours, some of
// which are unreadable on white; show them as plain text.
$info = preg_replace(
    array('#<(/?)h2>#i', '#<(/?)h1(\s[^>]*)?>#i', '#<table>#i', '#</?font[^>]*>#i'),
    array('<$1h3>', '<$1h2>', '<table class="table table-sm table-bordered">', ''),
    $info
);
?>
<div class="std w2p-phpinfo">
    <?php echo $info; ?>
</div>
