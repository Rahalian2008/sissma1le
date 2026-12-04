<?php

use App\Models\CourseClass;
use App\Models\LmsAssignment;
use App\Models\LmsMaterial;
use App\Models\LmsQuiz;
use App\Models\User;

beforeEach(function () {
    $this->artisan('db:seed', ['--class' => 'SchoolMasterSeeder']);
    $this->artisan('db:seed', ['--class' => 'LmsSeeder']);
});

test('AI generator endpoints for LMS material, assignment, and CBT quiz are disabled with 403', function () {
    $courseClass = CourseClass::first();
    $teacher = User::where('role', 'guru')->first();

    $matCount = LmsMaterial::count();
    $asgCount = LmsAssignment::count();
    $quizCount = LmsQuiz::count();

    $this->actingAs($teacher)->post(route('lms.materials.ai_generate', $courseClass->id), [
        'materi' => 'Struktur dan Fungsi Sel',
    ])->assertStatus(403);

    $this->actingAs($teacher)->post(route('lms.assignments.ai_generate', $courseClass->id), [
        'materi' => 'Neraca Pembayaran',
        'task_type' => 'tugas_autentik',
    ])->assertStatus(403);

    $this->actingAs($teacher)->post(route('lms.quizzes.ai_generate', $courseClass->id), [
        'materi' => 'Dinamika Rotasi',
        'quiz_type' => 'formatif',
        'duration_minutes' => 60,
    ])->assertStatus(403);

    expect(LmsMaterial::count())->toBe($matCount)
        ->and(LmsAssignment::count())->toBe($asgCount)
        ->and(LmsQuiz::count())->toBe($quizCount);

    $coursePage = $this->actingAs($teacher)->get(route('lms.course', $courseClass->id));
    $coursePage->assertStatus(200)
        ->assertDontSee('Generate Modul Interaktif AI')
        ->assertDontSee('Generate Tugas & PR AI')
        ->assertDontSee('Generate Paket CBT AI');
});
