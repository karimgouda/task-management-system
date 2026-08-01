<?php

namespace Database\Factories;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Task>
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
            'project_id' => Project::factory(),
            'title' => ucfirst($this->faker->sentence(4)),
            'description' => $this->faker->boolean(70) ? $this->faker->paragraph() : null,
            'priority' => $this->faker->randomElement(TaskPriority::cases()),
            'status' => $this->faker->randomElement(TaskStatus::cases()),
            'due_date' => $this->faker->boolean(80) ? $this->faker->dateTimeBetween('-1 month', '+1 month') : null,
        ];
    }

    public function todo(): static
    {
        return $this->state(['status' => TaskStatus::Todo]);
    }

    public function inProgress(): static
    {
        return $this->state(['status' => TaskStatus::InProgress]);
    }

    public function done(): static
    {
        return $this->state(['status' => TaskStatus::Done]);
    }

    public function overdue(): static
    {
        return $this->state([
            'status' => $this->faker->randomElement([TaskStatus::Todo, TaskStatus::InProgress]),
            'due_date' => $this->faker->dateTimeBetween('-1 month', '-1 day'),
        ]);
    }
}
