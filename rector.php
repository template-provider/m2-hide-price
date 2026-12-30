<?php

declare(strict_types = 1);

use Rector\Config\RectorConfig;
use Rector\PHPUnit\CodeQuality\Rector\Class_\PreferPHPUnitSelfCallRector;
use Rector\PHPUnit\CodeQuality\Rector\Class_\PreferPHPUnitThisCallRector;
use Rector\PHPUnit\CodeQuality\Rector\MethodCall\AssertTrueFalseToSpecificMethodRector;

// the module supports PHP 8.3 and later: no syntax from newer versions
return RectorConfig::configure()
    ->withParallel(maxNumberOfProcess: 4)
    ->withPaths([
        __DIR__ . '/Model',
        __DIR__ . '/Observer',
        __DIR__ . '/Plugin',
        __DIR__ . '/Test',
        __DIR__ . '/registration.php',
    ])
    ->withPhpSets(php83: true)
    ->withComposerBased(phpunit: true)
    ->withPreparedSets(
        deadCode: true,
        codeQuality: true,
        codingStyle: true,
        typeDeclarations: true,
        privatization: true,
        phpunitCodeQuality: true,
    )
    ->withRules([PreferPHPUnitSelfCallRector::class])
    ->withSkip([
        PreferPHPUnitThisCallRector::class,
        // the specific method would print whole pages
        AssertTrueFalseToSpecificMethodRector::class => [__DIR__ . '/Test/Http/ShopTestCase.php'],
    ]);
