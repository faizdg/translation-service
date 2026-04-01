<?php

namespace App\Interfaces;

use App\Models\Translation;
use Illuminate\Support\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface TranslationRepositoryInterface
{
    public function getAll(array $filters = []): LengthAwarePaginator;
    public function findById(int $id): ?Translation;
    public function create(array $data): Translation;
    public function update(int $id, array $data): ?Translation;
    public function delete(int $id): bool;
    public function getExportData(): Collection;
}
