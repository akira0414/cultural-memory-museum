<?php

namespace App\Support;

use App\Models\ArchiveItem;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CollectionFilters
{
    public const PAGE_SIZE = 24;

    public static function validate(array $query, bool $allowPageSize = false): array
    {
        $rules = [
            'q' => ['nullable', 'string', 'max:200'],
            'type' => ['nullable', 'string', Rule::in(ArchiveItem::TYPES)],
            'era' => ['nullable', 'integer', 'between:1000,2090', 'multiple_of:10'],
            'place' => ['nullable', 'string', 'max:200'],
            'sort' => ['nullable', 'string', Rule::in(['default', 'year-desc', 'year-asc', 'title'])],
            'yearFrom' => ['nullable', 'integer', 'between:1000,2100'],
            'yearTo' => ['nullable', 'integer', 'between:1000,2100'],
            'page' => ['integer', 'between:1,100000'],
        ];
        if ($allowPageSize) {
            $rules['per_page'] = ['integer', 'between:1,100'];
        } else {
            $rules['page'][] = 'nullable';
        }

        $filters = Validator::make($query, $rules)->validate();
        if (isset($filters['yearFrom'], $filters['yearTo']) && $filters['yearFrom'] > $filters['yearTo']) {
            throw ValidationException::withMessages(['yearTo' => '結束年份不得早於開始年份。']);
        }

        return array_replace([
            'q' => '', 'type' => '', 'era' => '', 'place' => '',
            'sort' => 'default', 'yearFrom' => '', 'yearTo' => '',
        ], array_map(fn ($value) => $value ?? '', $filters));
    }
}
