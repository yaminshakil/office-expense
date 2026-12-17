<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Fund extends Model
{
    use LogsActivity;

    protected $fillable = ['user_id', 'fund_date', 'amount', 'source', 'payment_method', 'note'];

    protected function casts(): array
    {
        return [
            'fund_date' => 'date',
            'amount' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getPaymentMethodLabelAttribute(): string
    {
        return Expense::PAYMENT_METHODS[$this->payment_method] ?? ucfirst($this->payment_method);
    }

    /**
     * Current cash balance: all money received minus all approved spending.
     */
    public static function balance(): float
    {
        return (float) self::sum('amount') - (float) Expense::approved()->sum('amount');
    }

    public function activityLabel(): string
    {
        return 'Fund #'.$this->getKey().' ('.taka($this->amount).' from '.$this->source.')';
    }
}
