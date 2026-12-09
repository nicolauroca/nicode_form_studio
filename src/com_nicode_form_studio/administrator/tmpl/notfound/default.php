<?php
defined('_JEXEC') or die;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
?>
<section class="nfs-admin">
<h2 data-nfs-page-title><?= Text::_('COM_NICODE_FORM_STUDIO_UNKNOWN_VIEW_TITLE') ?></h2>
<p><?= Text::_('COM_NICODE_FORM_STUDIO_UNKNOWN_VIEW') ?></p>
<a class="btn btn-primary" href="<?= htmlspecialchars(Route::_('index.php?option=com_nicode_form_studio&view=dashboard', false), ENT_QUOTES, 'UTF-8') ?>"><?= Text::_('COM_NICODE_FORM_STUDIO_NAV_HOME') ?></a>
</section>
