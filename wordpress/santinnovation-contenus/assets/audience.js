(() => {
  let sent = false;
  const send = () => {
    if (sent || document.visibilityState !== 'visible' || navigator.webdriver
      || !window.santinnovationConsent?.analyticsAllowed()
      || !window.santinnovationAudience?.endpoint) return;
    sent = true;
    fetch(window.santinnovationAudience.endpoint, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ consent: true }),
      credentials: 'omit',
      referrerPolicy: 'no-referrer',
      cache: 'no-store',
      keepalive: true,
    }).catch(() => {});
  };
  window.addEventListener('santinnovation:consent-change', send);
  document.addEventListener('visibilitychange', send);
  send();
})();
