import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { runInNewContext } from 'node:vm';

const source = readFileSync(new URL('../wordpress/santinnovation/assets/consent.js', import.meta.url), 'utf8');
const storageKey = 'santinnovation-consent-v1';
const lifetime = 180 * 24 * 60 * 60 * 1000;
const initialTime = 1_800_000_000_000;

function browser({ saved = null, blocked = false } = {}) {
  const document = new EventTarget();
  const window = new EventTarget();
  const storage = new Map(saved === null ? [] : [[storageKey, saved]]);
  const events = [];
  let now = initialTime;
  let writes = 0;
  let requests = 0;
  const timers = new Map();
  const nodes = new Map();

  class Element extends EventTarget {
    hidden = true;
    textContent = '';
    isConnected = true;
    focus() { document.activeElement = this; }
    setAttribute() {}
    contains(node) { return node === this || [...nodes.values()].includes(node); }
    querySelector(selector) { return nodes.get(selector); }
  }
  for (const name of ['panel', 'current', 'close', 'announcement', 'title', 'accept', 'refuse', 'open', 'withdraw']) {
    nodes.set(`[data-consent-${name}]`, new Element());
  }
  const content = new Element();
  document.activeElement = content;
  document.visibilityState = 'visible';
  document.querySelector = selector => selector === '#contenu' ? content : nodes.get(selector);
  document.querySelectorAll = selector => [nodes.get(selector)].filter(Boolean);
  window.addEventListener('santinnovation:consent-change', event => events.push(event.detail));
  class ConsentEvent extends Event {
    constructor(type, options) { super(type); this.detail = options.detail; }
  }
  class Clock extends Date {
    static now() { return now; }
  }
  runInNewContext(source, {
    document, window, CustomEvent: ConsentEvent, Date: Clock,
    localStorage: {
      getItem(key) { if (blocked) throw new Error('Storage unavailable'); return storage.get(key) ?? null; },
      setItem(key, value) { if (blocked) throw new Error('Storage unavailable'); storage.set(key, value); writes++; },
      removeItem(key) { if (blocked) throw new Error('Storage unavailable'); storage.delete(key); },
    },
    setTimeout(callback, delay) { const id = timers.size + 1; timers.set(id, { callback, delay }); return id; },
    clearTimeout(id) { timers.delete(id); },
    fetch() { requests++; throw new Error('Consent must not send requests'); },
  });
  return {
    api: window.santinnovationConsent, events, storage, timers,
    click(name) { const node = nodes.get(`[data-consent-${name}]`); node.focus(); node.dispatchEvent(new Event('click')); },
    node(name) { return nodes.get(`[data-consent-${name}]`); },
    advance(duration) { now += duration; },
    storageChanged(value) {
      if (value === null) storage.delete(storageKey); else storage.set(storageKey, value);
      const event = new Event('storage');
      Object.defineProperty(event, 'key', { value: storageKey });
      window.dispatchEvent(event);
    },
    get writes() { return writes; },
    get requests() { return requests; },
    get focused() { return document.activeElement; },
  };
}

test('a first visit remains undecided and makes no audience request or consent write', () => {
  const page = browser();
  assert.equal(page.api.analyticsAllowed(), false);
  assert.equal(page.api.getChoice(), 'undecided');
  assert.equal(page.node('panel').hidden, false);
  assert.equal(page.events.at(-1).analytics, false);
  assert.equal(page.writes, 0);
  assert.equal(page.requests, 0);
});

test('accepting and refusing use the same limited retention', () => {
  for (const [button, choice] of [['accept', 'accepted'], ['refuse', 'refused']]) {
    const page = browser();
    page.click(button);
    const saved = JSON.parse(page.storage.get(storageKey));
    assert.equal(saved.choice, choice);
    assert.equal(saved.expiresAt - saved.decidedAt, lifetime);
    assert.equal(page.api.analyticsAllowed(), choice === 'accepted');
    assert.equal(page.node('panel').hidden, true);
    assert.equal(page.requests, 0);
    assert.ok([...page.timers.values()].every(timer => timer.delay <= 2147483647));
  }
});

test('a saved decision survives a new document without extending its expiry', () => {
  const first = browser();
  first.click('accept');
  const saved = first.storage.get(storageKey);
  const next = browser({ saved });
  assert.equal(next.api.analyticsAllowed(), true);
  assert.equal(next.storage.get(storageKey), saved);
  assert.equal(next.writes, 0);
});

test('withdrawal revokes immediately and preferences can be opened again', () => {
  const page = browser();
  page.click('accept');
  assert.equal(page.node('withdraw').hidden, false);
  page.click('withdraw');
  assert.equal(page.api.analyticsAllowed(), false);
  assert.equal(page.events.at(-1).analytics, false);
  assert.equal(page.node('withdraw').hidden, true);
  assert.equal(page.focused, page.node('open'));
  page.click('open');
  assert.equal(page.node('panel').hidden, false);
});

test('expiry is enforced before checking permission even when timers were suspended', () => {
  const page = browser();
  page.click('accept');
  page.advance(lifetime + 1);
  assert.equal(page.api.analyticsAllowed(), false);
  assert.equal(page.api.getChoice(), 'undecided');
  assert.equal(page.storage.has(storageKey), false);
  assert.equal(page.events.at(-1).analytics, false);
});

test('a withdrawal or cleared choice in another tab revokes the current document', () => {
  const page = browser();
  page.click('accept');
  const saved = JSON.parse(page.storage.get(storageKey));
  page.storageChanged(JSON.stringify({ ...saved, choice: 'refused' }));
  assert.equal(page.api.analyticsAllowed(), false);
  assert.equal(page.api.getChoice(), 'refused');
  page.storageChanged(null);
  assert.equal(page.api.getChoice(), 'undecided');
});

test('invalid, future and excessively long stored choices never grant consent', () => {
  const valid = { version: 1, choice: 'accepted', decidedAt: initialTime - 1000, expiresAt: initialTime - 1000 + lifetime };
  for (const saved of ['invalid JSON', JSON.stringify({ ...valid, version: 2 }), JSON.stringify({ ...valid, expiresAt: valid.expiresAt + 1 }), JSON.stringify({ ...valid, decidedAt: initialTime + 1000 })]) {
    const page = browser({ saved });
    assert.equal(page.api.analyticsAllowed(), false);
    assert.equal(page.api.getChoice(), 'undecided');
  }
});

test('blocked browser storage stays undecided until an explicit choice on that page', () => {
  const page = browser({ blocked: true });
  assert.equal(page.api.analyticsAllowed(), false);
  page.click('accept');
  assert.equal(page.api.analyticsAllowed(), true);
  page.api.withdraw();
  assert.equal(page.api.analyticsAllowed(), false);
  assert.equal(page.requests, 0);
});
