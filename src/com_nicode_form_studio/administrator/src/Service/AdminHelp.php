<?php
declare(strict_types=1);
namespace Nicode\Component\FormStudio\Administrator\Service;
defined('_JEXEC') or die;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/** Local, read-only task help. No remote content or arbitrary return destinations. */
final class AdminHelp
{
    public const TOPICS = ['start', 'publish', 'email', 'logic', 'privacy', 'responses', 'troubleshooting'];

    public static function content(string $locale): array
    {
        $all = json_decode(file_get_contents(__DIR__ . '/help-content.json'), true, flags: JSON_THROW_ON_ERROR);
        return $all[str_starts_with($locale, 'es') ? 'es-ES' : 'en-GB'];
    }

    public static function url(string $topic = 'start'): string
    {
        if (!in_array($topic, self::TOPICS, true)) { throw new \InvalidArgumentException('Unknown help topic.'); }
        return Route::_('index.php?option=com_nicode_form_studio&view=help&topic=' . $topic, false);
    }

    public static function forView(string $view): string
    {
        return match ($view) {
            'emailtemplate' => 'email', 'submissions', 'submission' => 'responses',
            'health', 'logs', 'jobs', 'audit' => 'troubleshooting', 'purge' => 'privacy',
            default => 'start',
        };
    }

    public static function hint(string $topic, string $key): void
    {
        $escape = static fn(string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        echo '<p class="nfs-context-help" data-nfs-help-topic="' . $escape($topic) . '">' . $escape(Text::_('COM_NICODE_FORM_STUDIO_' . $key)) . ' <a href="' . $escape(self::url($topic)) . '" target="_blank" rel="noopener noreferrer">' . $escape(Text::_('COM_NICODE_FORM_STUDIO_HELP_OPEN')) . '</a></p>';
    }
}
