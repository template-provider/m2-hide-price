<?php

declare(strict_types = 1);

use PhpCsFixer\Config;
use PhpCsFixer\Finder;
use PhpCsFixer\Runner\Parallel\ParallelConfig;

$finder = Finder::create()
    ->in(__DIR__)
    ->exclude(['build', 'node_modules', 'vendor'])
    ->ignoreDotFiles(false);

return (new Config())
    ->setParallelConfig(new ParallelConfig(4))
    ->setRiskyAllowed(true)
    ->setUsingCache(false)
    ->setRules([
        '@PhpCsFixer' => true,
        '@PhpCsFixer:risky' => true,
        'blank_line_before_statement' => [
            'statements' => ['break', 'continue', 'do', 'for', 'foreach', 'if', 'return', 'switch', 'throw', 'try', 'while', 'yield'],
        ],
        'concat_space' => ['spacing' => 'one'],
        'declare_equal_normalize' => ['space' => 'single'],
        'global_namespace_import' => ['import_classes' => true],
        'multiline_whitespace_before_semicolons' => ['strategy' => 'no_multi_line'],
        'ordered_types' => ['null_adjustment' => 'always_first'],
        'php_unit_data_provider_name' => false,
        'php_unit_internal_class' => false,
        'php_unit_method_casing' => ['case' => 'snake_case'],
        'php_unit_test_class_requires_covers' => false,
        'phpdoc_align' => ['align' => 'left'],
        'phpdoc_line_span' => ['const' => 'single', 'method' => 'multi', 'property' => 'single'],
        'phpdoc_summary' => false,
        // the Magento Coding Standard wants the braces of an empty constructor on their own lines
        'single_line_empty_body' => false,
    ])
    ->setFinder($finder);
