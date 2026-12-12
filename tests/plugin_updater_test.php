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

namespace block_aiplugin_nav;

use block_aiplugin_nav\external\plugin_updater;

/**
 * Tests for the all-or-nothing plugin swap used by Quick Links updates and installs.
 *
 * @package    block_aiplugin_nav
 * @category   test
 * @copyright  2026 LMS-Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \block_aiplugin_nav\external\plugin_updater
 */
final class plugin_updater_test extends \advanced_testcase {
    /**
     * Call a private static method of the updater.
     *
     * @param string $name Method name.
     * @param mixed ...$args Arguments.
     * @return mixed
     */
    protected function call(string $name, ...$args) {
        $m = new \ReflectionMethod(plugin_updater::class, $name);
        $m->setAccessible(true);
        return $m->invoke(null, ...$args);
    }

    /**
     * Write a small fake plugin.
     *
     * @param string $dir Folder to create.
     * @param string $component Component in version.php.
     * @param string $marker Text that tells the versions apart.
     * @param array $extra Extra relative paths to create.
     * @return void
     */
    protected function make_plugin(string $dir, string $component, string $marker, array $extra = []): void {
        mkdir($dir . '/classes', 0777, true);
        file_put_contents($dir . '/version.php', "<?php\n\$plugin->component = '{$component}';\n// {$marker}\n");
        file_put_contents($dir . '/lib.php', "<?php\n// {$marker}\n");
        file_put_contents($dir . '/classes/thing.php', "<?php\n// {$marker}\n");
        foreach ($extra as $path) {
            @mkdir(dirname($dir . '/' . $path), 0777, true);
            file_put_contents($dir . '/' . $path, $marker);
        }
    }

    /**
     * The new version replaces the old one completely, and no hidden folders are left behind.
     */
    public function test_swap_replaces_whole_folder(): void {
        $this->resetAfterTest();
        $root = make_request_directory();
        $this->make_plugin("$root/live/fake", 'theme_fake', 'old', ['old_only.php']);
        $this->make_plugin("$root/new/fake", 'theme_fake', 'new', ['new_only.php']);

        $this->assertNull($this->call('swap_into_place', "$root/new/fake", "$root/live/fake", 'theme_fake'));

        $this->assertStringContainsString('new', file_get_contents("$root/live/fake/lib.php"));
        $this->assertFileExists("$root/live/fake/new_only.php");
        $this->assertFileDoesNotExist("$root/live/fake/old_only.php");
        $this->assertSame([], glob("$root/live/.fake*"));
    }

    /**
     * A first install works the same way.
     */
    public function test_swap_installs_new_plugin(): void {
        $this->resetAfterTest();
        $root = make_request_directory();
        mkdir("$root/live");
        $this->make_plugin("$root/new/fake", 'local_fake', 'new');

        $this->assertNull($this->call('swap_into_place', "$root/new/fake", "$root/live/fake", 'local_fake'));
        $this->assertFileExists("$root/live/fake/classes/thing.php");
        $this->assertSame([], glob("$root/live/.fake*"));
    }

    /**
     * A ZIP for another plugin is refused before anything changes.
     */
    public function test_component_mismatch_changes_nothing(): void {
        $this->resetAfterTest();
        $root = make_request_directory();
        $this->make_plugin("$root/live/fake", 'theme_fake', 'old');
        $this->make_plugin("$root/new/fake", 'theme_other', 'new');

        $problem = $this->call('swap_into_place', "$root/new/fake", "$root/live/fake", 'theme_fake');

        $this->assertStringContainsString('Component mismatch', $problem);
        $this->assertStringContainsString('old', file_get_contents("$root/live/fake/lib.php"));
        $this->assertSame([], glob("$root/live/.fake*"));
    }

    /**
     * Without write permission on the parent folder, nothing changes and the message says why.
     */
    public function test_unwritable_parent_changes_nothing(): void {
        if (function_exists('posix_geteuid') && posix_geteuid() === 0) {
            $this->markTestSkipped('File permissions do not apply to root.');
        }
        $this->resetAfterTest();
        $root = make_request_directory();
        $this->make_plugin("$root/live/fake", 'theme_fake', 'old');
        $this->make_plugin("$root/new/fake", 'theme_fake', 'new');
        chmod("$root/live", 0555);

        $problem = $this->call('swap_into_place', "$root/new/fake", "$root/live/fake", 'theme_fake');
        chmod("$root/live", 0777);

        $this->assertStringContainsString('Nothing was changed', $problem);
        $this->assertStringContainsString('old', file_get_contents("$root/live/fake/lib.php"));
    }

    /**
     * Files that cannot be copied whole stop the swap before the live folder is touched.
     */
    public function test_incomplete_copy_changes_nothing(): void {
        if (function_exists('posix_geteuid') && posix_geteuid() === 0) {
            $this->markTestSkipped('File permissions do not apply to root.');
        }
        $this->resetAfterTest();
        $root = make_request_directory();
        $this->make_plugin("$root/live/fake", 'theme_fake', 'old');
        $this->make_plugin("$root/new/fake", 'theme_fake', 'new', ['unreadable.php']);
        chmod("$root/new/fake/unreadable.php", 0000);

        $problem = $this->call('swap_into_place', "$root/new/fake", "$root/live/fake", 'theme_fake');
        chmod("$root/new/fake/unreadable.php", 0644);

        $this->assertStringContainsString('Nothing was changed', $problem);
        $this->assertStringContainsString('old', file_get_contents("$root/live/fake/lib.php"));
        $this->assertSame([], glob("$root/live/.fake*"));
    }

    /**
     * Hidden folders left by an earlier update are cleared; one from an update running now is kept.
     */
    public function test_old_leftovers_are_cleared(): void {
        $this->resetAfterTest();
        $root = make_request_directory();
        $this->make_plugin("$root/live/fake", 'theme_fake', 'old');
        $this->make_plugin("$root/new/fake", 'theme_fake', 'new');
        mkdir("$root/live/.fake.old-20260101000000-aaaaaa/classes", 0777, true);
        file_put_contents("$root/live/.fake.old-20260101000000-aaaaaa/classes/x.php", 'x');
        touch("$root/live/.fake.old-20260101000000-aaaaaa", time() - 2 * HOURSECS);
        mkdir("$root/live/.fake.new-20260101000000-bbbbbb");
        touch("$root/live/.fake.new-20260101000000-bbbbbb", time() - 2 * HOURSECS);
        mkdir("$root/live/.fake.new-20260101000000-cccccc");
        mkdir("$root/live/.other.old-20260101000000-dddddd");
        touch("$root/live/.other.old-20260101000000-dddddd", time() - 2 * HOURSECS);

        $this->assertNull($this->call('swap_into_place', "$root/new/fake", "$root/live/fake", 'theme_fake'));

        $this->assertStringContainsString('new', file_get_contents("$root/live/fake/lib.php"));
        $this->assertSame(["$root/live/.fake.new-20260101000000-cccccc"], glob("$root/live/.fake*"));
        $this->assertDirectoryExists("$root/live/.other.old-20260101000000-dddddd");
    }
}
