<?php

namespace Database\Factories;

use App\Models\RentalPeriod;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RentalPeriod>
 */
class RentalPeriodFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => '1 Bulan',
            'duration_months' => 1,
            'is_active' => true,
        ];
    }

    public function months(int $months, ?string $name = null, bool $active = true): static
    {
        return $this->state(fn () => [
            'name' => $name ?? "{$months} Bulan",
            'duration_months' => $months,
            'is_active' => $active,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
