<?php

namespace App\Enums;

enum BusinessCurrency: string
{
    case BDT = 'BDT';
    case AED = 'AED';
    case SAR = 'SAR';
    case QAR = 'QAR';
    case KWD = 'KWD';
    case BHD = 'BHD';
    case OMR = 'OMR';

    public function label(): string
    {
        return match ($this) {
            self::BDT => 'Bangladesh Taka',
            self::AED => 'UAE Dirham',
            self::SAR => 'Saudi Riyal',
            self::QAR => 'Qatari Riyal',
            self::KWD => 'Kuwaiti Dinar',
            self::BHD => 'Bahraini Dinar',
            self::OMR => 'Omani Rial',
        };
    }

    /**
     * @return array<int, array{
     *     label: string,
     *     value: string
     * }>
     */
    public static function options(): array
    {
        return array_map(
            static fn (self $currency): array => [
                'label' => sprintf(
                    '%s — %s',
                    $currency->value,
                    $currency->label(),
                ),
                'value' => $currency->value,
            ],
            self::cases(),
        );
    }
}