<?php

namespace Ipol\DPD\Tests\Unit;

use Ipol\DPD\Error;
use PHPUnit\Framework\TestCase;

class ErrorTest extends TestCase
{
    public function testConstructorSetsMessageAndDefaultCode(): void
    {
        $error = new Error('Something went wrong');
        $this->assertSame('Something went wrong', $error->getMessage());
        $this->assertSame(0, $error->getCode());
    }

    public function testConstructorSetsCustomCode(): void
    {
        $error = new Error('Not found', 404);
        $this->assertSame(404, $error->getCode());
    }

    public function testConstructorAcceptsStringCode(): void
    {
        $error = new Error('Bad request', 'ERR_BAD_REQUEST');
        $this->assertSame('ERR_BAD_REQUEST', $error->getCode());
    }

    public function testToStringReturnsMessage(): void
    {
        $error = new Error('Something went wrong', 500);
        $this->assertSame('Something went wrong', (string) $error);
    }
}
