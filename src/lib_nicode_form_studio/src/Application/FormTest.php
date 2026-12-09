<?php
declare(strict_types=1);
namespace Nicode\FormStudio\Application;

use Nicode\FormStudio\Actions\{ActionContext, TokenTemplate};
use Nicode\FormStudio\Compiler\FormCompiler;
use Nicode\FormStudio\Domain\ConcurrentEdit;
use Nicode\FormStudio\Registry\FieldTypeRegistry;
use Nicode\FormStudio\Rules\ConditionEvaluator;
use Nicode\FormStudio\Validation\ValidationEngine;

/** Read-only test bench: real compilation/validation, simulated side effects. */
final readonly class FormTest
{
    public function __construct(private FormAdministration $administration, private FormCompiler $compiler, private ValidationEngine $validation, private FieldTypeRegistry $fields, private ConditionEvaluator $conditions) {}
    public function run(int $id, int $actor, int $revision, array $values, ?array $instances, string $locale): array
    {
        $edit = $this->administration->edit($id, $actor);
        if ((int) $edit['form']['draft_revision'] !== $revision) { throw new ConcurrentEdit('Test draft changed.'); }
        $compiled = $this->compiler->compile($edit['draft']);
        $report = ['revision' => $revision, 'diagnostics' => $compiled->diagnostics, 'compiled' => $compiled->successful(), 'valid' => false, 'errors' => [], 'actions' => [], 'manual' => ['captcha', 'delivery', 'public_access']];
        if (!$compiled->successful()) { return $report; }
        $spec = \Nicode\FormStudio\Translation\DefinitionTranslations::spec($compiled->spec, $locale);
        $definition = $spec->toArray();
        $repeated = in_array('repeatable-group', array_column($definition['elements'], 'type'), true);
        if ($repeated !== ($instances !== null)) { throw new \InvalidArgumentException('Test row declarations do not match the layout.'); }
        $validated = $instances === null ? $this->validation->validate($spec, $values, [], ['user_id' => 0, 'language' => $locale]) : $this->validation->validateInstances($spec, $instances, $values, [], ['user_id' => 0, 'language' => $locale]);
        $report['valid'] = $validated->valid(); $report['errors'] = $validated->errors;
        $labels = [];
        foreach ($validated->values as $uuid => $value) {
            $options = $validated->rules->states[$uuid]['options'] ?? [];
            if ($options === []) { continue; }
            $map = array_column($options, 'label', 'value');
            $labels[$uuid] = is_array($value) ? implode(', ', array_map(static fn($item): string => $map[$item] ?? '', $value)) : ($map[$value] ?? '');
        }
        $context = new ActionContext($spec, $validated->values, 'TEST-NOT-SUBMITTED', gmdate('Y-m-d H:i:s'), $labels, locale: $locale, instances: $instances);
        $types = []; foreach ($definition['fields'] as $field) { $types[$field['uuid']] = $this->fields->get($field['type'])->metadata()['datatype']; }
        usort($definition['actions'], static fn(array $a, array $b): int => [($a['order'] ?? 0), $a['uuid']] <=> [($b['order'] ?? 0), $b['uuid']]);
        foreach ($definition['actions'] as $action) {
            $state = !($action['enabled'] ?? true) ? 'disabled' : (!$validated->valid() ? 'blocked' : (isset($action['condition']) && !$context->matchesCondition($action['condition'], $this->conditions, $types) ? 'skipped' : 'planned'));
            $entry = ['type' => $action['type'], 'state' => $state, 'content' => []];
            if ($state === 'planned' && in_array($action['type'], ['email_notification', 'email_autoresponse'], true)) {
                try { foreach (['subject', 'body_text', 'body_html'] as $key) {
                    if (isset($action['config'][$key])) { $entry['content'][$key] = (new TokenTemplate())->render($action['config'][$key], $context->emailTokens(), $key === 'body_html' ? 'html' : ($key === 'subject' ? 'header' : 'text'), 262144); }
                } } catch (\Throwable) { $entry['state'] = 'content_error'; $entry['content'] = []; }
            }
            $report['actions'][] = $entry;
        }
        foreach ($definition['fields'] as $field) { if (in_array($field['type'], ['file', 'multiple-files'], true)) { $report['manual'][] = 'uploads'; break; } }
        return $report;
    }
}
