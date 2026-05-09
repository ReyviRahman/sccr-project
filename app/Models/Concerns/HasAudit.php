<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

trait HasAudit
{
    use SoftDeletes;

    protected static function bootHasAudit(): void
    {
        static::creating(function (Model $model) {

            if (auth()->check()) {

                $model->created_by ??= auth()->id();
                $model->updated_by ??= auth()->id();
            }
        });

        static::updating(function (Model $model) {

            if (auth()->check()) {

                $model->updated_by = auth()->id();
            }
        });

        static::deleting(function (Model $model) {

            if (
                auth()->check() &&
                ! $model->isForceDeleting()
            ) {

                $model->deleted_by = auth()->id();
            }
        });
    }
}
