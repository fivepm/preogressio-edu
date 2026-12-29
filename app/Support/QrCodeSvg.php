<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Generator QR Code SVG standar ISO/IEC 18004 (Byte mode, ECC Level M, Versi 1-20)
 * tanpa dependensi pihak ketiga.
 */
class QrCodeSvg
{
    /**
     * Tabel konfigurasi ECC Level M per versi:
     * [totalCodewords, ecPerBlock, g1Blocks, g1DataCodewords, g2Blocks, g2DataCodewords]
     *
     * @var array<int, array{0: int, 1: int, 2: int, 3: int, 4: int, 5: int}>
     */
    private const VERSION_M_TABLE = [
        1 => [26, 10, 1, 16, 0, 0],
        2 => [44, 16, 1, 28, 0, 0],
        3 => [70, 26, 1, 44, 0, 0],
        4 => [100, 18, 2, 32, 0, 0],
        5 => [134, 24, 2, 43, 0, 0],
        6 => [172, 16, 4, 27, 0, 0],
        7 => [196, 18, 4, 31, 0, 0],
        8 => [242, 22, 2, 38, 2, 39],
        9 => [292, 22, 3, 36, 2, 37],
        10 => [346, 26, 4, 43, 1, 44],
        11 => [404, 30, 1, 50, 4, 51],
        12 => [466, 22, 6, 36, 2, 37],
        13 => [532, 22, 8, 37, 1, 38],
        14 => [581, 24, 4, 40, 5, 41],
        15 => [655, 24, 5, 41, 5, 42],
        16 => [733, 28, 7, 45, 3, 46],
        17 => [815, 28, 10, 46, 1, 47],
        18 => [901, 26, 9, 43, 4, 44],
        19 => [991, 26, 3, 44, 11, 45],
        20 => [1085, 26, 3, 41, 13, 42],
    ];

    /**
     * Koordinat pusat alignment pattern per versi.
     *
     * @var array<int, list<int>>
     */
    private const ALIGNMENT_CENTERS = [
        1 => [],
        2 => [6, 18],
        3 => [6, 22],
        4 => [6, 26],
        5 => [6, 30],
        6 => [6, 34],
        7 => [6, 22, 38],
        8 => [6, 24, 42],
        9 => [6, 26, 46],
        10 => [6, 28, 50],
        11 => [6, 30, 54],
        12 => [6, 32, 58],
        13 => [6, 34, 62],
        14 => [6, 26, 46, 66],
        15 => [6, 26, 48, 70],
        16 => [6, 26, 50, 74],
        17 => [6, 30, 54, 78],
        18 => [6, 30, 56, 82],
        19 => [6, 30, 58, 86],
        20 => [6, 34, 62, 90],
    ];

    public static function render(string $data, int $quietZone = 4): string
    {
        $matrix = self::encodeMatrix($data);
        $size = count($matrix);
        $viewSize = $size + ($quietZone * 2);

        $pathParts = [];
        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                if ($matrix[$y][$x] === 1) {
                    $px = $x + $quietZone;
                    $py = $y + $quietZone;
                    $pathParts[] = "M{$px},{$py}h1v1h-1z";
                }
            }
        }

        $path = implode('', $pathParts);

        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %d %d" role="img" aria-label="Kode QRIS Pembayaran" shape-rendering="crispEdges" class="h-full w-full"><rect width="100%%" height="100%%" fill="#FFFFFF"/><path d="%s" fill="#000000"/></svg>',
            $viewSize,
            $viewSize,
            $path,
        );
    }

    /**
     * @return list<list<int>>
     */
    public static function encodeMatrix(string $data): array
    {
        $bytes = array_values(unpack('C*', $data) ?: []);
        $byteLen = count($bytes);

        if ($byteLen === 0) {
            throw new InvalidArgumentException('Data QR tidak boleh kosong.');
        }

        $version = self::selectVersion($byteLen);
        $size = ($version * 4) + 17;
        $codewords = self::buildCodewords($bytes, $version);

        $modules = array_fill(0, $size, array_fill(0, $size, 0));
        $isFunction = array_fill(0, $size, array_fill(0, $size, false));

        self::drawFunctionPatterns($modules, $isFunction, $version, $size);
        self::placeDataBits($modules, $isFunction, $codewords, $size);

        $bestMask = 0;
        $bestPenalty = PHP_INT_MAX;
        $bestMatrix = $modules;

        for ($mask = 0; $mask < 8; $mask++) {
            $candidate = $modules;
            self::applyMask($candidate, $isFunction, $mask, $size);
            self::drawFormatBits($candidate, $mask, $size);
            $penalty = self::calculatePenalty($candidate, $size);

            if ($penalty < $bestPenalty) {
                $bestPenalty = $penalty;
                $bestMask = $mask;
                $bestMatrix = $candidate;
            }
        }

        self::drawFormatBits($bestMatrix, $bestMask, $size);

        return $bestMatrix;
    }

    private static function selectVersion(int $byteLen): int
    {
        foreach (self::VERSION_M_TABLE as $version => $spec) {
            $dataCodewords = ($spec[2] * $spec[3]) + ($spec[4] * $spec[5]);
            $countBits = $version <= 9 ? 8 : 16;
            $requiredBits = 4 + $countBits + ($byteLen * 8);

            if ($requiredBits <= ($dataCodewords * 8)) {
                return $version;
            }
        }

        throw new InvalidArgumentException('Data QR terlalu panjang untuk versi 1-20.');
    }

    /**
     * @param  list<int>  $bytes
     * @return list<int>
     */
    private static function buildCodewords(array $bytes, int $version): array
    {
        $spec = self::VERSION_M_TABLE[$version];
        [$totalCodewords, $ecPerBlock, $g1Blocks, $g1DataLen, $g2Blocks, $g2DataLen] = $spec;
        $totalDataCodewords = ($g1Blocks * $g1DataLen) + ($g2Blocks * $g2DataLen);

        $bits = [];
        // Mode Byte = 0100
        self::appendBits($bits, 0b0100, 4);
        // Panjang karakter (8 bit untuk v1-9, 16 bit untuk v10-20)
        self::appendBits($bits, count($bytes), $version <= 9 ? 8 : 16);
        foreach ($bytes as $byte) {
            self::appendBits($bits, $byte, 8);
        }

        $maxDataBits = $totalDataCodewords * 8;
        $terminatorLen = min(4, $maxDataBits - count($bits));
        self::appendBits($bits, 0, $terminatorLen);

        while ((count($bits) % 8) !== 0) {
            $bits[] = 0;
        }

        $dataCodewords = [];
        for ($i = 0; $i < count($bits); $i += 8) {
            $val = 0;
            for ($b = 0; $b < 8; $b++) {
                $val = ($val << 1) | $bits[$i + $b];
            }
            $dataCodewords[] = $val;
        }

        $padBytes = [0xEC, 0x11];
        $padIndex = 0;
        while (count($dataCodewords) < $totalDataCodewords) {
            $dataCodewords[] = $padBytes[$padIndex % 2];
            $padIndex++;
        }

        $dataBlocks = [];
        $ecBlocks = [];
        $offset = 0;
        $generator = self::rsGeneratorPoly($ecPerBlock);

        for ($b = 0; $b < $g1Blocks; $b++) {
            $block = array_slice($dataCodewords, $offset, $g1DataLen);
            $offset += $g1DataLen;
            $dataBlocks[] = $block;
            $ecBlocks[] = self::rsComputeRemainder($block, $generator);
        }

        for ($b = 0; $b < $g2Blocks; $b++) {
            $block = array_slice($dataCodewords, $offset, $g2DataLen);
            $offset += $g2DataLen;
            $dataBlocks[] = $block;
            $ecBlocks[] = self::rsComputeRemainder($block, $generator);
        }

        $result = [];
        $maxBlockLen = max($g1DataLen, $g2DataLen);
        for ($i = 0; $i < $maxBlockLen; $i++) {
            foreach ($dataBlocks as $block) {
                if (isset($block[$i])) {
                    $result[] = $block[$i];
                }
            }
        }

        for ($i = 0; $i < $ecPerBlock; $i++) {
            foreach ($ecBlocks as $ecBlock) {
                $result[] = $ecBlock[$i];
            }
        }

        return array_slice($result, 0, $totalCodewords);
    }

    /**
     * @param  list<int>  $bits
     */
    private static function appendBits(array &$bits, int $value, int $length): void
    {
        for ($i = $length - 1; $i >= 0; $i--) {
            $bits[] = ($value >> $i) & 1;
        }
    }

    /**
     * @return list<int>
     */
    private static function rsGeneratorPoly(int $degree): array
    {
        $poly = [1];
        $root = 1;

        for ($i = 0; $i < $degree; $i++) {
            $next = array_fill(0, count($poly) + 1, 0);
            foreach ($poly as $j => $coef) {
                $next[$j] ^= $coef;
                $next[$j + 1] ^= self::gfMultiply($coef, $root);
            }
            $poly = $next;
            $root = self::gfMultiply($root, 2);
        }

        return $poly;
    }

    /**
     * @param  list<int>  $data
     * @param  list<int>  $generator
     * @return list<int>
     */
    private static function rsComputeRemainder(array $data, array $generator): array
    {
        $ecLen = count($generator) - 1;
        $remainder = array_fill(0, $ecLen, 0);

        foreach ($data as $byte) {
            $factor = $byte ^ array_shift($remainder);
            $remainder[] = 0;
            for ($i = 0; $i < $ecLen; $i++) {
                $remainder[$i] ^= self::gfMultiply($generator[$i + 1], $factor);
            }
        }

        return $remainder;
    }

    private static function gfMultiply(int $a, int $b): int
    {
        $res = 0;
        for ($i = 0; $i < 8; $i++) {
            if (($b & 1) !== 0) {
                $res ^= $a;
            }
            $carry = ($a & 0x80) !== 0;
            $a = ($a << 1) & 0xFF;
            if ($carry) {
                $a ^= 0x1D;
            }
            $b >>= 1;
        }

        return $res;
    }

    /**
     * @param  list<list<int>>  $modules
     * @param  list<list<bool>>  $isFunction
     */
    private static function drawFunctionPatterns(array &$modules, array &$isFunction, int $version, int $size): void
    {
        // Timing patterns
        for ($i = 0; $i < $size; $i++) {
            self::setFunctionModule($modules, $isFunction, 6, $i, ($i % 2) === 0 ? 1 : 0);
            self::setFunctionModule($modules, $isFunction, $i, 6, ($i % 2) === 0 ? 1 : 0);
        }

        // 3 Finder patterns + separator
        self::drawFinderPattern($modules, $isFunction, 3, 3, $size);
        self::drawFinderPattern($modules, $isFunction, $size - 4, 3, $size);
        self::drawFinderPattern($modules, $isFunction, 3, $size - 4, $size);

        // Alignment patterns
        $centers = self::ALIGNMENT_CENTERS[$version];
        $lastIdx = count($centers) - 1;
        foreach ($centers as $iy => $cy) {
            foreach ($centers as $ix => $cx) {
                if (($ix === 0 && $iy === 0) || ($ix === 0 && $iy === $lastIdx) || ($ix === $lastIdx && $iy === 0)) {
                    continue;
                }
                self::drawAlignmentPattern($modules, $isFunction, $cx, $cy);
            }
        }

        // Reserve format info areas (diisi ulang setelah mask dipilih)
        for ($i = 0; $i <= 5; $i++) {
            self::setFunctionModule($modules, $isFunction, 8, $i, 0);
            self::setFunctionModule($modules, $isFunction, $i, 8, 0);
        }
        self::setFunctionModule($modules, $isFunction, 8, 7, 0);
        self::setFunctionModule($modules, $isFunction, 8, 8, 0);
        self::setFunctionModule($modules, $isFunction, 7, 8, 0);

        for ($i = 0; $i < 8; $i++) {
            self::setFunctionModule($modules, $isFunction, $size - 1 - $i, 8, 0);
        }
        for ($i = 0; $i < 7; $i++) {
            self::setFunctionModule($modules, $isFunction, 8, $size - 1 - $i, 0);
        }

        // Dark module wajib
        self::setFunctionModule($modules, $isFunction, 8, $size - 8, 1);

        // Version information (untuk versi >= 7)
        if ($version >= 7) {
            self::drawVersionBits($modules, $isFunction, $version, $size);
        }
    }

    /**
     * @param  list<list<int>>  $modules
     * @param  list<list<bool>>  $isFunction
     */
    private static function drawFinderPattern(array &$modules, array &$isFunction, int $cx, int $cy, int $size): void
    {
        for ($dy = -4; $dy <= 4; $dy++) {
            for ($dx = -4; $dx <= 4; $dx++) {
                $x = $cx + $dx;
                $y = $cy + $dy;
                if ($x < 0 || $x >= $size || $y < 0 || $y >= $size) {
                    continue;
                }
                $dist = max(abs($dx), abs($dy));
                $isDark = ($dist !== 2 && $dist !== 4) ? 1 : 0;
                self::setFunctionModule($modules, $isFunction, $x, $y, $isDark);
            }
        }
    }

    /**
     * @param  list<list<int>>  $modules
     * @param  list<list<bool>>  $isFunction
     */
    private static function drawAlignmentPattern(array &$modules, array &$isFunction, int $cx, int $cy): void
    {
        for ($dy = -2; $dy <= 2; $dy++) {
            for ($dx = -2; $dx <= 2; $dx++) {
                $dist = max(abs($dx), abs($dy));
                $isDark = ($dist !== 1) ? 1 : 0;
                self::setFunctionModule($modules, $isFunction, $cx + $dx, $cy + $dy, $isDark);
            }
        }
    }

    /**
     * @param  list<list<int>>  $modules
     * @param  list<list<bool>>  $isFunction
     */
    private static function drawVersionBits(array &$modules, array &$isFunction, int $version, int $size): void
    {
        $rem = $version;
        for ($i = 0; $i < 12; $i++) {
            $rem = ($rem << 1) ^ ((($rem >> 11) & 1) * 0x1F25);
        }
        $bits = ($version << 12) | $rem;

        for ($i = 0; $i < 18; $i++) {
            $bit = ($bits >> $i) & 1;
            $a = $size - 11 + ($i % 3);
            $b = intdiv($i, 3);
            self::setFunctionModule($modules, $isFunction, $a, $b, $bit);
            self::setFunctionModule($modules, $isFunction, $b, $a, $bit);
        }
    }

    /**
     * @param  list<list<int>>  $modules
     */
    private static function drawFormatBits(array &$modules, int $mask, int $size): void
    {
        // ECC Level M = 00
        $data = (0b00 << 3) | $mask;
        $rem = $data;
        for ($i = 0; $i < 10; $i++) {
            $rem = ($rem << 1) ^ ((($rem >> 9) & 1) * 0x537);
        }
        $bits = (($data << 10) | $rem) ^ 0x5412;

        // Sekitar finder kiri atas
        for ($i = 0; $i <= 5; $i++) {
            $modules[$i][8] = ($bits >> $i) & 1;
        }
        $modules[7][8] = ($bits >> 6) & 1;
        $modules[8][8] = ($bits >> 7) & 1;
        $modules[8][7] = ($bits >> 8) & 1;
        for ($i = 9; $i < 15; $i++) {
            $modules[8][14 - $i] = ($bits >> $i) & 1;
        }

        // Sekitar finder kanan atas & kiri bawah
        for ($i = 0; $i < 8; $i++) {
            $modules[8][$size - 1 - $i] = ($bits >> $i) & 1;
        }
        for ($i = 8; $i < 15; $i++) {
            $modules[$size - 15 + $i][8] = ($bits >> $i) & 1;
        }
        $modules[$size - 8][8] = 1;
    }

    /**
     * @param  list<list<int>>  $modules
     * @param  list<list<bool>>  $isFunction
     * @param  list<int>  $codewords
     */
    private static function placeDataBits(array &$modules, array $isFunction, array $codewords, int $size): void
    {
        $bitIndex = 0;
        $totalBits = count($codewords) * 8;
        $upward = true;

        for ($right = $size - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }

            for ($vert = 0; $vert < $size; $vert++) {
                $y = $upward ? ($size - 1 - $vert) : $vert;

                for ($j = 0; $j < 2; $j++) {
                    $x = $right - $j;
                    if ($isFunction[$y][$x]) {
                        continue;
                    }

                    $bit = 0;
                    if ($bitIndex < $totalBits) {
                        $bit = ($codewords[intdiv($bitIndex, 8)] >> (7 - ($bitIndex % 8))) & 1;
                        $bitIndex++;
                    }
                    $modules[$y][$x] = $bit;
                }
            }

            $upward = ! $upward;
        }
    }

    /**
     * @param  list<list<int>>  $modules
     * @param  list<list<bool>>  $isFunction
     */
    private static function applyMask(array &$modules, array $isFunction, int $mask, int $size): void
    {
        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                if ($isFunction[$y][$x]) {
                    continue;
                }

                $invert = match ($mask) {
                    0 => (($x + $y) % 2) === 0,
                    1 => ($y % 2) === 0,
                    2 => ($x % 3) === 0,
                    3 => (($x + $y) % 3) === 0,
                    4 => ((intdiv($y, 2) + intdiv($x, 3)) % 2) === 0,
                    5 => ((($x * $y) % 2) + (($x * $y) % 3)) === 0,
                    6 => (((($x * $y) % 2) + (($x * $y) % 3)) % 2) === 0,
                    default => (((($x + $y) % 2) + (($x * $y) % 3)) % 2) === 0,
                };

                if ($invert) {
                    $modules[$y][$x] ^= 1;
                }
            }
        }
    }

    /**
     * @param  list<list<int>>  $modules
     */
    private static function calculatePenalty(array $modules, int $size): int
    {
        $penalty = 0;

        // N1: 5+ modul warna sama berurutan per baris dan kolom
        for ($y = 0; $y < $size; $y++) {
            $runColor = $modules[$y][0];
            $runLen = 1;
            for ($x = 1; $x < $size; $x++) {
                if ($modules[$y][$x] === $runColor) {
                    $runLen++;
                } else {
                    if ($runLen >= 5) {
                        $penalty += 3 + ($runLen - 5);
                    }
                    $runColor = $modules[$y][$x];
                    $runLen = 1;
                }
            }
            if ($runLen >= 5) {
                $penalty += 3 + ($runLen - 5);
            }
        }

        for ($x = 0; $x < $size; $x++) {
            $runColor = $modules[0][$x];
            $runLen = 1;
            for ($y = 1; $y < $size; $y++) {
                if ($modules[$y][$x] === $runColor) {
                    $runLen++;
                } else {
                    if ($runLen >= 5) {
                        $penalty += 3 + ($runLen - 5);
                    }
                    $runColor = $modules[$y][$x];
                    $runLen = 1;
                }
            }
            if ($runLen >= 5) {
                $penalty += 3 + ($runLen - 5);
            }
        }

        // N2: blok 2x2 warna sama
        for ($y = 0; $y < $size - 1; $y++) {
            for ($x = 0; $x < $size - 1; $x++) {
                $c = $modules[$y][$x];
                if ($c === $modules[$y][$x + 1] && $c === $modules[$y + 1][$x] && $c === $modules[$y + 1][$x + 1]) {
                    $penalty += 3;
                }
            }
        }

        // N4: keseimbangan rasio gelap/terang
        $darkCount = 0;
        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                $darkCount += $modules[$y][$x];
            }
        }
        $total = $size * $size;
        $k = intdiv(abs(($darkCount * 20) - ($total * 10)) + $total - 1, $total) - 1;
        $penalty += max(0, $k) * 10;

        return $penalty;
    }

    /**
     * @param  list<list<int>>  $modules
     * @param  list<list<bool>>  $isFunction
     */
    private static function setFunctionModule(array &$modules, array &$isFunction, int $x, int $y, int $val): void
    {
        $modules[$y][$x] = $val;
        $isFunction[$y][$x] = true;
    }
}
