<?php

declare(strict_types = 1);

// Fails when the line coverage in a Clover report is below thresholds.json.
//
//     php dev/coverage-check.php build/clover.xml

$report = simplexml_load_file($argv[1] ?? '');
$thresholds = json_decode((string) file_get_contents(__DIR__ . '/thresholds.json'), true, 512, JSON_THROW_ON_ERROR);
$required = is_array($thresholds) ? $thresholds['lineCoverage'] ?? null : null;
$metrics = false === $report ? null : $report->project->metrics;
$statements = (int) ($metrics['statements'] ?? 0);

if (!is_int($required) && !is_float($required) || 0 === $statements) {
    fwrite(STDERR, "The report or the threshold is missing, or no code was covered.\n");

    exit(2);
}

$coverage = 100 * (int) ($metrics['coveredstatements'] ?? 0) / $statements;
printf("Line coverage %.2f %%, required %.2f %%\n", $coverage, $required);

exit($coverage < (float) $required ? 1 : 0);
