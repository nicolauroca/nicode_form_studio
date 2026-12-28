<?php
declare(strict_types=1);
/** @package Nicode.joomla.formstudio */

// Explicit local integration probe, not a production health check or migration.
if ($argc !== 3 || $argv[2] !== '--local-database') {
    fwrite(STDERR, "Usage: php tools/check-lab-installation.php JOOMLA_ROOT --local-database\n"); exit(2);
}
try {
    $site = realpath($argv[1]);
    if ($site === false || !is_file($site . '/configuration.php')) { throw new RuntimeException(); }
    define('_JEXEC', 1);
    require_once $site . '/configuration.php';
    $config = new JConfig();
    if (!preg_match('/^127\.0\.0\.1(?::([0-9]+))?$/', $config->host, $host)) { throw new RuntimeException(); }
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $config->dbprefix)) { throw new RuntimeException(); }
    if ((bool) $config->mailonline) { throw new RuntimeException(); }
    $db = new mysqli('127.0.0.1', $config->user, $config->password, $config->db, (int) ($host[1] ?? 3306));
    $db->begin_transaction(MYSQLI_TRANS_START_READ_ONLY);
    $root = dirname(__DIR__);
    $expected = [];
    $absentLocales = [];
    $add = static function (string $source, string $target) use (&$expected): void {
        if (is_link($source)) { throw new RuntimeException(); }
        if (is_file($source)) { $expected[$target] = hash_file('sha256', $source); return; }
        if (!is_dir($source)) { throw new RuntimeException(); }
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS)) as $file) {
            if ($file->isLink()) { throw new RuntimeException(); }
            if ($file->isFile()) {
                $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($source) + 1));
                $expected[$target . '/' . $relative] = hash_file('sha256', $file->getPathname());
            }
        }
    };
    $extensions = [
        ['lib_nicode_form_studio', 'lib_nicode_form_studio.xml', 'libraries/nicode_form_studio'],
        ['com_nicode_form_studio', 'com_nicode_form_studio.xml', 'components/com_nicode_form_studio'],
        ['mod_nicode_form_studio', 'mod_nicode_form_studio.xml', 'modules/mod_nicode_form_studio'],
        ['plg_task_nicode_form_studio', 'nicode_form_studio.xml', 'plugins/task/nicode_form_studio'],
        ['plg_extension_nicode_form_studio', 'nicode_form_studio.xml', 'plugins/extension/nicode_form_studio'],
    ];
    foreach ($extensions as [$extension, $manifest, $target]) {
        $source = $root . '/src/' . $extension;
        $xml = simplexml_load_file($source . '/' . $manifest);
        if (!$xml) { throw new RuntimeException(); }
        $sections = [[$xml, $target, '']];
        if (isset($xml->administration)) { $sections[] = [$xml->administration, 'administrator/' . $target, 'administrator/']; }
        foreach ($sections as [$section, $destination, $client]) {
            foreach ($section->files as $group) {
                $folder = (string) $group['folder'];
                foreach ($group->children() as $entry) { $add($source . ($folder ? '/' . $folder : '') . '/' . $entry, $destination . '/' . $entry); }
            }
            foreach ($section->languages as $group) {
                $folder = (string) $group['folder'];
                foreach ($group->language as $entry) {
                    // Joomla installs plugin language files for the administrator,
                    // and skips global language folders that do not exist.
                    $languageClient = str_starts_with($extension, 'plg_') ? 'administrator/' : $client;
                    $languageFolder = $languageClient . 'language/' . $entry['tag'];
                    if (!is_dir($site . '/' . $languageFolder)) { $absentLocales[$languageFolder] = true; continue; }
                    $add($source . ($folder ? '/' . $folder : '') . '/' . $entry, $languageFolder . '/' . basename((string) $entry));
                }
            }
        }
        foreach ($xml->media as $group) {
            foreach ($group->children() as $entry) { $add($source . '/' . $group['folder'] . '/' . $entry, 'media/' . $group['destination'] . '/' . $entry); }
        }
    }
    $mismatches = [];
    foreach ($expected as $file => $hash) {
        if (!is_file($site . '/' . $file) || hash_file('sha256', $site . '/' . $file) !== $hash) { $mismatches[] = $file; }
    }
    $sql = file_get_contents($root . '/src/com_nicode_form_studio/administrator/sql/mysql/install.sql');
    preg_match_all('/CREATE TABLE IF NOT EXISTS `#__([^`]+)` \((.*?)\) ENGINE=/s', $sql, $tables, PREG_SET_ORDER);
    if (!$tables) { throw new RuntimeException(); }
    $schema = [];
    foreach ($tables as $table) {
        preg_match_all('/^\s+`([^`]+)`/m', $table[2], $columns);
        $actual = array_column($db->query('SHOW COLUMNS FROM `' . $config->dbprefix . $table[1] . '`')->fetch_all(MYSQLI_ASSOC), 'Field');
        $schema[$table[1]] = ['expected_columns' => count($columns[1]), 'missing_columns' => array_values(array_diff($columns[1], $actual))];
    }
    $rows = $db->query("SELECT name,type,element,folder,enabled,manifest_cache FROM `{$config->dbprefix}extensions` WHERE name LIKE '%nicode_form_studio%'")->fetch_all(MYSQLI_ASSOC);
    foreach ($rows as &$row) {
        $row['version'] = json_decode($row['manifest_cache'], true)['version'] ?? null;
        unset($row['manifest_cache']);
    }
    unset($row);
    $expectedNames = array_column($extensions, 0);
    $expectedNames[] = 'pkg_nicode_form_studio';
    $actualNames = array_column($rows, 'name');
    sort($expectedNames); sort($actualNames);
    $registrationsOk = $expectedNames === $actualNames;
    foreach ($rows as $row) {
        $manifestName = str_starts_with($row['name'], 'plg_') ? 'nicode_form_studio' : $row['name'];
        $manifest = simplexml_load_file($root . '/src/' . $row['name'] . '/' . $manifestName . '.xml');
        $registrationsOk = $registrationsOk && $manifest && $row['version'] === (string) $manifest->version;
    }
    $users = $db->query("SELECT id FROM `{$config->dbprefix}users` WHERE block=0")->fetch_all(MYSQLI_ASSOC);
    $db->rollback();
    define('JPATH_BASE', $site);
    require_once $site . '/includes/defines.php';
    require_once $site . '/includes/framework.php';
    $container = Joomla\CMS\Factory::getContainer();
    $container->alias('session', 'session.cli')
        ->alias(Joomla\CMS\Session\Session::class, 'session.cli')
        ->alias(Joomla\Session\Session::class, 'session.cli')
        ->alias(Joomla\Session\SessionInterface::class, 'session.cli');
    Joomla\CMS\Factory::$application = $container->get(Joomla\Console\Application::class);
    $factory = Joomla\CMS\Factory::getContainer()->get(Joomla\CMS\User\UserFactoryInterface::class);
    $identities = [];
    foreach ($users as $user) {
        $identity = $factory->loadUserById((int) $user['id']);
        $identities[] = ['id' => (int) $user['id'], 'module_create' => $identity->authorise('core.create', 'com_modules'), 'component_manage' => $identity->authorise('core.manage', 'com_nicode_form_studio')];
    }
    $guest = $factory->loadUserById(0);
    $guestCreate = $guest->authorise('core.create', 'com_modules');
    $schemaOk = !array_filter($schema, static fn(array $table): bool => (bool) $table['missing_columns']);
    $result = ['expected_runtime_files' => count($expected), 'mismatches' => $mismatches,
        'not_installed_locale_folders' => array_keys($absentLocales),
        'extension_registrations' => $rows, 'tables' => $schema, 'identities' => $identities,
        'guest_module_create' => $guestCreate, 'mail_disabled' => true,
        'probe_ok' => !$mismatches && $schemaOk && $registrationsOk && count($identities) === 1 && $identities[0]['module_create'] && $identities[0]['component_manage'] && !$guestCreate,
        'scope' => 'Expected manifest payload bytes, six registrations, required SQL column names and native administrator/guest ACL. Not full DDL equality, extra-file detection, restricted-user ACL, HTTP login, adapter or migration acceptance.',
        'functional_acceptance' => false];
    echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n";
    exit($result['probe_ok'] ? 0 : 1);
} catch (Throwable $error) {
    // No exception/configuration output: database diagnostics can contain credentials.
    fwrite(STDERR, "Local installation probe failed at line " . $error->getLine() . " in " . basename($error->getFile()) . "; no configuration details disclosed.\n"); exit(2);
}
