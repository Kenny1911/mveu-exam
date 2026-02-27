<?php

declare(strict_types=1);

namespace App\Entity;

enum OrderStatus: string
{
    case NEW = 'new';
    case APPROVE = 'approve';
    case COMPLETE = 'complete';

    public function title(): string
    {
        return match ($this) {
            self::NEW => 'Новая',
            self::APPROVE => 'Банкет назначен',
            self::COMPLETE => 'Банкет завершен',
        };
    }
}
