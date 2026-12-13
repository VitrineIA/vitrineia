<?php

declare(strict_types=1);

namespace Modules\IAM\Domain\ValueObject;

use Modules\Shared\Domain\ValueObject;

/**
 * Vínculo de um usuário com um provedor externo (ex.: Google). Identificado pelo `subject` do provedor, nunca pelo e-mail.
 * Imutável: trocar o vínculo é remover e criar outro.
 */
final class ExternalIdentity extends ValueObject
{
    public const string GOOGLE = 'google';

    public function __construct(
        public readonly UserId $userId,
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
        return $other instanceof self && $this->userId->equals($other->userId) && $this->provider === $other->provider && $this->subject === $other->subject;
    }
}
