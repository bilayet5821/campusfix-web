<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('issue_status_histories', function (Blueprint $table): void {
            $table->boolean('is_public')->default(false)->after('note')->index();
        });
    }

    public function down(): void
    {
        Schema::table('issue_status_histories', function (Blueprint $table): void {
            $table->dropIndex(['is_public']);
            $table->dropColumn('is_public');
        });
    }
};
