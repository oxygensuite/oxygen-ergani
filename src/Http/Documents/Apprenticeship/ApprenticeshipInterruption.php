<?php

namespace OxygenSuite\OxygenErgani\Http\Documents\Apprenticeship;

use OxygenSuite\OxygenErgani\Exceptions\ErganiException;
use OxygenSuite\OxygenErgani\Http\Documents\Documents;
use OxygenSuite\OxygenErgani\Models\Apprenticeship\ApprenticeshipInterruptionDeclaration;
use OxygenSuite\OxygenErgani\Responses\SubmissionResponse;

/**
 * Handler for apprenticeship interruption (E3.4 interruption / WebE34D) submissions.
 *
 * Reports the interruption of an apprenticeship declared with a previous E3.4.
 *
 * @see xsd/E34D_v1.xsd
 */
class ApprenticeshipInterruption extends Documents
{
    private const ACTION = 'WebE34D';

    /**
     * @param ApprenticeshipInterruptionDeclaration|ApprenticeshipInterruptionDeclaration[] $declarations
     *
     * @return SubmissionResponse[]
     * @throws ErganiException
     */
    public function handle(ApprenticeshipInterruptionDeclaration|array $declarations): array
    {
        if ($declarations instanceof ApprenticeshipInterruptionDeclaration) {
            $declarations = [$declarations];
        }

        $body = [
            'AnaggeliesE34D' => [
                'AnaggeliaE34D' => array_map(
                    fn(ApprenticeshipInterruptionDeclaration $item) => $item->toSortedArray(),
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
