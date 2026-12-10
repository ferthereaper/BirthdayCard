<?php
declare(strict_types=1);

/**
 * Accepted answers per riddle. Everything is lowercased and stripped of
 * spaces/punctuation before comparing, so "Hu Tao", "hutao" and "HU-TAO"
 * are all the same.
 *
 * Add more spellings here if you want to accept them.
 */
const ANSWERS = [
    1 => ['hutao'],                              // Riddle 1: Hu Tao
    2 => ['wriothesley', 'dukewriothesley'],     // Riddle 2: Wriothesley
    3 => ['f'],                                  // Riddle 3: first letter
];

/** Max size of the saved photo, in bytes. */
const MAX_PHOTO_BYTES = 3 * 1024 * 1024;

function normalize_answer(string $text): string
{
    // Only a-z and 0-9 survive, so plain strtolower is enough (no mbstring needed).
    return preg_replace('/[^a-z0-9]/', '', strtolower($text)) ?? '';
}

function is_correct(int $step, string $answer): bool
{
    $given = normalize_answer($answer);
    if ($given === '') {
        return false;
    }

    foreach (ANSWERS[$step] ?? [] as $accepted) {
        if ($given === $accepted) {
            return true;
        }
        // Forgive a single typo on longer names (e.g. "wriothesly").
        if (strlen($accepted) >= 6 && levenshtein($given, $accepted) <= 1) {
            return true;
        }
    }
    return false;
}
