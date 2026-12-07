<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateJenisPerizinanTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $jenisPerizinan = $this->route('jenisPerizinan');

        return (bool) $user?->hasRole('super_admin')
            && (!$jenisPerizinan || $jenisPerizinan->dinas_id === $user->dinas_id);
    }

    public function rules(): array
    {
        return [
            'template_html' => ['required', 'string'],
            'template_word' => ['nullable', 'file', 'mimes:docx', 'max:5120'],
            'preset_word_id' => ['nullable', 'integer'],
            'remove_template_word' => ['nullable', 'boolean'],
            'paper_size' => ['nullable', 'in:A4,F4,A3,LETTER,a4,f4,a3,letter'],
            'orientation' => ['nullable', 'in:portrait,landscape'],
            'border_type' => ['nullable', 'in:default,paud,lkp,pkbm'],
            'use_border' => ['nullable'],
            'use_watermark' => ['nullable'],
        ];
    }

    public function messages(): array
    {
        return [
            'template_html.required' => 'Konten template dokumen tidak boleh kosong.',
            'template_word.mimes' => 'File template Word harus berformat .docx.',
            'template_word.max' => 'Ukuran file template Word maksimal 5 MB.',
        ];
    }
}
