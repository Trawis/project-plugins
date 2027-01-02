<?php

declare(strict_types=1);

/*
 * Loads the installer without Composer. In a release, this folder and Settings/AppUrl.php are copied from vendor/ to setup/base/,
 * so that the installer still starts while vendor/ is incomplete.
 */
foreach (['Settings/AppUrl', 'Setup/SetupProblem', 'Setup/SetupMode', 'Setup/SetupState', 'Setup/Installation', 'Setup/AppInstall', 'Setup/SetupTexts', 'Setup/SetupCode', 'Setup/SetupDatabase', 'Setup/Administrators', 'Setup/MovedFiles', 'Setup/Installer', 'Setup/SetupPage', 'Setup/FrontController', 'Setup/CronEntry'] as $class) {
    if (! class_exists('Trawis\\Base\\'.str_replace('/', '\\', $class), false)) {
        require_once dirname(__DIR__).'/'.$class.'.php';
    }
}
