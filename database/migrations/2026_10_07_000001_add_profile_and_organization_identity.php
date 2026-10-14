<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('nickname', 60)->nullable();
            $table->string('phone', 25)->nullable();
            $table->text('bio')->nullable();
            $table->string('photo_path')->nullable();
        });
        Schema::create('organization_settings', function (Blueprint $table) {
            $table->id();
            $table->string('logo_path')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organization_settings');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['nickname', 'phone', 'bio', 'photo_path']));
    }
};
