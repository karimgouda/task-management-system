<?php

namespace Database\Seeders;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $demo = User::factory()->create([
            'name' => 'Karim Gouda',
            'email' => 'dev.karimgouda@gmail.com',
            'password' => bcrypt('password'),
        ]);

        $featured = Project::factory()
            ->for($demo)
            ->active()
            ->create(['name' => 'Website Revamp', 'description' => 'Redesign the marketing site.']);
        $this->seedTasksFor($featured);

        $this->seedProjectsFor($demo, 3);

        User::factory(3)
            ->create()
            ->each(fn (User $user) => $this->seedProjectsFor($user, 2));
    }

    private function seedProjectsFor(User $user, int $count): void
    {
        Project::factory($count)
            ->for($user)
            ->create()
            ->each(fn (Project $project) => $this->seedTasksFor($project));
    }

    private function seedTasksFor(Project $project): void
    {
        Task::factory(random_int(3, 6))->for($project)->create();
        Task::factory(random_int(1, 2))->for($project)->overdue()->create();
    }
}
