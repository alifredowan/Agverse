const data = window.cms;
const offline = { audits: data.audits === null, messages: data.messages === null };
data.audits ??= [];
data.messages ??= [];
const isAdmin = data.account.role === 'admin';
const entries = data.entries;
const files = data.files;
const csrf = document.querySelector('meta[name=csrf-token]').content;
const view = document.querySelector('#view');
const crumbs = document.querySelector('#crumbs');
const BLOCKS = ['hero', 'about', 'technology', 'stats', 'ctaBanner', 'sustainability', 'roi', 'ndviDemo', 'caseStudies', 'faq', 'contact', 'text', 'image', 'video'];
const REPEATABLE = ['text', 'image', 'video'];
const ARTICLE_FIELDS = { title: '', summary: '', category: '', cover: '', alt: '', body: '', seoTitle: '', seoDescription: '' };
const WORDS = { cta: 'CTA', ndvi: 'NDVI', roi: 'ROI', seo: 'SEO', faq: 'FAQ', mp4: 'MP4', url: 'URL', href: 'link', rgb: 'RGB', id: 'ID', ai: 'AI', bg: 'background', youtube: 'YouTube' };
const LANGS = [['en', 'English'], ['ar', 'العربية']];

const state = { current: null, dirty: false, busy: false, lang: 'en', query: '', filter: 'all', selected: null };

/* ---------- Helpers ---------- */

function h(tag, attrs = {}, ...children) {
    const node = document.createElement(tag);
    for (const [key, value] of Object.entries(attrs || {})) {
        if (value === null || value === undefined || value === false) continue;
        if (key === 'class') node.className = value;
        else if (key === 'text') node.textContent = value;
        else if (key.startsWith('on')) node.addEventListener(key.slice(2), value);
        else if (key in node && typeof value !== 'string') node[key] = value;
        else node.setAttribute(key, value === true ? '' : value);
    }
    for (const child of children.flat()) {
        if (child === null || child === undefined || child === false) continue;
        node.append(child instanceof Node ? child : document.createTextNode(String(child)));
    }
    return node;
}

function icon(name, cls = '') {
    const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    svg.setAttribute('class', ('ic ' + cls).trim());
    svg.setAttribute('aria-hidden', 'true');
    const use = document.createElementNS('http://www.w3.org/2000/svg', 'use');
    use.setAttribute('href', '#i-' + name);
    svg.append(use);
    return svg;
}

function humanize(key) {
    const words = String(key).replace(/([a-z0-9])([A-Z])/g, '$1 $2').replace(/[-_]+/g, ' ').trim().split(/\s+/);
    const text = words.map((word) => WORDS[word.toLowerCase()] ?? word.toLowerCase()).join(' ');
    return text.charAt(0).toUpperCase() + text.slice(1);
}

const dateFmt = new Intl.DateTimeFormat('en-GB', { day: 'numeric', month: 'short', year: 'numeric' });
const timeFmt = new Intl.DateTimeFormat('en-GB', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
function when(value, withTime = false) {
    if (!value) return '—';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return '—';
    const days = Math.floor((Date.now() - date.getTime()) / 86400000);
    if (!withTime && days === 0) return 'Today';
    if (!withTime && days === 1) return 'Yesterday';
    return (withTime ? timeFmt : dateFmt).format(date);
}

function badge(label, tone = '') {
    return h('span', { class: ('badge ' + tone).trim(), text: label });
}

function plural(count, word) {
    return `${count} ${word}${count === 1 ? '' : 's'}`;
}

function setDirty(value) {
    state.dirty = value;
    document.body.classList.toggle('is-dirty', value);
}

async function request(path, body) {
    const headers = { Accept: 'application/json', 'X-CSRF-TOKEN': csrf };
    if (!(body instanceof FormData)) headers['Content-Type'] = 'application/json';
    const response = await fetch(path, { method: 'POST', headers, body: body instanceof FormData ? body : JSON.stringify(body) });
    const payload = await response.json().catch(() => ({}));
    if (!response.ok) {
        const errors = Object.values(payload.errors || {}).flat().join('\n');
        throw new Error(errors || (response.status === 419 ? 'Your session expired. Reload the page and sign in again.' : payload.message || 'The request failed. Check your connection and try again.'));
    }
    return payload;
}

/* ---------- Entry facts ---------- */

const KIND_ROUTE = { page: 'pages', article: 'articles', settings: 'settings' };

function entryTitle(entry) {
    if (entry.kind === 'settings') return 'Site settings';
    const draft = entry.draft || {};
    const title = entry.kind === 'page' ? draft.content?.en?.meta?.title : draft.en?.title;
    if (entry.kind === 'page' && entry.slug === 'home') return 'Homepage';
    return title || humanize(entry.slug || 'untitled');
}

function entryPath(entry) {
    if (entry.kind === 'article') return '/articles/' + (entry.slug || '…');
    if (entry.kind === 'settings') return 'Header, footer & legal';
    return entry.slug === 'home' ? '/' : '/' + (entry.slug || '…');
}

function entryStatus(entry) {
    if (!entry.id) return { label: 'Not saved', tone: '' };
    if (!entry.published) return { label: 'Draft', tone: 'warn' };
    if (JSON.stringify(entry.published) !== JSON.stringify(entry.draft)) return { label: 'Unpublished changes', tone: 'info' };
    return { label: 'Published', tone: 'ok' };
}

function statusKey(entry) {
    return { Draft: 'draft', 'Unpublished changes': 'changed', Published: 'published' }[entryStatus(entry).label] || 'draft';
}

/* Follow-up stages. Keep in sync with CmsController::LEAD_STAGES; the first stage is where new submissions start. */
const STAGES = {
    audits: [
        { key: 'pending', label: 'New', tone: 'warn', hint: 'Not answered yet.' },
        { key: 'contacted', label: 'Contacted', tone: 'info', hint: 'You replied or called; waiting to agree a visit.' },
        { key: 'scheduled', label: 'Visit scheduled', tone: 'info', hint: 'Audit date agreed. Note the date below.' },
        { key: 'completed', label: 'Completed', tone: 'ok', hint: 'Audit done and report sent.' },
        { key: 'declined', label: 'Declined', tone: '', hint: 'Not a fit, or the farm owner cancelled.' },
    ],
    messages: [
        { key: 'new', label: 'New', tone: 'warn', hint: 'Not answered yet.' },
        { key: 'replied', label: 'Replied', tone: 'ok', hint: 'You answered this message.' },
        { key: 'closed', label: 'Closed', tone: '', hint: 'Nothing more to do.' },
    ],
};

function stage(kind, status) {
    return STAGES[kind].find((s) => s.key === status) ?? { key: status, label: humanize(status), tone: '', hint: '' };
}

function stageBadge(kind, status) {
    const s = stage(kind, status);
    return badge(s.label, s.tone);
}

function unread(list) {
    return list.filter((item) => !item.read_at).length;
}

async function updateLead(kind, item, changes) {
    const saved = await request(`/admin/leads/${kind}/${item.id}`, changes);
    Object.assign(item, saved);
    setNav(kind);
    return item;
}

/* ---------- Router ---------- */

let lastHash = location.hash;
let ignoreHash = false;

function go(hash) { location.hash = hash; }

window.addEventListener('hashchange', () => {
    if (ignoreHash) { ignoreHash = false; return; }
    if (state.dirty && !confirm('You have unsaved changes. Leave without saving?')) {
        ignoreHash = true;
        location.hash = lastHash;
        return;
    }
    setDirty(false);
    route();
});

window.addEventListener('beforeunload', (event) => { if (state.dirty) event.preventDefault(); });

function setCrumbs(...items) {
    crumbs.replaceChildren();
    items.forEach(([label, href], index) => {
        if (index) crumbs.append(icon('chevron'));
        crumbs.append(href ? h('a', { href, text: label }) : h('span', { 'aria-current': 'page', text: label }));
    });
}

function setNav(name) {
    document.querySelectorAll('#nav a[data-route]').forEach((link) => {
        if (link.dataset.route === name) link.setAttribute('aria-current', 'page');
        else link.removeAttribute('aria-current');
    });
    const counts = {
        audits: [unread(data.audits), true],
        messages: [unread(data.messages), true],
    };
    document.querySelectorAll('#nav [data-count]').forEach((node) => {
        const [count, hot] = counts[node.dataset.count];
        node.textContent = count ? String(count) : '';
        node.hidden = !count;
        node.classList.toggle('hot', hot && count > 0);
    });
}

function route() {
    lastHash = location.hash || '#/dashboard';
    const [, name = 'dashboard', arg] = lastHash.replace(/^#/, '').split('/');
    state.query = '';
    state.filter = 'all';
    state.selected = null;
    view.replaceChildren();
    window.scrollTo(0, 0);

    if (!isAdmin && ['audits', 'messages', 'settings', 'users'].includes(name)) return missing('Only admins can open this', 'Ask an admin if you need access.');
    if (name === 'users') return team();
    if (name === 'security') return security();
    if (name === 'pages') return contentList('page');
    if (name === 'articles') return contentList('article');
    if (name === 'audits') return inbox('audits');
    if (name === 'messages') return inbox('messages');
    if (name === 'settings') {
        const settings = entries.find((e) => e.kind === 'settings');
        return settings ? editor(settings) : missing('Site settings are not set up yet', 'Run the CMS seeder to create the default site settings.');
    }
    if (name === 'edit') {
        const entry = entries.find((e) => String(e.id) === arg);
        return entry ? editor(entry) : missing('This entry no longer exists', 'It may have been removed. Go back to the list and pick another one.');
    }
    if (name === 'new' && arg === 'page') {
        const meta = { title: '', description: '' };
        return editor({ kind: 'page', slug: '', draft: { blocks: [], content: { en: { meta: { ...meta } }, ar: { meta: { ...meta } } } } });
    }
    if (name === 'new' && arg === 'article') {
        return editor({ kind: 'article', slug: '', draft: { en: { ...ARTICLE_FIELDS }, ar: { ...ARTICLE_FIELDS } } });
    }
    return dashboard();
}

function missing(title, body) {
    setNav('');
    setCrumbs(['Dashboard', '#/dashboard'], ['Not found']);
    view.append(h('div', { class: 'card' }, h('div', { class: 'empty' }, icon('page'), h('strong', { text: title }), h('p', { text: body }), h('a', { class: 'btn', href: '#/dashboard', text: 'Back to dashboard' }))));
}

/* ---------- Dashboard ---------- */

function dashboard() {
    setNav('dashboard');
    setCrumbs(['Dashboard']);
    const pages = entries.filter((e) => e.kind === 'page');
    const articles = entries.filter((e) => e.kind === 'article');
    const drafts = (list) => list.filter((e) => !e.published).length;
    const pending = data.audits.filter((a) => a.status === 'pending').length;
    const fresh = data.messages.filter((m) => m.status === 'new').length;

    view.append(
        h('div', { class: 'page-head' },
            h('div', {}, h('h1', { text: 'Dashboard' }), h('p', { text: isAdmin ? 'Website content and incoming requests at a glance.' : 'Website content at a glance.' })),
            h('div', { class: 'actions' },
                h('a', { class: 'btn', href: '#/new/page' }, icon('plus', 'ic-sm'), 'New page'),
                h('a', { class: 'btn primary', href: '#/new/article' }, icon('plus', 'ic-sm'), 'New article'))),
        h('div', { class: 'card strip' },
            stripCell('#/pages', 'page', 'Pages', pages.length, drafts(pages) ? [h('b', { text: plural(drafts(pages), 'draft') })] : ['All published']),
            stripCell('#/articles', 'article', 'Articles', articles.length, articles.length ? (drafts(articles) ? [h('b', { text: plural(drafts(articles), 'draft') })] : ['All published']) : ['None written yet']),
            ...(!isAdmin ? [] : [stripCell('#/audits', 'sprout', 'Audit requests', offline.audits ? '—' : data.audits.length, offline.audits ? ['Database offline'] : pending ? [h('b', { text: `${pending} awaiting reply` })] : ['Nothing waiting']),
            stripCell('#/messages', 'mail', 'Messages', offline.messages ? '—' : data.messages.length, offline.messages ? ['Database offline'] : fresh ? [h('b', { text: `${fresh} awaiting reply` })] : ['Nothing waiting'])])),
    );

    const recent = [...entries].sort((a, b) => new Date(b.updated_at) - new Date(a.updated_at)).slice(0, 6);
    const recentCard = h('section', { class: 'card' },
        h('div', { class: 'card-head' }, h('h2', { text: 'Recently edited' }), h('a', { href: '#/pages', text: 'All pages' })),
        recent.length ? contentTable(recent, { compact: true }) : h('div', { class: 'empty' }, h('p', { text: 'Nothing edited yet.' })));

    if (!isAdmin) { view.append(recentCard); return; }

    const latest = data.audits.slice(0, 6);
    const auditCard = h('section', { class: 'card' },
        h('div', { class: 'card-head' }, h('h2', { text: 'Latest audit requests' }), h('a', { href: '#/audits', text: 'View all' })),
        offline.audits ? unreachable() : latest.length
            ? h('ul', { class: 'feed' }, latest.map((a) => h('li', {}, h('a', { href: '#/audits', onclick: () => { sessionStorage.setItem('agverse-select', 'audits:' + a.id); } },
                h('span', { class: 't', text: a.full_name }),
                h('span', { class: 'r' }, stageBadge('audits', a.status)),
                h('span', { class: 'd', text: [a.farm_name, a.location, a.farm_size].filter(Boolean).join(' · ') }),
                h('span', { class: 'r num', text: when(a.created_at) })))))
            : h('div', { class: 'empty' }, icon('sprout'), h('strong', { text: 'No audit requests yet' }), h('p', { text: 'When a farm owner submits the Farm Tech Audit form on the website, the request appears here.' })));

    view.append(h('div', { class: 'dash-grid' }, recentCard, auditCard));
}

function unreachable() {
    return h('div', { class: 'empty' }, icon('sprout'), h('strong', { text: "Can't reach the leads database" }),
        h('p', { text: 'Audit requests and messages are stored in a separate database that is not responding. Check that it is running and that the connection settings in .env are correct, then reload this page.' }));
}

function stripCell(href, ico, label, value, sub) {
    return h('a', { href }, h('span', { class: 'k' }, icon(ico), label), h('span', { class: 'v num', text: String(value) }), h('span', { class: 's' }, ...sub));
}

/* ---------- Content lists ---------- */

function contentTable(list, { compact = false } = {}) {
    const rows = list.map((entry) => {
        const status = entryStatus(entry);
        const open = () => go(entry.kind === 'settings' ? '#/settings' : '#/edit/' + entry.id);
        const live = entry.published && entry.kind !== 'settings';
        return h('tr', { onclick: (e) => { if (!e.target.closest('a,button')) open(); } },
            h('td', {}, h('a', { class: 'name', href: entry.kind === 'settings' ? '#/settings' : '#/edit/' + entry.id, style: 'text-decoration:none', text: entryTitle(entry) }),
                compact ? h('span', { class: 'sub', text: humanize(entry.kind) }) : null),
            compact ? null : h('td', { class: 'hide-sm' }, h('span', { class: 'path', text: entryPath(entry) })),
            h('td', {}, badge(status.label, status.tone)),
            h('td', { class: 'when num hide-sm', text: when(entry.updated_at) }),
            compact ? null : h('td', {}, h('div', { class: 'row-actions' },
                live ? h('a', { class: 'btn sm icon ghost', href: entryPath(entry), target: '_blank', rel: 'noopener noreferrer', title: 'Open live page', 'aria-label': 'Open live page' }, icon('external', 'ic-sm')) : null,
                h('a', { class: 'btn sm icon ghost', href: '#/edit/' + entry.id, title: 'Edit', 'aria-label': 'Edit ' + entryTitle(entry) }, icon('edit', 'ic-sm')))));
    });
    return h('div', { class: 'table-wrap' }, h('table', { class: 'data' },
        h('thead', {}, h('tr', {},
            h('th', { text: 'Name' }),
            compact ? null : h('th', { class: 'hide-sm', text: 'Address' }),
            h('th', { text: 'Status' }),
            h('th', { class: 'hide-sm', text: 'Last edited' }),
            compact ? null : h('th', { 'aria-label': 'Actions' }))),
        h('tbody', {}, rows)));
}

function contentList(kind) {
    const route = KIND_ROUTE[kind];
    const label = kind === 'page' ? 'Pages' : 'Articles';
    setNav(route);
    setCrumbs(['Dashboard', '#/dashboard'], [label]);
    const all = entries.filter((e) => e.kind === kind);

    view.append(h('div', { class: 'page-head' },
        h('div', {}, h('h1', { text: label }), h('p', { text: kind === 'page' ? 'Pages built from sections, each in English and Arabic.' : 'Articles listed under /articles, each in English and Arabic.' })),
        h('div', { class: 'actions' }, h('a', { class: 'btn primary', href: '#/new/' + kind }, icon('plus', 'ic-sm'), 'New ' + kind))));

    const card = h('section', { class: 'card' });
    view.append(card);

    if (!all.length) {
        card.append(h('div', { class: 'empty' }, icon(kind), h('strong', { text: `No ${label.toLowerCase()} yet` }),
            h('p', { text: kind === 'article' ? 'Write your first article. It stays a draft until you publish it, and appears on /articles once live.' : 'Create a page, then add sections such as hero, FAQ or contact.' }),
            h('a', { class: 'btn primary', href: '#/new/' + kind }, icon('plus', 'ic-sm'), 'New ' + kind)));
        return;
    }

    const body = h('div', {});
    const tally = h('span', { class: 'tally num' });
    const search = h('input', { type: 'search', placeholder: `Search ${label.toLowerCase()}…`, 'aria-label': `Search ${label.toLowerCase()}`, oninput: (e) => { state.query = e.target.value.trim().toLowerCase(); draw(); } });
    const filter = h('select', { 'aria-label': 'Filter by status', onchange: (e) => { state.filter = e.target.value; draw(); } },
        h('option', { value: 'all', text: 'All statuses' }),
        h('option', { value: 'published', text: 'Published' }),
        h('option', { value: 'changed', text: 'Unpublished changes' }),
        h('option', { value: 'draft', text: 'Draft' }));
    card.append(h('div', { class: 'toolbar' }, h('label', { class: 'search' }, icon('search'), search), filter, tally), body);
    bindSearchShortcut(search);

    function draw() {
        const shown = all.filter((e) => (state.filter === 'all' || statusKey(e) === state.filter)
            && (!state.query || `${entryTitle(e)} ${e.slug} ${entryPath(e)}`.toLowerCase().includes(state.query)));
        tally.textContent = shown.length === all.length ? plural(all.length, kind) : `${shown.length} of ${all.length}`;
        body.replaceChildren(shown.length ? contentTable(shown)
            : h('div', { class: 'empty' }, icon('search'), h('strong', { text: `No ${label.toLowerCase()} match` }), h('p', { text: 'Try a different word or clear the status filter.' })));
    }
    draw();
}

let shortcutTarget = null;
function bindSearchShortcut(input) { shortcutTarget = input; }
document.addEventListener('keydown', (e) => {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k' && shortcutTarget?.isConnected) {
        e.preventDefault();
        shortcutTarget.focus();
    }
});

/* ---------- Inbox ---------- */

function inbox(kind) {
    const audits = kind === 'audits';
    const list = audits ? data.audits : data.messages;
    const label = audits ? 'Audit requests' : 'Messages';
    setNav(kind);
    setCrumbs(['Dashboard', '#/dashboard'], [label]);

    view.append(h('div', { class: 'page-head' }, h('div', {}, h('h1', { text: label }),
        h('p', { text: audits
            ? 'Farm owners asking for a Farm Tech Audit or a discovery call. Move each request through the stages as you follow up.'
            : 'General questions sent through the contact form. Reply by email, then mark them replied or closed.' }))));

    if (offline[kind]) {
        view.append(h('div', { class: 'card' }, unreachable()));
        return;
    }
    if (!list.length) {
        view.append(h('div', { class: 'card' }, h('div', { class: 'empty' }, icon(audits ? 'sprout' : 'mail'),
            h('strong', { text: audits ? 'No audit requests yet' : 'No messages yet' }),
            h('p', { text: audits ? 'When a farm owner books a discovery call or asks for a Farm Tech Audit, the request and its reference number appear here.' : 'When someone writes in through the contact form, their message appears here.' }))));
        return;
    }

    const remembered = sessionStorage.getItem('agverse-select');
    if (remembered?.startsWith(kind + ':')) { state.selected = Number(remembered.split(':')[1]); sessionStorage.removeItem('agverse-select'); }
    if (!list.some((item) => item.id === state.selected)) state.selected = list[0].id;

    const body = h('div', {});
    const detail = h('aside', { class: 'card detail', 'aria-label': 'Details' });
    const tally = h('span', { class: 'tally num' });
    const tabs = h('div', { class: 'stage-tabs', role: 'tablist', 'aria-label': 'Filter by stage' });
    const search = h('input', { type: 'search', placeholder: audits ? 'Search name, farm, reference…' : 'Search name, email, message…', 'aria-label': 'Search ' + label.toLowerCase(), oninput: (e) => { state.query = e.target.value.trim().toLowerCase(); draw(); } });
    view.append(h('div', { class: 'inbox' },
        h('section', { class: 'card' }, tabs, h('div', { class: 'toolbar' }, h('label', { class: 'search' }, icon('search'), search), tally, h('a', { class: 'btn', href: '/admin/leads/' + kind + '.csv', download: '', text: 'Export CSV' })), body),
        detail));
    bindSearchShortcut(search);

    function drawTabs() {
        const options = [{ key: 'all', label: 'All', count: list.length }, { key: 'unread', label: 'Unread', count: unread(list) },
            ...STAGES[kind].map((s) => ({ key: s.key, label: s.label, count: list.filter((item) => item.status === s.key).length }))];
        tabs.replaceChildren(...options.map((o) => h('button', { type: 'button', role: 'tab', 'aria-selected': String(state.filter === o.key),
            onclick: () => { state.filter = o.key; drawTabs(); draw(); } }, o.label, h('span', { class: 'num', text: String(o.count) }))));
    }

    function matches(item) {
        if (state.filter === 'unread' && item.read_at) return false;
        if (state.filter !== 'all' && state.filter !== 'unread' && item.status !== state.filter) return false;
        return !state.query || Object.values(item).join(' ').toLowerCase().includes(state.query);
    }

    function draw() {
        const shown = list.filter(matches);
        tally.textContent = shown.length === list.length ? plural(list.length, audits ? 'request' : 'message') : `${shown.length} of ${list.length}`;
        if (!shown.length) {
            body.replaceChildren(h('div', { class: 'empty' }, icon('search'), h('strong', { text: 'Nothing here' }), h('p', { text: 'No items match this stage or search.' })));
            return;
        }
        const rows = shown.map((item) => h('tr', { class: item.read_at ? null : 'unread', 'aria-selected': String(item.id === state.selected), tabindex: '0',
            onclick: () => select(item.id), onkeydown: (e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); select(item.id); } } },
            h('td', {}, h('span', { class: 'name' }, item.read_at ? null : h('span', { class: 'dot', title: 'Unread' }), item.full_name),
                h('span', { class: 'sub', text: audits ? item.farm_name : (item.company || item.email) })),
            audits ? h('td', { class: 'hide-sm' }, h('span', { class: 'path', text: item.reference_id }), h('span', { class: 'sub', text: item.location }))
                : h('td', { class: 'hide-sm' }, h('span', { class: 'clip muted', text: item.message })),
            h('td', { class: 'hide-sm hide-md', text: item.interest }),
            h('td', {}, stageBadge(kind, item.status)),
            h('td', { class: 'when num', text: when(item.created_at) })));
        body.replaceChildren(h('div', { class: 'table-wrap' }, h('table', { class: 'data' },
            h('thead', {}, h('tr', {}, h('th', { text: audits ? 'Farm owner' : 'From' }), h('th', { class: 'hide-sm', text: audits ? 'Reference' : 'Message' }), h('th', { class: 'hide-sm hide-md', text: 'Interest' }), h('th', { text: audits ? 'Stage' : 'Status' }), h('th', { text: 'Received' }))),
            h('tbody', {}, rows))));
    }

    function refresh() { drawTabs(); draw(); showDetail(); }

    function select(id) {
        state.selected = id;
        state.keepUnread = null;
        draw();
        showDetail();
        if (window.matchMedia('(max-width: 1180px)').matches) detail.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    async function change(item, changes, button) {
        if (button) button.disabled = true;
        try {
            await updateLead(kind, item, changes);
            refresh();
            return true;
        } catch (error) {
            alert(error.message);
            if (button) button.disabled = false;
            return false;
        }
    }

    function showDetail() {
        const item = list.find((entry) => entry.id === state.selected);
        if (!item) { detail.replaceChildren(); return; }
        if (!item.read_at && state.keepUnread !== item.id) {
            item.read_at = new Date().toISOString();
            setNav(kind);
            drawTabs();
            draw();
            updateLead(kind, item, { read: true }).catch(() => { item.read_at = null; setNav(kind); drawTabs(); draw(); });
        }

        const phone = item.phone ? item.phone.replace(/[^\d+]/g, '') : '';
        const rows = audits
            ? [['Reference', h('span', { class: 'path', text: item.reference_id })], ['Farm', item.farm_name], ['Location', item.location], ['Farm size', item.farm_size], ['Interested in', item.interest], ...(item.preferred_date ? [['Requested call', String(item.preferred_date).slice(0, 10) + ' at ' + item.preferred_time + ' (GST)']] : []), ['Email', h('a', { href: 'mailto:' + item.email, text: item.email })], ['Phone / WhatsApp', phone ? h('a', { href: 'tel:' + phone, text: item.phone }) : '—'], ['Their notes', item.notes ? h('div', { class: 'msg', text: item.notes }) : h('span', { class: 'muted', text: 'No notes left.' })]]
            : [['Email', h('a', { href: 'mailto:' + item.email, text: item.email })], ['Phone', phone ? h('a', { href: 'tel:' + phone, text: item.phone }) : '—'], ['Company', item.company || '—'], ['Interested in', item.interest], ['Message', h('div', { class: 'msg', text: item.message })], ['Submission ID', h('span', { class: 'path', text: item.submission_id })]];
        const subject = encodeURIComponent(audits ? `Your AGverse farm tech audit (${item.reference_id})` : 'Re: your message to AGverse');

        const current = stage(kind, item.status);
        const stages = h('div', { class: 'stages', role: 'radiogroup', 'aria-label': audits ? 'Stage' : 'Status' },
            STAGES[kind].map((s) => h('button', { type: 'button', role: 'radio', 'aria-checked': String(s.key === item.status), class: s.key === item.status ? 'on ' + s.tone : '',
                onclick: (e) => { if (s.key !== item.status) change(item, { status: s.key }, e.currentTarget); } }, s.label)));

        const note = h('textarea', { rows: '3', placeholder: audits ? 'Visit date, who called, what they need… Only admins see this.' : 'Only admins see this.', 'aria-label': 'Internal note' });
        note.value = item.admin_note || '';
        const saveNote = h('button', { type: 'button', class: 'btn sm', disabled: true, onclick: async (e) => {
            const value = note.value.trim();
            if (await change(item, { admin_note: value || null }, e.currentTarget)) detail.querySelector('.note-status')?.replaceChildren('Saved');
        } }, 'Save note');
        note.addEventListener('input', () => { saveNote.disabled = note.value.trim() === (item.admin_note || ''); });

        detail.replaceChildren(
            h('div', { class: 'card-head' }, h('div', {}, h('h2', { text: item.full_name }), h('div', { class: 'card-note num', text: 'Received ' + when(item.created_at, true) })), stageBadge(kind, item.status)),
            h('div', { class: 'card-body review' },
                h('div', { class: 'review-label' }, h('span', { text: audits ? 'Stage' : 'Status' }), h('span', { class: 'muted', text: current.hint })),
                stages,
                h('label', { class: 'review-label' }, h('span', { text: 'Internal note' }), h('span', { class: 'muted note-status' })),
                note,
                h('div', { class: 'note-actions' }, saveNote)),
            h('div', { class: 'card-body' }, h('dl', {}, rows.map(([term, value]) => h('div', {}, h('dt', { text: term }), h('dd', {}, value || '—'))))),
            h('div', { class: 'contact-actions' },
                h('a', { class: 'btn primary', href: `mailto:${item.email}?subject=${subject}` }, icon('mail', 'ic-sm'), 'Reply by email'),
                phone ? h('a', { class: 'btn', href: 'tel:' + phone }, icon('phone', 'ic-sm'), 'Call') : null,
                h('button', { class: 'btn ghost', type: 'button', onclick: async (e) => { await navigator.clipboard?.writeText(item.email); e.currentTarget.lastChild.textContent = 'Copied'; } }, icon('copy', 'ic-sm'), 'Copy email'),
                h('button', { class: 'btn ghost', type: 'button', onclick: (e) => { state.keepUnread = item.id; change(item, { read: false }, e.currentTarget); } }, 'Mark unread')));
    }

    drawTabs();
    draw();
    showDetail();
}

/* ---------- Editor ---------- */

function prepare(entry) {
    const current = structuredClone(entry);
    for (const lang of ['en', 'ar']) {
        if (current.kind === 'page') {
            const content = current.draft.content[lang];
            for (const block of current.draft.blocks) {
                content[block.id] = { ...data.templates[lang][block.type], ...content[block.id] };
            }
        } else if (current.kind === 'settings') {
            const defaults = data.settingsTemplate[lang];
            const saved = current.draft[lang] || {};
            current.draft[lang] = { ...defaults, ...saved, footer: { ...defaults.footer, ...saved.footer } };
        }
    }
    return current;
}

let ui = {};

function editor(entry) {
    state.current = prepare(entry);
    setDirty(false);
    const current = state.current;
    const isNew = !current.id;
    const listRoute = KIND_ROUTE[current.kind];
    setNav(listRoute);
    if (current.kind === 'settings') setCrumbs(['Dashboard', '#/dashboard'], ['Site settings']);
    else setCrumbs(['Dashboard', '#/dashboard'], [current.kind === 'page' ? 'Pages' : 'Articles', '#/' + listRoute], [isNew ? 'New ' + current.kind : entryTitle(current)]);

    ui.title = h('h1', {});
    view.append(h('div', { class: 'page-head' }, h('div', {},
        current.kind === 'settings' ? null : h('a', { class: 'back', href: '#/' + listRoute }, icon('back', 'ic-sm'), current.kind === 'page' ? 'All pages' : 'All articles'),
        ui.title,
        h('p', { text: current.kind === 'settings' ? 'Navigation, footer and legal text shared by every page.' : isNew ? 'Fill in both languages, then save a draft or publish.' : 'Changes stay private until you publish.' }))));

    ui.main = h('div', { class: 'editor-main' });
    ui.side = h('div', { class: 'editor-side' });
    view.append(h('div', { class: 'editor' }, ui.main, ui.side));
    drawSide();
    drawMain();
}

function drawTitle() {
    const current = state.current;
    const status = entryStatus(current);
    ui.title.replaceChildren(current.id ? entryTitle(current) : `New ${current.kind}`, badge(status.label, status.tone));
}

function drawSide() {
    const current = state.current;
    drawTitle();
    const fixed = current.kind === 'settings' || (current.kind === 'page' && current.slug === 'home');
    ui.status = h('p', { class: 'status-line muted', role: 'status', 'aria-live': 'polite' });
    const status = entryStatus(current);

    const publish = h('section', { class: 'card publish', 'aria-label': 'Publish' },
        h('div', { class: 'card-head' }, h('h2', { text: 'Publish' }), h('span', { class: 'dirty-note', text: 'Unsaved' })),
        h('div', { class: 'card-body' },
            h('dl', {},
                h('dt', { text: 'Status' }), h('dd', {}, badge(status.label, status.tone)),
                h('dt', { text: 'Last edited' }), h('dd', { class: 'num', text: current.id ? when(current.updated_at, true) : '—' })),
            h('button', { class: 'btn primary block', type: 'button', onclick: () => save('publish') }, current.published ? 'Update live site' : 'Publish'),
            h('div', { class: 'row' },
                h('button', { class: 'btn', type: 'button', onclick: () => save('save') }, 'Save draft'),
                h('button', { class: 'btn', type: 'button', disabled: current.kind === 'settings', onclick: previewDraft }, icon('eye', 'ic-sm'), 'Preview')),
            fixed || !current.published ? null : h('button', { class: 'btn ghost danger block', type: 'button', onclick: () => { if (confirm('Take this ' + current.kind + ' off the live site? The draft is kept.')) save('unpublish'); } }, 'Unpublish'),
            ui.status));

    const cards = [publish];
    if (current.kind !== 'settings') {
        const address = h('section', { class: 'card', 'aria-label': 'Address' }, h('div', { class: 'card-head' }, h('h2', { text: 'Address' })));
        const bodyNode = h('div', { class: 'card-body' });
        if (!current.id) {
            const prefix = current.kind === 'article' ? '/articles/' : '/';
            const input = h('input', { value: current.slug, placeholder: current.kind === 'article' ? 'water-savings-2026' : 'about-us', spellcheck: false, autocapitalize: 'off',
                oninput: () => { current.slug = input.value.trim().toLowerCase(); setDirty(true); } });
            bodyNode.append(h('label', { class: 'field' }, h('span', { text: 'URL slug' }), input, h('small', { text: `Lowercase letters, numbers and dashes. It becomes ${prefix}your-slug and can't be changed after the first save.` })));
        } else {
            const path = entryPath(current);
            bodyNode.append(h('div', { class: 'address' }, icon('globe', 'ic-sm'), current.published ? h('a', { href: path, target: '_blank', rel: 'noopener noreferrer', text: path }) : h('span', { text: path })),
                h('p', { class: 'muted', style: 'font-size:0.75rem;margin-top:0.5rem', text: current.published ? 'Live now. The address is fixed.' : 'Not live yet. The address is fixed.' }));
        }
        address.append(bodyNode);
        cards.push(address);
    }
    if (current.id) cards.push(historyCard(current));
    ui.side.replaceChildren(...cards);
}

const REVISION_NAMES = { original: 'Original', save: 'Draft saved', publish: 'Published', unpublish: 'Unpublished', restore: 'Restored' };

function historyCard(current) {
    const list = h('div', { class: 'card-body' });
    const load = async () => {
        list.replaceChildren(h('p', { class: 'muted', text: 'Loading…' }));
        try {
            const response = await fetch(`/admin/entries/${current.id}/revisions`, { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error('Could not load the history.');
            const revisions = await response.json();
            if (!revisions.length) { list.replaceChildren(h('p', { class: 'muted', text: 'Versions appear here after the next save.' })); return; }
            list.replaceChildren(...revisions.map((revision, index) => h('div', { style: 'display:flex;align-items:center;justify-content:space-between;gap:0.5rem;padding:0.4rem 0' },
                h('span', {}, h('span', { text: REVISION_NAMES[revision.action] || revision.action }), h('small', { class: 'muted num', style: 'display:block', text: when(revision.created_at, true) + (revision.by ? ' · ' + revision.by : '') })),
                index === 0 ? h('small', { class: 'muted', text: 'Latest' }) : h('button', { class: 'btn sm', type: 'button', onclick: () => restoreRevision(revision) }, 'Restore'))));
        } catch (error) {
            list.replaceChildren(h('p', { class: 'muted', text: error.message }));
        }
    };
    const details = h('details', { class: 'card', 'aria-label': 'Version history' }, h('summary', { class: 'card-head', style: 'cursor:pointer' }, h('h2', { text: 'Version history' })), list);
    details.addEventListener('toggle', () => { if (details.open) load(); });
    return details;
}

async function restoreRevision(revision) {
    const current = state.current;
    if (state.busy || !confirm('Restore this version as the draft?' + (state.dirty ? ' Your unsaved changes will be lost.' : '') + ' The live site stays the same until you publish.')) return;
    state.busy = true;
    try {
        const updated = await request(`/admin/entries/${current.id}/revisions/${revision.id}/restore`, {});
        entries[entries.findIndex((entry) => entry.id === updated.id)] = updated;
        state.current = prepare(updated);
        setDirty(false);
        drawSide();
        drawMain();
        tell('Version restored as a draft. Publish to put it live.');
    } catch (error) {
        tell(error.message, true);
    } finally {
        state.busy = false;
    }
}

function drawMain() {
    const current = state.current;
    const lang = state.lang;
    const tabs = h('div', { class: 'tabs', role: 'tablist', 'aria-label': 'Content language' },
        LANGS.map(([code, name]) => h('button', { type: 'button', role: 'tab', 'aria-selected': String(code === lang),
            onclick: () => { state.lang = code; drawMain(); } }, h('span', { class: code === 'ar' ? 'ar' : '', text: name }), h('span', { class: 'code', text: code.toUpperCase() }))));
    const pane = h('div', {});

    if (current.kind === 'page') {
        const content = current.draft.content[lang];
        pane.append(card('Page details', 'Shown in search results and the browser tab.', fieldGrid(content.meta)));
        pane.append(sectionsCard());
    } else if (current.kind === 'article') {
        const article = current.draft[lang];
        const pick = (keys) => Object.fromEntries(keys.map((k) => [k, article[k] ?? '']));
        const main = pick(['title', 'summary', 'category', 'body']);
        const extra = pick(['cover', 'alt', 'seoTitle', 'seoDescription']);
        pane.append(card('Article', lang === 'en' ? 'Title and body are required to publish.' : 'Leave empty to show the English version.', fieldGrid(main, article)));
        pane.append(card('Cover & search', 'Cover image, its description for screen readers, and search snippet.', fieldGrid(extra, article)));
    } else {
        const settings = current.draft[lang];
        const plain = Object.keys(settings).filter((k) => settings[k] === null || typeof settings[k] !== 'object');
        if (plain.length) pane.append(card('General', '', fieldGrid(Object.fromEntries(plain.map((k) => [k, settings[k]])), settings)));
        Object.keys(settings).filter((k) => settings[k] !== null && typeof settings[k] === 'object').forEach((k) => {
            pane.append(card(humanize(k), '', fieldGrid(settings[k])));
        });
    }
    ui.main.replaceChildren(tabs, pane);
}

function card(title, note, ...children) {
    return h('section', { class: 'card' },
        h('div', { class: 'card-head' }, h('div', {}, h('h2', { text: title }), note ? h('div', { class: 'card-note', text: note }) : null)),
        h('div', { class: 'card-body' }, ...children));
}

function fieldGrid(obj, target = obj) {
    const grid = h('div', { class: 'fields' });
    Object.keys(obj).forEach((key) => field(grid, target, key));
    return grid;
}

/* Section types whose fields should be grouped and named the way they appear on the site. */
const SECTION_LAYOUTS = {
    contact: [
        ['Heading', [['eyebrow', 'Small label above the title'], ['title', 'Title'], ['pitch', 'Intro text']]],
        ['Contact details', [['location', 'Address: first line'], ['locationDetail', 'Address: second line'],
            ['inquiries', 'Email: heading'], ['email', 'Email address'],
            ['office', 'Phone: heading'], ['phone', 'Phone number']], 'The three lines with icons beside the form. The email address is also used as the fallback when the form can\'t send.'],
        ['Discovery call box', [['expedited', 'Heading'], ['discovery', 'Text'], ['chooseDate', 'Button']], 'The "Pick a Date" box. Booking times and confirmation text are in Site settings → Audit calendar.'],
        ['Form', [['form', 'Form labels and placeholders'], ['responseTime', 'Message after sending'], ['sendAgain', '"Send another" button']]],
    ],
};

function sectionFields(type, obj) {
    const layout = SECTION_LAYOUTS[type];
    if (!layout) return fieldGrid(obj);
    const used = new Set();
    const wrap = h('div', { class: 'field-groups' });
    for (const [title, keys, note] of layout) {
        const present = keys.filter(([key]) => key in obj);
        if (!present.length) continue;
        const grid = h('div', { class: 'fields' });
        present.forEach(([key, label]) => { used.add(key); field(grid, obj, key, label); });
        wrap.append(h('div', { class: 'field-group' }, h('h3', { text: title }), note ? h('p', { class: 'muted', text: note }) : null, grid));
    }
    const rest = Object.keys(obj).filter((key) => !used.has(key));
    if (rest.length) {
        const grid = h('div', { class: 'fields' });
        rest.forEach((key) => field(grid, obj, key));
        wrap.append(h('div', { class: 'field-group' }, h('h3', { text: 'Other' }), grid));
    }
    return wrap;
}

function mediaKey(key) {
    return /^(image|bgImage|logo|cover|poster|mp4)$/i.test(key);
}

function isLong(key, value) {
    return ['body', 'description', 'summary', 'seoDescription', 'notes', 'subtitle', 'pitch'].includes(key) || String(value ?? '').length > 90;
}

function itemLabel(value, index) {
    return value?.title || value?.label || value?.question || value?.name || `Item ${index + 1}`;
}

function field(parent, obj, key, label = humanize(key)) {
    const value = obj[key];
    if (value !== null && typeof value === 'object') {
        const group = h('details', { class: 'group wide' });
        const count = Array.isArray(value) ? plural(value.length, 'item') : '';
        group.append(h('summary', {}, icon('chevron', 'chev'), h('span', { text: label }), count ? h('span', { class: 'meta', text: count }) : null));
        const inner = h('div', { class: 'fields' });
        Object.keys(value).forEach((k) => field(inner, value, k, Array.isArray(value) ? itemLabel(value[k], Number(k)) : humanize(k)));
        const body = h('div', { class: 'group-body' }, inner);
        if (Array.isArray(value) && value.length && value[0] && typeof value[0] === 'object' && key !== 'hotspots' && !(key === 'items' && !('title' in value[0]))) {
            body.append(h('div', { class: 'list-actions' },
                h('button', { class: 'btn sm', type: 'button', onclick: () => {
                    const copy = structuredClone(value.at(-1));
                    if (typeof copy.id === 'string') copy.id = crypto.randomUUID();
                    value.push(copy);
                    setDirty(true);
                    redraw();
                } }, icon('copy', 'ic-sm'), 'Duplicate last item'),
                value.length > 1 ? h('button', { class: 'btn sm ghost danger', type: 'button', onclick: () => { value.pop(); setDirty(true); redraw(); } }, icon('trash', 'ic-sm'), 'Remove last item') : null));
        }
        group.append(body);
        function redraw() {
            const fresh = field(document.createDocumentFragment(), obj, key, label);
            fresh.open = true;
            group.replaceWith(fresh);
        }
        parent.append(group);
        return group;
    }

    if (typeof value === 'boolean') {
        const input = h('input', { type: 'checkbox', checked: value, onchange: () => { obj[key] = input.checked; setDirty(true); } });
        const wrap = h('label', { class: 'field check' }, input, h('span', { text: label }));
        parent.append(wrap);
        return wrap;
    }

    const long = isLong(key, value);
    const input = h(long ? 'textarea' : 'input', { rows: key === 'body' ? 14 : 4 });
    if (typeof value === 'number') { input.type = 'number'; input.step = 'any'; }
    input.value = value ?? '';
    if (state.lang === 'ar' && typeof value !== 'number') { input.dir = 'rtl'; input.lang = 'ar'; }
    input.addEventListener('input', () => {
        obj[key] = input.type === 'number' ? Number(input.value) : input.value;
        setDirty(true);
    });
    const wrap = h('label', { class: 'field' + (long || mediaKey(key) ? ' wide' : '') }, h('span', { text: label }), input);
    if (key === 'body') wrap.append(h('small', { text: 'Separate paragraphs with a blank line. Use ## for headings, - for list items, **bold**, and [label](https://example.com) for links.' }));
    if (key === 'youtube') wrap.append(h('small', { text: 'Paste a YouTube video, Shorts or share link.' }));
    if (mediaKey(key)) {
        const holder = h('div', { class: 'field wide' });
        holder.append(wrap);
        wrap.classList.remove('wide');
        holder.append(mediaPicker(obj, key, input));
        parent.append(holder);
        return holder;
    }
    parent.append(wrap);
    return wrap;
}

function mediaPicker(obj, key, input) {
    const video = key === 'mp4';
    const preview = h('div', { class: 'media-preview' });
    const label = h('span', { text: video ? 'Drop an MP4 here or click to upload (max 50 MB)' : 'Drop an image here or click to upload' });
    const upload = h('input', { type: 'file', accept: video ? 'video/mp4' : 'image/jpeg,image/png,image/webp,image/gif,image/avif' });
    const drop = h('label', { class: 'dropzone' }, icon('upload', 'ic-sm'), label, upload);
    drop.addEventListener('dragover', (e) => { e.preventDefault(); drop.classList.add('over'); });
    drop.addEventListener('dragleave', () => drop.classList.remove('over'));
    drop.addEventListener('drop', () => drop.classList.remove('over'));

    const choices = h('select', { 'aria-label': 'Reuse an uploaded file' });
    const fill = () => {
        choices.replaceChildren(h('option', { value: '', text: 'Reuse an uploaded file…' }),
            files.filter((url) => url.endsWith('.mp4') === video).map((url) => h('option', { value: url, text: url.split('/').at(-1) })));
    };
    fill();
    choices.addEventListener('focus', fill);
    choices.addEventListener('change', () => { if (!choices.value) return; input.value = choices.value; input.dispatchEvent(new Event('input')); });
    const clear = h('button', { class: 'btn sm', type: 'button', onclick: () => { input.value = ''; choices.value = ''; input.dispatchEvent(new Event('input')); } }, 'Clear');
    const remove = h('button', { class: 'btn sm ghost danger', type: 'button', onclick: async () => {
        const url = String(obj[key] ?? '');
        if (!url.startsWith('/cms-media/')) { tell('Only uploaded files can be deleted.', true); return; }
        if (!confirm('Delete this uploaded file for good? Files still used by any page are kept.')) return;
        try {
            await request('/admin/media/delete', { name: url.split('/').at(-1) });
            files.splice(files.indexOf(url), 1);
            clear.click();
            fill();
            tell('File deleted.');
        } catch (error) {
            tell(error.message, true);
        }
    } }, 'Delete file');

    const show = () => {
        preview.replaceChildren();
        const src = String(obj[key] ?? '');
        if (!/^\/(?:cms-media|images|assets)\/[\w.-]+$/.test(src)) { preview.append(h('span', { text: video ? 'No video' : 'No image' })); return; }
        preview.append(video ? h('video', { src, controls: true, preload: 'metadata' }) : h('img', { src, alt: '' }));
    };
    input.addEventListener('input', show);
    show();

    upload.addEventListener('change', async () => {
        if (!upload.files[0]) return;
        state.busy = true;
        upload.disabled = true;
        label.textContent = 'Uploading…';
        const payload = new FormData();
        payload.append('file', upload.files[0]);
        try {
            const asset = await request('/admin/upload', payload);
            files.push(asset.url);
            input.value = asset.url;
            input.dispatchEvent(new Event('input'));
            tell('Uploaded. Save or publish to use this file on the site.');
        } catch (error) {
            tell(error.message, true);
        } finally {
            state.busy = false;
            upload.disabled = false;
            upload.value = '';
            label.textContent = video ? 'Drop an MP4 here or click to upload (max 50 MB)' : 'Drop an image here or click to upload';
        }
    });
    return h('div', { class: 'media-card' }, preview, h('div', { class: 'media-controls' }, drop, h('div', { class: 'media-row' }, choices, clear, isAdmin ? remove : null)));
}

function sectionsCard() {
    const current = state.current;
    const draft = current.draft;
    const lang = state.lang;
    const list = h('ol', { class: 'sections' });
    const open = new Set();

    const redraw = () => {
        list.querySelectorAll('details[open]').forEach((d) => open.add(d.dataset.id));
        list.replaceChildren();
        if (!draft.blocks.length) {
            list.append(h('li', {}, h('div', { class: 'empty' }, h('strong', { text: 'This page has no sections yet' }), h('p', { text: 'Add a section below. Hero, FAQ and the other built-in sections can each appear once; text, image and video can repeat.' }))));
        }
        draft.blocks.forEach((block, index) => {
            const stop = (fn) => (e) => { e.preventDefault(); e.stopPropagation(); fn(); };
            const move = (offset) => {
                draft.blocks.splice(index, 1);
                draft.blocks.splice(index + offset, 0, block);
                setDirty(true);
                redraw();
            };
            const toolBtn = (ico, text, fn, disabled = false, extra = '') => h('button', { class: ('btn sm icon ghost ' + extra).trim(), type: 'button', title: text, 'aria-label': `${text}: ${humanize(block.type)}`, disabled, onclick: stop(fn) }, icon(ico, 'ic-sm'));
            const item = h('details', { class: 'section' + (block.enabled ? '' : ' off'), 'data-id': block.id, open: open.has(block.id) },
                h('summary', {},
                    icon('chevron', 'chev'),
                    h('span', { class: 'pos num', text: String(index + 1).padStart(2, '0') }),
                    h('span', { class: 'title', text: humanize(block.type) }),
                    block.enabled ? null : badge('Hidden'),
                    h('span', { class: 'tools' },
                        toolBtn('up', 'Move up', () => move(-1), index === 0),
                        toolBtn('down', 'Move down', () => move(1), index === draft.blocks.length - 1),
                        toolBtn(block.enabled ? 'eye' : 'eye-off', block.enabled ? 'Hide on site' : 'Show on site', () => { block.enabled = !block.enabled; setDirty(true); redraw(); }),
                        toolBtn('trash', 'Remove section', () => {
                            if (!confirm(`Remove the ${humanize(block.type)} section from this page? Its English and Arabic text is deleted too.`)) return;
                            draft.blocks.splice(index, 1);
                            for (const l of ['en', 'ar']) delete draft.content[l][block.id];
                            setDirty(true);
                            redraw();
                        }, false, 'danger'))));
            const body = h('div', { class: 'section-body' });
            item.append(body);
            const fill = () => { if (!body.childElementCount) body.append(sectionFields(block.type, draft.content[lang][block.id])); };
            if (item.open) fill();
            item.addEventListener('toggle', fill);
            list.append(h('li', {}, item));
        });
    };
    redraw();

    const select = h('select', { 'aria-label': 'Section type' }, BLOCKS.map((type) => h('option', { value: type, text: humanize(type) })));
    const add = h('div', { class: 'add-section' }, select, h('button', { class: 'btn', type: 'button', onclick: () => {
        const type = select.value;
        if (!REPEATABLE.includes(type) && draft.blocks.some((block) => block.type === type)) {
            tell(`This page already has a ${humanize(type)} section. Built-in sections can appear once per page.`, true);
            return;
        }
        const id = type + '-' + crypto.randomUUID();
        for (const l of ['en', 'ar']) {
            const defaults = { title: '', body: '', image: '', alt: '', youtube: '', mp4: '' };
            const usable = type === 'text' ? ['title', 'body'] : type === 'image' ? ['title', 'image', 'alt'] : ['title', 'youtube', 'mp4'];
            draft.content[l][id] = structuredClone(data.templates[l][type] ?? Object.fromEntries(usable.map((key) => [key, defaults[key]])));
        }
        draft.blocks.push({ id, type, enabled: true });
        open.add(id);
        setDirty(true);
        redraw();
    } }, icon('plus', 'ic-sm'), 'Add section'));

    return h('section', { class: 'card' },
        h('div', { class: 'card-head' }, h('div', {}, h('h2', { text: 'Sections' }), h('div', { class: 'card-note', text: `Shown top to bottom. Editing ${lang === 'en' ? 'English' : 'Arabic'} text; order and visibility apply to both languages.` })),
            h('span', { class: 'muted num', style: 'font-size:0.8125rem', text: plural(draft.blocks.length, 'section') })),
        list, add);
}

function tell(message, error = false) {
    if (!ui.status?.isConnected) { if (error) alert(message); return; }
    ui.status.textContent = message;
    ui.status.className = 'status-line ' + (error ? 'error' : 'muted');
}

async function save(action) {
    const current = state.current;
    if (!current || state.busy) return false;
    if (!current.id && !current.slug) { tell('Add a URL slug in the Address box before saving.', true); return false; }
    state.busy = true;
    ui.side.querySelectorAll('button').forEach((b) => { b.dataset.was = b.disabled; b.disabled = true; });
    tell({ save: 'Saving draft…', publish: 'Publishing…', unpublish: 'Unpublishing…' }[action]);
    try {
        const updated = await request('/admin/entries', { id: current.id, kind: current.kind, slug: current.slug, draft: current.draft, action });
        const index = entries.findIndex((entry) => entry.id === updated.id);
        if (index < 0) entries.push(updated);
        else entries[index] = updated;
        const wasNew = !current.id;
        state.current = prepare(updated);
        setDirty(false);
        if (wasNew) {
            ignoreHash = true;
            location.hash = '#/edit/' + updated.id;
            lastHash = location.hash;
            setCrumbs(['Dashboard', '#/dashboard'], [updated.kind === 'page' ? 'Pages' : 'Articles', '#/' + KIND_ROUTE[updated.kind]], [entryTitle(updated)]);
        }
        setNav(KIND_ROUTE[updated.kind]);
        drawSide();
        tell({ save: 'Draft saved.', publish: 'Published. The live site is up to date.', unpublish: 'Unpublished. The draft is kept.' }[action]);
        return true;
    } catch (error) {
        ui.side.querySelectorAll('button').forEach((b) => { b.disabled = b.dataset.was === 'true'; });
        tell(error.message, true);
        return false;
    } finally {
        state.busy = false;
    }
}

async function previewDraft() {
    const current = state.current;
    if (!current || state.busy) return;
    if ((state.dirty || !current.id) && !(await save('save'))) return;
    const path = current.kind === 'article' ? '/articles/' + current.slug : current.slug === 'home' ? '/' : '/' + current.slug;
    window.open(path + '?preview=1', '_blank', 'noopener');
}

/* ---------- Team and account ---------- */

function pageHead(title, note) {
    return h('div', { class: 'page-head' }, h('div', {}, h('h1', { text: title }), h('p', { text: note })));
}

/* A small form that shows its own success or error line. */
function accountForm(fields, label, submit, danger = false) {
    const status = h('p', { class: 'status-line muted', role: 'status', 'aria-live': 'polite' });
    const button = h('button', { class: 'btn ' + (danger ? 'ghost danger' : 'primary'), type: 'submit', text: label });
    return h('form', { style: 'display:grid;gap:0.9rem;max-width:26rem', onsubmit: async (event) => {
        event.preventDefault();
        const form = event.currentTarget;
        button.disabled = true;
        status.textContent = '';
        try {
            const message = await submit(Object.fromEntries(new FormData(form)));
            if (message) { status.className = 'status-line muted'; status.textContent = message; form.reset(); }
        } catch (error) {
            status.className = 'status-line error';
            status.textContent = error.message;
        } finally {
            button.disabled = false;
        }
    } }, ...fields, h('div', {}, button), status);
}

function input(label, attrs, note) {
    return h('label', { class: 'field' }, h('span', { text: label }), h('input', { required: true, ...attrs }), note ? h('small', { text: note }) : null);
}

function secretBox(text) {
    return h('pre', { class: 'num', style: 'margin:0;padding:0.85rem;background:var(--surface-2);border:1px solid var(--border);border-radius:6px;white-space:pre-wrap;overflow-wrap:anywhere;user-select:all', text });
}

function security() {
    setNav('security');
    setCrumbs(['Dashboard', '#/dashboard'], ['Account security']);
    const twoFactor = h('div', {});
    const password = () => input('Your password', { name: 'password', type: 'password', autocomplete: 'current-password' });

    const draw = () => {
        if (data.account.two_factor) {
            twoFactor.replaceChildren(card('Two-step sign-in', 'On. Signing in needs your password and a code from your phone.', accountForm([password()], 'Turn off', async (values) => {
                await request('/admin/account/two-factor/disable', values);
                data.account.two_factor = false;
                draw();
            }, true)));
            return;
        }
        twoFactor.replaceChildren(card('Two-step sign-in', 'Off. Turn it on to protect this account even if the password leaks.', accountForm([password()], 'Set up', async (values) => {
            scan(await request('/admin/account/two-factor', values));
        })));
    };
    const scan = (setup) => twoFactor.replaceChildren(card('Two-step sign-in', 'Scan this with Google Authenticator, Microsoft Authenticator or a similar app.',
        h('img', { src: setup.qr, alt: 'QR code for your authenticator app', width: '220', height: '220', style: 'display:block;border-radius:6px;background:#fff' }),
        h('p', { class: 'muted', style: 'margin:0.9rem 0 0.4rem', text: "Can't scan it? Type this key into the app:" }), secretBox(setup.secret), h('div', { style: 'height:1rem' }),
        accountForm([input('6-digit code from the app', { name: 'code', inputmode: 'numeric', autocomplete: 'one-time-code', maxlength: '7' })], 'Turn on', async (values) => {
            const result = await request('/admin/account/two-factor/confirm', values);
            data.account.two_factor = true;
            twoFactor.replaceChildren(card('Save your recovery codes', 'Each code signs you in once if you lose your phone. They are not shown again.',
                secretBox(result.recovery_codes.join('\n')), h('div', { style: 'height:1rem' }),
                h('button', { class: 'btn primary', type: 'button', onclick: draw }, 'I have saved them')));
        })));
    draw();

    view.append(pageHead('Account security', data.adminEmail || 'Your password and two-step sign-in.'), twoFactor,
        card('Password', 'Changing it signs you out on every other device.', accountForm([
            input('Current password', { name: 'current_password', type: 'password', autocomplete: 'current-password' }),
            input('New password', { name: 'password', type: 'password', autocomplete: 'new-password', minlength: '12', maxlength: '72' }, 'At least 12 characters.'),
        ], 'Change password', async (values) => (await request('/admin/account/password', values)).message)));
    view.lastElementChild.style.marginTop = '1rem';
}

const ROLE_NAMES = { admin: 'Admin', editor: 'Editor' };

function team() {
    setNav('users');
    setCrumbs(['Dashboard', '#/dashboard'], ['Team']);
    const list = h('div', {}, h('div', { class: 'card-body muted', text: 'Loading…' }));
    const created = h('div', { 'aria-live': 'polite' });
    let users = [];
    const roleSelect = (value, attrs = {}) => {
        const select = h('select', attrs, Object.entries(ROLE_NAMES).map(([key, label]) => h('option', { value: key, text: label, selected: key === value ? 'selected' : null })));
        return select;
    };
    const act = async (question, path, body, done) => {
        if (question && !confirm(question)) return draw();
        try { done(await request(path, body)); } catch (error) { alert(error.message); }
        draw();
    };
    const replace = (user) => { users = users.map((item) => (item.id === user.id ? user : item)); };

    const draw = () => list.replaceChildren(h('div', { class: 'table-wrap' }, h('table', { class: 'data' },
        h('thead', {}, h('tr', {}, ['Person', 'Role', 'Two-step sign-in', 'Actions'].map((text) => h('th', { text })))),
        h('tbody', {}, users.map((user) => {
            const self = user.id === data.account.id;
            return h('tr', { style: 'cursor:default' },
                h('td', {}, h('span', { class: 'name', text: user.name + (self ? ' (you)' : '') }), h('span', { class: 'sub', text: user.email })),
                h('td', {}, self ? ROLE_NAMES[user.role] : roleSelect(user.role, { 'aria-label': 'Role of ' + user.email, onchange: (event) =>
                    act(`Make ${user.email} ${event.target.value === 'admin' ? 'an admin? Admins see customer details and can manage the team.' : 'an editor? They lose access to customer requests and site settings.'}`, `/admin/users/${user.id}/role`, { role: event.target.value }, replace) })),
                h('td', {}, badge(user.two_factor ? 'On' : 'Off', user.two_factor ? 'ok' : 'warn')),
                h('td', {}, self ? h('a', { href: '#/security', text: 'Account security' }) : h('div', { style: 'display:flex;flex-wrap:wrap;gap:0.4rem' },
                    user.two_factor ? h('button', { class: 'btn sm', type: 'button', onclick: () => act(`Turn off two-step sign-in for ${user.email}? Do this only if they lost their phone.`, `/admin/users/${user.id}/reset-two-factor`, {}, replace) }, 'Reset 2FA') : null,
                    h('button', { class: 'btn sm ghost danger', type: 'button', onclick: () => act(`Remove ${user.email}? They are signed out at once.`, `/admin/users/${user.id}/delete`, {}, () => { users = users.filter((item) => item.id !== user.id); }) }, 'Remove'))));
        })))));

    view.append(pageHead('Team', 'Admins can do everything. Editors work on pages, articles and images, and never see customer requests.'),
        h('section', { class: 'card' }, list),
        card('Add a person', 'A temporary password is created for you to pass on.', accountForm([
            input('Name', { name: 'name', maxlength: '255', autocomplete: 'off' }),
            input('Email', { name: 'email', type: 'email', maxlength: '255', autocomplete: 'off' }),
            h('label', { class: 'field' }, h('span', { text: 'Role' }), roleSelect('editor', { name: 'role' })),
        ], 'Add person', async (values) => {
            const result = await request('/admin/users', values);
            users = [...users, result.user];
            draw();
            created.replaceChildren(h('p', { style: 'margin:0.75rem 0 0.4rem', text: `Temporary password for ${result.user.email}. It is shown only now; ask them to change it under Account security.` }), secretBox(result.password));
            return 'Added.';
        }), created));

    fetch('/admin/users', { headers: { Accept: 'application/json' } })
        .then((response) => { if (!response.ok) throw new Error(); return response.json(); })
        .then((loaded) => { users = loaded; draw(); })
        .catch(() => list.replaceChildren(h('div', { class: 'empty' }, h('p', { text: 'Could not load the team. Reload the page to try again.' }))));
}

/* ---------- Start ---------- */

route();
