<?php

declare(strict_types=1);

namespace Binotel\Laravel\Concerns;

use Binotel\Laravel\Models\BinotelCall;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Підключіть до моделі PBX-номера (якщо ви моделюєте телефонні лінії як сутності).
 *
 * Передбачає, що у `binotel_calls` колонка `pbx_id` посилається
 * на ID моделі, яка використовує цей трейт.
 *
 * @mixin \Illuminate\Database\Eloquent\Model
 */
trait ReceivesBinotelCalls
{
    public function binotelCalls(): HasMany
    {
        return $this->hasMany(BinotelCall::class, 'pbx_id');
    }
}
