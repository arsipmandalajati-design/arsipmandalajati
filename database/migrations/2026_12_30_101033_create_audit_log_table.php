<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable(); // Dibuat nullable jika aksi dilakukan sistem/guest
            $table->string('role_name')->nullable();
            $table->string('modul');
            $table->string('aksi');
            $table->unsignedBigInteger('target_id')->nullable(); // Gunakan string('target_id') jika ID target bisa berupa UUID/teks
            $table->string('ip_address', 45)->nullable(); // Panjang 45 mendukung IPv4 & IPv6
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};