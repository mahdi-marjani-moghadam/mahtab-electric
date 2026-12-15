<?php

use App\Models\MenuItem;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('menu_items', 'parent_id')) {
            Schema::table('menu_items', function (Blueprint $table) {
                $table->foreignId('parent_id')->nullable()->after('id')->constrained('menu_items')->nullOnDelete();
            });
        }

        MenuItem::seedMissingChildren();
    }

    public function down(): void
    {
        if (Schema::hasColumn('menu_items', 'parent_id')) {
            Schema::table('menu_items', function (Blueprint $table) {
                $table->dropConstrainedForeignId('parent_id');
            });
        }
    }
};
