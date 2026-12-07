<?php

/**
 * Read Git output without losing line endings or confusing empty output with failure.
 *
 * @param list<string> $arguments Git arguments relative to the repository root.
 * @return string Exact standard output.
 * @throws RuntimeException If Git cannot complete the command.
 */
function gitOutput(array $arguments): string
{
    $process = proc_open(['git', ...$arguments], [1 => ['pipe', 'wb']], $pipes, dirname(__DIR__));
    if (! is_resource($process)) {
        throw new RuntimeException('Could not start Git.');
    }

    $output = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    if (proc_close($process) !== 0 || $output === false) {
        throw new RuntimeException('Git command failed: '.implode(' ', $arguments));
    }

    return $output;
}

/**
 * Preserve the type and exact text of each token that can affect PHP behavior.
 *
 * @param string $source PHP source, including any text outside PHP tags.
 * @return list<string|array{int, string}> Significant tokens without line numbers.
 */
function significantTokens(string $source): array
{
    $tokens = [];
    foreach (token_get_all($source) as $token) {
        if (is_string($token)) {
            $tokens[] = $token;
        } elseif (! in_array($token[0], [T_COMMENT, T_DOC_COMMENT, T_WHITESPACE], true)) {
            // PHP includes the following whitespace in the opening tag token.
            $value = $token[0] === T_OPEN_TAG ? rtrim($token[1], " \t\r\n") : $token[1];
            $tokens[] = [$token[0], $value];
        }
    }

    return $tokens;
}

/**
 * Remove leading Blade documentation comments that compile to empty output.
 *
 * @param string $path Repository-relative path identifying a Blade template.
 * @param string $source Original template or PHP source with exact whitespace.
 * @return string Source with template documentation excluded from tokenization.
 */
function comparableSource(string $path, string $source): string
{
    if (str_ends_with($path, '.blade.php')) {
        return preg_replace('/\A(?:\{\{--(?:(?!--\}\}).)*--\}\})+/s', '', $source) ?? $source;
    }

    return $source;
}

try {
    $baseline = 'pre-docs';
    $changed = gitOutput(['diff', '--no-renames', '--name-only', '-z', $baseline, '--', '*.php']);
    $untracked = gitOutput(['ls-files', '--others', '--exclude-standard', '-z', '--', '*.php']);
    $paths = array_unique(array_filter(explode("\0", $changed.$untracked), 'strlen'));
    $failed = false;

    foreach ($paths as $path) {
        // These documentation enforcement files have no baseline source.
        if (in_array($path, ['tools/verify-comment-only.php', 'tests/Architecture/DocblockTest.php'], true)) {
            continue;
        }

        $entry = gitOutput(['ls-tree', '-z', $baseline, '--', $path]);
        $currentPath = dirname(__DIR__).'/'.$path;
        $current = is_file($currentPath) ? file_get_contents($currentPath) : false;
        if ($entry === '' || $current === false
            || significantTokens(comparableSource($path, gitOutput(['show', $baseline.':'.$path])))
                !== significantTokens(comparableSource($path, $current))) {
            fwrite(STDERR, "PHP tokens differ from {$baseline}: {$path}\n");
            $failed = true;
        }
    }

    if ($failed) {
        exit(1);
    }

    fwrite(STDOUT, "PHP token check passed against {$baseline}.\n");
} catch (RuntimeException $exception) {
    fwrite(STDERR, $exception->getMessage().PHP_EOL);
    exit(1);
}
