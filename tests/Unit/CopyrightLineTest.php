<?php

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

pest()->extend(TestCase::class);

/*
 * bin/copyright.php over a small tree of its own: what it writes into each kind of file, what it
 * leaves alone, and when its check passes and fails. And that LICENSE, which the line, the
 * scripts' banner and the check all read, names the legal entity the site's footer names.
 */

const COPYRIGHT_OWNER = 'Copyright (c) 2025 Example Ltd. All rights reserved.';

const COPYRIGHT_LINE = COPYRIGHT_OWNER.' Proprietary, see LICENSE.';

/** @param  array<string, string>  $files */
function copyrightTree(array $files): string
{
    $root = sys_get_temp_dir().'/kr-copyright-'.bin2hex(random_bytes(6));

    foreach (['LICENSE' => COPYRIGHT_OWNER."\n\nTerms.\n", ...$files] as $file => $text) {
        File::ensureDirectoryExists(dirname($root.'/'.$file));
        File::put($root.'/'.$file, $text);
    }

    Process::run(['git', 'init', '-q', $root])->throw();

    return $root;
}

/** @return array{int|null, string} */
function copyrightRun(string $root, string ...$arguments): array
{
    $result = Process::run([PHP_BINARY, dirname(__DIR__, 2).'/bin/copyright.php', ...array_values($arguments), $root]);

    return [$result->exitCode(), $result->output()];
}

afterEach(function () {
    foreach (glob(sys_get_temp_dir().'/kr-copyright-*') ?: [] as $root) {
        File::deleteDirectory($root);
    }
});

it('writes the line in each kind of file\'s own comment, below what must stay first, and twice changes nothing', function () {
    $root = copyrightTree([
        'a.php' => "<?php\n\ndeclare(strict_types=1);\n",
        'a.blade.php' => "<p>a</p>\n",
        'a.tsx' => "export {};\n",
        'a.css' => "p {}\n",
        'a.mjs' => "#!/usr/bin/env node\nlet a;\n",
        'a.json' => "{}\n",
        'artisan' => "#!/usr/bin/env php\n<?php\n",
        'config/app.php' => "<?php\n\nreturn [];\n",
    ]);

    expect(copyrightRun($root, '--write')[0])->toBe(0);

    $written = fn (string $file): string => File::get($root.'/'.$file);
    $read = fn (): array => array_map($written, ['a.php', 'a.blade.php', 'a.tsx', 'a.css', 'a.mjs', 'a.json', 'artisan', 'config/app.php']);
    $line = COPYRIGHT_LINE;

    expect($read())->toBe([
        "<?php\n\n// {$line}\n\ndeclare(strict_types=1);\n",
        "{{-- {$line} --}}\n<p>a</p>\n",
        "// {$line}\nexport {};\n",
        "/* {$line} */\np {}\n",
        "#!/usr/bin/env node\n// {$line}\nlet a;\n",
        "{}\n",
        "#!/usr/bin/env php\n<?php\n",
        "<?php\n\nreturn [];\n",
    ]);

    $once = $read();
    copyrightRun($root, '--write');

    expect($read())->toBe($once);
});

it('passes before the line is in the tree, fails for a new file once it is, and passes again when written', function () {
    $root = copyrightTree(['a.ts' => "export {};\n"]);

    expect(copyrightRun($root)[0])->toBe(0);

    copyrightRun($root, '--write');
    File::put($root.'/b.ts', "export {};\n");

    expect(copyrightRun($root))->toBe([1, "b.ts\n"]);

    copyrightRun($root, '--write');

    expect(copyrightRun($root)[0])->toBe(0);
});

it('replaces the line of an owner who changed', function () {
    $root = copyrightTree(['a.php' => "<?php\n\nreturn 1;\n"]);
    copyrightRun($root, '--write');
    File::put($root.'/LICENSE', "Copyright (c) 2025 Other Ltd. All rights reserved.\n");

    expect(copyrightRun($root, '--write')[0])->toBe(0)
        ->and(File::get($root.'/a.php'))->toBe("<?php\n\n// Copyright (c) 2025 Other Ltd. All rights reserved. Proprietary, see LICENSE.\n\nreturn 1;\n");
});

it('names in LICENSE the entity and the year of the site\'s footer', function () {
    $site = require base_path('config/site.php');
    assert(is_array($site) && is_array($site['entity']) && is_string($site['entity']['name']) && is_string($site['rights_since']));

    expect(explode("\n", File::get(base_path('LICENSE')))[0])
        ->toBe("Copyright (c) {$site['rights_since']} ".rtrim($site['entity']['name'], '.').'. All rights reserved.');
});
