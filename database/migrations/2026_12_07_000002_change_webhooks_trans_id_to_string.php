<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fingerspot started sending string trans_ids for realtime attlog webhooks
 * (e.g. "TID_<cloud_id>_<pin>_<yyyymmddhhii>"). The INT column made every
 * attlog webhook fail to insert, so no scans were recorded from 2026-10-29.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('webhooks', function (Blueprint $table) {
            $table->string('trans_id', 100)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('webhooks', function (Blueprint $table) {
            $table->integer('trans_id')->nullable()->change();
        });
    }
};
