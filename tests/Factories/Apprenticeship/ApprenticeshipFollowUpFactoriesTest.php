<?php

namespace Tests\Factories\Apprenticeship;

use OxygenSuite\OxygenErgani\Factories\Apprenticeship\ApprenticeshipInterruptionDeclarationFactory;
use OxygenSuite\OxygenErgani\Factories\Apprenticeship\ApprenticeshipScheduleChangeDeclarationFactory;
use OxygenSuite\OxygenErgani\Factories\Factory;
use OxygenSuite\OxygenErgani\Models\Apprenticeship\ApprenticeshipInterruptionDeclaration;
use OxygenSuite\OxygenErgani\Models\Apprenticeship\ApprenticeshipScheduleChangeDeclaration;
use PHPUnit\Framework\TestCase;

class ApprenticeshipFollowUpFactoriesTest extends TestCase
{
    protected function setUp(): void
    {
        Factory::resetFaker();
    }

    public function testScheduleChangeFactory(): void
    {
        $this->assertInstanceOf(ApprenticeshipScheduleChangeDeclarationFactory::class, ApprenticeshipScheduleChangeDeclaration::factory());

        $declaration = ApprenticeshipScheduleChangeDeclaration::factory()
            ->forBranch(2)
            ->forDeclaration('ΠΠ63', '09/09/2026')
            ->withAttachedSchedule()
            ->make();

        $keys = array_keys($declaration->toSortedArray());
        $this->assertCount(17, $keys);
        $this->assertSame('f_aa_pararthmatos', $keys[0]);
        $this->assertSame('f_young_file', $keys[16]);
        $this->assertSame('2', $declaration->getBranchCode());
        $this->assertSame('ΠΠ63', $declaration->getRelatedProtocol());
        $this->assertSame('1', $declaration->getScheduleAttached());
        $this->assertMatchesRegularExpression('/^\d{9}$/', $declaration->getCertifierAfm());
    }

    public function testInterruptionFactory(): void
    {
        $this->assertInstanceOf(ApprenticeshipInterruptionDeclarationFactory::class, ApprenticeshipInterruptionDeclaration::factory());

        $declaration = ApprenticeshipInterruptionDeclaration::factory()
            ->interruptedOn('01/10/2026', '002')
            ->make();

        $this->assertCount(15, $declaration->toSortedArray());
        $this->assertSame('01/10/2026', $declaration->getInterruptionDate());
        $this->assertSame('002', $declaration->getInterruptionReason());
    }

    public function testCreatesMultipleInstances(): void
    {
        $this->assertCount(2, ApprenticeshipScheduleChangeDeclaration::factory(2)->make());
        $this->assertCount(2, ApprenticeshipInterruptionDeclaration::factory(2)->make());
    }
}
