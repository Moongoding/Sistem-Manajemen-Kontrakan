<?php

namespace Database\Factories;

use App\Models\RentalPeriod;
use App\Models\Room;
use App\Models\RoomPrice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RoomPrice>
 */
class RoomPriceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'room_id' => Room::factory(),
            'rental_period_id' => RentalPeriod::factory(),
            'price' => 750000,
        ];
    }
}
