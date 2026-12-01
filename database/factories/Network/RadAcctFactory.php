<?php

namespace Database\Factories\Network;

use App\Modules\Network\Models\RadAcct;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RadAcct>
 */
class RadAcctFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'acctsessionid' => fake()->hexColor(),
            'acctuniqueid' => fake()->unique()->md5(),
            'username' => fake()->userName(),
            'nasipaddress' => fake()->localIpv4(),
            'acctstarttime' => now(),
            'framedipaddress' => fake()->localIpv4(),
        ];
    }
}
