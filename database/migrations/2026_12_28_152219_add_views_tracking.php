<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['categories', 'post_categories', 'pages', 'brands'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->unsignedBigInteger('views')->default(0);
            });
        }

        Schema::create('page_views', function (Blueprint $table) {
            $table->id();
            $table->morphs('viewable');
            $table->date('viewed_on');
            $table->unsignedBigInteger('views')->default(0);
            $table->timestamps();

            $table->unique(['viewable_type', 'viewable_id', 'viewed_on'], 'page_views_unique_daily');
            $table->index('viewed_on');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_views');

        foreach (['categories', 'post_categories', 'pages', 'brands'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropColumn('views');
            });
        }
    }
};
