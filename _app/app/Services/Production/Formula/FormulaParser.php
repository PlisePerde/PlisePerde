<?php

declare(strict_types=1);

namespace App\Services\Production\Formula;

use App\Exceptions\Production\FormulaException;

/**
 * Turns a formula into an abstract syntax tree. Only the white list of docs/03-domain/production.md §2 exists:
 * integer constants, six variables, + - * /, parentheses, and ceil/floor/round/min/max/if with comparisons only inside if.
 * Nothing is ever executed as PHP (URT-08, URT-09).
 *
 * Node shapes: ['num', int] | ['var', name] | ['neg', node] | ['bin', op, left, right] | ['call', name, nodes] | ['cmp', op, left, right]
 */
final class FormulaParser
{
    public const int MAX_NODES = 256;

    public const int MAX_DEPTH = 10;

    public const array VARIABLES = ['width_mm', 'height_mm', 'quantity', 'area_mm2', 'billable_area_mm2', 'roll_width_mm'];

    /** The roll width belongs to the line's material, so only material lines can use it (ADR-02-0489). */
    public const string ROLL_WIDTH = 'roll_width_mm';

    private const array FUNCTIONS = ['ceil' => 1, 'floor' => 1, 'round' => 1, 'min' => 2, 'max' => 2, 'if' => 3];

    /** @var list<array{string, string}> */
    private array $tokens = [];

    private int $position = 0;

    private int $nodes = 0;

    /**
     * @return array<int, mixed>
     */
    public function parse(string $formula): array
    {
        $this->tokens = $this->tokenize($formula);
        $this->position = 0;
        $this->nodes = 0;
        $tree = $this->expression(1);

        if ($this->position !== count($this->tokens)) {
            throw FormulaException::syntax('unexpected "'.$this->tokens[$this->position][1].'"');
        }

        return $tree;
    }

    /**
     * @return list<array{string, string}>
     */
    private function tokenize(string $formula): array
    {
        $tokens = [];
        $length = strlen($formula);
        $i = 0;

        while ($i < $length) {
            $char = $formula[$i];

            if ($char === ' ') {
                $i++;

                continue;
            }

            if (ctype_digit($char)) {
                $start = $i;

                while ($i < $length && ctype_digit($formula[$i])) {
                    $i++;
                }

                if ($i < $length && $formula[$i] === '.') {
                    throw FormulaException::notAllowed('decimal constant');
                }

                $tokens[] = ['num', substr($formula, $start, $i - $start)];

                continue;
            }

            if (ctype_alpha($char) || $char === '_') {
                $start = $i;

                while ($i < $length && (ctype_alnum($formula[$i]) || $formula[$i] === '_')) {
                    $i++;
                }

                $tokens[] = ['id', substr($formula, $start, $i - $start)];

                continue;
            }

            $two = substr($formula, $i, 2);

            if (in_array($two, ['<=', '>=', '=='], true)) {
                $tokens[] = ['cmp', $two];
                $i += 2;

                continue;
            }

            if (in_array($char, ['<', '>'], true)) {
                $tokens[] = ['cmp', $char];
                $i++;

                continue;
            }

            if (in_array($char, ['+', '-', '*', '/', '(', ')', ','], true)) {
                $tokens[] = ['op', $char];
                $i++;

                continue;
            }

            throw FormulaException::syntax('unexpected character "'.$char.'"');
        }

        return $tokens;
    }

    /**
     * Level 1: + -, level 2: * /. Comparisons are parsed only inside if().
     *
     * @return array<int, mixed>
     */
    private function expression(int $depth): array
    {
        $this->guard($depth);
        $left = $this->term($depth);

        while ($this->peekOp(['+', '-'])) {
            $op = $this->tokens[$this->position++][1];
            $left = $this->node(['bin', $op, $left, $this->term($depth)]);
        }

        return $left;
    }

    /**
     * @return array<int, mixed>
     */
    private function term(int $depth): array
    {
        $left = $this->unary($depth);

        while ($this->peekOp(['*', '/'])) {
            $op = $this->tokens[$this->position++][1];
            $left = $this->node(['bin', $op, $left, $this->unary($depth)]);
        }

        return $left;
    }

    /**
     * @return array<int, mixed>
     */
    private function unary(int $depth): array
    {
        if ($this->peekOp(['-'])) {
            $this->position++;

            return $this->node(['neg', $this->unary($depth)]);
        }

        return $this->primary($depth);
    }

    /**
     * @return array<int, mixed>
     */
    private function primary(int $depth): array
    {
        $this->guard($depth);
        $token = $this->tokens[$this->position] ?? null;

        if ($token === null) {
            throw FormulaException::syntax('formula ended early');
        }

        $this->position++;

        if ($token[0] === 'num') {
            return $this->node(['num', $this->constant($token[1])]);
        }

        if ($token[0] === 'op' && $token[1] === '(') {
            $inner = $this->expression($depth + 1);
            $this->expect(')');

            return $inner;
        }

        if ($token[0] === 'id') {
            if ($this->peekOp(['('])) {
                return $this->call($token[1], $depth);
            }

            if (! in_array($token[1], self::VARIABLES, true)) {
                throw FormulaException::notAllowed('variable '.$token[1]);
            }

            return $this->node(['var', $token[1]]);
        }

        throw FormulaException::syntax('unexpected "'.$token[1].'"');
    }

    /**
     * @return array<int, mixed>
     */
    private function call(string $name, int $depth): array
    {
        if (! isset(self::FUNCTIONS[$name])) {
            throw FormulaException::notAllowed('function '.$name);
        }

        $this->expect('(');
        $arguments = [];

        if ($name === 'if') {
            $arguments[] = $this->comparison($depth + 1);
            $this->expect(',');
            $arguments[] = $this->expression($depth + 1);
            $this->expect(',');
            $arguments[] = $this->expression($depth + 1);
        } else {
            $arguments[] = $this->expression($depth + 1);

            while ($this->peekOp([','])) {
                $this->position++;
                $arguments[] = $this->expression($depth + 1);
            }
        }

        $this->expect(')');

        if (count($arguments) !== self::FUNCTIONS[$name]) {
            throw FormulaException::syntax($name.'() takes '.self::FUNCTIONS[$name].' arguments');
        }

        return $this->node(['call', $name, $arguments]);
    }

    /**
     * @return array<int, mixed>
     */
    private function comparison(int $depth): array
    {
        $left = $this->expression($depth);
        $token = $this->tokens[$this->position] ?? null;

        if ($token === null || $token[0] !== 'cmp') {
            throw FormulaException::syntax('if() needs a comparison');
        }

        $this->position++;

        return $this->node(['cmp', $token[1], $left, $this->expression($depth)]);
    }

    /**
     * @param  list<string>  $ops
     */
    private function peekOp(array $ops): bool
    {
        $token = $this->tokens[$this->position] ?? null;

        return $token !== null && $token[0] === 'op' && in_array($token[1], $ops, true);
    }

    private function expect(string $op): void
    {
        if (! $this->peekOp([$op])) {
            throw FormulaException::syntax('expected "'.$op.'"');
        }

        $this->position++;
    }

    /**
     * @param  array<int, mixed>  $node
     * @return array<int, mixed>
     */
    private function node(array $node): array
    {
        if (++$this->nodes > self::MAX_NODES) {
            throw FormulaException::tooComplex();
        }

        return $node;
    }

    private function guard(int $depth): void
    {
        if ($depth > self::MAX_DEPTH) {
            throw FormulaException::tooComplex();
        }
    }

    /**
     * A constant that does not fit an integer would be clipped silently to PHP_INT_MAX, so it is a syntax error instead.
     */
    private function constant(string $digits): int
    {
        $value = (int) $digits;

        if ((string) $value !== (ltrim($digits, '0') === '' ? '0' : ltrim($digits, '0'))) {
            throw FormulaException::syntax('the constant '.$digits.' is too large');
        }

        return $value;
    }
}
