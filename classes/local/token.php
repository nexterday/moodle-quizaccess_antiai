<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace quizaccess_antiai\local;

/**
 * Signs the reports of a page, so that a report belongs to one person, one attempt and one kind of page.
 *
 * The token does not prove that the browser tells the truth. It only stops reports for other attempts, and reports of a
 * question page that pretend to come from the check in front of it.
 *
 * @package   quizaccess_antiai
 * @copyright 2027 Nexterday {@link https://github.com/Nexterday}
 * @author    Nexterday
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class token {
    /** @var string The page that checks before questions are sent. */
    public const GATE = 'gate';

    /** @var string A page with questions. */
    public const PAGE = 'page';

    /** @var int[] How long a token is good for. Students may stay on one page for hours. */
    private const LIFETIME = [self::GATE => 15 * MINSECS, self::PAGE => DAYSECS];

    /**
     * Makes a token.
     *
     * @param int $attemptid
     * @param int $userid
     * @param string $source one of the constants of this class
     * @param int $now
     * @return string
     */
    public static function create(int $attemptid, int $userid, string $source, int $now): string {
        return $now . '-' . hash_hmac('sha256', "$attemptid|$userid|$source|$now", self::secret());
    }

    /**
     * Checks a token.
     *
     * @param string $token
     * @param int $attemptid
     * @param int $userid
     * @param string $source
     * @param int $now
     * @return bool
     */
    public static function is_valid(string $token, int $attemptid, int $userid, string $source, int $now): bool {
        if (!isset(self::LIFETIME[$source])) {
            return false;
        }
        $time = (int)$token;
        return $time <= $now && $time > $now - self::LIFETIME[$source]
            && hash_equals(self::create($attemptid, $userid, $source, $time), $token);
    }

    /**
     * The secret of this site, made when it is needed first.
     *
     * @return string
     */
    private static function secret(): string {
        $secret = get_config('quizaccess_antiai', 'secret');
        if (!$secret) {
            $secret = random_string(40);
            set_config('secret', $secret, 'quizaccess_antiai');
        }
        return $secret;
    }
}
