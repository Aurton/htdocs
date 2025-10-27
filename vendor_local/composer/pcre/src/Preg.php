<?php
namespace Composer\Pcre;

/**
 * Минимальный полифилл для функций, которые использует PhpSpreadsheet.
 * Достаточно проксировать на стандартные preg_*.
 */
final class Preg
{
    public static function isMatch($pattern, $subject)
    {
        return preg_match($pattern, $subject) === 1;
    }

    public static function match($pattern, $subject, &$matches = null, $flags = 0, $offset = 0)
    {
        return preg_match($pattern, $subject, $matches, $flags, $offset);
    }

    public static function replace($pattern, $replacement, $subject, $limit = -1, &$count = null)
    {
        $result = preg_replace($pattern, $replacement, $subject, $limit, $c);
        if (func_num_args() >= 5) { $count = $c; }
        return $result;
    }

    public static function split($pattern, $subject, $limit = -1, $flags = 0)
    {
        return preg_split($pattern, $subject, $limit, $flags);
    }
}