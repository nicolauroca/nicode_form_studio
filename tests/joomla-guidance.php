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

$dashboard = $request('?option=com_nicode_form_studio&view=dashboard');
$home = $xpath($dashboard['body']);
if ($dashboard['status'] !== 200 || $home->query('//*[@data-nfs-start-actions]//article')->length !== 3 || $home->query('//details[contains(@class,"nfs-operations")]')->length !== 1) { throw new RuntimeException('Task-oriented home missing.'); }
file_put_contents($root . '/build/guidance-dashboard.html', $dashboard['body']);
foreach (['start','publish','email','logic','privacy','responses','troubleshooting'] as $topic) {
    $page = $request('?option=com_nicode_form_studio&view=help&topic=' . $topic); $dom = $xpath($page['body']);
    if ($page['status'] !== 200 || $dom->query('//*[@data-nfs-task-help]//article/ol/li')->length < 3
        || $dom->query('//*[@data-nfs-task-help]//nav/a[@aria-current="page"]')->length !== 1
        || $dom->query('//nav[@class="nfs-primary-nav"]/a')->length !== 5) { throw new RuntimeException('Task guide unavailable: ' . $topic); }
    file_put_contents($root . '/build/guidance-' . $topic . '.html', $page['body']);
}
$unknown = $request('?option=com_nicode_form_studio&view=help&topic=missing');
if ($unknown['status'] !== 404 || $xpath($unknown['body'])->query('//*[@data-nfs-shell]//a[contains(@href,"view=dashboard")]')->length === 0) { throw new RuntimeException('Unknown help topic did not recover.'); }
$picker = $request('?option=com_nicode_form_studio&view=newform');
$token = $xpath($picker['body'])->query('//*[@data-nfs-admin]')->item(0)->getAttribute('data-csrf');
$api = static function(string $task, array $data) use ($request,$token): array {
    $response = $request('?option=com_nicode_form_studio&task=form.' . $task . '&format=json', ['payload'=>json_encode($data), $token=>'1']);
    $result = json_decode($response['body'], true, flags:JSON_THROW_ON_ERROR);
    if ($response['status'] !== 200 || !($result['ok'] ?? false)) { throw new RuntimeException('Guidance fixture action failed: ' . $task); }
    return $result['data'];
};
$form = $api('create', ['name'=>'Guidance QA','alias'=>'guidance-' . bin2hex(random_bytes(5)),'starter'=>'contact-simple','locale'=>'es-ES']);
$url = '?option=com_nicode_form_studio&view=editor&id=' . $form['id'];
$draft = $request($url); $dom = $xpath($draft['body']);
if ($dom->query('//*[@data-nfs-publish-next and @hidden]')->length !== 1 || $dom->query('//*[@data-nfs-help-topic="email"]//a[@target="_blank"]')->length !== 1) { throw new RuntimeException('Draft next-step state or contextual email help invalid.'); }
$help = $dom->query('//a[@id="toolbar-nfs-help"]')->item(0);
if (!$help || !str_contains($help->getAttribute('href'), 'view=help') || $help->getAttribute('target') !== '_blank') { throw new RuntimeException('Native help must preserve the editor.'); }
$published = $api('publish', ['id'=>$form['id'],'revision'=>$form['revision']]);
$page = $request($url); $dom = $xpath($page['body']);
if ($dom->query('//*[@data-nfs-publish-next and not(@hidden)]')->length !== 1
    || $dom->query('//*[@data-nfs-publish-next]//a[contains(@href,"com_menus") and @target="_blank"]')->length !== 1
    || $dom->query('//*[@data-nfs-publish-next]//a[contains(@href,"com_modules") and @target="_blank"]')->length !== 1
    || $dom->query('//*[@data-nfs-publish-next]//a[contains(@href,"view=form") and @target="_blank"]')->length !== 1) { throw new RuntimeException('Published placement links unavailable.'); }
file_put_contents($root . '/build/guidance-editor.html', $page['body']);
$api('deactivate', ['id'=>$form['id'],'revision'=>$published['revision'],'state'=>'unpublished']);
$page = $request($url);
if ($xpath($page['body'])->query('//*[@data-nfs-publish-next and @hidden]')->length !== 1) { throw new RuntimeException('Deactivated form still advertises a published version.'); }
file_put_contents($root . '/build/guidance-acceptance-results.json', json_encode(['passed'=>true,'topics'=>7,'package_sha256'=>hash_file('sha256',$root . '/build/development-package/pkg_nicode_form_studio.zip'),'checks'=>['task home','seven native local guides','404 recovery','editor help in new tab','draft/published/deactivated state','native menu/module links']],JSON_PRETTY_PRINT));
echo "Guidance: task home, seven local guides, recovery, contextual links and publication/deactivation states passed.\n";
