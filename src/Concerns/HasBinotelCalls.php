<?php

declare(strict_types=1);

namespace Binotel\Laravel\Concerns;

use Binotel\Laravel\Models\BinotelCall;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Підключіть до моделі клієнта (Customer/Contact/Lead тощо).
 *
 * Передбачає, що у `binotel_calls` колонка `customer_id` посилається
 * на ID моделі, що використовує цей трейт.
 *
 * @mixin \Illuminate\Database\Eloquent\Model
 */
trait HasBinotelCalls
{
    public function binotelCalls(): HasMany
    {
        return $this->hasMany(BinotelCall::class, 'customer_id');
    }

    /**
     * @return HasMany<BinotelCall>
     */
    public function answeredBinotelCalls(): HasMany
    {
        return $this->binotelCalls()->where('billsec', '>', 0);
    }

    /**
     * @return HasMany<BinotelCall>
     */
    public function missedBinotelCalls(): HasMany
    {
        return $this->binotelCalls()
            ->where(fn ($q) => $q->whereNull('billsec')->orWhere('billsec', '=', 0));
    }

    public function lastBinotelCall(): ?BinotelCall
    {
        return $this->binotelCalls()->latest('start_time')->first();
    }
}
