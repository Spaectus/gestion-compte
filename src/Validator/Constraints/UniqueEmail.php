<?php

// src/App/Validator/Constraints/UniqueEmail.php

namespace App\Validator\Constraints;

use Symfony\Component\Validator\Constraint;

/**
 * @Annotation
 */
#[\Attribute(\Attribute::TARGET_PROPERTY | \Attribute::TARGET_METHOD | \Attribute::TARGET_CLASS)]
class UniqueEmail extends Constraint
{
    public $message = 'Cet email est déjà utilisé.';
}
