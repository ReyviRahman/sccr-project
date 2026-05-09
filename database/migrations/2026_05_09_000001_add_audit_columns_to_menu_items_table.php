<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menu_items', function (Blueprint $table) {
            $table->unsignedBigInteger('created_by')->nullable()->after('updated_at');
            $table->unsignedBigInteger('updated_by')->nullable()->after('created_by');
            $table->unsignedBigInteger('deleted_by')->nullable()->after('deleted_at');
            $table->timestamp('restored_at')->nullable()->after('deleted_by');
            $table->unsignedBigInteger('restored_by')->nullable()->after('restored_at');
            $table->enum('status', ['draft', 'saved', 'deleted'])->default('draft')->after('restored_by');
            $table->string('previous_status')->nullable()->after('status');
            $table->text('notes')->nullable()->after('previous_status');
        });

        DB::table('menu_items')->whereNull('deleted_at')->update(['status' => 'saved']);
    }

    public function down(): void
    {
        Schema::table('menu_items', function (Blueprint $table) {
            $table->dropColumn([
                'created_by',
                'updated_by',
                'deleted_by',
                'restored_at',
                'restored_by',
                'status',
                'previous_status',
                'notes',
            ]);
        });
    }
};
