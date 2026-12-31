<?php

declare(strict_types = 1);

// Fails when the mutation score in the summary of Infection is below thresholds.json, or when mutants were skipped or
// timed out: Infection leaves out the first and counts the second as found, although no test has noticed anything.
//
//     php dev/mutation-check.php build/infection.json

$summary = json_decode((string) file_get_contents($argv[1] ?? ''), true, 512, JSON_THROW_ON_ERROR);
$thresholds = json_decode((string) file_get_contents(__DIR__ . '/thresholds.json'), true, 512, JSON_THROW_ON_ERROR);
$stats = is_array($summary) ? $summary['stats'] ?? null : null;
$score = is_array($stats) ? $stats['msi'] ?? null : null;
$skipped = is_array($stats) ? $stats['skippedCount'] ?? null : null;
$timedOut = is_array($stats) ? $stats['timeOutCount'] ?? null : null;
$required = is_array($thresholds) ? $thresholds['mutationScore'] ?? null : null;

if (!is_int($required) && !is_float($required) || !is_int($skipped) || !is_int($timedOut) || !is_int($score) && !is_float($score)) {
    fwrite(STDERR, "The summary or the threshold is missing.\n");

    exit(2);
}

printf("Mutation score %.2f %%, required %.2f %%; %d mutants skipped, %d timed out, allowed 0\n", $score, $required, $skipped, $timedOut);

exit((float) $score < (float) $required || 0 < $skipped + $timedOut ? 1 : 0);
