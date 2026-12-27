<?php
/** @var w2p_Core_CAppUI $AppUI */
if (!defined('W2P_BASE_DIR')) {
    die('You should not access this file directly');
}

$theme = new style_bootstrap($AppUI);
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="<?php echo isset($locale_char_set) ? $locale_char_set : 'UTF-8'; ?>" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <meta http-equiv="Pragma" content="no-cache" />
        <meta name="Version" content="<?php echo $AppUI->getVersion(); ?>" />
        <title><?php echo $w2Pconfig['company_name']; ?> :: web2Project Choose a New Password</title>
        <link rel="stylesheet" type="text/css" href="<?php echo w2PassetUrl('./style/bootstrap/css/bootstrap.min.css'); ?>" media="all" />
        <link rel="stylesheet" type="text/css" href="<?php echo w2PassetUrl('./style/' . $theme . '/main.css'); ?>" media="all" />
        <link rel="icon" href="./style/<?php echo $theme; ?>/favicon.ico" type="image/x-icon" />
    </head>

    <body class="w2p-auth">
        <main class="w2p-auth-main">
            <a href="http://www.web2project.net" class="w2p-auth-logo"><img src="./style/<?php echo $theme; ?>/images/logo.png" alt="web2Project Home" width="123" height="28" /></a>
            <div class="w2p-auth-card">
                <h1 class="w2p-auth-title"><?php echo $w2Pconfig['company_name']; ?></h1>
                <?php if ($tokenValid) { ?>
                <form method="post" action="<?php echo $loginFromPage; ?>" name="resetpassform" accept-charset="utf-8" autocomplete="off">
                    <input type="hidden" name="resetpass" value="1" />
                    <input type="hidden" name="token" value="<?php echo w2PformSafe($token); ?>" />

                    <div class="mb-3">
                        <label for="new_pwd1" class="form-label"><?php echo $AppUI->_('New Password'); ?></label>
                        <input type="password" class="form-control" id="new_pwd1" name="new_pwd1" autocomplete="new-password" required autofocus />
                        <div class="form-text"><?php echo str_replace('%d', (string) (int) w2PgetConfig('password_min_len', 4), $AppUI->_('At least %d characters.')); ?></div>
                    </div>
                    <div class="mb-4">
                        <label for="new_pwd2" class="form-label"><?php echo $AppUI->_('Repeat New Password'); ?></label>
                        <input type="password" class="form-control" id="new_pwd2" name="new_pwd2" autocomplete="new-password" required />
                    </div>
                    <button type="submit" class="btn btn-primary w-100"><?php echo $AppUI->_('Save the new password'); ?></button>
                </form>
                <?php } else { ?>
                <form method="post" action="<?php echo $loginFromPage; ?>" name="lostpassform" accept-charset="utf-8">
                    <input type="hidden" name="lostpass" value="1" />
                    <button type="submit" class="btn btn-primary w-100"><?php echo $AppUI->_('Ask for a new link'); ?></button>
                </form>
                <?php } ?>
                <div class="w2p-auth-footer">
                    <a class="w2p-auth-link" href="./index.php"><?php echo $AppUI->_('login'); ?></a>
                    <?php if (w2PgetConfig('activate_external_user_creation') == 'true') { ?>
                        &middot; <a class="w2p-auth-link" href="./newuser.php"><?php echo $AppUI->_('newAccountSignup'); ?></a>
                    <?php } ?>
                </div>
            </div>

            <div class="w2p-auth-messages">
                <?php
                    echo $theme->messageHandler();

                    if (version_compare(PHP_VERSION, MIN_PHP_VERSION, '<')) {
                        echo '<div class="alert alert-warning">WARNING: web2project is NOT supported for this PHP Version (' . PHP_VERSION . ')</div>';
                    }
                    if (!function_exists('mysqli_connect')) {
                        echo '<div class="alert alert-warning">WARNING: PHP may not be compiled with MySQL support.  This will prevent proper operation of web2Project.  Please check your system setup.</div>';
                    }
                ?>
            </div>
        </main>
    </body>
</html>
