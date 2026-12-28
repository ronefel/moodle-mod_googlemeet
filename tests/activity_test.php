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

namespace mod_googlemeet;

/**
 * Tests for activities and their recordings, without contacting Google.
 *
 * @package    mod_googlemeet
 * @copyright  2026 Flintglade
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @coversNothing
 */
#[\PHPUnit\Framework\Attributes\CoversNothing]
final class activity_test extends \advanced_testcase {
    /** @var \stdClass Course for the activities. */
    protected $course;

    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        require_once($CFG->dirroot . '/mod/googlemeet/lib.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->course = $this->getDataGenerator()->create_course();
    }

    /**
     * A recording as the sync service receives it.
     *
     * @param string $id Google Drive file ID.
     * @return array
     */
    protected function recording(string $id): array {
        return [
            'recordingId' => $id,
            'name' => "Recording $id",
            'createdTime' => 1700000000,
            'duration' => '1:00',
            'webViewLink' => "https://drive.google.com/file/d/$id/view",
        ];
    }

    /**
     * Create an activity, change it, and delete it.
     */
    public function test_add_update_and_delete(): void {
        global $DB;
        $meet = $this->getDataGenerator()->create_module('googlemeet', ['course' => $this->course->id]);
        $event = $DB->get_record('googlemeet_events', ['googlemeetid' => $meet->id], '*', MUST_EXIST);
        $this->assertEquals(HOURSECS, $event->duration);

        $meet->instance = $meet->id;
        $meet->coursemodule = $meet->cmid;
        $meet->endhour = 11;
        $this->assertTrue(googlemeet_update_instance($meet));
        $event = $DB->get_record('googlemeet_events', ['googlemeetid' => $meet->id], '*', MUST_EXIST);
        $this->assertEquals(2 * HOURSECS, $event->duration);

        course_delete_module($meet->cmid);
        $this->assertFalse($DB->record_exists('googlemeet', []));
        $this->assertFalse($DB->record_exists('googlemeet_events', []));
    }

    /**
     * Google puts the calendar's address in the event ID, so the ID can be long.
     */
    public function test_long_event_id(): void {
        global $DB;
        $id = base64_encode(str_repeat('e', 26) . ' ' . str_repeat('c', 64) . '@group.calendar.google.com');
        $this->assertGreaterThan(100, strlen($id));
        $meet = $this->getDataGenerator()->create_module('googlemeet', ['course' => $this->course->id, 'eventid' => $id]);
        $this->assertSame($id, $DB->get_field('googlemeet', 'eventid', ['id' => $meet->id]));
    }

    /**
     * Syncing adds new recordings, keeps existing ones and removes every one that is gone from Google Drive.
     */
    public function test_sync_recordings(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/mod/googlemeet/classes/external.php');
        $meet = $this->getDataGenerator()->create_module('googlemeet', ['course' => $this->course->id]);
        $other = $this->getDataGenerator()->create_module('googlemeet', ['course' => $this->course->id]);
        $sync = fn($meet, $ids) => \mod_googlemeet_external::sync_recordings(
            $meet->id,
            'teacher@example.com',
            array_map([$this, 'recording'], $ids),
            $meet->cmid
        );
        $stored = fn($meet) => $DB->get_fieldset_select(
            'googlemeet_recordings',
            'recordingid',
            'googlemeetid = ? ORDER BY recordingid',
            [$meet->id]
        );

        $sync($other, ['x']);
        $sync($meet, ['a', 'b', 'c', 'd']);
        $this->assertSame(['a', 'b', 'c', 'd'], $stored($meet));
        $sync($meet, ['a', 'e']);
        $this->assertSame(['a', 'e'], $stored($meet));
        $this->assertSame(['x'], $stored($other));
    }

    /**
     * Duplicating an activity goes through backup and restore.
     */
    public function test_duplicate(): void {
        global $DB;
        $meet = $this->getDataGenerator()->create_module('googlemeet', ['course' => $this->course->id, 'name' => 'Office hours']);
        $copy = duplicate_module($this->course, get_fast_modinfo($this->course)->get_cm($meet->cmid));
        $this->assertNotEmpty($copy);
        $this->assertSame($meet->url, $DB->get_field('googlemeet', 'url', ['id' => $copy->instance]));
        $this->assertTrue($DB->record_exists('googlemeet_events', ['googlemeetid' => $copy->instance]));
    }
}
