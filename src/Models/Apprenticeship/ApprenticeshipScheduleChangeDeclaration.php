<?php

namespace OxygenSuite\OxygenErgani\Models\Apprenticeship;

use DateTimeInterface;
use OxygenSuite\OxygenErgani\Models\Concerns\HasFactory;
use OxygenSuite\OxygenErgani\Models\Model;
use OxygenSuite\OxygenErgani\Models\Programs\Concerns\HasBeneficiaryAfm;
use OxygenSuite\OxygenErgani\Models\Programs\Concerns\HasMinorFile;
use OxygenSuite\OxygenErgani\Models\Programs\Concerns\HasProgramAttachments;
use OxygenSuite\OxygenErgani\Models\Programs\Concerns\HasProgramCertifier;
use OxygenSuite\OxygenErgani\Models\Programs\Concerns\HasProgramReference;

/**
 * Apprenticeship schedule change declaration model for E34T_v1 schema.
 *
 * Changes the working time organisation of an apprenticeship declared with a previous E3.4,
 * referenced through `setRelatedProtocol()` / `setRelatedDate()`. The schedule setters use the
 * same names as E3.4 (`setScheduleDescription()`, `setBreakDescription()`, `setScheduleAttached()`).
 *
 * @see xsd/E34T_v1.xsd
 */
class ApprenticeshipScheduleChangeDeclaration extends Model
{
    use HasBeneficiaryAfm;
    use HasFactory;
    use HasMinorFile;
    use HasProgramAttachments;
    use HasProgramCertifier;
    use HasProgramReference;

    /** @var array<int, string> */
    protected array $expectedOrder = [
        'f_aa_pararthmatos',
        'f_protocol_sx',
        'f_date_ypovolis_sx',
        'f_mea_afm',
        'f_tropopoihsh_date',
        'f_orario',
        'f_orario_dialeima',
        'f_wres_external',
        'f_mek_afm',
        'f_eponymo',
        'f_onoma',
        'f_idiotita',
        'f_dieythinsi',
        'f_afm_bebaiwn',
        'f_file',
        'f_foreign_file',
        'f_young_file',
    ];

    /**
     * `f_wres_external` only accepts 0 or 1 here (no empty value), so `withDefaults()` sends 0 (no attached file).
     *
     * @var array<string, mixed>
     */
    protected array $defaults = [
        'f_wres_external' => '0',
    ];

    public function getChangeDate(): ?string
    {
        return $this->get('f_tropopoihsh_date');
    }

    /**
     * Date the new schedule applies from.
     */
    public function setChangeDate(DateTimeInterface|string $date): static
    {
        return $this->setDateAttribute('f_tropopoihsh_date', $date);
    }

    public function getScheduleDescription(): ?string
    {
        return $this->get('f_orario');
    }

    /**
     * New apprenticeship days and start/end hours as free text (required, 1-200 characters).
     */
    public function setScheduleDescription(string $value): static
    {
        return $this->set('f_orario', $value);
    }

    public function getBreakDescription(): ?string
    {
        return $this->get('f_orario_dialeima');
    }

    /**
     * New break hours as free text (max 200 characters).
     */
    public function setBreakDescription(string $value): static
    {
        return $this->set('f_orario_dialeima', $value);
    }

    public function getScheduleAttached(): ?string
    {
        return $this->get('f_wres_external');
    }

    /**
     * Whether the new apprenticeship days and hours are given in an attached file.
     *
     * Empty is not accepted; `withDefaults()` fills 0 (No).
     *
     * @param string|bool $value 0=No, 1=Yes (or boolean)
     */
    public function setScheduleAttached(string|bool $value): static
    {
        if (is_bool($value)) {
            $value = $value ? '1' : '0';
        }

        return $this->set('f_wres_external', $value);
    }
}
