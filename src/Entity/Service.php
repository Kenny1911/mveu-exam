<?php

declare(strict_types=1);

namespace App\Entity;

enum Service: string
{
    case HALL = 'hall';
    case RESTAURANT = 'restaurant';
    case SUMMER_TERRACE = 'summer_terrace';
    case ENCLOSED_TERRACE = 'enclosed_terrace';

    public function title(): string
    {
        return match ($this) {
            self::HALL => 'Зал',
            self::RESTAURANT => 'Ресторан',
            self::SUMMER_TERRACE => 'Летняя веранда',
            self::ENCLOSED_TERRACE => 'Закрытая веранда',
        };
    }
}
