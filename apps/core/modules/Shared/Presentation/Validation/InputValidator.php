<?php

declare(strict_types=1);

namespace Modules\Shared\Presentation\Validation;

use Modules\Shared\Presentation\Http\ApiException;
use Symfony\Component\Validator\Constraints\Collection;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final readonly class InputValidator
{
    public function __construct(private ValidatorInterface $validator)
    {
    }

    /**
     * Valida o payload contra uma Collection e lança `validation_failed` com erros por campo.
     *
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    public function validate(array $data, Collection $constraints): array
    {
        $violations = $this->validator->validate($data, $constraints);
        if (0 === \count($violations)) {
            return $data;
        }

        $details = [];
        foreach ($violations as $violation) {
            $field = trim(str_replace(['][', '[', ']'], ['.', '', ''], $violation->getPropertyPath()), '.');
            $details['' === $field ? '_' : $field][] = (string) $violation->getMessage();
        }

        throw ApiException::validation($details);
    }
}
