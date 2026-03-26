<?php

namespace Ipol\DPD\Tests\Unit;

use Ipol\DPD\Error;
use Ipol\DPD\ErrorCollection;
use Ipol\DPD\Result;
use PHPUnit\Framework\TestCase;

class ResultTest extends TestCase
{
    public function testNewResultIsSuccess(): void
    {
        $result = new Result();
        $this->assertTrue($result->isSuccess());
    }

    public function testNewResultHasNoErrors(): void
    {
        $result = new Result();
        $this->assertEmpty($result->getErrors());
        $this->assertEmpty($result->getErrorMessages());
    }

    public function testAddErrorMarksResultAsFailed(): void
    {
        $result = new Result();
        $result->addError(new Error('Something failed'));
        $this->assertFalse($result->isSuccess());
    }

    public function testAddErrorStoresError(): void
    {
        $result = new Result();
        $result->addError(new Error('Error message', 42));

        $errors = $result->getErrors();
        $this->assertCount(1, $errors);
        $this->assertSame('Error message', $errors[0]->getMessage());
        $this->assertSame(42, $errors[0]->getCode());
    }

    public function testAddMultipleErrors(): void
    {
        $result = new Result();
        $result->addError(new Error('First'));
        $result->addError(new Error('Second'));

        $this->assertCount(2, $result->getErrors());
    }

    public function testAddErrorsWithArray(): void
    {
        $result = new Result();
        $result->addErrors([new Error('A'), new Error('B')]);

        $this->assertFalse($result->isSuccess());
        $this->assertCount(2, $result->getErrors());
    }

    public function testGetErrorMessages(): void
    {
        $result = new Result();
        $result->addError(new Error('First error'));
        $result->addError(new Error('Second error'));

        $this->assertSame(['First error', 'Second error'], $result->getErrorMessages());
    }

    public function testSetAndGetData(): void
    {
        $result = new Result();
        $data = ['key' => 'value', 'number' => 42];
        $result->setData($data);

        $this->assertSame($data, $result->getData());
    }

    public function testGetDataReturnsEmptyArrayByDefault(): void
    {
        $result = new Result();
        $this->assertSame([], $result->getData());
    }

    public function testGetErrorCollectionReturnsErrorCollection(): void
    {
        $result = new Result();
        $result->addError(new Error('Test'));

        $collection = $result->getErrorCollection();
        $this->assertInstanceOf(ErrorCollection::class, $collection);
        $this->assertCount(1, $collection);
    }
}
