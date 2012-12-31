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

//$filename = substr(md5(time().$AppUI->user_email.time()), 0, 10);
$filename = '5ceea0a3b6';
$tempPath = W2P_BASE_DIR . '/files/temp/';
$fullpath = $tempPath . $filename;
//$filedata = file_get_contents('https://github.com/caseysoftware/web2project/archive/master.zip');
//file_put_contents($fullpath, $filedata);

$zipArchive = new ZipArchive();
$zipArchive->open($fullpath);

$files = array();
$directories = array();

$path = W2P_BASE_DIR . '/';

echo '<div class="std list">';
echo '<table border="1">';
echo '<tr>';
echo '<th>zip filename</th><th>local filename</th>';
echo '</tr>';
for ($i = 0; $i < $zipArchive->numFiles; $i++) {
    $zipfilename = $zipArchive->getNameIndex($i);
//TODO: remove tests from list

    $shortpath = str_replace('web2project-master/', '', $zipfilename);
    $fullpath = $path.$shortpath;

    $isDir = is_dir($fullpath);
    $isWritable = is_writable($fullpath);

    if (!$isWritable) {
//TODO: the first time we find an unwritable file or directory, we have to bail out
    }
    if ($isDir && $isWritable) {
        $directories[$zipfilename] = $fullpath;
        continue;
    }
    if ($isWritable) {
        $files[$zipfilename] = $fullpath;
    }
}

//echo '<pre>'; print_r($files); echo '</pre>';
foreach($directories as $source => $destination) {
    echo '<tr>';
    echo "<td>$source</td><td>$destination</td>";
    echo '</tr>';

    mkdir($destination);
}

echo '<tr>';
echo '<th>zip filename</th><th>local filename</th>';
echo '</tr>';

foreach($files as $source => $destination) {
    echo '<tr>';
    echo "<td>$source</td><td>$destination</td>";
    echo '</tr>';

    $extracted = (int) $zipArchive->extractTo($tempPath, array($source));
    if ($extracted) {
        $moved = copy($tempPath.$source, $destination);
    }
}

rrmdir(W2P_BASE_DIR . '/files/temp/web2project-master/');
echo '</table>';
echo '</div>';