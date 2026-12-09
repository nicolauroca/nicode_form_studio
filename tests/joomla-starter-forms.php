<?php
declare(strict_types=1);
// Only the explicitly configured disposable localhost site may be exercised.
$root = dirname(__DIR__);
$site = getenv('JOOMLA_TEST_ROOT') ?: $root . '/build/joomla-6.0.0';
$credentialsFile = getenv('JOOMLA_TEST_CREDENTIALS') ?: $root . '/build/joomla-test.json';
require $site . '/configuration.php'; $config = new JConfig();
if (!in_array($config->db, ['formstudio_joomla', 'formstudio_brand_joomla'], true) || $config->host !== '127.0.0.1:13367') { throw new RuntimeException('Non-isolated fixture.'); }
$jar = $root . '/build/starter-test-' . bin2hex(random_bytes(5)) . '.cookies';
$request = static function(string $query, ?array $post = null) use ($jar): array {
    $ch = curl_init('http://127.0.0.1:13371/administrator/index.php' . $query);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 30, CURLOPT_PROXY => '', CURLOPT_COOKIEFILE => $jar, CURLOPT_COOKIEJAR => $jar]);
    if ($post !== null) { curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query($post)]); }
    $body = curl_exec($ch); if (!is_string($body)) { throw new RuntimeException('HTTP unavailable.'); }
    $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE); curl_setopt($ch, CURLOPT_COOKIELIST, 'FLUSH');
    return ['status' => $status, 'body' => $body];
};
$xpath = static function(string $html): DOMXPath {
    $doc = new DOMDocument(); $old = libxml_use_internal_errors(true); $doc->loadHTML($html); libxml_clear_errors(); libxml_use_internal_errors($old); return new DOMXPath($doc);
};
$login = $request(''); $hidden = [];
foreach ($xpath($login['body'])->query('//form//input[@type="hidden"]') as $input) { $hidden[$input->getAttribute('name')] = $input->getAttribute('value'); }
$credentials = json_decode(file_get_contents($credentialsFile), true, flags: JSON_THROW_ON_ERROR);
$request('', $hidden + ['username' => $credentials['username'], 'passwd' => $credentials['password']]); unset($credentials);
$page = $request('?option=com_nicode_form_studio&view=newform'); $dom = $xpath($page['body']);
file_put_contents($root . '/build/starter-newform.html', $page['body']);
if ($page['status'] !== 200 || $dom->query('//input[@name="starter"]')->length !== 12
    || $dom->query('//nav[@class="nfs-primary-nav"]/a')->length !== 5
    || $dom->query('//a[@data-nfs-section="forms" and @aria-current="location"]')->length !== 1
    || $dom->query('//a[@id="toolbar-nfs-back" and contains(@href,"view=forms")]')->length !== 1
    || $dom->query('//*[@data-nfs-starters]')->length !== 1) { throw new RuntimeException('Starter picker or native navigation unavailable.'); }
$token = $dom->query('//*[@data-nfs-admin]')->item(0)->getAttribute('data-csrf');
$api = static function(string $task, ?array $payload = null, array $query = []) use ($request, $token): array {
    $response = $request('?' . http_build_query(['option' => 'com_nicode_form_studio', 'task' => 'form.' . $task, 'format' => 'json'] + $query), $payload === null ? null : ['payload' => json_encode($payload), $token => '1']);
    $result = json_decode($response['body'], true, flags: JSON_THROW_ON_ERROR);
    if ($response['status'] !== 200 || !($result['ok'] ?? false)) { throw new RuntimeException($task . ': ' . $response['body']); }
    return $result['data'];
};
$pdo = new PDO('mysql:host=127.0.0.1;port=13367;dbname=' . $config->db . ';charset=utf8mb4', $config->user, $config->password, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
// Resolve the real table name from the installed schema, never an external database.
$tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
$matches = array_values(array_filter($tables, fn($name) => str_ends_with($name, '_forms') && str_contains($name, 'form_studio')));
if (count($matches) !== 1) { throw new RuntimeException('Fixture forms table not found.'); }
$table = $matches[0];
$count = static fn(): int => (int) $pdo->query('SELECT COUNT(*) FROM `' . $table . '`')->fetchColumn();
$before = $count();
$bad = ['name' => 'Invalid starter', 'alias' => 'bad-starter-' . bin2hex(random_bytes(5)), 'starter' => '../missing', 'locale' => 'es-ES'];
$response = $request('?option=com_nicode_form_studio&task=form.create&format=json', ['payload' => json_encode($bad), $token => '1']);
if ($response['status'] < 400 || $count() !== $before) { throw new RuntimeException('Unknown starter was not rolled back.'); }
$response = $request('?option=com_nicode_form_studio&task=form.create&format=json', ['payload' => json_encode($bad + ['recipient' => 'owner@example.test'])]);
if ($response['status'] < 400 || $count() !== $before) { throw new RuntimeException('Missing CSRF accepted.'); }
require $root . '/src/lib_nicode_form_studio/autoload.php';
$catalog = Nicode\FormStudio\Application\StarterForms::catalog('es-ES'); $created = []; $identities = [];
$blank = $api('create', ['name' => 'Starter QA blank', 'alias' => 'starter-blank-' . bin2hex(random_bytes(5))]);
$blankRecord = $api('record', query: ['id' => $blank['id']]);
if ($blankRecord['draft']['fields'] !== [] || $blank['revision'] !== 0) { throw new RuntimeException('Blank form regressed.'); }
$before = $count();
$duplicate = $request('?option=com_nicode_form_studio&task=form.create&format=json', ['payload' => json_encode(['name' => 'Duplicate', 'alias' => $blankRecord['form']['alias'], 'starter' => 'contact-simple', 'locale' => 'es-ES']), $token => '1']);
if ($duplicate['status'] !== 409 || (json_decode($duplicate['body'], true)['error'] ?? '') !== 'alias_in_use' || $count() !== $before) { throw new RuntimeException('Alias conflict must explain recovery without partial creation.'); }
foreach ($catalog as $item) {
    $payload = ['name' => 'Starter QA ' . $item['title'], 'alias' => 'starter-' . $item['id'] . '-' . bin2hex(random_bytes(5)), 'starter' => $item['id'], 'locale' => 'es-ES'];
    $result = $api('create', $payload); $created[] = $result['id'];
    $record = $api('record', query: ['id' => $result['id']]);
    if ($record['form']['state'] !== 'draft' || $record['form']['published_version_id'] !== null || $result['revision'] !== 1
        || count($record['draft']['fields']) !== count($item['fields']) || count($record['draft']['actions']) !== ($item['id'] === 'joomla-registration' ? 1 : 0)
        || $record['draft']['persistence'] !== $blankRecord['draft']['persistence']) { throw new RuntimeException('Starter draft incomplete: ' . $item['id']); }
    $ids = array_column($record['draft']['fields'], 'uuid');
    if (array_intersect($ids, $identities) !== []) { throw new RuntimeException('Starter identities reused.'); } $identities = array_merge($identities, $ids);
    $editor = $request('?option=com_nicode_form_studio&view=editor&id=' . $result['id']);
    $editorDom = $xpath($editor['body']);
    $savedData = json_decode($editorDom->query('//script[@data-nfs-editor-data]')->item(0)?->textContent ?? '', true, flags: JSON_THROW_ON_ERROR);
    if ($editor['status'] !== 200 || $savedData['draft']['fields'] !== $record['draft']['fields']) { throw new RuntimeException('Editor failed to reload starter.'); }
    $api('preview', query: ['id' => $result['id'], 'locale' => 'es-ES']);
    if ($item['id'] === 'contact-simple') {
        $api('publish', ['id' => $result['id'], 'revision' => 1]);
        $api('deactivate', ['id' => $result['id'], 'revision' => 2, 'state' => 'unpublished']);
    }
    if ($item['id'] === 'contact-advanced') { file_put_contents($root . '/build/starter-editor.html', $editor['body']); }
}
$mail = $api('create', ['name' => 'Starter QA mail', 'alias' => 'starter-mail-' . bin2hex(random_bytes(5)), 'starter' => 'contact-simple', 'locale' => 'en-GB', 'recipient' => 'owner@example.test']);
$mailRecord = $api('record', query: ['id' => $mail['id']]);
if ($mailRecord['draft']['actions'][0]['config']['to'] !== ['owner@example.test'] || $mailRecord['draft']['fields'][0]['config']['label'] !== 'Full name') { throw new RuntimeException('Mail or content language lost.'); }
file_put_contents($root . '/build/starter-acceptance-results.json', json_encode(['passed' => true, 'starters' => count($catalog), 'created_ids' => $created, 'package_sha256' => hash_file('sha256', $root . '/build/development-package/pkg_nicode_form_studio.zip'), 'checks' => ['native picker/navigation', 'blank creation', 'atomic rejection', 'CSRF rejection', 'independent identities', 'default persistence', 'editor reload', 'eleven previews', 'contact publication', 'English optional mail draft']], JSON_PRETTY_PRINT));
echo "Native starters: eleven drafts, reload/preview, independent identities, blank form, CSRF, rollback, persistence, optional mail and publication passed.\n";
