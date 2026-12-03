<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Convert legacy preset theme names to hex colors.
     */
    public function up(): void
    {
        $presets = [
            'ocean' => '#1e88e5',
            'forest' => '#2e7d32',
            'violet' => '#6a1b9a',
            'sunset' => '#ef6c00',
        ];

        foreach ($presets as $name => $hex) {
            DB::table('users')->where('color_theme', $name)->update(['color_theme' => $hex]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('color_theme')->default('#1e88e5')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('color_theme')->default('ocean')->change();
        });
    }
};
