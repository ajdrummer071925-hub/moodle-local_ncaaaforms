<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * CLO evidence: outcome ratings and quiz questions tagged with a CLO code ("CLO 2.1"), combined per student.
 *
 * A student achieves a CLO when the average of all their evidence for it reaches the achievement mark:
 * outcome ratings in the upper half of the scale, quiz questions at or above the question threshold (default 60%).
 * The CLO's actual level is the percentage of students who achieve it.
 *
 * @package    local_ncaaaforms
 * @copyright  2026 Anthony Josh B. Martinez
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_ncaaaforms;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/gradelib.php');

/**
 * CLO evidence engine.
 */
class cloevidence {
    /** Tag pattern for a CLO code. */
    public const TAGRE = '/^\s*CLO\s*([0-9]+(?:\.[0-9]+)*)\s*$/i';

    /**
     * CLO code of a tag name, or null.
     *
     * @param string $tag
     * @return string|null
     */
    public static function code_of(string $tag): ?string {
        return preg_match(self::TAGRE, $tag, $m) ? $m[1] : null;
    }

    /**
     * Question pass mark (0..1).
     *
     * @return float
     */
    public static function threshold(): float {
        $t = (float)(get_config('local_ncaaaforms', 'qthreshold') ?: 60);
        return max(0.05, min(0.95, $t / 100));
    }

    /**
     * CLO codes per question id, from question tags.
     *
     * @param int[] $qids
     * @return array qid => [codes]
     */
    public static function question_codes(array $qids): array {
        $out = [];
        if (!$qids) {
            return $out;
        }
        foreach (\core_tag_tag::get_items_tags('core_question', 'question', array_values($qids)) as $qid => $tags) {
            foreach ($tags as $t) {
                if ($code = self::code_of($t->rawname ?? $t->name)) {
                    $out[$qid][$code] = $code;
                }
            }
        }
        return $out;
    }

    /**
     * Per-student question scores per CLO, from each student's best finished attempt of every quiz.
     *
     * @param int $courseid
     * @param int[] $students
     * @return array [code => [userid => [quizid => [marks, maxmarks]]], code => number of tagged questions]
     */
    public static function question_scores(int $courseid, array $students): array {
        global $DB;
        if (!$students) {
            return [[], []];
        }
        $sql = "SELECT qa.id, quiza.userid, quiza.quiz, quiza.id AS attemptid, quiza.sumgrades, qa.questionid, qa.maxmark,
                       qas.fraction
                  FROM {quiz_attempts} quiza
                  JOIN {quiz} q ON q.id = quiza.quiz AND q.course = :courseid
                  JOIN {question_attempts} qa ON qa.questionusageid = quiza.uniqueid
                  JOIN {question_attempt_steps} qas ON qas.questionattemptid = qa.id
                 WHERE quiza.state = 'finished' AND quiza.preview = 0
                   AND qas.sequencenumber = (SELECT MAX(s2.sequencenumber) FROM {question_attempt_steps} s2
                                              WHERE s2.questionattemptid = qa.id)";
        $rows = $DB->get_records_sql($sql, ['courseid' => $courseid]);
        if (!$rows) {
            return [[], []];
        }
        $students = array_flip($students);
        // Best attempt per user and quiz.
        $best = [];
        foreach ($rows as $r) {
            if (!isset($students[$r->userid])) {
                continue;
            }
            $k = $r->userid . ':' . $r->quiz;
            if (
                !isset($best[$k]) || (float)$r->sumgrades > $best[$k][0] ||
                    ((float)$r->sumgrades === $best[$k][0] && $r->attemptid > $best[$k][1])
            ) {
                $best[$k] = [(float)$r->sumgrades, (int)$r->attemptid];
            }
        }
        $codes = self::question_codes(array_unique(array_map(function ($r) {
            return (int)$r->questionid;
        }, $rows)));
        $scores = [];
        $qcount = [];
        foreach ($rows as $r) {
            $k = $r->userid . ':' . $r->quiz;
            if (!isset($best[$k]) || $best[$k][1] !== (int)$r->attemptid || empty($codes[$r->questionid])) {
                continue;
            }
            $max = (float)$r->maxmark;
            if ($max <= 0) {
                continue;
            }
            $got = $max * (float)($r->fraction ?? 0);
            foreach ($codes[$r->questionid] as $code) {
                $scores[$code][$r->userid][$r->quiz][0] = ($scores[$code][$r->userid][$r->quiz][0] ?? 0) + $got;
                $scores[$code][$r->userid][$r->quiz][1] = ($scores[$code][$r->userid][$r->quiz][1] ?? 0) + $max;
                $qcount[$code][$r->quiz . ':' . $r->questionid] = true;
            }
        }
        return [$scores, array_map('count', $qcount)];
    }

    /**
     * Per-student normalised outcome ratings per outcome id (0..1, achieved at 0.5).
     *
     * @param int $courseid
     * @param int[] $students
     * @return array oid => [userid => [values]], and item counts per oid
     */
    public static function outcome_scores(int $courseid, array $students): array {
        $out = [];
        $items = [];
        if (!$students) {
            return [$out, $items];
        }
        foreach (\grade_item::fetch_all(['courseid' => $courseid]) ?: [] as $item) {
            if (empty($item->outcomeid)) {
                continue;
            }
            $range = (float)$item->grademax - (float)$item->grademin;
            if ($range <= 0) {
                continue;
            }
            $oid = (int)$item->outcomeid;
            $items[$oid] = ($items[$oid] ?? 0) + 1;
            foreach (\grade_grade::fetch_users_grades($item, $students, false) as $g) {
                if ($g->finalgrade !== null) {
                    $out[$oid][$g->userid][] = ((float)$g->finalgrade - (float)$item->grademin) / $range;
                }
            }
        }
        return [$out, $items];
    }

    /**
     * Actual level of each CLO, combining outcome ratings and tagged quiz questions.
     *
     * @param int $courseid
     * @param int[] $students
     * @param array $clos [code => outcomeid|null]
     * @return array code => [actual, students, outcomes (items), questions, achieved]
     */
    public static function attainment(int $courseid, array $students, array $clos): array {
        [$oscores, $oitems] = self::outcome_scores($courseid, $students);
        [$qscores, $qcount] = self::question_scores($courseid, $students);
        $t = self::threshold();
        $codes = array_unique(array_merge(array_keys($clos), array_keys($qscores)));
        $out = [];
        foreach ($codes as $code) {
            $oid = $clos[$code] ?? null;
            $per = [];
            if ($oid && !empty($oscores[$oid])) {
                foreach ($oscores[$oid] as $uid => $vals) {
                    foreach ($vals as $v) {
                        $per[$uid][] = $v;
                    }
                }
            }
            foreach ($qscores[$code] ?? [] as $uid => $quizzes) {
                // Each quiz is one piece of evidence, like each rated activity.
                foreach ($quizzes as [$got, $max]) {
                    $f = $max > 0 ? $got / $max : 0;
                    // Map the quiz score so the pass mark sits at 0.5, like the middle of an outcome scale.
                    $per[$uid][] = $f < $t ? 0.5 * $f / $t : 0.5 + 0.5 * ($f - $t) / (1 - $t);
                }
            }
            if (!$per) {
                continue;
            }
            $achieved = 0;
            foreach ($per as $vals) {
                if (array_sum($vals) / count($vals) >= 0.5 - 0.00001) {
                    $achieved++;
                }
            }
            $out[(string)$code] = [
                'actual' => round($achieved / count($per) * 100, 1),
                'students' => count($per),
                'achieved' => $achieved,
                'outcomes' => $oid ? (int)($oitems[$oid] ?? 0) : 0,
                'questions' => (int)($qcount[$code] ?? 0),
            ];
        }
        return $out;
    }

    /**
     * Questions of a quiz with their current CLO tags (latest version of each question; random slots skipped).
     *
     * @param int $quizid
     * @return array
     */
    public static function quiz_questions(int $quizid): array {
        global $DB;
        $sql = "SELECT slot.id AS slotid, slot.slot, qbe.id AS entryid, q.id AS questionid, q.name, q.questiontext,
                       q.qtype, qc.contextid
                  FROM {quiz_slots} slot
                  JOIN {question_references} qr ON qr.itemid = slot.id AND qr.component = 'mod_quiz'
                       AND qr.questionarea = 'slot'
                  JOIN {question_bank_entries} qbe ON qbe.id = qr.questionbankentryid
                  JOIN {question_categories} qc ON qc.id = qbe.questioncategoryid
                  JOIN {question_versions} qv ON qv.questionbankentryid = qbe.id
                  JOIN {question} q ON q.id = qv.questionid
                 WHERE slot.quizid = :quizid
                   AND qv.version = (SELECT MAX(v2.version) FROM {question_versions} v2
                                      WHERE v2.questionbankentryid = qbe.id)
              ORDER BY slot.slot";
        $rows = array_values($DB->get_records_sql($sql, ['quizid' => $quizid]));
        $codes = self::question_codes(array_map(function ($r) {
            return (int)$r->questionid;
        }, $rows));
        foreach ($rows as $r) {
            $r->codes = array_values($codes[$r->questionid] ?? []);
        }
        return $rows;
    }

    /**
     * Set the CLO tags of a question (every version of it), keeping its other tags.
     *
     * @param int $entryid question bank entry
     * @param int $contextid question category context
     * @param string[] $codes CLO codes
     */
    public static function set_codes(int $entryid, int $contextid, array $codes): void {
        global $DB;
        $ctx = \context::instance_by_id($contextid);
        foreach ($DB->get_fieldset_select('question_versions', 'questionid', 'questionbankentryid = ?', [$entryid]) as $qid) {
            $keep = [];
            foreach (\core_tag_tag::get_item_tags_array('core_question', 'question', $qid) as $name) {
                if (self::code_of($name) === null) {
                    $keep[] = $name;
                }
            }
            foreach ($codes as $c) {
                $keep[] = 'CLO ' . $c;
            }
            \core_tag_tag::set_item_tags('core_question', 'question', $qid, $ctx, array_values(array_unique($keep)));
        }
    }

    /**
     * Number of tagged questions per CLO across the course's quizzes.
     *
     * @param int $courseid
     * @return array code => n
     */
    public static function course_tag_counts(int $courseid): array {
        global $DB;
        $out = [];
        foreach ($DB->get_records('quiz', ['course' => $courseid], '', 'id') as $quiz) {
            foreach (self::quiz_questions($quiz->id) as $q) {
                foreach ($q->codes as $c) {
                    $out[$c] = ($out[$c] ?? 0) + 1;
                }
            }
        }
        return $out;
    }
}
