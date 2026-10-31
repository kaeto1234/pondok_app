<?php

namespace App\Http\Requests;

use App\Models\PostCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePostCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $category = $this->route('category');

        if (! $category instanceof PostCategory) {
            $category = PostCategory::find($this->route('category') ?? $this->route('id'));
        }

        $categoryId = $category?->id;

        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('post_categories', 'name')->ignore($categoryId)],
            'description' => ['nullable', 'string'],
            'icon' => ['nullable', 'string', 'max:50'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.max' => 'Nama kategori maksimal 100 karakter.',
            'name.unique' => 'Nama kategori sudah terdaftar.',
            'icon.max' => 'Icon maksimal 50 karakter.',
        ];
    }
}
