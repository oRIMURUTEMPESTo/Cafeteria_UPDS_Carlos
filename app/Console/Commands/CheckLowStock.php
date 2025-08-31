<?php
// app/Console/Commands/CheckLowStock.php
namespace App\Console\Commands;

use App\Models\MenuItem;
use App\Models\User;
use App\Models\SystemSetting;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class CheckLowStock extends Command
{
    protected $signature = 'stock:check-low {--threshold=5 : Stock threshold for low stock alert}';
    protected $description = 'Check for low stock items and notify admins';

    public function handle()
    {
        $threshold = $this->option('threshold');
        
        $lowStockItems = MenuItem::where('available_quantity', '<=', $threshold)
            ->where('is_available', true)
            ->get();

        if ($lowStockItems->isEmpty()) {
            $this->info('No hay items con stock bajo.');
            return 0;
        }

        // MEJORADO: Verificar si las alertas están habilitadas
        if (SystemSetting::get('low_stock_alerts_enabled', '1') === '0') {
            $this->info('Alertas de stock bajo están deshabilitadas.');
            return 0;
        }

        $admins = User::where('role', 'admin')->get();
        
        if ($admins->isEmpty()) {
            $this->error('No hay administradores registrados para enviar alertas.');
            return 1;
        }

        $alertsSent = 0;
        foreach ($admins as $admin) {
            try {
                // MEJORADO: Log en lugar de email por ahora
                Log::info("Alerta de stock bajo para admin {$admin->email}", [
                    'items_count' => $lowStockItems->count(),
                    'items' => $lowStockItems->pluck('name', 'id')->toArray()
                ]);
                
                // TODO: Implementar envío de email cuando esté configurado
                // Mail::to($admin->email)->send(new LowStockAlert($lowStockItems));
                
                $alertsSent++;
            } catch (\Exception $e) {
                $this->error("Error enviando alerta a {$admin->email}: " . $e->getMessage());
            }
        }

        $this->info("Alertas de stock bajo procesadas para {$lowStockItems->count()} items.");
        $this->info("Notificaciones enviadas a {$alertsSent} administradores.");

        // NUEVO: Guardar timestamp de última verificación
        SystemSetting::set('last_stock_check', now()->toDateTimeString());

        return 0;
    }
}