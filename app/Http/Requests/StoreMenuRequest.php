<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreMenuRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:100'],
            'type' => ['required', 'in:post,link'],
            'post_id' => ['required_if:type,post', 'nullable', 'exists:posts,id'],
            'url' => ['required_if:type,link', 'nullable', 'string', 'max:255'],
            'parent_id' => ['nullable', 'exists:menus,id'],
            'order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'label.required' => 'Label menu wajib diisi.',
            'label.max' => 'Label menu maksimal 100 karakter.',
            'type.required' => 'Tipe menu wajib dipilih.',
            'type.in' => 'Tipe menu harus "post" atau "link".',
            'post_id.required_if' => 'Post wajib dipilih jika tipe menu adalah "post".',
            'post_id.exists' => 'Post yang dipilih tidak ditemukan.',
            'url.required_if' => 'URL wajib diisi jika tipe menu adalah "link".',
            'url.max' => 'URL maksimal 255 karakter.',
            'parent_id.exists' => 'Menu parent tidak ditemukan.',
            'order.integer' => 'Urutan harus berupa angka.',
            'order.min' => 'Urutan tidak boleh negatif.',
        ];
    }
}
