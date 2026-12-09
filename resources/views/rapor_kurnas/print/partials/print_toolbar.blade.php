<div class="no-print" style="position: fixed; top: 14px; right: 16px; z-index: 9999; display: flex; align-items: center; gap: 8px; background: rgba(15, 23, 42, 0.92); color: #fff; padding: 8px 12px; border-radius: 12px; box-shadow: 0 10px 25px rgba(0,0,0,0.25); font-family: system-ui, -apple-system, sans-serif; font-size: 12px;">
    @if(!empty($documentLabel))
        <span style="padding-right: 8px; border-right: 1px solid rgba(255,255,255,0.2); font-weight: 700; color: #c7d2fe;">
            {{ $documentLabel }}
        </span>
    @endif
    @if(isset($setting))
        <span style="padding: 2px 8px; border-radius: 999px; background: rgba(99,102,241,0.25); font-size: 11px; font-weight: 700; color: #e0e7ff;">
            {{ $setting->print_paper_size ?? 'A4' }} ({{ $setting->print_margin_top ?? 15 }}/{{ $setting->print_margin_right ?? 15 }}/{{ $setting->print_margin_bottom ?? 15 }}/{{ $setting->print_margin_left ?? 15 }} mm)
        </span>
    @endif
    <button type="button" onclick="window.print()" style="background: #4f46e5; color: #fff; border: none; padding: 6px 12px; border-radius: 8px; font-weight: 700; cursor: pointer;">
        🖨️ Cetak / Simpan PDF
    </button>
    <button type="button" onclick="window.close()" style="background: #334155; color: #e2e8f0; border: none; padding: 6px 10px; border-radius: 8px; font-weight: 700; cursor: pointer;">
        ✕ Tutup
    </button>
</div>
<script>
document.addEventListener('keydown', function (e) {
    if ((e.ctrlKey || e.metaKey) && (e.key === 'p' || e.key === 'P')) {
        e.preventDefault();
        window.print();
    }
});
</script>
