<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vendor extends Model
{
    use LogsActivity;

    protected $fillable = ['name', 'contact_person', 'phone', 'email', 'address', 'note', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function recurringExpenses(): HasMany
    {
        return $this->hasMany(RecurringExpense::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Link a free-text "paid to" value to a vendor by name (case-insensitive).
     * Returns [vendor_id, paid_to] ready to store on an expense.
     */
    public static function resolvePayee(?string $paidTo): array
    {
        $paidTo = $paidTo !== null ? trim($paidTo) : null;
        if ($paidTo === null || $paidTo === '') {
            return ['vendor_id' => null, 'paid_to' => null];
        }

        $vendor = self::whereRaw('LOWER(name) = ?', [mb_strtolower($paidTo)])->first();

        return ['vendor_id' => $vendor?->id, 'paid_to' => $vendor?->name ?? $paidTo];
    }

    public function activityLabel(): string
    {
        return 'Vendor "'.$this->name.'"';
    }
}
