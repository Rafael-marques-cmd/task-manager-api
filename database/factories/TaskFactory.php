<?php

namespace Database\Factories;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            // Cria um usuário junto, a menos que o teste passe outro: Task::factory()->for($user).
            'user_id' => User::factory(),
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            // ->value: o banco guarda a string ('pending'), não o objeto do enum.
            'status' => fake()->randomElement(TaskStatus::cases())->value,
            'due_date' => fake()->date('Y-m-d'),
        ];
    }
}
