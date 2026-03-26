<?php

namespace Ipol\DPD\Tests\Unit;

use Ipol\DPD\Error;
use Ipol\DPD\ErrorCollection;
use PHPUnit\Framework\TestCase;

class ErrorCollectionTest extends TestCase
{
    public function testEmptyCollectionByDefault(): void
    {
        $collection = new ErrorCollection();
        $this->assertCount(0, $collection);
        $this->assertTrue($collection->isEmpty());
    }

    public function testConstructorWithInitialErrors(): void
    {
        $errors = [new Error('First', 1), new Error('Second', 2)];
        $collection = new ErrorCollection($errors);
        $this->assertCount(2, $collection);
    }

    public function testAddMultipleErrors(): void
    {
        $collection = new ErrorCollection();
        $collection->add([new Error('A', 1), new Error('B', 2)]);
        $this->assertCount(2, $collection);
    }

    public function testSetErrorAddsToCollection(): void
    {
        $collection = new ErrorCollection();
        $collection->setError(new Error('Test', 42));
        $this->assertCount(1, $collection);
    }

    public function testGetErrorByCodeReturnsCorrectError(): void
    {
        $collection = new ErrorCollection();
        $collection->setError(new Error('First error', 100));
        $collection->setError(new Error('Second error', 200));

        $found = $collection->getErrorByCode(200);
        $this->assertInstanceOf(Error::class, $found);
        $this->assertSame('Second error', $found->getMessage());
    }

    public function testGetErrorByCodeReturnsNullWhenNotFound(): void
    {
        $collection = new ErrorCollection();
        $collection->setError(new Error('Test', 1));
        $this->assertNull($collection->getErrorByCode(999));
    }

    public function testOffsetSetAddsError(): void
    {
        $collection = new ErrorCollection();
        $collection[] = new Error('Via offset', 1);
        $this->assertCount(1, $collection);
    }

    public function testIterateCollection(): void
    {
        $errors = [new Error('A', 1), new Error('B', 2)];
        $collection = new ErrorCollection($errors);

        $messages = [];
        foreach ($collection as $error) {
            $messages[] = $error->getMessage();
        }

        $this->assertSame(['A', 'B'], $messages);
    }

    public function testToArrayReturnsAllErrors(): void
    {
        $err1 = new Error('A', 1);
        $err2 = new Error('B', 2);
        $collection = new ErrorCollection([$err1, $err2]);

        $array = $collection->toArray();
        $this->assertCount(2, $array);
        $this->assertContains($err1, $array);
        $this->assertContains($err2, $array);
    }
}
