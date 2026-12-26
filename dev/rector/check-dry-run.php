<?php
/**
 * Reads the JSON report of a Rector dry run of rename-classes.php and fails
 * (exit 1) when Rector reported errors or would change nothing, which would
 * mean the class map no longer matches the code. Prints how many files the
 * #635 rewrite would change.
 *
 *   vendor/bin/rector process --dry-run --config dev/rector/rename-classes.php \
 *       --no-progress-bar --output-format=json > rector.json
 *   php dev/rector/check-dry-run.php rector.json
 */

$file = $argv[1] ?? '';
$json = is_file($file) ? file_get_contents($file) : false;
$report = is_string($json) ? json_decode($json, true) : null;
if (!is_array($report) || !isset($report['totals']) || !is_array($report['totals'])) {
    fwrite(STDERR, "No Rector JSON report in '$file'\n");
    exit(1);
}

/**
 * $value as an int, or 0.
 */
function w2p_rector_int(mixed $value): int
{
    return is_numeric($value) ? (int) $value : 0;
}

/**
 * $value as a string, or ''.
 */
function w2p_rector_string(mixed $value): string
{
    return is_scalar($value) ? (string) $value : '';
}

$changed = w2p_rector_int($report['totals']['changed_files'] ?? 0);
$errors = w2p_rector_int($report['totals']['errors'] ?? 0);
echo "Rector dry run (#635 class renames): $changed files would change, $errors errors\n";

if (isset($report['errors']) && is_array($report['errors'])) {
    foreach ($report['errors'] as $error) {
        if (is_array($error)) {
            $message = w2p_rector_string($error['message'] ?? '');
            $where = w2p_rector_string($error['file'] ?? '') . ':' . w2p_rector_string($error['line'] ?? '');
        } else {
            $message = w2p_rector_string($error);
            $where = '';
        }
        echo "  $where $message\n";
    }
}

exit((0 === $errors && $changed > 0) ? 0 : 1);
