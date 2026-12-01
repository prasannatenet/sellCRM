<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as ViewInstance;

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
        View::composer('layouts.crm', function (ViewInstance $view): void {
            $user = auth()->user();
            $canViewMyTeam = $user instanceof User && (
                ($user->isTeamLeader() && $user->ledTeamsWithActiveMembers()->exists())
                || ($user->isSuperAdmin() && User::query()->unassignedEmployees()->exists())
            );

            $view->with('canViewMyTeam', $canViewMyTeam);
        });
    }
}
