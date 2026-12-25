<?php
declare(strict_types=1);
namespace Nicode\FormStudio\Migration;
/** @package Nicode.joomla.formstudio */
// Experimental adapter: caller holds an exclusive operation lock throughout.
// load/save must use private durable storage, independent of native SQL commits.
// A pending intent is deliberately NOT retried or adopted by matching a title.
final class NativeCreationIntent
{
    /** Journal-backed entry point; caller still owns the whole-operation lock and ACL preflight. */
    public static function runJournal(NativeIntentJournal $journal, string $operation, string $kind,
        array $spec, \Closure $create, \Closure $fetch): array
    {
        return $journal->withLock($operation, $kind,
            fn($load, $save) => self::run($operation, $kind, $spec, $load, $save, $create, $fetch));
    }

    public static function run(string $operation, string $kind, array $spec,
        \Closure $load, \Closure $save, \Closure $create, \Closure $fetch): array
    {
        if (!preg_match('/^[a-zA-Z0-9_-]{1,64}$/D', $operation)
            || !in_array($kind, ['menu', 'module'], true)) {
            throw new \RuntimeException('Invalid native creation identity');
        }
        $binding = NativeRecoveryGuard::fingerprint($spec);
        $identity = ['operation' => $operation, 'kind' => $kind, 'binding' => $binding];
        $prior = $load();
        if ($prior !== null) {
            foreach ($identity as $key => $value) {
                if (($prior[$key] ?? null) !== $value) throw new \RuntimeException('Native intent binding mismatch');
            }
            if (($prior['state'] ?? null) !== 'complete' || !is_int($prior['id'] ?? null) || $prior['id'] < 1) {
                throw new \RuntimeException('Uncertain native creation: automatic retry forbidden');
            }
            $row = $fetch($prior['id']);
            if (!is_array($row) || (int) ($row['id'] ?? 0) !== $prior['id']) throw new \RuntimeException('Native receipt object missing');
            NativeRecoveryGuard::verify($row, $prior['fingerprint'] ?? null);
            return $prior;
        }
        $intent = $identity + ['state' => 'pending'];
        $save($intent);
        if ($load() !== $intent) throw new \RuntimeException('Native intent persistence not verified');
        // Exceptions or termination leave the durable pending intent in place.
        $id = $create();
        if (!is_int($id) || $id < 1) throw new \RuntimeException('Invalid native creation result');
        $row = $fetch($id);
        if (!is_array($row) || (int) ($row['id'] ?? 0) !== $id) throw new \RuntimeException('Created native object missing');
        $receipt = $identity + ['state' => 'complete', 'id' => $id, 'fingerprint' => NativeRecoveryGuard::fingerprint($row)];
        $save($receipt);
        if ($load() !== $receipt) throw new \RuntimeException('Native receipt persistence not verified');
        return $receipt;
    }
}
