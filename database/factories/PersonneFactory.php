<?php

namespace Database\Factories;

use App\Models\Personne;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Personne>
 */
class PersonneFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $average = fake()->randomFloat(2, 8.5, 19.25);

        return [
            'cin' => strtoupper(fake()->unique()->bothify('??######')),
            'nom' => fake()->lastName(),
            'prenom' => fake()->firstName(),
            'email' => fake()->unique()->safeEmail(),
            'telephone' => '06'.fake()->numerify('########'),
            'date_naissance' => fake()->dateTimeBetween('-32 years', '-18 years')->format('Y-m-d'),
            'moyenne_generale' => $average,
            'mention' => Personne::mentionFor($average),
        ];
    }
}
