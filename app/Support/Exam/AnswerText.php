<?php

namespace App\Support\Exam;

/**
 * When a saved answer counts as answered (F-9): it holds something other than blank characters.
 * The same character list is in resources/js/exam-attempt.js (isAnswered); change both together.
 */
final class AnswerText
{
    /**
     * Blank characters, one explicit list so PHP and JavaScript agree: tab, line feed, vertical
     * tab, form feed, carriage return, space, no-break space, zero-width space, BOM.
     */
    public const BLANK_PATTERN = '/[\t\n\x{000B}\f\r \x{00A0}\x{200B}\x{FEFF}]+/u';

    public static function hasContent(mixed $answer): bool
    {
        if (is_string($answer)) {
            return preg_replace(self::BLANK_PATTERN, '', $answer) !== '';
        }

        return filled($answer);
    }
}
