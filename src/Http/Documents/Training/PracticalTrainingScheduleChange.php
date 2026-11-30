<?php

namespace OxygenSuite\OxygenErgani\Http\Documents\Training;

use OxygenSuite\OxygenErgani\Exceptions\ErganiException;
use OxygenSuite\OxygenErgani\Http\Documents\Documents;
use OxygenSuite\OxygenErgani\Models\Training\PracticalTrainingScheduleChangeDeclaration;
use OxygenSuite\OxygenErgani\Responses\SubmissionResponse;

/**
 * Handler for practical training schedule change (E3.3 schedule change / WebE33CO) submissions.
 *
 * Changes the schedule and period of a practical training declared with a previous E3.3.
 *
 * @see xsd/E33CO_v1.xsd
 */
class PracticalTrainingScheduleChange extends Documents
{
    private const ACTION = 'WebE33CO';

    /**
     * @param PracticalTrainingScheduleChangeDeclaration|PracticalTrainingScheduleChangeDeclaration[] $declarations
     *
     * @return SubmissionResponse[]
     * @throws ErganiException
     */
    public function handle(PracticalTrainingScheduleChangeDeclaration|array $declarations): array
    {
        if ($declarations instanceof PracticalTrainingScheduleChangeDeclaration) {
            $declarations = [$declarations];
        }

        $body = [
            'AnaggeliesE33CO' => [
                'AnaggeliaE33CO' => array_map(
                    fn(PracticalTrainingScheduleChangeDeclaration $item) => $item->toSortedArray(),
                    $declarations,
                ),
            ],
        ];

        return $this->submit($body)->morphToArray(SubmissionResponse::class);
    }

    protected function action(): string
    {
        return self::ACTION;
    }
}
