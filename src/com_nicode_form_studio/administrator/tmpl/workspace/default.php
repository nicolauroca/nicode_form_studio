<?php
declare(strict_types=1);
defined('_JEXEC') or die;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
$data = $this->data;
$system = $data['kind'] === 'system';
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$items = $system ? ['jobs' => ['JOBS', []]] : [];
if (!$system && $data['canResources']) {
    $items = ['templates-form' => ['FORM_TEMPLATES', ['view' => 'templates', 'kind' => 'form']], 'templates-email' => ['EMAIL_TEMPLATES', ['view' => 'templates', 'kind' => 'email']], 'resources' => ['OPTION_SETS', []], 'datasources' => ['DATA_SOURCES', []]];
}
if ($system && $data['canDiagnose']) { $items += ['health' => ['HEALTH', []], 'logs' => ['TECHNICAL_LOG', []], 'audit' => ['AUDIT', []]]; }
?>
<section class="nfs-admin">
<h2 data-nfs-page-title><?= Text::_('COM_NICODE_FORM_STUDIO_NAV_' . ($system ? 'SYSTEM' : 'RESOURCES')) ?></h2>
<p><?= Text::_('COM_NICODE_FORM_STUDIO_HUB_' . ($system ? 'SYSTEM' : 'RESOURCES')) ?></p>
<?php if ($items === []): ?><p><?= Text::_('COM_NICODE_FORM_STUDIO_HUB_UNAVAILABLE') ?></p><?php endif; ?>
<div class="nfs-hub-grid">
<?php foreach ($items as $key => [$label, $query]): ?>
<article><h2><a href="<?= $escape(Route::_('index.php?' . http_build_query(['option' => 'com_nicode_form_studio'] + ($query ?: ['view' => $key])), false)) ?>"><?= Text::_('COM_NICODE_FORM_STUDIO_' . $label) ?></a></h2><p><?= Text::_('COM_NICODE_FORM_STUDIO_HUB_' . ($key === 'resources' ? 'RESOURCES_ITEM' : strtoupper(str_replace('-', '_', $key)))) ?></p></article>
<?php endforeach; ?>
</div>
<?php if ($system && $data['canPurge']): ?>
<details><summary><?= Text::_('COM_NICODE_FORM_STUDIO_HUB_MAINTENANCE') ?></summary><p><?= Text::_('COM_NICODE_FORM_STUDIO_HUB_PURGE') ?></p><a href="<?= $escape(Route::_('index.php?option=com_nicode_form_studio&view=purge', false)) ?>"><?= Text::_('COM_NICODE_FORM_STUDIO_PURGE_TITLE') ?></a></details>
<?php endif; ?>
</section>
