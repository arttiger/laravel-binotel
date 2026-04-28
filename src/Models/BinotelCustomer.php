<?php

declare(strict_types=1);

namespace Binotel\Laravel\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property string $binotel_id
 * @property string $name
 * @property array<int,string> $numbers
 * @property string|null $email
 */
final class BinotelCustomer extends Model
{
    protected $guarded = [];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);

        $this->setTable((string) config('binotel.persistence.table_customers', 'binotel_customers'));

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
            'numbers' => 'array',
        ];
    }
}
