<?php

namespace App\Knowledge;

/**
 * A forward-chaining rule: if every body item holds then every head pattern is added.
 *
 * Terms inside patterns are either a Term or ['var' => 'name'].
 * Body items: ['type' => 'pattern', 's' => .., 'p' => .., 'o' => ..]
 *             ['type' => 'builtin', 'name' => 'greaterThan', 'args' => [..]]
 */
final class Rule
{
    public function __construct(
        public readonly string $name,
        public readonly array $body,
        public readonly array $head,
        public readonly string $text,
        public readonly string $comment = '',
    ) {}
}
