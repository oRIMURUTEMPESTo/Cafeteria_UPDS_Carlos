<?php
// app/Models/MenuItem.php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MenuItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'price',
        'image',
        'available_quantity',
        'is_available',
        'is_vegetarian',
        'is_vegan',
        'preparation_time',
        'category_id'
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'is_available' => 'boolean',
        'is_vegetarian' => 'boolean',
        'is_vegan' => 'boolean',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function scopeAvailable($query)
    {
        return $query->where('is_available', true)->where('available_quantity', '>', 0);
    }

    public function getFormattedPriceAttribute()
    {
        return 'Bs. ' . number_format($this->price, 2);
    }
    public function isLowStock()
    {
        return $this->available_quantity <= 5 && $this->is_available;
    }

    public function getStockStatusAttribute()
    {
        if (!$this->is_available) return 'agotado';
        if ($this->available_quantity <= 5) return 'bajo';
        if ($this->available_quantity <= 10) return 'medio';
        return 'alto';
    }
}