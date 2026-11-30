<?php

namespace OxygenSuite\OxygenErgani\Factories\Training;

use OxygenSuite\OxygenErgani\Factories\Factory;

/**
 * Factory for creating PracticalTrainingBranchChangeDeclaration instances with fake data.
 *
 * @extends Factory<\OxygenSuite\OxygenErgani\Models\Training\PracticalTrainingBranchChangeDeclaration>
 */
class PracticalTrainingBranchChangeDeclarationFactory extends Factory
{
    /**
     * Define the default attribute values for PracticalTrainingBranchChangeDeclaration.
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
            'f_cpractice_date' => $fake->greekDate('-1 week', 'now'),
            'f_cpractice_mpa_aa' => (string) $fake->numberBetween(1, 20),
            'f_cpractice_mpa_stakod' => (string) $fake->numberBetween(1000, 9999),
            'f_cpractice_mpa_kallikratis' => '91860101',
            'f_cpractice_mpa_men' => (string) $fake->numberBetween(0, 50),
            'f_cpractice_mpa_women' => (string) $fake->numberBetween(0, 50),
            'f_cpractice_mpa_minors' => '0',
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
     * Configure the original E3.3 declaration whose branch changes.
     */
    public function forDeclaration(string $protocol, string $date): static
    {
        return $this->state([
            'f_protocol_sx' => $protocol,
            'f_date_ypovolis_sx' => $date,
        ]);
    }

    /**
     * Configure the new branch of the practical training business.
     */
    public function toBranch(int|string $branchCode, string $activityCode = '4673', string $municipalityCode = '91860101'): static
    {
        return $this->state([
            'f_cpractice_mpa_aa' => (string) $branchCode,
            'f_cpractice_mpa_stakod' => $activityCode,
            'f_cpractice_mpa_kallikratis' => $municipalityCode,
        ]);
    }
}
