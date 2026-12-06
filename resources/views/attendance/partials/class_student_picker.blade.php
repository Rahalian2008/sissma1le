@php
    $mode = ($mode ?? 'single') === 'multiple' ? 'multiple' : 'single';
    $fieldName = $fieldName ?? ($mode === 'multiple' ? 'student_ids' : 'student_id');
    $accent = ($accent ?? 'amber') === 'teal' ? 'teal' : 'amber';
    $selectedStudentIds = collect($selectedStudentIds ?? [])
        ->filter(fn ($id) => $id !== null && $id !== '')
        ->map(fn ($id) => (string) $id)
        ->values()
        ->all();

    $initialClassId = isset($initialClassId) && $initialClassId !== '' && $initialClassId !== null
        ? (string) $initialClassId
        : '';

    $studentsCollection = collect($allStudents ?? []);
    $classesCollection = collect($classes ?? []);

    $catalogStudents = $studentsCollection->map(function ($st): array {
        return [
            'id' => (string) $st->id,
            'name' => (string) $st->name,
            'nis' => (string) ($st->nis ?: '-'),
            'nisn' => (string) ($st->nisn ?: ''),
            'gender' => (string) ($st->gender ?: 'L'),
            'class_id' => $st->class_id ? (string) $st->class_id : '__none__',
            'class_name' => (string) ($st->schoolClass?->name ?? 'Tanpa Kelas'),
        ];
    })->values()->all();

    $classCounts = [];
    foreach ($catalogStudents as $item) {
        $cid = $item['class_id'];
        $classCounts[$cid] = ($classCounts[$cid] ?? 0) + 1;
    }

    $catalogClasses = $classesCollection->map(function ($c) use ($classCounts): array {
        $cid = (string) $c->id;

        return [
            'id' => $cid,
            'name' => (string) $c->name,
            'grade' => (string) ($c->grade ?? ''),
            'student_count' => $classCounts[$cid] ?? 0,
        ];
    })->values()->all();

    if (($classCounts['__none__'] ?? 0) > 0) {
        $catalogClasses[] = [
            'id' => '__none__',
            'name' => 'Tanpa Kelas',
            'grade' => '-',
            'student_count' => $classCounts['__none__'],
        ];
    }

    if ($initialClassId === '' && count($selectedStudentIds) > 0) {
        $firstSelected = collect($catalogStudents)->firstWhere('id', $selectedStudentIds[0]);
        if ($firstSelected) {
            $initialClassId = $firstSelected['class_id'];
        }
    }

    $pickerConfig = [
        'pickerId' => $pickerId,
        'mode' => $mode,
        'fieldName' => $fieldName,
        'accent' => $accent,
        'initialClassId' => $initialClassId,
        'initialStudentIds' => $selectedStudentIds,
    ];

    $accentClasses = $accent === 'teal'
        ? [
            'badge' => 'bg-teal-100 dark:bg-teal-950/70 text-teal-800 dark:text-teal-200 border-teal-200 dark:border-teal-800',
            'step' => 'bg-teal-600 text-white',
            'ring' => 'focus:ring-teal-500 focus:border-teal-500',
            'selectedCard' => 'bg-teal-50/90 dark:bg-teal-950/40 border-teal-200 dark:border-teal-800',
            'selectedText' => 'text-teal-800 dark:text-teal-200',
            'actionBtn' => 'text-teal-700 dark:text-teal-300 bg-teal-100/80 hover:bg-teal-200/80 dark:bg-teal-900/60 dark:hover:bg-teal-800/80',
            'itemHover' => 'hover:border-teal-400 hover:bg-teal-50/70 dark:hover:border-teal-600 dark:hover:bg-teal-950/40',
            'chip' => 'bg-teal-100 dark:bg-teal-950/70 text-teal-800 dark:text-teal-200 border-teal-300 dark:border-teal-700',
            'checkbox' => 'text-teal-600 focus:ring-teal-500',
        ]
        : [
            'badge' => 'bg-amber-100 dark:bg-amber-950/70 text-amber-800 dark:text-amber-200 border-amber-200 dark:border-amber-800',
            'step' => 'bg-amber-500 text-white',
            'ring' => 'focus:ring-amber-500 focus:border-amber-500',
            'selectedCard' => 'bg-amber-50/90 dark:bg-amber-950/40 border-amber-200 dark:border-amber-800',
            'selectedText' => 'text-amber-800 dark:text-amber-200',
            'actionBtn' => 'text-amber-800 dark:text-amber-200 bg-amber-100/80 hover:bg-amber-200/80 dark:bg-amber-900/60 dark:hover:bg-amber-800/80',
            'itemHover' => 'hover:border-amber-400 hover:bg-amber-50/70 dark:hover:border-amber-600 dark:hover:bg-amber-950/40',
            'chip' => 'bg-amber-100 dark:bg-amber-950/70 text-amber-800 dark:text-amber-200 border-amber-300 dark:border-amber-700',
            'checkbox' => 'text-amber-600 focus:ring-amber-500',
        ];
@endphp

<div id="{{ $pickerId }}"
     data-class-student-picker="true"
     data-config='@json($pickerConfig)'
     class="space-y-3 rounded-2xl border border-slate-200 dark:border-slate-700/80 bg-slate-50/60 dark:bg-slate-800/40 p-3.5 sm:p-4">

    <!-- Header Label & Counter -->
    <div class="flex flex-wrap items-center justify-between gap-2">
        <label class="block text-xs font-bold text-slate-800 dark:text-slate-100">
            {{ $label ?? 'Pilih Siswa yang Diberikan Izin' }}
            <span class="text-rose-500">*</span>
            @if($mode === 'multiple')
                <span class="text-[11px] font-semibold text-rose-500">(Bisa > 1 Siswa)</span>
            @endif
        </label>
        @if($mode === 'multiple')
            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $accentClasses['badge'] }}">
                <span data-picker-counter>{{ count($selectedStudentIds) }}</span> Siswa Dipilih
            </span>
        @endif
    </div>

    <!-- Validation Error Notice -->
    <div data-picker-error class="hidden p-2.5 rounded-xl bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 text-xs font-semibold">
        <div class="flex items-center gap-2">
            <span>⚠️</span>
            <span data-picker-error-text>Silakan cari & pilih kelas terlebih dahulu, lalu pilih siswa.</span>
        </div>
    </div>

    <!-- Persistent Hidden Form Inputs -->
    <div data-picker-hidden-inputs>
        @if($mode === 'single')
            <input type="hidden" name="{{ $fieldName }}" value="{{ $selectedStudentIds[0] ?? '' }}">
        @else
            @foreach($selectedStudentIds as $sid)
                <input type="hidden" name="{{ $fieldName }}[]" value="{{ $sid }}">
            @endforeach
        @endif
    </div>

    <!-- LANGKAH 1: PENCARIAN & PILIH KELAS -->
    <div class="space-y-2">
        <div class="flex items-center justify-between gap-2">
            <span class="inline-flex items-center gap-1.5 text-[11px] font-extrabold text-slate-700 dark:text-slate-200">
                <span class="w-4 h-4 rounded-full text-[10px] font-black inline-flex items-center justify-center {{ $accentClasses['step'] }}">1</span>
                <span>Pencarian &amp; Pilih Kelas Terlebih Dahulu</span>
            </span>
            <span class="text-[10px] font-medium text-slate-500 dark:text-slate-400">
                {{ count($catalogClasses) }} kelas
            </span>
        </div>

        <!-- Bar Kelas Terpilih -->
        <div data-picker-class-selected class="hidden p-2.5 sm:p-3 rounded-xl border {{ $accentClasses['selectedCard'] }}">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2.5 min-w-0">
                    <span class="text-base shrink-0">🏫</span>
                    <div class="min-w-0">
                        <p class="text-[10px] font-bold uppercase tracking-wider {{ $accentClasses['selectedText'] }}">Kelas Dipilih</p>
                        <p class="text-xs font-extrabold text-slate-900 dark:text-white truncate">
                            <span data-picker-selected-class-name>-</span>
                            <span class="font-medium text-slate-500 dark:text-slate-400" data-picker-selected-class-count></span>
                        </p>
                    </div>
                </div>
                <button type="button" data-picker-change-class
                    class="px-2.5 py-1 rounded-lg text-[11px] font-bold transition cursor-pointer shrink-0 {{ $accentClasses['actionBtn'] }}">
                    Ganti Kelas ✕
                </button>
            </div>
        </div>

        <!-- Kotak Pencarian & Daftar Kelas -->
        <div data-picker-class-panel class="space-y-2">
            <div class="relative">
                <input type="text"
                       data-picker-class-search
                       autocomplete="off"
                       placeholder="Ketik untuk mencari kelas (contoh: X-1, XI, XII Merdeka)..."
                       class="w-full pl-9 pr-8 py-2 text-xs rounded-xl bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 focus:outline-none focus:ring-2 {{ $accentClasses['ring'] }} transition">
                <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <button type="button" data-picker-class-clear class="hidden absolute right-2.5 top-1.5 px-1 text-xs font-bold text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 cursor-pointer">✕</button>
            </div>

            <div data-picker-class-list class="max-h-44 overflow-y-auto grid grid-cols-1 sm:grid-cols-2 gap-1.5 p-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 scrollbar-thin"></div>
            <p data-picker-class-empty class="hidden py-3 text-center text-xs text-slate-400 dark:text-slate-500 bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-700">
                Kelas tidak ditemukan. Coba kata kunci lain.
            </p>
        </div>
    </div>

    <!-- Chips Siswa Terpilih (Mode Multiple) -->
    @if($mode === 'multiple')
        <div data-picker-chips-wrapper class="hidden space-y-1.5 pt-1">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Siswa yang Akan Diberi Izin:</p>
            <div data-picker-chips class="flex flex-wrap gap-1.5 max-h-24 overflow-y-auto"></div>
        </div>
    @endif

    <!-- LANGKAH 2: DAFTAR SISWA SESUAI KELAS -->
    <div class="space-y-2 pt-1 border-t border-slate-200/80 dark:border-slate-700/80">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <span class="inline-flex items-center gap-1.5 text-[11px] font-extrabold text-slate-700 dark:text-slate-200">
                <span class="w-4 h-4 rounded-full text-[10px] font-black inline-flex items-center justify-center {{ $accentClasses['step'] }}">2</span>
                <span data-picker-step2-title>Pilih Siswa Sesuai Kelas</span>
            </span>
            @if($mode === 'multiple')
                <button type="button" data-picker-select-all-class class="hidden px-2 py-0.5 rounded-lg text-[10px] font-bold transition cursor-pointer {{ $accentClasses['actionBtn'] }}">
                    ✓ Pilih Semua di Kelas Ini
                </button>
            @endif
        </div>

        <!-- Prompt Sebelum Kelas Dipilih -->
        <div data-picker-prompt class="p-4 rounded-xl border border-dashed border-slate-300 dark:border-slate-700 bg-white/70 dark:bg-slate-900/60 text-center space-y-1">
            <div class="text-lg">🔍</div>
            <p class="text-xs font-bold text-slate-700 dark:text-slate-200">Data siswa belum ditampilkan</p>
            <p class="text-[11px] text-slate-500 dark:text-slate-400">
                Cari dan pilih kelas terlebih dahulu pada <strong>Langkah 1</strong> di atas, maka daftar siswa sesuai kelas tersebut akan langsung ditampilkan.
            </p>
        </div>

        <!-- Preview Siswa Terpilih (Mode Single) -->
        @if($mode === 'single')
            <div data-picker-single-selected class="hidden p-3 rounded-xl border {{ $accentClasses['selectedCard'] }}">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center font-black text-xs shrink-0 {{ $accentClasses['step'] }}">✓</div>
                        <div class="min-w-0">
                            <p class="text-xs font-extrabold text-slate-900 dark:text-white truncate" data-picker-single-name>-</p>
                            <p class="text-[11px] {{ $accentClasses['selectedText'] }} truncate" data-picker-single-meta>-</p>
                        </div>
                    </div>
                    <button type="button" data-picker-change-student
                        class="px-2.5 py-1 rounded-lg text-[11px] font-bold transition cursor-pointer shrink-0 {{ $accentClasses['actionBtn'] }}">
                        Ganti Siswa
                    </button>
                </div>
            </div>
        @endif

        <!-- Panel Daftar Siswa (Hanya Tampil Setelah Kelas Dipilih) -->
        <div data-picker-students-panel class="hidden space-y-2">
            <div class="relative">
                <input type="text"
                       data-picker-student-search
                       autocomplete="off"
                       placeholder="Cari nama atau NIS siswa di kelas ini..."
                       class="w-full pl-9 pr-8 py-2 text-xs rounded-xl bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 focus:outline-none focus:ring-2 {{ $accentClasses['ring'] }} transition">
                <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <button type="button" data-picker-student-clear class="hidden absolute right-2.5 top-1.5 px-1 text-xs font-bold text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 cursor-pointer">✕</button>
            </div>

            <div data-picker-student-list class="max-h-48 overflow-y-auto border border-slate-200 dark:border-slate-700 rounded-xl p-1.5 divide-y divide-slate-100 dark:divide-slate-800 bg-white dark:bg-slate-900 scrollbar-thin"></div>
            <p data-picker-student-empty class="hidden py-4 text-center text-xs text-slate-400 dark:text-slate-500 bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-700">
                Tidak ada siswa yang sesuai pada kelas ini.
            </p>
        </div>
    </div>
</div>

@once
<script id="sis-permit-catalog-data" type="application/json">@json(['classes' => $catalogClasses, 'students' => $catalogStudents])</script>
<script>
    (function () {
        if (window.__sisClassStudentPickerBooted) return;
        window.__sisClassStudentPickerBooted = true;

        function getCatalog() {
            if (window.__sisPermitCatalogCache) return window.__sisPermitCatalogCache;
            const el = document.getElementById('sis-permit-catalog-data');
            try {
                window.__sisPermitCatalogCache = el ? JSON.parse(el.textContent || '{}') : { classes: [], students: [] };
            } catch (e) {
                window.__sisPermitCatalogCache = { classes: [], students: [] };
            }
            return window.__sisPermitCatalogCache;
        }

        function initPickerElement(root) {
            if (!root || root.dataset.pickerInitialized === 'true') return;
            root.dataset.pickerInitialized = 'true';

            const catalog = getCatalog();
            const classes = Array.isArray(catalog.classes) ? catalog.classes : [];
            const students = Array.isArray(catalog.students) ? catalog.students : [];

            let cfg = {};
            try {
                cfg = JSON.parse(root.getAttribute('data-config') || '{}');
            } catch (e) {
                cfg = {};
            }

            const mode = cfg.mode === 'multiple' ? 'multiple' : 'single';
            const fieldName = cfg.fieldName || (mode === 'multiple' ? 'student_ids' : 'student_id');
            const accent = cfg.accent === 'teal' ? 'teal' : 'amber';

            const hoverItemCls = accent === 'teal'
                ? 'hover:border-teal-400 hover:bg-teal-50/70 dark:hover:border-teal-600 dark:hover:bg-teal-950/40'
                : 'hover:border-amber-400 hover:bg-amber-50/70 dark:hover:border-amber-600 dark:hover:bg-amber-950/40';
            const chipCls = accent === 'teal'
                ? 'bg-teal-100 dark:bg-teal-950/70 text-teal-800 dark:text-teal-200 border-teal-300 dark:border-teal-700'
                : 'bg-amber-100 dark:bg-amber-950/70 text-amber-800 dark:text-amber-200 border-amber-300 dark:border-amber-700';
            const checkboxCls = accent === 'teal'
                ? 'text-teal-600 focus:ring-teal-500'
                : 'text-amber-600 focus:ring-amber-500';
            const badgeCls = accent === 'teal'
                ? 'bg-teal-100 dark:bg-teal-950/70 text-teal-700 dark:text-teal-300'
                : 'bg-amber-100 dark:bg-amber-950/70 text-amber-700 dark:text-amber-300';

            const state = {
                selectedClassId: cfg.initialClassId ? String(cfg.initialClassId) : '',
                selectedStudentIds: Array.isArray(cfg.initialStudentIds) ? cfg.initialStudentIds.map(String) : [],
                editingSingleStudent: false,
            };

            const q = (sel) => root.querySelector(sel);
            const hiddenInputsBox = q('[data-picker-hidden-inputs]');
            const errorBox = q('[data-picker-error]');
            const errorText = q('[data-picker-error-text]');
            const counterEl = q('[data-picker-counter]');

            const classSelectedBar = q('[data-picker-class-selected]');
            const classSelectedName = q('[data-picker-selected-class-name]');
            const classSelectedCount = q('[data-picker-selected-class-count]');
            const changeClassBtn = q('[data-picker-change-class]');
            const classPanel = q('[data-picker-class-panel]');
            const classSearchInput = q('[data-picker-class-search]');
            const classClearBtn = q('[data-picker-class-clear]');
            const classListEl = q('[data-picker-class-list]');
            const classEmptyEl = q('[data-picker-class-empty]');

            const chipsWrapper = q('[data-picker-chips-wrapper]');
            const chipsEl = q('[data-picker-chips]');

            const step2Title = q('[data-picker-step2-title]');
            const selectAllClassBtn = q('[data-picker-select-all-class]');
            const promptBox = q('[data-picker-prompt]');
            const singleSelectedBox = q('[data-picker-single-selected]');
            const singleSelectedName = q('[data-picker-single-name]');
            const singleSelectedMeta = q('[data-picker-single-meta]');
            const changeStudentBtn = q('[data-picker-change-student]');
            const studentsPanel = q('[data-picker-students-panel]');
            const studentSearchInput = q('[data-picker-student-search]');
            const studentClearBtn = q('[data-picker-student-clear]');
            const studentListEl = q('[data-picker-student-list]');
            const studentEmptyEl = q('[data-picker-student-empty]');

            function hideError() {
                if (errorBox) errorBox.classList.add('hidden');
            }

            function showError(msg) {
                if (errorText) errorText.textContent = msg;
                if (errorBox) errorBox.classList.remove('hidden');
            }

            function syncHiddenInputs() {
                if (!hiddenInputsBox) return;
                hiddenInputsBox.innerHTML = '';
                if (mode === 'single') {
                    const inp = document.createElement('input');
                    inp.type = 'hidden';
                    inp.name = fieldName;
                    inp.value = state.selectedStudentIds[0] || '';
                    hiddenInputsBox.appendChild(inp);
                } else {
                    state.selectedStudentIds.forEach((sid) => {
                        const inp = document.createElement('input');
                        inp.type = 'hidden';
                        inp.name = fieldName + '[]';
                        inp.value = sid;
                        hiddenInputsBox.appendChild(inp);
                    });
                }
                if (counterEl) counterEl.textContent = String(state.selectedStudentIds.length);
            }

            function getStudentsForSelectedClass() {
                if (!state.selectedClassId) return [];
                return students.filter((s) => String(s.class_id || '__none__') === state.selectedClassId);
            }

            function renderClassList() {
                if (!classListEl) return;
                const keyword = (classSearchInput ? classSearchInput.value : '').toLowerCase().trim();
                if (classClearBtn) classClearBtn.classList.toggle('hidden', keyword === '');

                classListEl.innerHTML = '';
                const matched = classes.filter((c) => {
                    if (!keyword) return true;
                    const haystack = (c.name + ' ' + (c.grade || '')).toLowerCase();
                    return haystack.includes(keyword);
                });

                if (matched.length === 0) {
                    classListEl.classList.add('hidden');
                    classListEl.classList.remove('grid');
                    if (classEmptyEl) classEmptyEl.classList.remove('hidden');
                    return;
                }

                classListEl.classList.remove('hidden');
                classListEl.classList.add('grid');
                if (classEmptyEl) classEmptyEl.classList.add('hidden');

                matched.forEach((cls) => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = `flex items-center justify-between gap-2 px-2.5 py-2 rounded-lg border border-slate-200 dark:border-slate-700/80 bg-slate-50/70 dark:bg-slate-800/70 text-left text-xs transition cursor-pointer ${hoverItemCls}`;

                    const nameSpan = document.createElement('span');
                    nameSpan.className = 'font-bold text-slate-800 dark:text-slate-100 truncate';
                    nameSpan.textContent = cls.name;

                    const countSpan = document.createElement('span');
                    countSpan.className = `px-1.5 py-0.5 rounded-md text-[10px] font-bold shrink-0 ${badgeCls}`;
                    countSpan.textContent = `${cls.student_count} siswa`;

                    btn.appendChild(nameSpan);
                    btn.appendChild(countSpan);

                    btn.addEventListener('click', () => {
                        state.selectedClassId = String(cls.id);
                        state.editingSingleStudent = true;
                        if (studentSearchInput) studentSearchInput.value = '';
                        hideError();
                        renderState();
                        if (studentSearchInput) {
                            setTimeout(() => studentSearchInput.focus(), 30);
                        }
                    });

                    classListEl.appendChild(btn);
                });
            }

            function renderChips() {
                if (mode !== 'multiple' || !chipsEl || !chipsWrapper) return;
                chipsEl.innerHTML = '';

                if (state.selectedStudentIds.length === 0) {
                    chipsWrapper.classList.add('hidden');
                    return;
                }

                chipsWrapper.classList.remove('hidden');
                state.selectedStudentIds.forEach((sid) => {
                    const st = students.find((item) => item.id === sid);
                    if (!st) return;

                    const chip = document.createElement('span');
                    chip.className = `inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-semibold border ${chipCls}`;

                    const label = document.createElement('span');
                    label.textContent = `${st.name} (${st.class_name})`;

                    const rmBtn = document.createElement('button');
                    rmBtn.type = 'button';
                    rmBtn.className = 'font-black hover:opacity-75 cursor-pointer ml-0.5';
                    rmBtn.textContent = '×';
                    rmBtn.setAttribute('aria-label', `Hapus ${st.name}`);
                    rmBtn.addEventListener('click', () => {
                        state.selectedStudentIds = state.selectedStudentIds.filter((id) => id !== sid);
                        syncHiddenInputs();
                        renderChips();
                        renderStudentList();
                    });

                    chip.appendChild(label);
                    chip.appendChild(rmBtn);
                    chipsEl.appendChild(chip);
                });
            }

            function renderStudentList() {
                if (!studentListEl || !state.selectedClassId) return;

                const classStudents = getStudentsForSelectedClass();
                const keyword = (studentSearchInput ? studentSearchInput.value : '').toLowerCase().trim();
                if (studentClearBtn) studentClearBtn.classList.toggle('hidden', keyword === '');

                studentListEl.innerHTML = '';

                const filtered = classStudents.filter((st) => {
                    if (!keyword) return true;
                    const haystack = `${st.name} ${st.nis} ${st.nisn}`.toLowerCase();
                    return haystack.includes(keyword);
                });

                if (filtered.length === 0) {
                    studentListEl.classList.add('hidden');
                    if (studentEmptyEl) {
                        studentEmptyEl.textContent = classStudents.length === 0
                            ? 'Belum ada siswa aktif terdaftar di kelas ini.'
                            : 'Tidak ada siswa yang sesuai dengan kata kunci pencarian di kelas ini.';
                        studentEmptyEl.classList.remove('hidden');
                    }
                    return;
                }

                studentListEl.classList.remove('hidden');
                if (studentEmptyEl) studentEmptyEl.classList.add('hidden');

                filtered.forEach((st) => {
                    const isChecked = state.selectedStudentIds.includes(st.id);

                    const row = document.createElement(mode === 'multiple' ? 'label' : 'button');
                    if (mode === 'single') {
                        row.type = 'button';
                    }
                    row.className = `w-full flex items-center justify-between gap-2 p-2 rounded-lg text-left text-xs transition cursor-pointer ${
                        isChecked ? 'bg-slate-100/90 dark:bg-slate-800/90' : 'hover:bg-slate-50 dark:hover:bg-slate-800/70'
                    }`;

                    const leftWrap = document.createElement('div');
                    leftWrap.className = 'flex items-center gap-2.5 min-w-0';

                    if (mode === 'multiple') {
                        const cb = document.createElement('input');
                        cb.type = 'checkbox';
                        cb.checked = isChecked;
                        cb.className = `rounded w-4 h-4 cursor-pointer shrink-0 ${checkboxCls}`;
                        cb.addEventListener('change', () => {
                            if (cb.checked) {
                                if (!state.selectedStudentIds.includes(st.id)) {
                                    state.selectedStudentIds.push(st.id);
                                }
                            } else {
                                state.selectedStudentIds = state.selectedStudentIds.filter((id) => id !== st.id);
                            }
                            hideError();
                            syncHiddenInputs();
                            renderChips();
                            updateSelectAllLabel();
                        });
                        leftWrap.appendChild(cb);
                    } else {
                        const dot = document.createElement('span');
                        dot.className = `w-4 h-4 rounded-full border flex items-center justify-center text-[10px] font-black shrink-0 ${
                            isChecked
                                ? 'bg-amber-500 border-amber-500 text-white'
                                : 'border-slate-300 dark:border-slate-600 text-transparent'
                        }`;
                        dot.textContent = '✓';
                        leftWrap.appendChild(dot);

                        row.addEventListener('click', () => {
                            state.selectedStudentIds = [st.id];
                            state.editingSingleStudent = false;
                            hideError();
                            renderState();
                        });
                    }

                    const infoWrap = document.createElement('div');
                    infoWrap.className = 'min-w-0';

                    const nameEl = document.createElement('p');
                    nameEl.className = 'font-bold text-slate-900 dark:text-white truncate';
                    nameEl.textContent = st.name;

                    const metaEl = document.createElement('p');
                    metaEl.className = 'text-[10px] text-slate-500 dark:text-slate-400 truncate';
                    metaEl.textContent = `NIS: ${st.nis} • Kelas: ${st.class_name}`;

                    infoWrap.appendChild(nameEl);
                    infoWrap.appendChild(metaEl);
                    leftWrap.appendChild(infoWrap);

                    const genderBadge = document.createElement('span');
                    genderBadge.className = 'text-[10px] font-bold px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 shrink-0';
                    genderBadge.textContent = st.gender === 'P' ? 'P' : 'L';

                    row.appendChild(leftWrap);
                    row.appendChild(genderBadge);
                    studentListEl.appendChild(row);
                });
            }

            function updateSelectAllLabel() {
                if (mode !== 'multiple' || !selectAllClassBtn) return;
                const classStudents = getStudentsForSelectedClass();
                if (!state.selectedClassId || classStudents.length === 0) {
                    selectAllClassBtn.classList.add('hidden');
                    return;
                }
                selectAllClassBtn.classList.remove('hidden');
                const allSelected = classStudents.every((s) => state.selectedStudentIds.includes(s.id));
                selectAllClassBtn.textContent = allSelected ? '✕ Batal Semua di Kelas Ini' : '✓ Pilih Semua di Kelas Ini';
            }

            function renderState() {
                syncHiddenInputs();
                renderChips();

                const cls = state.selectedClassId
                    ? classes.find((c) => String(c.id) === state.selectedClassId)
                    : null;

                if (!cls) {
                    if (classSelectedBar) classSelectedBar.classList.add('hidden');
                    if (classPanel) classPanel.classList.remove('hidden');
                    renderClassList();

                    if (step2Title) step2Title.textContent = 'Pilih Siswa Sesuai Kelas';
                    if (selectAllClassBtn) selectAllClassBtn.classList.add('hidden');
                    if (promptBox) promptBox.classList.remove('hidden');
                    if (singleSelectedBox) singleSelectedBox.classList.add('hidden');
                    if (studentsPanel) studentsPanel.classList.add('hidden');
                    if (studentListEl) studentListEl.innerHTML = '';
                    return;
                }

                // Kelas sudah dipilih -> tampilkan ringkasan kelas & daftar siswa sesuai kelasnya
                if (classSelectedName) classSelectedName.textContent = cls.name;
                if (classSelectedCount) classSelectedCount.textContent = ` (${cls.student_count} siswa)`;
                if (classSelectedBar) classSelectedBar.classList.remove('hidden');
                if (classPanel) classPanel.classList.add('hidden');
                if (promptBox) promptBox.classList.add('hidden');

                if (step2Title) step2Title.textContent = `Pilih Siswa Kelas ${cls.name}`;
                if (studentSearchInput) {
                    studentSearchInput.placeholder = `Cari nama atau NIS siswa kelas ${cls.name}...`;
                }

                if (mode === 'single') {
                    const selectedStudent = state.selectedStudentIds[0]
                        ? students.find((s) => s.id === state.selectedStudentIds[0])
                        : null;

                    if (selectedStudent && !state.editingSingleStudent) {
                        if (singleSelectedName) singleSelectedName.textContent = selectedStudent.name;
                        if (singleSelectedMeta) singleSelectedMeta.textContent = `NIS: ${selectedStudent.nis} • Kelas ${selectedStudent.class_name}`;
                        if (singleSelectedBox) singleSelectedBox.classList.remove('hidden');
                        if (studentsPanel) studentsPanel.classList.add('hidden');
                    } else {
                        if (singleSelectedBox) singleSelectedBox.classList.add('hidden');
                        if (studentsPanel) studentsPanel.classList.remove('hidden');
                        renderStudentList();
                    }
                } else {
                    if (studentsPanel) studentsPanel.classList.remove('hidden');
                    updateSelectAllLabel();
                    renderStudentList();
                }
            }

            if (classSearchInput) {
                classSearchInput.addEventListener('input', renderClassList);
            }
            if (classClearBtn) {
                classClearBtn.addEventListener('click', () => {
                    if (classSearchInput) classSearchInput.value = '';
                    renderClassList();
                    if (classSearchInput) classSearchInput.focus();
                });
            }
            if (changeClassBtn) {
                changeClassBtn.addEventListener('click', () => {
                    state.selectedClassId = '';
                    state.editingSingleStudent = false;
                    if (mode === 'single') {
                        state.selectedStudentIds = [];
                    }
                    if (classSearchInput) classSearchInput.value = '';
                    renderState();
                    if (classSearchInput) {
                        setTimeout(() => classSearchInput.focus(), 30);
                    }
                });
            }
            if (studentSearchInput) {
                studentSearchInput.addEventListener('input', renderStudentList);
            }
            if (studentClearBtn) {
                studentClearBtn.addEventListener('click', () => {
                    if (studentSearchInput) studentSearchInput.value = '';
                    renderStudentList();
                    if (studentSearchInput) studentSearchInput.focus();
                });
            }
            if (changeStudentBtn) {
                changeStudentBtn.addEventListener('click', () => {
                    state.editingSingleStudent = true;
                    renderState();
                    if (studentSearchInput) {
                        setTimeout(() => studentSearchInput.focus(), 30);
                    }
                });
            }
            if (selectAllClassBtn && mode === 'multiple') {
                selectAllClassBtn.addEventListener('click', () => {
                    const classStudents = getStudentsForSelectedClass();
                    const allSelected = classStudents.length > 0 && classStudents.every((s) => state.selectedStudentIds.includes(s.id));
                    if (allSelected) {
                        const removeSet = new Set(classStudents.map((s) => s.id));
                        state.selectedStudentIds = state.selectedStudentIds.filter((id) => !removeSet.has(id));
                    } else {
                        classStudents.forEach((s) => {
                            if (!state.selectedStudentIds.includes(s.id)) {
                                state.selectedStudentIds.push(s.id);
                            }
                        });
                    }
                    hideError();
                    syncHiddenInputs();
                    renderChips();
                    updateSelectAllLabel();
                    renderStudentList();
                });
            }

            const parentForm = root.closest('form');
            if (parentForm) {
                parentForm.addEventListener('submit', (e) => {
                    if (state.selectedStudentIds.length === 0) {
                        e.preventDefault();
                        showError(
                            state.selectedClassId
                                ? 'Silakan pilih minimal 1 siswa dari daftar kelas di bawah terlebih dahulu.'
                                : 'Silakan cari dan pilih kelas terlebih dahulu pada Langkah 1, lalu pilih siswa.'
                        );
                        root.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                        if (!state.selectedClassId && classSearchInput) {
                            classSearchInput.focus();
                        } else if (studentSearchInput) {
                            studentSearchInput.focus();
                        }
                    }
                });
            }

            root.refreshClassStudentPicker = function () {
                renderState();
            };

            renderState();
        }

        window.initClassStudentPickers = function () {
            document.querySelectorAll('[data-class-student-picker="true"]').forEach(initPickerElement);
        };

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', window.initClassStudentPickers);
        } else {
            window.initClassStudentPickers();
        }
    })();
</script>
@endonce
