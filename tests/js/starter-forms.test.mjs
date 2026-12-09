import test from 'node:test';
import assert from 'node:assert/strict';
import {starterAlias} from '../../src/com_nicode_form_studio/media/js/starter-forms.js';

test('starter alias handles accents punctuation and bounded Joomla identifiers', () => {
  assert.equal(starterAlias('  Inscripción a un evento! '), 'inscripcion-a-un-evento');
  assert.equal(starterAlias('Mi formulario / presupuesto'), 'mi-formulario-presupuesto');
  assert.equal(starterAlias('💬'), '');
  assert.equal(starterAlias('a'.repeat(254) + ' x'), 'a'.repeat(254));
});
