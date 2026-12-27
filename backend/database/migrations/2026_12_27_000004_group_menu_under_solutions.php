<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Moves the original flat top menu to the grouped one. A menu that someone has changed is left alone. */
return new class extends Migration
{
    private const OLD = ['#about', '#technology', '#sustainability', '#roi', '#case-studies', '#faq', '/articles'];

    public function up(): void
    {
        $defaults = json_decode(file_get_contents(database_path('seeders/cms-content.json')), true, flags: JSON_THROW_ON_ERROR)['site'];

        foreach (DB::table('cms_entries')->where(['kind' => 'settings', 'slug' => 'site'])->get() as $entry) {
            $changes = [];
            foreach (['draft', 'published'] as $column) {
                $content = json_decode($entry->{$column} ?? 'null', true);
                $changed = false;
                foreach (['en', 'ar'] as $lang) {
                    $links = $content[$lang]['nav']['links'] ?? [];
                    if (array_column($links, 'href') !== self::OLD) {
                        continue;
                    }
                    $labels = array_column($links, 'label', 'href');
                    $relabel = fn (array $link) => [...$link, 'label' => $labels[$link['href'] ?? ''] ?? $link['label']];
                    $content[$lang]['nav']['links'] = array_map(
                        fn (array $link) => isset($link['submenu']) ? [...$link, 'submenu' => array_map($relabel, $link['submenu'])] : $relabel($link),
                        $defaults[$lang]['nav']['links'],
                    );
                    $changed = true;
                }
                if ($changed) {
                    $changes[$column] = json_encode($content, JSON_THROW_ON_ERROR);
                }
            }
            if ($changes) {
                DB::table('cms_entries')->where('id', $entry->id)->update($changes);
            }
        }
    }

    public function down(): void
    {
        // Content only: earlier menus can be restored from the version history in Site settings.
    }
};
