<?php

namespace Database\Factories;

use App\Models\Folder;
use App\Models\Note;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Note>
 */
class NoteFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'folder_id' => null,
            'body' => '<p>'.$this->faker->sentence(4).'</p><p>'.$this->faker->paragraph().'</p>',
            'pinned' => false,
        ];
    }

    public function in(Folder $folder): static
    {
        return $this->state(fn () => ['user_id' => $folder->user_id, 'folder_id' => $folder->id]);
    }
}
