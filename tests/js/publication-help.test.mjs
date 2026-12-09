import test from 'node:test';
import assert from 'node:assert/strict';
import {updatePublicationHelp} from '../../src/com_nicode_form_studio/media/js/publication-help.js';

test('publication next steps reveal on confirmed publication and hide after deactivation', () => {
  let focused = 0;
  const panel = {hidden:true, querySelector:() => ({focus:() => focused++})};
  const root = {querySelector:() => panel};
  updatePublicationHelp(root, true, true);
  assert.equal(panel.hidden, false); assert.equal(panel.open, true); assert.equal(focused, 1);
  updatePublicationHelp(root, false);
  assert.equal(panel.hidden, true); assert.equal(panel.open, false); assert.equal(focused, 1);
  updatePublicationHelp({querySelector:() => null}, true, true);
});
