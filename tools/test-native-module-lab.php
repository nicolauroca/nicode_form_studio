<?php
declare(strict_types=1);
/** @package Nicode.joomla.formstudio */
// Creates synthetic records ONLY in an explicitly disposable, loopback lab.
use Joomla\CMS\Factory;
use Joomla\CMS\Table\Module;
use Joomla\CMS\Table\Asset;
use Joomla\CMS\Table\Usergroup;
use Joomla\CMS\Access\Access;
use Joomla\CMS\User\UserFactoryInterface;
use Joomla\Database\DatabaseInterface;
use Nicode\FormStudio\Migration\NativeIntentJournal;
use Nicode\FormStudio\Migration\JoomlaUnpublishedModule;
function ensure(bool $ok): void { if (!$ok) { throw new RuntimeException('Assertion failed'); } }
function denied(Closure $f, string $contains): void {
    try { $f(); } catch (RuntimeException $e) { ensure(str_contains($e->getMessage(), $contains)); return; }
    throw new RuntimeException('Expected denial missing');
}
try {
    if ($argc < 4 || $argv[3] !== '--isolated-write') { throw new RuntimeException('Explicit disposable lab required'); }
    $site = realpath($argv[1]); $directory = realpath($argv[2]);
    ensure($site !== false && $directory !== false && !str_starts_with(strtolower($directory), strtolower($site)));
    define('_JEXEC', 1); require $site . '/configuration.php'; $config = new JConfig();
    ensure((bool) preg_match('/^127\.0\.0\.1(?::[0-9]+)?$/D', $config->host) && !$config->mailonline);
    define('JPATH_BASE', $site); require $site . '/includes/defines.php'; require $site . '/includes/framework.php';
    $container = Factory::getContainer();
    $container->alias('session', 'session.cli')->alias(Joomla\CMS\Session\Session::class, 'session.cli')
        ->alias(Joomla\Session\Session::class, 'session.cli')->alias(Joomla\Session\SessionInterface::class, 'session.cli');
    Factory::$application = $container->get(Joomla\Console\Application::class);
    require dirname(__DIR__) . '/src/lib_nicode_form_studio/autoload.php';
    $db = $container->get(DatabaseInterface::class); $journal = new NativeIntentJournal($directory);
    if (isset($argv[4]) && $argv[4] === '--crash') {
        $fixture = json_decode(file_get_contents($directory . '/fixture.json'), true, 512, JSON_THROW_ON_ERROR);
        Factory::getApplication()->getDispatcher()->addListener('onTableAfterStore', static function ($event): void {
            if ($event->getArgument('subject') instanceof Module) { exit(73); }
        });
        JoomlaUnpublishedModule::run($journal, $fixture['operation'] . '-crash', $fixture['actor'], $fixture['form'], $fixture['title'] . '-crash');
        exit(74);
    }
    ensure(!file_exists($directory . '/fixture.json'));
    $users = $db->setQuery('SELECT id FROM #__users WHERE block=0')->loadColumn(); ensure(count($users) === 1);
    $actor = (int) $users[0]; $tag = 'nfs-probe-' . bin2hex(random_bytes(6));
    $form = (object) ['uuid' => bin2hex(random_bytes(16)), 'name' => $tag, 'alias' => $tag, 'state' => 'draft',
        'access' => 1, 'language' => '*', 'created_at' => gmdate('Y-m-d H:i:s'), 'created_by' => $actor,
        'modified_at' => gmdate('Y-m-d H:i:s'), 'modified_by' => $actor, 'draft_revision' => 1, 'params' => '{}'];
    $db->insertObject('#__nicode_form_studio_forms', $form, 'id');
    $parentAsset = new Asset($db); ensure($parentAsset->loadByName('com_nicode_form_studio'));
    $formAsset = new Asset($db); $formAsset->name = 'com_nicode_form_studio.form.' . (int) $form->id;
    $formAsset->title = $tag; $formAsset->rules = '{}';
    $formAsset->setLocation((int) $parentAsset->id, 'last-child');
    ensure($formAsset->check() && $formAsset->store());
    $restricted = (object) ['name' => $tag, 'username' => $tag, 'email' => $tag . '@example.invalid',
        'password' => '', 'block' => 0, 'sendEmail' => 0, 'registerDate' => gmdate('Y-m-d H:i:s'), 'params' => '{}'];
    $db->insertObject('#__users', $restricted, 'id');
    $mapping = (object) ['user_id' => $restricted->id, 'group_id' => 2]; $db->insertObject('#__user_usergroup_map', $mapping);
    $fixture = ['actor' => $actor, 'form' => (int) $form->id, 'restricted' => (int) $restricted->id, 'operation' => $tag, 'title' => $tag];
    file_put_contents($directory . '/fixture.json', json_encode($fixture, JSON_THROW_ON_ERROR));
    $count = static fn(): int => (int) $db->setQuery('SELECT COUNT(*) FROM #__modules WHERE title LIKE ' . $db->quote($tag . '%'))->loadResult();
    $delegatedGroup = null; $savedRules = [];
    $rulesFor = static function (int $assetId, int $groupId, array $actions) use ($db): void {
        $raw = $db->setQuery('SELECT rules FROM #__assets WHERE id=' . $assetId)->loadResult();
        $rules = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        foreach ($actions as $action => $allow) { $rules[$action][(string) $groupId] = $allow; }
        $db->setQuery('UPDATE #__assets SET rules=' . $db->quote(json_encode($rules, JSON_THROW_ON_ERROR)) . ' WHERE id=' . $assetId)->execute();
        Access::clearStatics();
    };
    try {
        denied(fn() => JoomlaUnpublishedModule::run($journal, $tag . '-missing-asset', $actor, (int) $form->id, $tag), 'form asset permission denied');
        $db->setQuery('UPDATE #__nicode_form_studio_forms SET asset_id=' . (int) $parentAsset->id . ' WHERE id=' . (int) $form->id)->execute();
        denied(fn() => JoomlaUnpublishedModule::run($journal, $tag . '-wrong-asset', $actor, (int) $form->id, $tag), 'form asset permission denied');
        ensure($count() === 0 && !glob($directory . '/*-asset.module.pending*'));
        $db->setQuery('UPDATE #__nicode_form_studio_forms SET asset_id=' . (int) $formAsset->id . ' WHERE id=' . (int) $form->id)->execute();
        denied(fn() => JoomlaUnpublishedModule::run($journal, $tag . '-guest', 0, (int) $form->id, $tag), 'permission denied');
        denied(fn() => JoomlaUnpublishedModule::run($journal, $tag . '-restricted', (int) $restricted->id, (int) $form->id, $tag), 'permission denied');
        ensure($count() === 0 && !glob($directory . '/*-guest.module.pending*') && !glob($directory . '/*-restricted.module.pending*'));
        $first = JoomlaUnpublishedModule::run($journal, $tag, $actor, (int) $form->id, $tag);
        $again = JoomlaUnpublishedModule::run($journal, $tag, $actor, (int) $form->id, $tag);
        ensure($first === $again && $count() === 1);
        denied(fn() => JoomlaUnpublishedModule::run($journal, $tag, $actor, (int) $form->id, $tag . '-changed'), 'binding mismatch');
        $db->setQuery('UPDATE #__modules SET title=' . $db->quote($tag . '-edited') . ' WHERE id=' . $first['id'])->execute();
        denied(fn() => JoomlaUnpublishedModule::run($journal, $tag, $actor, (int) $form->id, $tag), 'changed');
        $command = [PHP_BINARY, __FILE__, $site, $directory, '--isolated-write', '--crash'];
        $process = proc_open($command, [0 => ['pipe','r'], 1 => ['pipe','w'], 2 => ['pipe','w']], $pipes);
        fclose($pipes[0]); stream_get_contents($pipes[1]); fclose($pipes[1]); stream_get_contents($pipes[2]); fclose($pipes[2]);
        ensure(proc_close($process) === 73 && $count() === 2);
        denied(fn() => JoomlaUnpublishedModule::run($journal, $tag . '-crash', $actor, (int) $form->id, $tag . '-crash'), 'automatic retry forbidden');
        ensure($count() === 2);
        // Real delegated identity, native inherited grants and explicit form denial.
        $delegatedGroup = new Usergroup($db); $delegatedGroup->title = $tag; $delegatedGroup->parent_id = 2;
        ensure($delegatedGroup->check() && $delegatedGroup->store());
        $gid = (int) $delegatedGroup->id;
        $db->setQuery('UPDATE #__user_usergroup_map SET group_id=' . $gid . ' WHERE user_id=' . (int) $restricted->id)->execute();
        $modulesAsset = new Asset($db); ensure($modulesAsset->loadByName('com_modules'));
        foreach ([$parentAsset, $modulesAsset] as $a) {
            $savedRules[(int) $a->id] = $db->setQuery('SELECT rules FROM #__assets WHERE id=' . (int) $a->id)->loadResult();
        }
        $rulesFor((int) $modulesAsset->id, $gid, ['core.create' => true]);
        $rulesFor((int) $parentAsset->id, $gid, ['core.manage' => true, 'formstudio.forms.manage' => true, 'core.edit' => true]);
        $delegate = $container->get(UserFactoryInterface::class)->loadUserById((int) $restricted->id);
        ensure(!$delegate->authorise('core.admin') && $delegate->authorise('core.create', 'com_modules')
            && $delegate->authorise('core.edit', $formAsset->name));
        $delegated = JoomlaUnpublishedModule::run($journal, $tag . '-delegate', (int) $restricted->id, (int) $form->id, $tag . '-delegate');
        ensure($count() === 3 && $delegated === JoomlaUnpublishedModule::run($journal, $tag . '-delegate', (int) $restricted->id, (int) $form->id, $tag . '-delegate'));
        $rulesFor((int) $formAsset->id, $gid, ['core.edit' => false]);
        denied(fn() => JoomlaUnpublishedModule::run($journal, $tag . '-deny', (int) $restricted->id, (int) $form->id, $tag), 'form asset permission denied');
        denied(fn() => JoomlaUnpublishedModule::run($journal, $tag . '-delegate', (int) $restricted->id, (int) $form->id, $tag . '-delegate'), 'form asset permission denied');
        ensure($count() === 3 && !glob($directory . '/*-deny.module.pending*'));
        $rulesFor((int) $formAsset->id, $gid, ['core.edit' => true, 'formstudio.forms.manage' => false]);
        denied(fn() => JoomlaUnpublishedModule::run($journal, $tag . '-manage-deny', (int) $restricted->id, (int) $form->id, $tag), 'form asset permission denied');
        $rulesFor((int) $formAsset->id, $gid, ['formstudio.forms.manage' => true]);
        $rulesFor((int) $modulesAsset->id, $gid, ['core.create' => false]);
        denied(fn() => JoomlaUnpublishedModule::run($journal, $tag . '-create-deny', (int) $restricted->id, (int) $form->id, $tag), 'permission denied');
        ensure($count() === 3);
        $result = ['native_sql_creation' => true, 'guest_and_registered_denied' => true, 'replay_same_id' => true,
            'missing_and_wrong_form_asset_denied_before_write' => true,
            'delegated_native_grants_create_and_replay' => true, 'explicit_form_deny_overrides_inherited_allow' => true,
            'revoked_acl_blocks_existing_receipt' => true, 'manage_and_module_create_denials' => true,
            'binding_and_edit_guard' => true, 'process_exit_after_native_store' => 73, 'uncertain_retry_blocked_no_duplicate' => true,
            'publication' => false, 'http_authenticated_test' => false, 'complete_migration_acceptance' => false];
    } finally {
        foreach ($savedRules as $assetId => $rules) {
            $db->setQuery('UPDATE #__assets SET rules=' . $db->quote($rules) . ' WHERE id=' . $assetId)->execute();
            ensure($db->setQuery('SELECT rules FROM #__assets WHERE id=' . $assetId)->loadResult() === $rules);
        }
        $ids = $db->setQuery('SELECT id FROM #__modules WHERE title LIKE ' . $db->quote($tag . '%'))->loadColumn();
        foreach ($ids as $id) { $table = new Module($db); ensure($table->delete((int) $id)); }
        $db->setQuery('DELETE FROM #__nicode_form_studio_forms WHERE id=' . (int) $form->id)->execute();
        ensure($formAsset->delete((int) $formAsset->id));
        $db->setQuery('DELETE FROM #__user_usergroup_map WHERE user_id=' . (int) $restricted->id)->execute();
        $db->setQuery('DELETE FROM #__users WHERE id=' . (int) $restricted->id)->execute();
        if ($delegatedGroup !== null && $delegatedGroup->id) { ensure($delegatedGroup->delete((int) $delegatedGroup->id)); }
        Access::clearStatics();
        ensure($count() === 0);
    }
    $result['synthetic_records_removed'] = true;
    echo json_encode($result, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . "\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Probe failed at ' . basename($e->getFile()) . ':' . $e->getLine() . '; private diagnostics suppressed.' . "\n"); exit(1);
}
