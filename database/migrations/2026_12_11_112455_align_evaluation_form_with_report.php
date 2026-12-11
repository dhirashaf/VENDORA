<?php

use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Menyelaraskan data yang sudah ada dengan laporan: rekomendasi empat kategori
 * (Preferred >= 3,40, Approved >= 2,80, Conditional >= 2,00, Blacklist/Review) dan form v2.0
 * dengan pembagian item per fungsi. Siklus lama tetap memakai versi form saat dibuat.
 */
return new class extends Migration
{
    /**
     * @var array<string, array{value: string, description: string}>
     */
    private array $thresholds = [
        'preferred_min_score' => ['value' => '3.40', 'description' => 'Skor minimum (dari 4,00) untuk Preferred Vendor (pencapaian 85%)'],
        'approved_min_score' => ['value' => '2.80', 'description' => 'Skor minimum Approved Vendor (pencapaian 70%); di bawahnya tindak lanjut dibuka otomatis'],
        'conditional_min_score' => ['value' => '2.00', 'description' => 'Skor minimum Conditional Vendor (pencapaian 50%); di bawahnya Blacklist/Review Vendor Status'],
    ];

    public function up(): void
    {
        DB::table('system_settings')->whereIn('setting_key', ['recommended_min_score', 'recommended_with_notes_min_score'])->delete();

        foreach ($this->thresholds as $key => $setting) {
            DB::table('system_settings')->updateOrInsert(
                ['setting_key' => $key],
                ['setting_value' => $setting['value'], 'description' => $setting['description'], 'updated_at' => now()],
            );
        }

        $this->recalculateRecommendations([
            'Preferred' => 3.40,
            'Approved' => 2.80,
            'Conditional' => 2.00,
            'Blacklist_Review' => 0,
        ]);

        if (DB::table('form_templates')->exists()) {
            app(ReferenceDataSeeder::class)->seedFormTemplate();
        }
    }

    public function down(): void
    {
        DB::table('system_settings')->whereIn('setting_key', array_keys($this->thresholds))->delete();
        DB::table('system_settings')->insert([
            ['setting_key' => 'recommended_min_score', 'setting_value' => '3.00', 'description' => 'Skor minimum (dari 4,00) untuk rekomendasi "Recommended"', 'updated_at' => now()],
            ['setting_key' => 'recommended_with_notes_min_score', 'setting_value' => '2.50', 'description' => 'Skor minimum "Recommended dengan Catatan"; di bawahnya Not Recommended dan tindak lanjut dibuka otomatis', 'updated_at' => now()],
        ]);

        $this->recalculateRecommendations([
            'Recommended' => 3.00,
            'Recommended_With_Notes' => 2.50,
            'Not_Recommended' => 0,
        ]);

        $formTemplateId = DB::table('form_templates')->where('version', 'v2.0')->value('id');

        if ($formTemplateId && ! DB::table('evaluation_cycles')->where('form_template_id', $formTemplateId)->exists()) {
            DB::table('form_templates')->where('id', $formTemplateId)->delete();
            DB::table('form_templates')->where('version', 'v1.0')->update(['is_active' => true]);
        }
    }

    /**
     * @param  array<string, float>  $minimumScores  rekomendasi => skor minimum, urut dari yang tertinggi
     */
    private function recalculateRecommendations(array $minimumScores): void
    {
        $upperBound = null;

        foreach ($minimumScores as $recommendation => $minimumScore) {
            DB::table('evaluations')
                ->whereNotNull('total_weighted_score')
                ->where('total_weighted_score', '>=', $minimumScore)
                ->when($upperBound !== null, fn ($query) => $query->where('total_weighted_score', '<', $upperBound))
                ->update(['recommendation' => $recommendation]);

            $upperBound = $minimumScore;
        }
    }
};
