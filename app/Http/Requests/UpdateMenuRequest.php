<?php

namespace App\Http\Requests;

use App\Models\Menu;
use Illuminate\Foundation\Http\FormRequest;

class UpdateMenuRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $menu = $this->route('menu');

        if (! $menu instanceof Menu) {
            $menu = Menu::find($this->route('menu') ?? $this->route('id'));
        }

        $menuId = $menu?->id;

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

    /**
     * Cegah circular reference: menu tidak boleh jadi parent dirinya sendiri,
     * atau parent-nya adalah descendant-nya sendiri.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $parentId = $this->parent_id;

            if (! $parentId) {
                return;
            }

            $menu = $this->route('menu');
            if (! $menu instanceof Menu) {
                $menu = Menu::find($this->route('menu') ?? $this->route('id'));
            }

            if (! $menu) {
                return;
            }

            // Cek: parent_id == menu.id → circular langsung
            if ((int) $parentId === (int) $menu->id) {
                $validator->errors()->add('parent_id', 'Menu tidak boleh menjadi parent dirinya sendiri.');

                return;
            }

            // Cek: parent_id adalah descendant dari menu ini → circular tidak langsung
            if ($this->isDescendantOf($parentId, $menu->id)) {
                $validator->errors()->add('parent_id', 'Menu parent tidak boleh berada di dalam submenu menu ini.');
            }
        });
    }

    /**
     * Cek apakah $candidateId adalah descendant dari $ancestorId.
     */
    private function isDescendantOf(int $candidateId, int $ancestorId): bool
    {
        $currentId = $candidateId;
        $visited = [];

        while ($currentId) {
            if (in_array($currentId, $visited)) {
                return true; // sudah ada circular di data existing
            }
            $visited[] = $currentId;

            if ((int) $currentId === (int) $ancestorId) {
                return true;
            }

            $currentId = Menu::where('id', $currentId)->value('parent_id');
        }

        return false;
    }
}
