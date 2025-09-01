<?php
// app/Models/Order.php - CORREGIDO
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    // Estados constantes
    const STATUS_PENDING = 'pending';
    const STATUS_CONFIRMED = 'confirmed';
    const STATUS_READY = 'ready';
    const STATUS_COMPLETED = 'completed';
    const STATUS_CANCELLED = 'cancelled';

    // Estados de pago QR
    const PAYMENT_PENDING = 'pending';
    const PAYMENT_VERIFIED = 'verified';
    const PAYMENT_REJECTED = 'rejected';

    protected $fillable = [
        'order_number',
        'user_id',
        'total_amount',
        'status',
        'payment_method',           // ✅ AGREGADO
        'payment_status',
        'nit',                      // ✅ AGREGADO
        'nombre_factura',           // ✅ AGREGADO
        'comprobante_pago',         // ✅ AGREGADO
        'comentarios',              // ✅ AGREGADO
        'scheduled_for',
        'special_notes',
        'cancelled_at',             // ✅ AGREGADO
        'cancellation_reason',      // ✅ AGREGADO
        'payment_verified_at',      // ✅ AGREGADO
        'verified_by',              // ✅ AGREGADO
        'admin_notes'
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'scheduled_for' => 'datetime',
        'cancelled_at' => 'datetime',           // ✅ AGREGADO
        'payment_verified_at' => 'datetime',    // ✅ AGREGADO
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    // ✅ NUEVA RELACIÓN: Usuario que verificó el pago
    public function verifiedBy()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function getFormattedTotalAttribute()
    {
        return 'Bs. ' . number_format($this->total_amount, 2);
    }

    public static function generateOrderNumber()
    {
        return 'UPDS-' . date('Ymd') . '-' . str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
    }

    // ✅ NUEVO MÉTODO: URL del comprobante
    public function getComprobanteUrlAttribute()
    {
        return $this->comprobante_pago ? asset('storage/' . $this->comprobante_pago) : null;
    }

    // Scopes para diferentes estados
    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeConfirmed($query)
    {
        return $query->where('status', self::STATUS_CONFIRMED);
    }

    public function scopeReady($query)
    {
        return $query->where('status', self::STATUS_READY);
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', self::STATUS_COMPLETED);
    }

    // ✅ NUEVOS SCOPES para estado de pago
    public function scopePaymentPending($query)
    {
        return $query->where('payment_status', self::PAYMENT_PENDING);
    }

    public function scopePaymentVerified($query)
    {
        return $query->where('payment_status', self::PAYMENT_VERIFIED);
    }

    public function scopePaymentRejected($query)
    {
        return $query->where('payment_status', self::PAYMENT_REJECTED);
    }

    // Métodos de estado existentes
    public function isPending()
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isConfirmed()
    {
        return $this->status === self::STATUS_CONFIRMED;
    }

    public function isReady()
    {
        return $this->status === self::STATUS_READY;
    }

    public function isCompleted()
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function isCancelled()
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    // ✅ NUEVOS MÉTODOS para estado de pago
    public function isPaymentPending()
    {
        return $this->payment_status === self::PAYMENT_PENDING;
    }

    public function isPaymentVerified()
    {
        return $this->payment_status === self::PAYMENT_VERIFIED;
    }

    public function isPaymentRejected()
    {
        return $this->payment_status === self::PAYMENT_REJECTED;
    }

    // ✅ MÉTODO para verificar si se puede cancelar
    public function canBeCancelled()
    {
        return in_array($this->status, [self::STATUS_PENDING, self::STATUS_CONFIRMED]) 
               && !$this->isCancelled();
    }

    // ✅ MÉTODO para verificar si se puede modificar
    public function canBeModified()
    {
        if ($this->isCancelled() || $this->isCompleted()) {
            return false;
        }

        if ($this->scheduled_for) {
            return $this->scheduled_for->diffInMinutes(now()) > 30;
        }

        return $this->isPending();
    }

    // Método para obtener el color del estado
    public function getStatusColorAttribute()
    {
        $colors = [
            self::STATUS_PENDING => 'yellow',
            self::STATUS_CONFIRMED => 'blue',
            self::STATUS_READY => 'green',
            self::STATUS_COMPLETED => 'gray',
            self::STATUS_CANCELLED => 'red'
        ];

        return $colors[$this->status] ?? 'gray';
    }

    // Método para obtener el texto del estado
    public function getStatusTextAttribute()
    {
        $texts = [
            self::STATUS_PENDING => 'Pendiente',
            self::STATUS_CONFIRMED => 'En Preparación',
            self::STATUS_READY => 'Listo',
            self::STATUS_COMPLETED => 'Entregado',
            self::STATUS_CANCELLED => 'Cancelado'
        ];

        return $texts[$this->status] ?? 'Desconocido';
    }

    // ✅ NUEVOS MÉTODOS para colores y textos de pago
    public function getPaymentStatusColorAttribute()
    {
        $colors = [
            self::PAYMENT_PENDING => 'yellow',
            self::PAYMENT_VERIFIED => 'green',
            self::PAYMENT_REJECTED => 'red'
        ];

        return $colors[$this->payment_status] ?? 'gray';
    }

    public function getPaymentStatusTextAttribute()
    {
        $texts = [
            self::PAYMENT_PENDING => 'Pago Pendiente',
            self::PAYMENT_VERIFIED => 'Pago Verificado',
            self::PAYMENT_REJECTED => 'Pago Rechazado'
        ];

        return $texts[$this->payment_status] ?? 'Estado Desconocido';
    }

    // ✅ MÉTODO para obtener el ícono según el estado
    public function getStatusIconAttribute()
    {
        $icons = [
            self::STATUS_PENDING => '⏳',
            self::STATUS_CONFIRMED => '👨‍🍳',
            self::STATUS_READY => '✅',
            self::STATUS_COMPLETED => '🎉',
            self::STATUS_CANCELLED => '❌'
        ];

        return $icons[$this->status] ?? '❓';
    }
}