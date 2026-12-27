import React from 'react';
import { ArrowUp, CalendarDays, Mail, MapPin, Phone } from 'lucide-react';
import { safeLink } from './CmsMedia';

const socials = [
  ['linkedin', 'LinkedIn', 'M6.5 8.8a1.6 1.6 0 1 0 0-3.2 1.6 1.6 0 0 0 0 3.2ZM5.1 10.2h2.8v8.5H5.1v-8.5Zm4.6 0h2.7v1.2c.5-.8 1.4-1.4 2.7-1.4 2.5 0 3.4 1.6 3.4 4v4.7h-2.8v-4.3c0-1.1-.3-2-1.5-2s-1.7.9-1.7 2v4.3H9.7v-8.5Z'],
  ['x', 'X (Twitter)', 'M16.9 4.5h2.6l-5.7 6.5 6.7 8.5h-5.2l-4.1-5.2-4.7 5.2H3.9l6.1-6.9-6.4-8.1h5.4l3.7 4.8 4.2-4.8Zm-.9 13.5h1.4L8.1 5.9H6.6L16 18Z'],
  ['instagram', 'Instagram', 'M8 3.5h8A4.5 4.5 0 0 1 20.5 8v8a4.5 4.5 0 0 1-4.5 4.5H8A4.5 4.5 0 0 1 3.5 16V8A4.5 4.5 0 0 1 8 3.5Zm0 1.8A2.7 2.7 0 0 0 5.3 8v8A2.7 2.7 0 0 0 8 18.7h8a2.7 2.7 0 0 0 2.7-2.7V8A2.7 2.7 0 0 0 16 5.3H8Zm4 2.6a4.1 4.1 0 1 1 0 8.2 4.1 4.1 0 0 1 0-8.2Zm0 1.8a2.3 2.3 0 1 0 0 4.6 2.3 2.3 0 0 0 0-4.6Zm4.3-3a1 1 0 1 1 0 2 1 1 0 0 1 0-2Z'],
  ['facebook', 'Facebook', 'M13.6 20.5v-7.7h2.6l.4-3h-3V7.9c0-.9.2-1.5 1.5-1.5h1.6V3.7c-.3 0-1.2-.1-2.3-.1-2.3 0-3.9 1.4-3.9 4v2.2H7.9v3h2.6v7.7h3.1Z'],
];

/** Planted rows running to the horizon, drawn in the current text colour. */
function FieldRows() {
  const rows = Array.from({ length: 25 }, (_, index) => index - 12);
  return (
    <svg viewBox="0 0 1440 150" preserveAspectRatio="none" aria-hidden="true" className="absolute inset-x-0 bottom-0 h-28 w-full text-[#0B3D2E]/15 dark:text-[#8BC34A]/20 [mask-image:linear-gradient(to_bottom,transparent,black)]">
      {rows.map((row) => (
        <path key={row} d={`M${720 + row * 34} 0 Q${720 + row * 70} 60 ${720 + row * 190} 150`} fill="none" stroke="currentColor" strokeWidth="1.5" vectorEffect="non-scaling-stroke" />
      ))}
    </svg>
  );
}

const linkClass = 'inline-block py-1.5 text-[#14201B]/80 dark:text-white/75 hover:text-[#0B3D2E] dark:hover:text-[#8BC34A] hover:underline underline-offset-4 transition-colors';
const headingClass = 'font-heading text-base font-bold text-[#0B3D2E] dark:text-white mb-3';

export default function Footer({ t, onOpenPrivacy, onOpenTerms, onOpenAudit }) {
  const footer = t.footer;
  const reduceMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  return (
    <footer className="relative overflow-hidden bg-[#EAE3D3] dark:bg-[#06251C] text-[#14201B] dark:text-white transition-colors duration-300">
      <FieldRows />
      <div className="section-container relative pt-16 pb-8">
        <div className="grid grid-cols-2 gap-x-6 gap-y-12 lg:grid-cols-12 lg:gap-x-8">
          {/* Brand */}
          <div className="col-span-2 lg:col-span-4">
            <a href={t.homeHref} className="inline-flex items-center gap-3" aria-label={t.brand}>
              <span className="flex h-11 w-11 items-center justify-center rounded-full bg-[#0B3D2E] p-2 dark:ring-1 dark:ring-[#8BC34A]/40">
                {safeLink(t.logo) ? <img src={safeLink(t.logo)} alt="" className="h-full w-full object-contain" /> : (
                  <svg viewBox="0 0 40 40" fill="none" aria-hidden="true" className="h-full w-full">
                    <circle cx="20" cy="20" r="18" stroke="#8BC34A" strokeWidth="2.5" strokeDasharray="3 3" />
                    <path d="M12 28C14 20 20 13 28 12C28 20 22 27 12 28Z" fill="#8BC34A" />
                    <path d="M14 26C18 24 23 20 26 14" stroke="#0B3D2E" strokeWidth="2" strokeLinecap="round" />
                  </svg>
                )}
              </span>
              <span className="font-heading text-3xl font-extrabold tracking-tight text-[#0B3D2E] dark:text-white" dir="ltr">
                {t.brand === 'AGverse' ? <>AG<span className="text-[#47761A] dark:text-[#8BC34A]">verse</span></> : t.brand}
              </span>
            </a>
            <p className="mt-5 max-w-xs text-lg leading-snug text-[#14201B]/85 dark:text-white/85 text-balance">{footer.tagline}</p>
            <ul className="mt-6 flex gap-2">
              {socials.filter(([key]) => safeLink(footer[key])).map(([key, name, path]) => (
                <li key={key}>
                  <a href={safeLink(footer[key])} target="_blank" rel="noopener noreferrer" aria-label={name} className="flex h-11 w-11 items-center justify-center rounded-full border border-[#0B3D2E]/25 text-[#0B3D2E] hover:border-[#0B3D2E] hover:bg-[#0B3D2E] hover:text-white dark:border-white/20 dark:text-white dark:hover:border-[#8BC34A] dark:hover:bg-[#8BC34A] dark:hover:text-[#0B3D2E] transition-colors">
                    <svg viewBox="0 0 24 24" className="h-5 w-5" fill="currentColor" fillRule="evenodd" aria-hidden="true"><path d={path} /></svg>
                  </a>
                </li>
              ))}
            </ul>
          </div>

          {/* Link groups */}
          {(footer.groups || []).map((group) => (
            <nav key={group.title} aria-label={group.title} className="lg:col-span-2">
              <h2 className={headingClass}>{group.title}</h2>
              <ul className="text-sm">
                {(group.links || []).map((link) => (
                  <li key={link.href + link.label}><a href={safeLink(t.link(link.href))} className={linkClass}>{link.label}</a></li>
                ))}
              </ul>
            </nav>
          ))}

          {/* Contact */}
          <div className="col-span-2 lg:col-span-4 lg:ps-6">
            <h2 className={headingClass}>{footer.contactTitle}</h2>
            <address className="space-y-1.5 text-sm not-italic text-[#14201B]/80 dark:text-white/75">
              {footer.location && <p className="flex items-start gap-3 py-1"><MapPin className="mt-0.5 h-4 w-4 shrink-0 text-[#47761A] dark:text-[#8BC34A]" aria-hidden="true" />{footer.location}</p>}
              {footer.email && <p className="flex items-center gap-3"><Mail className="h-4 w-4 shrink-0 text-[#47761A] dark:text-[#8BC34A]" aria-hidden="true" /><a href={`mailto:${footer.email}`} className={linkClass}>{footer.email}</a></p>}
              {footer.phone && <p className="flex items-center gap-3 py-1"><Phone className="h-4 w-4 shrink-0 text-[#47761A] dark:text-[#8BC34A]" aria-hidden="true" /><span dir="ltr">{footer.phone}</span></p>}
            </address>
            <button type="button" onClick={onOpenAudit} className="mt-5 inline-flex items-center gap-2.5 rounded-full bg-[#0B3D2E] px-6 py-3 text-sm font-semibold text-white hover:bg-[#135340] dark:bg-[#8BC34A] dark:text-[#0B3D2E] dark:hover:bg-[#9CCC65] transition-colors">
              <CalendarDays className="h-4 w-4" aria-hidden="true" />
              {footer.callLabel}
            </button>
          </div>
        </div>

        {/* Legal */}
        <div className="mt-14 flex flex-col-reverse gap-4 border-t border-[#0B3D2E]/20 pt-6 text-sm text-[#14201B]/75 dark:border-white/15 dark:text-white/70 sm:flex-row sm:items-center sm:justify-between">
          <p>{footer.copyright}</p>
          <div className="flex flex-wrap items-center gap-x-6 gap-y-2">
            <button type="button" onClick={onOpenPrivacy} className={linkClass}>{footer.privacy}</button>
            <button type="button" onClick={onOpenTerms} className={linkClass}>{footer.terms}</button>
            <button type="button" onClick={() => window.scrollTo({ top: 0, behavior: reduceMotion() ? 'auto' : 'smooth' })} className={`${linkClass} !inline-flex items-center gap-1.5`}>
              {footer.backToTop}<ArrowUp className="h-4 w-4" aria-hidden="true" />
            </button>
          </div>
        </div>
      </div>
    </footer>
  );
}
