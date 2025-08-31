<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // ✅ Campos nuevos para pago QR (sin duplicar los ya existentes)
            if (!Schema::hasColumn('orders', 'payment_method')) {
                $table->string('payment_method')->default('qr')->after('status');
            }

            if (!Schema::hasColumn('orders', 'nit')) {
                $table->string('nit')->nullable()->after('payment_method');
            }

            if (!Schema::hasColumn('orders', 'nombre_factura')) {
                $table->string('nombre_factura')->nullable()->after('nit');
            }

            if (!Schema::hasColumn('orders', 'comprobante_pago')) {
                $table->string('comprobante_pago')->nullable()->after('nombre_factura');
            }

            if (!Schema::hasColumn('orders', 'comentarios')) {
                $table->text('comentarios')->nullable()->after('comprobante_pago');
            }

            // ✅ Campos adicionales para cancelación
            if (!Schema::hasColumn('orders', 'cancelled_at')) {
                $table->timestamp('cancelled_at')->nullable()->after('comentarios');
            }

            if (!Schema::hasColumn('orders', 'cancellation_reason')) {
                $table->string('cancellation_reason')->nullable()->after('cancelled_at');
            }

            // ✅ Timestamps para el pago
            if (!Schema::hasColumn('orders', 'payment_verified_at')) {
                $table->timestamp('payment_verified_at')->nullable()->after('cancellation_reason');
            }

            if (!Schema::hasColumn('orders', 'verified_by')) {
                $table->foreignId('verified_by')->nullable()->constrained('users')->after('payment_verified_at');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // 🔻 Eliminamos los campos añadidos
            if (Schema::hasColumn('orders', 'verified_by')) {
                $table->dropForeign(['verified_by']);
            }

            $table->dropColumn([
                'payment_method',
                'nit',
                'nombre_factura',
                'comprobante_pago',
                'comentarios',
                'cancelled_at',
                'cancellation_reason',
                'payment_verified_at',
                'verified_by'
            ]);
        });
    }
};
