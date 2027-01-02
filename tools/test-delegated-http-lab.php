<?php
declare(strict_types=1);
// Package: Nicode.joomla.formstudio. Loopback-only installed-product boundary probe.
// Disposable delegated identity; generated password never leaves this process.
$site = realpath($argv[1] ?? '');
if (!$site || !is_file($site . '/configuration.php')) { throw new RuntimeException('Missing isolated site.'); }
if (($argv[2] ?? '') !== '--isolated-write') { throw new RuntimeException('Explicit disposable write required.'); }
require $site . '/configuration.php';
$configuration = new JConfig();
if ($configuration->db !== 'form_canonical' || $configuration->host !== '127.0.0.1:33128' || $configuration->live_site !== 'http://127.0.0.1:8798' || $configuration->mailonline) { throw new RuntimeException('Refusing non-canonical isolated site.'); }
$base = 'http://127.0.0.1:8798/administrator/index.php';
$jar = tempnam(sys_get_temp_dir(), 'nfs-http-');
if ($jar === false) { throw new RuntimeException('Cannot create private cookie jar.'); }
$request = static function (string $url, ?array $post = null) use ($jar): array {
    if (!str_starts_with($url, 'http://127.0.0.1:8798/administrator/index.php')) { throw new RuntimeException('Unexpected administrator destination.'); }
    $handle = curl_init($url);
    curl_setopt_array($handle, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 20, CURLOPT_COOKIEJAR => $jar, CURLOPT_COOKIEFILE => $jar, CURLOPT_PROXY => '', CURLOPT_HEADER => true]);
    if ($post !== null) { curl_setopt($handle, CURLOPT_POST, true); curl_setopt($handle, CURLOPT_POSTFIELDS, http_build_query($post)); }
    $raw = curl_exec($handle);
    if (!is_string($raw)) { throw new RuntimeException('Administrator HTTP connection failed.'); }
    $offset = curl_getinfo($handle, CURLINFO_HEADER_SIZE); $status = curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
    curl_setopt($handle, CURLOPT_COOKIELIST, 'FLUSH');
    return ['status' => $status, 'headers' => substr($raw, 0, $offset), 'body' => substr($raw, $offset)];
};
$dom = static function (string $html): DOMXPath {
    $document = new DOMDocument(); $before = libxml_use_internal_errors(true);
    try { $document->loadHTML($html); } finally { libxml_clear_errors(); libxml_use_internal_errors($before); }
    return new DOMXPath($document);
};
$assert = static function (bool $condition, string $message): void { if (!$condition) { throw new RuntimeException($message); } };
$savedRules = []; $delegatedGroup = null; $userId = 0;
try {
    define('_JEXEC', 1); define('JPATH_BASE', $site);
    require $site . '/includes/defines.php'; require $site . '/includes/framework.php';
    $container = Joomla\CMS\Factory::getContainer();
    $container->alias('session', 'session.cli')->alias(Joomla\CMS\Session\Session::class, 'session.cli')
        ->alias(Joomla\Session\Session::class, 'session.cli')->alias(Joomla\Session\SessionInterface::class, 'session.cli');
    Joomla\CMS\Factory::$application = $container->get(Joomla\Console\Application::class);
    $db = $container->get(Joomla\Database\DatabaseInterface::class);
    $tag = 'nfs-http-delegate-' . bin2hex(random_bytes(6));
    $delegatedGroup = new Joomla\CMS\Table\Usergroup($db);
    $delegatedGroup->title = $tag; $delegatedGroup->parent_id = 2;
    $assert($delegatedGroup->check() && $delegatedGroup->store(), 'Group creation failed.');
    $gid = (int) $delegatedGroup->id;
    $password = bin2hex(random_bytes(24));
    $user = (object) ['name'=>$tag, 'username'=>$tag, 'email'=>$tag.'@example.invalid',
        'password'=>Joomla\CMS\User\UserHelper::hashPassword($password), 'block'=>0, 'sendEmail'=>0,
        'registerDate'=>gmdate('Y-m-d H:i:s'), 'params'=>'{}'];
    $db->insertObject('#__users', $user, 'id'); $userId = (int) $user->id;
    $mapping = (object) ['user_id'=>$userId, 'group_id'=>$gid]; $db->insertObject('#__user_usergroup_map', $mapping);
    $changeRules = static function (string $name, array $actions) use ($db, $gid, &$savedRules): void {
        $asset = $db->setQuery('SELECT id,rules FROM #__assets WHERE name='.$db->quote($name))->loadObject();
        if (!$asset) { throw new RuntimeException('Missing asset.'); }
        $savedRules[(int)$asset->id] ??= $asset->rules;
        $rules = json_decode($asset->rules, true, flags: JSON_THROW_ON_ERROR);
        foreach ($actions as $action=>$value) { $rules[$action][(string)$gid] = $value; }
        $db->setQuery('UPDATE #__assets SET rules='.$db->quote(json_encode($rules, JSON_THROW_ON_ERROR)).' WHERE id='.(int)$asset->id)->execute();
        Joomla\CMS\Access\Access::clearStatics();
    };
    $changeRules('root.1', ['core.login.admin'=>true]);
    $changeRules('com_nicode_form_studio', ['core.manage'=>true]);
    $delegate = $container->get(Joomla\CMS\User\UserFactoryInterface::class)->loadUserById($userId);
    $assert(!$delegate->authorise('core.admin') && $delegate->authorise('core.manage','com_nicode_form_studio'), 'Invalid delegated permissions.');
    $pdo = new PDO('mysql:host=127.0.0.1;port=33128;dbname=form_canonical', $configuration->user, $configuration->password, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $snapshot = static function () use ($pdo, $configuration): array {
        $result = [];
        foreach (['forms', 'form_versions', 'submissions', 'action_runs', 'jobs', 'audit_log'] as $table) {
            $result[$table] = $pdo->query('SELECT COUNT(*) AS total, MAX(id) AS last_id FROM ' . $configuration->dbprefix . 'nicode_form_studio_' . $table)->fetch(PDO::FETCH_ASSOC);
        }
        return $result;
    };
    $before = $snapshot();
    $login = $request($base . '?option=com_nicode_form_studio');
    $assert(!str_contains($login['body'], 'data-nfs-admin'), 'Guest reached administrator.');
    $xpath = $dom($login['body']); $post = [];
    foreach ($xpath->query('//form[.//input[@name="username"]]//input[@type="hidden"]') as $input) { $post[$input->getAttribute('name')] = $input->getAttribute('value'); }
    $credentials = ['admin_user'=>$tag, 'admin_password'=>$password]; unset($password);
    $post['username'] = $credentials['admin_user']; $post['passwd'] = $credentials['admin_password'];
    unset($credentials);
    $loginResult = $request($base, $post); unset($post);
    $assert(in_array($loginResult['status'], [302, 303], true), 'Native login failed.');
    $page = $request($base . '?option=com_nicode_form_studio&view=forms');
    $section = $dom($page['body'])->query('//*[@data-nfs-admin]')->item(0);
    $assert($page['status'] === 200 && $section instanceof DOMElement, 'Authenticated form list failed.');
    $token = $section->getAttribute('data-csrf');
    $assert($token !== '' && str_contains(strtolower($page['headers']), 'no-store'), 'Missing CSRF/cache boundary.');
    $checks = 0;
    foreach (['form.create', 'form.save', 'form.applyPermissions'] as $task) {
        $url = $base . '?' . http_build_query(['option' => 'com_nicode_form_studio', 'task' => $task, 'format' => 'json']);
        foreach ([[], [$token => '0'], [$token => ['1']]] as $fields) {
            $response = $request($url, ['payload' => '{}'] + $fields);
            $decoded = json_decode($response['body'], true, flags: JSON_THROW_ON_ERROR);
            $assert($response['status'] === 403 && ($decoded['error'] ?? '') === 'session_error', 'Invalid CSRF reached action.');
            $checks++;
        }
        $response = $request($url . '&' . urlencode($token) . '=1');
        $decoded = json_decode($response['body'], true, flags: JSON_THROW_ON_ERROR);
        $assert($response['status'] === 405 && ($decoded['error'] ?? '') === 'method_not_allowed', 'GET reached mutation.');
        $checks++;
    }
    $assert($snapshot() === $before, 'Rejected requests changed application row counts.');
    $changeRules('com_nicode_form_studio', ['core.manage'=>false]);
    $deniedPage = $request($base . '?option=com_nicode_form_studio&view=forms');
    $assert($deniedPage['status'] === 403 && !str_contains($deniedPage['body'], 'data-nfs-admin'), 'Revoked delegate still reaches component.');
    $assert($snapshot() === $before, 'Revoked request changed application counts.');
    $changeRules('com_nicode_form_studio', ['core.manage'=>true]);
    $restored = $request($base . '?option=com_nicode_form_studio&view=forms');
    $assert($restored['status'] === 200 && str_contains($restored['body'], 'data-nfs-admin'), 'Restored permission did not restore access.');
    $result = json_encode(['passed' => true, 'guest_excluded' => true, 'native_login' => true, 'authenticated_list' => true, 'rejected_requests' => $checks, 'application_counts_unchanged' => true, 'migration_endpoint_tested' => false, 'delegated_http_tested' => true, 'not_superadmin' => true, 'revoked_component_access_denied' => true, 'restored_access_verified' => true, 'fixture_cleanup_verified' => true], JSON_THROW_ON_ERROR) . "\n";
} finally {
    if (isset($db)) {
        foreach ($savedRules as $assetId=>$rules) {
            $db->setQuery('UPDATE #__assets SET rules='.$db->quote($rules).' WHERE id='.$assetId)->execute();
            $assert($db->setQuery('SELECT rules FROM #__assets WHERE id='.$assetId)->loadResult() === $rules, 'Rules restoration failed.');
        }
        if ($userId) {
            $db->setQuery('DELETE FROM #__session WHERE userid='.$userId)->execute();
            $db->setQuery('DELETE FROM #__user_usergroup_map WHERE user_id='.$userId)->execute();
            $db->setQuery('DELETE FROM #__users WHERE id='.$userId)->execute();
            $assert((int)$db->setQuery('SELECT COUNT(*) FROM #__users WHERE id='.$userId)->loadResult() === 0, 'User cleanup failed.');
        }
        if ($delegatedGroup && $delegatedGroup->id) { $assert($delegatedGroup->delete((int)$delegatedGroup->id), 'Group cleanup failed.'); }
        Joomla\CMS\Access\Access::clearStatics();
    }
    if (is_file($jar)) { unlink($jar); }
}

echo $result;
