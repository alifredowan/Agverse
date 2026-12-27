<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A snapshot of a CMS entry's content, taken every time it is saved. */
class CmsRevision extends Model
{
    public const KEEP = 30;

    public const UPDATED_AT = null;

    protected $fillable = ['cms_entry_id', 'user_id', 'action', 'draft'];

    protected function casts(): array
    {
        return ['draft' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function record(CmsEntry $entry, string $action, ?int $userId): void
    {
        self::create(['cms_entry_id' => $entry->id, 'user_id' => $userId, 'action' => $action, 'draft' => $entry->draft]);

        $keep = self::where('cms_entry_id', $entry->id)->latest('id')->limit(self::KEEP)->pluck('id');
        self::where('cms_entry_id', $entry->id)->whereNotIn('id', $keep)->delete();
    }
}
