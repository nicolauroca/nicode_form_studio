<?php
declare(strict_types=1);
use Nicode\Component\FormStudio\Administrator\Service\AdminReturnContext;

test('administrator return context retains listing filters and excludes tasks, URLs and secrets', function (): void {
    if (!defined('_JEXEC')) { define('_JEXEC', 1); }
    require_once dirname(__DIR__, 2) . '/src/com_nicode_form_studio/administrator/src/Service/AdminReturnContext.php';
    $input = ['search' => 'Formulario á', 'state' => 'draft', 'cursor' => 'opaque-signed-cursor', 'task' => 'form.delete', 'option' => 'com_users', 'password' => 'never-copy', 'url' => 'https://example.test'];
    same(['search' => 'Formulario á', 'state' => 'draft', 'cursor' => 'opaque-signed-cursor'], AdminReturnContext::decode(AdminReturnContext::encode('forms', $input), 'forms'));
    same([], AdminReturnContext::decode(AdminReturnContext::encode('forms', $input), 'submissions'));
});
test('administrator return context rejects malformed, oversized and nested parameters', function (): void {
    foreach (['bad!', base64_encode('not-json'), base64_encode('null'), str_repeat('a', 12001)] as $token) { same([], AdminReturnContext::decode($token, 'forms')); }
    same([], AdminReturnContext::decode(base64_encode(json_encode(['view' => 'forms', 'params' => ['search' => ['nested'], 'task' => 'delete']])), 'forms'));
    same('', AdminReturnContext::encode('forms', ['search' => str_repeat('x', 8192)]));
    same('', AdminReturnContext::encode('editor', ['id' => 1]));
});
test('administrator return context preserves response columns and template kind', function (): void {
    $params = ['form_id' => 42, 'columns' => ['field-1', 'field-2'], 'field_filters' => '[{"field":"field-1"}]', 'sort' => 'id_asc'];
    same(['form_id' => '42', 'sort' => 'id_asc', 'columns' => ['field-1', 'field-2'], 'field_filters' => '[{"field":"field-1"}]'], AdminReturnContext::decode(AdminReturnContext::encode('submissions', $params), 'submissions'));
    same(['kind' => 'email', 'before' => '20'], AdminReturnContext::decode(AdminReturnContext::encode('templates', ['kind' => 'email', 'before' => 20]), 'templates'));
});
