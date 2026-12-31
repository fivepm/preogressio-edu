<?php

namespace App\Models;

use Database\Factories\MasterFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

#[Fillable([
    'name',
    'username',
    'password',
    'is_active',
])]
#[Hidden(['password'])]
class Master extends Authenticatable
{
    /** @use HasFactory<MasterFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function getRememberTokenName(): string
    {
        return '';
    }
}
