<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'order_id',
    'method',
    'bank_code',
    'ref',
    'va_number',
    'qris_data',
    'checkout_url',
    'provider_status',
    'raw_response',
])]
class Payment extends Model
{
    public const METHOD_VA = 'va';

    public const METHOD_QRIS = 'qris';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'raw_response' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function methodLabel(): string
    {
        if ($this->method === self::METHOD_VA) {
            $bank = $this->bank_code ? strtoupper($this->bank_code) : 'Bank';

            return "Virtual Account {$bank}";
        }

        return 'QRIS';
    }
}
