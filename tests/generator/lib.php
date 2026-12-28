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

/**
 * Creates Google Meet activities for tests.
 *
 * @package    mod_googlemeet
 * @category   test
 * @copyright  2026 Flintglade
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mod_googlemeet_generator extends testing_module_generator {
    /**
     * Create an activity for a one-hour meeting tomorrow at nine.
     *
     * @param array|stdClass|null $record Values for the activity.
     * @param array|null $options General options for the course module.
     * @return stdClass
     */
    public function create_instance($record = null, ?array $options = null) {
        $record = (object) ((array) $record + [
            'url' => 'https://meet.google.com/abc-defg-hij',
            'originalname' => '',
            'eventdate' => usergetmidnight(time()) + DAYSECS,
            'starthour' => 9,
            'startminute' => 0,
            'endhour' => 10,
            'endminute' => 0,
            'notify' => 1,
            'minutesbefore' => 15,
        ]);
        return parent::create_instance($record, (array) $options);
    }
}
