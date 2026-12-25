<?php
declare(strict_types=1);
namespace Nicode\FormStudio\Migration;
/** @package Nicode.joomla.formstudio */
// Exact-row guard for recovery receipts.
// The caller must also lock against concurrent writers and check relationships.
final class NativeRecoveryGuard
{
    public static function fingerprint(array $row): string
    {
        if (!$row) throw new \RuntimeException('Empty native snapshot');
        ksort($row, SORT_STRING);
        foreach ($row as $key => $value) {
            if ($value !== null && !is_scalar($value)) throw new \RuntimeException('Invalid native snapshot');
            $row[$key] = $value === null ? null : (string) $value;
        }
        return hash('sha256', json_encode($row, JSON_THROW_ON_ERROR));
    }
    public static function verify(array $current, ?string $expected): void
    {
        if ($expected === null || !preg_match('/^[a-f0-9]{64}$/D', $expected)
            || !hash_equals($expected, self::fingerprint($current))) {
            throw new \RuntimeException('Native object changed or receipt fingerprint missing');
        }
    }
}
