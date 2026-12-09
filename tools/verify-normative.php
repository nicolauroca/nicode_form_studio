<?php
declare(strict_types=1);
$root = dirname(__DIR__);
$reference = $root . '/docs/nicode-studio/1.0.0';
$manifest = json_decode(file_get_contents($reference . '/MANIFEST.json'), true, flags: JSON_THROW_ON_ERROR);
if (($manifest['norm_version'] ?? null) !== '1.0.0') { throw new RuntimeException('Unexpected normative reference.'); }
foreach ($manifest['files'] as $entry) {
    $path = $entry['path'];
    if (str_starts_with($path, '/') || str_contains($path, '..') || str_contains($path, '\\')) { throw new RuntimeException('Unsafe reference path.'); }
    $file = $reference . '/' . $path;
    if (!is_file($file) || filesize($file) !== $entry['size'] || !hash_equals($entry['sha256'], hash_file('sha256', $file))) { throw new RuntimeException('Reference integrity failed: ' . $path); }
}
foreach (file($reference . '/SHA256SUMS.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
    if (!preg_match('/^([a-f0-9]{64})  (.+)$/D', $line, $match) || str_contains($match[2], '..') || str_starts_with($match[2], '/')) { throw new RuntimeException('Invalid checksum entry.'); }
    if (!hash_equals($match[1], hash_file('sha256', $reference . '/' . $match[2]))) { throw new RuntimeException('Checksum mismatch: ' . $match[2]); }
}
foreach (['images/isotipo-dark.svg' => 'logos/isotipo-dark.svg', 'fonts/Sora-variable.woff2' => 'fuentes/Sora-variable.woff2', 'fonts/OFL-Sora.txt' => 'fuentes/OFL-Sora.txt'] as $runtime => $original) {
    if (!hash_equals(hash_file('sha256', $reference . '/' . $original), hash_file('sha256', $root . '/src/com_nicode_form_studio/media/' . $runtime))) { throw new RuntimeException('Modified original runtime resource: ' . $runtime); }
}
echo count($manifest['files']) . " normative entries, checksum list and runtime originals verified.\n";
