<?php

namespace Database\Factories;

use App\Models\Board;
use App\Models\Folder;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Board>
 */
class BoardFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'folder_id' => null,
            'name' => 'Pinwand '.$this->faker->word(),
        ];
    }

    public function in(Folder $folder): static
    {
        return $this->state(fn () => ['user_id' => $folder->user_id, 'folder_id' => $folder->id]);
    }
}
