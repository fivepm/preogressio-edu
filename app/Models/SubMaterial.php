<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'subtest',
    'name',
])]
class SubMaterial extends Model
{
    public const SUBTEST_TWK = 'twk';

    public const SUBTEST_TIU = 'tiu';

    public const SUBTEST_TKP = 'tkp';

    /**
     * @var list<string>
     */
    public const SUBTESTS = [
        self::SUBTEST_TWK,
        self::SUBTEST_TIU,
        self::SUBTEST_TKP,
    ];

    /**
     * @var array<string, int>
     */
    public const REQUIRED_COUNTS = [
        self::SUBTEST_TWK => 30,
        self::SUBTEST_TIU => 35,
        self::SUBTEST_TKP => 45,
    ];

    /**
     * @var array<string, array{0: int, 1: int}>
     */
    public const POSITION_RANGES = [
        self::SUBTEST_TWK => [1, 30],
        self::SUBTEST_TIU => [31, 65],
        self::SUBTEST_TKP => [66, 110],
    ];

    /**
     * @return HasMany<Question, $this>
     */
    public function questions(): HasMany
    {
        return $this->hasMany(Question::class, 'sub_material_id');
    }

    public function subtestLabel(): string
    {
        return self::labelForSubtest($this->subtest);
    }

    public static function labelForSubtest(string $subtest): string
    {
        return match ($subtest) {
            self::SUBTEST_TWK => 'TWK',
            self::SUBTEST_TIU => 'TIU',
            self::SUBTEST_TKP => 'TKP',
            default => strtoupper($subtest),
        };
    }
}
