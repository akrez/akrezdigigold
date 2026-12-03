<?php

namespace App\Enums;

enum SourceEnum
{
    use Enum;

    case DIGIKALA;
    case SNAPSHOP;
    case WALLGOLD;
    case TECHNOGOLD;
    case TALASEA;
    case MELLIGOLD;
    case MILLIGOLD;
    case ECOGOLD;

    public function favicon(): string
    {
        return match ($this) {
            self::DIGIKALA => 'https://www.digikala.com/android-icon-192x192.png',
            self::SNAPSHOP => 'https://snappshop.ir/favicon.ico',
            self::WALLGOLD => 'https://wallgold.ir/icons/favicon-96x96.png',
            self::TECHNOGOLD => 'https://technogold.gold/favicon.ico',
            self::TALASEA => 'https://talasea.ir/favicon.ico',
            self::MELLIGOLD => 'https://melligold.com/assets/icons/favicon.png',
            self::MILLIGOLD => 'https://milli.gold/favicon.ico',
            self::ECOGOLD => 'https://ecogold.ir/favicon.ico',
        };
    }

    public function resource()
    {
        return [
            'name' => $this->name,
            'trans' => $this->trans(),
            'favicon' => $this->favicon(),
        ];
    }
}
