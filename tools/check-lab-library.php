<?php
declare(strict_types=1);
/** @package Nicode.joomla.formstudio */

// Read-only provenance gate. Never load configuration.php or bootstrap Joomla.
function inspectLabLibrary(string $canonical, string $installed): array
{
    $scan = static function (string $root): array {
        $files = [];
        foreach (['autoload.php', 'src'] as $entry) {
            $path = $root . '/' . $entry;
            if (is_link($path)) { throw new RuntimeException('Linked library entry is not accepted'); }
            if (is_file($path)) { $files[$entry] = hash_file('sha256', $path); continue; }
            if (!is_dir($path)) { continue; }
            foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST) as $file) {
                if ($file->isLink()) { throw new RuntimeException('Linked library entry is not accepted'); }
                if (!$file->isFile()) { continue; }
                $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
                $hash = hash_file('sha256', $file->getPathname());
                if ($hash === false) { throw new RuntimeException('Unreadable library file'); }
                $files[$relative] = $hash;
            }
        }
        ksort($files);
        return $files;
    };
    $canonical = rtrim(str_replace('\\', '/', $canonical), '/');
    $installed = rtrim(str_replace('\\', '/', $installed), '/');
    $expected = $scan($canonical); $actual = $scan($installed);
    if (!isset($expected['autoload.php']) || count($expected) < 2) { throw new RuntimeException('Canonical library missing'); }
    $missing = array_keys(array_diff_key($expected, $actual));
    $extra = array_keys(array_diff_key($actual, $expected));
    $changed = [];
    foreach (array_intersect_key($expected, $actual) as $name => $hash) {
        if ($actual[$name] !== $hash) { $changed[] = $name; }
    }
    return ['library_matches' => !$missing && !$extra && !$changed,
        'canonical_files' => count($expected), 'installed_files' => count($actual),
        'missing' => $missing, 'changed' => $changed, 'extra' => $extra,
        'functional_acceptance' => false,
        'scope' => 'Only library autoload.php and src bytes; not component/module installation, SQL schema, identity, ACL or HTTP.'];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    if ($argc !== 2) { fwrite(STDERR, "Usage: php tools/check-lab-library.php JOOMLA_ROOT\n"); exit(2); }
    try {
        $result = inspectLabLibrary(dirname(__DIR__) . '/src/lib_nicode_form_studio', $argv[1] . '/libraries/nicode_form_studio');
        echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n";
        exit($result['library_matches'] ? 0 : 1);
    } catch (Throwable $error) { fwrite(STDERR, "Library provenance could not be verified.\n"); exit(2); }
}
