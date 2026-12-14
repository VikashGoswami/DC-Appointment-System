<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class DateHelper
{
    /**
     * @var array<int, string>
     */
    private const HINDI_MONTHS = [
        1 => 'जनवरी',
        2 => 'फ़रवरी',
        3 => 'मार्च',
        4 => 'अप्रैल',
        5 => 'मई',
        6 => 'जून',
        7 => 'जुलाई',
        8 => 'अगस्त',
        9 => 'सितम्बर',
        10 => 'अक्टूबर',
        11 => 'नवम्बर',
        12 => 'दिसम्बर',
    ];

    public static function formatDate(CarbonInterface|string|null $date, ?string $locale = null): string
    {
        if ($date === null) {
            return '';
        }

        $carbon = $date instanceof CarbonInterface
            ? CarbonImmutable::instance($date)->setTimezone('Asia/Kolkata')
            : CarbonImmutable::parse($date, 'Asia/Kolkata');

        $locale ??= app()->getLocale();

        if ($locale === 'hi') {
            $month = self::HINDI_MONTHS[$carbon->month] ?? $carbon->format('M');

            return $carbon->format('d').' '.$month.' '.$carbon->format('Y');
        }

        return $carbon->format('d M Y');
    }

    public static function formatTime(?string $time): string
    {
        if ($time === null || $time === '') {
            return '';
        }

        $format = strlen($time) === 5 ? 'H:i' : 'H:i:s';

        return CarbonImmutable::createFromFormat($format, $time, 'Asia/Kolkata')->format('h:i A');
    }

    public static function formatSlotRange(string $start, string $end): string
    {
        return self::formatTime($start).' - '.self::formatTime($end);
    }
}
