<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/tools/check-lab-library.php';

test('lab provenance rejects stale missing and extra source without executing configuration', function (): void {
    $root = sys_get_temp_dir() . '/nfs-provenance-' . bin2hex(random_bytes(10));
    mkdir($root); mkdir($root . '/canonical'); mkdir($root . '/installed');
    foreach (['canonical', 'installed'] as $side) {
        mkdir($root . '/' . $side . '/src');
        file_put_contents($root . '/' . $side . '/autoload.php', '<?php throw new Exception("must not execute");');
        file_put_contents($root . '/' . $side . '/src/a.php', 'same');
    }
    try {
        $check = fn() => inspectLabLibrary($root . '/canonical', $root . '/installed');
        same(true, $check()['library_matches']);
        file_put_contents($root . '/installed/src/a.php', 'stale');
        file_put_contents($root . '/installed/src/legacy.php', 'extra');
        file_put_contents($root . '/canonical/src/new.php', 'new');
        $result = $check();
        same(false, $result['library_matches']);
        same(['src/a.php'], $result['changed']);
        same(['src/new.php'], $result['missing']);
        same(['src/legacy.php'], $result['extra']);
        same('stale', file_get_contents($root . '/installed/src/a.php'));
        same(false, $result['functional_acceptance']);
        raises(RuntimeException::class, fn() => inspectLabLibrary($root . '/absent', $root . '/installed'));
        same(false, inspectLabLibrary($root . '/canonical', $root . '/absent')['library_matches']);
    } finally {
        foreach (['canonical', 'installed'] as $side) {
            foreach (glob($root . '/' . $side . '/src/*') as $file) { unlink($file); }
            rmdir($root . '/' . $side . '/src'); unlink($root . '/' . $side . '/autoload.php'); rmdir($root . '/' . $side);
        }
        rmdir($root);
    }
});
