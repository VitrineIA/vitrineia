<?php

declare(strict_types=1);

namespace Modules\Shared\Infrastructure\Persistence;

/**
 * Reconstrói objetos de domínio a partir do banco sem chamar o construtor (que registraria eventos).
 */
final class Reflector
{
    /**
     * @template T of object
     *
     * @param class-string<T>      $class
     * @param array<string, mixed> $properties
     *
     * @return T
     */
    public static function hydrate(string $class, array $properties): object
    {
        $reflection = new \ReflectionClass($class);
        $object = $reflection->newInstanceWithoutConstructor();
        foreach ($properties as $name => $value) {
            $reflection->getProperty($name)->setValue($object, $value);
        }

        return $object;
    }
}
