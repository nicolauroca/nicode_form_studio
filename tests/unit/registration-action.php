<?php
declare(strict_types=1);

test('registration maps only live scalar credentials and never retries or exposes passwords in email', function (): void {
    $draft = Nicode\FormStudio\Application\StarterForms::definition('joomla-registration', 'en-GB', definition());
    $spec = publicationActionCompiler()->compile($draft)->spec;
    same(true, $spec !== null);
    $configuration = $draft['actions'][0]['config']; $received = null;
    $action = new Nicode\FormStudio\Actions\RegistrationAction(function(array $data) use (&$received) { $received = $data; return new Nicode\FormStudio\Actions\ActionOutcome('registration_created'); });
    $values = array_combine(array_values($configuration), ['Test Person', 'test-person', 'person@example.test', 'Example-password-42!', 'Example-password-42!']);
    $context = new Nicode\FormStudio\Actions\ActionContext($spec, $values, 'reference', '2026-12-09');
    same('registration_created', $action->execute($configuration, $context)->code);
    same(['name','username','email1','password1','password2','email2'], array_keys($received));
    same('never', $action->metadata()['retry']);
    same(false, str_contains(json_encode($context->emailTokens()), 'Example-password'));
    $values[$configuration['password_confirm_field']] = 'different';
    raises(Nicode\FormStudio\Actions\ActionFailure::class, fn() => $action->execute($configuration, new Nicode\FormStudio\Actions\ActionContext($spec, $values, 'reference', '2026-12-09')));
    same(true, $action->validateConfiguration($configuration + ['groups' => [8]], '/action') !== []);
});

test('registration compiler rejects wrong mappings and duplication remaps credentials', function (): void {
    $draft = Nicode\FormStudio\Application\StarterForms::definition('joomla-registration', 'en-GB', definition());
    $copy = (new Nicode\FormStudio\Domain\DefinitionRemapper())->duplicate($draft, Nicode\FormStudio\Domain\Uuid::create());
    same([], array_values(array_intersect(array_values($draft['actions'][0]['config']), array_values($copy['definition']['actions'][0]['config']))));
    $draft['actions'][0]['config']['password_field'] = $draft['fields'][0]['uuid'];
    same(false, publicationActionCompiler()->compile($draft)->successful());
});
