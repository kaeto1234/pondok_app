<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => 'required|string|max:200',
            'content' => 'nullable|string',
            'post_category_id' => 'nullable|exists:post_categories,id',
            'post_type' => 'required|in:post,page',
            'featured_image' => 'nullable|image|max:2048',
            'published_at' => 'nullable|date',
            'menu_order' => 'nullable|integer|min:0',
            'hapus_gambar' => 'nullable|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Judul wajib diisi.',
            'title.string' => 'Judul harus berupa teks.',
            'title.max' => 'Judul maksimal 200 karakter.',
            'post_type.required' => 'Tipe post wajib dipilih.',
            'post_type.in' => 'Tipe post harus "post" atau "page".',
            'post_category_id.exists' => 'Kategori yang dipilih tidak valid.',
            'featured_image.image' => 'Featured image harus berupa gambar.',
            'featured_image.max' => 'Featured image maksimal 2 MB.',
            'published_at.date' => 'Tanggal publish tidak valid.',
            'menu_order.integer' => 'Menu order harus berupa angka.',
        ];
    }
}
