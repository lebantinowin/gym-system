<?php

namespace App\Support;

final class MemberCode
{
    // Stable across edits and restores. The check digits detect common typos.
    public static function format(int $id): string
    {
        return sprintf('GYM-%06d-%02d', $id, $id % 97);
    }

    public static function parse(string $input): ?int
    {
        $code = str_replace([' ', '-'], '', strtoupper(trim($input)));
        if (! preg_match('/^(?:GYM)?([0-9]{6,19})([0-9]{2})$/D', $code, $parts)) {
            return null;
        }

        $id = (int) $parts[1];
        if ($id < 1 || sprintf('%06d%02d', $id, $id % 97) !== $parts[1].$parts[2]) {
            return null;
        }

        return $id;
    }
}
