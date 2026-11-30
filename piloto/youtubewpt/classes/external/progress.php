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

namespace mod_youtubewpt\external;

use core_external\external_api;
use core_external\external_value;
use core_external\external_single_structure;
use core_external\external_function_parameters;
use mod_youtubewpt\util\cuepoint;

/**
 * Completion external api class.
 *
 * @package     mod_youtubewpt
 * @copyright   2021 World Bank Group <https://worldbank.org>
 * @author      Willian Mano <willianmanoaraujo@gmail.com>
 */
class progress extends external_api {
    /**
     * Complete parameters
     *
     * @return external_function_parameters
     */
    public static function track_parameters() {
        return new external_function_parameters([
            'cmid' => new external_value(PARAM_INT, 'The course module id'),
            'cuepoint' => new external_value(PARAM_INT, 'The cue point progress'),
        ]);
    }

    /**
     * Complete method
     *
     * @param int $cmid
     *
     * @return array
     *
     * @throws \coding_exception
     * @throws \invalid_parameter_exception
     * @throws \moodle_exception
     */
    public static function track($cmid, $cuepoint) {
        // We always must pass webservice params through validate_parameters.
        self::validate_parameters(self::track_parameters(), ['cmid' => $cmid, 'cuepoint' => $cuepoint]);

        list ($course, $cm) = get_course_and_cm_from_cmid($cmid, 'youtubewpt');

        require_login($course, false, $cm);
        $context = \core\context\module::instance($cm->id);
        self::validate_context($context);

        if (!is_enrolled(\core\context\course::instance($course->id))) {
            return ['status' => 'notenrolled'];
        }

        global $USER, $DB;
        $required = (int) $DB->get_field('youtubewpt', 'completionprogress', ['id' => $cm->instance], MUST_EXIST);
        if ($cuepoint < 1 || $cuepoint > 100 || ($cuepoint % 10 !== 0 && $cuepoint !== $required)) {
            throw new \invalid_parameter_exception('Invalid video progress');
        }
        $lock = \core\lock\lock_config::get_lock_factory('mod_youtubewpt')
            ->get_lock($cm->instance . ':' . $USER->id, 3);
        if (!$lock) {
            throw new \moodle_exception('locktimeout');
        }
        try {
            $cueutil = new cuepoint();
            $saved = (int) $cueutil->get_high_user_cuepoint($cm->instance, $USER->id);
            $next = (intdiv($saved, 10) + 1) * 10;
            if ($required > $saved && $required < $next) {
                $next = $required;
            }
            if ($cuepoint > $next) {
                throw new \invalid_parameter_exception('Video progress must be recorded in order');
            }
            if ($cuepoint > $saved) {
                $cueutil->addpoint($cm->instance, $cuepoint);
            }
            $completion = new \completion_info($course);
            $completion->update_state($cm, COMPLETION_COMPLETE);
            return ['status' => 'ok'];
        } finally {
            $lock->release();
        }
    }

    /**
     * Complete return fields
     *
     * @return external_single_structure
     */
    public static function track_returns() {
        return new external_single_structure(
            [
                'status' => new external_value(PARAM_TEXT, 'Operation status'),
            ]
        );
    }
}
