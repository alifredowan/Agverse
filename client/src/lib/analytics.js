// Google Analytics 4, loaded only after the visitor accepts all cookies.
const CONSENT_KEY = 'agverse_cookie_consent';
let loadedId = null;

export const hasAnalyticsConsent = () => localStorage.getItem(CONSENT_KEY) === 'all';

export function setConsent(value) {
  localStorage.setItem(CONSENT_KEY, value);
  window.dispatchEvent(new Event('agverse-consent'));
}

export function loadAnalytics(id) {
  if (!id || loadedId || !/^G-[A-Z0-9]{4,}$/.test(id) || !hasAnalyticsConsent()) return;
  loadedId = id;
  window.dataLayer = window.dataLayer || [];
  window.gtag = function gtag() { window.dataLayer.push(arguments); }; // eslint-disable-line prefer-rest-params
  window.gtag('js', new Date());
  window.gtag('config', id, { anonymize_ip: true });
  const script = document.createElement('script');
  script.async = true;
  script.src = `https://www.googletagmanager.com/gtag/js?id=${encodeURIComponent(id)}`;
  document.head.append(script);
}

/** Records a conversion such as a submitted form; does nothing without consent. */
export function track(event, params = {}) {
  if (loadedId && typeof window.gtag === 'function') window.gtag('event', event, params);
}
