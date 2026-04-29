<?php

declare(strict_types=1);

namespace Binotel\Laravel\Data\Enums;

/**
 * Стани/результати дзвінка від Binotel.
 *
 * Усі значення взяті з офіційної таблиці `doc.html` секції `#disposition`
 * (Коды состояния звонка). Порядок і написання збережено як в API
 * (зокрема, `NOANSWER` без пробілу, `VM` без розгортання у `VOICEMAIL`).
 *
 * Якщо Binotel колись пришле невідоме значення — Disposition::fromMixed()
 * поверне Disposition::Other; це безпечно, ваш код не зламається.
 */
enum Disposition: string
{
    /** Успішний дзвінок. */
    case Answer = 'ANSWER';

    /** Успішний дзвінок, який було переведено. */
    case Transfer = 'TRANSFER';

    /** Дзвінок іще триває. */
    case Online = 'ONLINE';

    /** Зайнято. */
    case Busy = 'BUSY';

    /** Нема відповіді. */
    case NoAnswer = 'NOANSWER';

    /** Дзвінок було скасовано до з'єднання. */
    case Cancel = 'CANCEL';

    /** Неуспішний (мережеві проблеми). */
    case Congestion = 'CONGESTION';

    /** Неуспішний (канал недоступний). */
    case ChanUnavail = 'CHANUNAVAIL';

    /** Голосова пошта без повідомлення. */
    case VM = 'VM';

    /** Голосова пошта з повідомленням. */
    case VMSuccess = 'VM-SUCCESS';

    /** SMS — на відправці. */
    case SmsSending = 'SMS-SENDING';

    /** SMS — успішно відправлено. */
    case SmsSuccess = 'SMS-SUCCESS';

    /** SMS — не відправлено. */
    case SmsFailed = 'SMS-FAILED';

    /** Факс — успішно прийнято. */
    case Success = 'SUCCESS';

    /** Факс — не прийнято. */
    case Failed = 'FAILED';

    /**
     * Порожнє значення — поки `disposition` не виставлено
     * (трапляється при стрімингу `online-calls`).
     */
    case Empty = '';

    /**
     * Будь-яке невідоме значення з API. Не існує в Binotel самостійно —
     * це наш fallback щоб не падати при зміні API.
     */
    case Other = '__OTHER__';

    public static function fromMixed(mixed $value): self
    {
        $value = is_string($value) ? $value : '';

        return self::tryFrom($value) ?? self::Other;
    }

    /**
     * Дзвінок успішно відбувся (хтось взяв слухавку).
     */
    public function isAnswered(): bool
    {
        return in_array(
            $this,
            [
                self::Answer,
                self::Transfer,
                self::Online,
                self::Success,
            ],
            strict: true,
        );
    }

    /**
     * Дзвінок завершився, але без розмови.
     */
    public function isMissed(): bool
    {
        return in_array(
            $this,
            [
                self::NoAnswer,
                self::Busy,
                self::Cancel,
                self::Congestion,
                self::ChanUnavail,
                self::Failed,
            ],
            strict: true,
        );
    }
}
