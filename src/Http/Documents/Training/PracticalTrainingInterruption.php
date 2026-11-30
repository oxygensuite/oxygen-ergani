<?php

namespace OxygenSuite\OxygenErgani\Http\Documents\Training;

use OxygenSuite\OxygenErgani\Exceptions\ErganiException;
use OxygenSuite\OxygenErgani\Http\Documents\Documents;
use OxygenSuite\OxygenErgani\Models\Training\PracticalTrainingInterruptionDeclaration;
use OxygenSuite\OxygenErgani\Responses\SubmissionResponse;

/**
 * Handler for practical training interruption (E3.3 interruption / WebE33D) submissions.
 *
 * Reports the interruption of a practical training declared with a previous E3.3.
 *
 * @see xsd/E33D_v1.xsd
 */
class PracticalTrainingInterruption extends Documents
{
    private const ACTION = 'WebE33D';

    /**
     * @param PracticalTrainingInterruptionDeclaration|PracticalTrainingInterruptionDeclaration[] $declarations
     *
     * @return SubmissionResponse[]
     * @throws ErganiException
     */
    public function handle(PracticalTrainingInterruptionDeclaration|array $declarations): array
    {
        if ($declarations instanceof PracticalTrainingInterruptionDeclaration) {
            $declarations = [$declarations];
        }

        $body = [
            'AnaggeliesE33D' => [
                'AnaggeliaE33D' => array_map(
                    fn(PracticalTrainingInterruptionDeclaration $item) => $item->toSortedArray(),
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
