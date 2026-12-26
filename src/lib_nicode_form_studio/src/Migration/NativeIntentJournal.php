<?php
declare(strict_types=1);

namespace Nicode\FormStudio\Migration;

/**
 * @package Nicode.joomla.formstudio
 * Experimental, process-recovery journal; not connected to the Joomla runtime.
 * Provision the directory outside the web root, writable only by the service.
 * All cooperating writers must use this local filesystem lock. Network storage
 * and power-loss durability (including directory metadata) are not supported.
 */
final class NativeIntentJournal
{
    private string $directory;

    public function __construct(string $directory)
    {
        $resolved = realpath($directory);
        if ($resolved === false || !is_dir($resolved) || is_link($directory) || !is_writable($resolved)) {
            throw new \RuntimeException('Private journal directory unavailable');
        }
        $this->directory = $resolved;
    }

    /**
     * Hold across the entire migration, including preflight and both native kinds.
     * Cooperating callers acquire operation before kind locks. Non-reentrant.
     * This is exclusion only, not a transaction or authorization check.
     */
    public function withOperationLock(string $operation, \Closure $action): mixed
    {
        if (!preg_match('/^[A-Za-z0-9_-]{1,64}$/D', $operation)) {
            throw new \RuntimeException('Invalid native operation identity');
        }
        $path = $this->directory . DIRECTORY_SEPARATOR . $operation . '.operation.lock';
        if (is_link($path)) { throw new \RuntimeException('Invalid operation lock'); }
        $lock = fopen($path, 'c+b');
        if ($lock === false) { throw new \RuntimeException('Operation lock unavailable'); }
        $held = false;
        try {
            if (!flock($lock, LOCK_EX | LOCK_NB)) { throw new \RuntimeException('Native operation busy'); }
            $held = true;
            return $action();
        } finally {
            if ($held) { flock($lock, LOCK_UN); }
            fclose($lock);
        }
    }

    /** Supply load/save callbacks only for the lifetime of the exclusive lock. */
    public function withLock(string $operation, string $kind, \Closure $action): mixed
    {
        if (!preg_match('/^[A-Za-z0-9_-]{1,64}$/D', $operation) || !in_array($kind, ['menu', 'module'], true)) {
            throw new \RuntimeException('Invalid native journal identity');
        }
        $base = $this->directory . DIRECTORY_SEPARATOR . $operation . '.' . $kind;
        if (is_link($base . '.lock')) { throw new \RuntimeException('Invalid journal lock'); }
        $lock = fopen($base . '.lock', 'c+b');
        if ($lock === false) { throw new \RuntimeException('Journal lock unavailable'); }
        $active = false;
        try {
            if (!flock($lock, LOCK_EX | LOCK_NB)) { throw new \RuntimeException('Native journal busy'); }
            $active = true;
            $load = function () use ($base, $operation, $kind, &$active): ?array {
                if (!$active) { throw new \RuntimeException('Journal lock expired'); }
                $pending = $this->read($base . '.pending.json', $operation, $kind, 'pending');
                $complete = $this->read($base . '.complete.json', $operation, $kind, 'complete');
                if ($complete !== null && ($pending === null || $complete['binding'] !== $pending['binding'])) {
                    throw new \RuntimeException('Journal receipt has no matching intent');
                }
                return $complete ?? $pending;
            };
            $save = function (array $record) use ($base, $operation, $kind, $load, &$active): void {
                if (!$active) { throw new \RuntimeException('Journal lock expired'); }
                $state = $record['state'] ?? '';
                $this->validate($record, $operation, $kind, $state);
                $prior = $load();
                if (($state === 'pending' && $prior !== null)
                    || ($state === 'complete' && ($prior === null || $prior['state'] !== 'pending'
                        || $prior['binding'] !== $record['binding']))) {
                    throw new \RuntimeException('Invalid journal transition');
                }
                $bytes = json_encode($record, JSON_THROW_ON_ERROR) . "\n";
                $path = $base . '.' . $state . '.json';
                // Exclusive creation, never overwrite. A torn file stays as a
                // blocking record requiring reconciliation, never automatic retry.
                $file = fopen($path, 'x+b');
                if ($file === false) { throw new \RuntimeException('Journal record already exists or is inaccessible'); }
                try {
                    $offset = 0;
                    while ($offset < strlen($bytes)) {
                        $written = fwrite($file, substr($bytes, $offset));
                        if ($written === false || $written === 0) { throw new \RuntimeException('Journal write failed'); }
                        $offset += $written;
                    }
                    if (!fflush($file) || !fsync($file)) { throw new \RuntimeException('Journal sync failed'); }
                } finally { fclose($file); }
                if ($load() !== $record) { throw new \RuntimeException('Journal readback failed'); }
            };
            return $action($load, $save);
        } finally {
            if ($active) { flock($lock, LOCK_UN); }
            $active = false;
            fclose($lock);
        }
    }

    private function read(string $path, string $operation, string $kind, string $state): ?array
    {
        clearstatcache(true, $path);
        if (is_link($path)) { throw new \RuntimeException('Invalid journal record path'); }
        if (!file_exists($path)) { return null; }
        if (!is_file($path) || filesize($path) > 4096) { throw new \RuntimeException('Invalid journal record'); }
        $bytes = file_get_contents($path);
        if ($bytes === false) { throw new \RuntimeException('Journal read failed'); }
        $record = json_decode($bytes, true, 16, JSON_THROW_ON_ERROR);
        if (!is_array($record)) { throw new \RuntimeException('Invalid journal record'); }
        $this->validate($record, $operation, $kind, $state);
        return $record;
    }

    private function validate(array $record, string $operation, string $kind, string $state): void
    {
        $fields = $state === 'pending' ? ['operation', 'kind', 'binding', 'state']
            : ['operation', 'kind', 'binding', 'state', 'id', 'fingerprint'];
        if (!in_array($state, ['pending', 'complete'], true) || count($record) !== count($fields)
            || array_diff($fields, array_keys($record)) || ($record['operation'] ?? null) !== $operation
            || ($record['kind'] ?? null) !== $kind || ($record['state'] ?? null) !== $state
            || !is_string($record['binding'] ?? null) || !preg_match('/^[a-f0-9]{64}$/D', $record['binding'])
            || ($state === 'complete' && (!is_int($record['id'] ?? null) || $record['id'] < 1
                || !is_string($record['fingerprint'] ?? null) || !preg_match('/^[a-f0-9]{64}$/D', $record['fingerprint'])))) {
            throw new \RuntimeException('Invalid native journal record');
        }
    }
}
