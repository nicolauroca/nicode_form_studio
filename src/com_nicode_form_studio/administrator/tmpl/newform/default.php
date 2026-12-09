<?php
declare(strict_types=1);
defined('_JEXEC') or die;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
$escape = static fn(mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$data = $this->data;
$starters = array_merge([['id' => 'blank', 'title' => Text::_('COM_NICODE_FORM_STUDIO_STARTER_BLANK'), 'description' => Text::_('COM_NICODE_FORM_STUDIO_STARTER_BLANK_HELP'), 'note' => '', 'fields' => []]], $data['starters']);
?>
<section class="nfs-admin nfs-starters" data-nfs-admin data-csrf="<?= $escape($data['csrf']) ?>" data-nfs-starters>
  <h2 data-nfs-page-title><?= Text::_('COM_NICODE_FORM_STUDIO_STARTER_CHOOSE') ?></h2>
  <p><?= Text::_('COM_NICODE_FORM_STUDIO_STARTER_INTRO') ?></p>
  <p role="status" data-nfs-status aria-live="polite"></p>
  <noscript><p class="alert alert-warning"><?= Text::_('COM_NICODE_FORM_STUDIO_STARTER_JS') ?></p></noscript>
  <form data-nfs-create>
    <div data-nfs-starter-step="choose">
      <fieldset><legend><?= Text::_('COM_NICODE_FORM_STUDIO_STARTER_STEP_ONE') ?></legend>
        <div class="nfs-starter-grid">
          <?php foreach ($starters as $starter): ?>
          <label class="nfs-starter-card">
            <input type="radio" name="starter" value="<?= $escape($starter['id']) ?>" <?= $starter['id'] === 'blank' ? 'checked' : '' ?>>
            <span><strong><?= $escape($starter['title']) ?></strong><span><?= $escape($starter['description']) ?></span></span>
          </label>
          <?php endforeach ?>
        </div>
      </fieldset>
      <p class="nfs-starter-actions"><button type="button" class="btn btn-primary" data-nfs-starter-next><?= Text::_('JNEXT') ?></button></p>
      <p class="nfs-help"><?= Text::_('COM_NICODE_FORM_STUDIO_STARTER_JOOMLA') ?></p>
      <p><a href="<?= $escape(Route::_('index.php?option=com_nicode_form_studio&view=templates&kind=form', false)) ?>"><?= Text::_('COM_NICODE_FORM_STUDIO_STARTER_SAVED') ?></a></p>
    </div>
    <div data-nfs-starter-step="configure" hidden>
      <h3 tabindex="-1" data-nfs-starter-title></h3>
      <div class="nfs-starter-configuration">
        <fieldset><legend><?= Text::_('COM_NICODE_FORM_STUDIO_STARTER_STEP_TWO') ?></legend>
          <label><?= Text::_('COM_NICODE_FORM_STUDIO_NAME') ?><input name="name" required maxlength="255" autocomplete="off"></label>
          <label><?= Text::_('COM_NICODE_FORM_STUDIO_ALIAS') ?><input name="alias" required maxlength="255" pattern="[a-z0-9]+(?:-[a-z0-9]+)*" aria-describedby="nfs-alias-help" autocomplete="off"></label>
          <p id="nfs-alias-help" class="nfs-help"><?= Text::_('COM_NICODE_FORM_STUDIO_ALIAS_HELP') ?></p>
          <label><?= Text::_('COM_NICODE_FORM_STUDIO_STARTER_LANGUAGE') ?><select name="locale"><option value="es-ES" <?= $data['starterLocale'] === 'es-ES' ? 'selected' : '' ?>>Español</option><option value="en-GB" <?= $data['starterLocale'] === 'en-GB' ? 'selected' : '' ?>>English</option></select></label>
          <div data-nfs-starter-mail>
            <label><?= Text::_('COM_NICODE_FORM_STUDIO_STARTER_RECIPIENT') ?><input type="email" name="recipient" maxlength="254" aria-describedby="nfs-starter-mail-help" autocomplete="off"></label>
            <p id="nfs-starter-mail-help" class="nfs-help"><?= Text::_('COM_NICODE_FORM_STUDIO_STARTER_MAIL_HELP') ?></p>
          </div>
        </fieldset>
        <aside aria-labelledby="nfs-starter-includes">
          <h3 id="nfs-starter-includes"><?= Text::_('COM_NICODE_FORM_STUDIO_STARTER_INCLUDES') ?></h3>
          <p data-nfs-starter-description></p>
          <ul data-nfs-starter-fields></ul>
          <p data-nfs-starter-note class="alert alert-info"></p>
          <p class="nfs-help"><?= Text::_('COM_NICODE_FORM_STUDIO_STARTER_REVIEW') ?></p>
        </aside>
      </div>
      <div class="nfs-starter-actions">
        <button type="button" class="btn btn-secondary" data-nfs-starter-back><?= Text::_('COM_NICODE_FORM_STUDIO_STARTER_CHANGE') ?></button>
        <button type="submit" class="btn btn-primary" disabled><?= Text::_('COM_NICODE_FORM_STUDIO_STARTER_CREATE') ?></button>
      </div>
    </div>
  </form>
  <script type="application/json" data-nfs-starter-catalog><?= json_encode(['ui' => $starters, 'es-ES' => \Nicode\FormStudio\Application\StarterForms::catalog('es-ES'), 'en-GB' => \Nicode\FormStudio\Application\StarterForms::catalog('en-GB')], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?></script>
</section>
