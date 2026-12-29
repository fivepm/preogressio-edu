<?php

namespace Tests\Feature;

use Tests\TestCase;

class ProgressioConfigTest extends TestCase
{
    public function test_progressio_config_structure_is_loaded(): void
    {
        $config = config('progressio');

        $this->assertIsArray($config);
        $this->assertArrayHasKey('turnstile', $config);
        $this->assertArrayHasKey('admin', $config);
        $this->assertArrayHasKey('operator', $config);

        $this->assertIsString(config('progressio.turnstile.site_key'));
        $this->assertIsString(config('progressio.turnstile.secret_key'));

        $this->assertIsString(config('progressio.admin.path'));
        $this->assertNotSame('', config('progressio.admin.path'));
        $this->assertStringStartsNotWith('/', config('progressio.admin.path'));
        $this->assertStringEndsNotWith('/', config('progressio.admin.path'));

        $this->assertIsString(config('progressio.admin.username'));
        $this->assertIsString(config('progressio.admin.password_hash'));

        $this->assertIsString(config('progressio.operator.path'));
        $this->assertNotSame('', config('progressio.operator.path'));
        $this->assertStringStartsNotWith('/', config('progressio.operator.path'));
        $this->assertStringEndsNotWith('/', config('progressio.operator.path'));
    }

    public function test_env_example_contains_phase_one_configuration_keys(): void
    {
        $contents = file_get_contents(base_path('.env.example'));

        $this->assertNotFalse($contents);

        $expectedEntries = [
            'TURNSTILE_SITE_KEY=1x00000000000000000000AA',
            'TURNSTILE_SECRET_KEY=1x0000000000000000000000000000000AA',
            'ADMIN_PATH=ganti-dengan-path-acak',
            'ADMIN_USERNAME=',
            "ADMIN_PASSWORD_HASH=''",
            'OPERATOR_PATH=ganti-dengan-path-acak-lain',
            'MAIL_MAILER=smtp',
            'MAIL_HOST=',
            'MAIL_PORT=',
            'MAIL_USERNAME=',
            'MAIL_PASSWORD=',
            'MAIL_FROM_ADDRESS=',
            'MAIL_FROM_NAME="Progressio Edu"',
        ];

        foreach ($expectedEntries as $entry) {
            $this->assertStringContainsString($entry, $contents);
        }
    }
}
