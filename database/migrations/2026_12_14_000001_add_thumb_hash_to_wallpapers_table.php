<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wallpapers', function (Blueprint $table): void {
            $table->string('thumb_hash', 64)->nullable()->after('download_url');
        });
    }

    public function down(): void
    {
        Schema::table('wallpapers', function (Blueprint $table): void {
            $table->dropColumn('thumb_hash');
        });
    }
};
