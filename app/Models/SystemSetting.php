<?php
// app/Models/SystemSetting.php (ARCHIVO COMPLETO)
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SystemSetting extends Model
{
    use HasFactory;
    
    protected $fillable = ['key', 'value'];
    
    // MEJORADO: Con caché para mejor rendimiento
    public static function get($key, $default = null)
    {
        return cache()->remember("system_setting_{$key}", 3600, function () use ($key, $default) {
            $setting = self::where('key', $key)->first();
            return $setting ? $setting->value : $default;
        });
    }
    
    public static function set($key, $value)
    {
        // MEJORADO: Limpiar caché al actualizar
        cache()->forget("system_setting_{$key}");
        
        return self::updateOrCreate(['key' => $key], ['value' => $value]);
    }
    
    // NUEVO: Método para obtener configuraciones múltiples
    public static function getMultiple(array $keys)
    {
        $settings = [];
        foreach ($keys as $key => $default) {
            $settings[is_numeric($key) ? $default : $key] = self::get(
                is_numeric($key) ? $default : $key, 
                is_numeric($key) ? null : $default
            );
        }
        return $settings;
    }
}