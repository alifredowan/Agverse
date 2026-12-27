import React, { useEffect, useId, useRef, useState } from 'react';
import { ChevronDown } from 'lucide-react';
import { safeLink } from './CmsMedia';

/** Desktop menu item that opens a panel of links on hover, click or keyboard. */
export function NavDropdown({ item, link }) {
  const [open, setOpen] = useState(false);
  const root = useRef(null);
  const button = useRef(null);
  const panelId = useId();

  useEffect(() => {
    if (!open) return undefined;
    const onPointerDown = (event) => {
      if (!root.current?.contains(event.target)) setOpen(false);
    };
    const onKeyDown = (event) => {
      if (event.key !== 'Escape') return;
      if (root.current?.contains(document.activeElement)) button.current?.focus();
      setOpen(false);
    };
    document.addEventListener('pointerdown', onPointerDown);
    document.addEventListener('keydown', onKeyDown);
    return () => {
      document.removeEventListener('pointerdown', onPointerDown);
      document.removeEventListener('keydown', onKeyDown);
    };
  }, [open]);

  return (
    <div
      ref={root}
      className="relative"
      onPointerEnter={(event) => event.pointerType === 'mouse' && setOpen(true)}
      onPointerLeave={(event) => event.pointerType === 'mouse' && setOpen(false)}
      onBlur={(event) => event.relatedTarget && !root.current.contains(event.relatedTarget) && setOpen(false)}
    >
      <button
        ref={button}
        type="button"
        aria-expanded={open}
        aria-controls={panelId}
        // Hovering has already opened it for a mouse, so a mouse click must not close it again.
        onClick={(event) => setOpen(event.nativeEvent.pointerType === 'mouse' ? true : !open)}
        className={`flex items-center gap-1 rounded px-1.5 py-0.5 text-sm font-medium transition-colors hover:text-[#8BC34A] focus-visible:ring-1 focus-visible:ring-[#8BC34A] ${open ? 'text-[#8BC34A]' : 'text-white/80'}`}
      >
        {item.label}
        <ChevronDown aria-hidden="true" className={`h-4 w-4 transition-transform duration-200 motion-reduce:transition-none ${open ? 'rotate-180' : ''}`} />
      </button>
      {/* The top padding keeps the pointer inside the menu on its way down to the panel. */}
      <div id={panelId} hidden={!open} className="absolute start-0 top-full z-10 w-80 pt-3">
        <ul className="whitespace-normal rounded-2xl border border-[#0B3D2E]/10 bg-white p-2 shadow-xl dark:border-white/10 dark:bg-[#0B3D2E]">
          {item.submenu.map((sub, index) => (
            <li key={index}>
              <a
                href={safeLink(link(sub.href))}
                onClick={() => setOpen(false)}
                className="block rounded-xl px-4 py-2.5 transition-colors hover:bg-[#F2F7F4] focus-visible:bg-[#F2F7F4] dark:hover:bg-white/10 dark:focus-visible:bg-white/10"
              >
                <span className="block text-sm font-semibold text-[#0B3D2E] dark:text-white">{sub.label}</span>
                {sub.note && <span className="mt-0.5 block text-[0.8125rem] leading-snug text-[#14201B]/70 dark:text-white/70">{sub.note}</span>}
              </a>
            </li>
          ))}
        </ul>
      </div>
    </div>
  );
}

/** The same group inside the mobile drawer, as an expandable list. */
export function NavAccordion({ item, link, onNavigate }) {
  const [open, setOpen] = useState(false);
  const panelId = useId();

  return (
    <div>
      <button
        type="button"
        aria-expanded={open}
        aria-controls={panelId}
        onClick={() => setOpen(!open)}
        className="flex w-full items-center justify-between py-1 text-start text-lg font-medium text-white/90 transition-colors hover:text-[#8BC34A]"
      >
        {item.label}
        <ChevronDown aria-hidden="true" className={`h-5 w-5 transition-transform duration-200 motion-reduce:transition-none ${open ? 'rotate-180' : ''}`} />
      </button>
      <ul id={panelId} hidden={!open} className="mt-2 border-s border-white/20 ps-4">
        {item.submenu.map((sub, index) => (
          <li key={index}>
            <a href={safeLink(link(sub.href))} onClick={onNavigate} className="block py-2.5 text-base text-white/80 transition-colors hover:text-[#8BC34A]">{sub.label}</a>
          </li>
        ))}
      </ul>
    </div>
  );
}
