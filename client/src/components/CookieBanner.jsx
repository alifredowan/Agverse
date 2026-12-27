import React, { useState, useEffect } from 'react';
import { motion } from 'framer-motion';
import { setConsent } from '../lib/analytics';

export default function CookieBanner({ onOpenPrivacy, content }) {
  const [isVisible, setIsVisible] = useState(false);

  useEffect(() => {
    if (localStorage.getItem('agverse_cookie_consent')) return undefined;
    const timer = setTimeout(() => setIsVisible(true), 1500);
    return () => clearTimeout(timer);
  }, []);

  const choose = (value) => {
    setConsent(value);
    setIsVisible(false);
  };

  if (!isVisible) return null;

  return (
    <motion.div
      role="region"
      aria-label={content.title}
      initial={{ y: 40, opacity: 0 }}
      animate={{ y: 0, opacity: 1 }}
      className="fixed inset-x-0 bottom-0 sm:inset-x-auto sm:bottom-6 sm:end-6 sm:max-w-sm z-40 bg-[#0B3D2E] text-white px-4 py-3 sm:p-5 sm:rounded-2xl border-t sm:border border-[#8BC34A]/30 shadow-2xl"
    >
      <p className="hidden sm:block font-heading font-bold text-sm mb-1">{content.title}</p>
      <p className="text-xs text-white/80 leading-relaxed">
        {content.body}{' '}
        <button type="button" onClick={onOpenPrivacy} className="text-[#8BC34A] underline hover:text-white">
          {content.privacy}
        </button>
      </p>
      <div className="mt-3 flex items-center gap-2">
        <button type="button" onClick={() => choose('all')} className="btn-primary text-xs !py-2 !px-4">
          {content.acceptAll}
        </button>
        <button type="button" onClick={() => choose('necessary')} className="btn-outline-white text-xs !py-2 !px-3">
          {content.essentialOnly}
        </button>
      </div>
    </motion.div>
  );
}
