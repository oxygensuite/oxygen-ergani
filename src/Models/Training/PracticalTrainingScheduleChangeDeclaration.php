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
 * Practical training schedule change declaration model for E33CO_v1 schema.
 *
 * Changes the schedule and period of a practical training declared with a previous E3.3,
 * referenced through `setRelatedProtocol()` / `setRelatedDate()`. The schedule setters use the
 * same names as E3.3 (`setScheduleDescription()`, `setWeeklyHours()`, `setFixedTermPeriod()`, ...)
 * but write this form's `f_change_*` fields.
 *
 * @see xsd/E33CO_v1.xsd
 */
class PracticalTrainingScheduleChangeDeclaration extends Model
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
        'f_change_date',
        'f_change_orario',
        'f_change_week_hours',
        'f_change_orario_dialeima',
        'f_change_wres_external',
        'f_change_orismenou_apo',
        'f_change_orismenou_ews',
        'f_mek_afm',
        'f_file',
        'f_foreign_file',
        'f_young_file',
    ];

    public function getChangeDate(): ?string
    {
        return $this->get('f_change_date');
    }

    /**
     * Date the new schedule applies from.
     */
    public function setChangeDate(DateTimeInterface|string $date): static
    {
        return $this->setDateAttribute('f_change_date', $date);
    }

    public function getScheduleDescription(): ?string
    {
        return $this->get('f_change_orario');
    }

    /**
     * New training days and start/end hours as free text (max 200 characters).
     */
    public function setScheduleDescription(string $value): static
    {
        return $this->set('f_change_orario', $value);
    }

    public function getWeeklyHours(): ?string
    {
        return $this->get('f_change_week_hours');
    }

    /**
     * New weekly training hours as free text (e.g. "40" or "40,0").
     */
    public function setWeeklyHours(int|string $value): static
    {
        return $this->set('f_change_week_hours', (string) $value);
    }

    public function getBreakDescription(): ?string
    {
        return $this->get('f_change_orario_dialeima');
    }

    /**
     * New break hours as free text (max 200 characters).
     */
    public function setBreakDescription(string $value): static
    {
        return $this->set('f_change_orario_dialeima', $value);
    }

    public function getScheduleAttached(): ?string
    {
        return $this->get('f_change_wres_external');
    }

    /**
     * Whether the new training days and hours are given in an attached file.
     *
     * @param string|bool $value 0=No, 1=Yes (or boolean); may be left empty
     */
    public function setScheduleAttached(string|bool $value): static
    {
        if (is_bool($value)) {
            $value = $value ? '1' : '0';
        }

        return $this->set('f_change_wres_external', $value);
    }

    public function getStartDate(): ?string
    {
        return $this->get('f_change_orismenou_apo');
    }

    /**
     * Practical training start date.
     */
    public function setStartDate(DateTimeInterface|string $date): static
    {
        return $this->setDateAttribute('f_change_orismenou_apo', $date);
    }

    public function getEndDate(): ?string
    {
        return $this->get('f_change_orismenou_ews');
    }

    /**
     * Practical training end date.
     */
    public function setEndDate(DateTimeInterface|string $date): static
    {
        return $this->setDateAttribute('f_change_orismenou_ews', $date);
    }

    /**
     * Set the practical training period in one call.
     */
    public function setFixedTermPeriod(DateTimeInterface|string $from, DateTimeInterface|string $to): static
    {
        return $this->setStartDate($from)->setEndDate($to);
    }
}
