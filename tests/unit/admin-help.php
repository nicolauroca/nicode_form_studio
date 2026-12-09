<?php
declare(strict_types=1);

test('bundled task help has matching languages and only known next topics', function (): void {
    if (!defined('_JEXEC')) { define('_JEXEC', 1); }
    require_once dirname(__DIR__, 2) . '/src/com_nicode_form_studio/administrator/src/Service/AdminHelp.php';
    $class = Nicode\Component\FormStudio\Administrator\Service\AdminHelp::class;
    foreach (['es-ES', 'en-GB'] as $locale) {
        $topics = $class::content($locale); same($class::TOPICS, array_keys($topics));
        foreach ($topics as $topic) {
            same(true, strlen($topic['title']) > 0 && strlen($topic['intro']) > 0 && strlen($topic['check']) > 0);
            same(true, count($topic['steps']) >= 3);
            same(true, in_array($topic['next'], $class::TOPICS, true));
        }
    }
    same($class::content('en-GB'), $class::content('fr-FR'));
    raises(InvalidArgumentException::class, fn() => $class::url('../private'));
    same('responses', $class::forView('submission'));
    same('troubleshooting', $class::forView('health'));
});
