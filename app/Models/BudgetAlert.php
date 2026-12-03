<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'budget_id', 'alert_type', 'percentage', 'sent_at'])]
class BudgetAlert extends Model
{
    /** @use HasFactory<\Database\Factories\BudgetAlertFactory> */
    use HasFactory;

    public const TYPE_THRESHOLD_REACHED = 'threshold_reached';

    public const TYPE_EXCEEDED = 'exceeded';

    public const TYPE_DAILY_REMINDER = 'daily_reminder';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'percentage' => 'decimal:2',
            'sent_at' => 'date',
        ];
    }

    /**
     * Get the user that owns the alert.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the budget that the alert belongs to.
     */
    public function budget(): BelongsTo
    {
        return $this->belongsTo(Budget::class);
    }
}
