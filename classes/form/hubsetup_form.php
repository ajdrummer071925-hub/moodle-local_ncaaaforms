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

namespace local_ncaaaforms\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Hub set-up form.
 *
 * @package    local_ncaaaforms
 * @copyright  2026 Anthony Josh B. Martinez
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hubsetup_form extends \moodleform {
    /**
     * Form definition.
     */
    protected function definition() {
        global $DB;
        $m = $this->_form;
        $hub = $this->_customdata['hub'];
        $p = 'local_ncaaaforms';

        // 1. Hub course.
        $m->addElement('header', 'h_course', get_string('hs_h_course', $p));
        $m->setExpanded('h_course');
        $m->addElement('static', 'i_course', '', get_string('hs_i_course', $p));
        $modes = [];
        if ($hub) {
            $modes[] = $m->createElement(
                'radio',
                'mode',
                '',
                get_string('hs_mode_keep', $p, format_string($hub->fullname)),
                'keep'
            );
        }
        $modes[] = $m->createElement('radio', 'mode', '', get_string('hs_mode_new', $p), 'new');
        $modes[] = $m->createElement('radio', 'mode', '', get_string('hs_mode_existing', $p), 'existing');
        $m->addGroup($modes, 'modegroup', get_string('hs_mode', $p), '<br>', false);
        $m->setDefault('mode', $hub ? 'keep' : 'new');

        $m->addElement('text', 'fullname', get_string('fullnamecourse'), ['size' => 40]);
        $m->setType('fullname', PARAM_TEXT);
        $m->setDefault('fullname', get_string('hs_defaultname', $p));
        $m->addElement('text', 'shortname', get_string('shortnamecourse'), ['size' => 20]);
        $m->setType('shortname', PARAM_TEXT);
        $short = 'NCAAA-HUB';
        for ($i = 2; $DB->record_exists('course', ['shortname' => $short]); $i++) {
            $short = 'NCAAA-HUB-' . $i;
        }
        $m->setDefault('shortname', $short);
        $m->addElement(
            'select',
            'category',
            get_string('category'),
            \core_course_category::make_categories_list('moodle/course:create')
        );
        foreach (['fullname', 'shortname', 'category'] as $f) {
            $m->hideIf($f, 'mode', 'neq', 'new');
        }
        $m->addElement('course', 'existing', get_string('hs_existing', $p), ['multiple' => false, 'includefrontpage' => false]);
        $m->hideIf('existing', 'mode', 'neq', 'existing');

        // 2. People.
        $m->addElement('header', 'h_people', get_string('hs_h_people', $p));
        $m->setExpanded('h_people');
        $m->addElement('static', 'i_people', '', get_string('hs_i_people', $p));
        $label = function ($uid) use ($DB) {
            $u = $DB->get_record('user', ['id' => $uid, 'deleted' => 0]);
            return $u ? fullname($u) . ' <small class="text-muted">' . s($u->email) . '</small>' : '';
        };
        foreach (['ncaaaapprover', 'ncaaareviewer', 'ncaaaprogram'] as $short) {
            $m->addElement('autocomplete', 'people_' . $short, get_string('hs_people_' . $short, $p), [], [
                'multiple' => true,
                'ajax' => 'core_user/form_user_selector',
                'noselectionstring' => get_string('hs_nobody', $p),
                'valuehtmlcallback' => $label,
            ]);
            $m->addHelpButton('people_' . $short, 'hs_people_' . $short, $p);
        }

        // 3. Options.
        $m->addElement('header', 'h_options', get_string('hs_h_options', $p));
        $m->setExpanded('h_options');
        $m->addElement('advcheckbox', 'hubredirect', get_string('hubredirect', $p), get_string('hs_redirect_text', $p));
        $m->addElement('advcheckbox', 'autoremind', get_string('autoremind', $p), get_string('hs_remind_text', $p));

        $this->add_action_buttons(false, get_string('hs_save', $p));
    }

    /**
     * Validation.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        global $DB;
        $errors = parent::validation($data, $files);
        $p = 'local_ncaaaforms';
        if ($data['mode'] === 'new') {
            if (trim($data['fullname']) === '') {
                $errors['fullname'] = get_string('required');
            }
            $short = trim($data['shortname']);
            if ($short === '') {
                $errors['shortname'] = get_string('required');
            } else if ($DB->record_exists('course', ['shortname' => $short])) {
                $errors['shortname'] = get_string('hs_shortnametaken', $p);
            }
        }
        if ($data['mode'] === 'existing' && empty($data['existing'])) {
            $errors['existing'] = get_string('required');
        }
        return $errors;
    }
}
