<?php

namespace Database\Factories;

use App\Models\Folder;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Folder>
 */
class FolderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'parent_id' => null,
            'name' => ucfirst($this->faker->unique()->word()),
        ];
    }

    public function in(Folder $parent): static
    {
        return $this->state(fn () => ['user_id' => $parent->user_id, 'parent_id' => $parent->id]);
    }
}
