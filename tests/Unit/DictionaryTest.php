<?php

namespace Ipol\DPD\Tests\Unit;

use Ipol\DPD\Dictionary;
use PHPUnit\Framework\TestCase;

class DictionaryTest extends TestCase
{
    public function testConstructorWithValues(): void
    {
        $dict = new Dictionary(['a' => 1, 'b' => 2]);
        $this->assertSame(1, $dict->get('a'));
        $this->assertSame(2, $dict->get('b'));
    }

    public function testGetReturnsNullForMissingKey(): void
    {
        $dict = new Dictionary();
        $this->assertNull($dict->get('nonexistent'));
    }

    public function testGetReturnsNullValueStoredUnderKey(): void
    {
        $dict = new Dictionary(['key' => null]);
        $this->assertNull($dict->get('key'));
    }

    public function testSetReplacesAllValues(): void
    {
        $dict = new Dictionary(['a' => 1]);
        $dict->set(['x' => 99]);
        $this->assertNull($dict->get('a'));
        $this->assertSame(99, $dict->get('x'));
    }

    public function testClearEmptiesValues(): void
    {
        $dict = new Dictionary(['a' => 1]);
        $dict->clear();
        $this->assertTrue($dict->isEmpty());
    }

    public function testIsEmpty(): void
    {
        $dict = new Dictionary();
        $this->assertTrue($dict->isEmpty());

        $dict = new Dictionary(['a' => 1]);
        $this->assertFalse($dict->isEmpty());
    }

    public function testToArray(): void
    {
        $values = ['a' => 1, 'b' => 2];
        $dict = new Dictionary($values);
        $this->assertSame($values, $dict->toArray());
    }

    public function testCount(): void
    {
        $dict = new Dictionary(['a' => 1, 'b' => 2, 'c' => 3]);
        $this->assertCount(3, $dict);
    }

    public function testArrayAccessOffsetExists(): void
    {
        $dict = new Dictionary(['key' => 'value']);
        $this->assertTrue(isset($dict['key']));
        $this->assertFalse(isset($dict['missing']));
    }

    public function testArrayAccessOffsetGet(): void
    {
        $dict = new Dictionary(['key' => 'value']);
        $this->assertSame('value', $dict['key']);
        $this->assertNull($dict['missing']);
    }

    public function testArrayAccessOffsetSet(): void
    {
        $dict = new Dictionary();
        $dict['key'] = 'value';
        $this->assertSame('value', $dict['key']);
    }

    public function testArrayAccessOffsetSetWithNullAppends(): void
    {
        $dict = new Dictionary();
        $dict[] = 'first';
        $dict[] = 'second';
        $this->assertSame(['first', 'second'], $dict->toArray());
    }

    public function testArrayAccessOffsetUnset(): void
    {
        $dict = new Dictionary(['key' => 'value']);
        unset($dict['key']);
        $this->assertFalse(isset($dict['key']));
    }

    public function testIterator(): void
    {
        $values = ['a' => 1, 'b' => 2, 'c' => 3];
        $dict = new Dictionary($values);

        $result = [];
        foreach ($dict as $key => $value) {
            $result[$key] = $value;
        }

        $this->assertSame($values, $result);
    }
}
