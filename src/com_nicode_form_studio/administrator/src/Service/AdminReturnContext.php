<?php
declare(strict_types=1);
namespace Nicode\Component\FormStudio\Administrator\Service;
defined('_JEXEC') or die;

/** Return only to a known parent listing. Never accept a URL, task or write operation. */
final class AdminReturnContext
{
    private const FILTERS = [
        'forms' => ['search', 'state', 'language', 'access', 'author', 'cursor'],
        'submissions' => ['id', 'uuid', 'form_id', 'assigned_to', 'user_id', 'state', 'channel', 'action_status', 'received_from', 'received_to', 'sort', 'columns', 'field_filters', 'cursor', 'preset', 'views_before'],
        'resources' => ['before'], 'datasources' => ['before'], 'templates' => ['kind', 'before'],
    ];
    public static function encode(string $view, array $input): string
    {
        if (!isset(self::FILTERS[$view])) { return ''; }
        $params = self::filter($view, $input);
        $json = json_encode(['view' => $view, 'params' => $params], JSON_THROW_ON_ERROR);
        return strlen($json) <= 8192 ? base64_encode($json) : '';
    }
    public static function decode(string $token, string $parent): array
    {
        if ($token === '' || strlen($token) > 12000 || !isset(self::FILTERS[$parent])) { return []; }
        $json = base64_decode($token, true);
        if ($json === false) { return []; }
        try { $value = json_decode($json, true, 8, JSON_THROW_ON_ERROR); } catch (\JsonException) { return []; }
        if (!is_array($value) || ($value['view'] ?? null) !== $parent || !is_array($value['params'] ?? null)) { return []; }
        return self::filter($parent, $value['params']);
    }
    private static function filter(string $view, array $input): array
    {
        $result = [];
        foreach (self::FILTERS[$view] as $key) {
            $value = $input[$key] ?? null;
            if ($key === 'columns' && is_array($value) && array_is_list($value) && count($value) <= 100) {
                if (array_filter($value, static fn($item): bool => !is_string($item) || strlen($item) > 64) === []) { $result[$key] = $value; }
            } elseif (is_scalar($value) && !is_bool($value) && strlen((string) $value) <= 8192) {
                $result[$key] = (string) $value;
            }
        }
        return $result;
    }
}
