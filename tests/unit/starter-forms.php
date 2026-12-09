<?php
declare(strict_types=1);
use Nicode\FormStudio\Application\StarterForms;

test('all eleven starters compile in both languages with optional notifications and fresh identities', function (): void {
    $compiler = publicationActionCompiler();
    foreach (['es-ES', 'en-GB'] as $locale) {
        $catalog = StarterForms::catalog($locale); same(11, count($catalog));
        foreach ($catalog as $item) {
            foreach (['', 'owner@example.test'] as $recipient) {
                $base = definition(); $base['persistence'] = ['mode' => 'metadata'];
                $draft = StarterForms::definition($item['id'], $locale, $base, $recipient);
                $result = $compiler->compile($draft);
                if (!$result->successful()) { throw new RuntimeException($item['id'] . ': ' . json_encode($result->diagnostics)); }
                same($base['uuid'], $draft['uuid']); same('metadata', $draft['persistence']['mode']);
                same(($recipient === '' ? 0 : 1) + ($item['id'] === 'joomla-registration' ? 1 : 0), count($draft['actions']));
                same(count($item['fields']), count($draft['fields']));
                $other = StarterForms::definition($item['id'], $locale, $base, $recipient);
                same([], array_values(array_intersect(array_column($draft['fields'], 'uuid'), array_column($other['fields'], 'uuid'))));
            }
        }
    }
});

test('starter inputs cannot load arbitrary files languages or inject mail recipients', function (): void {
    foreach (['../starter-forms', 'registration', 'missing', ''] as $key) {
        raises(InvalidArgumentException::class, fn() => StarterForms::definition($key, 'es-ES', definition()));
    }
    raises(InvalidArgumentException::class, fn() => StarterForms::definition('contact-simple', 'xx', definition()));
    raises(InvalidArgumentException::class, fn() => StarterForms::definition('contact-simple', 'en-GB', definition(), "a@example.com\r\nBcc: other@example.com"));
});

test('job starter keeps CV private and notification excludes attachments', function (): void {
    $draft = StarterForms::definition('job-application', 'es-ES', definition(), 'owner@example.test');
    $cv = array_values(array_filter($draft['fields'], fn($f) => $f['type'] === 'file'))[0];
    same(true, $cv['sensitive']); same(false, $cv['include_email']);
    same(['pdf'], $cv['config']['extensions']); same(5242880, $cv['config']['max_bytes']);
    same(false, isset($draft['actions'][0]['config']['attachment_fields']));
});
