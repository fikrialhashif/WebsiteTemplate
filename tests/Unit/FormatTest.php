<?php

namespace Tests\Unit;

use App\Support\Format;
use PHPUnit\Framework\TestCase;

class FormatTest extends TestCase
{
    public function test_bytes_are_formatted_with_binary_units(): void
    {
        $this->assertSame('0 B', Format::bytes(0));
        $this->assertSame('512 B', Format::bytes(512));
        $this->assertSame('2,0 KB', Format::bytes(2048));
        $this->assertSame('1,5 MB', Format::bytes(1572864));
        $this->assertSame('1.024,0 TB', Format::bytes(1024 ** 5));
    }
}
