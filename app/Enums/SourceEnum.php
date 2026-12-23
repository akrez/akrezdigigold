<?php

namespace App\Enums;

enum SourceEnum
{
    use Enum;

    case DIGIKALA;
    case DIVAR;
    case SNAPSHOP;
    case TAPSISHOP;
    case WALLGOLD;
    case TECHNOGOLD;
    case TALASEA;
    case MELLIGOLD;
    case MILLIGOLD;
    case ECOGOLD;
    case TGJU;

    public function favicon(): string
    {
        return match ($this) {
            self::DIGIKALA => 'https://www.digikala.com/favicon.ico',
            self::DIVAR => 'https://divar.ir/favicon.ico',
            self::SNAPSHOP => 'https://snappshop.ir/favicon.ico',
            self::TAPSISHOP => 'https://tapsi.shop/favicon.ico',
            self::WALLGOLD => 'https://wallgold.ir/favicon.ico',
            self::TECHNOGOLD => 'https://technogold.gold/favicon.ico',
            self::TALASEA => 'https://talasea.ir/images/logos/logo192.png',
            self::MELLIGOLD => 'https://melligold.com/assets/icons/favicon32x32.png',
            self::MILLIGOLD => 'https://milli.gold/favicon.ico',
            self::ECOGOLD => 'https://ecogold.ir/favicon.ico',
            self::TGJU => 'https://www.tgju.org/favicon.ico',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::DIGIKALA => '#EF4056',
            self::DIVAR => '#A62626',
            self::SNAPSHOP => '#00BFA5',
            self::TAPSISHOP => '#FF5B35',
            self::WALLGOLD => '#D4AF37',
            self::TECHNOGOLD => '#1E40AF',
            self::TALASEA => '#00A896',
            self::MELLIGOLD => '#008F65',
            self::MILLIGOLD => '#2563EB',
            self::ECOGOLD => '#84A91D',
            self::TGJU => '#000000',
        };
    }

    public function resource()
    {
        return [
            'name' => $this->name,
            'trans' => $this->trans(),
            'favicon' => $this->favicon(),
            'color' => $this->color(),
        ];
    }
}
