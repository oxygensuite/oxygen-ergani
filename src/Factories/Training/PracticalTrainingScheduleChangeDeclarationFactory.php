<?php

namespace OxygenSuite\OxygenErgani\Factories\Training;

use OxygenSuite\OxygenErgani\Factories\Factory;

/**
 * Factory for creating PracticalTrainingScheduleChangeDeclaration instances with fake data.
 *
 * @extends Factory<\OxygenSuite\OxygenErgani\Models\Training\PracticalTrainingScheduleChangeDeclaration>
 */
class PracticalTrainingScheduleChangeDeclarationFactory extends Factory
{
    /**
     * Define the default attribute values for PracticalTrainingScheduleChangeDeclaration.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $fake = self::fake();

        return [
            'f_aa_pararthmatos' => '0',
            'f_protocol_sx' => 'ΠΠ' . $fake->numberBetween(1, 9999),
            'f_date_ypovolis_sx' => $fake->greekDate('-6 months', '-1 month'),
            'f_mea_afm' => $fake->afm(),
            'f_change_date' => $fake->greekDate('-1 week', 'now'),
            'f_change_orario' => 'ΔΕΥΤΕΡΑ-ΠΑΡΑΣΚΕΥΗ 09:00-15:00',
            'f_change_week_hours' => '30',
            'f_change_orario_dialeima' => '12:00-12:30',
            'f_change_wres_external' => '0',
            'f_change_orismenou_apo' => $fake->greekDate('-1 month', '-1 week'),
            'f_change_orismenou_ews' => $fake->greekDate('+1 month', '+6 months'),
            'f_mek_afm' => $fake->afm(),
            'f_file' => '',
            'f_foreign_file' => '',
            'f_young_file' => '',
        ];
    }

    /**
     * Configure for a specific branch.
     */
    public function forBranch(int|string $branchCode): static
    {
        return $this->state([
            'f_aa_pararthmatos' => (string) $branchCode,
        ]);
    }

    /**
     * Configure the original E3.3 declaration whose schedule changes.
     */
    public function forDeclaration(string $protocol, string $date): static
    {
        return $this->state([
            'f_protocol_sx' => $protocol,
            'f_date_ypovolis_sx' => $date,
        ]);
    }

    /**
     * Configure the new schedule as an attached file.
     */
    public function withAttachedSchedule(): static
    {
        return $this->state([
            'f_change_wres_external' => '1',
        ]);
    }
}
