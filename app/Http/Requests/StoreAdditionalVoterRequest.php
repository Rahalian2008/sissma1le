<?php

namespace App\Http\Requests;

use App\Models\Election;
use App\Models\ElectionAdditionalVoter;
use App\Services\ElectionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAdditionalVoterRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user) {
            return false;
        }

        $election = $this->route('election');

        return $election instanceof Election
            ? app(ElectionService::class)->canUserManageElection($user, $election)
            : app(ElectionService::class)->canUserManageElection($user);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'voter_category' => ['required', Rule::in(ElectionAdditionalVoter::validCategories())],
            'full_name' => ['required', 'string', 'min:3', 'max:150'],
            'identity_number' => ['required', 'string', 'min:4', 'max:60'],
            'unit_or_origin' => ['required', 'string', 'min:2', 'max:150'],
            'gender' => ['required', Rule::in(['L', 'P'])],
            'reason' => ['required', 'string', 'min:5', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'voter_category.required' => 'Pilih kategori pemilih tambahan (Siswa, Guru, TU, atau Pihak Luar).',
            'voter_category.in' => 'Kategori pemilih tambahan tidak valid.',
            'full_name.required' => 'Nama lengkap pemilih wajib diisi.',
            'full_name.min' => 'Nama lengkap minimal 3 karakter.',
            'identity_number.required' => 'Nomor identitas resmi (NISN/NIP/NIK) wajib diisi untuk mencegah pemilih ganda.',
            'identity_number.min' => 'Nomor identitas minimal 4 karakter.',
            'unit_or_origin.required' => 'Kelas / Jabatan / Instansi asal pemilih wajib diisi.',
            'gender.required' => 'Pilih jenis kelamin pemilih (L/P).',
            'reason.required' => 'Alasan / dasar pemberian hak pilih tambahan wajib dicatat sesuai aturan panitia.',
            'reason.min' => 'Tuliskan alasan / dasar penetapan hak pilih minimal 5 karakter.',
        ];
    }
}
