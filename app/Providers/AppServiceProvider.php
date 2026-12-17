<?php

namespace App\Providers;

use App\Knowledge\KnowledgeBase;
use App\Services\Canteen;
use App\Services\DatabaseStateOverlay;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // One knowledge base per request: ontology + rules + database state.
        $this->app->singleton(KnowledgeBase::class, fn () => new KnowledgeBase(
            config('knowledge.ontology'),
            config('knowledge.rules'),
            new DatabaseStateOverlay(),
        ));
    }

    public function boot(): void
    {
        // Data every page of the layout needs: who is acting, and whether the knowledge base is consistent.
        View::composer('components.layout', function ($view) {
            $canteen = app(Canteen::class);
            $students = $canteen->students();
            $current = $canteen->currentStudent();
            $view->with([
                'students' => $students,
                'currentStudent' => $current,
                'consistent' => $canteen->graph()->isConsistent(),
            ]);
        });
    }
}
