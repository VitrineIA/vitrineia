<?php

declare(strict_types=1);

namespace Modules\IAM\Presentation\Http;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Constraints as Assert;

final class Constraints
{
    /** @return list<Constraint> */
    public static function email(): array
    {
        return [new Assert\NotBlank(), new Assert\Type('string'), new Assert\Email(mode: Assert\Email::VALIDATION_MODE_HTML5), new Assert\Length(max: 254)];
    }

    /** @return list<Constraint> */
    public static function newPassword(): array
    {
        return [
            new Assert\NotBlank(),
            new Assert\Type('string'),
            new Assert\Length(min: 8, max: 4096, minMessage: 'A senha deve ter pelo menos {{ limit }} caracteres.'),
        ];
    }

    /** @return list<Constraint> */
    public static function token(): array
    {
        return [new Assert\NotBlank(), new Assert\Type('string'), new Assert\Length(max: 512)];
    }

    /** @return list<Constraint> */
    public static function role(): array
    {
        return [new Assert\NotBlank(), new Assert\Choice(choices: ['owner', 'manager'])];
    }
}
