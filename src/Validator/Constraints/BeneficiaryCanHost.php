<?php

// src/App/Validator/Constraints/BeneficiaryCanHost.php

namespace App\Validator\Constraints;

use Symfony\Component\Validator\Constraint;

/**
 * @Annotation
 */
#[\Attribute(\Attribute::TARGET_PROPERTY | \Attribute::TARGET_METHOD | \Attribute::TARGET_CLASS)]
class BeneficiaryCanHost extends Constraint
{
    public $message = 'Le compte {{ host }} ne peux pas héberger un nouveau bénéficiaire. {{ reason }}';
}
