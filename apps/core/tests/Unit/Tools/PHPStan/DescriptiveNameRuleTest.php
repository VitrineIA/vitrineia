<?php

declare(strict_types=1);

namespace Tests\Unit\Tools\PHPStan;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use Tools\PHPStan\DescriptiveNameRule;

/**
 * @extends RuleTestCase<DescriptiveNameRule>
 */
final class DescriptiveNameRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new DescriptiveNameRule();
    }

    public function test_reports_abbreviated_names(): void
    {
        $this->analyse([__DIR__.'/Data/AbbreviatedNames.php'], [
            ['Nome abreviado "$em": use $entityManager. Regra 6 do Object Calisthenics ("não abrevie"); ver CLAUDE.md.', 9],
            ['Nome abreviado "$db": use $connection ou database. Regra 6 do Object Calisthenics ("não abrevie"); ver CLAUDE.md.', 12],
            ['Nome abreviado "$userRepo": "repo" é abreviação; use repository. Regra 6 do Object Calisthenics ("não abrevie"); ver CLAUDE.md.', 14],
            ['Nome abreviado "$i": use uma palavra que diga o que a variável guarda. Regra 6 do Object Calisthenics ("não abrevie"); ver CLAUDE.md.', 15],
            ['Nome abreviado "$e": use $exception (ou event). Regra 6 do Object Calisthenics ("não abrevie"); ver CLAUDE.md.', 18],
            ['Nome abreviado "$storeA": a parte "a" é uma letra solta; use uma palavra (ex.: $firstStore em vez de $storeA). Regra 6 do Object Calisthenics ("não abrevie"); ver CLAUDE.md.', 23],
            ['Nome abreviado "toDb": "db" é abreviação; use connection ou database. Regra 6 do Object Calisthenics ("não abrevie"); ver CLAUDE.md.', 27],
        ]);
    }

    public function test_accepts_descriptive_names_and_real_acronyms(): void
    {
        $this->analyse([__DIR__.'/Data/DescriptiveNames.php'], []);
    }
}
