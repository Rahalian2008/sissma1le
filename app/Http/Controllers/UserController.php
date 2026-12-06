<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Extracurricular;
use App\Models\Role;
use App\Models\Teacher;
use App\Models\User;
use App\Services\AuditTrailService;
use App\Services\UserRoleSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        app(UserRoleSyncService::class)->ensureCanonicalRolesExist();

        $query = User::with([
            'roles',
            'activeRole',
            'employee',
            'teacher.homeroomClass',
            'teacher.extracurriculars',
            'teacher.ledExtracurriculars',
        ]);

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('nip', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query->latest()->paginate(15);
        $roles = Role::orderBy('level')->get();
        $employees = Employee::orderBy('name')->get();
        $extracurriculars = Extracurricular::orderBy('name')->get();

        return view('users.index', compact('users', 'roles', 'employees', 'extracurriculars'));
    }

    public function store(Request $request): RedirectResponse
    {
        // Fallback for username from email if provided
        if (! $request->filled('username') && $request->filled('email')) {
            $request->merge(['username' => $request->input('email')]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:100', 'unique:users,username'],
            'nip' => ['nullable', 'string', 'max:30', 'unique:users,nip'],
            'email' => ['nullable', 'string', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['nullable', 'string'],
            'role_ids' => ['nullable', 'array'],
            'role_ids.*' => ['exists:roles,id'],
            'role_id' => ['nullable', 'exists:roles,id'],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['string'],
            'employee_id' => ['nullable', 'exists:employees,id'],
            'extracurricular_ids' => ['nullable', 'array'],
            'extracurricular_ids.*' => ['exists:extracurriculars,id'],
        ]);

        $roleSyncService = app(UserRoleSyncService::class);
        $roleSyncService->ensureCanonicalRolesExist();

        $roleIds = (array) $request->input('role_ids', []);
        $roleNamesInput = array_values(array_filter(array_map('strval', (array) $request->input('roles', []))));
        if (empty($roleIds) && $request->filled('role_id')) {
            $roleIds = [(int) $request->input('role_id')];
        }

        $selectedRoleNamesFromIds = ! empty($roleIds)
            ? Role::whereIn('id', $roleIds)->pluck('name')->all()
            : [];
        $roleNames = array_values(array_unique(array_merge($selectedRoleNamesFromIds, $roleNamesInput)));
        $primaryRole = $request->input('role') ?: ($roleNames[0] ?? 'guru');
        if ($primaryRole === 'pengawas_pembina') {
            $roleNames = ['pengawas_pembina'];
        } elseif (! in_array($primaryRole, $roleNames, true)) {
            array_unshift($roleNames, $primaryRole);
        }

        $nip = $validated['nip'] ?? null;
        $employee = null;
        if (! empty($validated['employee_id'])) {
            $employee = Employee::find($validated['employee_id']);
            if ($employee && ! empty($employee->nip) && empty($nip)) {
                $nip = $employee->nip;
            }
        }

        $email = $validated['email'] ?? null;
        if (empty($email)) {
            $base = Str::slug($validated['username'], '.') ?: 'user';
            $candidate = $base.'@sma1le.sch.id';
            if (User::where('email', $candidate)->exists()) {
                $candidate = $base.'.'.time().'@sma1le.sch.id';
            }
            $email = $candidate;
        }

        $user = User::create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'nip' => $nip,
            'email' => $email,
            'password' => Hash::make($validated['password']),
            'phone' => $validated['phone'] ?? null,
            'role' => $primaryRole,
            'roles' => array_values(array_unique($roleNames ?: [$primaryRole])),
            'is_active' => true,
        ]);

        if ($employee) {
            $employee->update(['user_id' => $user->id]);
        }

        $teacher = $user->teacher;
        if (! $teacher && $nip) {
            $teacher = Teacher::where('nip', $nip)->first();
            if ($teacher && ! $teacher->user_id) {
                $teacher->update(['user_id' => $user->id]);
            }
        }

        if ($teacher && $request->has('extracurricular_ids')) {
            $selectedEkstraIds = array_values(array_filter(array_map('intval', $validated['extracurricular_ids'] ?? [])));
            $teacher->extracurriculars()->sync($selectedEkstraIds);
        }

        $roleSyncService->syncUserRolesFromMasterData(
            $user->fresh(['teacher']),
            $roleNames,
            $primaryRole,
            $teacher !== null
        );

        AuditTrailService::log('create', 'user_management', "Membuat akun pengguna: {$user->name} (Akun: {$user->username})");

        return back()->with('success', 'Pengguna berhasil ditambahkan dengan akun login: '.$user->username);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        if (! $request->filled('username') && $request->filled('email')) {
            $request->merge(['username' => $request->input('email')]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:100', 'unique:users,username,'.$user->id],
            'nip' => ['nullable', 'string', 'max:30', 'unique:users,nip,'.$user->id],
            'email' => ['nullable', 'string', 'max:255', 'unique:users,email,'.$user->id],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['nullable', 'string'],
            'role_ids' => ['nullable', 'array'],
            'role_ids.*' => ['exists:roles,id'],
            'role_id' => ['nullable', 'exists:roles,id'],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['string'],
            'employee_id' => ['nullable', 'exists:employees,id'],
            'extracurricular_ids' => ['nullable', 'array'],
            'extracurricular_ids.*' => ['exists:extracurriculars,id'],
            'is_active' => ['nullable', 'boolean'],
            'password' => ['nullable', 'string', 'min:8'],
        ]);

        $roleSyncService = app(UserRoleSyncService::class);
        $roleSyncService->ensureCanonicalRolesExist();

        $roleIds = (array) $request->input('role_ids', []);
        $roleNamesInput = array_values(array_filter(array_map('strval', (array) $request->input('roles', []))));
        if (empty($roleIds) && $request->filled('role_id')) {
            $roleIds = [(int) $request->input('role_id')];
        }

        $hasExplicitRolesInput = $request->hasAny(['role_ids', 'role_id', 'roles', 'sync_roles']);
        if ($hasExplicitRolesInput) {
            $selectedRoleNamesFromIds = ! empty($roleIds)
                ? Role::whereIn('id', $roleIds)->pluck('name')->all()
                : [];
            $roleNames = array_values(array_unique(array_merge($selectedRoleNamesFromIds, $roleNamesInput)));
        } else {
            $roleNames = $user->all_roles;
        }

        $primaryRole = $request->input('role') ?: ($roleNames[0] ?? ($user->role ?? 'guru'));
        if ($primaryRole === 'pengawas_pembina') {
            $roleNames = ['pengawas_pembina'];
        } elseif (! in_array($primaryRole, $roleNames, true)) {
            array_unshift($roleNames, $primaryRole);
        }

        $nip = $validated['nip'] ?? $user->nip;
        $employee = null;
        if (! empty($validated['employee_id'])) {
            $employee = Employee::find($validated['employee_id']);
            if ($employee && ! empty($employee->nip) && empty($nip)) {
                $nip = $employee->nip;
            }
        }

        $email = $validated['email'] ?? $user->email;
        if (empty($email)) {
            $base = Str::slug($validated['username'], '.') ?: 'user';
            $candidate = $base.'@sma1le.sch.id';
            if (User::where('email', $candidate)->where('id', '!=', $user->id)->exists()) {
                $candidate = $base.'.'.$user->id.'@sma1le.sch.id';
            }
            $email = $candidate;
        }

        $updateData = [
            'name' => $validated['name'],
            'username' => $validated['username'],
            'nip' => $nip,
            'email' => $email,
            'phone' => $validated['phone'] ?? null,
            'role' => $primaryRole,
            'roles' => array_values(array_unique($roleNames ?: [$primaryRole])),
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $user->is_active,
        ];

        if (! empty($validated['password'])) {
            $updateData['password'] = Hash::make($validated['password']);
        }

        $user->update($updateData);

        if ($employee) {
            $employee->update(['user_id' => $user->id]);
        }

        $teacher = $user->teacher;
        if (! $teacher && $nip) {
            $teacher = Teacher::where('nip', $nip)->first();
            if ($teacher && ! $teacher->user_id) {
                $teacher->update(['user_id' => $user->id]);
            }
        }

        if ($teacher && ($request->has('extracurricular_ids') || $request->boolean('sync_extracurriculars'))) {
            $selectedEkstraIds = array_values(array_filter(array_map('intval', $validated['extracurricular_ids'] ?? [])));
            $teacher->extracurriculars()->sync($selectedEkstraIds);

            Extracurricular::where('teacher_id', $teacher->id)
                ->when(! empty($selectedEkstraIds), fn ($q) => $q->whereNotIn('id', $selectedEkstraIds))
                ->get()
                ->each(function (Extracurricular $extra): void {
                    $fallbackTeacherId = $extra->teachers()->value('teachers.id');
                    $extra->update(['teacher_id' => $fallbackTeacherId]);
                });
        }

        $roleSyncService->syncUserRolesFromMasterData(
            $user->fresh(['teacher']),
            $roleNames,
            $primaryRole,
            $teacher !== null
        );

        AuditTrailService::log('update', 'user_management', "Memperbarui akun pengguna: {$user->name} ({$user->username})");

        return back()->with('success', 'Pengguna dan penugasan peran berhasil diperbarui.');
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $userName = $user->name;
        $user->delete();

        AuditTrailService::log('delete', 'user_management', "Menghapus akun pengguna: {$userName}");

        return back()->with('success', 'Pengguna berhasil dihapus.');
    }
}
