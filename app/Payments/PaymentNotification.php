<?php

namespace App\Payments;

/** Hasil normalisasi webhook / status dari payment gateway. */
final class PaymentNotification
{
    public const PAID = 'paid';
    public const PENDING = 'pending';
    public const EXPIRED = 'expired';
    public const FAILED = 'failed';
    public const REFUNDED = 'refunded';

    public function __construct(
        public readonly string $gateway,
        public readonly string $eventKey,
        public readonly ?string $invoiceNumber,
        public readonly string $status,
        public readonly ?int $amount,
        public readonly ?string $gatewayRef,
        public readonly array $raw,
    ) {}
}
