import test from 'node:test';
import assert from 'node:assert/strict';
import {emailRecipe} from '../../src/com_nicode_form_studio/media/js/automation-recipes.js';
test('email recipes generate independent editable actions without private fields in autoresponses', () => {
  let id = 0;
  const actions = emailRecipe('both', {recipient:'staff@example.test', emailField:'email-uuid', subject:'Received', reply:'Thank you', start:4, uuid:() => String(++id)});
  assert.deepEqual(actions.map(action => action.order), [4,5]);
  assert.equal(actions[0].config.body_text, '{{response.summary}}');
  assert.equal(actions[1].config.body_text, 'Thank you');
  assert.equal(actions[1].config.email_field, 'email-uuid');
  assert.notEqual(actions[0].uuid, actions[1].uuid);
  assert.throws(() => emailRecipe('both', {recipient:'staff@example.test'}));
  assert.throws(() => emailRecipe('notify', {recipient:'a@example.test\nBcc: other'}));
});
