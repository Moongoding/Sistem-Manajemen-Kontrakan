<?php

namespace Database\Factories;

use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Room>
 */
class RoomFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'room_number' => 'K-'.fake()->unique()->numerify('###'),
            'floor' => (string) fake()->numberBetween(1, 3),
            'description' => fake()->sentence(10),
            'facilities' => ['Kasur', 'Lemari', 'Kamar Mandi Dalam'],
            'status' => Room::STATUS_KOSONG,
        ];
    }

    public function terisi(): static
    {
        return $this->state(fn () => ['status' => Room::STATUS_TERISI]);
    }
}
