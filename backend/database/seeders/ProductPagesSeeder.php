<?php

namespace Database\Seeders;

use App\Models\CmsEntry;
use Illuminate\Database\Seeder;

/** One page per technology, built from the homepage's own text. Existing pages are left alone. */
class ProductPagesSeeder extends Seeder
{
    private const PAGES = ['ai' => 'ai-machine-learning', 'robotics' => 'autonomous-robotics', 'drones' => 'drone-fleet'];

    public function run(): void
    {
        $home = CmsEntry::where(['kind' => 'page', 'slug' => 'home'])->first()?->published;

        foreach (self::PAGES as $id => $slug) {
            $content = [];
            foreach (['en', 'ar'] as $lang) {
                $item = collect($home['content'][$lang]['technology']['items'] ?? [])->firstWhere('id', $id);
                if (! $item) {
                    continue 2;
                }
                $content[$lang] = [
                    'meta' => ['title' => $item['title'].' | AGverse', 'description' => $item['description']],
                    'intro' => ['title' => $item['title'], 'body' => $item['description']],
                    'photo' => ['title' => '', 'image' => $item['image'], 'alt' => $item['alt'] ?? $item['title']],
                    'details' => ['title' => $lang === 'ar' ? 'كيف يعمل' : 'How it works', 'body' => '- '.implode("\n- ", $item['bullets'])],
                    'contact' => $home['content'][$lang]['contact'],
                ];
            }
            $page = [
                'blocks' => [
                    ['id' => 'intro', 'type' => 'text', 'enabled' => true],
                    ['id' => 'photo', 'type' => 'image', 'enabled' => true],
                    ['id' => 'details', 'type' => 'text', 'enabled' => true],
                    ['id' => 'contact', 'type' => 'contact', 'enabled' => true],
                ],
                'content' => $content,
            ];
            CmsEntry::firstOrCreate(['kind' => 'page', 'slug' => $slug], ['draft' => $page, 'published' => $page]);
        }
    }
}
