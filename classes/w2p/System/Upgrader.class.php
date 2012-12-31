<?php

/**
 *	@package    web2project
 *	@subpackage system
 */

/**
 *	w2p_System_Upgrader Class
 *
 *  This class is used to upgrade (core or non-core) portions of the system such
 *    as Add On modules. By default, when you use this to update (any) module,
 *    it will automatically run its upgrade() method to make sure
 *    database/config changes are applied.
 *
 *	@author D Keith Casey Jr (developer) <admin@web2project.net>
 *
 *  @todo TODO: This should support the core system.
 *  @todo TODO: This should support modules.
 *  @todo TODO: This should support themes/styles.
 *  @todo TODO: This should support language packs.
 */

class w2p_System_Upgrader extends w2p_System_Base
{
    
//TODO: check available versions
//TODO: download full package
//TODO: download file subset
//TODO: check file permissions
//TODO: expand package
//TODO: backup files
//TODO: deploy files
//TODO: apply database updates
//TODO: cleanup
    
}

/*
$filename = substr(md5(time().$AppUI->user_email.time()), 0, 10);
$tempPath = W2P_BASE_DIR . '/files/temp/';
$fullpath = $tempPath . $filename;
$filedata = file_get_contents('https://github.com/caseysoftware/web2project/archive/master.zip');
file_put_contents($fullpath, $filedata);
//TODO: create an upgrade folder

$zipArchive = new ZipArchive();
$zipArchive->open($fullpath);
 */