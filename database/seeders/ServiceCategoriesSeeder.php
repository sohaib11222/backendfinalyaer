<?php

namespace Database\Seeders;

use App\Models\ServiceCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ServiceCategoriesSeeder extends Seeder
{
    public function run(): void
    {
        $titles = [
            'Plumbing',
            'Electrical Work',
            'Beauty Treatments',
            'Car Rentals',
            'Doctor Appointments',
            'Tutoring',
            'Cleaning',
            'AC Repair',
            'Carpentry',
            'Painting',
        ];

        foreach ($titles as $title) {
            ServiceCategory::query()->firstOrCreate(
                ['slug' => Str::slug($title)],
                [
                    'title' => $title,
                    'description' => null,
                    'image_path' => null,
                    'is_active' => true,
                ]
            );
        }
    }
}
