<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Accepted = 'accepted';
    case Preparing = 'preparing';
    case Ready = 'ready';
    case Served = 'served';
    case Cancelled = 'cancelled';

    public function isAwaitingPreparation(): bool
    {
        return $this === self::Pending || $this === self::Accepted;
    }

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'รอรับออเดอร์',
            self::Accepted => 'รับออเดอร์แล้ว',
            self::Preparing => 'กำลังเตรียม',
            self::Ready => 'พร้อมเสิร์ฟ',
            self::Served => 'เสิร์ฟแล้ว',
            self::Cancelled => 'ยกเลิกแล้ว',
        };
    }

    public function next(): ?self
    {
        return match ($this) {
            self::Pending => self::Accepted,
            self::Accepted => self::Preparing,
            self::Preparing => self::Ready,
            self::Ready => self::Served,
            self::Served, self::Cancelled => null,
        };
    }

    public function pickupLabel(): string
    {
        return match ($this) {
            self::Ready => 'พร้อมรับที่ร้าน',
            self::Served => 'รับอาหารแล้ว',
            default => $this->label(),
        };
    }
}
