<?php

/**
 * @author Doğan GÖKÇE <iletisim@dogangokce.com>
 * @project Bipanel CMS API
 * @description Bu dosya, API paketinin gereksinim duyduğu veritabanı tablolarının oluşturulması veya güncellenmesi işlemlerini sağlar.
 */
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('user_settings')) {
            return;
        }

        Schema::create('user_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('user_type', 50); // müşteri, yönetici vb.
            $table->unsignedBigInteger('user_id');
            $table->string('key', 100); // 'biometric_enabled', 'notifications' gibi ayar anahtarı
            $table->json('value'); // JSON olarak saklanan ayar değeri
            $table->timestamps();

            $table->unique(['user_type', 'user_id', 'key']);
            $table->index(['user_type', 'user_id']);
            $table->index('key');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_settings');
    }
};


