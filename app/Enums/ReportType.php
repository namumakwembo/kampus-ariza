<?php

namespace App\Enums;

enum ReportType: string
{
    case Fault = 'fault';
    case Request = 'request';

    public function label(): string
    {
        return match ($this) {
            self::Fault => 'Arıza',
            self::Request => 'Talep',
        };
    }
}
