import React, { useState } from 'react';
import { track } from '../lib/analytics';

const copy = {
  en: { title: 'Email me this estimate', name: 'Your name', email: 'Email address', send: 'Send', sending: 'Sending…', done: 'Sent. Check your inbox for the estimate.', failed: "We couldn't send the estimate. Please try again." },
  ar: { title: 'أرسلوا لي هذا التقدير', name: 'الاسم', email: 'البريد الإلكتروني', send: 'إرسال', sending: 'جارٍ الإرسال…', done: 'تم الإرسال. تحقق من بريدك الإلكتروني.', failed: 'تعذر إرسال التقدير. يرجى المحاولة مرة أخرى.' },
};

export default function RoiReportForm({ lang, hectares, cropId, waterCost }) {
  const text = copy[lang] || copy.en;
  const [status, setStatus] = useState('idle');
  const field = 'min-w-0 flex-1 px-3.5 py-2.5 rounded-lg bg-white/10 border border-white/20 text-white placeholder:text-white/60 text-sm focus:outline-none focus:ring-2 focus:ring-[#8BC34A]';

  const submit = async (event) => {
    event.preventDefault();
    const form = new FormData(event.currentTarget);
    setStatus('sending');
    try {
      const response = await fetch('/api/roi-report', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ ...Object.fromEntries(form), hectares, cropId, waterCost }),
      });
      if (!response.ok) throw new Error();
      track('generate_lead', { form: 'roi_report' });
      setStatus('done');
    } catch {
      setStatus('failed');
    }
  };

  if (status === 'done') return <p role="status" className="mt-6 text-sm font-semibold text-[#8BC34A]">{text.done}</p>;
  return (
    <form onSubmit={submit} className="mt-6">
      <p className="text-sm font-semibold mb-2">{text.title}</p>
      <div className="flex flex-col sm:flex-row gap-2">
        <input className={field} name="fullName" required maxLength={255} autoComplete="name" aria-label={text.name} placeholder={text.name} />
        <input className={field} name="email" type="email" required maxLength={255} autoComplete="email" aria-label={text.email} placeholder={text.email} />
        <input name="bot_check" tabIndex={-1} autoComplete="off" aria-hidden="true" className="hidden" />
        <button type="submit" disabled={status === 'sending'} className="btn-outline-white text-xs !py-2.5 !px-6 disabled:opacity-60">{status === 'sending' ? text.sending : text.send}</button>
      </div>
      {status === 'failed' && <p role="alert" className="mt-2 text-sm text-red-200">{text.failed}</p>}
    </form>
  );
}
