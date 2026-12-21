<?php
// TEMPORARY helper: finds PHP syntax errors and duplicate functions.
// DELETE this file as soon as you have read the result.
ini_set('display_errors', '1');
error_reporting(E_ALL);
header('Content-Type: text/plain; charset=utf-8');

echo 'PHP version: ' . PHP_VERSION . "\n\n";

$root  = __DIR__;
$files = array_merge(
    glob($root . '/*.php'),
    glob($root . '/includes/*.php'),
    glob($root . '/config/*.php')
);
$seen = [];
$bad  = 0;

foreach ($files as $file) {
    $name = str_replace($root . '/', '', $file);
    if ($name === 'check.php') {
        continue;
    }

    try {
        $tokens = token_get_all(file_get_contents($file), TOKEN_PARSE);
    } catch (Throwable $e) {
        echo "SYNTAX ERROR  $name  (line " . $e->getLine() . '): ' . $e->getMessage() . "\n";
        $bad++;
        continue;
    }

    echo "ok            $name\n";

    if ($name === 'includes/EmailService.php') {
        continue; // class methods, not plain functions
    }

    for ($i = 0, $n = count($tokens); $i < $n; $i++) {
        if (is_array($tokens[$i]) && $tokens[$i][0] === T_FUNCTION) {
            for ($j = $i + 1; $j < $n; $j++) {
                if (is_array($tokens[$j]) && $tokens[$j][0] === T_WHITESPACE) {
                    continue;
                }
                if (is_array($tokens[$j]) && $tokens[$j][0] === T_STRING) {
                    $seen[strtolower($tokens[$j][1])][] = $name;
                }
                break;
            }
        }
    }
}

echo "\n";
$dup = 0;
foreach ($seen as $fn => $where) {
    if (count($where) > 1) {
        echo "DUPLICATE function $fn() in: " . implode(', ', $where) . "\n";
        $dup++;
    }
}

if (!is_file($root . '/includes/events.php')) {
    echo "MISSING FILE  includes/events.php\n";
}

if (!$bad && !$dup) {
    echo "No syntax errors and no duplicate functions found.\n";
}