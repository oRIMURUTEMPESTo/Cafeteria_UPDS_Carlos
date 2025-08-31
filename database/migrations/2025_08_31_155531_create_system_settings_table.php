<?php
// database/migrations/xxxx_create_system_settings_table.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value');
            $table->string('description')->nullable();
            $table->timestamps();
        });

        // MEJORADO: Insertar configuraciones por defecto
        \App\Models\SystemSetting::insert([
            [
                'key' => 'orders_enabled',
                'value' => '1',
                'description' => 'Habilitar/deshabilitar recepción de pedidos',
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'key' => 'low_stock_alerts_enabled',
                'value' => '1',
                'description' => 'Habilitar alertas de stock bajo',
                'created_at' => now(),
                'updated_at' => now()
            ]
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('system_settings');
    }
};