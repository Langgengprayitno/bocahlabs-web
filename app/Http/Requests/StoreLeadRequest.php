<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLeadRequest extends FormRequest
{
    /**
     * Endpoint publik untuk pengiriman brief konsultasi.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Membersihkan spasi berlebih dan tag HTML sebelum aturan validasi dijalankan.
     */
    protected function prepareForValidation(): void
    {
        $data = [];

        if (is_string($this->input('brand_name'))) {
            $cleaned = strip_tags(trim($this->input('brand_name')));
            $data['brand_name'] = $cleaned !== '' ? $cleaned : null;
        }

        if (is_string($this->input('message'))) {
            $data['message'] = strip_tags(trim($this->input('message')));
        }

        if (is_string($this->input('promo_code'))) {
            $cleanedPromo = strip_tags(trim($this->input('promo_code')));
            $data['promo_code'] = $cleanedPromo !== '' ? strtoupper($cleanedPromo) : null;
        }

        if ($data !== []) {
            $this->merge($data);
        }
    }

    /**
     * Aturan validasi payload lead.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'brand_name' => ['nullable', 'string', 'max:150'],
            'package_id' => ['nullable', 'integer', Rule::exists('packages', 'id')->where('is_active', true)],
            'addon_ids' => ['nullable', 'array', 'max:20'],
            'addon_ids.*' => ['integer', Rule::exists('addons', 'id')->where('is_active', true)],
            'lang' => ['required', 'string', 'in:id,en'],
            'message' => ['required', 'string', 'max:2000'],
            'website' => ['nullable', 'string', 'max:255'], // Honeypot anti-bot
            'promo_code' => ['nullable', 'string', 'max:50'],
        ];
    }
}