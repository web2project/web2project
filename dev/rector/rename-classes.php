<?php
/**
 * Rector config for #635, step 6: rename every reference to a w2p_* class to
 * its Web2project\ name, from the explicit map in class-map.php.
 *
 * Until #635 moves the classes (the first change of the 6.0 cycle), this only
 * runs as a dry run, in CI and by hand, to show what the rewrite would change:
 *
 *   composer require --dev rector/rector:2.0.5   # not in composer.json yet
 *   vendor/bin/rector process --dry-run --config dev/rector/rename-classes.php
 *
 * Rector 2.0.5 is the newest release that works with the PHPStan 2.1.0 this
 * project locks; a later one needs PHPStan upgraded first.
 */

use Rector\Config\RectorConfig;
use Rector\Renaming\Rector\Name\RenameClassRector;

$root = dirname(__DIR__, 2);

return RectorConfig::configure()
    ->withPaths(array($root))
    ->withSkip(array(
        $root . '/vendor',
        $root . '/lib',
        $root . '/files',
        $root . '/dev/rector',
        $root . '/unit_tests/dev/PHPStan/data',
        $root . '/includes/config.php',
    ))
    ->withFileExtensions(array('php'))
    ->withConfiguredRule(RenameClassRector::class, require __DIR__ . '/class-map.php');
