<?php

namespace App\Repositories;

use App\Models\Translation;
use App\Models\Tag;
use App\Interfaces\TranslationRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class TranslationRepository implements TranslationRepositoryInterface
{
    public function getAll(array $filters = []): LengthAwarePaginator
    {
        $query = Translation::query()->with('tags');

        if (!empty($filters['locale'])) {
            $query->where('locale', $filters['locale']);
        }

        if (!empty($filters['key'])) {
            $query->where('key', 'like', '%' . $filters['key'] . '%');
        }

        if (!empty($filters['content'])) {
            $query->where('content', 'like', '%' . $filters['content'] . '%');
        }

        if (!empty($filters['tag'])) {
            $query->whereHas('tags', function ($q) use ($filters) {
                $q->where('name', $filters['tag']);
            });
        }

        return $query->paginate(50);
    }

    public function findById(int $id): ?Translation
    {
        return Translation::with('tags')->find($id);
    }

    public function create(array $data): Translation
    {
        return DB::transaction(function () use ($data) {
            $translation = Translation::create([
                'locale' => $data['locale'],
                'key' => $data['key'],
                'content' => $data['content'],
            ]);

            if (!empty($data['tags'])) {
                $tagIds = $this->getOrCreateTags($data['tags']);
                $translation->tags()->sync($tagIds);
            }

            return $translation->load('tags');
        });
    }

    public function update(int $id, array $data): ?Translation
    {
        return DB::transaction(function () use ($id, $data) {
            $translation = Translation::find($id);
            if (!$translation) {
                return null;
            }

            $translation->update(array_intersect_key($data, array_flip(['locale', 'key', 'content'])));

            if (isset($data['tags'])) {
                $tagIds = $this->getOrCreateTags($data['tags']);
                $translation->tags()->sync($tagIds);
            }

            return $translation->load('tags');
        });
    }

    public function delete(int $id): bool
    {
        $translation = Translation::find($id);
        if (!$translation) {
            return false;
        }

        return $translation->delete();
    }

    public function getExportData(): Collection
    {
        // Using optimized query for export
        return DB::table('translations')
            ->select('locale', 'key', 'content')
            ->get();
    }

    private function getOrCreateTags(array $tags): array
    {
        $tagIds = [];
        foreach ($tags as $tagName) {
            $tag = Tag::firstOrCreate(['name' => $tagName]);
            $tagIds[] = $tag->id;
        }
        return $tagIds;
    }
}
