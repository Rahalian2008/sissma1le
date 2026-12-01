<?php

namespace App\Http\Requests;

use App\Models\Election;
use App\Services\ElectionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreElectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user) {
            return false;
        }

        return app(ElectionService::class)->canUserManageElection($user);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::in([
                Election::CATEGORY_OSIS,
                Election::CATEGORY_MPK,
                Election::CATEGORY_EXTRACURRICULAR,
            ])],
            'extracurricular_id' => [
                'nullable',
                'integer',
                'exists:extracurriculars,id',
                Rule::requiredIf(fn () => $this->input('category') === Election::CATEGORY_EXTRACURRICULAR),
            ],
            'period_label' => ['required', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:2000'],
            'voter_scope' => ['required', Rule::in([
                Election::SCOPE_ALL_STUDENTS,
                Election::SCOPE_EXTRACURRICULAR_MEMBERS,
                Election::SCOPE_GRADE_X,
                Election::SCOPE_GRADE_XI,
                Election::SCOPE_GRADE_XII,
            ])],
            'include_ptk' => ['nullable', 'boolean'],
            'status' => ['nullable', Rule::in([
                Election::STATUS_DRAFT,
                Election::STATUS_ACTIVE,
                Election::STATUS_PAUSED,
                Election::STATUS_CLOSED,
            ])],
            'allow_public_quick_count' => ['nullable', 'boolean'],
            'enable_booth_mode' => ['nullable', 'boolean'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Judul pemilihan wajib diisi.',
            'extracurricular_id.required' => 'Pilih ekstrakurikuler yang mengadakan pemilihan ketua.',
            'ends_at.after_or_equal' => 'Waktu berakhir pemilihan harus sama atau setelah waktu mulai.',
        ];
    }
}
