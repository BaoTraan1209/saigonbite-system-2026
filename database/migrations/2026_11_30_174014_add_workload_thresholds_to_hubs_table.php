<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hubs', function (Blueprint $table) {

            $table->unsignedTinyInteger('quiet_threshold')
                ->default(30)
                ->after('capacity');

            $table->unsignedTinyInteger('busy_threshold')
                ->default(90)
                ->after('quiet_threshold');

        });
    }

    public function down(): void
    {
        Schema::table('hubs', function (Blueprint $table) {

            $table->dropColumn([
                'quiet_threshold',
                'busy_threshold'
            ]);

        });
    }
};