<?php

use App\Kb;

it('knows what the app knows', function () {
    expect(Kb::substance('banned-phthalates')['level'])->toBe('swap')
        ->and(Kb::substance('propylparaben')['level'])->toBe('know')
        ->and(Kb::substance('pfas')['hormones'])->toBe(['thyroid' => 'human'])
        ->and(Kb::substance('propylparaben')['sources'])->toContain('Commission Regulation (EU) No 1004/2014')
        ->and(Kb::medicine('medroxyprogesterone')['questions'])->not->toBeEmpty()
        ->and(Kb::medicine('cyproterone')['family'])->toBe('Progestin')
        ->and(Kb::substance('nothing'))->toBeNull()
        ->and(Kb::medicine('desogestrel'))->toBeNull();
});

it('says when it was exported', function () {
    expect(Kb::exported())->toMatch('/^\d{4}-\d{2}-\d{2}$/');
});
