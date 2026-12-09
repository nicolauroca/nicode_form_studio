<?php
declare(strict_types=1);
namespace Nicode\FormStudio\Application;

use Nicode\FormStudio\Domain\Uuid;
use Nicode\FormStudio\Actions\MailMessage;

/** Bundled, independent starting points. Never publish or contact a service here. */
final class StarterForms
{
    public static function catalog(string $locale): array
    {
        $locale = str_starts_with($locale, 'es') ? 'es-ES' : 'en-GB';
        $items = json_decode(file_get_contents(__DIR__ . '/starter-forms.json'), true, flags: JSON_THROW_ON_ERROR);
        foreach ($items as &$item) {
            foreach (['title', 'description', 'note'] as $key) { $item[$key] = $item[$key][$locale]; }
            foreach ($item['fields'] as &$field) {
                $field['label'] = $field['label'][$locale];
                foreach ($field['options'] ?? [] as $i => $option) { $field['options'][$i]['label'] = $option['label'][$locale]; }
            }
            unset($field);
        }
        return $items;
    }

    public static function definition(string $key, string $locale, array $base, string $recipient = ''): array
    {
        if (!in_array($locale, ['es-ES', 'en-GB'], true)) { throw new \InvalidArgumentException('Unsupported starter language.'); }
        if ($recipient !== '' && !MailMessage::validAddress($recipient)) { throw new \InvalidArgumentException('Invalid notification recipient.'); }
        $items = array_column(self::catalog($locale), null, 'id');
        if (!isset($items[$key])) { throw new \InvalidArgumentException('Unknown starter form.'); }
        $draft = $base;
        $draft['elements'] = $draft['fields'] = $draft['rules'] = $draft['actions'] = [];
        $email = null;
        foreach ($items[$key]['fields'] as $field) {
            $uuid = Uuid::create();
            $draft['elements'][] = ['uuid' => $uuid, 'type' => 'field', 'parent_uuid' => null];
            $draft['fields'][] = ['uuid' => $uuid, 'name' => $field['name'], 'type' => $field['type'],
                'config' => ['label' => $field['label'], 'required' => $field['required']] + $field['config'],
                'options' => $field['options'] ?? [], 'sensitive' => in_array($field['type'], ['file', 'password'], true),
                'include_email' => !in_array($field['type'], ['file', 'password'], true)];
            if ($field['type'] === 'email') { $email = $uuid; }
        }
        // Require a phone only when that contact method is selected.
        if ($key === 'information') {
            $ids = array_column($draft['fields'], 'uuid', 'name');
            $draft['rules'][] = ['uuid' => Uuid::create(), 'enabled' => true, 'priority' => 0,
                'when' => ['field' => $ids['contact_method'], 'operator' => 'equals', 'value' => 'phone'],
                'effects' => [['type' => 'required', 'target' => $ids['phone']]]];
        }
        $draft['post_submit'] = ['messages' => ['success_heading' => $locale === 'es-ES' ? 'Gracias. Hemos recibido tu respuesta.' : 'Thank you. Your response has been received.']];
        if ($key === 'joomla-registration') {
            $ids = array_column($draft['fields'], 'uuid', 'name');
            $draft['validators'][] = ['type' => 'confirmation', 'config' => ['fields' => [$ids['password'], $ids['password_confirm']]]];
            $draft['actions'][] = ['uuid' => Uuid::create(), 'type' => 'joomla_registration', 'enabled' => true, 'order' => 0, 'failure_policy' => 'blocking',
                'config' => ['name_field' => $ids['full_name'], 'username_field' => $ids['username'], 'email_field' => $ids['email'], 'password_field' => $ids['password'], 'password_confirm_field' => $ids['password_confirm']]];
            $draft['post_submit']['messages']['success_heading'] = $locale === 'es-ES' ? 'Registro recibido. Revisa tu correo y los pasos de activación de Joomla.' : 'Registration received. Check your email and Joomla activation steps.';
        }
        if ($recipient !== '') {
            $config = ['to' => [$recipient], 'subject' => '{{form.name}} · {{submission.reference}}', 'email_format' => 'text', 'body_text' => '{{response.summary}}'];
            if ($email !== null) { $config['reply_to_field'] = $email; }
            $draft['actions'][] = ['uuid' => Uuid::create(), 'type' => 'email_notification', 'enabled' => true, 'order' => 1, 'failure_policy' => 'non_blocking', 'config' => $config];
        }
        return $draft;
    }
}
