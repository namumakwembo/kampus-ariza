<?php

namespace App\Enums;

enum ReportStatus: string
{
    case Pending = 'pending';
    case Received = 'received';
    case Handled = 'handled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Beklemede',
            self::Received => 'Teslim Alındı',
            self::Handled => 'Tamamlandı',
        };
    }

    public function next(): ?self
    {
        return match ($this) {
            self::Pending => self::Received,
            self::Received => self::Handled,
            self::Handled => null,
        };
    }
}
