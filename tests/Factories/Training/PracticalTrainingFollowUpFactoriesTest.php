<?php

namespace Tests\Factories\Training;

use OxygenSuite\OxygenErgani\Factories\Factory;
use OxygenSuite\OxygenErgani\Factories\Training\PracticalTrainingBranchChangeDeclarationFactory;
use OxygenSuite\OxygenErgani\Factories\Training\PracticalTrainingInterruptionDeclarationFactory;
use OxygenSuite\OxygenErgani\Factories\Training\PracticalTrainingScheduleChangeDeclarationFactory;
use OxygenSuite\OxygenErgani\Models\Training\PracticalTrainingBranchChangeDeclaration;
use OxygenSuite\OxygenErgani\Models\Training\PracticalTrainingInterruptionDeclaration;
use OxygenSuite\OxygenErgani\Models\Training\PracticalTrainingScheduleChangeDeclaration;
use PHPUnit\Framework\TestCase;

class PracticalTrainingFollowUpFactoriesTest extends TestCase
{
    protected function setUp(): void
    {
        Factory::resetFaker();
    }

    public function testBranchChangeFactory(): void
    {
        $this->assertInstanceOf(PracticalTrainingBranchChangeDeclarationFactory::class, PracticalTrainingBranchChangeDeclaration::factory());

        $declaration = PracticalTrainingBranchChangeDeclaration::factory()
            ->forBranch(3)
            ->forDeclaration('ΠΠ68', '10/09/2026')
            ->toBranch(5, '8559', '91860102')
            ->make();

        $this->assertCount(15, $declaration->toSortedArray());
        $this->assertSame('3', $declaration->getBranchCode());
        $this->assertSame('ΠΠ68', $declaration->getRelatedProtocol());
        $this->assertSame('5', $declaration->getNewBranchCode());
        $this->assertSame('8559', $declaration->getNewBranchActivityCode());
        $this->assertSame('91860102', $declaration->getNewBranchMunicipalityCode());
        $this->assertMatchesRegularExpression('/^\d{9}$/', $declaration->getAfm());
    }

    public function testScheduleChangeFactory(): void
    {
        $this->assertInstanceOf(PracticalTrainingScheduleChangeDeclarationFactory::class, PracticalTrainingScheduleChangeDeclaration::factory());

        $declaration = PracticalTrainingScheduleChangeDeclaration::factory()->make();
        $this->assertCount(15, $declaration->toSortedArray());
        $this->assertSame('0', $declaration->getScheduleAttached());

        $attached = PracticalTrainingScheduleChangeDeclaration::factory()->withAttachedSchedule()->make();
        $this->assertSame('1', $attached->getScheduleAttached());
    }

    public function testInterruptionFactory(): void
    {
        $this->assertInstanceOf(PracticalTrainingInterruptionDeclarationFactory::class, PracticalTrainingInterruptionDeclaration::factory());

        $declaration = PracticalTrainingInterruptionDeclaration::factory()
            ->forDeclaration('ΠΠ68', '10/09/2026')
            ->interruptedOn('01/10/2026', 'ΟΛΟΚΛΗΡΩΣΗ')
            ->make();

        $this->assertCount(10, $declaration->toSortedArray());
        $this->assertSame('01/10/2026', $declaration->getInterruptionDate());
        $this->assertSame('ΟΛΟΚΛΗΡΩΣΗ', $declaration->getInterruptionReason());
    }

    public function testCreatesMultipleInstances(): void
    {
        $this->assertCount(2, PracticalTrainingBranchChangeDeclaration::factory(2)->make());
        $this->assertCount(2, PracticalTrainingScheduleChangeDeclaration::factory(2)->make());
        $this->assertCount(2, PracticalTrainingInterruptionDeclaration::factory(2)->make());
    }
}
