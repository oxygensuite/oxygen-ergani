<?php

namespace OxygenSuite\OxygenErgani\Http\Documents\Training;

use OxygenSuite\OxygenErgani\Exceptions\ErganiException;
use OxygenSuite\OxygenErgani\Http\Documents\Documents;
use OxygenSuite\OxygenErgani\Models\Training\PracticalTrainingBranchChangeDeclaration;
use OxygenSuite\OxygenErgani\Responses\SubmissionResponse;

/**
 * Handler for practical training branch change (E3.3 branch change / WebE33CP) submissions.
 *
 * Moves a beneficiary declared with a previous E3.3 to another branch of the practical training business.
 *
 * @see xsd/E33CP_v1.xsd
 */
class PracticalTrainingBranchChange extends Documents
{
    private const ACTION = 'WebE33CP';

    /**
     * @param PracticalTrainingBranchChangeDeclaration|PracticalTrainingBranchChangeDeclaration[] $declarations
     *
     * @return SubmissionResponse[]
     * @throws ErganiException
     */
    public function handle(PracticalTrainingBranchChangeDeclaration|array $declarations): array
    {
        if ($declarations instanceof PracticalTrainingBranchChangeDeclaration) {
            $declarations = [$declarations];
        }

        $body = [
            'AnaggeliesE33CP' => [
                'AnaggeliaE33CP' => array_map(
                    fn(PracticalTrainingBranchChangeDeclaration $item) => $item->toSortedArray(),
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
