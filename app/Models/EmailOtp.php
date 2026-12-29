<?php

namespace App\Models;

use Database\Factories\EmailOtpFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'purpose',
    'code_hash',
    'expires_at',
    'attempts',
    'last_sent_at',
])]
#[Hidden(['code_hash'])]
class EmailOtp extends Model
{
    /** @use HasFactory<EmailOtpFactory> */
    use HasFactory;

    public const PURPOSE_VERIFY = 'verify';

    public const PURPOSE_RESET = 'reset';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'attempts' => 'integer',
            'last_sent_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
