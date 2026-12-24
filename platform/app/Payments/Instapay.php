<?php

namespace App\Payments;

use App\Models\Setting;

/** Where students send the money. The owner fills it in under "Payment instructions". */
class Instapay
{
    public const KEYS = ['instapay_name', 'instapay_address', 'instapay_phone', 'instapay_link', 'payment_note_en', 'payment_note_ar'];

    /** Students can pay online only once they have somewhere to send the money. */
    public static function isReady(): bool
    {
        return self::name() && (self::address() || self::phone() || self::link());
    }

    /** The name InstaPay shows before the student confirms the transfer. */
    public static function name(): ?string
    {
        return Setting::read('instapay_name');
    }

    public static function address(): ?string
    {
        return Setting::read('instapay_address');
    }

    public static function phone(): ?string
    {
        return Setting::read('instapay_phone');
    }

    public static function link(): ?string
    {
        return Setting::read('instapay_link');
    }

    public static function note(): ?string
    {
        return Setting::read('payment_note_'.app()->getLocale()) ?: Setting::read('payment_note_en') ?: Setting::read('payment_note_ar');
    }
}
