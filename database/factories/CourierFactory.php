<?php

namespace Database\Factories;

use App\Enums\VehicleType;
use App\Models\Courier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Courier>
 */
class CourierFactory extends Factory
{
    protected $model = Courier::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $firstNames = [
            'Adi', 'Agus', 'Ahmad', 'Andi', 'Bambang', 'Bayu', 'Bima', 'Cahyo',
            'Dewi', 'Dimas', 'Eko', 'Fajar', 'Galih', 'Hendra', 'Indra', 'Joko',
            'Lestari', 'Nadia', 'Putra', 'Raka', 'Rina', 'Rizky', 'Sari', 'Taufik',
            'Wahyu', 'Yusuf',
        ];

        $lastNames = [
            'Pratama', 'Saputra', 'Setiawan', 'Hidayat', 'Nugroho', 'Santoso',
            'Wijaya', 'Susanto', 'Gunawan', 'Wibowo', 'Maulana', 'Permana',
            'Purnomo', 'Ramadhan', 'Utomo', 'Handoko',
        ];

        $districts = [
            'Wonokromo', 'Gubeng', 'Rungkut', 'Tegalsari', 'Sukolilo',
            'Mulyorejo', 'Tambaksari', 'Sawahan', 'Tandes', 'Waru',
        ];

        $letters = strtoupper(fake()->lexify('??'));

        return [
            'code' => 'CUR-'.strtoupper(fake()->unique()->bothify('??####')),
            'name' => fake()->randomElement($firstNames).' '.fake()->randomElement($lastNames),
            'phone' => '08'.fake()->unique()->numerify('##########'),
            'email' => fake()->unique()->safeEmail(),
            'level' => fake()->numberBetween(1, 5),
            'vehicle_type' => fake()->randomElement(VehicleType::cases()),
            'vehicle_plate' => 'L '.fake()->numberBetween(1000, 9999).' '.$letters,
            'address' => 'Jl. '.fake()->streetName().', '.fake()->randomElement($districts).', Surabaya',
            'is_active' => fake()->boolean(90),
            'registered_at' => fake()->dateTimeBetween('-1 year', 'now'),
        ];
    }
}
