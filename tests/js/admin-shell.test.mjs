import test from 'node:test';
import assert from 'node:assert/strict';
import {mountProductMenu} from '../../src/com_nicode_form_studio/media/js/admin-shell.js';
test('product info closes with Escape and returns keyboard focus; outside clicks close without navigation', () => {
  const handlers = {}, outside = {}, focus = [];
  const menu = {open:true, querySelector:()=>({focus:()=>focus.push('summary')}), contains:target=>target==='inside'};
  const root = {querySelector:()=>menu,addEventListener:(name,fn)=>handlers[name]=fn, ownerDocument:{addEventListener:(name,fn)=>outside[name]=fn}};
  mountProductMenu(root);
  handlers.keydown({key:'Escape',preventDefault:()=>focus.push('prevented')});
  assert.equal(menu.open,false); assert.deepEqual(focus,['summary','prevented']);
  menu.open=true; outside.click({target:'inside'}); assert.equal(menu.open,true);
  outside.click({target:'elsewhere'}); assert.equal(menu.open,false);
});
