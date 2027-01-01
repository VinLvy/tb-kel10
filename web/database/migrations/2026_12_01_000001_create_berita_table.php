<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('berita', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('judul', 160);
            $table->string('slug', 180)->unique();
            $table->string('kategori', 40)->default('Kampus')->index();
            $table->string('ringkasan', 300);
            $table->text('isi');
            $table->string('status', 16)->default('terbit')->index();
            $table->string('foto_path', 255)->nullable();
            $table->string('foto_nama', 120)->nullable();
            $table->string('foto_mime', 80)->nullable();
            $table->timestamp('diterbitkan_pada')->nullable()->index();
            $table->timestamps();

            $table->index(['status', 'diterbitkan_pada']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('berita');
    }
};
