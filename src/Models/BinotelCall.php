<?php

declare(strict_types=1);

namespace Binotel\Laravel\Models;

use Binotel\Laravel\Data\Enums\Disposition;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Зберігається лише при увімкненій config('binotel.persistence.enabled').
 *
 * @property string $general_call_id
 * @property string|null $call_id
 * @property int $call_type
 * @property \Illuminate\Support\Carbon $start_time
 * @property string|null $external_number
 * @property string|null $internal_number
 * @property Disposition|null $disposition
 * @property int|null $waitsec
 * @property int|null $billsec
 * @property int|null $customer_id
 * @property int|null $employee_id
 * @property int|null $pbx_id
 * @property array<string,mixed>|null $payload
 */
final class BinotelCall extends Model
{
    protected $guarded = [];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);

        $this->setTable((string) config('binotel.persistence.table_calls', 'binotel_calls'));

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
            'start_time'  => 'datetime',
            'payload'     => 'array',
            'call_type'   => 'integer',
            'waitsec'     => 'integer',
            'billsec'     => 'integer',
            'is_new_call' => 'boolean',
            'disposition' => Disposition::class,
        ];
    }

    public function customer(): BelongsTo
    {
        $class = config('binotel.persistence.customer_class');

        return $this->belongsTo($class ?: self::class, 'customer_id');
    }

    public function employee(): BelongsTo
    {
        $class = config('binotel.persistence.employee_class');

        return $this->belongsTo($class ?: self::class, 'employee_id');
    }

    public function pbx(): BelongsTo
    {
        $class = config('binotel.persistence.pbx_class');

        return $this->belongsTo($class ?: self::class, 'pbx_id');
    }

    public function history(): HasMany
    {
        return $this->hasMany(BinotelCallHistory::class, 'binotel_call_id');
    }
}
