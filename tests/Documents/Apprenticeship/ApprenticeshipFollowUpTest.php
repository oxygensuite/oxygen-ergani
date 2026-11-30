<?php

/** @noinspection PhpUnhandledExceptionInspection */

namespace Tests\Documents\Apprenticeship;

use DateTime;
use DateTimeImmutable;
use OxygenSuite\OxygenErgani\Http\Documents\Apprenticeship\ApprenticeshipInterruption;
use OxygenSuite\OxygenErgani\Http\Documents\Apprenticeship\ApprenticeshipScheduleChange;
use OxygenSuite\OxygenErgani\Models\Apprenticeship\ApprenticeshipInterruptionDeclaration;
use OxygenSuite\OxygenErgani\Models\Apprenticeship\ApprenticeshipScheduleChangeDeclaration;
use Tests\TestCase;

/**
 * E3.4 follow-up forms: working time change (WebE34T) and interruption (WebE34D).
 */
class ApprenticeshipFollowUpTest extends TestCase
{
    public function test_schedule_change_submit(): void
    {
        $document = new ApprenticeshipScheduleChange('test-access-token');
        $mock = $this->mockResponse(200, 'apprenticeship-schedule-change.json');
        $document->getConfig()->setHandler($mock);
        $response = $document->handle($this->scheduleChangeSample());

        $this->assertStringEndsWith('Documents/WebE34T', $mock->getLastRequest()->getUri()->getPath());
        $this->assertSame('741', $response[0]->id);
        $this->assertSame('E34T-741', $response[0]->protocol);

        $body = json_decode((string) $mock->getLastRequest()->getBody(), true);
        $this->assertCount(1, $body['AnaggeliesE34T']['AnaggeliaE34T']);
    }

    /**
     * The payload must match the official ERGANI sample (testE34T.json), field for field and in order.
     */
    public function test_schedule_change_matches_ergani_sample(): void
    {
        $expected = json_decode($this->readFile('apprenticeship-sample-e34t.json'), true);

        $this->assertSame($expected, $this->scheduleChangeSample()->toSortedArray());
    }

    public function test_schedule_change_accessors(): void
    {
        $declaration = $this->scheduleChangeSample()
            ->setChangeDate(new DateTimeImmutable('2025-10-01'))
            ->setScheduleAttached(true);

        $this->assertSame('ΠΠ63', $declaration->getRelatedProtocol());
        $this->assertSame('09/09/2025', $declaration->getRelatedDate());
        $this->assertSame('01/10/2025', $declaration->getChangeDate());
        $this->assertSame('ΔΟΚΙΜΗ', $declaration->getScheduleDescription());
        $this->assertSame('30', $declaration->getBreakDescription());
        $this->assertSame('1', $declaration->getScheduleAttached());
        $this->assertSame('ΠΑΠΑΔΟΠΟΥΛΟΣ', $declaration->getCertifierLastName());
        $this->assertSame('099999999', $declaration->getCertifierAfm());
    }

    /**
     * E34T's f_wres_external only accepts 0 or 1, so withDefaults() must not fill it with an empty string.
     */
    public function test_schedule_change_defaults_schedule_attached_to_no(): void
    {
        $payload = ApprenticeshipScheduleChangeDeclaration::make()
            ->setScheduleDescription('ΔΕΥΤΕΡΑ-ΠΑΡΑΣΚΕΥΗ 09:00-15:00')
            ->withDefaults()
            ->toSortedArray();

        $this->assertSame('0', $payload['f_wres_external']);
        $this->assertSame('', $payload['f_orario_dialeima']);

        $attached = ApprenticeshipScheduleChangeDeclaration::make()->setScheduleAttached(true)->withDefaults();
        $this->assertSame('1', $attached->getScheduleAttached());
    }

    public function test_interruption_submit(): void
    {
        $document = new ApprenticeshipInterruption('test-access-token');
        $mock = $this->mockResponse(200, 'apprenticeship-interruption.json');
        $document->getConfig()->setHandler($mock);
        $response = $document->handle([$this->interruptionSample()]);

        $this->assertStringEndsWith('Documents/WebE34D', $mock->getLastRequest()->getUri()->getPath());
        $this->assertSame('E34D-742', $response[0]->protocol);

        $body = json_decode((string) $mock->getLastRequest()->getBody(), true);
        $this->assertCount(1, $body['AnaggeliesE34D']['AnaggeliaE34D']);
    }

    /**
     * The payload must match the official ERGANI sample (testE34D.json), field for field and in order.
     */
    public function test_interruption_matches_ergani_sample(): void
    {
        $expected = json_decode($this->readFile('apprenticeship-sample-e34d.json'), true);

        $this->assertSame($expected, $this->interruptionSample()->toSortedArray());
    }

    public function test_interruption_accessors(): void
    {
        $declaration = $this->interruptionSample()->setInterruptionDate(new DateTime('2025-09-30'));

        $this->assertSame('30/09/2025', $declaration->getInterruptionDate());
        $this->assertSame('001', $declaration->getInterruptionReason());
        $this->assertSame('000000000', $declaration->getAfm());
        $this->assertSame('ΓΕΩΡΓΙΟΣ', $declaration->getCertifierFirstName());
        $this->assertSame('', $declaration->getMinorFile());
    }

    private function scheduleChangeSample(): ApprenticeshipScheduleChangeDeclaration
    {
        return ApprenticeshipScheduleChangeDeclaration::make()
            ->setBranchCode('0')
            ->setRelatedSubmission('ΠΠ63', '09/09/2025')
            ->setAfm('000000000')
            ->setChangeDate('16/09/2025')
            ->setScheduleDescription('ΔΟΚΙΜΗ')
            ->setBreakDescription('30')
            ->setScheduleAttached(false)
            ->setLegalRepresentativeAfm('078776545')
            ->setCertifier('ΠΑΠΑΔΟΠΟΥΛΟΣ', 'ΓΕΩΡΓΙΟΣ', 'ΔΟΚΙΜΗ', 'ΔΟΚΙΜΗ', '099999999')
            ->setFormFile('')
            ->setForeignFile('')
            ->setMinorFile('');
    }

    private function interruptionSample(): ApprenticeshipInterruptionDeclaration
    {
        return ApprenticeshipInterruptionDeclaration::make()
            ->setBranchCode('0')
            ->setRelatedProtocol('ΠΠ63')
            ->setRelatedDate('09/09/2025')
            ->setAfm('000000000')
            ->setInterruptionDate('08/09/2025')
            ->setInterruptionReason('001')
            ->setLegalRepresentativeAfm('078776545')
            ->setCertifier('ΠΑΠΑΔΟΠΟΥΛΟΣ', 'ΓΕΩΡΓΙΟΣ', 'ΔΟΚΙΜΗ', 'ΔΟΚΙΜΗ', '099999999')
            ->setFormFile('')
            ->setForeignFile('')
            ->setMinorFile('');
    }
}
