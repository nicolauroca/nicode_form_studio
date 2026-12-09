import test from 'node:test';
import assert from 'node:assert/strict';
import {createDraftHistory} from '../../src/com_nicode_form_studio/media/js/draft-history.js';

test('draft history restores independent snapshots and discards abandoned future', () => {
  const draft = {fields:[{name:'first'}], rules:[]};
  const history = createDraftHistory(draft);
  draft.fields[0].name = 'second'; history.record(draft);
  draft.rules.push({field:'first'}); history.record(draft);
  const previous = history.undo(); assert.deepEqual(previous.rules, []);
  previous.fields[0].name = 'third'; history.record(previous);
  assert.equal(history.canRedo, false);
  assert.equal(history.undo().fields[0].name, 'second');
  assert.equal(history.undo().fields[0].name, 'first');
  assert.equal(history.undo(), null);
  assert.equal(history.redo().fields[0].name, 'second');
});
test('history bounds memory and ignores unchanged snapshots', () => {
  const history = createDraftHistory({n:0}, 3);
  for (let n = 1; n <= 5; n++) history.record({n});
  assert.equal(history.record({n:5}), false);
  assert.deepEqual(history.undo(), {n:4});
  assert.deepEqual(history.undo(), {n:3});
  assert.equal(history.canUndo, false);
});
