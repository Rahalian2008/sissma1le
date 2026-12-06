<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KurnasSetting extends Model
{
    use HasFactory;

    protected $table = 'kurnas_settings';

    protected $fillable = [
        'academic_year_id',
        'semester',
        'is_active',
        'is_locked',
        'report_date',
        'mid_term_report_date',
        'report_place',
        'headmaster_name',
        'headmaster_nip',
        'headmaster_signature',
        'school_stamp',
        'school_logo',
        'provincial_logo',
        'combine_science_social',
        'is_published_to_students',
        'show_signature_image',
        'print_paper_size',
        'print_margin_top',
        'print_margin_right',
        'print_margin_bottom',
        'print_margin_left',
        'print_first_page',
        'headmaster_label',
        'nip_label',
        'headmaster_signature_position',
        'show_homeroom_name',
        'cocurricular_mode',
        'skl_number_prefix',
        'skl_opening_text',
        'skl_closing_text',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_locked' => 'boolean',
            'combine_science_social' => 'boolean',
            'is_published_to_students' => 'boolean',
            'show_signature_image' => 'boolean',
            'show_homeroom_name' => 'boolean',
            'print_margin_top' => 'integer',
            'print_margin_right' => 'integer',
            'print_margin_bottom' => 'integer',
            'print_margin_left' => 'integer',
            'print_first_page' => 'integer',
            'report_date' => 'date',
            'mid_term_report_date' => 'date',
        ];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /**
     * Menghasilkan deklarasi CSS @page sesuai ukuran kertas (A4/F4) dan margin cetak e-Rapor.
     */
    public function pageCss(string $orientation = 'portrait'): string
    {
        $isFolio = strtoupper((string) ($this->print_paper_size ?? 'A4')) === 'F4';
        $sizeCss = $isFolio
            ? ($orientation === 'landscape' ? '330mm 215mm' : '215mm 330mm')
            : "A4 {$orientation}";

        $top = max(5, (int) ($this->print_margin_top ?? 15));
        $right = max(5, (int) ($this->print_margin_right ?? 15));
        $bottom = max(5, (int) ($this->print_margin_bottom ?? 15));
        $left = max(5, (int) ($this->print_margin_left ?? 15));

        return "@page { size: {$sizeCss}; margin: {$top}mm {$right}mm {$bottom}mm {$left}mm; }";
    }

    public function usesKokurikuler2025(): bool
    {
        return ($this->cocurricular_mode ?? 'kokurikuler_2025') !== 'p5_legacy';
    }
}
