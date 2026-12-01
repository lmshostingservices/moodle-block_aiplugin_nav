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
 * Moodle's external_function_parameters under one name on every supported Moodle version.
 *
 * Moodle 4.2 moved the external API classes to the core_external namespace and kept the old
 * global names as deprecated aliases, which print a debugging notice on Moodle 5.x. This block
 * still supports Moodle 4.0 and 4.1, which only have the global names, so it uses this alias:
 * core_external\external_function_parameters where it exists, the global external_function_parameters otherwise.
 *
 * @package    block_aiplugin_nav
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_aiplugin_nav\external\compat;

defined('MOODLE_INTERNAL') || die();

if (class_exists(\core_external\external_function_parameters::class)) {
    class_alias(\core_external\external_function_parameters::class, function_parameters::class);
} else {
    global $CFG;
    require_once($CFG->libdir . '/externallib.php');
    class_alias('external_function_parameters', function_parameters::class);
}
