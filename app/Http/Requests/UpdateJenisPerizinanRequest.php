<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateJenisPerizinanRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        $jenisPerizinan = $this->route('jenis_perizinan');

        return (bool) $user?->hasRole('super_admin')
            && (!$jenisPerizinan || $jenisPerizinan->dinas_id === $user->dinas_id);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array|string>
     */
    public function rules(): array
    {
        $dinasId = $this->user()?->dinas_id;
        $jenisPerizinan = $this->route('jenis_perizinan');
        $ignoreId = is_object($jenisPerizinan) ? $jenisPerizinan->id : $jenisPerizinan;

        return [
            'nama' => ['required', 'string', 'max:255'],
            'kode' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('jenis_perizinans', 'kode')
                    ->where('dinas_id', $dinasId)
                    ->ignore($ignoreId),
            ],
            'masa_berlaku_nilai' => ['required', 'integer', 'min:1', 'max:100'],
            'masa_berlaku_unit' => ['required', 'in:Tahun,Bulan'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama.required' => 'Nama perizinan wajib diisi.',
            'kode.unique' => 'Kode perizinan sudah digunakan di dinas Anda.',
            'masa_berlaku_nilai.required' => 'Durasi masa berlaku wajib diisi.',
            'masa_berlaku_nilai.min' => 'Masa berlaku minimal 1.',
            'masa_berlaku_nilai.max' => 'Masa berlaku maksimal 100.',
            'masa_berlaku_unit.in' => 'Satuan masa berlaku harus Tahun atau Bulan.',
        ];
    }
}
