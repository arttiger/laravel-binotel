<?php

declare(strict_types=1);

namespace Binotel\Laravel\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Зберігається лише при увімкненій config('binotel.persistence.enabled').
 *
 * @property string $general_call_id
 * @property string|null $call_id
 * @property int $call_type
 * @property \Illuminate\Support\Carbon $start_time
 * @property string|null $external_number
 * @property string|null $internal_number
 * @property string|null $disposition
 * @property int|null $waitsec
 * @property int|null $billsec
 * @property array<string,mixed> $payload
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
            'start_time' => 'datetime',
            'payload'    => 'array',
            'call_type'  => 'integer',
            'waitsec'    => 'integer',
            'billsec'    => 'integer',
        ];
    }
}
