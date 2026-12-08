<?php

declare(strict_types=1);

namespace App\Services\Production\Formula;

use App\Exceptions\Production\FormulaException;

/**
 * Evaluates a parsed formula with exact fractions. Division by zero, a negative or non-positive result, and an
 * unknown variable are errors, never a silent zero (URT-13).
 */
final readonly class FormulaEvaluator
{
    public function __construct(private FormulaParser $parser = new FormulaParser) {}

    /**
     * Checks syntax and the white list without evaluating.
     */
    public function validate(string $formula): void
    {
        $this->parser->parse($formula);
    }

    /**
     * @param  array<string, int>  $variables
     */
    public function evaluate(string $formula, array $variables): Rational
    {
        return $this->node($this->parser->parse($formula), $variables);
    }

    /**
     * @param  array<int, mixed>  $node
     * @param  array<string, int>  $variables
     */
    private function node(array $node, array $variables): Rational
    {
        return match ($node[0]) {
            'num' => new Rational($node[1]),
            'var' => new Rational($variables[$node[1]] ?? throw FormulaException::arithmetic('variable '.$node[1].' has no value')),
            'neg' => new Rational(0)->minus($this->node($node[1], $variables)),
            'bin' => $this->binary($node[1], $this->node($node[2], $variables), $this->node($node[3], $variables)),
            'call' => $this->call($node[1], $node[2], $variables),
            default => throw FormulaException::syntax('unknown node'),
        };
    }

    private function binary(string $op, Rational $left, Rational $right): Rational
    {
        return match ($op) {
            '+' => $left->plus($right),
            '-' => $left->minus($right),
            '*' => $left->times($right),
            default => $left->dividedBy($right),
        };
    }

    /**
     * @param  list<array<int, mixed>>  $arguments
     * @param  array<string, int>  $variables
     */
    private function call(string $name, array $arguments, array $variables): Rational
    {
        if ($name === 'if') {
            $condition = $arguments[0];
            $comparison = $this->node($condition[2], $variables)->compare($this->node($condition[3], $variables));
            $holds = match ($condition[1]) {
                '<' => $comparison < 0,
                '<=' => $comparison <= 0,
                '>' => $comparison > 0,
                '>=' => $comparison >= 0,
                default => $comparison === 0,
            };

            return $this->node($arguments[$holds ? 1 : 2], $variables);
        }

        $values = array_map(fn (array $argument): Rational => $this->node($argument, $variables), $arguments);

        return match ($name) {
            'ceil' => new Rational($values[0]->ceil()),
            'floor' => new Rational($values[0]->floor()),
            'round' => new Rational($values[0]->round()),
            'min' => $values[0]->compare($values[1]) <= 0 ? $values[0] : $values[1],
            default => $values[0]->compare($values[1]) >= 0 ? $values[0] : $values[1],
        };
    }
}
