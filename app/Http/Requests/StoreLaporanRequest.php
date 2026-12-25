<?php

namespace App\Http\Requests;

use App\Models\Laporan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLaporanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('alasan'))) {
            $this->merge([
                'alasan' => trim($this->input('alasan')),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'target_tipe' => ['required', 'string', Rule::in(Laporan::TARGET_TIPES)],
            'target_id'   => ['required', 'integer', 'min:1'],
            'alasan'      => ['required', 'string', 'min:20', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'target_tipe.required' => 'Jenis target laporan wajib ditentukan.',
            'target_tipe.in'       => 'Jenis target laporan tidak valid. Pilih advokat, layanan, atau ulasan.',
            'target_id.required'   => 'Target laporan wajib ditentukan.',
            'target_id.integer'    => 'Identitas target laporan harus berupa angka yang valid.',
            'target_id.min'        => 'Identitas target laporan tidak valid.',
            'alasan.required'      => 'Alasan pelaporan wajib diisi agar administrator dapat meninjau laporan Anda.',
            'alasan.string'        => 'Alasan pelaporan harus berupa teks yang valid.',
            'alasan.min'           => 'Alasan pelaporan minimal 20 karakter agar kronologi atau masalah dapat dipahami.',
            'alasan.max'           => 'Alasan pelaporan maksimal 1000 karakter.',
        ];
    }
}
