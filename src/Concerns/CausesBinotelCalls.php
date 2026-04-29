<?php

declare(strict_types=1);

namespace Binotel\Laravel\Concerns;

use Binotel\Laravel\Models\BinotelCall;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Підключіть до моделі співробітника (User/Employee/Manager тощо).
 *
 * Передбачає, що у `binotel_calls` колонка `employee_id` посилається
 * на ID моделі, яка використовує цей трейт.
 *
 * @mixin \Illuminate\Database\Eloquent\Model
 */
trait CausesBinotelCalls
{
    public function binotelCalls(): HasMany
    {
        return $this->hasMany(BinotelCall::class, 'employee_id');
    }

    /**
     * @return HasMany<BinotelCall>
     */
    public function binotelCallsToday(): HasMany
    {
        return $this->binotelCalls()->whereDate('start_time', Carbon::today());
    }

    /**
     * @return HasMany<BinotelCall>
     */
    public function binotelCallsBetween(Carbon|\DateTimeInterface $from, Carbon|\DateTimeInterface $to): HasMany
    {
        return $this->binotelCalls()->whereBetween('start_time', [$from, $to]);
    }
}
