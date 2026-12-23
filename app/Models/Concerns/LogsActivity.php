<?php

namespace App\Models\Concerns;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;

/**
 * Records created/updated/deleted events of a model in the activity log,
 * with old → new values for updates.
 */
trait LogsActivity
{
    public static function bootLogsActivity(): void
    {
        static::created(function (Model $model) {
            ActivityLog::record('created', self::englishLabel($model).' created', $model, $model->activityValues($model->getAttributes()));
        });

        static::updated(function (Model $model) {
            $changes = [];
            foreach ($model->getChanges() as $key => $new) {
                if (in_array($key, $model->activityIgnored(), true)) {
                    continue;
                }
                $changes[$key] = ['old' => $model->getOriginal($key), 'new' => $new];
            }
            if (! $changes) {
                return;
            }

            // Approval decisions get their own action so they are easy to find.
            $action = 'updated';
            if (isset($changes['status']) && in_array($changes['status']['new'], ['approved', 'rejected'], true)) {
                $action = $changes['status']['new'];
            }

            ActivityLog::record($action, self::englishLabel($model).' '.$action, $model, self::normalise($changes));
        });

        static::deleted(function (Model $model) {
            ActivityLog::record('deleted', self::englishLabel($model).' deleted', $model, $model->activityValues($model->getOriginal()));
        });
    }

    /** The log is stored in English and translated when shown (see ActivityLog). */
    private static function englishLabel(Model $model): string
    {
        return in_locale('en', fn () => $model->activityLabel());
    }

    /** Short human label, e.g. "Expense #12 (৳ 500.00)". Override per model if needed. */
    public function activityLabel(): string
    {
        return class_basename($this).' #'.$this->getKey();
    }

    /** Attributes never written to the log. */
    public function activityIgnored(): array
    {
        return ['updated_at', 'created_at', 'password', 'remember_token'];
    }

    private function activityValues(array $attributes): array
    {
        $values = [];
        foreach ($attributes as $key => $value) {
            if (! in_array($key, $this->activityIgnored(), true) && $key !== $this->getKeyName() && $value !== null) {
                $values[$key] = ['old' => null, 'new' => $value];
            }
        }

        return self::normalise($values);
    }

    /** Make dates/decimals stable for JSON. */
    private static function normalise(array $changes): array
    {
        return array_map(fn ($c) => array_map(
            fn ($v) => $v instanceof \DateTimeInterface ? $v->format('Y-m-d H:i:s') : (is_bool($v) ? (int) $v : $v),
            $c
        ), $changes);
    }
}
