<?php

namespace App\Http\Controllers;

use App\Models\AuditRequest;
use App\Models\CmsEntry;
use App\Models\CmsRevision;
use App\Models\ContactSubmission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CmsController extends Controller
{
    public function index(Request $request)
    {
        $files = array_map(fn (string $path) => '/cms-media/'.basename($path), Storage::disk('public')->files('cms'));

        $defaults = json_decode(file_get_contents(database_path('seeders/cms-content.json')), true, flags: JSON_THROW_ON_ERROR);

        // Editors never receive customer details or site settings, not even hidden in the page source.
        $admin = $request->user()->isAdmin();

        return view('cms.editor', [
            'entries' => CmsEntry::when(! $admin, fn ($query) => $query->where('kind', '!=', 'settings'))->orderBy('kind')->orderBy('slug')->get(),
            'files' => $files,
            'templates' => $defaults['home']['content'],
            'settingsTemplate' => $admin ? $defaults['site'] : null,
            'audits' => ! $admin ? [] : $this->leads(fn () => AuditRequest::latest()->latest('id')->limit(1000)->get(['id', 'reference_id', 'full_name', 'email', 'phone', 'farm_name', 'location', 'farm_size', 'interest', 'notes', 'preferred_date', 'preferred_time', 'status', 'read_at', 'admin_note', 'created_at'])),
            'messages' => ! $admin ? [] : $this->leads(fn () => ContactSubmission::latest()->latest('id')->limit(1000)->get(['id', 'submission_id', 'full_name', 'email', 'phone', 'company', 'interest', 'message', 'status', 'read_at', 'admin_note', 'created_at'])),
            'adminEmail' => $request->user()->email,
            'account' => ['id' => $request->user()->id, 'role' => $request->user()->role, 'two_factor' => $request->user()->hasTwoFactor()],
        ]);
    }

    /** Stage each lead type can move through. The first one is the stage new submissions start in. */
    public const LEAD_STAGES = [
        'audits' => ['pending', 'contacted', 'scheduled', 'completed', 'declined'],
        'messages' => ['new', 'replied', 'closed'],
    ];

    public function updateLead(Request $request, string $kind, int $id)
    {
        abort_unless(isset(self::LEAD_STAGES[$kind]), 404);

        $data = $request->validate([
            'status' => ['sometimes', Rule::in(self::LEAD_STAGES[$kind])],
            'read' => 'sometimes|boolean',
            'admin_note' => 'sometimes|nullable|string|max:5000',
        ]);

        $lead = ($kind === 'audits' ? AuditRequest::class : ContactSubmission::class)::findOrFail($id);

        if (array_key_exists('read', $data)) {
            $lead->read_at = $data['read'] ? ($lead->read_at ?? now()) : null;
        }
        if (isset($data['status'])) {
            $lead->status = $data['status'];
            $lead->read_at ??= now();
        }
        if (array_key_exists('admin_note', $data)) {
            $lead->admin_note = $data['admin_note'];
        }
        $lead->save();

        return response()->json(['status' => $lead->status, 'read_at' => $lead->read_at, 'admin_note' => $lead->admin_note]);
    }

    /** Download every lead of one kind as a spreadsheet-friendly CSV file. */
    public function exportLeads(string $kind)
    {
        abort_unless(isset(self::LEAD_STAGES[$kind]), 404);
        [$model, $columns] = $kind === 'audits'
            ? [AuditRequest::class, ['reference_id', 'created_at', 'status', 'full_name', 'email', 'phone', 'farm_name', 'location', 'farm_size', 'interest', 'preferred_date', 'preferred_time', 'notes', 'admin_note']]
            : [ContactSubmission::class, ['submission_id', 'created_at', 'status', 'full_name', 'email', 'phone', 'company', 'interest', 'message', 'admin_note']];

        return response()->streamDownload(function () use ($model, $columns) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows Arabic names correctly
            fputcsv($out, $columns);
            $model::orderBy('id')->chunk(500, function ($rows) use ($out, $columns) {
                foreach ($rows as $row) {
                    // Prefix values Excel would run as a formula.
                    fputcsv($out, array_map(fn ($c) => preg_replace('/^([=+\-@\t\r])/', "'$1", (string) ($c === 'preferred_date' ? $row->preferred_date?->format('Y-m-d') : $row->{$c})), $columns));
                }
            });
            fclose($out);
        }, 'agverse-'.$kind.'-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    /** Leads live on a separate connection; the admin must still load when it is down. */
    private function leads(callable $query)
    {
        try {
            return $query();
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }

    public function save(Request $request)
    {
        $data = $request->validate([
            'id' => 'nullable|integer|exists:cms_entries,id',
            'kind' => ['required', Rule::in(['page', 'article', 'settings'])],
            'slug' => ['required', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('cms_entries')->where('kind', $request->input('kind'))->ignore($request->integer('id'))],
            'draft' => 'required|array',
            'action' => ['required', Rule::in(['save', 'publish', 'unpublish'])],
        ]);
        $this->authorizeKind($request, $data['kind']);
        if ($data['kind'] === 'page' && in_array($data['slug'], ['admin', 'api', 'articles', 'cms-media'], true)) {
            throw ValidationException::withMessages(['slug' => 'This address is reserved.']);
        }
        $entry = isset($data['id']) ? CmsEntry::findOrFail($data['id']) : new CmsEntry();
        if ($entry->exists && ($entry->kind !== $data['kind'] || $entry->slug !== $data['slug'])) {
            throw ValidationException::withMessages(['slug' => 'The address and type are fixed after the first save.']);
        }

        $draft = $data['draft'];
        if ($data['kind'] === 'page') {
            validator($draft, [
                'content.en' => 'required|array',
                'content.ar' => 'required|array',
                'blocks' => 'present|array|max:100',
                'blocks.*.id' => 'required|string|distinct|max:120',
                'blocks.*.type' => 'required|in:hero,about,technology,stats,ctaBanner,sustainability,roi,ndviDemo,caseStudies,faq,contact,text,image,video',
                'blocks.*.enabled' => 'required|boolean',
            ])->validate();
            $singletons = array_filter(array_column($draft['blocks'], 'type'), fn ($type) => ! in_array($type, ['text', 'image', 'video']));
            if (count($singletons) !== count(array_unique($singletons))) {
                throw ValidationException::withMessages(['blocks' => 'Each built-in section can appear once per page.']);
            }
            foreach ($draft['blocks'] as $block) {
                foreach (['en', 'ar'] as $lang) {
                    if (! is_array($draft['content'][$lang][$block['id']] ?? null)) {
                        throw ValidationException::withMessages(['blocks' => 'Every block requires English and Arabic content fields.']);
                    }
                }
            }
        } else {
            validator($draft, ['en' => 'required|array', 'ar' => 'required|array'])->validate();
        }
        if ($data['kind'] === 'article') {
            $rules = [];
            foreach (['en', 'ar'] as $lang) {
                $rules[$lang.'.title'] = ($lang === 'en' && $data['action'] === 'publish' ? 'required' : 'nullable').'|string|max:255';
                $rules[$lang.'.body'] = ($lang === 'en' && $data['action'] === 'publish' ? 'required' : 'nullable').'|string|max:50000';
                foreach (['summary', 'category', 'cover', 'alt', 'seoTitle', 'seoDescription'] as $field) {
                    $rules[$lang.'.'.$field] = 'nullable|string|max:2048';
                }
            }
            validator($draft, $rules)->validate();
        }
        if (strlen(json_encode($draft, JSON_THROW_ON_ERROR)) > 750000) {
            throw ValidationException::withMessages(['draft' => 'Content exceeds the 750 KB limit.']);
        }

        $draft = $this->normalizeMedia($draft);
        if ($entry->exists && ! CmsRevision::where('cms_entry_id', $entry->id)->exists()) {
            CmsRevision::record($entry, 'original', null); // content from before history was kept
        }
        $entry->fill(['kind' => $data['kind'], 'slug' => $data['slug'], 'draft' => $draft]);
        if ($data['action'] === 'publish') {
            $entry->published = $draft;
        }
        if ($data['action'] === 'unpublish') {
            abort_if($entry->kind === 'settings' || ($entry->kind === 'page' && $entry->slug === 'home'), 422, 'The homepage and site settings must stay published.');
            $entry->published = null;
        }
        $entry->save();
        CmsRevision::record($entry, $data['action'], $request->user()?->id);

        return response()->json($entry);
    }

    private function authorizeKind(Request $request, string $kind): void
    {
        abort_if($kind === 'settings' && ! $request->user()->isAdmin(), 403, 'Only admins can change site settings.');
    }

    public function revisions(Request $request, CmsEntry $entry)
    {
        $this->authorizeKind($request, $entry->kind);

        return response()->json(CmsRevision::with('user:id,email')->where('cms_entry_id', $entry->id)->latest('id')
            ->get(['id', 'user_id', 'action', 'created_at'])
            ->map(fn (CmsRevision $r) => ['id' => $r->id, 'action' => $r->action, 'by' => $r->user?->email, 'created_at' => $r->created_at]));
    }

    /** Puts an older version back as the draft. The live site changes only when it is published. */
    public function restoreRevision(Request $request, CmsEntry $entry, int $revision)
    {
        $this->authorizeKind($request, $entry->kind);
        $entry->draft = CmsRevision::where('cms_entry_id', $entry->id)->findOrFail($revision)->draft;
        $entry->save();
        CmsRevision::record($entry, 'restore', $request->user()?->id);

        return response()->json($entry);
    }

    /** Deletes an uploaded file that no content, live, draft or in history, refers to. */
    public function deleteMedia(Request $request)
    {
        $name = $request->validate(['name' => ['required', 'string', 'regex:/^[A-Za-z0-9]+\.(?:jpg|jpeg|png|webp|gif|avif|mp4)$/D']])['name'];
        $uses = fn ($content) => str_contains(json_encode($content, JSON_UNESCAPED_SLASHES), '/cms-media/'.$name);
        foreach (CmsEntry::cursor() as $entry) {
            if ($uses($entry->draft) || $uses($entry->published)) {
                throw ValidationException::withMessages(['name' => 'This file is used in "'.$entry->slug.'". Remove it there first.']);
            }
        }
        foreach (CmsRevision::cursor() as $revision) {
            if ($uses($revision->draft)) {
                throw ValidationException::withMessages(['name' => 'An older saved version still uses this file, so it was kept.']);
            }
        }
        abort_unless(Storage::disk('public')->exists('cms/'.$name), 404);
        Storage::disk('public')->delete('cms/'.$name);

        return response()->json(['deleted' => $name]);
    }

    private function normalizeMedia(array $fields): array
    {
        foreach ($fields as $key => $value) {
            if (is_array($value)) {
                $fields[$key] = $this->normalizeMedia($value);
                continue;
            }
            if ($key !== 'youtube' || $value === '' || $value === null) {
                continue;
            }
            $url = is_string($value) ? parse_url($value) : false;
            $host = strtolower($url['host'] ?? '');
            $path = $url['path'] ?? '';
            $id = null;
            if (($url['scheme'] ?? '') === 'https' && ! isset($url['user'])) {
                if ($host === 'youtu.be') {
                    $id = ltrim($path, '/');
                } elseif (in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com'], true)) {
                    parse_str($url['query'] ?? '', $query);
                    $id = $path === '/watch' ? ($query['v'] ?? null) : null;
                    if (preg_match('~^/(?:shorts|embed)/([^/]+)$~', $path, $matches)) {
                        $id = $matches[1];
                    }
                }
            }
            if (! is_string($id) || ! preg_match('/^[A-Za-z0-9_-]{11}$/D', $id)) {
                throw ValidationException::withMessages(['youtube' => 'Enter a valid HTTPS YouTube video, Shorts, or share link.']);
            }
            $fields[$key] = 'https://www.youtube.com/watch?v='.$id;
        }

        return $fields;
    }

    public function upload(Request $request)
    {
        $request->validate(['file' => 'required|file|mimes:jpeg,png,webp,gif,avif,mp4|max:51200']);
        $path = $request->file('file')->store('cms', 'public');
        abort_unless($path, 500, 'Upload failed.');

        return response()->json(['url' => '/cms-media/'.basename($path)], 201);
    }

    public function file(string $name)
    {
        $path = Storage::disk('public')->path('cms/'.$name);
        abort_unless(is_file($path), 404);

        return response()->file($path, ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'public, max-age=31536000, immutable']);
    }

    /** Minutes to read the English body at about 220 words a minute. */
    public static function readingMinutes(?array $article): int
    {
        return max(1, (int) round(str_word_count(strip_tags((string) ($article['en']['body'] ?? ''))) / 220));
    }

    public function content(Request $request, string $path = '/')
    {
        $requestedPath = $request->query('path', $path);
        abort_unless(is_string($requestedPath) && strlen($requestedPath) <= 160, 400);
        $path = '/'.trim($requestedPath, '/');
        $preview = $request->routeIs('cms.preview');
        $column = $preview ? 'draft' : 'published';
        $query = CmsEntry::query()->whereNotNull($column);
        $kind = str_starts_with($path, '/articles/') ? 'article' : 'page';
        $slug = match (true) {
            $path === '/' => 'home',
            $kind === 'article' => substr($path, strlen('/articles/')),
            default => ltrim($path, '/'),
        };
        $articleIndex = $path === '/articles';
        $entry = $articleIndex ? null : (clone $query)->where(['kind' => $kind, 'slug' => $slug])->first();
        $articles = $articleIndex
            ? (clone $query)->where('kind', 'article')->latest()->get()->map(function (CmsEntry $article) use ($column) {
                $summary = ['slug' => $article->slug, 'date' => $article->created_at?->toDateString(), 'readingMinutes' => self::readingMinutes($article->{$column})];
                foreach (['en', 'ar'] as $lang) {
                    $summary[$lang] = array_intersect_key($article->{$column}[$lang] ?? [], array_flip(['title', 'summary', 'cover', 'alt', 'category']));
                }

                return $summary;
            })
            : [];
        $settings = (clone $query)->where(['kind' => 'settings', 'slug' => 'site'])->first();

        return response()->json([
            'kind' => $articleIndex ? 'articleIndex' : $kind,
            'content' => $entry?->{$column},
            'meta' => $entry && $kind === 'article' ? ['date' => $entry->created_at?->toDateString(), 'updated' => $entry->updated_at?->toDateString(), 'readingMinutes' => self::readingMinutes($entry->{$column})] : null,
            'articles' => $articles,
            'settings' => $settings?->{$column},
        ], $entry || $articleIndex ? 200 : 404)->header('Cache-Control', 'no-store');
    }
}
