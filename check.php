<?php

declare(strict_types=1);

use Studeo\Check\Engine\RuleSet;
use Studeo\Check\Profiles\Cap1Rules;
use Studeo\Check\Profiles\LaravelRules;
use Studeo\Check\Rules\Laravel\ActionShape;
use Studeo\Check\Rules\Laravel\SystemActionUsage;
use Studeo\Cms\Support\InputData;
use Studeo\Cms\Support\OutputData;
use Studeo\Cms\Support\PublicAction;

if (! class_exists(CmsCheckRules::class, false)) {
    final class CmsCheckRules
    {
        public function rules(): RuleSet
        {
            return Cap1Rules::make()->rules()->merge(
                RuleSet::of(
                    ActionShape::options(),
                    SystemActionUsage::options(
                        systemAttribute: PublicAction::class,
                    ),
                ),
                LaravelRules::make(
                    inputBase: InputData::class,
                    outputBase: OutputData::class,
                )->rules(),
            );
        }
    }
}

return CmsCheckRules::class;
