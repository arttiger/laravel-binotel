<?php

declare(strict_types=1);

namespace Binotel\Laravel\Models;

use Binotel\Laravel\Data\Enums\Disposition;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Окремий запис historyData (учасники дзвінка).
 *
 * @property int $binotel_call_id
 * @property string|null $internal_number
 * @property int|null $employee_id
 * @property int|null $waitsec
 * @property int|null $billsec
 * @property Disposition|null $disposition
 */
final class BinotelCallHistory extends Model
{
    public $timestamps = false;
    protected $guarded = [];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);

        $this->setTable((string) config('binotel.persistence.table_call_history', 'binotel_call_history'));

        if ($connection = config('binotel.persistence.connection')) {
            $this->setConnection((string) $connection);
        }
    }

    /**
     * @return array<string,string>
     */
    protected function casts(): array
    {
        return [
            'waitsec'     => 'integer',
            'billsec'     => 'integer',
            'disposition' => Disposition::class,
        ];
    }

    public function binotelCall(): BelongsTo
    {
        return $this->belongsTo(BinotelCall::class, 'binotel_call_id');
    }

    public function employee(): BelongsTo
    {
        $class = config('binotel.persistence.employee_class');

        return $this->belongsTo($class ?: BinotelCall::class, 'employee_id');
    }
}
