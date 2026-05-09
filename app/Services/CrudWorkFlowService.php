<?php

namespace App\Services;

use App\Support\WorkflowStatus;
use Illuminate\Database\Eloquent\Model;

class CrudWorkFlowService
{
    /**
     * CREATE / UPDATE
     * SAVE
     */
    public static function save(array $data): array
    {
        $data['status'] = WorkflowStatus::SAVED;

        $data['previous_status'] = null;

        return $data;
    }

    /**
     * CREATE / UPDATE
     * SAVE AS DRAFT
     */
    public static function draft(array $data): array
    {
        $data['status'] = WorkflowStatus::DRAFT;

        return $data;
    }

    /**
     * DELETE
     */
    public static function delete(Model $model): void
    {
        $model->previous_status = $model->status;
        $model->status = WorkflowStatus::DELETED;
        $model->deleted_by = auth()->id();
        $model->deleted_at = now();

        $model->save();

        $model->delete();
    }

    /**
     * RESTORE
     */
    public static function restore(Model $model): void
    {
        $model->restore();

        $model->status = $model->previous_status;
        $model->previous_status = null;
        $model->restored_at = now();
        $model->restored_by = auth()->id();

        $model->save();
    }

    /**
     * DUPLICATE
     * Returns array data for creating a copy
     */
    public static function duplicate(Model $model): array
    {
        $data = $model->toArray();

        unset(
            $data['id'],
            $data['created_at'],
            $data['updated_at'],
            $data['deleted_at'],
            $data['created_by'],
            $data['updated_by'],
            $data['deleted_by'],
            $data['restored_at'],
            $data['restored_by'],
            $data['status'],
            $data['previous_status'],
        );

        return $data;
    }

    /**
     * CHECK CAN SAVE DRAFT
     */
    public static function canSaveDraft(?Model $model): bool
    {
        if (! $model) {
            return true;
        }

        return $model->status !== WorkflowStatus::SAVED;
    }

    /**
     * CHECK CAN EDIT
     */
    public static function canEdit(Model $model): bool
    {
        return $model->status !== WorkflowStatus::DELETED;
    }

    /**
     * CHECK CAN DUPLICATE
     */
    public static function canDuplicate(Model $model): bool
    {
        return $model->status !== WorkflowStatus::DELETED;
    }
}
