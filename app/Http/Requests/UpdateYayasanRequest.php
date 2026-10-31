<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateYayasanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama_yayasan' => ['nullable', 'string', 'max:200'],
            'alamat' => ['nullable', 'string'],
            'telepon' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:100'],
            'whatsapp' => ['nullable', 'string', 'max:20'],
            'facebook' => ['nullable', 'string', 'max:200'],
            'instagram' => ['nullable', 'string', 'max:200'],
            'twitter' => ['nullable', 'string', 'max:200'],
            'youtube' => ['nullable', 'string', 'max:200'],
            'google_maps' => ['nullable', 'string'],
            'logo' => ['nullable', 'image', 'max:2048', 'mimes:jpg,jpeg,png,svg,webp'],
            'favicon' => ['nullable', 'image', 'max:512', 'mimes:jpg,jpeg,png,ico'],
            'hapus_logo' => ['nullable', 'boolean'],
            'hapus_favicon' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_yayasan.max' => 'Nama yayasan maksimal 200 karakter.',
            'telepon.max' => 'Telepon maksimal 20 karakter.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 100 karakter.',
            'whatsapp.max' => 'WhatsApp maksimal 20 karakter.',
            'facebook.max' => 'Facebook maksimal 200 karakter.',
            'instagram.max' => 'Instagram maksimal 200 karakter.',
            'twitter.max' => 'Twitter maksimal 200 karakter.',
            'youtube.max' => 'YouTube maksimal 200 karakter.',
            'logo.image' => 'Logo harus berupa gambar.',
            'logo.max' => 'Logo maksimal 2 MB.',
            'logo.mimes' => 'Logo harus berformat JPG, JPEG, PNG, SVG, atau WEBP.',
            'favicon.image' => 'Favicon harus berupa gambar.',
            'favicon.max' => 'Favicon maksimal 512 KB.',
            'favicon.mimes' => 'Favicon harus berformat JPG, JPEG, PNG, atau ICO.',
        ];
    }
}
