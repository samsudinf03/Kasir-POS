<?php

namespace App\Enums;

enum StockMovementType: string
{
    case IN = 'IN';
    case OUT = 'OUT';
    case ADJUSTMENT = 'ADJUSTMENT';
    case RETURN = 'RETURN';

    public function label(): string
    {
        return match ($this) {
            self::IN => 'Stok Masuk',
            self::OUT => 'Stok Keluar',
            self::ADJUSTMENT => 'Penyesuaian',
            self::RETURN => 'Retur / Pembatalan',
        };
    }
}
