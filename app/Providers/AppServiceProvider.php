<?php

namespace App\Providers;

use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Owner or admin can manage (show, edit, update, delete) a task
        Gate::define('manage-task', function (User $user, Task $task): bool {
            return $user->isAdmin() || $user->id === $task->user_id;
        });

        // Only admins can view every user's tasks
        Gate::define('view-all-tasks', function (User $user): bool {
            return $user->isAdmin();
        });
    }
}