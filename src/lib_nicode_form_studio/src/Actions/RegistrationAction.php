<?php
declare(strict_types=1);
namespace Nicode\FormStudio\Actions;

use Nicode\FormStudio\Contract\ActionInterface;
use Nicode\FormStudio\Domain\{Diagnostic, Uuid};

/** Passwords are consumed from the live submission, never from persisted history. */
final readonly class RegistrationAction implements ActionInterface
{
    public const FIELDS = ['name_field' => 'text', 'username_field' => 'text', 'email_field' => 'email', 'password_field' => 'password', 'password_confirm_field' => 'password'];
    public function __construct(private \Closure $register) {}
    public function id(): string { return 'joomla_registration'; }
    public function version(): string { return '1.0.0'; }
    public function metadata(): array
    {
        $properties = [];
        foreach (self::FIELDS as $key => $type) { $properties[$key] = ['type' => 'string', 'field_type' => $type]; }
        return ['id' => $this->id(), 'version' => $this->version(), 'failure_policies' => ['blocking'], 'retry' => 'never', 'configuration_schema' => ['type' => 'object', 'properties' => $properties]];
    }
    public function validateConfiguration(array $configuration, string $path): array
    {
        $errors = [];
        foreach (self::FIELDS as $key => $type) {
            if (!Uuid::valid($configuration[$key] ?? null)) { $errors[] = new Diagnostic('action.registration_field', "$path/$key", 'Select the corresponding registration field.'); }
        }
        if (count(array_unique(array_filter($configuration, 'is_string'))) !== count(self::FIELDS) || array_diff(array_keys($configuration), array_keys(self::FIELDS)) !== []) {
            $errors[] = new Diagnostic('action.registration_mapping', $path, 'Map five distinct fields; account groups and permissions cannot be supplied by a form.');
        }
        return $errors;
    }
    public function execute(array $configuration, ActionContext $context): ActionOutcome
    {
        $input = []; $names = ['name', 'username', 'email1', 'password1', 'password2'];
        foreach (array_keys(self::FIELDS) as $i => $key) {
            $value = $context->values[$configuration[$key] ?? ''] ?? null;
            if (!is_string($value) || $value === '' || strlen($value) > 1024) { throw new ActionFailure('registration_invalid'); }
            $input[$names[$i]] = $value;
        }
        if (!hash_equals($input['password1'], $input['password2'])) { throw new ActionFailure('registration_invalid'); }
        $input['email2'] = $input['email1'];
        return ($this->register)($input);
    }
}
