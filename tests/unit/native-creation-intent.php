<?php
declare(strict_types=1);

use Nicode\FormStudio\Migration\NativeCreationIntent;
use Nicode\FormStudio\Migration\NativeIntentJournal;

function nativeCreationFixture(Closure $body): void {
    $directory = sys_get_temp_dir() . '/nfs-creation-' . bin2hex(random_bytes(12));
    mkdir($directory, 0700);
    try { $body(new NativeIntentJournal($directory), $directory); }
    finally { foreach (glob($directory . '/*') as $file) { unlink($file); } rmdir($directory); }
}

test('native creation reuses verified receipt and rejects changed binding or object', function (): void {
    nativeCreationFixture(function ($journal): void {
        $count = 0; $row = ['id' => 17, 'title' => 'Original', 'published' => 0];
        $create = function () use (&$count): int { $count++; return 17; };
        $fetch = function ($id) use (&$row): array { same(17, $id); return $row; };
        $run = fn($spec) => NativeCreationIntent::runJournal($journal, 'import_1', 'menu', $spec, $create, $fetch);
        $receipt = $run(['form' => 5]); same('complete', $receipt['state']);
        same($receipt, $run(['form' => 5])); same(1, $count);
        raises(RuntimeException::class, fn() => $run(['form' => 6]));
        $row['title'] = 'Edited externally';
        raises(RuntimeException::class, fn() => $run(['form' => 5])); same(1, $count);
    });
});

test('native creation failure leaves uncertain intent and never calls create again', function (): void {
    nativeCreationFixture(function ($journal): void {
        $count = 0;
        $create = function () use (&$count): int { $count++; throw new RuntimeException('Creation outcome unknown'); };
        $run = fn() => NativeCreationIntent::runJournal($journal, 'import_1', 'module', ['form' => 5], $create, fn() => null);
        raises(RuntimeException::class, $run); raises(RuntimeException::class, $run); same(1, $count);
        $journal->withLock('import_1', 'module', function ($load): void { same('pending', $load()['state']); });
    });
});

test('native creation journal failure prevents side effect and missing created row blocks retry', function (): void {
    nativeCreationFixture(function ($journal, $directory): void {
        file_put_contents($directory . '/broken.menu.pending.json', '{');
        $count = 0; $create = function () use (&$count): int { $count++; return 17; };
        raises(JsonException::class, fn() => NativeCreationIntent::runJournal($journal, 'broken', 'menu', ['form' => 5], $create, fn() => null));
        same(0, $count);
        $run = fn() => NativeCreationIntent::runJournal($journal, 'import_1', 'menu', ['form' => 5], $create, fn() => null);
        raises(RuntimeException::class, $run); raises(RuntimeException::class, $run); same(1, $count);
    });
});

test('native creation terminated process leaves side effect and blocks duplicate after restart', function (): void {
    nativeCreationFixture(function ($journal, $directory): void {
        $code = 'require ' . var_export(dirname(__DIR__, 2) . '/src/lib_nicode_form_studio/autoload.php', true) . ';'
            . '$directory = ' . var_export($directory, true) . ';'
            . '$journal = new \\Nicode\\FormStudio\\Migration\\NativeIntentJournal($directory);'
            . '\\Nicode\\FormStudio\\Migration\\NativeCreationIntent::runJournal($journal,"import_1","menu",["form"=>5],'
            . 'function() use($directory) { $f=fopen($directory."/object.json","xb"); fwrite($f,"{\"id\":17}"); fflush($f); fsync($f); fclose($f); file_put_contents($directory."/ready", "1"); fgets(STDIN); return 17; },'
            . 'fn($id)=>["id"=>$id]);';
        $process = proc_open([PHP_BINARY, '-r', $code], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        if (!is_resource($process)) { throw new RuntimeException('Child unavailable'); }
        try {
            // Poll an owned child's durable side effect; bound the test even if it fails before signalling.
            $deadline = microtime(true) + 10;
            while (!is_file($directory . '/ready') && microtime(true) < $deadline && proc_get_status($process)['running']) { usleep(10000); clearstatcache(); }
            same(true, is_file($directory . '/ready'));
            same(['id' => 17], json_decode(file_get_contents($directory . '/object.json'), true));
            same(true, proc_terminate($process, 9));
        } finally {
            if (proc_get_status($process)['running']) { proc_terminate($process, 9); }
            foreach ($pipes as $pipe) { fclose($pipe); } proc_close($process);
        }
        same(false, is_file($directory . '/import_1.menu.complete.json'));
        $count = 0;
        $create = function () use (&$count): int { $count++; return 18; };
        try {
            NativeCreationIntent::runJournal(new NativeIntentJournal($directory), 'import_1', 'menu', ['form' => 5], $create, fn($id) => ['id' => $id]);
            throw new LogicException('Uncertain operation was accepted');
        } catch (RuntimeException $error) { same('Uncertain native creation: automatic retry forbidden', $error->getMessage()); }
        same(0, $count);
        same(['id' => 17], json_decode(file_get_contents($directory . '/object.json'), true));
    });
});
