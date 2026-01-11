<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Deal extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'account_id',
        'name',
        'amount',
        'stage',
        'status',
        'closed_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'closed_at' => 'datetime',
        ];
    }

    /**
     * Get the account that owns this deal.
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /**
     * Get all sales data associated with this deal.
     */
    public function salesData(): HasMany
    {
        return $this->hasMany(SalesData::class);
    }

    /**
     * Scope to get only open deals.
     */
    public function scopeOpen($query)
    {
        return $query->where('status', 'open')
            ->whereNull('deleted_at');
    }

    /**
     * Scope to get only closed deals.
     */
    public function scopeClosed($query)
    {
        return $query->where('status', 'closed')
            ->whereNotNull('closed_at')
            ->whereNull('deleted_at');
    }
}
