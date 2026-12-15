<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

$cloverPath = $argv[1] ?? (__DIR__ . '/../coverage/clover.xml');
$threshold = isset($argv[2]) ? (float) $argv[2] : 90.0;

if (!is_readable($cloverPath)) {
    fwrite(STDERR, "Clover coverage report not found at: {$cloverPath}\n");
    exit(1);
}

$xml = simplexml_load_file($cloverPath);
if ($xml === false || !isset($xml->project->metrics)) {
    fwrite(STDERR, "Invalid Clover XML report: {$cloverPath}\n");
    exit(1);
}

$metrics = $xml->project->metrics;
$statements = (int) $metrics['statements'];
$covered = (int) $metrics['coveredstatements'];
$percentage = $statements > 0 ? round(($covered / $statements) * 100.0, 2) : 0.0;

echo sprintf(
    "Backend PHPUnit statement coverage: %.2f%% (%d / %d) — required >= %.2f%%\n",
    $percentage,
    $covered,
    $statements,
    $threshold
);

if ($percentage < $threshold) {
    fwrite(STDERR, "Coverage threshold not met.\n");
    exit(1);
}

exit(0);
