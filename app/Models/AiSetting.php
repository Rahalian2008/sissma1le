<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AiSetting extends Model
{
    use HasFactory;

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'temperature' => 'decimal:2',
            'max_tokens' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public static function current(): self
    {
        $setting = static::first();

        $defaultModel = (string) (config('services.gemini.model') ?: 'gemini-3.5-flash-lite');

        if (! $setting) {
            return static::create([
                'provider' => 'gemini',
                'model' => $defaultModel,
                'temperature' => 0.40,
                'max_tokens' => 4096,
                'system_prompt' => 'Anda adalah Asisten Eksekutif AI Ketatausahaan & Manajemen Sekolah SIS-SMA1LE. Berikan ringkasan yang tajam, cepat, faktual dari database aktual, dengan temuan, kendala, rekomendasi praktis, dan rencana tindak lanjut yang akurat.',
                'is_active' => true,
            ]);
        }

        // Hanya migrasi model yang benar-benar pensiun (1.5 / 2.0-flash-exp), jangan menimpa pilihan 2.5-flash / 3.5-flash-lite yang aktif
        $retiredModels = [
            'gemini-1.5-flash',
            'gemini-1.5-pro',
            'gemini-1.5-flash-8b',
            'gemini-2.0-flash-exp',
        ];
        if (in_array($setting->model, $retiredModels, true)) {
            $setting->update([
                'model' => $defaultModel,
            ]);
        }

        return $setting;
    }

    /**
     * Dapatkan API key efektif (dari database, SchoolSetting master, atau fallback dari .env)
     */
    public function getEffectiveApiKey(): ?string
    {
        if (! empty($this->api_key)) {
            return trim((string) $this->api_key);
        }

        $schoolKey = trim((string) SchoolSetting::get('gemini_api_key', ''));
        if ($schoolKey !== '') {
            return $schoolKey;
        }

        $configKey = trim((string) (config('services.gemini.api_key') ?: env('GEMINI_API_KEY', '')));

        return $configKey !== '' ? $configKey : null;
    }

    /**
     * Cek apakah engine online aktif dan siap terhubung
     */
    public function getIsOnlineReadyAttribute(): bool
    {
        return $this->is_active && $this->provider === 'gemini' && ! empty($this->getEffectiveApiKey());
    }
}
