<?php
declare(strict_types=1);

namespace SanskritUtil\Parity;

/**
 * Check Systema's raw PHP forward port against the existing Python/JS vectors.
 * The caller supplies a local checkout, so this tool never fetches anything.
 */
function checkSystemaIastToSlp1(callable $toSlp1): int
{
    $source = file_get_contents(__DIR__.'/../vectors/vectors.json');
    if ($source === false) {
        throw new \RuntimeException('Unable to read the canonical vectors');
    }

    $vectors = json_decode($source, true, 512, JSON_THROW_ON_ERROR);
    $cases = $vectors['to_slp1'] ?? null;
    if (!is_array($cases) || $cases === []) {
        throw new \RuntimeException('No canonical to_slp1 cases');
    }

    $failures = 0;
    foreach ($cases as $case) {
        if (!is_array($case) || !is_string($case['in'] ?? null) || !is_string($case['out'] ?? null)) {
            throw new \RuntimeException('Expected string input and output in each forward case');
        }

        $actual = $toSlp1($case['in']);
        if ($actual !== $case['out']) {
            ++$failures;
            printf("FAIL %s: expected %s, got %s\n",
                json_encode($case['in'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                json_encode($case['out'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                json_encode($actual, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        }
    }

    if ($failures !== 0) {
        printf("FAIL: %d of %d forward cases disagree\n", $failures, count($cases));

        return 1;
    }

    printf("OK: %d shared forward cases match Systema PHP\n", count($cases));

    return 0;
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    if ($argc !== 2 || !is_file($argv[1]) || !is_readable($argv[1])) {
        fwrite(STDERR, "Usage: php tools/check_systema_iast_to_slp1.php /path/to/Systema-Sanscriticum/app/Support/IastToSlp1.php\n");
        exit(2);
    }

    require $argv[1];

    if (!is_callable([\App\Support\IastToSlp1::class, 'toSlp1'])) {
        fwrite(STDERR, "Expected Systema's IastToSlp1::toSlp1() in the supplied file\n");
        exit(2);
    }

    exit(checkSystemaIastToSlp1([\App\Support\IastToSlp1::class, 'toSlp1']));
}
