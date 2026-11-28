import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { runInNewContext } from 'node:vm';

const source = await readFile(new URL('../../wordpress/santinnovation-contenus/assets/audience.js', import.meta.url), 'utf8');

function browser({ accepted = false, visible = true, automated = false } = {}) {
  const requests = [];
  const events = new Map();
  const context = {
    document: {
      visibilityState: visible ? 'visible' : 'hidden',
      addEventListener: (name, handler) => events.set(name, handler),
    },
    navigator: { webdriver: automated },
    window: {
      santinnovationConsent: { analyticsAllowed: () => accepted },
      santinnovationAudience: { endpoint: 'https://example.invalid/audience' },
      addEventListener: (name, handler) => events.set(name, handler),
    },
    fetch: (url, options) => { requests.push({ url, options }); return Promise.resolve(); },
  };
  runInNewContext(source, context);
  return {
    requests,
    accept(value) { accepted = value; events.get('santinnovation:consent-change')(); },
    show() { context.document.visibilityState = 'visible'; events.get('visibilitychange')(); },
  };
}

const undecided = browser();
assert.equal(undecided.requests.length, 0);
undecided.accept(false);
assert.equal(undecided.requests.length, 0);
undecided.accept(true);
assert.equal(undecided.requests.length, 1);
undecided.accept(false);
undecided.accept(true);
assert.equal(undecided.requests.length, 1);
const request = undecided.requests[0].options;
assert.equal(request.body, '{"consent":true}');
assert.equal(request.credentials, 'omit');
assert.equal(request.referrerPolicy, 'no-referrer');
assert.equal(request.cache, 'no-store');

const hidden = browser({ accepted: true, visible: false });
assert.equal(hidden.requests.length, 0);
hidden.accept(false);
hidden.show();
assert.equal(hidden.requests.length, 0);
const foreground = browser({ accepted: true, visible: false });
foreground.show();
assert.equal(foreground.requests.length, 1);
assert.equal(browser({ accepted: true }).requests.length, 1);
assert.equal(browser({ accepted: true, automated: true }).requests.length, 0);
console.log(JSON.stringify({ audienceClient: 'passed', syntheticOnly: true }));
