<?php

declare(strict_types=1);

namespace Modules\IAM\Domain\ValueObject;

use Modules\Shared\Domain\ValueObject;

/**
 * Vínculo com um provedor externo (ex.: Google). Identificado pelo `subject` do provedor, nunca pelo e-mail.
 */
final class ExternalIdentity extends ValueObject
{
    public const string GOOGLE = 'google';

    public function __construct(
        public readonly string $provider,
        public readonly string $subject,
        public readonly \DateTimeImmutable $linkedAt,
    ) {
        if ('' === $provider || '' === $subject) {
            throw new \InvalidArgumentException('External identity requires provider and subject.');
        }
    }

    public function equals(ValueObject $other): bool
    {
        return $other instanceof self && $this->provider === $other->provider && $this->subject === $other->subject;
    }
}
