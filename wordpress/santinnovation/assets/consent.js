(function () {
  'use strict';

  const storageKey = 'santinnovation-consent-v1';
  const lifetime = 180 * 24 * 60 * 60 * 1000;
  const maximumTimer = 2147483647;
  let choice = null;
  let persisted = false;
  let expirationTimer;
  let returnFocus = null;

  const panel = document.querySelector('[data-consent-panel]');
  if (!panel) return;
  const description = panel.querySelector('[data-consent-current]');
  const closeButton = panel.querySelector('[data-consent-close]');
  const announcement = document.querySelector('[data-consent-announcement]');
  const openButtons = document.querySelectorAll('[data-consent-open]');
  const withdrawButtons = document.querySelectorAll('[data-consent-withdraw]');

  function readChoice() {
    try {
      const raw = localStorage.getItem(storageKey);
      if (!raw) return null;
      const saved = JSON.parse(raw);
      const now = Date.now();
      if (saved?.version === 1
        && ['accepted', 'refused'].includes(saved.choice)
        && Number.isFinite(saved.decidedAt) && saved.decidedAt > 0 && saved.decidedAt <= now
        && saved.expiresAt === saved.decidedAt + lifetime && saved.expiresAt > now) {
        return saved;
      }
      localStorage.removeItem(storageKey);
    } catch {
      // A blocked or invalid storage entry never grants consent.
    }
    return null;
  }

  function notify() {
    window.dispatchEvent(new CustomEvent('santinnovation:consent-change', {
      detail: {
        analytics: choice?.choice === 'accepted',
        choice: choice?.choice || 'undecided',
        expiresAt: choice?.expiresAt || null,
      },
    }));
  }

  function render() {
    if (choice && !panel.hidden) restoreFocus();
    withdrawButtons.forEach(button => { button.hidden = choice?.choice !== 'accepted'; });
    closeButton.hidden = !choice;
    description.textContent = choice?.choice === 'accepted'
      ? 'Votre choix actuel autorise la mesure d’audience.'
      : choice?.choice === 'refused'
        ? 'Votre choix actuel refuse la mesure d’audience.'
        : '';
    panel.hidden = Boolean(choice);
  }

  function scheduleExpiration() {
    clearTimeout(expirationTimer);
    if (!choice) return;
    expirationTimer = setTimeout(() => {
      expireChoice();
      scheduleExpiration();
    }, Math.min(choice.expiresAt - Date.now(), maximumTimer));
  }

  function expireChoice() {
    if (!choice || choice.expiresAt > Date.now()) return;
    choice = null;
    persisted = false;
    try { localStorage.removeItem(storageKey); } catch { /* Storage can be unavailable. */ }
    render();
    notify();
  }

  function restoreFocus() {
    if (returnFocus?.isConnected) {
      returnFocus.focus();
    } else if ([...withdrawButtons].includes(document.activeElement)) {
      openButtons[0]?.focus({ preventScroll: true });
    } else if (panel.contains(document.activeElement)) {
      const content = document.querySelector('#contenu');
      if (content) {
        content.setAttribute('tabindex', '-1');
        content.focus({ preventScroll: true });
      }
    }
    returnFocus = null;
  }

  function decide(value) {
    const now = Date.now();
    choice = { version: 1, choice: value, decidedAt: now, expiresAt: now + lifetime };
    persisted = false;
    try {
      localStorage.setItem(storageKey, JSON.stringify(choice));
      persisted = true;
    } catch {
      // The explicit choice remains valid in memory for this document.
    }
    scheduleExpiration();
    restoreFocus();
    render();
    announcement.textContent = value === 'accepted'
      ? (persisted ? 'Votre accord pour la mesure d’audience est enregistré.' : 'La mesure d’audience est autorisée pour cette page.')
      : 'La mesure d’audience est refusée.';
    notify();
  }

  function openPreferences() {
    expireChoice();
    returnFocus = document.activeElement;
    panel.hidden = false;
    panel.querySelector('[data-consent-title]').focus();
  }

  choice = readChoice();
  persisted = Boolean(choice);
  window.santinnovationConsent = Object.freeze({
    analyticsAllowed() {
      expireChoice();
      return choice?.choice === 'accepted';
    },
    getChoice() {
      expireChoice();
      return choice?.choice || 'undecided';
    },
    openPreferences,
    withdraw() { decide('refused'); },
  });

  panel.querySelector('[data-consent-accept]').addEventListener('click', () => decide('accepted'));
  panel.querySelector('[data-consent-refuse]').addEventListener('click', () => decide('refused'));
  closeButton.addEventListener('click', () => { restoreFocus(); panel.hidden = true; });
  panel.addEventListener('keydown', event => {
    if (event.key === 'Escape' && choice) {
      event.preventDefault();
      restoreFocus();
      panel.hidden = true;
    }
  });
  openButtons.forEach(button => {
    button.hidden = false;
    button.addEventListener('click', openPreferences);
  });
  withdrawButtons.forEach(button => { button.addEventListener('click', () => decide('refused')); });
  window.addEventListener('storage', event => {
    if (event.key !== storageKey && event.key !== null) return;
    choice = readChoice();
    persisted = Boolean(choice);
    scheduleExpiration();
    render();
    notify();
  });
  document.addEventListener('visibilitychange', () => {
    if (document.visibilityState !== 'visible') return;
    if (persisted) {
      choice = readChoice();
      persisted = Boolean(choice);
      render();
      scheduleExpiration();
      notify();
    } else {
      expireChoice();
    }
  });

  render();
  scheduleExpiration();
  notify();
})();
