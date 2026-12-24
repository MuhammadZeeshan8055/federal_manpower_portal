<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('cnic', 30)->nullable()->unique()->after('email');
            $table->json('phones')->nullable()->after('cnic');
            $table->string('photo_path')->nullable()->after('phones');
            $table->string('pcc_path')->nullable()->after('photo_path');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['cnic']);
            $table->dropColumn(['cnic', 'phones', 'photo_path', 'pcc_path']);
        });
    }
};
