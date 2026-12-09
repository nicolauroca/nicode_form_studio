<?php
declare(strict_types=1);
namespace Nicode\FormStudio\Infrastructure\Joomla;

use Joomla\CMS\Component\ComponentHelper;
use Nicode\FormStudio\Actions\{ActionFailure, ActionOutcome};

final readonly class JoomlaRegistration
{
    public function __construct(private object $app) {}
    public function register(array $input): ActionOutcome
    {
        if (!$this->app->isClient('site') || !$this->app->getIdentity()->guest || !ComponentHelper::getParams('com_users')->get('allowUserRegistration', 0)) {
            throw new ActionFailure('registration_unavailable');
        }
        $this->app->getLanguage()->load('com_users', JPATH_SITE);
        $model = $this->app->bootComponent('com_users')->getMVCFactory()->createModel('Registration', 'Site', ['ignore_request' => true]);
        // Do not inherit unrelated com_users session form data or user-supplied groups.
        $previousData = $this->app->getUserState('com_users.registration.data', []);
        $this->app->setUserState('com_users.registration.data', []);
        try {
        \Joomla\CMS\Form\Form::addFormPath(JPATH_SITE . '/components/com_users/forms');
        $form = $model->getForm([], false);
        if (!$form) { throw new ActionFailure('registration_unavailable'); }
        // The Form Studio submission pipeline has already enforced its configured CAPTCHA.
        $form->removeField('captcha');
        $validated = $model->validate($form, $input);
        if ($validated === false) { throw new ActionFailure('registration_invalid'); }
        try { $result = $model->register($validated); }
        catch (\Throwable) { throw new ActionFailure('registration_unknown', true); }
        if ($result === false) { throw new ActionFailure('registration_rejected', true); }
        return new ActionOutcome(match ($result) {
            'useractivate' => 'registration_user_activation',
            'adminactivate' => 'registration_admin_activation',
            default => 'registration_created',
        });
        } finally { $this->app->setUserState('com_users.registration.data', $previousData); }
    }
}
