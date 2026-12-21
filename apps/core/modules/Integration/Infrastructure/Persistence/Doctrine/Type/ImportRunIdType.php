<?php

declare(strict_types=1);

namespace Modules\Integration\Infrastructure\Persistence\Doctrine\Type;

use Modules\Integration\Domain\ValueObject\ImportRunId;
use Modules\Shared\Infrastructure\Persistence\Doctrine\Type\IdentityType;

/** @extends IdentityType<ImportRunId> */
final class ImportRunIdType extends IdentityType
{
    public const string NAME = 'integration_import_run_id';

    protected function identityClass(): string
    {
        return ImportRunId::class;
    }
}
