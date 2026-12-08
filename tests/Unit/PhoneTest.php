<?php

namespace Tests\Unit;

use App\Support\Phone;
use PHPUnit\Framework\TestCase;

class PhoneTest extends TestCase
{
    public function test_normalizes_kenyan_numbers(): void
    {
        foreach (['0712345678', '0712 345 678', '+254712345678', '254712345678', '712345678'] as $input) {
            $this->assertSame('254712345678', Phone::normalize($input), $input);
        }

        $this->assertSame('254112345678', Phone::normalize('0112 345 678'));
        $this->assertNull(Phone::normalize('0212345678'));
        $this->assertNull(Phone::normalize('12345'));
        $this->assertSame('0712 345 678', Phone::display('254712345678'));
    }
}
