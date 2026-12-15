<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('categories')
            ->whereNotNull('description')
            ->where(function ($query): void {
                $query->whereNull('body')->orWhere('body', '');
            })
            ->update([
                'body' => DB::raw('description'),
                'description' => null,
            ]);
    }

    public function down(): void
    {
        // Data move is intentionally not reversed.
    }
};
