<?php

namespace App\Models;

use App\Traits\Filterable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IndustryCreditCycle extends Model
{
    use Filterable;
    use HasFactory;
    use HasUuids;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'industry_credit_cycles';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'industry_id',
        'period',
        'credit_limit',
        'credit_used',
        'credit_available',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period' => 'date',
            'credit_limit' => 'decimal:2',
            'credit_used' => 'decimal:2',
            'credit_available' => 'decimal:2',
        ];
    }

    /**
     * Industry.
     *
     * @return BelongsTo
     */
    public function industry(): BelongsTo
    {
        return $this->belongsTo(Industry::class, 'industry_id', 'id');
    }

    /**
     * Credit movements.
     *
     * @return HasMany
     */
    public function movements(): HasMany
    {
        return $this->hasMany(IndustryCreditTransaction::class, 'industry_credit_cycle_id', 'id');
    }

    /**
     * Get or create current month cycle.
     *
     * @param Industry $industry
     * @return self
     */
    public static function currentFor(Industry $industry): self
    {
        $period = now()->startOfMonth()->toDateString();

        return static::firstOrCreate(
            [
                'industry_id' => $industry->id,
                'period' => $period,
            ],
            [
                'credit_limit' => $industry->credit,
                'credit_used' => 0,
                'credit_available' => $industry->credit,
            ]
        );
    }
}
