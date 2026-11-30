<?php

namespace OxygenSuite\OxygenErgani\Http\Documents\Apprenticeship;

use OxygenSuite\OxygenErgani\Exceptions\ErganiException;
use OxygenSuite\OxygenErgani\Http\Documents\Documents;
use OxygenSuite\OxygenErgani\Models\Apprenticeship\ApprenticeshipScheduleChangeDeclaration;
use OxygenSuite\OxygenErgani\Responses\SubmissionResponse;

/**
 * Handler for apprenticeship schedule change (E3.4 working time change / WebE34T) submissions.
 *
 * Changes the working time organisation of an apprenticeship declared with a previous E3.4.
 *
 * @see xsd/E34T_v1.xsd
 */
class ApprenticeshipScheduleChange extends Documents
{
    private const ACTION = 'WebE34T';

    /**
     * @param ApprenticeshipScheduleChangeDeclaration|ApprenticeshipScheduleChangeDeclaration[] $declarations
     *
     * @return SubmissionResponse[]
     * @throws ErganiException
     */
    public function handle(ApprenticeshipScheduleChangeDeclaration|array $declarations): array
    {
        if ($declarations instanceof ApprenticeshipScheduleChangeDeclaration) {
            $declarations = [$declarations];
        }

        $body = [
            'AnaggeliesE34T' => [
                'AnaggeliaE34T' => array_map(
                    fn(ApprenticeshipScheduleChangeDeclaration $item) => $item->toSortedArray(),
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
