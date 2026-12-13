<?php

declare(strict_types=1);

namespace Tests\Unit\Migrations;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Toda migration se chama Version<timestamp>_<OQueFaz>.php e a classe tem o mesmo nome.
 * O timestamp dá a ordem (o Doctrine ordena pelo nome da classe); o sufixo diz o que ela faz.
 * Crie com `make make-migration CreateActivateTables`.
 */
final class MigrationNamingTest extends TestCase
{
    private const string FILE_PATTERN = '/^Version\d{14}_[A-Z][A-Za-z0-9]+\.php$/';

    /**
     * @return iterable<string, array{string}>
     */
    public static function migrationFiles(): iterable
    {
        $files = glob(\dirname(__DIR__, 3).'/migrations/*.php') ?: [];

        foreach ($files as $file) {
            yield basename($file) => [$file];
        }
    }

    #[DataProvider('migrationFiles')]
    public function test_migration_file_has_timestamp_and_description(string $file): void
    {
        self::assertMatchesRegularExpression(
            self::FILE_PATTERN,
            basename($file),
            'Use `make make-migration CreateActivateTables`: Version<timestamp>_<OQueFaz>.php.',
        );
    }

    #[DataProvider('migrationFiles')]
    public function test_class_name_matches_file_name(string $file): void
    {
        $className = basename($file, '.php');

        self::assertMatchesRegularExpression(
            '/^final class '.preg_quote($className, '/').' extends AbstractMigration$/m',
            (string) file_get_contents($file),
        );
    }

    public function test_there_is_at_least_one_migration(): void
    {
        self::assertNotEmpty(iterator_to_array(self::migrationFiles()));
    }
}
