<?php

namespace App\Http\Requests;

use App\Services\ElectionService;
use Illuminate\Foundation\Http\FormRequest;

class StoreElectionCandidateRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $election = $this->route('election');
        if (! $user || ! $election) {
            return false;
        }

        return app(ElectionService::class)->canUserManageElection($user, $election);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'candidate_number' => ['required', 'integer', 'min:1', 'max:99'],
            'primary_student_id' => ['nullable', 'integer', 'exists:students,id'],
            'primary_name' => ['required_without:primary_student_id', 'nullable', 'string', 'max:255'],
            'primary_class' => ['nullable', 'string', 'max:60'],
            'secondary_student_id' => ['nullable', 'integer', 'exists:students,id', 'different:primary_student_id'],
            'secondary_name' => ['nullable', 'string', 'max:255'],
            'secondary_class' => ['nullable', 'string', 'max:60'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'vision' => ['nullable', 'string', 'max:3000'],
            'mission' => ['nullable', 'string', 'max:5000'],
            'programs' => ['nullable', 'string', 'max:5000'],
            'video_url' => ['nullable', 'url', 'max:500'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'candidate_number.required' => 'Nomor urut kandidat wajib diisi.',
            'primary_name.required_without' => 'Pilih siswa kandidat ketua atau tuliskan namanya.',
            'secondary_student_id.different' => 'Calon Wakil Ketua harus berbeda dengan Calon Ketua.',
            'photo.image' => 'Berkas foto kandidat harus berupa gambar (JPG, PNG, atau WEBP).',
            'photo.max' => 'Ukuran foto kandidat maksimal 3 MB.',
        ];
    }
}
