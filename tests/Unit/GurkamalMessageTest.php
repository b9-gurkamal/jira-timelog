<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class GurkamalMessageTest extends TestCase
{
    public function test_gurkamal_message_file_has_expected_content(): void
    {
        $messagePath = dirname(__DIR__, 2).'/gurkamal.txt';

        $this->assertFileExists($messagePath);
        $this->assertSame('This is Gurkamal.', trim(file_get_contents($messagePath)));
    }
}
