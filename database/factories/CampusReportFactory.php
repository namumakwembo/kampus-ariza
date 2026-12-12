<?php

namespace Database\Factories;

use App\Enums\ReportStatus;
use App\Enums\ReportType;
use App\Models\CampusReport;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CampusReport> */
class CampusReportFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'type' => ReportType::Fault,
            'category' => 'Teknik donanım',
            'building' => 'Mühendislik Fakültesi',
            'room' => 'B-204',
            'title' => fake()->sentence(4),
            'description' => fake()->sentence(10),
            'status' => ReportStatus::Pending,
        ];
    }
}
