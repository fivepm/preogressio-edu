<?php

namespace Tests\Unit;

use App\Support\QrCodeSvg;
use InvalidArgumentException;
use Tests\TestCase;

class QrCodeSvgTest extends TestCase
{
    public function test_renders_valid_svg_for_qris_emv_payload(): void
    {
        $qrisPayload = '00020101021226610014COM.GO-JEK.WWW01189360091431234567890210G1234567890303UMI51440014ID.CO.QRIS.WWW0215ID10200123456780303UMI52045812530336054061010005802ID5914PROGRESSIO EDU6007JAKARTA61051234062070703A016304ABCD';

        $svg = QrCodeSvg::render($qrisPayload);

        $this->assertStringStartsWith('<svg ', $svg);
        $this->assertStringContainsString('viewBox="0 0 ', $svg);
        $this->assertStringContainsString('<path d="', $svg);
        $this->assertStringEndsWith('</svg>', $svg);
    }

    public function test_matrix_has_valid_finder_patterns_for_short_and_long_payloads(): void
    {
        $shortMatrix = QrCodeSvg::encodeMatrix('HELLO-QRIS');
        $this->assertSame(21, count($shortMatrix));
        // Sudut kiri atas finder pattern (7x7 border gelap)
        $this->assertSame(1, $shortMatrix[0][0]);
        $this->assertSame(1, $shortMatrix[0][6]);
        $this->assertSame(1, $shortMatrix[6][0]);
        $this->assertSame(0, $shortMatrix[1][1]);
        $this->assertSame(1, $shortMatrix[3][3]);

        // Payload panjang (versi >= 10)
        $longMatrix = QrCodeSvg::encodeMatrix(str_repeat('0123456789ABCDEF', 20));
        $this->assertGreaterThanOrEqual(57, count($longMatrix));
        $this->assertSame(1, $longMatrix[0][0]);
        $this->assertSame(1, $longMatrix[count($longMatrix) - 8][8]); // Dark module wajib
    }

    public function test_throws_on_empty_data(): void
    {
        $this->expectException(InvalidArgumentException::class);
        QrCodeSvg::render('');
    }
}
