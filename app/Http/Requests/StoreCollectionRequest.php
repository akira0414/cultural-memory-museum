<?php

namespace App\Http\Requests;

use App\Models\ArchiveItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCollectionRequest extends FormRequest
{
    public function authorize(): bool { return $this->user() !== null; }

    public function rules(): array
    {
        $submitting = $this->input('intent') === 'submit';
        $hasExistingFile = $this->route('item')?->media !== null;
        $rules = [
            'intent' => ['required', Rule::in(['draft', 'submit'])],
            'title' => ['required', 'string', 'max:200'],
            'type' => [$submitting ? 'required' : 'nullable', Rule::in(ArchiveItem::TYPES)],
            'quantity' => ['required', 'integer', 'min:1', 'max:9999'],
            'media_file' => [$submitting && !$hasExistingFile ? 'required' : 'nullable', 'file', 'max:102400'],
            'year_start' => ['required_with:year_end', 'nullable', 'integer', 'min:1000', 'max:2100'],
            'year_end' => ['nullable', 'integer', 'min:1000', 'max:2100'],
            'interviewDate' => ['nullable', 'date_format:Y-m-d'],
            'description' => ['nullable', 'string', 'max:4000'], 'notes' => ['nullable', 'string', 'max:4000'],
            'license' => [$submitting ? 'required' : 'nullable', Rule::in(ArchiveItem::LICENSES)],
            'agreement' => [$submitting ? 'accepted' : 'nullable', 'boolean'],
        ];
        foreach (['category', 'time', 'place', 'people', 'event', 'recorder', 'interviewer'] as $key) $rules[$key] = ['nullable', 'string', 'max:200'];
        $rules['source'] = [$submitting ? 'required' : 'nullable', 'string', 'max:200'];
        $rules['keywords'] = ['nullable', 'string', 'max:1000'];
        if ($this->filled('year_start')) $rules['year_end'][] = 'gte:year_start';
        if ($submitting) $rules['license'][] = Rule::notIn(['授權尚待確認（正式版不公開）']);
        return $rules;
    }
    public function attributes(): array
    {
        return ['title' => __('collection.title'), 'type' => __('collection.format'), 'media_file' => __('upload.file'), 'quantity' => __('collection.quantity'),
            'source' => __('collection.source'), 'agreement' => __('upload.rights'), 'license' => __('upload.permission'), 'year_start' => __('search.start_year'), 'year_end' => __('search.end_year')];
    }
    public function messages(): array
    {
        return ['required' => __('upload.required'), 'media_file.max' => __('upload.file_limit'),
            'license.not_in' => __('upload.draft_only'), 'agreement.accepted' => __('upload.confirm_rights')];
    }
}
