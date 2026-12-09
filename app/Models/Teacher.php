<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class Teacher extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'nip',
        'nuptk',
        'nik',
        'name',
        'title_prefix',
        'title_suffix',
        'gender',
        'birth_place',
        'birth_date',
        'phone',
        'address',
        'title',
        'position',
        'employment_type',
        'employment_status',
        'rank_group',
        'rank_tmt',
        'position_tmt',
        'years_of_service_years',
        'years_of_service_months',
        'education_level',
        'education_institution',
        'education_major',
        'education_grad_year',
        'teaching_subject',
        'additional_tasks',
        'is_active',
        'signature_path',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'birth_date' => 'date',
            'rank_tmt' => 'date',
            'position_tmt' => 'date',
            'years_of_service_years' => 'integer',
            'years_of_service_months' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function courseClasses(): HasMany
    {
        return $this->hasMany(CourseClass::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeTeachers($query)
    {
        return $query->where(function ($q) {
            $q->where('employment_type', 'Guru')
                ->orWhereNull('employment_type');
        });
    }

    public function scopeStaff($query)
    {
        return $query->where('employment_type', 'Tenaga Kependidikan');
    }

    public function getFormattedNameAttribute(): string
    {
        $prefix = $this->title_prefix ? trim($this->title_prefix).' ' : '';
        $suffix = $this->title_suffix ? ', '.trim($this->title_suffix) : '';
        $clean = trim($this->name);

        return $prefix.$clean.$suffix;
    }

    public function homeroomClass(): HasOne
    {
        return $this->hasOne(SchoolClass::class, 'homeroom_teacher_id');
    }

    public function extracurriculars(): BelongsToMany
    {
        return $this->belongsToMany(Extracurricular::class, 'extracurricular_teacher', 'teacher_id', 'extracurricular_id');
    }

    public function ledExtracurriculars(): HasMany
    {
        return $this->hasMany(Extracurricular::class, 'teacher_id');
    }

    /**
     * Get all extracurriculars where teacher is primary leader or co-pembina.
     */
    public function getAllExtracurricularsAttribute(): Collection
    {
        $led = $this->ledExtracurriculars ?? collect();
        $assigned = $this->extracurriculars ?? collect();

        return $led->merge($assigned)->unique('id')->values();
    }

    /**
     * @return array{name: string, nip: string, user: ?User}
     */
    public static function getHeadmaster(): array
    {
        $settingName = SchoolSetting::where('key', 'headmaster_name')->value('value');
        $settingNip = SchoolSetting::where('key', 'headmaster_nip')->value('value');

        $user = User::where('role', 'kepala_sekolah')
            ->orWhereJsonContains('roles', 'kepala_sekolah')
            ->first();

        $teacher = $user?->teacher;
        if (! $teacher && ! $user) {
            $teacher = self::where('is_active', true)
                ->where(function ($q) {
                    $q->where('title', 'like', '%Kepala%Sekolah%')
                        ->orWhere('position', 'like', '%Kepala%Sekolah%')
                        ->orWhere('additional_tasks', 'like', '%Kepala%Sekolah%');
                })->first();
            $user = $teacher?->user;
        }

        return [
            'name' => $settingName ?: ($teacher?->formatted_name ?: ($teacher?->name ?? ($user?->name ?? 'Pian Sopian, S.Pd., M.M.Pd'))),
            'nip' => $settingNip ?: ($teacher?->nip ?: ($user?->nip ?? ($user?->username ?? '198009132008011005'))),
            'user' => $user,
        ];
    }

    /**
     * Ambil data Wakasek Bidang Kesiswaan langsung dari Master Data Guru & TU (beserta relasi akun bila ada).
     *
     * @return array{name: string, nip: string, position: string, user: ?User, teacher: ?self}
     */
    public static function getWakasekKesiswaan(): array
    {
        $teacher = self::with('user')
            ->where('is_active', true)
            ->where(function ($q) {
                $q->where(function ($sub) {
                    $sub->where('position', 'like', '%Wakasek%Kesiswaan%')
                        ->orWhere('position', 'like', '%Wakil Kepala%Kesiswaan%');
                })
                    ->orWhere(function ($sub) {
                        $sub->where('title', 'like', '%Wakasek%Kesiswaan%')
                            ->orWhere('title', 'like', '%Wakil Kepala%Kesiswaan%');
                    })
                    ->orWhere(function ($sub) {
                        $sub->where('additional_tasks', 'like', '%Wakasek%Kesiswaan%')
                            ->orWhere('additional_tasks', 'like', '%Wakil Kepala%Kesiswaan%');
                    });
            })
            ->orderByRaw("CASE WHEN position LIKE '%Wakil Kepala%Kesiswaan%' OR position LIKE '%Wakasek%Kesiswaan%' THEN 0 ELSE 1 END")
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->first();

        $user = $teacher?->user;
        if (! $user) {
            $user = User::where('role', 'wakasek_kesiswaan')
                ->orWhereJsonContains('roles', 'wakasek_kesiswaan')
                ->orWhere('role', 'kesiswaan')
                ->orWhereJsonContains('roles', 'kesiswaan')
                ->first();

            if (! $teacher && $user) {
                $teacher = $user->teacher ?: ($user->nip ? self::where('nip', trim((string) $user->nip))->first() : null);
            }
        }

        $name = $teacher?->formatted_name ?: ($teacher?->name ?: ($user?->name ?? 'Winda Dwi Atyani, S.Pd., M.Pd.'));
        $nip = $teacher?->nip ?: ($user?->nip ?: ($user?->username ?? '197911162008012007'));
        $position = $teacher?->position ?: ($teacher?->title ?: 'Wakasek Bidang Kesiswaan');

        return [
            'name' => $name,
            'nip' => $nip,
            'position' => $position,
            'user' => $user,
            'teacher' => $teacher,
        ];
    }

    /**
     * @return array{name: string, nip: string, user: ?User}
     */
    public static function getWakasekKurikulum(): array
    {
        $user = User::where('role', 'wakasek_kurikulum')
            ->orWhereJsonContains('roles', 'wakasek_kurikulum')
            ->first();

        return [
            'name' => $user?->name ?? 'Anne Listiyani, S.Si., M.Pd.',
            'nip' => $user?->nip ?? ($user?->username ?? ($user?->teacher?->nip ?? '198004172010012014')),
            'user' => $user,
        ];
    }

    /**
     * @return array{name: string, nip: string, user: ?User}
     */
    public static function getWakasekHumas(): array
    {
        $user = User::where('role', 'wakasek_humas')
            ->orWhereJsonContains('roles', 'wakasek_humas')
            ->first();

        return [
            'name' => $user?->name ?? 'Wakasek Humas SMAN 1 Lengkong',
            'nip' => $user?->nip ?? ($user?->username ?? ($user?->teacher?->nip ?? '-')),
            'user' => $user,
        ];
    }

    /**
     * @return array{name: string, nip: string, user: ?User}
     */
    public static function getWakasekSarpras(): array
    {
        $user = User::where('role', 'wakasek_sarpras')
            ->orWhereJsonContains('roles', 'wakasek_sarpras')
            ->first();

        return [
            'name' => $user?->name ?? 'Undang Mulyana, S.Pd.I., M.Pd.',
            'nip' => $user?->nip ?? ($user?->username ?? ($user?->teacher?->nip ?? '196806122000101001')),
            'user' => $user,
        ];
    }

    /**
     * Dapatkan daftar seluruh Koordinator BK dan Guru BK resmi dari Master Data Guru & PTK
     *
     * @return Collection<int, array{teacher_id: int, user_id: ?int, name: string, nip: string, is_coordinator: bool, role_label: string, user: ?User}>
     */
    public static function getBkCounselors(): Collection
    {
        $teachers = self::with('user')->where('is_active', true)->get();

        $counselors = collect();

        foreach ($teachers as $teacher) {
            $user = $teacher->user;
            $roles = $user?->roles ?? [];
            if (! is_array($roles)) {
                $roles = [];
            }

            $isCoordinator = in_array('koordinator_bk', $roles, true) || ($user && $user->role === 'koordinator_bk');
            $isBk = $isCoordinator
                || in_array('guru_bk', $roles, true)
                || in_array('bk', $roles, true)
                || ($user && in_array($user->role, ['guru_bk', 'bk'], true))
                || stripos((string) $teacher->teaching_subject, 'bk') !== false
                || stripos((string) $teacher->teaching_subject, 'bimbingan') !== false
                || stripos((string) $teacher->title, 'bk') !== false
                || stripos((string) $teacher->position, 'bk') !== false;

            if ($isBk) {
                $counselors->push([
                    'teacher_id' => $teacher->id,
                    'user_id' => $teacher->user_id,
                    'name' => $teacher->formatted_name ?: $teacher->name,
                    'nip' => $teacher->nip ?: '-',
                    'is_coordinator' => $isCoordinator,
                    'role_label' => $isCoordinator ? 'Koordinator BK' : 'Guru BK / Konselor',
                    'user' => $user,
                ]);
            }
        }

        return $counselors->sortByDesc('is_coordinator')->values();
    }

    /**
     * @return array{name: string, nip: string, user: ?User, teacher: ?self}
     */
    public static function getBkCoordinator(): array
    {
        $settingName = SchoolSetting::where('key', 'bk_coordinator_name')->value('value');
        $settingNip = SchoolSetting::where('key', 'bk_coordinator_nip')->value('value');

        $user = User::where('role', 'koordinator_bk')
            ->orWhereJsonContains('roles', 'koordinator_bk')
            ->first();

        $teacher = $user?->teacher;
        if (! $teacher && ! $user) {
            $teacher = self::where('is_active', true)
                ->where(function ($q) {
                    $q->where('title', 'like', '%Koordinator%BK%')
                        ->orWhere('position', 'like', '%Koordinator%BK%')
                        ->orWhere('additional_tasks', 'like', '%Koordinator%BK%');
                })->first();
            $user = $teacher?->user;
        }

        $name = $settingName ?: ($teacher?->formatted_name ?: ($teacher?->name ?? ($user?->name ?? 'Ida Marttin Maolidah SE, SP.,M.Pd.')));
        $nip = $settingNip ?: ($teacher?->nip ?: ($user?->nip ?? ($user?->username ?? '197803102008012006')));

        return [
            'name' => $name,
            'nip' => $nip ?: '-',
            'user' => $user,
            'teacher' => $teacher,
        ];
    }

    /**
     * @return array{name: string, nip: string, user: ?User, teacher: ?self}
     */
    public static function getReligionCoordinator(): array
    {
        $user = User::where('role', 'koordinator_keagamaan')
            ->orWhereJsonContains('roles', 'koordinator_keagamaan')
            ->first();

        return [
            'name' => $user?->name ?? 'Koordinator Keagamaan SMAN 1 Lengkong',
            'nip' => $user?->nip ?? ($user?->username ?? ($user?->teacher?->nip ?? '-')),
            'user' => $user,
            'teacher' => $user?->teacher,
        ];
    }

    /**
     * Dapatkan identitas Pengelola Sarana & Prasarana resmi dari Master Data Tenaga Guru & TU (TA Sarpras)
     *
     * @return array{name: string, nip: string, user: ?User, teacher: ?self}
     */
    public static function getSarprasManager(): array
    {
        $settingName = SchoolSetting::where('key', 'sarpras_manager_name')->value('value');
        $settingNip = SchoolSetting::where('key', 'sarpras_manager_nip')->value('value');

        // Cari user yang memiliki role ta_sarpras secara spesifik (Master Data Tenaga Guru & TU - TA Sarpras)
        $user = User::whereJsonContains('roles', 'ta_sarpras')
            ->orWhere('role', 'ta_sarpras')
            ->first();

        $teacher = $user?->teacher;
        if (! $teacher && ! $user) {
            $teacher = self::where('is_active', true)
                ->where(function ($q) {
                    $q->where('additional_tasks', 'like', '%TA%Sarpras%')
                        ->orWhere('position', 'like', '%TA%Sarpras%')
                        ->orWhere('title', 'like', '%TA%Sarpras%')
                        ->orWhere('additional_tasks', 'like', '%Tenaga Administrasi Sarpras%')
                        ->orWhere('position', 'like', '%Tenaga Administrasi Sarpras%');
                })->first();
            $user = $teacher?->user;
        }

        $name = $settingName ?: ($teacher?->formatted_name ?: ($teacher?->name ?? ($user?->name ?? 'Rayi Nopian Rosadi')));
        $nip = $settingNip ?: ($teacher?->nip ?: ($user?->nip ?? ($user?->username ?? '199511252025211112')));

        return [
            'name' => $name,
            'nip' => $nip ?: '-',
            'user' => $user,
            'teacher' => $teacher,
        ];
    }

    /**
     * Dapatkan identitas Bendahara resmi dari Master Data Tenaga Guru & TU (Posisi/Tugas: Bendahara)
     *
     * @return array{name: string, nip: string, user: ?User, teacher: ?self}
     */
    public static function getTreasurer(): array
    {
        $settingName = SchoolSetting::where('key', 'treasurer_name')->value('value');
        $settingNip = SchoolSetting::where('key', 'treasurer_nip')->value('value');

        // Cari user yang memiliki role bendahara / bendahara_bosp
        $user = User::whereJsonContains('roles', 'bendahara')
            ->orWhere('role', 'bendahara')
            ->orWhereJsonContains('roles', 'bendahara_bosp')
            ->orWhere('role', 'bendahara_bosp')
            ->first();

        $teacher = $user?->teacher;
        if (! $teacher && ! $user) {
            $teacher = self::where('is_active', true)
                ->where(function ($q) {
                    $q->where('additional_tasks', 'like', '%bendahara%')
                        ->orWhere('position', 'like', '%bendahara%')
                        ->orWhere('title', 'like', '%bendahara%');
                })->first();
            $user = $teacher?->user;
        }

        $name = $settingName ?: ($teacher?->formatted_name ?: ($teacher?->name ?? ($user?->name ?? 'Rian Hadiansyah, S.Pd.')));
        $nip = $settingNip ?: ($teacher?->nip ?: ($user?->nip ?? ($user?->username ?? '199501172025211109')));

        return [
            'name' => $name,
            'nip' => $nip ?: '-',
            'user' => $user,
            'teacher' => $teacher,
        ];
    }

    /**
     * Dapatkan identitas Kepala Tata Usaha resmi dari Master Data (mencari jabatan Kepala Urusan terlebih dahulu).
     *
     * @return array{name: string, nip: string, position: string, user: ?User, teacher: ?self, employee: ?Employee}
     */
    public static function getKepalaTataUsaha(): array
    {
        $teacher = null;
        $employee = null;
        $user = null;

        $teacherColsReady = Schema::hasTable('teachers');
        $employeeColsReady = Schema::hasTable('employees');

        if ($teacherColsReady) {
            $findTeacherByTerms = static function (array $terms, bool $activeOnly = true): ?self {
                return self::with('user')
                    ->when($activeOnly, fn ($q) => $q->where('is_active', true))
                    ->where(function ($q) use ($terms) {
                        foreach ($terms as $term) {
                            $like = '%'.strtolower($term).'%';
                            $q->orWhereRaw("LOWER(COALESCE(position, '')) LIKE ?", [$like])
                                ->orWhereRaw("LOWER(COALESCE(title, '')) LIKE ?", [$like])
                                ->orWhereRaw("LOWER(COALESCE(additional_tasks, '')) LIKE ?", [$like]);
                        }
                    })
                    ->orderByRaw("CASE WHEN LOWER(COALESCE(position, '')) LIKE ? THEN 0 ELSE 1 END", ['%kepala urusan%'])
                    ->orderBy('id')
                    ->first();
            };

            $teacher = $findTeacherByTerms(['kepala urusan'], true)
                ?? $findTeacherByTerms(['kepala tata usaha', 'kaur tu', 'kepala administrasi', 'kasubbag tu'], true)
                ?? $findTeacherByTerms(['kepala urusan'], false)
                ?? $findTeacherByTerms(['kepala tata usaha', 'kaur tu', 'kepala administrasi', 'kasubbag tu'], false);
        }

        if ($employeeColsReady) {
            $findEmployeeByTerms = static function (array $terms, bool $activeOnly = true): ?Employee {
                return Employee::with('user')
                    ->when($activeOnly, fn ($q) => $q->where('is_active', true))
                    ->where(function ($q) use ($terms) {
                        foreach ($terms as $term) {
                            $like = '%'.strtolower($term).'%';
                            $q->orWhereRaw("LOWER(COALESCE(position, '')) LIKE ?", [$like])
                                ->orWhereRaw("LOWER(COALESCE(additional_tasks, '')) LIKE ?", [$like]);
                        }
                    })
                    ->orderByRaw("CASE WHEN LOWER(COALESCE(position, '')) LIKE ? THEN 0 ELSE 1 END", ['%kepala urusan%'])
                    ->orderBy('id')
                    ->first();
            };

            $employee = $findEmployeeByTerms(['kepala urusan'], true)
                ?? $findEmployeeByTerms(['kepala tata usaha', 'kaur tu', 'kepala administrasi', 'kasubbag tu'], true)
                ?? $findEmployeeByTerms(['kepala urusan'], false)
                ?? $findEmployeeByTerms(['kepala tata usaha', 'kaur tu', 'kepala administrasi', 'kasubbag tu'], false);
        }

        $user = User::query()
            ->where(function ($q) {
                $q->where('role', 'kepala_administrasi')
                    ->orWhereJsonContains('roles', 'kepala_administrasi');
            })
            ->orderByDesc('is_active')
            ->orderBy('id')
            ->first();

        // Jika Master Data Pegawai (Employee) dan Guru (Teacher) sama-sama ditemukan tetapi merujuk orang berbeda,
        // prioritaskan entri dengan jabatan utama mengandung "Kepala Urusan", lalu yang terbaru diperbarui.
        $preferEmployee = false;
        if ($employee && ! $teacher) {
            $preferEmployee = true;
        } elseif ($employee && $teacher && ($employee->user_id !== $teacher->user_id || empty($employee->user_id))) {
            $empIsPrimaryKaur = str_contains(strtolower((string) $employee->position), 'kepala urusan');
            $tchIsPrimaryKaur = str_contains(strtolower((string) $teacher->position), 'kepala urusan');
            if ($empIsPrimaryKaur && ! $tchIsPrimaryKaur) {
                $preferEmployee = true;
            } elseif ($empIsPrimaryKaur === $tchIsPrimaryKaur && $employee->updated_at && $teacher->updated_at && $employee->updated_at->gt($teacher->updated_at)) {
                $preferEmployee = true;
            }
        }

        $resolvedName = null;
        $resolvedNip = null;
        $resolvedPosition = 'Kepala Urusan Tata Usaha';
        $resolvedUser = $user;

        if ($preferEmployee && $employee) {
            $resolvedUser = $employee->user ?? $user;
            $rawName = trim((string) ($employee->user?->name ?? ''));
            if ($rawName !== '' && strcasecmp($rawName, (string) $employee->name) === 0) {
                $resolvedName = $rawName;
            } else {
                $resolvedName = $employee->formatted_name ?: $employee->name;
            }
            $resolvedNip = $employee->nip ?: $employee->nuptk ?: $employee->user?->nip;
            $resolvedPosition = trim((string) ($employee->position ?: $resolvedPosition));
        } elseif ($teacher) {
            $resolvedUser = $teacher->user ?? $user;
            $name = trim((string) $teacher->name);
            if (! empty($teacher->title_prefix) && ! str_starts_with(mb_strtolower($name), mb_strtolower(trim((string) $teacher->title_prefix)))) {
                $name = trim((string) $teacher->title_prefix).' '.$name;
            }
            if (! empty($teacher->title_suffix) && ! str_contains(mb_strtolower($name), mb_strtolower(trim((string) $teacher->title_suffix)))) {
                $name .= ', '.trim((string) $teacher->title_suffix);
            }
            $resolvedName = $name;
            $resolvedNip = $teacher->nip ?: $teacher->nuptk ?: $employee?->nip ?: $teacher->user?->nip;
            $resolvedPosition = trim((string) ($teacher->position ?: $resolvedPosition));
        } elseif ($user) {
            $resolvedName = $user->name;
            $resolvedNip = $user->nip;
        }

        if (empty($resolvedName)) {
            $school = SchoolIdentity::current();
            $candidate = trim((string) ($school?->tu_head_name ?? $school?->operator_name ?? ''));
            if ($candidate !== '' && stripos($candidate, 'operator') === false) {
                $resolvedName = $candidate;
                $resolvedNip = trim((string) ($school?->tu_head_nip ?? ''));
            }
        }

        return [
            'name' => $resolvedName ?: 'Kepala Urusan Tata Usaha',
            'nip' => ($resolvedNip && trim((string) $resolvedNip) !== '') ? trim((string) $resolvedNip) : '-',
            'position' => $resolvedPosition,
            'user' => $resolvedUser,
            'teacher' => $teacher,
            'employee' => $employee,
        ];
    }
}
