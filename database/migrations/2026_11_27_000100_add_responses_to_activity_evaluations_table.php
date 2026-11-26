<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The public evaluation form now follows the official F-CES-004
 * Training Evaluation Form (2026-11-27). The section answers are kept as one
 * JSON document so the form can grow without a column per question; the
 * existing `satisfaction` column remains the computed headline score used by
 * the activity aggregates.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activity_evaluations', function (Blueprint $table) {
            $table->json('responses')->nullable()->after('comments');
        });
    }

    public function down(): void
    {
        Schema::table('activity_evaluations', function (Blueprint $table) {
            $table->dropColumn('responses');
        });
    }
};
