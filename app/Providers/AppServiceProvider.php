<?php

namespace App\Providers;

use Illuminate\Database\Schema\Blueprint;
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
        Blueprint::macro('auditColumns', function () {

            $this->timestamps();

            $this->unsignedBigInteger('created_by')->nullable();
            $this->unsignedBigInteger('updated_by')->nullable();

            $this->softDeletes();

            $this->unsignedBigInteger('deleted_by')->nullable();

            $this->timestamp('restored_at')->nullable();
            $this->unsignedBigInteger('restored_by')->nullable();

            $this->enum('status', [
                'draft',
                'saved',
                'deleted',
            ])->default('draft');

            $this->string('previous_status')->nullable();

            $this->text('notes')->nullable();
        });
    }
}
