<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class AtlasReferenceTest extends TestCase
{
    public function test_atlas_reference_file_contains_expected_text(): void
    {
        $path = __DIR__ . '/../../ATLAS_REFERENCE_TEST.md';

        $this->assertFileExists($path);
        $this->assertSame(['Atlas reference test successful.'], file($path, FILE_IGNORE_NEW_LINES));
    }
}
