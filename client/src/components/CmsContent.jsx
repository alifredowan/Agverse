import React, { useState } from 'react';
import { localizeHref } from '../lib/locale';
import CmsMedia, { safeLink } from './CmsMedia';

function inlineText(text) {
  return text.split(/(\*\*[^*]+\*\*|\[[^\]]+\]\([^)]+\))/g).map((part, index) => {
    if (part.startsWith('**') && part.endsWith('**')) return <strong key={index}>{part.slice(2, -2)}</strong>;
    const link = part.match(/^\[([^\]]+)\]\(([^)]+)\)$/);
    const href = safeLink(link?.[2]);
    return href ? <a key={index} href={href} className="underline">{link[1]}</a> : part;
  });
}

export function Paragraphs({ body }) {
  if (typeof body !== 'string') return null;
  return body.trim().split(/\r?\n\s*\r?\n/).filter(Boolean).map((paragraph, index) => {
    if (paragraph.startsWith('## ')) return <h3 key={index} className="mt-7 text-xl font-bold">{inlineText(paragraph.slice(3))}</h3>;
    const lines = paragraph.split(/\r?\n/);
    if (lines.every((line) => line.startsWith('- '))) {
      return <ul key={index} className="mt-5 list-disc ps-6">{lines.map((line, item) => <li key={item}>{inlineText(line.slice(2))}</li>)}</ul>;
    }
    return <p key={index} className="mt-5 whitespace-pre-line leading-relaxed">{inlineText(paragraph)}</p>;
  });
}

export function ContentBlock({ type, content, lang, first }) {
  const Heading = first ? 'h1' : 'h2'; // a page that opens with text still needs its main heading
  return (
    <section className={first ? 'pt-32 pb-8' : 'py-8 last:pb-20'}>
      <div className="section-container max-w-4xl">
        {content.title && <Heading className={`font-heading font-extrabold text-balance ${first ? 'text-4xl sm:text-5xl' : 'text-3xl'}`}>{content.title}</Heading>}
        {type === 'text' && <Paragraphs body={content.body} />}
        {type === 'image' && safeLink(content.image) && (
          <img className="mt-5 w-full rounded-2xl" src={safeLink(content.image)} alt={content.alt || ''} loading="lazy" />
        )}
        {type === 'video' && <CmsMedia {...content} buttonLabel={lang === 'ar' ? 'شاهد الفيديو' : 'Watch video'} youtubeLabel={lang === 'ar' ? 'شاهد على يوتيوب' : 'Watch on YouTube'} />}
      </div>
    </section>
  );
}

const articleCopy = {
  en: { all: 'All', title: 'Articles', intro: 'Field notes, research and updates from the AGverse team.', none: 'No articles have been published yet.', min: 'min read', share: 'Share', copy: 'Copy link', copied: 'Link copied', back: 'All articles', read: 'Read article' },
  ar: { all: 'الكل', title: 'المقالات', intro: 'ملاحظات ميدانية وأبحاث وتحديثات من فريق AGverse.', none: 'لا توجد مقالات منشورة بعد.', min: 'دقائق قراءة', share: 'مشاركة', copy: 'نسخ الرابط', copied: 'تم نسخ الرابط', back: 'كل المقالات', read: 'اقرأ المقال' },
};

function formatDate(value, lang) {
  if (!value) return null;
  return new Date(`${value}T00:00:00`).toLocaleDateString(lang === 'ar' ? 'ar-AE' : 'en-GB', { day: 'numeric', month: 'long', year: 'numeric' });
}

function Meta({ category, date, minutes, lang }) {
  const copy = articleCopy[lang];
  const parts = [category, formatDate(date, lang), minutes ? `${minutes} ${copy.min}` : null].filter(Boolean);
  if (!parts.length) return null;
  return <p className="text-sm font-medium text-[#0B3D2E]/70 dark:text-[#F2F7F4]/70">{parts.join(' · ')}</p>;
}

function ShareBar({ title, lang }) {
  const copy = articleCopy[lang];
  const [copied, setCopied] = useState(false);
  const url = window.location.href;
  const encoded = encodeURIComponent(url);
  const text = encodeURIComponent(title || '');
  const targets = [
    ['LinkedIn', `https://www.linkedin.com/sharing/share-offsite/?url=${encoded}`],
    ['X', `https://x.com/intent/post?url=${encoded}&text=${text}`],
    ['WhatsApp', `https://wa.me/?text=${text}%20${encoded}`],
  ];
  const copyLink = () => navigator.clipboard?.writeText(url).then(() => { setCopied(true); setTimeout(() => setCopied(false), 2000); });
  const chip = 'rounded-full border border-[#0B3D2E]/15 dark:border-white/15 px-4 py-1.5 text-sm font-medium hover:border-[#8BC34A] hover:text-[#0B3D2E] dark:hover:text-[#8BC34A] transition-colors';
  return (
    <div className="mt-12 flex flex-wrap items-center gap-2 border-t border-[#0B3D2E]/10 dark:border-white/10 pt-6">
      <span className="me-2 text-sm font-semibold">{copy.share}</span>
      {targets.map(([name, href]) => <a key={name} className={chip} href={href} target="_blank" rel="noopener noreferrer">{name}</a>)}
      <button type="button" className={chip} onClick={copyLink} aria-live="polite">{copied ? copy.copied : copy.copy}</button>
    </div>
  );
}

export function Articles({ article, articles = [], meta, lang }) {
  const localized = (entry) => Object.fromEntries(Object.entries(entry?.en || {}).map(([key, value]) => [key, entry?.[lang]?.[key] || value]));
  const copy = articleCopy[lang];
  const [category, setCategory] = useState('');

  if (article) {
    const entry = localized(article);
    return (
      <article className="section-container max-w-3xl pt-32 pb-20">
        <a href={localizeHref('/articles', lang)} className="text-sm font-semibold text-[#0B3D2E] dark:text-[#8BC34A] hover:underline underline-offset-4">
          <span aria-hidden="true">{lang === 'ar' ? '→' : '←'}</span> {copy.back}
        </a>
        <h1 className="font-heading text-4xl sm:text-5xl font-extrabold mt-6 leading-tight text-balance">{entry.title}</h1>
        {entry.summary && <p className="mt-4 text-lg leading-relaxed text-[#14201B]/75 dark:text-[#F2F7F4]/75">{entry.summary}</p>}
        <div className="mt-5"><Meta category={entry.category} date={meta?.date} minutes={meta?.readingMinutes} lang={lang} /></div>
        {safeLink(entry.cover) && <img className="mt-8 w-full rounded-2xl" src={safeLink(entry.cover)} alt={entry.alt || ''} />}
        <div className="text-[1.0625rem]"><Paragraphs body={entry.body} /></div>
        <ShareBar title={entry.title} lang={lang} />
      </article>
    );
  }

  const items = articles.map((item) => ({ ...item, entry: localized(item) }));
  const categories = [...new Set(items.map((item) => item.entry.category).filter(Boolean))];
  const shown = category ? items.filter((item) => item.entry.category === category) : items;
  const chip = (active) => `rounded-full px-4 py-1.5 text-sm font-semibold transition-colors ${active ? 'bg-[#0B3D2E] text-white dark:bg-[#8BC34A] dark:text-[#0B3D2E]' : 'bg-white dark:bg-white/5 border border-[#0B3D2E]/10 dark:border-white/10 hover:border-[#8BC34A]'}`;

  return (
    <section className="section-container max-w-5xl pt-32 pb-20">
      <h1 className="font-heading text-4xl sm:text-5xl font-extrabold">{copy.title}</h1>
      <p className="mt-3 text-lg text-[#14201B]/70 dark:text-[#F2F7F4]/70">{copy.intro}</p>
      {categories.length > 1 && (
        <div className="mt-8 flex flex-wrap gap-2" role="group" aria-label={copy.title}>
          {['', ...categories].map((name) => (
            <button key={name || 'all'} type="button" aria-pressed={category === name} className={chip(category === name)} onClick={() => setCategory(name)}>{name || copy.all}</button>
          ))}
        </div>
      )}
      {!items.length && <p className="mt-10">{copy.none}</p>}
      <div className="mt-10 grid gap-x-8 gap-y-12 md:grid-cols-2">
        {shown.map(({ slug, entry, date, readingMinutes }) => (
          <article key={slug} className="group">
            <a href={localizeHref(`/articles/${slug}`, lang)} className="block">
              {safeLink(entry.cover) && (
                <div className="overflow-hidden rounded-2xl">
                  <img className="w-full aspect-video object-cover transition-transform duration-500 group-hover:scale-[1.03]" src={safeLink(entry.cover)} alt={entry.alt || ''} loading="lazy" />
                </div>
              )}
              <div className="mt-4"><Meta category={entry.category} date={date} minutes={readingMinutes} lang={lang} /></div>
              <h2 className="mt-2 font-heading text-2xl font-bold leading-snug group-hover:underline underline-offset-4">{entry.title}</h2>
            </a>
            {entry.summary && <p className="mt-2 leading-relaxed text-[#14201B]/75 dark:text-[#F2F7F4]/75">{entry.summary}</p>}
          </article>
        ))}
      </div>
    </section>
  );
}
