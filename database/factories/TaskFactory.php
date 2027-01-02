<?php

namespace Database\Factories;
use App\Models\User;
use App\Models\Task;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(), 
            'title'=> fake()->sentence(4),
            'description'=> fake()->sentence(),
            'completed_at' => fake()->boolean(30) ? now()->subDays(rand(0, 30)) : null,
        ];
    }


    public function completed(): static {
        return $this->state(fn () => ['completed_at'=>now()]);
    }
}
