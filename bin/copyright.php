<?php

declare(strict_types=1);

/*
 * The copyright line at the top of every source file. The owner and the year are the first line
 * of LICENSE, so a changed owner is changed there and written again from here.
 *
 *     php bin/copyright.php            checks; exits 1 and names each file without the line
 *     php bin/copyright.php --write    writes the line where it is missing or names another owner
 *
 * While no file carries the line the check passes and says so: the line goes into the whole tree
 * at once, when no other branch is open to conflict with it, and from then on a new file without
 * it fails.
 *
 * The files are the ones git tracks or would track, by extension; JSON holds no comment and the
 * lock files are not ours. A file that came from the Laravel skeleton is left out, since it is
 * not ours to claim. The line is ASCII, as every file outside lang/el is.
 */

const SKELETON = [
    'artisan',
    'public/index.php',
    'config/app.php', 'config/auth.php', 'config/cache.php', 'config/database.php', 'config/filesystems.php',
    'config/inertia.php', 'config/logging.php', 'config/mail.php', 'config/queue.php', 'config/services.php', 'config/session.php',
];

/** What opens and closes a comment, by the end of the file's name; the first match counts. */
const COMMENTS = [
    '.blade.php' => ['{{-- ', ' --}}'],
    '.php' => ['// ', ''],
    '.tsx' => ['// ', ''],
    '.ts' => ['// ', ''],
    '.mjs' => ['// ', ''],
    '.css' => ['/* ', ' */'],
    '.sh' => ['# ', ''],
    '.yml' => ['# ', ''],
];

const TAIL = ' Proprietary, see LICENSE.';

/** Any owner's line, so a changed owner replaces the line rather than adding a second. */
const ANY = 'Copyright \(c\) [^\n]*'.TAIL;

$root = dirname(__DIR__);
$write = false;

foreach (array_slice($argv, 1) as $argument) {
    if ($argument === '--write') {
        $write = true;
    } elseif (is_dir($argument)) {
        $root = $argument;
    } else {
        fwrite(STDERR, "Usage: php bin/copyright.php [--write] [directory]\n");
        exit(2);
    }
}

$owner = trim(explode("\n", (string) @file_get_contents($root.'/LICENSE'), 2)[0]);

if (! str_starts_with($owner, 'Copyright (c) ')) {
    fwrite(STDERR, "The first line of LICENSE names no owner.\n");
    exit(2);
}

exec('git -C '.escapeshellarg($root).' ls-files -z --cached --others --exclude-standard', $listed, $failed);

if ($failed !== 0) {
    fwrite(STDERR, "git could not list the files.\n");
    exit(2);
}

$missing = [];
$carrying = 0;

foreach (array_filter(explode("\0", implode("\n", $listed))) as $file) {
    $path = $root.'/'.$file;
    $comment = null;

    foreach (COMMENTS as $ending => $marks) {
        if (str_ends_with($file, $ending)) {
            $comment = $marks;

            break;
        }
    }

    if ($comment === null || in_array($file, SKELETON, true) || ! is_file($path)) {
        continue;
    }

    [$open, $close] = $comment;
    $line = $open.$owner.TAIL.$close;
    $text = (string) file_get_contents($path);
    $plainPhp = $open === '// ' && str_ends_with($file, '.php');

    // What must stay first: the opening tag of a PHP file, the interpreter line of a script.
    $first = preg_match($plainPhp ? '/\A(?:#![^\n]*\n)?<\?php\n\n?/' : '/\A(?:#![^\n]*\n)?/', $text, $found) === 1 ? $found[0] : null;

    if ($first === null) {
        fwrite(STDERR, "{$file} does not open as a PHP file does.\n");
        exit(2);
    }

    $rest = substr($text, strlen($first));

    if (str_starts_with($rest, $line."\n")) {
        $carrying++;

        continue;
    }

    $missing[] = $file;

    if ($write) {
        $stale = '/\A'.preg_quote($open, '/').ANY.preg_quote($close, '/').'\n/';
        $gap = $plainPhp ? "\n" : '';
        $rest = preg_match($stale, $rest) === 1 ? (string) preg_replace($stale, '', $rest) : $gap.$rest;
        file_put_contents($path, ($plainPhp ? rtrim($first)."\n\n" : $first).$line."\n".$rest);
    }
}

if ($write) {
    echo count($missing)." files written, {$carrying} carried the line already.\n";
    exit(0);
}

if ($carrying === 0) {
    echo "The copyright line has not been written into this tree yet; php bin/copyright.php --write does it.\n";
    exit(0);
}

foreach ($missing as $file) {
    echo "{$file}\n";
}

if ($missing !== []) {
    fwrite(STDERR, "The files above do not open with the copyright line; php bin/copyright.php --write adds it.\n");
    exit(1);
}

echo "{$carrying} files carry the copyright line.\n";
