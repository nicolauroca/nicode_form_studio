<?php
declare(strict_types=1);

use Nicode\FormStudio\Migration\NativeIntentJournal;

test('native operation excludes another process across kinds but permits independent operations', function (): void {
    nativeJournalFixture(function ($journal, $directory): void {
        $journal->withOperationLock('import_1', function () use ($journal, $directory): void {
            foreach (['menu', 'module'] as $kind) {
                $journal->withLock('import_1', $kind, fn($load) => same(null, $load()));
            }
            $code = 'require ' . var_export(dirname(__DIR__, 2) . '/src/lib_nicode_form_studio/autoload.php', true) . ';'
                . '$j = new \\Nicode\\FormStudio\\Migration\\NativeIntentJournal(' . var_export($directory, true) . ');'
                . 'try { $j->withOperationLock("import_1", fn() => exit(2)); exit(3); }'
                . 'catch (RuntimeException $e) { if ($e->getMessage() !== "Native operation busy") exit(4); }'
                . '$j->withOperationLock("import_2", fn() => print("independent"));';
            $process = proc_open([PHP_BINARY, '-r', $code], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
            if (!is_resource($process)) { throw new RuntimeException('Child unavailable'); }
            $out = stream_get_contents($pipes[1]); $err = stream_get_contents($pipes[2]);
            fclose($pipes[1]); fclose($pipes[2]); same(0, proc_close($process));
            same('', $err); same('independent', $out);
        });
        same(17, $journal->withOperationLock('import_1', fn() => 17));
    });
});

test('native operation lock releases on exception and rejects invalid identities before callback', function (): void {
    nativeJournalFixture(function ($journal, $directory): void {
        $calls = 0;
        foreach (['', '../escape', str_repeat('x', 65), "valid\n"] as $invalid) {
            raises(RuntimeException::class, fn() => $journal->withOperationLock($invalid, function () use (&$calls) { $calls++; }));
        }
        same(0, $calls); same([], glob($directory . '/*'));
        raises(RuntimeException::class, fn() => $journal->withOperationLock('import_1', function () { throw new RuntimeException('failed preflight'); }));
        same('released', (new NativeIntentJournal($directory))->withOperationLock('import_1', fn() => 'released'));
    });
});

function nativeJournalFixture(Closure $body): void {
    $directory = sys_get_temp_dir() . '/nfs-journal-' . bin2hex(random_bytes(12));
    mkdir($directory, 0700);
    $pending = ['operation' => 'import_1', 'kind' => 'menu', 'binding' => str_repeat('a', 64), 'state' => 'pending'];
    $complete = array_replace($pending, ['state' => 'complete', 'id' => 17, 'fingerprint' => str_repeat('b', 64)]);
    try { $body(new NativeIntentJournal($directory), $directory, $pending, $complete); }
    finally { foreach (glob($directory . '/*') as $file) { unlink($file); } rmdir($directory); }
}

test('native journal preserves pending after callback failure and restart', function (): void {
    nativeJournalFixture(function ($journal, $directory, $pending): void {
        raises(RuntimeException::class, fn() => $journal->withLock('import_1', 'menu', function ($load, $save) use ($pending): void {
            same(null, $load()); $save($pending); throw new RuntimeException('simulated native failure');
        }));
        (new NativeIntentJournal($directory))->withLock('import_1', 'menu', function ($load, $save) use ($pending): void {
            same($pending, $load()); raises(RuntimeException::class, fn() => $save($pending));
        });
    });
});

test('native journal completes and reads receipt in another process', function (): void {
    nativeJournalFixture(function ($journal, $directory, $pending, $complete): void {
        $journal->withLock('import_1', 'menu', function ($load, $save) use ($pending, $complete): void {
            $save($pending); $save($complete); same($complete, $load());
            raises(RuntimeException::class, fn() => $save($complete));
        });
        $code = 'require ' . var_export(dirname(__DIR__, 2) . '/src/lib_nicode_form_studio/autoload.php', true) . ';'
            . '$j = new \\Nicode\\FormStudio\\Migration\\NativeIntentJournal(' . var_export($directory, true) . ');'
            . '$j->withLock("import_1", "menu", function($load) { echo json_encode($load()); });';
        $process = proc_open([PHP_BINARY, '-r', $code], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        if (!is_resource($process)) { throw new RuntimeException('Child unavailable'); }
        $out = stream_get_contents($pipes[1]); $err = stream_get_contents($pipes[2]);
        fclose($pipes[1]); fclose($pipes[2]); same(0, proc_close($process)); same('', $err);
        same($complete, json_decode($out, true, 16, JSON_THROW_ON_ERROR));
    });
});

test('native journal rejects invalid identity and transitions without writes', function (): void {
    nativeJournalFixture(function ($journal, $directory, $pending, $complete): void {
        raises(RuntimeException::class, fn() => $journal->withLock('../escape', 'menu', fn() => null));
        raises(RuntimeException::class, fn() => $journal->withLock('import_1', 'other', fn() => null));
        $journal->withLock('import_1', 'menu', function ($load, $save) use ($pending, $complete): void {
            raises(RuntimeException::class, fn() => $save($complete));
            raises(RuntimeException::class, fn() => $save(array_replace($pending, ['operation' => 'other'])));
            same(null, $load()); $save($pending);
            raises(RuntimeException::class, fn() => $save(array_replace($complete, ['binding' => str_repeat('c', 64)])));
            same($pending, $load());
        });
    });
});

test('native journal torn receipt blocks load and overwrite', function (): void {
    nativeJournalFixture(function ($journal, $directory, $pending, $complete): void {
        $journal->withLock('import_1', 'menu', function ($load, $save) use ($directory, $pending, $complete): void {
            $save($pending); file_put_contents($directory . '/import_1.menu.complete.json', '{');
            raises(JsonException::class, fn() => $load());
            raises(JsonException::class, fn() => $save($complete));
            same('{', file_get_contents($directory . '/import_1.menu.complete.json'));
        });
    });
});

test('native journal rejects orphan receipt and expired callbacks', function (): void {
    nativeJournalFixture(function ($journal, $directory, $pending, $complete): void {
        [$load, $save] = $journal->withLock('import_1', 'menu', fn($load, $save) => [$load, $save]);
        raises(RuntimeException::class, fn() => $load());
        raises(RuntimeException::class, fn() => $save($pending));
        file_put_contents($directory . '/import_1.menu.complete.json', json_encode($complete));
        $journal->withLock('import_1', 'menu', function ($load): void { raises(RuntimeException::class, fn() => $load()); });
    });
});

test('native journal rejects concurrent cooperating writer', function (): void {
    nativeJournalFixture(function ($journal, $directory): void {
        $journal->withLock('import_1', 'menu', function () use ($directory): void {
            $code = 'require ' . var_export(dirname(__DIR__, 2) . '/src/lib_nicode_form_studio/autoload.php', true) . ';'
                . '$j = new \\Nicode\\FormStudio\\Migration\\NativeIntentJournal(' . var_export($directory, true) . ');'
                . 'try { $j->withLock("import_1", "menu", fn() => null); exit(1); }'
                . 'catch (RuntimeException $e) { echo $e->getMessage(); }';
            $process = proc_open([PHP_BINARY, '-r', $code], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
            if (!is_resource($process)) { throw new RuntimeException('Child unavailable'); }
            $out = stream_get_contents($pipes[1]); $err = stream_get_contents($pipes[2]);
            fclose($pipes[1]); fclose($pipes[2]); same(0, proc_close($process)); same('', $err);
            same('Native journal busy', $out);
        });
    });
});
