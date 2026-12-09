<?php
declare(strict_types=1);
namespace Nicode\Component\FormStudio\Administrator\Service;
defined('_JEXEC') or die;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

/** Shared administrator identity. No scripts, customer data or global chrome changes. */
final class AdminShell
{
    public static function open(string $view, array $data, string $kind): void
    {
        $manifest = simplexml_load_file(dirname(__DIR__, 2) . '/com_nicode_form_studio.xml', \SimpleXMLElement::class, LIBXML_NONET);
        $section = AdminToolbar::label($view, $kind);
        $adminBar = [
            'product' => 'Nicode Form Studio', 'section' => $section,
            'version' => (string) $manifest->version,
            'status' => Text::_('COM_NICODE_FORM_STUDIO_PHASE_DEVELOPMENT'),
            'studioSymbol' => Uri::root(true) . '/media/com_nicode_form_studio/images/isotipo-dark.svg',
            'links' => [
                ['label' => Text::_('COM_NICODE_FORM_STUDIO_INSTALL_ADMIN_GUIDE'), 'url' => 'https://github.com/nicolauroca/nicode_form_studio/blob/main/docs/ADMIN_USER_GUIDE.md', 'external' => true],
                ['label' => Text::_('COM_NICODE_FORM_STUDIO_INSTALL_ISSUES'), 'url' => 'https://github.com/nicolauroca/nicode_form_studio/issues', 'external' => true],
            ],
        ];
        echo '<div class="nfs-shell" data-nfs-shell>';
        require dirname(__DIR__, 2) . '/tmpl/brand/admin-bar.php';
        echo '<div class="nfs-shell-body">';
        self::breadcrumbs($view, $data, $kind, $section);
    }

    private static function breadcrumbs(string $view, array $data, string $kind, string $section): void
    {
        $escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $crumbs = [['dashboard', [], Text::_('COM_NICODE_FORM_STUDIO_NAV_HOME')]];
        if (in_array($view, ['resources', 'optionset', 'templates', 'emailtemplate', 'datasources', 'datasource'], true)) {
            $crumbs[] = ['workspace', ['kind' => 'resources'], Text::_('COM_NICODE_FORM_STUDIO_NAV_RESOURCES')];
        } elseif (in_array($view, ['jobs', 'health', 'logs', 'audit', 'purge'], true)) {
            $crumbs[] = ['workspace', ['kind' => 'system'], Text::_('COM_NICODE_FORM_STUDIO_NAV_SYSTEM')];
        }
        $parent = ['newform' => 'forms', 'editor' => 'forms', 'submission' => 'submissions', 'optionset' => 'resources', 'emailtemplate' => 'templates', 'datasource' => 'datasources'][$view] ?? null;
        if ($parent !== null) {
            $params = $data['toolbarReturnParams'] ?? [];
            if ($parent === 'templates') { $params['kind'] = 'email'; }
            $crumbs[] = [$parent, $params, AdminToolbar::label($parent, $kind)];
        }
        echo '<nav class="nfs-breadcrumbs" aria-label="' . $escape(Text::_('COM_NICODE_FORM_STUDIO_BREADCRUMBS')) . '"><ol>';
        foreach ($crumbs as [$destination, $params, $label]) {
            if ($view === 'dashboard') { continue; }
            echo '<li><a href="' . $escape(Route::_('index.php?' . http_build_query(['option' => 'com_nicode_form_studio', 'view' => $destination] + $params), false)) . '">' . $escape($label) . '</a></li>';
        }
        echo '<li aria-current="page">' . $escape($view === 'dashboard' ? Text::_('COM_NICODE_FORM_STUDIO_NAV_HOME') : $section) . '</li></ol></nav>';
    }
}
