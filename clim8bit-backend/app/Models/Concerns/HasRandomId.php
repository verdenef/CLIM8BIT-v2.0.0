<?php

namespace App\Models\Concerns;

/**
 * Assigns a random integer key instead of relying on auto-increment.
 *
 * On Vercel every server instance has its own SQLite file, so auto-increment
 * would hand the same id to different records. Ids are also Firestore document
 * names, so a repeated id would overwrite somebody else's data.
 * The upper bound keeps ids exact when JavaScript reads them as numbers.
 */
trait HasRandomId
{
    protected static function bootHasRandomId(): void
    {
        static::creating(function ($model) {
            $model->{$model->getKeyName()} ??= random_int(10 ** 12, 2 ** 53 - 1);
        });
    }

    public function getIncrementing(): bool
    {
        return false;
    }
}
