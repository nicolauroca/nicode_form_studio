<?php
declare(strict_types=1);
$starterCount = static fn(): int => (int) $connection->row('SELECT COUNT(*) AS total FROM ' . $connection->table('forms'))['total'];
$beforeStarters = $starterCount();
foreach (['core.manage', 'formstudio.forms.manage', 'core.create', 'core.edit'] as $permission) {
    $adminDenied = [$permission];
    try { $formAdministration->createFromStarter('Denied starter', 'denied-starter-' . bin2hex(random_bytes(5)), 731, 'contact-simple', 'es-ES'); throw new LogicException('Starter bypassed ' . $permission); }
    catch (DomainException) {}
    if ($starterCount() !== $beforeStarters) { throw new RuntimeException('Denied starter left a partial form.'); }
}
$adminDenied = [];
$starterCreated = $formAdministration->createFromStarter('Starter database', 'starter-db-' . bin2hex(random_bytes(5)), 731, 'contact-simple', 'es-ES');
$starterDraft = $forms->draft($starterCreated['id']);
if (count($starterDraft['fields']) !== 3 || $starterCreated['revision'] !== 1 || $forms->get($starterCreated['id'])['published_version_id'] !== null) { throw new RuntimeException('Starter did not create an unpublished complete draft.'); }
$beforeStarters = $starterCount();
$adminAttachFail = true;
try { $formAdministration->createFromStarter('Failed asset', 'failed-starter-' . bin2hex(random_bytes(5)), 731, 'contact-simple', 'es-ES'); throw new LogicException('Starter ignored asset failure.'); }
catch (RuntimeException $error) { if ($error->getMessage() !== 'Simulated asset failure.') { throw $error; } }
$adminAttachFail = false;
if ($starterCount() !== $beforeStarters) { throw new RuntimeException('Asset failure left a partial starter.'); }
echo "Starter database: create/edit/manage ACL, atomic rejection, asset rollback and complete unpublished draft passed.\n";
