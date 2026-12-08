<?php

namespace Tests\Enums;

use OxygenSuite\OxygenErgani\Enums\WorkTimeType;
use PHPUnit\Framework\TestCase;

class WorkTimeTypeTest extends TestCase
{
    public function test_every_case_belongs_to_exactly_one_category(): void
    {
        $categorized = [
            ...WorkTimeType::work(),
            ...WorkTimeType::rest(),
            ...WorkTimeType::dayLeaves(),
            ...WorkTimeType::hourlyLeaves(),
            ...WorkTimeType::overtime(),
        ];

        $values = array_map(fn(WorkTimeType $type) => $type->value, $categorized);

        $this->assertSame(count($values), count(array_unique($values)), 'A case is listed in more than one category');
        $this->assertEqualsCanonicalizing(
            array_map(fn(WorkTimeType $type) => $type->value, WorkTimeType::cases()),
            $values,
        );
    }

    public function test_category_counts(): void
    {
        $this->assertCount(32, WorkTimeType::dayLeaves());
        $this->assertCount(8, WorkTimeType::hourlyLeaves());
        $this->assertCount(40, WorkTimeType::leaves());
        $this->assertCount(46, WorkTimeType::cases());
    }

    public function test_leave_types_added_by_ergani(): void
    {
        $this->assertTrue(WorkTimeType::from('ΑΔΠΓ')->isDayLeave());
        $this->assertTrue(WorkTimeType::from('ΑΔΓΕ')->isDayLeave());
        $this->assertTrue(WorkTimeType::from('ΑΔΕΚΛ')->isDayLeave());
        $this->assertTrue(WorkTimeType::from('ΩΑΜΓΤΑ')->isHourlyLeave());

        $this->assertSame('Εκλογική άδεια', WorkTimeType::LEAVE_ELECTION->labelGreek());
        $this->assertSame('Bereaved parents leave', WorkTimeType::LEAVE_BEREAVED_PARENTS->label());
    }
}
