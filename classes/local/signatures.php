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
 * The signs by which Crowdly is recognised, as the administrator has set them.
 *
 * A wrong line is left out here or skipped in the browser: it must never stop an exam.
 *
 * @package   quizaccess_antiai
 * @copyright 2027 Nexterday {@link https://github.com/Nexterday}
 * @author    Nexterday
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class signatures {
    /** @var string[] Values that ship with the plugin. */
    public const DEFAULTS = [
        'extensions' => "idipjdgkafkkbklacjonnhkammdpigol\n"      // Crowdly, the question scraper.
            . "pninphncmkphpjgfffammoenglghcjii\n"                   // Perplexity.
            . "mhnlakgilnojmhinhkckjpncpbhabphi\n"                   // MaxAI.
            . "eanggfilgoajaocelnaflolkadkeghjp\n"                   // HARPA AI.
            . "ddlbpiadoechcolndfeaonajmngmhblj",
        'elements' => "[id^=\"crowdly\"]\n[id^=\"crowdvns\"]\n[class^=\"crowdly\"]\n[class*=\" crowdly\"]\n"
            . "iframe[src*=\"crowdly.sh\"]\nscript[src*=\"crowdly.sh\"]\nimg[src*=\"crowdly.sh\"]",
        'storage' => "crowdly\ncrowdvns",
        'probes' => "difoiogjjojoaoomphldepapgpbgkhkb/assets/icon.png\n"
            . "ofpnmcalabcbjgholdjcjblkibolbppb/assets/icon.png\n"
            . "camppjleccjaphfdbohjdohecfnoikec/assets/icon.png\n"
            . "iidnbdjijdkbmajdffnidomddglmieko/assets/icon.png\n"
            . "kbfnbcaeplbcioakkpcpgfkobkghlhen/src/js/bundle.js",
    ];

    /** @var int Upper limit of lines for each list. */
    private const MAX_LINES = 40;

    /**
     * The lines of one list.
     *
     * @param string $name extensions, elements, storage or probes
     * @return string[]
     */
    public static function get(string $name): array {
        $value = get_config('quizaccess_antiai', $name);
        $lines = preg_split('/\R/', $value === false ? self::DEFAULTS[$name] : (string)$value);
        $lines = array_filter(array_map('trim', $lines), fn(string $line) => $line !== '' && strlen($line) <= 200);
        if ($name === 'storage') {
            // A very short beginning would also match data of Moodle itself.
            $lines = array_filter($lines, fn(string $line) => strlen($line) >= 4);
        } else if ($name === 'extensions') {
            $lines = array_filter($lines, fn(string $line) => preg_match('~^[a-p]{32}$~', $line));
        } else if ($name === 'probes') {
            // The id of a Chromium extension has 32 letters from a to p, followed by the path of a public file.
            $lines = array_filter($lines, fn(string $line) => preg_match('~^[a-p]{32}/[\w./-]+$~', $line));
        }
        return array_slice(array_values(array_unique($lines)), 0, self::MAX_LINES);
    }
}
