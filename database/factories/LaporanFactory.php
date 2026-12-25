<?php

namespace Database\Factories;

use App\Models\Laporan;
use App\Models\ProfilAdvokat;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Laporan>
 */
class LaporanFactory extends Factory
{
    protected $model = Laporan::class;

    public function definition(): array
    {
        return [
            'pelapor_id'     => User::factory(),
            'ditangani_oleh' => null,
            'target_tipe'    => Laporan::TARGET_ADVOKAT,
            'target_id'      => ProfilAdvokat::factory(),
            'alasan'         => fake()->sentence(8),
            'status'         => Laporan::STATUS_BARU,
        ];
    }
}
