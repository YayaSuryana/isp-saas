<?php

namespace Database\Factories\Network;

use App\Modules\Network\Models\RadPostAuth;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RadPostAuth>
 */
class RadPostAuthFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'username' => fake()->userName(),
            'reply' => 'Access-Accept',
            'authdate' => now(),
        ];
    }
}
