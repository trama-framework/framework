<?php

declare(strict_types=1);

namespace Trama\Screen\Piece;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Contracts\Translation\Translator;
use IntlDateFormatter;
use Trama\Data\Environment;

/**
 * How a date is written for a person: a day, or a day and its hour. The
 * language of the application says the format, through what PHP knows of
 * each language. Two optional variables of the environment replace it,
 * written with the letters of format() of PHP: TRAMA_DATE_FORMAT for a day
 * and TRAMA_DATETIME_FORMAT for a day and its hour.
 *
 * A date is written as it is: its day and its hour are the ones it has, in
 * its own offset. Nothing is converted here.
 *
 * Relative to now, a date is written by Carbon in the language of the
 * application, "1 day ago", at the moment it is drawn.
 *
 * @internal
 */
final readonly class DateText
{
    /** The variable of the environment that replaces the format of a day. */
    public const string DAY_FORMAT = 'TRAMA_DATE_FORMAT';

    /** The variable of the environment that replaces the format of a day and its hour. */
    public const string DAY_AND_HOUR_FORMAT = 'TRAMA_DATETIME_FORMAT';

    public function __construct(
        private Environment $environment,
        private Translator $translator,
    ) {}

    /** The one of the application, for a piece that is built with no services. */
    public static function ofTheApplication(): self
    {
        return app(self::class);
    }

    /** The day of a date: "Dec 14, 2026" in English. */
    public function day(DateTimeImmutable $date): string
    {
        $letters = $this->environment->nullableString(self::DAY_FORMAT);

        return $letters !== null ? $date->format($letters) : $this->inTheLanguage($date, IntlDateFormatter::NONE, 'Y-m-d');
    }

    /** The day of a date and its hour: "Dec 14, 2026, 7:45 AM" in English. */
    public function dayAndHour(DateTimeImmutable $date): string
    {
        $letters = $this->environment->nullableString(self::DAY_AND_HOUR_FORMAT);

        return $letters !== null ? $date->format($letters) : $this->inTheLanguage($date, IntlDateFormatter::SHORT, 'Y-m-d H:i');
    }

    /**
     * The date relative to now, at the moment it is asked, in the language
     * of the application: "5 hours ago", "in 2 days", "just now". A day,
     * with no hour, is told in days from today, in the time zone of the
     * application: "today", "yesterday", "3 days ago".
     *
     * @param  bool  $withHour  whether the date is an instant, with its hour, or a day
     */
    public function relative(DateTimeImmutable $date, bool $withHour): string
    {
        $locale = $this->translator->getLocale();

        if ($withHour) {
            return self::inLanguage(CarbonImmutable::instance($date), $locale)->diffForHumans(options: CarbonInterface::JUST_NOW);
        }

        $zone = new DateTimeZone(date_default_timezone_get());
        $today = self::inLanguage(CarbonImmutable::now($zone)->startOfDay(), $locale);
        $day = CarbonImmutable::createFromFormat('!Y-m-d', $date->format('Y-m-d'), $zone);

        if (! $day instanceof CarbonImmutable) {
            return $this->day($date);
        }

        if ($day->equalTo($today)) {
            return $today->translate('diff_today');
        }

        return self::inLanguage($day, $locale)->diffForHumans($today, ['syntax' => CarbonInterface::DIFF_RELATIVE_TO_NOW, 'options' => CarbonInterface::ONE_DAY_WORDS]);
    }

    /** The same date, written by Carbon in a language. */
    private static function inLanguage(CarbonImmutable $date, string $locale): CarbonImmutable
    {
        $written = $date->locale($locale);

        return $written instanceof CarbonImmutable ? $written : $date;
    }

    /**
     * The date as the language of the application writes it: its day in the
     * medium style, and its hour, when asked, in the short one. Written in
     * the offset the date has, so neither its day nor its hour moves.
     *
     * @param  string  $otherwise  the letters it is written with where PHP cannot write it in that language
     */
    private function inTheLanguage(DateTimeImmutable $date, int $hour, string $otherwise): string
    {
        $text = new IntlDateFormatter($this->translator->getLocale(), IntlDateFormatter::MEDIUM, $hour, 'GMT'.$date->format('P'))->format($date);

        return is_string($text) ? $text : $date->format($otherwise);
    }
}
