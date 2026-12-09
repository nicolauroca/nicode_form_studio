/** Session-only history. No form content is written to browser storage. */
export function createDraftHistory(initial, limit = 60) {
  let entries = [JSON.stringify(initial)], position = 0;
  return {
    record(value) {
      const next = JSON.stringify(value);
      if (next === entries[position]) return false;
      entries.splice(position + 1); entries.push(next);
      if (entries.length > limit) entries.shift();
      position = entries.length - 1; return true;
    },
    undo() { return position > 0 ? JSON.parse(entries[--position]) : null; },
    redo() { return position < entries.length - 1 ? JSON.parse(entries[++position]) : null; },
    get canUndo() { return position > 0; },
    get canRedo() { return position < entries.length - 1; },
  };
}
