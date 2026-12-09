<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jobs', function (Blueprint $table) {
            $table->string('image_url')->nullable();
            $table->string('image_public_id')->nullable();
        });

        Schema::table('applications', function (Blueprint $table) {
            $table->string('resume_public_id')->nullable();
        });

        Schema::table('companies', function (Blueprint $table) {
            $table->string('logo_public_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('jobs', function (Blueprint $table) {
            $table->dropColumn(['image_url', 'image_public_id']);
        });

        Schema::table('applications', function (Blueprint $table) {
            $table->dropColumn('resume_public_id');
        });

        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn('logo_public_id');
        });
    }
};
