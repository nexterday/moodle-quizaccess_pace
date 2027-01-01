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

namespace quizaccess_pace\form;

use quizaccess_pace\local\choices;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/formslib.php');

/**
 * Lets a student choose how much of the guide to see.
 *
 * @package    quizaccess_pace
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class view_form extends \moodleform {
    #[\Override]
    protected function definition() {
        $this->_form->addElement('hidden', 'cmid', $this->_customdata['cmid']);
        $this->_form->setType('cmid', PARAM_INT);
        $this->_form->addElement('select', 'view', get_string('view', 'quizaccess_pace'), choices::view_options());
        $this->_form->setDefault('view', choices::get_view());
        $this->add_action_buttons();
    }
}
