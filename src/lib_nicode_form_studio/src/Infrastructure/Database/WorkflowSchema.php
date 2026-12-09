<?php
declare(strict_types=1);
namespace Nicode\FormStudio\Infrastructure\Database;

/** Nullable additive migration, also supports same-version development packages. */
final class WorkflowSchema
{
    public static function upgrade(\Joomla\Database\DatabaseInterface $db): void
    {
        $table = $db->replacePrefix('#__nicode_form_studio_submissions');
        if (!array_key_exists('assigned_to', $db->getTableColumns($table))) {
            $db->setQuery('ALTER TABLE ' . $db->quoteName($table) . ' ADD ' . $db->quoteName('assigned_to') . ' BIGINT NULL')->execute();
        }
        $index = ($db->getServerType() === 'postgresql' ? $db->replacePrefix('#__') : '') . 'nfs_submissions_i9';
        foreach ($db->getTableKeys($table) as $key) { if (($key->Key_name ?? $key->idxName ?? null) === $index) { return; } }
        $db->setQuery('CREATE INDEX ' . $db->quoteName($index) . ' ON ' . $db->quoteName($table) . ' (' . implode(', ', array_map($db->quoteName(...), ['assigned_to', 'received_at', 'id'])) . ')')->execute();
    }
}
