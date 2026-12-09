<?php
declare(strict_types=1);
namespace Nicode\Component\FormStudio\Administrator\Service;
defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Toolbar\{Toolbar, ToolbarHelper};

/** Native Joomla actions backed by the existing ACL/CSRF-protected controllers. */
final class AdminToolbar
{
    public static function build(string $view, array $data, string $kind = 'email'): void
    {
        ToolbarHelper::title('Nicode Form Studio', 'file-alt');
        $toolbar = Toolbar::getInstance('toolbar');
        $toolbar->customButton('nfs-navigation')->html(AdminNavigation::render($view, $kind));
        if ($view === 'forms' && $data['canCreate']) {
            self::link($toolbar, 'new', 'COM_NICODE_FORM_STUDIO_NEW', 'newform', 'plus');
            self::action($toolbar, 'import', 'COM_NICODE_FORM_STUDIO_DEFINITION_IMPORT', 'upload', ['data-nfs-transfer' => 'import']);
        }
        if ($view === 'editor') {
            self::command($toolbar, 'save', 'SAVE', 'save', 'btn btn-success button-apply');
            if ($data['canPublish']) { self::command($toolbar, 'publish', 'PUBLISH', 'check'); }
            self::action($toolbar, 'preview', 'JGLOBAL_PREVIEW', 'eye', ['data-nfs-command' => 'preview']);
            $more = $toolbar->dropdownButton('nfs-actions', 'COM_NICODE_FORM_STUDIO_TOOLBAR_MORE')->icon('icon-ellipsis-h')->buttonClass('btn btn-primary')->toggleSplit(false)->getChildToolbar();
            self::command($more, 'history', 'VERSIONS', 'history');
            if ($data['canCreate']) { self::command($more, 'duplicate', 'DUPLICATE', 'copy'); }
            foreach (['export' => 'download', 'import' => 'upload'] as $operation => $icon) { self::action($more, $operation, 'COM_NICODE_FORM_STUDIO_DEFINITION_' . strtoupper($operation), $icon, ['data-nfs-transfer' => $operation]); }
            if ($data['canResourceEdit']) { self::action($more, 'template', 'COM_NICODE_FORM_STUDIO_TEMPLATE_CAPTURE', 'copy', ['data-nfs-template-capture' => '']); }
            if ($data['canPublish']) {
                self::command($more, 'unpublish', 'UNPUBLISH', 'times');
                self::command($more, 'archive', 'ARCHIVE_FORM', 'archive');
                if ($data['canTrash']) { self::command($more, 'trash', 'TRASH_FORM', 'trash'); }
            }
            if ($data['canDelete']) { self::action($more, 'delete', 'COM_NICODE_FORM_STUDIO_DELETE_FORM', 'trash', ['data-nfs-command' => 'delete'] + (in_array($data['form']['state'], ['trashed', 'deleting'], true) ? [] : ['hidden' => true])); }
        }
        $editForms = ['newform' => '[data-nfs-create]', 'optionset' => '[data-nfs-resource-edit]', 'datasource' => '[data-nfs-source-resource] form', 'emailtemplate' => '[data-nfs-email-template] form'];
        if (isset($editForms[$view]) && ($view === 'newform' ? $data['canCreate'] : ($view === 'optionset' ? $data['can_edit'] : $data['canResourceEdit']))) { self::action($toolbar, 'save', $view === 'newform' ? 'COM_NICODE_FORM_STUDIO_STARTER_CREATE' : 'JSAVE', 'save', ['data-nfs-submit' => $editForms[$view]], 'btn btn-success'); }
        if ($view !== 'dashboard') {
            $parent = ['newform' => 'forms', 'editor' => 'forms', 'submission' => 'submissions', 'optionset' => 'resources', 'emailtemplate' => 'templates', 'datasource' => 'datasources', 'resources' => 'workspace', 'datasources' => 'workspace', 'templates' => 'workspace', 'jobs' => 'workspace', 'health' => 'workspace', 'logs' => 'workspace', 'audit' => 'workspace', 'purge' => 'workspace'][$view] ?? 'dashboard';
            if ($parent === 'workspace') { $data['toolbarReturnParams'] = ['kind' => in_array($view, ['resources', 'datasources', 'templates'], true) ? 'resources' : 'system']; }
            self::link($toolbar, 'back', 'COM_NICODE_FORM_STUDIO_TOOLBAR_BACK', $parent, 'arrow-left', $data['toolbarReturnParams'] ?? []);
        }
        if ($data['canConfigure']) { ToolbarHelper::preferences('com_nicode_form_studio'); }
        $toolbar->linkButton('nfs-help', 'JHELP')->buttonClass('btn btn-info button-help')->url('https://github.com/nicolauroca/nicode_form_studio/blob/main/docs/ADMIN_USER_GUIDE.md')->target('_blank')->attributes(['rel' => 'noopener noreferrer'])->icon('icon-question-circle');
    }
    public static function label(string $view, string $kind = 'email'): string
    {
        $labels = ['newform' => 'NEW', 'notfound' => 'UNKNOWN_VIEW_TITLE', 'workspace' => ($kind === 'system' ? 'NAV_SYSTEM' : 'NAV_RESOURCES'), 'dashboard' => 'DASH_TITLE', 'forms' => 'FORMS', 'editor' => 'EDIT_FORM', 'submissions' => 'SUBMISSIONS', 'submission' => 'SUBMISSIONS', 'jobs' => 'JOBS', 'health' => 'HEALTH', 'logs' => 'TECHNICAL_LOG', 'audit' => 'AUDIT', 'resources' => 'OPTION_SETS', 'optionset' => 'OPTION_SETS', 'templates' => $kind === 'form' ? 'FORM_TEMPLATES' : 'EMAIL_TEMPLATES', 'emailtemplate' => 'EMAIL_TEMPLATES', 'datasources' => 'DATA_SOURCES', 'datasource' => 'DATA_SOURCES', 'purge' => 'PURGE_TITLE'];
        return Text::_('COM_NICODE_FORM_STUDIO_' . ($labels[$view] ?? 'NAV_HOME'));
    }
    private static function link(Toolbar $toolbar, string $name, string $label, string $view, string $icon = 'chevron-right', array $params = [], bool $current = false): void
    {
        $toolbar->linkButton('nfs-' . $name, $label)->buttonClass('btn btn-primary' . ($current ? ' active' : ''))->attributes($current ? ['aria-current' => 'location'] : [])->url(Route::_('index.php?' . http_build_query(['option' => 'com_nicode_form_studio', 'view' => $view] + $params), false))->icon('icon-' . $icon);
    }
    private static function command(Toolbar $toolbar, string $command, string $label, string $icon, string $class = 'btn btn-primary'): void
    {
        self::action($toolbar, $command, 'COM_NICODE_FORM_STUDIO_' . $label, $icon, ['data-nfs-command' => $command], $class);
    }
    private static function action(Toolbar $toolbar, string $name, string $label, string $icon, array $attributes, string $class = 'btn btn-primary'): void
    {
        $toolbar->basicButton('nfs-' . $name, $label)->icon('icon-' . $icon)->buttonClass($class)->attributes(['data-nfs-toolbar' => '', 'type' => 'button'] + $attributes);
    }
}
