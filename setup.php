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
 * Prepare a course for NCAAA: CLOs from the Course Specification become Moodle Outcomes linked to activities.
 *
 * @package    local_ncaaaforms
 * @copyright  2026 Anthony Josh B. Martinez
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_ncaaaforms\setup;

$courseid = required_param('courseid', PARAM_INT);
$course = get_course($courseid);
require_login($course);
$context = context_course::instance($courseid);
if (!setup::can_setup($course)) {
    throw new required_capability_exception($context, 'moodle/grade:manageoutcomes', 'nopermissions', '');
}
$url = new moodle_url('/local/ncaaaforms/setup.php', ['courseid' => $courseid]);
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_pagelayout('incourse');
$PAGE->set_title(get_string('setup_title', 'local_ncaaaforms'));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->navbar->add(
    get_string('pluginname', 'local_ncaaaforms'),
    new moodle_url('/local/ncaaaforms/index.php', ['courseid' => $courseid])
);
$PAGE->navbar->add(get_string('setup_title', 'local_ncaaaforms'));

if (optional_param('enableoutcomes', 0, PARAM_BOOL) && confirm_sesskey()) {
    require_capability('moodle/site:config', context_system::instance());
    set_config('enableoutcomes', 1);
    redirect($url);
}

[$spec, $clos] = setup::spec_clos($courseid);
$acts = setup::activities($courseid);

// Save CLO tags on quiz questions.
if (optional_param('tagquiz', 0, PARAM_INT) && data_submitted() && confirm_sesskey() && $clos) {
    $quizid = required_param('tagquiz', PARAM_INT);
    $quiz = $DB->get_record('quiz', ['id' => $quizid, 'course' => $courseid], '*', MUST_EXIST);
    $valid = array_column($clos, 'code');
    $posted = data_submitted();
    $n = 0;
    foreach (\local_ncaaaforms\cloevidence::quiz_questions($quizid) as $q) {
        $codes = [];
        foreach ((array)($posted->qclo[$q->entryid] ?? []) as $code => $on) {
            if ($on && in_array((string)$code, $valid, true)) {
                $codes[] = (string)$code;
            }
        }
        if ($codes != $q->codes) {
            \local_ncaaaforms\cloevidence::set_codes((int)$q->entryid, (int)$q->contextid, $codes);
            $n++;
        }
    }
    redirect(
        new moodle_url($url, ['quiz' => $quizid]) . '#ncf-qtag',
        get_string('setup_qtagged', 'local_ncaaaforms', $n),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

if (data_submitted() && confirm_sesskey() && $spec && $clos && !empty($CFG->enableoutcomes)) {
    $want = [];
    $posted = data_submitted();
    foreach ((array)($posted->link ?? []) as $key => $codes) {
        foreach ((array)$codes as $code => $on) {
            if ($on) {
                $want[clean_param($key, PARAM_RAW_TRIMMED)][clean_param($code, PARAM_RAW_TRIMMED)] = true;
            }
        }
    }
    $res = setup::apply($course, $clos, $want);
    $msg = get_string('setup_done', 'local_ncaaaforms', (object)$res);
    if ($res['kept']) {
        $msg .= ' ' . get_string('setup_kept', 'local_ncaaaforms', $res['kept']);
    }
    redirect(new moodle_url($url, ['done' => 1]), $msg, null, \core\output\notification::NOTIFY_SUCCESS);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('setup_title', 'local_ncaaaforms'));
echo html_writer::tag('p', get_string('setup_intro', 'local_ncaaaforms'), ['class' => 'lead']);

// Steps strip.
$steps = [get_string('setup_step1', 'local_ncaaaforms'), get_string('setup_step2', 'local_ncaaaforms'),
    get_string('setup_step3', 'local_ncaaaforms')];
echo html_writer::start_tag('ol', ['class' => 'ncf-steps']);
foreach ($steps as $s) {
    echo html_writer::tag('li', $s);
}
echo html_writer::end_tag('ol');

if (empty($CFG->enableoutcomes)) {
    $msg = get_string('setup_outcomesoff', 'local_ncaaaforms');
    if (has_capability('moodle/site:config', context_system::instance())) {
        $msg .= ' ' . html_writer::link(
            new moodle_url($url, ['enableoutcomes' => 1, 'sesskey' => sesskey()]),
            get_string('setup_enableoutcomes', 'local_ncaaaforms'),
            ['class' => 'btn btn-sm btn-primary ml-2']
        );
    }
    echo $OUTPUT->notification($msg, 'warning', false);
}
if (!$spec || !$clos) {
    echo $OUTPUT->notification(get_string('setup_nospec', 'local_ncaaaforms'), 'info', false);
    echo html_writer::link(
        new moodle_url('/local/ncaaaforms/edit.php', ['type' => 'coursespec', 'courseid' => $courseid]),
        get_string('new_coursespec', 'local_ncaaaforms'),
        ['class' => 'btn btn-primary']
    );
    echo $OUTPUT->footer();
    exit;
}

if ($spec->status !== 'approved') {
    echo $OUTPUT->notification(get_string(
        'setup_specnotapproved',
        'local_ncaaaforms',
        get_string('status_' . $spec->status, 'local_ncaaaforms')
    ), 'info', false);
}

// 1. CLOs.
echo $OUTPUT->heading('1. ' . get_string('setup_closhead', 'local_ncaaaforms'), 4);
echo html_writer::tag('p', get_string(
    'setup_closfrom',
    'local_ncaaaforms',
    html_writer::link(new moodle_url('/local/ncaaaforms/view.php', ['id' => $spec->id]), s($spec->title) . ' v' .
    $spec->docversion)
), ['class' => 'text-muted']);
$t = new html_table();
$t->attributes['class'] = 'generaltable ncf-setup-clos';
$t->head = [get_string('setup_code', 'local_ncaaaforms'), get_string('setup_clo', 'local_ncaaaforms'), 'PLO',
    get_string('setup_methods', 'local_ncaaaforms'), get_string('setup_moodleoutcome', 'local_ncaaaforms')];
foreach ($clos as $row) {
    $state = $row['outcomeid'] ?
        html_writer::span(get_string('setup_exists', 'local_ncaaaforms'), 'badge badge-success') :
        html_writer::span(get_string('setup_willcreate', 'local_ncaaaforms'), 'badge badge-info');
    $t->data[] = [html_writer::tag('strong', s($row['code'])), s($row['clo']),
        s(implode(', ', $row['plos'])), html_writer::span(s($row['methods']), 'small text-muted'), $state];
}
echo html_writer::table($t);

// 2. Grid.
echo $OUTPUT->heading('2. ' . get_string('setup_gridhead', 'local_ncaaaforms'), 4);
if (empty($CFG->enableoutcomes)) {
    echo $OUTPUT->notification(get_string('setup_gridneedsoutcomes', 'local_ncaaaforms'), 'info', false);
} else if (!$acts) {
    echo $OUTPUT->notification(get_string('setup_noactivities', 'local_ncaaaforms'), 'warning', false);
} else {
    echo html_writer::tag('p', get_string('setup_gridintro', 'local_ncaaaforms'), ['class' => 'text-muted']);

    echo html_writer::start_tag('form', ['method' => 'post', 'action' => $url->out(false), 'id' => 'ncf-setup']);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
    echo html_writer::div(
        html_writer::tag('button', '<i class="fa fa-magic" aria-hidden="true"></i> ' .
            get_string('setup_suggest', 'local_ncaaaforms'), ['type' => 'button',
                'class' => 'btn btn-sm btn-outline-secondary mr-2',
            'id' => 'ncf-suggest']) .
        html_writer::span('', 'small text-muted', ['id' => 'ncf-suggest-msg']),
        'mb-2'
    );

    $head = html_writer::tag('th', get_string('setup_activity', 'local_ncaaaforms'));
    foreach ($clos as $row) {
        $head .= html_writer::tag(
            'th',
            html_writer::tag('span', s($row['code']), ['title' => $row['clo']]) .
            html_writer::tag('div', s(implode(', ', $row['plos'])), ['class' => 'small text-muted font-weight-normal']),
            ['class' => 'text-center', 'data-methods' => core_text::strtolower($row['methods']),
            'data-group' => $row['group']]
        );
    }
    $body = '';
    foreach ($acts as $key => $act) {
        $icon = $OUTPUT->pix_icon('monologo', '', $act['modname'], ['class' => 'icon']);
        $cells = html_writer::tag('td', $icon . html_writer::link(new moodle_url(
            '/mod/' . $act['modname'] . '/view.php',
            ['id' => $act['cmid']]
        ), s($act['name'])), ['class' => 'ncf-actname', 'data-name' => core_text::strtolower($act['name'])]);
        foreach ($clos as $row) {
            $checked = $row['outcomeid'] && isset($act['links'][$row['outcomeid']]);
            $graded = $checked && !empty($act['graded'][$row['outcomeid']]);
            $attrs = ['type' => 'checkbox', 'name' => 'link[' . $key . '][' . $row['code'] . ']', 'value' => 1,
                'class' => 'ncf-link', 'aria-label' => $act['name'] . ' - CLO ' . $row['code']];
            if ($checked) {
                $attrs['checked'] = 'checked';
            }
            $cells .= html_writer::tag(
                'td',
                html_writer::empty_tag('input', $attrs) .
                ($graded ? html_writer::tag(
                    'div',
                    get_string('setup_rated', 'local_ncaaaforms'),
                    ['class' => 'small text-success']
                ) : ''),
                ['class' => 'text-center']
            );
        }
        $body .= html_writer::tag('tr', $cells);
    }
    echo html_writer::div(html_writer::tag('table', html_writer::tag('thead', html_writer::tag('tr', $head)) .
        html_writer::tag('tbody', $body), ['class' => 'table table-sm table-bordered ncf-setup-grid']), 'table-responsive');
    echo html_writer::div('', 'text-danger small mb-2', ['id' => 'ncf-setup-warn']);

    echo html_writer::tag(
        'button',
        '<i class="fa fa-check" aria-hidden="true"></i> ' . get_string('setup_apply', 'local_ncaaaforms'),
        ['type' => 'submit', 'class' => 'btn btn-primary']
    );
    echo ' ' . html_writer::link(
        new moodle_url('/local/ncaaaforms/index.php', ['courseid' => $courseid]),
        get_string('cancel'),
        ['class' => 'btn btn-link']
    );
    echo html_writer::end_tag('form');
}

// 3. CLOs in quiz questions.
echo html_writer::tag('a', '', ['id' => 'ncf-qtag']);
echo $OUTPUT->heading('3. ' . get_string('setup_qhead', 'local_ncaaaforms'), 4, 'mt-4');
echo html_writer::tag(
    'p',
    get_string('setup_qintro', 'local_ncaaaforms', round(\local_ncaaaforms\cloevidence::threshold() * 100)),
    ['class' => 'text-muted']
);
$quizzes = $DB->get_records('quiz', ['course' => $courseid], 'name', 'id, name');
if (!$quizzes) {
    echo $OUTPUT->notification(get_string('setup_noquizzes', 'local_ncaaaforms'), 'info', false);
} else {
    $counts = \local_ncaaaforms\cloevidence::course_tag_counts($courseid);
    $chips = '';
    foreach ($clos as $row) {
        $n = $counts[$row['code']] ?? 0;
        $chips .= html_writer::span(
            'CLO ' . s($row['code']) . ': ' . get_string('setup_nquestions', 'local_ncaaaforms', $n),
            'badge ' . ($n ? 'badge-success' : 'badge-light border') . ' mr-1 mb-1 p-2'
        );
    }
    echo html_writer::div($chips, 'mb-2');
    $quizid = optional_param('quiz', (int)array_key_first($quizzes), PARAM_INT);
    if (!isset($quizzes[$quizid])) {
        $quizid = (int)array_key_first($quizzes);
    }
    $select = new single_select(new moodle_url($url), 'quiz', array_map(function ($q) {
        return format_string($q->name);
    }, $quizzes), $quizid, null);
    $select->set_label(get_string('setup_pickquiz', 'local_ncaaaforms'), ['class' => 'mr-2']);
    echo html_writer::div($OUTPUT->render($select), 'mb-2');
    $questions = \local_ncaaaforms\cloevidence::quiz_questions($quizid);
    if (!$questions) {
        echo $OUTPUT->notification(get_string('setup_noquestions', 'local_ncaaaforms'), 'info', false);
    } else {
        echo html_writer::start_tag('form', ['method' => 'post', 'action' => (new moodle_url(
            $url,
            ['quiz' => $quizid]
        ))->out(false),
            'id' => 'ncf-qtagform']);
        echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
        echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'tagquiz', 'value' => $quizid]);
        $head = html_writer::tag('th', '#') . html_writer::tag('th', get_string('setup_question', 'local_ncaaaforms'));
        foreach ($clos as $row) {
            $head .= html_writer::tag(
                'th',
                html_writer::tag('span', 'CLO ' . s($row['code']), ['title' => $row['clo']]),
                ['class' => 'text-center']
            );
        }
        $body = '';
        foreach ($questions as $q) {
            $text = shorten_text(trim(html_to_text(format_text($q->questiontext, FORMAT_HTML), 0, false)), 140);
            $cells = html_writer::tag('td', (int)$q->slot) . html_writer::tag('td', html_writer::tag('strong', s($q->name)) .
                html_writer::div(s($text), 'small text-muted'));
            foreach ($clos as $row) {
                $attrs = ['type' => 'checkbox', 'name' => 'qclo[' . $q->entryid . '][' . $row['code'] . ']', 'value' => 1,
                    'class' => 'ncf-link', 'aria-label' => $q->name . ' - CLO ' . $row['code']];
                if (in_array((string)$row['code'], $q->codes, true)) {
                    $attrs['checked'] = 'checked';
                }
                $cells .= html_writer::tag('td', html_writer::empty_tag('input', $attrs), ['class' => 'text-center']);
            }
            $body .= html_writer::tag('tr', $cells);
        }
        echo html_writer::div(
            html_writer::tag('table', html_writer::tag('thead', html_writer::tag('tr', $head)) .
            html_writer::tag('tbody', $body), ['class' => 'table table-sm table-bordered ncf-setup-grid ncf-qtag-grid']),
            'table-responsive'
        );
        echo html_writer::tag('button', '<i class="fa fa-tags" aria-hidden="true"></i> ' .
            get_string('setup_savetags', 'local_ncaaaforms'), ['type' => 'submit', 'class' => 'btn btn-primary']);
        echo html_writer::end_tag('form');
    }
}

// 4. Next steps.
echo $OUTPUT->heading('4. ' . get_string('setup_nexthead', 'local_ncaaaforms'), 4, 'mt-4');
echo html_writer::alist([
    get_string('setup_next1', 'local_ncaaaforms'),
    html_writer::link(
        new moodle_url('/grade/report/grader/index.php', ['id' => $courseid]),
        get_string('setup_next2', 'local_ncaaaforms')
    ),
    html_writer::link(
        new moodle_url('/grade/report/outcomes/index.php', ['id' => $courseid]),
        get_string('setup_next3', 'local_ncaaaforms')
    ),
    get_string('setup_next4', 'local_ncaaaforms'),
]);

// Suggestions from the CLOs' assessment methods, and a warning for CLOs no activity assesses.
$keywords = [
    'mcq' => ['exam', 'quiz', 'test', 'mcq'], 'multiple choice' => ['exam', 'quiz', 'test', 'mcq'],
    'short answer' => ['exam', 'saq', 'test'], 'written exam' => ['exam', 'test'], 'quiz' => ['quiz'],
    'osce' => ['osce'], 'ospe' => ['ospe', 'practical'], 'practical' => ['practical', 'lab', 'skills', 'checklist'],
    'lab' => ['lab', 'practical'], 'clinical' => ['clinical', 'osce', 'skills', 'checklist'],
    'skills' => ['skills', 'checklist', 'osce'], 'presentation' => ['presentation', 'oral'], 'oral' => ['oral',
        'presentation', 'viva'],
    'assignment' => ['assignment', 'report', 'essay', 'care plan'], 'report' => ['report', 'care plan'],
    'project' => ['project', 'prototype', 'module'], 'portfolio' => ['portfolio', 'logbook', 'reflection'],
    'peer' => ['peer', 'group', 'discussion', 'pbl'], 'discussion' => ['discussion', 'forum'], 'case' => ['case', 'pbl'],
    'reflection' => ['reflection', 'portfolio'],
];
$js = 'var KW = ' . json_encode($keywords) . ';
var form = document.getElementById("ncf-setup");
if (!form) { return; }
var heads = Array.prototype.slice.call(form.querySelectorAll("thead th[data-methods]"));
function check() {
    var none = [];
    heads.forEach(function(th, i) {
        var any = Array.prototype.some.call(form.querySelectorAll("tbody tr"), function(tr) {
            return tr.querySelectorAll("input.ncf-link")[i].checked;
        });
        if (!any) { none.push("CLO " + th.querySelector("span").textContent.trim()); }
    });
    document.getElementById("ncf-setup-warn").textContent = none.length ?
        ' . json_encode(get_string('setup_unassessed', 'local_ncaaaforms')) . ' + " " + none.join(", ") : "";
}
document.getElementById("ncf-suggest").addEventListener("click", function() {
    var n = 0;
    form.querySelectorAll("tbody tr").forEach(function(tr) {
        var name = tr.querySelector("[data-name]").getAttribute("data-name");
        var boxes = tr.querySelectorAll("input.ncf-link");
        heads.forEach(function(th, i) {
            var m = th.getAttribute("data-methods");
            var hit = Object.keys(KW).some(function(k) {
                return m.indexOf(k) >= 0 && KW[k].some(function(w) {
                    return new RegExp("(^|[^a-z])" + w + "s?([^a-z]|$)").test(name);
                });
            });
            if (hit && !boxes[i].checked) { boxes[i].checked = true; n++; }
        });
    });
    document.getElementById("ncf-suggest-msg").textContent = ' .
    json_encode(get_string('setup_suggested', 'local_ncaaaforms')) . '.replace("{n}", n);
    check();
});
form.addEventListener("change", check);
check();';
$PAGE->requires->js_amd_inline('(function(){' . $js . '})();');
echo $OUTPUT->footer();
