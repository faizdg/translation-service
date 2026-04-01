<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SeedTranslations extends Command
{
    protected $signature = 'translations:seed {count=100000}';
    protected $description = 'Seed high volume of translations for performance testing';

    public function handle()
    {
        $count = (int) $this->argument('count');
        $chunkSize = 5000;
        $locales = ['en', 'fr', 'es', 'de', 'it'];
        $tags = ['web', 'mobile', 'desktop', 'admin'];

        $this->info("Seeding {$count} translations...");

        $bar = $this->output->createProgressBar($count);
        $bar->start();

        for ($i = 0; $i < $count; $i += $chunkSize) {
            $data = [];
            for ($j = 0; $j < $chunkSize && ($i + $j) < $count; $j++) {
                $data[] = [
                    'locale' => $locales[array_rand($locales)],
                    'key' => 'app.' . Str::random(10) . '.' . ($i + $j),
                    'content' => 'This is a sample translation content for ' . Str::random(20),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
            DB::table('translations')->insert($data);
            $bar->advance(count($data));
        }

        $bar->finish();
        $this->newLine();
        $this->info("Success: {$count} translations seeded.");

        // Optionally seed tags and relationships
        $this->info("Seeding some tags and relationships...");
        $tagIds = [];
        foreach ($tags as $tagName) {
            $tagIds[] = DB::table('tags')->insertGetId([
                'name' => $tagName,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Randomly associate tags with some translations (this is slower, so we'll do only a portion)
        $translationIds = DB::table('translations')->limit(10000)->pluck('id');
        $tagAssociations = [];
        foreach ($translationIds as $id) {
            $randomTagId = $tagIds[array_rand($tagIds)];
            $tagAssociations[] = [
                'translation_id' => $id,
                'tag_id' => $randomTagId,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            if (count($tagAssociations) >= 2000) {
                DB::table('translation_tag')->insert($tagAssociations);
                $tagAssociations = [];
            }
        }
        if (!empty($tagAssociations)) {
            DB::table('translation_tag')->insert($tagAssociations);
        }

        $this->info("Tags seeded and associated with first 10,000 records.");
    }
}
