<?php

namespace OxygenSuite\OxygenErgani\Models\Training;

use DateTimeInterface;
use OxygenSuite\OxygenErgani\Models\Concerns\HasFactory;
use OxygenSuite\OxygenErgani\Models\Model;
use OxygenSuite\OxygenErgani\Models\Programs\Concerns\HasBeneficiaryAfm;
use OxygenSuite\OxygenErgani\Models\Programs\Concerns\HasMinorFile;
use OxygenSuite\OxygenErgani\Models\Programs\Concerns\HasProgramAttachments;
use OxygenSuite\OxygenErgani\Models\Programs\Concerns\HasProgramReference;

/**
 * Practical training interruption declaration model for E33D_v1 schema.
 *
 * Reports the interruption of a practical training declared with a previous E3.3,
 * referenced through `setRelatedProtocol()` / `setRelatedDate()`.
 *
 * @see xsd/E33D_v1.xsd
 */
class PracticalTrainingInterruptionDeclaration extends Model
{
    use HasBeneficiaryAfm;
    use HasFactory;
    use HasMinorFile;
    use HasProgramAttachments;
    use HasProgramReference;

    /** @var array<int, string> */
    protected array $expectedOrder = [
        'f_aa_pararthmatos',
        'f_protocol_sx',
        'f_date_ypovolis_sx',
        'f_mea_afm',
        'f_diakoph_date',
        'f_diakoph_aitiologia_other',
        'f_mek_afm',
        'f_file',
        'f_foreign_file',
        'f_young_file',
    ];

    public function getInterruptionDate(): ?string
    {
        return $this->get('f_diakoph_date');
    }

    public function setInterruptionDate(DateTimeInterface|string $date): static
    {
        return $this->setDateAttribute('f_diakoph_date', $date);
    }

    public function getInterruptionReason(): ?string
    {
        return $this->get('f_diakoph_aitiologia_other');
    }

    /**
     * Interruption reason as free text (max 200 characters).
     */
    public function setInterruptionReason(string $value): static
    {
        return $this->set('f_diakoph_aitiologia_other', $value);
    }
}
