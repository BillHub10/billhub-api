<?php

namespace App\Models;

use App\Traits\Filterable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HelpDeskPromoter extends Model
{
    use Filterable;
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'help_desk_promoter';

    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * Mass assignable attributes.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'help_desk_id',
        'promoter_id',
    ];

    /**
     * Get the help desk associated with this promoter.
     *
     * @return BelongsTo
     */
    public function helpDesk(): BelongsTo
    {
        return $this->belongsTo(HelpDesk::class, 'help_desk_id');
    }

    /**
     * Get the user (promoter) associated with this entry.
     *
     * @return BelongsTo
     */
    public function promoter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'promoter_id');
    }
}
