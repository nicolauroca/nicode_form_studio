<?php
declare(strict_types=1);
namespace Nicode\Component\FormStudio\Administrator\Service;
defined('_JEXEC') or die;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
final class AdminNavigation
{
    public static function render(string $view, string $kind): string
    {
        $section = match ($view) {
            'newform', 'forms', 'editor' => 'forms',
            'submissions', 'submission' => 'submissions',
            'resources', 'optionset', 'templates', 'emailtemplate', 'datasources', 'datasource' => 'resources',
            'jobs', 'health', 'logs', 'audit', 'purge' => 'system',
            'workspace' => $kind === 'system' ? 'system' : 'resources',
            default => 'dashboard',
        };
        $escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $html = '<nav class="nfs-primary-nav" aria-label="' . $escape(Text::_('COM_NICODE_FORM_STUDIO_NAV_LABEL')) . '">';
        foreach (['dashboard' => 'NAV_HOME', 'forms' => 'FORMS', 'submissions' => 'SUBMISSIONS', 'resources' => 'NAV_RESOURCES', 'system' => 'NAV_SYSTEM'] as $key => $label) {
            $icon = ['dashboard' => 'home', 'forms' => 'file-alt', 'submissions' => 'inbox', 'resources' => 'folder', 'system' => 'cog'][$key];
            $query = in_array($key, ['resources', 'system'], true) ? ['view' => 'workspace', 'kind' => $key] : ['view' => $key];
            $url = Route::_('index.php?' . http_build_query(['option' => 'com_nicode_form_studio'] + $query), false);
            $html .= '<a data-nfs-section="' . $key . '" href="' . $escape($url) . '"' . ($section === $key ? ' aria-current="location"' : '') . '><span class="icon-' . $icon . '" aria-hidden="true"></span> ' . $escape(Text::_('COM_NICODE_FORM_STUDIO_' . $label)) . '</a>';
        }
        return $html . '</nav>';
    }
}
