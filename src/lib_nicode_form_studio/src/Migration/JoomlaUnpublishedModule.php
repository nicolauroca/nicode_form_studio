<?php
declare(strict_types=1);
namespace Nicode\FormStudio\Migration;

use Joomla\CMS\Factory;
use Joomla\CMS\Table\Module;
use Joomla\CMS\User\UserFactoryInterface;
use Joomla\Database\DatabaseInterface;

/**
 * @package Nicode.joomla.formstudio
 * Experimental trusted-CLI adapter, not an HTTP endpoint. Actor ID must come
 * from an authenticated caller; never accept it from an untrusted request.
 * Super-administrator only until per-form delegated ACL integration is verified.
 * No publication, menu assignments, reconciliation or full migration here.
 */
final class JoomlaUnpublishedModule
{
    public static function run(NativeIntentJournal $journal, string $operation, int $actorId,
        int $formId, string $title): array
    {
        return $journal->withOperationLock($operation, static function () use ($journal, $operation, $actorId, $formId, $title): array {
            $container = Factory::getContainer();
            $user = $container->get(UserFactoryInterface::class)->loadUserById($actorId);
            if ($actorId < 1 || (int) $user->id !== $actorId || $user->guest || $user->block
                || !$user->authorise('core.admin')
                || !$user->authorise('core.create', 'com_modules')
                || !$user->authorise('core.manage', 'com_nicode_form_studio')) {
                throw new \RuntimeException('Native module permission denied');
            }
            if ($formId < 1 || trim($title) === '' || mb_strlen($title) > 100
                || preg_match('/[\x00-\x1f\x7f]/', $title)) {
                throw new \RuntimeException('Invalid native module specification');
            }
            $db = $container->get(DatabaseInterface::class);
            $form = $db->setQuery($db->createQuery()->select('*')->from('#__nicode_form_studio_forms')
                ->where('id = ' . $formId))->loadAssoc();
            if (!$form || !in_array((int) $form['access'], $user->getAuthorisedViewLevels(), true)) {
                throw new \RuntimeException('Native module form unavailable');
            }
            // A visible row is not sufficient: require its canonical native asset.
            // Keep the super-administrator gate until delegated ACL is tested.
            $asset = $db->setQuery($db->createQuery()->select('a.id, a.name, p.name AS parent_name')
                ->from('#__assets AS a')->join('INNER', '#__assets AS p ON p.id = a.parent_id')
                ->where('a.id = ' . (int) ($form['asset_id'] ?? 0)))->loadAssoc();
            if (!$asset || $asset['name'] !== 'com_nicode_form_studio.form.' . $formId
                || $asset['parent_name'] !== 'com_nicode_form_studio'
                || !$user->authorise('formstudio.forms.manage', $asset['name'])
                || !$user->authorise('core.edit', $asset['name'])) {
                throw new \RuntimeException('Native module form asset permission denied');
            }
            $config = Factory::getConfig();
            $spec = ['actor' => $actorId, 'form_id' => $formId, 'form_uuid' => $form['uuid'],
                'form_asset_id' => (int) $asset['id'], 'form_asset_name' => $asset['name'],
                'access' => (int) $form['access'], 'language' => $form['language'],
                'title' => $title, 'module' => 'mod_nicode_form_studio', 'published' => 0,
                'site_binding' => hash('sha256', json_encode([$config->get('host'), $config->get('db'), $db->getPrefix()], JSON_THROW_ON_ERROR))];
            $create = static function () use ($db, $title, $formId, $form): int {
                // Native Table creates its asset. A partial failure remains pending;
                // never delete or repeat an uncertain native write automatically.
                $table = new Module($db);
                $data = ['title' => $title, 'module' => 'mod_nicode_form_studio', 'published' => 0,
                    'position' => '', 'content' => '', 'access' => (int) $form['access'], 'showtitle' => 0,
                    'client_id' => 0, 'language' => $form['language'], 'ordering' => 0,
                    'params' => json_encode(['form_id' => $formId, 'cache' => 0], JSON_THROW_ON_ERROR)];
                if (!$table->bind($data) || !$table->check() || !$table->store()) {
                    throw new \RuntimeException('Native module write failed; reconcile pending');
                }
                return (int) $table->id;
            };
            $fetch = static function (int $id) use ($db, $title, $formId, $form): ?array {
                $row = $db->setQuery($db->createQuery()->select('*')->from('#__modules')->where('id = ' . $id))->loadAssoc();
                if (!$row) { return null; }
                $menus = $db->setQuery($db->createQuery()->select('menuid')->from('#__modules_menu')
                    ->where('moduleid = ' . $id)->order('menuid'))->loadColumn();
                $asset = $db->setQuery($db->createQuery()->select('*')->from('#__assets')
                    ->where('id = ' . (int) $row['asset_id']))->loadAssoc();
                $params = json_decode($row['params'], true, 512, JSON_THROW_ON_ERROR);
                if ($row['title'] !== $title || (int) ($params['form_id'] ?? 0) !== $formId
                    || (int) $row['access'] !== (int) $form['access'] || $row['language'] !== $form['language']) {
                    throw new \RuntimeException('Native module specification changed');
                }
                if (!$asset || $asset['name'] !== 'com_modules.module.' . $id
                    || (int) $row['published'] !== 0 || $row['module'] !== 'mod_nicode_form_studio'
                    || (int) $row['client_id'] !== 0 || $menus) {
                    throw new \RuntimeException('Native module relationships changed');
                }
                $row['asset_snapshot'] = NativeRecoveryGuard::fingerprint($asset);
                return $row;
            };
            return NativeCreationIntent::runJournal($journal, $operation, 'module', $spec, $create, $fetch);
        });
    }
}
