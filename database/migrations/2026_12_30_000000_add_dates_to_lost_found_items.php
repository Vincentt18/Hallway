<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * When an item was lost or found (helps the owner recognise it), and when it was handed back.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lost_found_items', function (Blueprint $table) {
            $table->date('happened_on')->nullable()->after('location');
            $table->timestamp('claimed_at')->nullable()->after('happened_on');
        });
    }

    public function down(): void
    {
        Schema::table('lost_found_items', function (Blueprint $table) {
            $table->dropColumn(['happened_on', 'claimed_at']);
        });
    }
};
