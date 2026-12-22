<?php

namespace Database\Seeders;

use App\Enums\VehicleType;
use App\Models\Courier;
use Illuminate\Database\Seeder;

class CourierSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $samples = [
            [
                'code' => 'CUR-0001',
                'name' => 'Budiono Hadi Agung',
                'phone' => '081234567801',
                'email' => 'budiono.agung@example.com',
                'level' => 2,
                'vehicle_type' => VehicleType::Motorcycle,
                'vehicle_plate' => 'L 1234 AB',
                'address' => 'Jl. Ahmad Yani No. 12, Wonokromo, Surabaya',
                'is_active' => true,
                'registered_at' => '2025-10-05 08:30:00',
            ],
            [
                'code' => 'CUR-0002',
                'name' => 'Budiono Santoso',
                'phone' => '081234567802',
                'email' => 'budiono.santoso@example.com',
                'level' => 3,
                'vehicle_type' => VehicleType::Van,
                'vehicle_plate' => 'L 5678 CD',
                'address' => 'Jl. Dharmawangsa No. 45, Gubeng, Surabaya',
                'is_active' => true,
                'registered_at' => '2025-11-12 09:15:00',
            ],
            [
                'code' => 'CUR-0003',
                'name' => 'Agung Wijaya',
                'phone' => '081234567803',
                'email' => 'agung.wijaya@example.com',
                'level' => 1,
                'vehicle_type' => VehicleType::Motorcycle,
                'vehicle_plate' => 'L 9012 EF',
                'address' => 'Jl. Rungkut Madya No. 88, Rungkut, Surabaya',
                'is_active' => true,
                'registered_at' => '2025-12-01 10:00:00',
            ],
            [
                'code' => 'CUR-0004',
                'name' => 'Siti Rahmawati',
                'phone' => '081234567804',
                'email' => 'siti.rahmawati@example.com',
                'level' => 4,
                'vehicle_type' => VehicleType::Car,
                'vehicle_plate' => 'L 3456 GH',
                'address' => 'Jl. Basuki Rahmat No. 19, Tegalsari, Surabaya',
                'is_active' => true,
                'registered_at' => '2026-01-18 11:45:00',
            ],
            [
                'code' => 'CUR-0005',
                'name' => 'Dedi Kurniawan',
                'phone' => '081234567805',
                'email' => 'dedi.kurniawan@example.com',
                'level' => 5,
                'vehicle_type' => VehicleType::Truck,
                'vehicle_plate' => 'L 7890 IJ',
                'address' => 'Jl. Margomulyo No. 102, Tandes, Surabaya',
                'is_active' => true,
                'registered_at' => '2026-02-20 14:20:00',
            ],
        ];

        foreach ($samples as $sample) {
            Courier::query()->updateOrCreate(
                ['code' => $sample['code']],
                $sample
            );
        }

        Courier::factory()->count(20)->create();
    }
}
