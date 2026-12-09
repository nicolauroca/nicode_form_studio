<?php
declare(strict_types=1);

/** Promote only the exact, tested prerelease bytes; never claim stable acceptance. */
require __DIR__ . '/build-development.php';
$version = $audit['version'];
if (!preg_match('/^[0-9]+\.[0-9]+\.[0-9]+-(?:alpha|beta|rc)\.[0-9]+$/D', $version)) { throw new RuntimeException('Candidate requires an explicit prerelease version.'); }
$hash = hash_file('sha256', $target); $evidence = [];
foreach (['product-acceptance-results.json' => 'sha256', 'expansion-acceptance-results.json' => 'package_sha256', 'starter-acceptance-results.json' => 'package_sha256', 'guidance-acceptance-results.json' => 'package_sha256', 'lifecycle-results.json' => 'package_sha256'] as $name => $key) {
    $path = $root . '/build/' . $name;
    $report = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
    if (($report[$key] ?? null) !== $hash || (isset($report['passed']) && $report['passed'] !== true)) { throw new RuntimeException('Candidate evidence is missing, failed or belongs to different bytes: ' . $name); }
    if ($name === 'lifecycle-results.json') {
        foreach (['same_version_update_preserved_history', 'preserve_reinstall', 'acl_denials_preserved', 'configuration_preserved', 'child_removal_blocked'] as $check) {
            if (($report[$check] ?? null) !== true) { throw new RuntimeException('Lifecycle evidence incomplete: ' . $check); }
        }
    }
    $evidence[$name] = hash_file('sha256', $path);
}
$repro = json_decode(file_get_contents($root . '/build/package-reproducibility-results.json'), true, flags: JSON_THROW_ON_ERROR);
if (($repro['passed'] ?? false) !== true || ($repro['archives']['pkg_nicode_form_studio.zip'] ?? '') !== $hash) { throw new RuntimeException('Reproducibility evidence does not match candidate.'); }
$php = json_decode(file_get_contents($root . '/build/php-test-results.json'), true, flags: JSON_THROW_ON_ERROR);
$js = json_decode(file_get_contents($root . '/build/js-test-results.json'), true, flags: JSON_THROW_ON_ERROR);
if (($php['failures'] ?? -1) !== 0 || !($php['joomla_integration'] ?? false) || !($js['success'] ?? false)) { throw new RuntimeException('Unit/integration checks are not green.'); }
$directory = $root . '/dist'; if (!is_dir($directory)) { mkdir($directory, 0770, true); }
$name = 'pkg_nicode_form_studio-' . $version . '.zip'; $path = $directory . '/' . $name;
if (is_file($path) && hash_file('sha256', $path) !== $hash) { throw new RuntimeException('Refusing to replace different bytes under the same candidate version.'); }
if (!copy($target, $path) || hash_file('sha256', $path) !== $hash) { throw new RuntimeException('Candidate copy failed integrity verification.'); }
file_put_contents($path . '.sha256', $hash . '  ' . $name . "\n");
file_put_contents($directory . '/candidate-' . $version . '.json', json_encode(['version' => $version, 'release' => false, 'phase' => 'beta', 'artifact' => $name, 'sha256' => $hash, 'tests' => ['php' => $php['tests'], 'javascript' => $js['tests']], 'evidence_sha256' => $evidence, 'scope' => 'Installation and user acceptance candidate. See docs/TEST_THIS_BUILD.md.'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n");
echo "Test candidate ready: $path\nSHA-256: $hash\n";
