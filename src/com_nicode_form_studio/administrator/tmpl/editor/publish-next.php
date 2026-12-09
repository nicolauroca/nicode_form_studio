<?php
declare(strict_types=1);
defined('_JEXEC') or die;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Nicode\Component\FormStudio\Administrator\Service\AdminHelp;
?>
<details class="nfs-publish-next" data-nfs-publish-next <?= $data['form']['state'] === 'published' && $data['form']['published_version_id'] !== null ? '' : 'hidden' ?> aria-labelledby="nfs-publish-next-title">
  <summary id="nfs-publish-next-title"><?= Text::_('COM_NICODE_FORM_STUDIO_HELP_PUBLISHED_TITLE') ?></summary>
  <p><?= Text::_('COM_NICODE_FORM_STUDIO_HELP_PUBLISHED_BODY') ?></p>
  <div class="nfs-help-actions">
    <a class="btn btn-secondary" target="_blank" rel="noopener noreferrer" href="<?= $escape(Uri::root() . 'index.php?option=com_nicode_form_studio&view=form&id=' . (int) $data['form']['id']) ?>"><?= Text::_('COM_NICODE_FORM_STUDIO_HELP_OPEN_LIVE') ?></a>
    <a target="_blank" rel="noopener noreferrer" href="<?= $escape(AdminHelp::url('publish')) ?>"><?= Text::_('COM_NICODE_FORM_STUDIO_HELP_EMBED') ?></a>
    <?php if ($data['canManageMenus']): ?><a target="_blank" rel="noopener noreferrer" href="<?= $escape(Route::_('index.php?option=com_menus&view=items', false)) ?>"><?= Text::_('COM_NICODE_FORM_STUDIO_HELP_MENUS') ?></a><?php endif ?>
    <?php if ($data['canManageModules']): ?><a target="_blank" rel="noopener noreferrer" href="<?= $escape(Route::_('index.php?option=com_modules&view=modules&client_id=0', false)) ?>"><?= Text::_('COM_NICODE_FORM_STUDIO_HELP_MODULES') ?></a><?php endif ?>
  </div>
  <p class="nfs-help"><?= Text::_('COM_NICODE_FORM_STUDIO_HELP_PUBLISHED_CHECK') ?></p>
</details>
