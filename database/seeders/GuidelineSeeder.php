<?php

namespace Database\Seeders;

use App\Models\Guideline;
use Illuminate\Database\Seeder;

class GuidelineSeeder extends Seeder
{
    public function run(): void
    {
        $e9 = 'https://www.fda.gov/media/71336/download';
        $addendum = 'https://www.fda.gov/media/148473/download';

        $examples = [
            [
                'title' => 'Define the primary endpoint',
                'category' => 'Outcomes',
                'source' => 'ICH E9, §2.2.2',
                'source_url' => $e9.'#page=9',
                'instructions' => <<<'MD'
                Ask **what outcome would make a difference to patients, and when will you measure it?**

                - Record the measurement, units, assessment time and allowable visit window.
                - Specify how repeated measurements become one endpoint. For example, distinguish blood pressure at six months from change since baseline.
                - Compare the definition with the protocol and sample size calculation. Quote both sources if they disagree and ask the team to resolve the mismatch.
                MD,
            ],
            [
                'title' => 'Describe the treatment effect of interest',
                'category' => 'Estimands',
                'source' => 'ICH E9(R1), §§A.3.1–A.3.4',
                'source_url' => $addendum,
                'instructions' => <<<'MD'
                Start with **which treatments are we comparing, for whom, and what difference do we want to estimate?**

                1. Record the treatment conditions, target population, outcome and summary measure for comparing groups.
                2. Ask what could happen after randomization that would change the interpretation or existence of the outcome. Consider rescue medication or stopping treatment.
                3. For each event, ask how the clinical question should account for it. Record unresolved decisions for statistical review.

                Restate the full question in everyday language for the clinician to confirm.
                MD,
            ],
            [
                'title' => 'Specify who enters each analysis',
                'category' => 'Analysis populations',
                'source' => 'ICH E9, §5.2',
                'source_url' => $e9,
                'instructions' => <<<'MD'
                Ask **if someone switches treatment or never starts it, which group will they count toward?**

                - Describe the inclusion criteria, exclusions and treatment assignment rule separately for each planned analysis.
                - For each exclusion after randomization, request a justification and flag the potential for bias.
                - Check consistency with the clinical question. A label such as “modified intention to treat” alone leaves the membership rules unclear.
                MD,
            ],
            [
                'title' => 'Plan for missing outcomes',
                'category' => 'Missing data',
                'source' => 'ICH E9(R1), §§A.5.1–A.5.2',
                'source_url' => $addendum,
                'instructions' => <<<'MD'
                Ask **which measurements will you still need if a participant stops treatment?**

                - Identify observations needed to answer the clinical question and reasons they may be unavailable.
                - Request the planned method for handling missing values, the assumptions it relies on and reasons those assumptions are plausible.
                - Ask which alternative assumptions a sensitivity analysis will examine while targeting the same treatment effect.

                If the plan names a method alone, record the missing details as open questions.
                MD,
            ],
            [
                'title' => 'Account for multiple comparisons',
                'category' => 'Multiplicity',
                'source' => 'ICH E9, §5.6',
                'source_url' => $e9,
                'instructions' => <<<'MD'
                Ask **which individual results, or combinations of results, would count as trial success?**

                1. List confirmatory comparisons across endpoints, treatment arms, time points and interim analyses. Identify exploratory questions separately.
                2. Document the planned decision rule, testing order and error control strategy, or request a rationale if no adjustment is planned.
                3. Flag unclear success criteria and any proposed error control strategy for review by the trial statistician.
                MD,
            ],
        ];

        foreach ($examples as $example) {
            $guideline = Guideline::firstOrNew(['user_id' => null, 'title' => $example['title']]);
            $guideline->fill($example);
            if ($guideline->exists && $guideline->isDirty()) {
                $guideline->version++;
            }
            $guideline->save();
        }
    }
}
