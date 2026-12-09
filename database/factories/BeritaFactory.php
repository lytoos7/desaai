<?php

namespace Database\Factories;

use App\Models\Berita;
use App\Models\Desa;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Berita>
 */
class BeritaFactory extends Factory
{
    public function definition(): array
    {
        $judul = fake('id_ID')->sentence(4);

        return [
            'desa_id' => Desa::factory(),
            'user_id' => User::factory(),
            'judul' => $judul,
            'slug' => Str::slug($judul).'-'.fake()->unique()->numberBetween(1, 99999),
            'ringkasan' => fake('id_ID')->sentence(),
            'isi' => fake('id_ID')->paragraphs(3, true),
            'diterbitkan_pada' => now(),
        ];
    }
}
