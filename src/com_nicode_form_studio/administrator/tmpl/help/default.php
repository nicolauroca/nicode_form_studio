<?php
declare(strict_types=1);
defined('_JEXEC') or die;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Nicode\Component\FormStudio\Administrator\Service\AdminHelp;
$escape = static fn(mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$data = $this->data; $guide = $data['guides'][$data['helpTopic']];
?>
<section class="nfs-admin nfs-task-help" data-nfs-task-help>
  <h2 data-nfs-page-title><?= Text::_('COM_NICODE_FORM_STUDIO_HELP_TITLE') ?></h2>
  <p><?= Text::_('COM_NICODE_FORM_STUDIO_HELP_INTRO') ?></p>
  <div class="nfs-help-layout">
    <nav aria-label="<?= $escape(Text::_('COM_NICODE_FORM_STUDIO_HELP_TOPICS')) ?>">
      <?php foreach ($data['guides'] as $topic => $entry): ?>
      <a href="<?= $escape(AdminHelp::url($topic)) ?>" <?= $data['helpTopic'] === $topic ? 'aria-current="page"' : '' ?>><?= $escape($entry['title']) ?></a>
      <?php endforeach ?>
    </nav>
    <article aria-labelledby="nfs-help-topic-title">
      <h3 id="nfs-help-topic-title"><?= $escape($guide['title']) ?></h3>
      <p><?= $escape($guide['intro']) ?></p>
      <ol><?php foreach ($guide['steps'] as $step): ?><li><?= $escape($step) ?></li><?php endforeach ?></ol>
      <p class="nfs-context-help"><strong><?= Text::_('COM_NICODE_FORM_STUDIO_HELP_CHECK') ?></strong> <?= $escape($guide['check']) ?></p>
      <div class="nfs-help-actions">
        <?php if ($data['helpTopic'] === 'start' && $data['canCreate']): ?><a class="btn btn-primary" href="<?= $escape(Route::_('index.php?option=com_nicode_form_studio&view=newform', false)) ?>"><?= Text::_('COM_NICODE_FORM_STUDIO_NEW') ?></a><?php endif ?>
        <?php if ($data['helpTopic'] === 'publish' && $data['canManageMenus']): ?><a class="btn btn-secondary" href="<?= $escape(Route::_('index.php?option=com_menus&view=items', false)) ?>"><?= Text::_('COM_NICODE_FORM_STUDIO_HELP_MENUS') ?></a><?php endif ?>
        <?php if ($data['helpTopic'] === 'publish' && $data['canManageModules']): ?><a class="btn btn-secondary" href="<?= $escape(Route::_('index.php?option=com_modules&view=modules&client_id=0', false)) ?>"><?= Text::_('COM_NICODE_FORM_STUDIO_HELP_MODULES') ?></a><?php endif ?>
        <?php if ($data['helpTopic'] === 'troubleshooting' && $data['canDiagnose']): ?><a class="btn btn-secondary" href="<?= $escape(Route::_('index.php?option=com_nicode_form_studio&view=health', false)) ?>"><?= Text::_('COM_NICODE_FORM_STUDIO_HEALTH') ?></a><?php endif ?>
        <a href="<?= $escape(AdminHelp::url($guide['next'])) ?>"><?= $escape($data['guides'][$guide['next']]['title']) ?> →</a>
      </div>
    </article>
  </div>
  <p class="nfs-help"><a href="https://github.com/nicolauroca/nicode_form_studio/blob/main/docs/ADMIN_USER_GUIDE.md" target="_blank" rel="noopener noreferrer"><?= Text::_('COM_NICODE_FORM_STUDIO_HELP_REFERENCE') ?></a></p>
</section>
