<?php

namespace Database\Seeders;

use App\Models\ArchiveItem;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach (json_decode(file_get_contents(resource_path('data/collections.json')), true, 512, JSON_THROW_ON_ERROR) as $demo) {
            ArchiveItem::updateOrCreate(['seed_key' => 'demo-'.$demo['id']], [
                'title' => $demo['title'], 'media_type' => $demo['type'], 'quantity' => 1,
                'period_text' => $demo['year'].' 年（示例）', 'year_start' => $demo['year'],
                'place' => $demo['place'], 'event' => $demo['event'], 'keywords' => [$demo['topic']],
                'source' => $demo['source'] ?? '本網站原創示意素材', 'recorder' => '示範資料編輯',
                'description' => $demo['desc'], 'notes' => $demo['notes'],
                'license' => '僅供本網站概念展示', 'rights_confirmed' => true,
                'status' => 'published', 'is_demo' => true, 'demo_data' => $demo,
                'published_at' => now()->subDays($demo['id']),
            ]);
        }
    }
}
