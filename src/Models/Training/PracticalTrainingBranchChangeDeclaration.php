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
 * Practical training branch change declaration model for E33CP_v1 schema.
 *
 * Moves a beneficiary declared with a previous E3.3, referenced through `setRelatedProtocol()` /
 * `setRelatedDate()`, to another branch of the practical training business (`f_cpractice_*` fields).
 *
 * @see xsd/E33CP_v1.xsd
 */
class PracticalTrainingBranchChangeDeclaration extends Model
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
        'f_cpractice_date',
        'f_cpractice_mpa_aa',
        'f_cpractice_mpa_stakod',
        'f_cpractice_mpa_kallikratis',
        'f_cpractice_mpa_men',
        'f_cpractice_mpa_women',
        'f_cpractice_mpa_minors',
        'f_mek_afm',
        'f_file',
        'f_foreign_file',
        'f_young_file',
    ];

    public function getChangeDate(): ?string
    {
        return $this->get('f_cpractice_date');
    }

    /**
     * Date the beneficiary moves to the new branch.
     */
    public function setChangeDate(DateTimeInterface|string $date): static
    {
        return $this->setDateAttribute('f_cpractice_date', $date);
    }

    public function getNewBranchCode(): ?string
    {
        return $this->get('f_cpractice_mpa_aa');
    }

    /**
     * Serial number (Α/Α) of the new branch of the practical training business.
     */
    public function setNewBranchCode(int|string $value): static
    {
        return $this->set('f_cpractice_mpa_aa', (string) $value);
    }

    public function getNewBranchActivityCode(): ?string
    {
        return $this->get('f_cpractice_mpa_stakod');
    }

    /**
     * Activity code (ΚΑΔ, 4 digits) of the new branch.
     */
    public function setNewBranchActivityCode(string $value): static
    {
        return $this->set('f_cpractice_mpa_stakod', $value);
    }

    public function getNewBranchMunicipalityCode(): ?string
    {
        return $this->get('f_cpractice_mpa_kallikratis');
    }

    /**
     * Kallikratis municipality code (8 digits) of the new branch.
     */
    public function setNewBranchMunicipalityCode(string $value): static
    {
        return $this->set('f_cpractice_mpa_kallikratis', $value);
    }

    public function getNewBranchMenCount(): ?string
    {
        return $this->get('f_cpractice_mpa_men');
    }

    /**
     * Number of men employed at the new branch (up to 3 digits).
     */
    public function setNewBranchMenCount(int|string $value): static
    {
        return $this->set('f_cpractice_mpa_men', (string) $value);
    }

    public function getNewBranchWomenCount(): ?string
    {
        return $this->get('f_cpractice_mpa_women');
    }

    /**
     * Number of women employed at the new branch (up to 3 digits).
     */
    public function setNewBranchWomenCount(int|string $value): static
    {
        return $this->set('f_cpractice_mpa_women', (string) $value);
    }

    public function getNewBranchMinorsCount(): ?string
    {
        return $this->get('f_cpractice_mpa_minors');
    }

    /**
     * Number of minors employed at the new branch (up to 3 digits).
     */
    public function setNewBranchMinorsCount(int|string $value): static
    {
        return $this->set('f_cpractice_mpa_minors', (string) $value);
    }

    /**
     * Set the new branch workforce counts in one call.
     */
    public function setNewBranchWorkforce(int $men, int $women, int $minors = 0): static
    {
        return $this->setNewBranchMenCount($men)
            ->setNewBranchWomenCount($women)
            ->setNewBranchMinorsCount($minors);
    }
}
