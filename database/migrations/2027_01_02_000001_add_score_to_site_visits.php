<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The invisible reCAPTCHA score of each daily visitor (null = the page's script never ran: a bot most likely).
     */
    public function up(): void
    {
        Schema::table('site_visits', function (Blueprint $table) {
            $table->decimal('score', 3, 2)->nullable()->after('referrer');
            $table->string('device', 60)->nullable()->after('score');
        });
    }

    public function down(): void
    {
        Schema::table('site_visits', function (Blueprint $table) {
            $table->dropColumn(['score', 'device']);
        });
    }
};
