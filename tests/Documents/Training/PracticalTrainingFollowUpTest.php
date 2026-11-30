<?php

/** @noinspection PhpUnhandledExceptionInspection */

namespace Tests\Documents\Training;

use DateTime;
use DateTimeImmutable;
use OxygenSuite\OxygenErgani\Http\Documents\Training\PracticalTrainingBranchChange;
use OxygenSuite\OxygenErgani\Http\Documents\Training\PracticalTrainingInterruption;
use OxygenSuite\OxygenErgani\Http\Documents\Training\PracticalTrainingScheduleChange;
use OxygenSuite\OxygenErgani\Models\Training\PracticalTrainingBranchChangeDeclaration;
use OxygenSuite\OxygenErgani\Models\Training\PracticalTrainingInterruptionDeclaration;
use OxygenSuite\OxygenErgani\Models\Training\PracticalTrainingScheduleChangeDeclaration;
use Tests\TestCase;

/**
 * E3.3 follow-up forms: branch change (WebE33CP), schedule change (WebE33CO) and interruption (WebE33D).
 */
class PracticalTrainingFollowUpTest extends TestCase
{
    public function test_branch_change_submit(): void
    {
        $document = new PracticalTrainingBranchChange('test-access-token');
        $mock = $this->mockResponse(200, 'practical-training-branch-change.json');
        $document->getConfig()->setHandler($mock);
        $response = $document->handle($this->branchChangeSample());

        $this->assertStringEndsWith('Documents/WebE33CP', $mock->getLastRequest()->getUri()->getPath());
        $this->assertSame('731', $response[0]->id);
        $this->assertSame('E33CP-731', $response[0]->protocol);

        $body = json_decode((string) $mock->getLastRequest()->getBody(), true);
        $this->assertCount(1, $body['AnaggeliesE33CP']['AnaggeliaE33CP']);
    }

    /**
     * The payload must match the official ERGANI sample (testE33CP.json), field for field and in order.
     */
    public function test_branch_change_matches_ergani_sample(): void
    {
        $expected = json_decode($this->readFile('practical-training-sample-e33cp.json'), true);

        $this->assertSame($expected, $this->branchChangeSample()->toSortedArray());
    }

    public function test_branch_change_accessors(): void
    {
        $declaration = $this->branchChangeSample()
            ->setChangeDate(new DateTimeImmutable('2025-10-01'))
            ->setNewBranchCode(2)
            ->setNewBranchWorkforce(12, 8, 1);

        $this->assertSame('ΠΠ68', $declaration->getRelatedProtocol());
        $this->assertSame('10/09/2025', $declaration->getRelatedDate());
        $this->assertSame('000000000', $declaration->getAfm());
        $this->assertSame('01/10/2025', $declaration->getChangeDate());
        $this->assertSame('2', $declaration->getNewBranchCode());
        $this->assertSame('4673', $declaration->getNewBranchActivityCode());
        $this->assertSame('91860101', $declaration->getNewBranchMunicipalityCode());
        $this->assertSame('12', $declaration->getNewBranchMenCount());
        $this->assertSame('8', $declaration->getNewBranchWomenCount());
        $this->assertSame('1', $declaration->getNewBranchMinorsCount());
        $this->assertSame('078776545', $declaration->getLegalRepresentativeAfm());
        $this->assertSame('', $declaration->getMinorFile());
    }

    public function test_schedule_change_submit(): void
    {
        $document = new PracticalTrainingScheduleChange('test-access-token');
        $mock = $this->mockResponse(200, 'practical-training-schedule-change.json');
        $document->getConfig()->setHandler($mock);
        $response = $document->handle([$this->scheduleChangeSample(), $this->scheduleChangeSample()]);

        $this->assertStringEndsWith('Documents/WebE33CO', $mock->getLastRequest()->getUri()->getPath());
        $this->assertSame('E33CO-732', $response[0]->protocol);

        $body = json_decode((string) $mock->getLastRequest()->getBody(), true);
        $this->assertCount(2, $body['AnaggeliesE33CO']['AnaggeliaE33CO']);
    }

    /**
     * The payload must match the official ERGANI sample (testE33CO.json), field for field and in order.
     */
    public function test_schedule_change_matches_ergani_sample(): void
    {
        $expected = json_decode($this->readFile('practical-training-sample-e33co.json'), true);

        $this->assertSame($expected, $this->scheduleChangeSample()->toSortedArray());
    }

    public function test_schedule_change_accessors(): void
    {
        $declaration = $this->scheduleChangeSample()
            ->setChangeDate(new DateTime('2025-09-15'))
            ->setWeeklyHours(30)
            ->setScheduleAttached(true)
            ->setFixedTermPeriod(new DateTime('2025-09-15'), new DateTimeImmutable('2025-12-31'));

        $this->assertSame('15/09/2025', $declaration->getChangeDate());
        $this->assertSame('ΔΟΚΙΜΗ', $declaration->getScheduleDescription());
        $this->assertSame('30', $declaration->getWeeklyHours());
        $this->assertSame('30', $declaration->getBreakDescription());
        $this->assertSame('1', $declaration->getScheduleAttached());
        $this->assertSame('15/09/2025', $declaration->getStartDate());
        $this->assertSame('31/12/2025', $declaration->getEndDate());
        $this->assertSame('f_change_wres_external', array_keys($declaration->toSortedArray())[8]);
    }

    public function test_interruption_submit(): void
    {
        $document = new PracticalTrainingInterruption('test-access-token');
        $mock = $this->mockResponse(200, 'practical-training-interruption.json');
        $document->getConfig()->setHandler($mock);
        $response = $document->handle($this->interruptionSample());

        $this->assertStringEndsWith('Documents/WebE33D', $mock->getLastRequest()->getUri()->getPath());
        $this->assertSame('E33D-733', $response[0]->protocol);

        $body = json_decode((string) $mock->getLastRequest()->getBody(), true);
        $this->assertCount(1, $body['AnaggeliesE33D']['AnaggeliaE33D']);
    }

    /**
     * The payload must match the official ERGANI sample (testE33D.json), field for field and in order.
     */
    public function test_interruption_matches_ergani_sample(): void
    {
        $expected = json_decode($this->readFile('practical-training-sample-e33d.json'), true);

        $this->assertSame($expected, $this->interruptionSample()->toSortedArray());
    }

    public function test_interruption_accessors(): void
    {
        $declaration = $this->interruptionSample()->setInterruptionDate(new DateTime('2025-09-30'));

        $this->assertSame('30/09/2025', $declaration->getInterruptionDate());
        $this->assertSame('ΔΟΚΙΜΗ', $declaration->getInterruptionReason());
        $this->assertSame('000000000', $declaration->getAfm());
        $this->assertSame('078776545', $declaration->getLegalRepresentativeAfm());
    }

    private function branchChangeSample(): PracticalTrainingBranchChangeDeclaration
    {
        return PracticalTrainingBranchChangeDeclaration::make()
            ->setBranchCode('0')
            ->setRelatedSubmission('ΠΠ68', '10/09/2025')
            ->setAfm('000000000')
            ->setChangeDate('08/09/2025')
            ->setNewBranchCode('0')
            ->setNewBranchActivityCode('4673')
            ->setNewBranchMunicipalityCode('91860101')
            ->setNewBranchWorkforce(0, 0)
            ->setLegalRepresentativeAfm('078776545')
            ->setFormFile('')
            ->setForeignFile('')
            ->setMinorFile('');
    }

    private function scheduleChangeSample(): PracticalTrainingScheduleChangeDeclaration
    {
        return PracticalTrainingScheduleChangeDeclaration::make()
            ->setBranchCode('0')
            ->setRelatedSubmission('ΠΠ68', '10/09/2025')
            ->setAfm('000000000')
            ->setChangeDate('08/09/2025')
            ->setScheduleDescription('ΔΟΚΙΜΗ')
            ->setWeeklyHours('40,0')
            ->setBreakDescription('30')
            ->setScheduleAttached('')
            ->setFixedTermPeriod('08/09/2025', '08/10/2025')
            ->setLegalRepresentativeAfm('078776545')
            ->setFormFile('')
            ->setForeignFile('')
            ->setMinorFile('');
    }

    private function interruptionSample(): PracticalTrainingInterruptionDeclaration
    {
        return PracticalTrainingInterruptionDeclaration::make()
            ->setBranchCode('0')
            ->setRelatedProtocol('ΠΠ68')
            ->setRelatedDate('10/09/2025')
            ->setAfm('000000000')
            ->setInterruptionDate('08/09/2025')
            ->setInterruptionReason('ΔΟΚΙΜΗ')
            ->setLegalRepresentativeAfm('078776545')
            ->setFormFile('')
            ->setForeignFile('')
            ->setMinorFile('');
    }
}
