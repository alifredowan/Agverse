// Arabic pages live under /ar so each language has its own crawlable URL.
const raw = window.location.pathname.replace(/\/$/, '') || '/';

export const urlLang = raw === '/ar' || raw.startsWith('/ar/') ? 'ar' : 'en';
/** The page path without the language prefix, e.g. /ar/articles/x -> /articles/x. */
export const pagePath = urlLang === 'ar' ? raw.slice(3) || '/' : raw;

export const prefixFor = (lang) => (lang === 'ar' ? '/ar' : '');

/** The URL of the current page in the given language. */
export const pageUrlFor = (lang) => (pagePath === '/' ? prefixFor(lang) || '/' : prefixFor(lang) + pagePath);

/** Points a CMS link at the right language and page: anchors and site-relative paths get the /ar prefix. */
export function localizeHref(href, lang) {
  if (typeof href !== 'string') return href;
  const prefix = prefixFor(lang);
  if (href.startsWith('#')) return pagePath === '/' ? href : `${prefix}/${href}`;
  if (href.startsWith('/') && !href.startsWith('//') && !/^\/(admin|api|cms-media|ar)(\/|$|#)/.test(href)) {
    return href === '/' ? prefix || '/' : prefix + href;
  }
  return href;
}
