<?php
declare(strict_types=1);
// Package: Nicode.joomla.formstudio. Loopback-only installed-product boundary probe.
// Credentials arrive through stdin from the local lab helper, never arguments/logs.
$site = realpath($argv[1] ?? '');
if (!$site || !is_file($site . '/configuration.php')) { throw new RuntimeException('Missing isolated site.'); }
require $site . '/configuration.php';
$configuration = new JConfig();
if ($configuration->db !== 'form_canonical' || $configuration->host !== '127.0.0.1:33128' || $configuration->live_site !== 'http://127.0.0.1:8798') { throw new RuntimeException('Refusing non-canonical isolated site.'); }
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
try {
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
    $credentials = json_decode(stream_get_contents(STDIN), true, 512, JSON_THROW_ON_ERROR);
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
    echo json_encode(['passed' => true, 'guest_excluded' => true, 'native_login' => true, 'authenticated_list' => true, 'rejected_requests' => $checks, 'application_counts_unchanged' => true, 'migration_endpoint_tested' => false, 'delegated_http_tested' => false], JSON_THROW_ON_ERROR) . "\n";
} finally { if (is_file($jar)) { unlink($jar); } }
