<?php

declare(strict_types=1);

namespace Tools\PHPStan;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Nomes descritivos: variáveis, parâmetros, propriedades e métodos não podem ser abreviados.
 * Object Calisthenics, regra 6 ("não abrevie"), e Clean Code ("nomes que revelam a intenção").
 *
 * Exemplos: $em -> $entityManager, $db -> $connection, $e -> $exception, $i -> $index.
 * Siglas que são o nome real da coisa continuam valendo: $id, $url, $uri, $ip, $json, $html, $jwt.
 *
 * @implements Rule<Node>
 */
final class DescriptiveNameRule implements Rule
{
    public const string IDENTIFIER = 'vitrineia.descriptiveName';

    /** Palavras curtas que já são o nome completo (inclusive nomes como MembershipView::of()). */
    private const array ALLOWED_SHORT_NAMES = ['id', 'ip', 'to', 'me', 'of', 'at', 'by', 'on', 'is', 'as'];

    /** Abreviação => nome sugerido. Vale para o nome inteiro ou para uma parte dele ($userRepo, $dbConnection). */
    private const array ABBREVIATIONS = [
        'addr' => 'address', 'amt' => 'amount', 'arg' => 'argument', 'args' => 'arguments',
        'arr' => 'items (ou o que a lista contém)', 'attr' => 'attribute', 'attrs' => 'attributes',
        'auth' => 'authentication ou authorization', 'cb' => 'callback', 'cfg' => 'configuration',
        'cnt' => 'count', 'conf' => 'configuration', 'conn' => 'connection', 'ctx' => 'context',
        'cta' => 'callToAction', 'cur' => 'current', 'curr' => 'current', 'db' => 'connection ou database',
        'def' => 'definition', 'desc' => 'description', 'dest' => 'destination', 'dir' => 'directory',
        'dst' => 'destination', 'dt' => 'dateTime', 'e' => 'exception (ou event)', 'em' => 'entityManager',
        'env' => 'environment', 'err' => 'error', 'ev' => 'event', 'evt' => 'event', 'ex' => 'exception',
        'exc' => 'exception', 'fn' => 'callback', 'idx' => 'index', 'impl' => 'implementation',
        'io' => 'console', 'len' => 'length', 'mgr' => 'manager', 'msg' => 'message', 'msgs' => 'messages',
        'nr' => 'number', 'num' => 'number', 'obj' => 'object', 'opt' => 'option', 'opts' => 'options',
        'param' => 'parameter', 'params' => 'parameters', 'pid' => 'processId', 'pos' => 'position',
        'prev' => 'previous', 'pwd' => 'password', 'qty' => 'quantity', 'ref' => 'reflection ou reference',
        'repo' => 'repository', 'repos' => 'repositories', 'req' => 'request', 'res' => 'response ou result',
        'resp' => 'response', 'rsm' => 'resultSetMapping', 'sess' => 'session', 'src' => 'source',
        'stmt' => 'statement', 'str' => 'text', 'svc' => 'service', 'tmp' => 'temporary', 'ts' => 'timestamp',
        'ttl' => 'timeToLive', 'tx' => 'transaction', 'trx' => 'transaction', 'ua' => 'userAgent',
        'usr' => 'user', 'util' => 'utility', 'val' => 'value', 'vals' => 'values', 'vo' => 'valueObject',
    ];

    public function getNodeType(): string
    {
        return Node::class;
    }

    /**
     * Só onde o nome nasce (parâmetro, propriedade, método, atribuição, foreach, catch), para avisar uma vez.
     *
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $prefix = $node instanceof Node\Stmt\ClassMethod ? '' : '$';
        $errors = [];
        foreach (self::declaredNames($node) as $name) {
            $problem = self::problem($name);
            if (null !== $problem) {
                $errors[] = RuleErrorBuilder::message(\sprintf(
                    'Nome abreviado "%s%s": %s Regra 6 do Object Calisthenics ("não abrevie"); ver CLAUDE.md.',
                    $prefix,
                    $name,
                    $problem,
                ))->identifier(self::IDENTIFIER)->build();
            }
        }

        return $errors;
    }

    /** @return list<string> */
    private static function declaredNames(Node $node): array
    {
        $targets = match (true) {
            $node instanceof Node\Param, $node instanceof Node\Stmt\Catch_ => [$node->var],
            $node instanceof Node\Expr\Assign, $node instanceof Node\Expr\AssignRef => [$node->var],
            $node instanceof Node\Stmt\Foreach_ => [$node->keyVar, $node->valueVar],
            $node instanceof Node\PropertyItem, $node instanceof Node\Stmt\ClassMethod => [$node->name->toString()],
            default => [],
        };

        $names = [];
        while ([] !== $targets) {
            $target = array_shift($targets);
            if (\is_string($target)) {
                $names[] = $target;
            } elseif ($target instanceof Node\Expr\Variable && \is_string($target->name)) {
                $names[] = $target->name;
            } elseif ($target instanceof Node\Expr\List_ || $target instanceof Node\Expr\Array_) {
                foreach ($target->items as $item) {
                    $targets[] = $item?->value;
                }
            }
        }

        return array_values(array_filter(
            $names,
            static fn (string $name) => 'this' !== $name && 'GLOBALS' !== $name && (str_starts_with($name, '__') || !str_starts_with($name, '_')),
        ));
    }

    public static function problem(string $name): ?string
    {
        $lower = strtolower($name);
        if (\in_array($lower, self::ALLOWED_SHORT_NAMES, true)) {
            return null;
        }
        if (isset(self::ABBREVIATIONS[$lower])) {
            return \sprintf('use $%s.', self::ABBREVIATIONS[$lower]);
        }
        if (str_starts_with($name, '__')) {
            return null; // métodos mágicos (__construct, __invoke...)
        }
        if (\strlen($name) <= 2) {
            return 'use uma palavra que diga o que a variável guarda.';
        }

        $words = preg_split('/(?<=[a-z0-9])(?=[A-Z])|_/', $name) ?: [$name];
        foreach ($words as $word) {
            $word = strtolower($word);
            if (isset(self::ABBREVIATIONS[$word])) {
                return \sprintf('"%s" é abreviação; use %s.', $word, self::ABBREVIATIONS[$word]);
            }
            // Em snake_case (nomes de teste) a letra solta é artigo ("test_link_a_account"); em camelCase é abreviação ($storeA).
            if (1 === \strlen($word) && !ctype_digit($word) && !str_contains($name, '_')) {
                return \sprintf('a parte "%s" é uma letra solta; use uma palavra (ex.: $firstStore em vez de $storeA).', $word);
            }
        }

        return null;
    }
}
