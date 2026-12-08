<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\OrderStatus;
use App\Support\ListQuery;
use App\Support\Validator;
use PHPUnit\Framework\TestCase;

class DomainRulesTest extends TestCase
{
    public function testOnlyManagementCanCancelAnOrder(): void
    {
        $this->assertSame(['processing'], OrderStatus::transitions('deposited', false));
        $this->assertSame(['processing', 'cancelled'], OrderStatus::transitions('deposited', true));
        $this->assertSame([], OrderStatus::transitions('collected', true));
    }

    public function testReadyOrderIsNoLongerEditable(): void
    {
        $this->assertTrue(OrderStatus::isEditable('processing'));
        $this->assertFalse(OrderStatus::isEditable('ready'));
    }

    public function testValidatorReportsOneErrorPerField(): void
    {
        $input = new Validator(['phone' => 'abc', 'price' => '-5', 'date' => '2026-02-30']);
        $input->phone('phone');
        $input->integer('price', 'Le prix');
        $input->date('date', 'La date');
        $input->text('name', 'Le nom');

        $this->assertSame(['phone', 'price', 'date', 'name'], array_keys($input->errors()));
    }

    public function testListQueryIgnoresUnknownSortColumn(): void
    {
        $query = new ListQuery(['sort' => 'id; DROP TABLE users', 'dir' => 'up', 'q' => ' lamba '], ['name' => 'name'], 'name');

        $this->assertSame('name ASC', $query->orderBy());
        $this->assertSame('lamba', $query->search);
    }
}
