<?php

declare(strict_types = 1);

use ShipMonk\ComposerDependencyAnalyser\Config\Configuration;
use ShipMonk\ComposerDependencyAnalyser\Config\ErrorType;

return (new Configuration())
    // the module's root is its autoload path, and vendor/ is in there as well
    ->disableComposerAutoloadPathScan()
    ->addPathToScan(__DIR__ . '/Model', isDev: false)
    ->addPathToScan(__DIR__ . '/Observer', isDev: false)
    ->addPathToScan(__DIR__ . '/Plugin', isDev: false)
    ->addPathToScan(__DIR__ . '/Test', isDev: true)
    // used in etc/adminhtml/system.xml
    ->ignoreErrorsOnPackage('magento/module-config', [ErrorType::UNUSED_DEPENDENCY]);
