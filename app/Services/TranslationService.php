<?php

namespace App\Services;

use App\Interfaces\TranslationRepositoryInterface;
use App\Models\Translation;
use Illuminate\Support\Facades\Cache;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class TranslationService
{
    public function __construct(
        protected TranslationRepositoryInterface $translationRepository
    ) {}

    public function list(array $filters = []): LengthAwarePaginator
    {
        return $this->translationRepository->getAll($filters);
    }

    public function show(int $id): ?Translation
    {
        return $this->translationRepository->findById($id);
    }

    public function create(array $data): Translation
    {
        $translation = $this->translationRepository->create($data);
        $this->clearCache();
        return $translation;
    }

    public function update(int $id, array $data): ?Translation
    {
        $translation = $this->translationRepository->update($id, $data);
        if ($translation) {
            $this->clearCache();
        }
        return $translation;
    }

    public function delete(int $id): bool
    {
        $deleted = $this->translationRepository->delete($id);
        if ($deleted) {
            $this->clearCache();
        }
        return $deleted;
    }

    public function exportJson(): Collection
    {
        return Cache::remember('translations_export', now()->addDay(), function () {
            return $this->translationRepository->getExportData();
        });
    }

    private function clearCache(): void
    {
        Cache::forget('translations_export');
    }
}
