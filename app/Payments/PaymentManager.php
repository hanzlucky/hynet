<?php

namespace App\Payments;

use InvalidArgumentException;

class PaymentManager
{
    public function gateway(?string $name = null): PaymentGateway
    {
        $name ??= config('hynet.payment.default');

        return match ($name) {
            'midtrans' => new MidtransGateway(config('hynet.payment.midtrans')),
            'lynk' => new LynkGateway(config('hynet.payment.lynk')),
            default => throw new InvalidArgumentException("Payment gateway [{$name}] tidak dikenal"),
        };
    }
}
