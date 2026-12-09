<?php
declare(strict_types=1);

// Expanded release acceptance. Requires the loopback/nonce mail-capture router.
// The dedicated fixture is checked before installing or changing configuration.
$root = dirname(__DIR__); $site = $root . '/build/brand-joomla';
require $site . '/configuration.php'; $configuration = new JConfig();
if ($configuration->db !== 'formstudio_brand_joomla' || $configuration->host !== '127.0.0.1:13367' || $configuration->dbprefix !== 'j6_') { throw new RuntimeException('Non-isolated product fixture.'); }
$package = realpath($argv[1] ?? $root . '/build/development-package/pkg_nicode_form_studio.zip');
if (!$package || !str_starts_with(str_replace('\\', '/', $package), str_replace('\\', '/', $root) . '/') || !str_ends_with($package, '.zip')) { throw new RuntimeException('Expected repository-built package.'); }
exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($site . '/cli/joomla.php') . ' extension:install --path=' . escapeshellarg($package) . ' --no-interaction', $installOutput, $installExit);
if ($installExit !== 0) { throw new RuntimeException('Product package installation failed.'); }
require $site . '/libraries/nicode_form_studio/autoload.php';
$pdo = new PDO('mysql:host=127.0.0.1;port=13367;dbname=formstudio_brand_joomla;charset=utf8mb4', $configuration->user, $configuration->password, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$auth = json_decode(file_get_contents($root . '/build/upload-test.json'), true, flags: JSON_THROW_ON_ERROR);
$jar = $root . '/build/product-cookie-' . bin2hex(random_bytes(6)) . '.txt';
$request = static function (string $path, ?array $post = null, string $failure = '') use ($jar, $auth): array {
    if (str_starts_with($path, 'http://127.0.0.1:13371/')) { $path = substr($path, strlen('http://127.0.0.1:13371')); }
    if (!str_starts_with($path, '/index.php') && !str_starts_with($path, '/administrator/index.php')) { throw new RuntimeException('Unexpected product route.'); }
    $ch = curl_init('http://127.0.0.1:13407' . $path);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 25, CURLOPT_PROXY => '', CURLOPT_HEADER => true, CURLOPT_COOKIEFILE => $jar, CURLOPT_COOKIEJAR => $jar, CURLOPT_HTTPHEADER => ['X-Test-Nonce: ' . $auth['nonce'], 'X-Test-Mail-Failure: ' . $failure]]);
    if ($post !== null) { curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query($post)]); }
    $raw = curl_exec($ch); if (!is_string($raw)) { throw new RuntimeException('Product fixture HTTP unavailable.'); }
    $size = curl_getinfo($ch, CURLINFO_HEADER_SIZE); $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE); curl_setopt($ch, CURLOPT_COOKIELIST, 'FLUSH');
    return ['status' => $status, 'body' => substr($raw, $size), 'headers' => substr($raw, 0, $size)];
};
$dom = static function (string $html): DOMXPath {
    $doc = new DOMDocument(); $old = libxml_use_internal_errors(true); try { $doc->loadHTML($html); } finally { libxml_clear_errors(); libxml_use_internal_errors($old); } return new DOMXPath($doc);
};
$assert = static function (bool $ok, string $message): void { if (!$ok) { throw new RuntimeException($message); } };
$checks = [1 => 'Exact package installed']; $formId = null; $layout = null; $imported = null; $token = '';
file_put_contents($root . '/build/product-mail-capture.jsonl', '');
$captures = static fn (): array => array_map(static fn ($line) => json_decode($line, true, flags: JSON_THROW_ON_ERROR), file($root . '/build/product-mail-capture.jsonl', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES));
$registrationForms = []; $userIds = [];
$originalUsers = $pdo->query("SELECT params FROM j6_extensions WHERE type='component' AND element='com_users'")->fetchColumn();
$updateUsers = static function(array $changes) use ($pdo, $originalUsers): void { $params = array_replace(json_decode($originalUsers, true), $changes); $q = $pdo->prepare("UPDATE j6_extensions SET params=? WHERE type='component' AND element='com_users'"); $q->execute([json_encode($params)]); };
try {
    $login = $request('/administrator/index.php'); $xp = $dom($login['body']); $post = [];
    foreach ($xp->query('//form[.//input[@name="username"]]//input[@type="hidden"]') as $input) { $post[$input->getAttribute('name')] = $input->getAttribute('value'); }
    $credentials = json_decode(file_get_contents($root . '/build/brand-joomla-test.json'), true, flags: JSON_THROW_ON_ERROR); $post['username'] = $credentials['username']; $post['passwd'] = $credentials['password']; unset($credentials);
    $login = $request('/administrator/index.php', $post); unset($post);
    $assert(in_array($login['status'], [302, 303], true), 'Product administrator login failed.');
    $page = $request('/administrator/index.php?option=com_nicode_form_studio&view=forms'); $node = $dom($page['body'])->query('//*[@data-nfs-admin]')->item(0);
    $assert($page['status'] === 200 && $node instanceof DOMElement, 'Product Administrator unavailable.'); $token = $node->getAttribute('data-csrf'); $checks[2] = 'Native Administrator session';
    $api = static function (string $task, ?array $payload = null, array $query = [], int $expected = 200) use ($request, $token, $assert): array {
        $response = $request('/administrator/index.php?' . http_build_query(['option' => 'com_nicode_form_studio', 'task' => $task, 'format' => 'json'] + $query), $payload === null ? null : ['payload' => json_encode($payload, JSON_THROW_ON_ERROR), $token => '1']);
        $data = json_decode($response['body'], true, flags: JSON_THROW_ON_ERROR);
        $assert($response['status'] === $expected && ($data['ok'] ?? null) === ($expected === 200), 'Product API ' . $task . ' failed: ' . $response['status'] . ' ' . json_encode($data));
        return $data['data'] ?? $data;
    };
    $readForm = static function(int $id) use ($request, $dom, $assert): array {
        $response = $request('/index.php?option=com_nicode_form_studio&view=form&id=' . $id);
        $xp = $dom($response['body']); $node = $xp->query('//form[@data-nfs-form]')->item(0);
        $assert($response['status'] === 200 && $node instanceof DOMElement, 'Registration public form unavailable.');
        $post = []; foreach ($xp->query('.//input[@type="hidden"]', $node) as $input) { $post[$input->getAttribute('name')] = $input->getAttribute('value'); }
        return ['action' => $node->getAttribute('action'), 'post' => $post];
    };
    $submit = static function(array $form, array $values) use ($request): array {
        $response = $request($form['action'], $form['post'] + ['format' => 'json', 'nfs' => $values, 'formstudio_captcha' => 'fixture-valid']);
        return json_decode($response['body'], true, flags: JSON_THROW_ON_ERROR);
    };
    $mailDraft = $api('form.create', ['name' => 'Simulation QA', 'alias' => 'simulation-qa-' . bin2hex(random_bytes(5)), 'starter' => 'contact-simple', 'locale' => 'en-GB', 'recipient' => 'team@example.test']);
    $mailId = $mailDraft['id']; $registrationForms[] = $mailId;
    $record = $api('form.record', query:['id' => $mailId]); $draft = $record['draft']; $ids = array_column($draft['fields'], 'uuid', 'name');
    $draft['actions'][0]['config']['email_format'] = 'html'; $draft['actions'][0]['config']['body_html'] = '<p>{{response.summary}}</p>';
    $draft['actions'][0]['condition'] = ['field' => $ids['full_name'], 'operator' => 'equals', 'value' => 'Test'];
    $revision = $api('form.save', ['id' => $mailId, 'revision' => $mailDraft['revision'], 'draft' => $draft])['revision'];
    $sample = []; foreach ($draft['fields'] as $field) { $sample[$field['uuid']] = $field['type'] === 'email' ? 'sample@example.test' : ($field['name'] === 'full_name' ? 'Test' : '<script>fictional</script>'); }
    $mailBefore = count($captures());
    $tested = $api('form.test', ['id' => $mailId, 'revision' => $revision, 'values' => $sample]);
    $assert($tested['valid'] && $tested['actions'][0]['state'] === 'planned' && str_contains($tested['actions'][0]['content']['body_html'], '&lt;script&gt;fictional&lt;/script&gt;') && count($captures()) === $mailBefore, 'Email simulation escaped values or no-delivery boundary failed.');
    $sample[$ids['full_name']] = 'Skip'; $tested = $api('form.test', ['id' => $mailId, 'revision' => $revision, 'values' => $sample]);
    $assert($tested['actions'][0]['state'] === 'skipped', 'Simulated condition ignored.');
    $rejected = $request('/administrator/index.php?option=com_nicode_form_studio&task=form.test&format=json', ['payload' => json_encode(['id' => $mailId, 'revision' => $revision, 'values' => $sample])]);
    $assert($rejected['status'] === 403, 'Test endpoint accepted missing CSRF.');
    $checks[] = 'Email simulation escapes submitted HTML, honors conditions, sends nothing and requires CSRF';
    foreach ([0, 1, 2] as $activation) {
        $updateUsers(['allowUserRegistration' => 1, 'useractivation' => $activation, 'new_usertype' => 2, 'sendpassword' => 0, 'mail_to_admin' => 0, 'captcha' => '']);
        $created = $api('form.create', ['name' => 'Expansion registration QA', 'alias' => 'registration-qa-' . bin2hex(random_bytes(5)), 'starter' => 'joomla-registration', 'locale' => 'en-GB']);
        $id = $created['id']; $registrationForms[] = $id;
        $record = $api('form.record', query:['id' => $id]); $draft = $record['draft'];
        $draft['security'] = ['captcha' => ['mode' => 'provider', 'provider' => 'fixture-product-captcha'], 'minimum_seconds' => 0, 'rate_limit' => 1000];
        $revision = $api('form.save', ['id' => $id, 'revision' => $created['revision'], 'draft' => $draft])['revision'];
        $ids = array_column($draft['fields'], 'uuid', 'name'); $username = 'nfs-qa-' . bin2hex(random_bytes(6));
        $password = 'QA-Password-42!' . bin2hex(random_bytes(8));
        $values = [$ids['full_name'] => 'Synthetic QA User', $ids['username'] => $username, $ids['email'] => $username . '@example.test', $ids['password'] => $password, $ids['password_confirm'] => $password];
        $beforeUsers = (int) $pdo->query('SELECT COUNT(*) FROM j6_users')->fetchColumn();
        $beforeSubmissions = (int) $pdo->query('SELECT COUNT(*) FROM j6_nicode_form_studio_submissions')->fetchColumn();
        $test = $api('form.test', ['id' => $id, 'revision' => $revision, 'values' => $values, 'locale' => 'en-GB']);
        $assert($test['compiled'] && $test['valid'] && $test['actions'][0]['state'] === 'planned', 'Read-only registration simulation failed.');
        $assert((int) $pdo->query('SELECT COUNT(*) FROM j6_users')->fetchColumn() === $beforeUsers && (int) $pdo->query('SELECT COUNT(*) FROM j6_nicode_form_studio_submissions')->fetchColumn() === $beforeSubmissions, 'Simulation wrote accounts or submissions.');
        $api('form.test', ['id' => $id, 'revision' => $revision - 1, 'values' => $values], expected:409);
        $invalid = $values; $invalid[$ids['email']] = 'invalid';
        $test = $api('form.test', ['id' => $id, 'revision' => $revision, 'values' => $invalid]);
        $assert(!$test['valid'] && $test['actions'][0]['state'] === 'blocked', 'Simulation skipped validation.');
        $published = $api('form.publish', ['id' => $id, 'revision' => $revision]);
        $form = $readForm($id); $result = $submit($form, $values);
        $assert(($result['processed'] ?? false), 'Native registration failed: ' . json_encode($result));
        $query = $pdo->prepare('SELECT id, block, activation, password FROM j6_users WHERE username=?'); $query->execute([$username]); $user = $query->fetch(PDO::FETCH_ASSOC);
        $assert($user !== false, 'Native user missing.'); $userIds[] = (int) $user['id'];
        $assert((int) $user['block'] === ($activation === 0 ? 0 : 1), 'Native activation policy lost.');
        $assert($user['password'] !== $password, 'Password stored as plaintext.');
        $groups = $pdo->query('SELECT group_id FROM j6_user_usergroup_map WHERE user_id=' . (int) $user['id'])->fetchAll(PDO::FETCH_COLUMN);
        $assert(array_map('intval', $groups) === [2], 'Registration granted unexpected groups.');
        $query = $pdo->prepare('SELECT id, canonical_payload FROM j6_nicode_form_studio_submissions WHERE uuid=?'); $query->execute([$result['reference']]); $submission = $query->fetch(PDO::FETCH_ASSOC);
        $assert(!str_contains($submission['canonical_payload'], $password), 'Password leaked into response history.');
        $beforeReplay = count($captures()); $replayed = $submit($form, $values);
        $assert(($replayed['reference'] ?? '') === $result['reference'] && count($captures()) === $beforeReplay, 'Replay repeated account creation or mail.');
        $duplicate = $submit($readForm($id), $values);
        $assert(!($duplicate['processed'] ?? false), 'Duplicate username accepted.');
        $badPassword = $values; $badPassword[$ids['username']] .= '-mismatch'; $badPassword[$ids['email']] = $badPassword[$ids['username']] . '@example.test'; $badPassword[$ids['password_confirm']] = 'different';
        $assert(!($submit($readForm($id), $badPassword)['processed'] ?? false), 'Mismatched password accepted.');
        $updateUsers(['allowUserRegistration' => 0]);
        $blocked = $values; $blocked[$ids['username']] .= '-disabled'; $blocked[$ids['email']] = $blocked[$ids['username']] . '@example.test';
        $assert(!($submit($readForm($id), $blocked)['processed'] ?? false), 'Disabled native registration bypassed.');
        $assignees = $api('submission.assignees', query:['form_id' => $id]);
        $assert(count($assignees) > 0, 'No eligible assignment users.'); $assignee = (int) $assignees[0]['id'];
        $api('submission.assign', ['form_id' => $id, 'id' => (int) $submission['id'], 'expected' => 0, 'assigned_to' => $assignee]);
        $detail = $api('submission.record', query:['form_id' => $id, 'id' => $submission['id']]);
        $assert($detail['assigned_to'] === $assignee && $detail['assignee_name'] !== '', 'Assignment did not persist.');
        $filtered = $api('submission.search', query:['query' => json_encode(['filters' => ['form_id' => $id, 'assigned_to' => $assignee]])]);
        $assert(count($filtered['rows']) === 1 && (int) $filtered['rows'][0]['id'] === (int) $submission['id'], 'Assignment search failed.');
        $unassigned = $api('submission.search', query:['query' => json_encode(['filters' => ['form_id' => $id, 'assigned_to' => 0]])]);
        $assert(!in_array((string) $submission['id'], array_map('strval', array_column($unassigned['rows'], 'id')), true), 'Unassigned filter leaked assigned response.');
        $api('submission.assign', ['form_id' => $id, 'id' => (int) $submission['id'], 'expected' => 0, 'assigned_to' => 0], expected:409);
        $api('submission.assign', ['form_id' => $id, 'id' => (int) $submission['id'], 'expected' => $assignee, 'assigned_to' => (int) $user['id']], expected:403);
        $api('submission.assign', ['form_id' => $id, 'id' => (int) $submission['id'], 'expected' => $assignee, 'assigned_to' => 0]);
        $editor = $request('/administrator/index.php?option=com_nicode_form_studio&view=editor&id=' . $id);
        file_put_contents($root . '/build/expansion-editor.html', $editor['body']);
        $checks[] = 'Registration activation ' . $activation . ', password privacy, replay, disabled registration, duplicate rejection, read-only simulation and assignment concurrency/ACL';
    }
    file_put_contents($root . '/build/expansion-acceptance-results.json', json_encode(['passed' => true, 'checks' => $checks, 'package_sha256' => hash_file('sha256', $package)], JSON_PRETTY_PRINT));
    echo "Expanded native acceptance passed. Mail captured locally; no external delivery.\n";
} finally {
    $q = $pdo->prepare("UPDATE j6_extensions SET params=? WHERE type='component' AND element='com_users'"); $q->execute([$originalUsers]);
    foreach ($registrationForms as $id) { $pdo->exec("UPDATE j6_nicode_form_studio_forms SET state='unpublished' WHERE id=" . (int) $id); }
    foreach ($userIds as $id) { $pdo->exec('UPDATE j6_users SET block=1 WHERE id=' . (int) $id); }
    if (is_file($jar)) { unlink($jar); }
}
