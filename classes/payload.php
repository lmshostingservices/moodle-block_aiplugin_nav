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
 * Data payload assembler for the new (v2.5.0) AI Plugin Navigation UI.
 *
 * Builds the single JSON payload described in CONTRACT.md, section "The payload".
 * This class does NOT render any HTML. It only assembles and returns a PHP array
 * ready to be json_encode()-d into the `<script type="application/json"
 * id="ainav2-data">` tag by the block's get_content().
 *
 * Data is sourced from the existing block's registries (get_complete_plugin_registry(),
 * get_master_plugin_registry(), get_links_registry(), get_site_links_registry(), etc).
 * Those registries remain the single source of truth for plugin metadata; this class
 * only re-shapes and re-categorises that data for the new UI contract. Because most of
 * those helpers are `private` on block_aiplugin_nav, and CONTRACT.md/task instructions
 * forbid editing that file, the minimum logic needed from each private helper has been
 * ported (duplicated) below rather than accessed via reflection. Where block_aiplugin_nav
 * exposes an equivalent method as public/protected, this class uses it directly instead.
 *
 * @package    block_aiplugin_nav
 * @copyright  2025 Essay Grader AI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Builds the JSON payload the block's JavaScript renders from.
 *
 * @package    block_aiplugin_nav
 * @copyright  2025 Essay Grader AI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class block_aiplugin_nav_payload {
    /** @var string[] Newly approved previews must never be offered before a real downloadable release exists. */
    private const RELEASE_GATED_COMPONENTS = [
        'mod_aianatomy', 'mod_aiinteractivevideo', 'mod_aisoftskills',
        'mod_ailanguageteacher', 'mod_vocabmastery',
    ];
    // CATEGORY MAPPING — 21 legacy category values (from get_complete_plugin_registry() /
    // get_master_plugin_registry()) mapped onto the 7 new contract categories
    // (assess, content, media, rto, access, training, site).
    //
    // Basis for each mapping: cross-referenced against the *approved* mockup's own
    // per-plugin category tags (the GROUPS/SETTINGS/MANAGE/REPORTS arrays in
    // /root/mockup/quicklinks.html), which is the ground truth for "what category did the
    // designer actually put this plugin in". Where every live plugin carrying a given
    // legacy category landed in the same new category in the mockup, that is the mapping
    // below. Where the mockup's own per-plugin placement disagrees with the category-level
    // majority (a handful of plugins), a component-level override is used instead — see
    // CATEGORY_OVERRIDES. Legacy values with no live registry example (ai, ai_credit, admin)
    // are given a defensible default and flagged in payload_notes.md.
    /** @var array Legacy category value => the contract's seven display categories. */
    const CATEGORY_MAP = [
        // AI plugin categories.
        'ai'            => 'content', // Generic AI activities create learning content.
        'ai_activities' => 'content', // Dynamic catalogue entries use this alias.
        'ai_grading'    => 'assess', // AI Essay Grader, AI Quiz Maker, AI Knowledge Check,
                                        // AI Mapping, Assignment Benchmarks, AI Quiz Remedial
                                        // Learning — all land in mockup's "assess" group.
        'ai_content'    => 'content', // AI Content Creator, AI Learning Activities, Slides,
                                        // AI Course Information, AI Slide Flow, AI Smart
                                        // Workbook, AI Course Format — all in "content".
        'ai_media'      => 'media', // AI Video Activity, AI Slideshow, AI SCORM Voiceover.
        'ai_rto'        => 'rto', // AI RTO Compliance, RTO Compliance Dashboard.
        'ai_ux'         => 'site', // Verify ID, AI Support, AI Login Designer — all
                                        // Three sit in the mockup's Plugins "site" group.
                                        // NOTE: the mockup's *Settings* row for Verify ID
                                        // tags it 'access' instead — a genuine inconsistency
                                        // in the mockup itself. We follow the Plugins-panel
                                        // (GROUPS) placement as primary. See payload_notes.md.
        'ai_credit'     => 'assess', // No live entries (legacy generic "credit gated AI"
                                        // Catch-all used only by commented-out stubs, which
                                        // spanned assess/content/media/rto). Defaulted to
                                        // 'assess' as the single most common case.
        // Non-AI / general categories.
        'block'         => 'site', // AI Dashboard Quick Links, My Progress -> "site" group.
        'enrolment'     => 'access', // Groups Management, Course Prerequisite, Group
                                        // Membership Limit, Payment Unlock Assignment, Quiz
                                        // Access Rule, Groups Availability Condition.
        'training'      => 'training', // Training Pathways, Training Plan, Workshop
                                        // Scheduler, Attendance -> "training" group.
        'branding'      => 'site', // Change Site Font, Cohort Branding, LMS Home Page.
        'comms'         => 'site', // Site Down Alert, Student Email Manager/Auth.
        'media_storage' => 'media', // Video Compress, SCORM Compress, Media Optimiser.
        'security'      => 'site', // Course Version Control, Simple 2FA & SSO.
        'integrity'     => 'assess', // Essay Guard, DocGuard -> mockup's "assess" group.
        'utility'       => 'site', // No live entries (commented-out Speed/BigBlueButton
                                        // Stubs). Defaulted to 'site' as the general bucket.
        'reporting'     => 'site', // Beacon — Reports & Analytics.
        'payments'      => 'site', // Paddle Payment Gateway.
        'config'        => 'site', // AI Grader Central Config.
        'admin'         => 'site', // No live entries (commented-out AI Training Matrix
                                        // Stub only). Defaulted to 'site'.
        'other'         => 'site', // Catch-all for the ~14 stub/placeholder components
                                        // Added late to get_complete_plugin_registry() with
                                        // generic descriptions. Individually confirmed
                                        // exceptions are listed in CATEGORY_OVERRIDES.
    ];

    /**
     * Component-level category overrides. Applied AFTER CATEGORY_MAP, for the handful of
     * plugins whose approved-mockup placement disagrees with the category-level default
     * above. Keyed by component (the key used in get_master_plugin_registry(), and the
     * 'component' field in get_complete_plugin_registry()).
     */
    const CATEGORY_OVERRIDES = [
        // Preserve educational purpose even when installed registries are older.
        'mod_visuallearning'           => 'content',
        'mod_aisafetyhazards'           => 'content',
        'mod_aiknowledgecheck'          => 'content',
        'mod_learningmapping'          => 'rto',
        'mod_workplacetask'             => 'assess',
        'local_completionsuspend'      => 'training',
        'local_recertify'              => 'training',
        // Legacy category 'training', but mockup's Content & Courses group.
        'local_activitynav'             => 'content',
        // Legacy category 'training', but mockup's Enrolment & Access group.
        'local_courseavailabilitydelay' => 'access',
        // Legacy category 'other', but mockup's RTO & Compliance group.
        'mod_certificatepro'            => 'rto',
        'block_studentactivity'         => 'rto',
        // Legacy category 'other', but mockup's Training & Scheduling group.
        'block_trainingpathways'        => 'training',
        'availability_workshopattendance' => 'training',
        // Legacy category 'other', but mockup's Enrolment & Access group.
        'enrol_prereq2'                 => 'access',
    ];

    // PLUGIN TYPE MAPPING — Moodle plugin_type values used in the registries, mapped onto
    // the contract's `ptypes` keys (mod, block, quizaccess, assignfeedback, availability,
    // enrol, format, local, theme, auth, paygw, plagiarism). Direct 1:1 matches pass through
    // unchanged; the remainder are cross-referenced against the mockup's GROUPS array, which
    // tags each plugin row with the ptype used for the coloured type pill.
    /** @var array Moodle plugin_type value => the contract's `ptypes` key. */
    const PTYPE_MAP = [
        'mod'          => 'mod',
        'block'        => 'block',
        'quizaccess'   => 'quizaccess',
        'availability' => 'availability',
        'enrol'        => 'enrol',
        'format'       => 'format',
        'local'        => 'local',
        'auth'         => 'auth',
        'paygw'        => 'paygw',
        'plagiarism'   => 'plagiarism',
        'theme'        => 'theme',
        // Quiz_aigrader (plugin_type 'quiz' in this registry — not a real Moodle plugin
        // type) is tagged 'quizaccess' in the mockup's GROUPS array for AI Essay Grader.
        'quiz'         => 'quizaccess',
        // Gradingform_benchmarks is tagged 'assignfeedback' in the mockup's GROUPS array
        // for Assignment Benchmarks.
        'gradingform'  => 'assignfeedback',
        // No live examples in the active registry (commented-out stubs only). No ptypes
        // key fits; defaulted to 'local'.
        'report'       => 'local',
        'qbehaviour'   => 'local',
    ];

    /**
     * Component-level ptype overrides. The mockup deliberately re-labels three
     * appearance-affecting local plugins as 'theme' for the type pill, even though their
     * real Moodle plugin_type is 'local'.
     */
    const PTYPE_OVERRIDES = [
        'local_sitefont'      => 'theme',
        'local_cohortbranding' => 'theme',
        'local_ailogin'        => 'theme',
    ];

    /** Base URL for docs pages (verbatim from the mockup). */
    const DOCS_BASE = 'https://lms-labs.com/docs/';

    /**
     * Verified docs slugs, keyed by the row's display name — ported verbatim from
     * DOCS_OVERRIDE in /root/mockup/quicklinks.html. A row whose name has no entry here
     * emits docs:null (the UI greys the pill) rather than guessing a slug.
     */
    const DOCS_OVERRIDE = [
        'AI Grader Central Config' => 'ai-central-config',
        'AI Essay Grader' => 'ai-grader',
        'AI Quiz Maker' => 'ai-quiz-maker',
        'AI Content Creator' => 'ai-content-creator',
        'AI Visual Learning' => 'ai-visual-learning',
        'AI Knowledge Check' => 'ai-knowledge-check',
        'AI Video Activity' => 'ai-video-activity',
        'AI Learning Activities' => 'ai-learning-activities',
        'AI Webcam Proctoring' => 'webcam-proctoring',
        'AI Practical Assessment' => 'ai-practical-assessment',
        'AI Smart Workbook' => 'smart-workbook',
        'AI RTO Compliance' => 'rto-compliance',
        'Verify ID' => 'verify-id',
        'AI Support' => 'ai-support',
        'AI SCORM Voiceover' => 'ai-voiceover',
        'AI Video Conference' => 'ai-video-conference',
        'AI Course Format' => 'ai-course-format',
        'Label Diagram' => 'label-diagram',
        'AI Training Matrix HCM' => 'training-matrix',
        'AI Slideshow with Voiceover' => 'slideshow',
        'AI Quiz Remedial Learning' => 'ai-quiz-remedial',
        'AI PDF Assignment Grader' => 'ai-pdf-grader',
        'AI Mapping' => 'learning-mapping',
        'AI Course Information' => 'course-information',
        'AI Slide Flow' => 'product-explainer',
        'RTO Compliance Dashboard' => 'rto-compliance',
        'RTO Compliance — Certificates' => 'rto-compliance',
        'RTO Compliance Settings' => 'rto-compliance',
        'RTO Compliance dashboard' => 'rto-compliance',
        'AI Dashboard Quick Links' => 'ai-dashboard-quick-links',
        'AI Anatomy' => 'ai-anatomy',
        'AI Interactive Video' => 'ai-interactive-video',
        'AI Soft Skills' => 'ai-soft-skills',
        'AI Language Training' => 'ai-language-teacher',
        'AI Vocab Master' => 'ai-vocab-master',
        'AI Login Designer' => 'ai-login-designer',
        'Beacon — Reports & Analytics' => 'beacon',
        'Certificate Pro' => 'certificate-pro',
        'Slides' => 'slides',
        'My Progress' => 'my-progress',
        'My Students Progress' => 'my-students-progress',
        'Student Activity & Participation' => 'student-activity',
        'Student Activity & Participation Evidence' => 'student-activity',
        'Training Pathways Block' => 'training-pathways',
        'Course Prerequisite' => 'course-prerequisite',
        'Activity Navigation' => 'activity-navigation',
        'Course Version Control' => 'courseversion',
        'Course Availability Delay' => 'course-availability-delay',
        'Course Recertification' => 'course-recertification',
        'Training Pathways' => 'training-pathways',
        'Training Plan' => 'training-plan',
        'Workshop Scheduler' => 'workshop-scheduler',
        'Quiz Access Rule' => 'quiz-access-rule',
        'Simple 2FA & SSO' => 'simple-2fa',
        'Essay Guard' => 'essay-guard',
        'DocGuard' => 'doc-guard',
        'Assignment Benchmarks' => 'benchmarks',
        'Completion Auto-Suspend' => 'completion-auto-suspend',
        'Groups Management' => 'groups-management',
        'Group Membership Limit' => 'group-membership-limit',
        'Student Email Manager' => 'student-email-manager',
        'Student Email IMAP Auth' => 'student-email-imap-auth',
        'Paddle Payment Gateway' => 'paddle-payment',
        'Payment Unlock Assignment' => 'payment-unlock-assignment',
        'Change Site Font' => 'change-site-font',
        'Cohort Branding' => 'cohort-branding',
        'Site Down Alert' => 'site-down-alert',
        'Video Compress' => 'video-compress',
        'Media Optimiser' => 'media-optimiser',
        'SCORM Compress' => 'scorm-compress',
        'LMS Home Page' => 'lms-home-page',
        'Campion Education Integration' => 'campion-integration',
        'Attendance summary' => 'ai-dashboard-quick-links',
        'Plugin version audit' => 'ai-dashboard-quick-links',
        'Credit usage' => 'ai-central-config',
        'Beacon analytics' => 'beacon',
        'Site Down Alert health' => 'site-down-alert',
        'Course prerequisite gates' => 'course-prerequisite',
        'AI Course Format Q&A' => 'ai-course-format',
        'Essay Guard originality' => 'essay-guard',
        'Assignment benchmarks' => 'benchmarks',
        'My students progress' => 'my-students-progress',
        'Training matrix' => 'training-matrix',
        'Student activity & participation' => 'student-activity',
    ];

    /**
     * Entry point. Assembles and returns the full payload array for block_aiplugin_nav.
     *
     * @param block_aiplugin_nav $block The block instance (used for its public/protected
     *                                   helpers and content()-time context; private
     *                                   registries are re-declared as static methods
     *                                   below rather than reflected into).
     * @return array The payload, ready for json_encode().
     */
    public static function build(block_aiplugin_nav $block): array {
        global $CFG, $USER;

        $isadmin = has_capability('moodle/site:config', context_system::instance());
        $configlib = $CFG->dirroot . '/local/aiconfig/lib.php';
        if (file_exists($configlib)) {
            require_once($configlib);
        }
        $creditssiteid = function_exists('local_aiconfig_get_siteid') ?
            trim(local_aiconfig_get_siteid('block_aiplugin_nav') ?? '') : '';
        $cancredits = $isadmin
            || $block->user_has_role_shortname($USER->id, 'editingteacher')
            || $block->user_has_role_shortname($USER->id, 'teacher')
            || $block->user_has_role_shortname($USER->id, 'lmshsadmin');
        // The plugin spotlight is for site admins, managers and teachers only. Students never
        // receive its data, and the site administrator can switch it off for everyone.
        $canspotlight = \block_aiplugin_nav\local\spotlight::enabled() && ($cancredits
            || $block->user_has_role_shortname($USER->id, 'manager'));

        $completeregistry = $block->get_complete_plugin_registry();
        $masterregistry    = $block->get_master_plugin_registry();

        // Admin-only surfaces. A non-admin never receives this data: the previous UI gated
        // the Settings, Manage and Plugin Manager dropdowns behind moodle/site:config, and
        // omitting the data entirely is stronger than hiding it in the browser.
        if ($isadmin) {
            $plugins = self::build_plugins($block, $completeregistry, $masterregistry);
            $smr     = self::build_settings_manage_reports($block, $masterregistry, $completeregistry);
        } else {
            $plugins = [];
            $smr = ['settings' => [], 'manage' => [], 'reports' => []];
        }

        $installedcount = 0;
        $updatecount = 0;
        foreach ($plugins as $p) {
            if (!empty($p['installed'])) {
                $installedcount++;
            }
            if (!empty($p['update'])) {
                $updatecount++;
            }
        }

        return [
            'wwwroot'    => $CFG->wwwroot,
            'sesskey'    => sesskey(),
            'isadmin'    => $isadmin,
            'cancredits' => $cancredits,
            'categories' => self::get_categories(),
            'catorder'   => self::get_catorder(),
            'ptypes'     => self::get_ptypes(),
            'plugins'    => $plugins,
            'settings'   => $smr['settings'],
            'manage'     => $smr['manage'],
            'reports'    => $smr['reports'],
            'core'       => self::build_core_links($isadmin),
            'custom'     => self::build_custom_links($block),
            'customreports' => self::build_custom_reports($block),
            'products'   => self::build_products(),
            // Free video tutorials sit in the header, between search and the Plugin Finder.
            'tutorials'  => self::build_tutorials(),
            'spotlight'  => $canspotlight ? self::build_spotlight($plugins, $block->page->get_renderer('core')) : null,
            // The Plugin Finder: same audience as the spotlight, with its own site switch.
            'finder'     => self::build_finder($canspotlight || $cancredits),
            // Site admins get a link to the site-wide spotlight setting beside the footer switch,
            // including when the spotlight is switched off for the site.
            'spotlightsettings' => $isadmin ? [
                'url'   => \block_aiplugin_nav\local\spotlight::settings_url(),
                'label' => get_string('spotlight_sitesettings', 'block_aiplugin_nav'),
                'title' => get_string('spotlight_sitesettings_title', 'block_aiplugin_nav'),
            ] : null,
            'help'       => self::build_help(),
            'proxyurl'   => $CFG->wwwroot . '/blocks/aiplugin_nav/check_versions.php',
            'supporturl' => self::build_support_url($block),
            // Where "Top up" goes. It pointed at /local/lmslabs/credits.php on the Moodle
            // site — a path no LMS Labs plugin provides, so the button opened a 404.
            'topupurl'   => 'https://lms-labs.com/pricing?siteId=' . rawurlencode($creditssiteid),
            'creditsSiteId' => $cancredits ? $creditssiteid : '',
            'prefs'      => [
                'faves'  => json_decode(get_user_preferences('block_aiplugin_nav_faves', '[]'), true) ?: [],
                'layout' => json_decode(get_user_preferences('block_aiplugin_nav_layout', '{}'), true) ?: new stdClass(),
                'help'   => get_user_preferences('block_aiplugin_nav_help', self::help_default()),
                'family' => (string) (int) get_user_preferences('block_aiplugin_nav_family', 0),
                'spend'  => json_decode(get_user_preferences('block_aiplugin_nav_spend', '[]'), true) ?: [],
            ],
            'counts'     => [
                'installed' => $installedcount,
                'updates'   => $updatecount,
            ],
        ];
    }

    /**
     * The Plugin Finder's client configuration, or null when this user does not get it.
     *
     * Results are fetched on demand through block_aiplugin_nav_find_plugins, so the dashboard
     * payload only carries the strings, quick-start topics and examples.
     *
     * @param bool $audience Whether this user is an admin, manager or teacher.
     * @return array|null
     */
    private static function build_finder(bool $audience): ?array {
        if (
            !$audience || (string) get_config('block_aiplugin_nav', 'finder_enabled') === '0'
                || !\block_aiplugin_nav\external\find_plugins::allowed()
        ) {
            return null;
        }
        $keys = ['ai_failed', 'ai_generated', 'ai_off', 'ai_policy', 'ai_policy_accept', 'ai_unavailable', 'ask_admin',
            'ask_copied', 'best', 'button_sub', 'button_title', 'close', 'count', 'count_one', 'docs', 'enlarge',
            'error', 'examples', 'features', 'find', 'for_admin', 'get', 'good', 'heading', 'install', 'installed',
            'installed_activity', 'installed_other', 'kicker', 'lead', 'less', 'listening', 'mic', 'mic_denied',
            'mic_error', 'mic_stop', 'mode_ai', 'mode_match', 'more', 'new', 'none', 'noimage', 'open',
            'placeholder', 'results_for', 'screenshot', 'searching', 'strong', 'thinking', 'title', 'topics', 'usage', 'videos',
            'videos_search', 'why', 'youtube_channel'];
        $strings = [];
        foreach ($keys as $key) {
            $strings[$key] = get_string('finder_' . $key, 'block_aiplugin_nav');
        }
        $strings['ask_text'] = get_string(
            'finder_ask_text',
            'block_aiplugin_nav',
            (object) ['name' => '{name}', 'need' => '{need}', 'docs' => '{docs}']
        );

        $topics = [];
        foreach (\block_aiplugin_nav\local\finder_index::topics() as $topic) {
            $topics[] = [
                'key' => $topic['key'],
                'label' => get_string('finder_topic_' . $topic['key'], 'block_aiplugin_nav'),
            ];
        }
        $examples = [];
        for ($i = 1; $i <= 6; $i++) {
            $examples[] = get_string('finder_ex' . $i, 'block_aiplugin_nav');
        }

        global $USER;
        $ai = \block_aiplugin_nav\local\plugin_finder::ai_status((int) $USER->id);
        return [
            'strings' => $strings,
            'topics' => $topics,
            'examples' => $examples,
            'channel' => \block_aiplugin_nav\local\finder_index::CHANNEL . '/playlists',
            // Whether to try AI picks after the instant results: 'ok' or 'policy' only.
            'ai' => $ai,
            'lang' => str_replace('_', '-', current_language()),
        ];
    }

    /**
     * Add the authoritative acquisition contract from the Plugins rows to spotlight items.
     *
     * @param array $plugins The already-built Plugins rows.
     * @param \renderer_base $renderer Renderer used for spotlight artwork.
     * @return array|null
     */
    private static function build_spotlight(array $plugins, \renderer_base $renderer): ?array {
        $spotlight = \block_aiplugin_nav\local\spotlight::build($plugins, $renderer);
        if (!is_array($spotlight) || empty($spotlight['items'])) {
            return $spotlight;
        }

        $rows = [];
        foreach ($plugins as $p) {
            if (!empty($p['component'])) {
                $rows[$p['component']] = $p;
            }
        }
        foreach ($spotlight['items'] as &$item) {
            $p = $rows[$item['component'] ?? ''] ?? [];
            if (!array_key_exists('acquisitionMode', $p)) {
                $p['acquisitionMode'] = 'price-unavailable';
            }
            $item = array_merge($item, [
                'acquisitionMode' => $p['acquisitionMode'],
                'acquisitionPriceUsd' => $p['acquisitionPriceUsd'] ?? null,
                'marketplacePriceUsd' => $p['marketplacePriceUsd'] ?? null,
                'credits' => $p['credits'] ?? null,
            ]);
        }
        unset($item);
        return $spotlight;
    }

    // Fixed contract vocabularies (categories / catorder / ptypes). Labels are user-facing
    // UI chrome, so they are routed through get_string(). See TODO_LANG list in
    // payload_notes.md for the exact keys/fallback English needed in lang/en/block_aiplugin_nav.php.

    /**
     * The display label for each contract category.
     *
     * @return array Category key => translated label.
     */
    private static function get_categories(): array {
        return [
            'assess'   => get_string('ainav2_cat_assess', 'block_aiplugin_nav'),
            'content'  => get_string('ainav2_cat_content', 'block_aiplugin_nav'),
            'media'    => get_string('ainav2_cat_media', 'block_aiplugin_nav'),
            'rto'      => get_string('ainav2_cat_rto', 'block_aiplugin_nav'),
            'access'   => get_string('ainav2_cat_access', 'block_aiplugin_nav'),
            'training' => get_string('ainav2_cat_training', 'block_aiplugin_nav'),
            'site'     => get_string('ainav2_cat_site', 'block_aiplugin_nav'),
        ];
    }

    /**
     * The order the categories are shown in.
     *
     * @return array Category keys, in display order.
     */
    private static function get_catorder(): array {
        return ['assess', 'content', 'media', 'rto', 'access', 'training', 'site'];
    }

    /**
     * The display label for each plugin type pill.
     *
     * @return array Ptype key => translated label.
     */
    private static function get_ptypes(): array {
        return [
            'mod'            => get_string('ainav2_ptype_mod', 'block_aiplugin_nav'),
            'block'          => get_string('ainav2_ptype_block', 'block_aiplugin_nav'),
            'quizaccess'     => get_string('ainav2_ptype_quizaccess', 'block_aiplugin_nav'),
            'assignfeedback' => get_string('ainav2_ptype_assignfeedback', 'block_aiplugin_nav'),
            'availability'   => get_string('ainav2_ptype_availability', 'block_aiplugin_nav'),
            'enrol'          => get_string('ainav2_ptype_enrol', 'block_aiplugin_nav'),
            'format'         => get_string('ainav2_ptype_format', 'block_aiplugin_nav'),
            'local'          => get_string('ainav2_ptype_local', 'block_aiplugin_nav'),
            'theme'          => get_string('ainav2_ptype_theme', 'block_aiplugin_nav'),
            'auth'           => get_string('ainav2_ptype_auth', 'block_aiplugin_nav'),
            'paygw'          => get_string('ainav2_ptype_paygw', 'block_aiplugin_nav'),
            'plagiarism'     => get_string('ainav2_ptype_plagiarism', 'block_aiplugin_nav'),
        ];
    }

    // Category / ptype / docs resolution helpers.

    /**
     * Map a registry entry onto one of the seven contract categories.
     *
     * @param string $component The frankenstyle component name.
     * @param string $legacycategory The category recorded in the legacy registry.
     * @return string The contract category key.
     */
    private static function resolve_category(string $component, string $legacycategory): string {
        if (isset(self::CATEGORY_OVERRIDES[$component])) {
            return self::CATEGORY_OVERRIDES[$component];
        }
        return self::CATEGORY_MAP[$legacycategory] ?? 'site';
    }

    /**
     * Map a Moodle plugin type onto one of the contract's ptype keys.
     *
     * @param string $component The frankenstyle component name.
     * @param string $plugintype The Moodle plugin type.
     * @return string The contract ptype key.
     */
    private static function resolve_ptype(string $component, string $plugintype): string {
        if (isset(self::PTYPE_OVERRIDES[$component])) {
            return self::PTYPE_OVERRIDES[$component];
        }
        return self::PTYPE_MAP[$plugintype] ?? 'local';
    }

    /**
     * Docs URL for a row by its display name. Returns null when there is no verified
     * slug for that exact name (the UI greys the pill in that case).
     *
     * @param string $name The row's display name.
     * @return string|null The documentation URL, or null when there is no verified slug.
     */
    private static function docs_url_for(string $name): ?string {
        if (isset(self::DOCS_OVERRIDE[$name])) {
            return self::DOCS_BASE . self::DOCS_OVERRIDE[$name];
        }
        return null;
    }

    // The "plugins" array — built from get_complete_plugin_registry(), enriched with live
    // install/version/credit data from get_master_plugin_registry() + is_plugin_installed()
    // + get_plugin_version().

    /**
     * Build the Plugins panel rows, with live install, version and credit data.
     *
     * @param block_aiplugin_nav $block The block instance.
     * @param array $completeregistry The complete plugin registry.
     * @param array $masterregistry The master plugin registry.
     * @return array The plugin row models.
     */
    private static function build_plugins(block_aiplugin_nav $block, array $completeregistry, array $masterregistry): array {
        $out = [];

        // Best-effort re-use of the block's own 5-minute plugin-status cache (built by
        // block_aiplugin_nav::render_plugin_management_section()) so "update available"
        // reflects the same data the old UI showed, without re-implementing the remote
        // version-check HTTP call here. If the cache is cold/absent we fall back to
        // is_plugin_installed()/get_plugin_version() only, with update always false — see
        // payload_notes.md ("update detection").
        // Live versions/prices from LMS Labs (null until the feed has been fetched once).
        $livemap = \block_aiplugin_nav\local\live_feed::versions() ?? [];

        $statusmap = null;
        $cachetime = (int) get_config('block_aiplugin_nav', 'plugin_status_cache_time');
        if ($cachetime && (time() - $cachetime) < 300) {
            $cachedjson = get_config('block_aiplugin_nav', 'plugin_status_cache_data');
            if ($cachedjson) {
                $statusmap = json_decode($cachedjson, true);
            }
        }

        foreach ($completeregistry as $plugin) {
            $component   = $plugin['component'];
            $plugintype  = $plugin['plugin_type'];
            $pluginname  = $plugin['plugin_name'];
            $masterentry = $masterregistry[$component] ?? null;

            // Unapproved plugins are never listed, whatever the registry or feed says.
            if (in_array($component, self::UNAPPROVED_COMPONENTS, true)) {
                continue;
            }

            if ($statusmap !== null && isset($statusmap[$component])) {
                $installed = !empty($statusmap[$component]['is_installed']);
                $version   = $statusmap[$component]['installed_version'] ?? null;
                $update    = !empty($statusmap[$component]['update_available']);
            } else {
                $installed = $block->is_plugin_installed($plugintype, $pluginname);
                $version   = $installed ? $block->get_plugin_version($plugintype, $pluginname) : null;
                $update    = false;
            }

            // Testing-stage plugins render disabled/orange (contract behaviour #10).
            $status = self::is_testing_stage($plugin) ? 'testing' : 'ready';

            // Hard safety net: never list a plugin that ships with Moodle itself. The block
            // can install and update what it lists, and pointing that machinery at a core
            // plugin would overwrite part of Moodle. mod_bigbluebuttonbn is in the registry
            // and is a standard Moodle plugin, so this is a live risk, not a theoretical one.
            if (self::is_moodle_standard_plugin($plugintype, $pluginname)) {
                continue;
            }

            // Client-specific builds are treated the same way as testing builds: never on
            // offer, kept only where the site already runs one.
            if ($status === 'ready' && in_array($component, self::PRIVATE_COMPONENTS, true)) {
                $status = 'private';
            }
            // A ready catalogue identity is not an installable release. The versions
            // service can advertise status=ready with version=not-found, zipExists=false.
            // Keep its row as a truthful preview without an unlock or a price.
            $release = $livemap[$component] ?? null;
            $pendingrelease = in_array($component, self::RELEASE_GATED_COMPONENTS, true) && !$installed
                && (!is_array($release) || ($release['status'] ?? '') !== 'ready'
                    || \block_aiplugin_nav\local\live_feed::release($release) === ''
                    || ($release['zipExists'] ?? false) !== true || empty($release['downloadUrl']));
            if ($pendingrelease) {
                $status = 'pending';
            }

            // Testing entries stay hidden unless the generated catalogue explicitly marks
            // one as public testing metadata. Public testing rows are informational only:
            // the UI renders them disabled and the payload withholds every action URL.
            // Client-specific builds are dropped on the same terms: a strict client-only
            // build must never surface in this block on any site, including the client's
            // own, where it stays reachable through Moodle's normal plugin pages.
            $publictesting = $status === 'testing' && !empty($plugin['public_testing']);
            if (($status === 'testing' && !$publictesting) || $status === 'private') {
                continue;
            }

            $action = $publictesting || $pendingrelease
                ? ['url' => '', 'label' => '']
                : self::resolve_action($plugintype, $pluginname, $plugin, $masterentry);

            $livefeed = $livemap[$component] ?? null;
            $credits = $publictesting || $pendingrelease ? null : self::plugin_credits(
                $component,
                $masterentry,
                $plugin,
                $statusmap[$component] ?? null,
                $livefeed
            );
            $acquisition = self::acquisition_contract($livefeed, $credits);
            if ($publictesting || $pendingrelease) {
                $acquisition['mode'] = 'price-unavailable';
                $acquisition['priceUsd'] = null;
                $credits = null;
            }

            $out[] = [
                'name'      => $plugin['name'],
                'component' => $component,
                'cat'       => self::resolve_category($component, $plugin['category']),
                'ptype'     => self::resolve_ptype($component, $plugintype),
                'desc'      => $plugin['description'],
                'docs'      => self::docs_url_for($plugin['name']),
                'installed' => $installed,
                'version'   => $version,
                // Installed numeric version (Moodle's YYYYMMDDXX). The browser compares this
                // against the latest numericVersion from check_versions.php to work out
                // whether an update exists — see refreshUpdates() in amd/src/ui.js.
                'versionint' => $installed ? $block->get_plugin_numeric_version($plugintype, $pluginname) : null,
                'update'    => $update,
                'credits'   => $credits,
                'acquisitionMode' => $acquisition['mode'],
                'acquisitionPriceUsd' => $acquisition['priceUsd'],
                'marketplacePriceUsd' => $acquisition['marketplacePriceUsd'],
                'marketplacePricingStatus' => $acquisition['marketplacePricingStatus'],
                'status'    => $status,
                'gotourl'   => $action['url'],
                'action'    => $action['label'],
                'pluginid'  => $pluginname,
            ];
        }

        return $out;
    }

    /**
     * Work out what the row's action button should say and where it should go.
     *
     * Not every installed plugin has somewhere to "open". An activity module is used
     * inside a course — there is no site-level page for it — and the same is true of
     * blocks, quiz access rules, assignment feedback plugins, availability conditions,
     * course formats, enrolment methods, authentication plugins, payment gateways,
     * plagiarism plugins and themes. For all of those the only meaningful destination
     * is the plugin's own settings page, so the button says "Settings" rather than
     * offering an "Open" that leads nowhere.
     *
     * Plugins that genuinely do have a standalone admin page (most local_* and report_*
     * plugins) keep "Open" and go to that page.
     *
     * @param string $plugintype Moodle plugin type, e.g. 'mod', 'local'.
     * @param string $pluginname Plugin name without its type prefix.
     * @param array $plugin Entry from get_complete_plugin_registry().
     * @param array|null $masterentry Matching entry from get_master_plugin_registry(), if any.
     * @return array{url: string, label: string}
     */
    private static function resolve_action(
        string $plugintype,
        string $pluginname,
        array $plugin,
        ?array $masterentry
    ): array {

        // Plugin types with no standalone page — they are used from inside a course,
        // an activity or another plugin's settings, never opened on their own.
        $settingsonly = ['mod', 'block', 'quizaccess', 'assignfeedback', 'assignsubmission',
            'availability', 'format', 'enrol', 'auth', 'paygw', 'plagiarism', 'theme',
            'filter', 'qtype', 'qbehaviour', 'atto', 'tiny', 'editor'];

        $settingsurl = $masterentry['settings_url'] ?? null;
        $pageurl     = $masterentry['page_url'] ?? null;
        $gotourl     = $plugin['goto_url'] ?? null;

        if (in_array($plugintype, $settingsonly, true)) {
            return self::settings_action($plugintype, $pluginname, $settingsurl);
        }

        // A goto_url that is itself a settings section is a settings destination,
        // whatever the plugin type.
        $candidate = $pageurl ?: ($gotourl ?: $settingsurl);
        if (!$candidate) {
            return self::settings_action($plugintype, $pluginname, null);
        }
        if (strpos($candidate, '/admin/settings.php') !== false) {
            return self::settings_action($plugintype, $pluginname, $candidate);
        }
        return ['url' => $candidate, 'label' => 'open'];
    }

    /**
     * A Settings destination, or no action at all.
     *
     * Every row used to get a Settings button whether or not the plugin had a settings
     * page, pointing at a section name this class guessed from the plugin type. A plugin
     * that declares no settings has no such section, so Moodle answered with its
     * "Incorrect section" error. The section name is now taken from Moodle's own
     * plugininfo::get_settings_section_name(), and the button is only offered when the
     * plugin actually ships a settings.php.
     *
     * Nothing here may touch the admin settings tree. admin_get_root() - which
     * plugininfo::get_settings_url() calls internally - includes every installed
     * plugin's settings.php, and some of those make outbound HTTP calls (mod_hvp checks
     * the H5P hub). This runs inside get_content() on every page render, so one
     * unreachable remote host could block every PHP worker at once.
     *
     * @param string $plugintype Moodle plugin type, e.g. 'mod', 'local'.
     * @param string $pluginname Plugin name without its type prefix.
     * @param string|null $declared A settings URL declared in the master registry, if any.
     * @return array{url: string, label: string} Label 'none' means: render no button.
     */
    private static function settings_action(string $plugintype, string $pluginname, ?string $declared): array {
        $none = ['url' => '', 'label' => 'none'];

        // Only a site administrator can open an admin settings page at all, so for anyone
        // else the button could only ever lead to "Access denied".
        if (!has_capability('moodle/site:config', \context_system::instance())) {
            return $none;
        }

        $url = self::plugin_settings_url($plugintype, $pluginname);
        if ($url !== null) {
            return ['url' => $url, 'label' => 'settings'];
        }

        // A URL declared in the master registry is trusted as-is. If the section is
        // missing on a particular site the admin gets Moodle's section error, which is
        // far cheaper than loading the admin tree on every render to rule it out.
        if ($declared !== null && $declared !== '' && self::section_of($declared) !== null) {
            return ['url' => $declared, 'label' => 'settings'];
        }

        return $none;
    }

    /**
     * The settings page URL for a plugin, or null if it has none.
     *
     * Deliberately not plugininfo::get_settings_url(): that calls admin_get_root(),
     * which must never run from get_content() (see settings_action()). The section
     * name comes from Moodle's plugininfo class and the plugin must ship a settings.php,
     * which is the same file Moodle's own load_settings() requires.
     *
     * @param string $plugintype Moodle plugin type.
     * @param string $pluginname Plugin name without its type prefix.
     * @return string|null Absolute URL, or null when the plugin has no settings page.
     */
    private static function plugin_settings_url(string $plugintype, string $pluginname): ?string {
        try {
            $info = \core_plugin_manager::instance()->get_plugin_info($plugintype . '_' . $pluginname);
            if ($info === null || !method_exists($info, 'get_settings_section_name')) {
                return null;
            }
            $section = $info->get_settings_section_name();
            if (!is_string($section) || $section === '') {
                return null;
            }
            $file = $info->full_path('settings.php');
            if ($file === '' || !file_exists($file)) {
                return null;
            }
            return (new \moodle_url('/admin/settings.php', ['section' => $section]))->out(false);
        } catch (\Throwable $e) {
            // A broken or half-installed plugin must not take the dashboard down with it.
            return null;
        }
    }

    /**
     * The section parameter of an admin settings URL, if it is one.
     *
     * @param string $url URL to inspect, absolute or site-relative.
     * @return string|null The section name, or null if this is not a settings URL.
     */
    private static function section_of(string $url): ?string {
        if (strpos($url, '/admin/settings.php') === false) {
            return null;
        }
        $query = parse_url($url, PHP_URL_QUERY);
        if (!is_string($query) || $query === '') {
            return null;
        }
        parse_str($query, $params);
        $section = $params['section'] ?? null;
        return (is_string($section) && $section !== '') ? $section : null;
    }

    /**
     * A registry settings URL, made absolute, or null if it leads nowhere.
     *
     * Non-settings URLs are passed through unchanged; a /admin/settings.php URL is kept
     * for site administrators only. Its section is not checked against the admin tree,
     * because building that tree runs every plugin's settings.php (see settings_action()).
     *
     * @param string $relative Site-relative URL from the master registry, may be empty.
     * @return string|null Absolute URL, or null when nothing should be linked.
     */
    private static function verified_settings_url(string $relative): ?string {
        global $CFG;

        if ($relative === '') {
            return null;
        }

        $absolute = $CFG->wwwroot . $relative;
        $section  = self::section_of($absolute);
        if ($section === null) {
            return $absolute;
        }

        if (!has_capability('moodle/site:config', \context_system::instance())) {
            return null;
        }

        return self::admin_section_exists($section) ? $absolute : null;
    }

    /**
     * Whether a named section exists in this site's admin settings tree.
     *
     * @param string $section Section name, as used by /admin/settings.php?section=.
     * @return bool
     */
    private static function admin_section_exists(string $section): bool {
        global $CFG;

        require_once($CFG->libdir . '/adminlib.php');

        try {
            $page = admin_get_root()->locate($section);
            // The admin/settings.php endpoint cannot render categories or external admin pages.
            return $page instanceof \admin_settingpage && $page->check_access();
        } catch (\Throwable $e) {
            return false;
        }
    }

    // The "settings" / "manage" / "reports" arrays — built from get_master_plugin_registry(),
    // filtered to installed plugins only (identical filtering logic to the existing
    // get_links_registry()).

    /**
     * Build the Settings, Manage and Reports panel rows for installed plugins.
     *
     * @param block_aiplugin_nav $block The block instance.
     * @param array $masterregistry The master plugin registry.
     * @param array $completeregistry The complete plugin registry.
     * @return array The three row sets, keyed settings, manage and reports.
     */
    private static function build_settings_manage_reports(
        block_aiplugin_nav $block,
        array $masterregistry,
        array $completeregistry
    ): array {
        global $CFG;

        // Component => description, for rows whose name/component matches a
        // get_complete_plugin_registry() entry. Rows with no match (e.g. duplicate label
        // rows like "Training Plan — Notifications") fall back to an empty description —
        // see payload_notes.md ("desc" for settings/manage/reports).
        $descbycomponent = [];
        foreach ($completeregistry as $p) {
            $descbycomponent[$p['component']] = $p['description'];
        }

        $settings = [];
        $manage   = [];
        $reports  = [];

        foreach ($masterregistry as $component => $plugin) {
            if (!$block->is_plugin_installed($plugin['plugin_type'], $plugin['plugin_name'])) {
                continue;
            }

            $cat  = self::resolve_category($component, $plugin['category']);
            $ptype = self::resolve_ptype($component, $plugin['plugin_type']);
            $desc = $descbycomponent[$component] ?? '';
            $docs = self::docs_url_for($plugin['name']);

            // Same rule as the plugin rows: a Settings entry is listed only when the page
            // it points at genuinely exists on this site. A registry entry naming a section
            // that was never registered produced Moodle's "Incorrect section" error the
            // moment it was clicked.
            $settingsurl = self::verified_settings_url((string) ($plugin['settings_url'] ?? ''));
            if ($settingsurl !== null) {
                $settings[] = [
                    'name'       => $plugin['settings_name'] ?? $plugin['name'],
                    'cat'        => $cat,
                    'ptype'      => $ptype,
                    'desc'       => $desc,
                    'docs'       => $docs,
                    'url'        => $settingsurl,
                    // No per-plugin "is this configured" signal exists in the registries
                    // (would require inspecting each plugin's own config table/settings).
                    // Left false; see payload_notes.md ("configured").
                    'configured' => false,
                ];
            }

            // Some plugins register more than one settings page. Verify each
            // destination independently, including the same admin capability check.
            foreach ($plugin['additional_settings'] ?? [] as $setting) {
                $extraurl = self::verified_settings_url((string) ($setting['url'] ?? ''));
                if ($extraurl === null) {
                    continue;
                }
                $settings[] = [
                    'name'       => $setting['name'],
                    'cat'        => $cat,
                    'ptype'      => $ptype,
                    'desc'       => $desc,
                    'docs'       => $docs,
                    'url'        => $extraurl,
                    'configured' => false,
                ];
            }

            if (!empty($plugin['page_url'])) {
                $manage[] = [
                    'name'  => $plugin['name'],
                    'cat'   => $cat,
                    'ptype' => $ptype,
                    'desc'  => $desc,
                    'docs'  => $docs,
                    'url'   => $CFG->wwwroot . $plugin['page_url'],
                ];
            }

            // A report page that this installed version does not have yet is left out, so the link never 404s.
            $reportfile = $CFG->dirroot . strtok((string) ($plugin['report_url'] ?? ''), '?');
            // PHP's realpath/stat cache can hold a stale "missing" result for a path that was
            // genuinely absent earlier in this worker's lifetime (e.g. before a plugin upgrade
            // added the file), for up to realpath_cache_ttl seconds, and isn't guaranteed to
            // revalidate before this is_file() call runs. Clear it for this exact path first so
            // the check reflects what's actually on disk right now, not a cached miss from
            // before the plugin was updated (seen live: local_chirpvoice's report.php existed
            // and rendered fine, but this check still reported it missing).
            clearstatcache(true, $reportfile);
            if (!empty($plugin['report_url']) && is_file($reportfile)) {
                $reports[] = [
                    'name'  => $plugin['report_name'] ?? $plugin['name'],
                    'cat'   => $cat,
                    'ptype' => $ptype,
                    'desc'  => $desc,
                    'docs'  => $docs,
                    'url'   => $CFG->wwwroot . $plugin['report_url'],
                    // No per-report "is this a live/real-time report" signal exists in the
                    // registries. Left false; see payload_notes.md ("live").
                    'live'  => false,
                ];
            }
        }

        usort($settings, fn($a, $b) => strcasecmp($a['name'], $b['name']));
        usort($manage, fn($a, $b) => strcasecmp($a['name'], $b['name']));
        usort($reports, fn($a, $b) => strcasecmp($a['name'], $b['name']));

        return ['settings' => $settings, 'manage' => $manage, 'reports' => $reports];
    }

    /**
     * Components that are never offered for install from the block.
     *
     * These are client-commissioned or site-specific builds that happen to sit in the shared
     * registry. They are not products, so listing them in the catalogue offers other
     * customers something they cannot have. As with testing builds they are dropped unless
     * the site already runs one, in which case the row stays so it can still be managed.
     */
    const PRIVATE_COMPONENTS = [
        'qbehaviour_wilkinsoncoutts',
    ];

    /**
     * Components that are not approved for release and must never appear in this block.
     *
     * They are absent from the generated registries. This list also stops them reaching the
     * Plugins panel or the spotlight through a live LMS Labs feed, a cached copy of that feed
     * or a stale registry, including on sites that already have one installed.
     */
    const UNAPPROVED_COMPONENTS = [
        'mod_aitrainingsim',
        'mod_workplacetask',
    ];

    /** @var int The approved USD equivalent for an LMS Labs credit. */
    private const CREDITS_PER_USD = 10;

    /**
     * @var array Offline fallback prices for plugins that are not on their standard price.
     * Used only when neither the live feed nor generated registries supply a price.
     */
    private const FALLBACK_CREDITS = [
        'local_rtocompliance' => 20000,
    ];

    /**
     * @var array Components that really are free. Listed explicitly so that "free" is a
     * decision, not the by-product of missing pricing data.
     */
    private const FREE_COMPONENTS = [
        'block_aiplugin_nav',
        'local_aiconfig',
    ];

    /**
     * Is this registry entry a testing-stage plugin?
     *
     * The registries carry no dedicated status field, so a testing build is identified by
     * an explicit status key where one exists, and otherwise by the "Testing-stage" marker
     * the registry descriptions use. Matched case-insensitively so a capitalisation slip in
     * a future entry cannot quietly put a testing plugin back on offer.
     *
     * @param array $plugin Entry from get_complete_plugin_registry().
     * @return bool
     */
    private static function is_testing_stage(array $plugin): bool {
        if (!empty($plugin['status']) && strtolower((string) $plugin['status']) !== 'ready') {
            return true;
        }
        return stripos((string) ($plugin['description'] ?? ''), 'testing-stage') !== false;
    }

    /**
     * Credit price for one plugin. Explicit malformed live values fail closed rather than
     * allowing an older catalogue value to silently override them.
     *
     * @param string $component The frankenstyle component name.
     * @param array|null $masterentry Entry from get_master_plugin_registry(), if any.
     * @param array $plugin Entry from get_complete_plugin_registry().
     * @param array|null $livestatus This component's entry from the version-check service,
     *                               which is authoritative on price when it carries one.
     * @param array|null $livefeed This component's entry from the LMS Labs versions feed, if cached.
     * @return int|null Credits required to unlock, or null when no valid price is known.
     */
    private static function plugin_credits(
        string $component,
        ?array $masterentry,
        array $plugin,
        ?array $livestatus = null,
        ?array $livefeed = null
    ): ?int {
        // LMS Labs is the authority on price. Prices held in this file cannot be changed
        // without shipping a new plugin release to every client site, so a site running an
        // older build would keep charging an old price. When the LMS Labs versions feed
        // supplies a price, it wins; the values below are only the offline fallback.
        if (is_array($livefeed)) {
            foreach (['credits', 'creditsRequired', 'credits_required', 'credit_cost'] as $key) {
                if (array_key_exists($key, $livefeed)) {
                    return self::validated_credit_value($livefeed[$key]);
                }
            }
            if (array_key_exists('acquisitionMode', $livefeed)) {
                if ($livefeed['acquisitionMode'] === 'free') {
                    return 0;
                }
                if ($livefeed['acquisitionMode'] !== 'credit-unlock') {
                    return null;
                }
            }
        }

        if (is_array($livestatus)) {
            foreach (['credits', 'creditsRequired', 'credits_required', 'credit_cost'] as $key) {
                if (array_key_exists($key, $livestatus)) {
                    return self::validated_credit_value($livestatus[$key]);
                }
            }
        }

        if (is_array($masterentry) && array_key_exists('credits_required', $masterentry)) {
            return self::validated_credit_value($masterentry['credits_required']);
        }
        if (array_key_exists('credits_required', $plugin)) {
            return self::validated_credit_value($plugin['credits_required']);
        }
        if (in_array($component, self::FREE_COMPONENTS, true)) {
            return 0;
        }
        return self::FALLBACK_CREDITS[$component] ?? null;
    }

    /**
     * Validate an integer credit amount without coercing booleans, decimals or malformed data.
     *
     * @param mixed $value Candidate credit amount.
     * @return int|null
     */
    private static function validated_credit_value($value): ?int {
        if (is_int($value)) {
            return $value >= 0 ? $value : null;
        }
        if (is_float($value)) {
            return is_finite($value) && $value >= 0 && floor($value) === $value ? (int) $value : null;
        }
        if (is_string($value) && preg_match('/^(?:0|[1-9][0-9]*)$/D', trim($value))) {
            $number = filter_var(trim($value), FILTER_VALIDATE_INT);
            return $number !== false && $number >= 0 ? $number : null;
        }
        return null;
    }

    /**
     * Validate a USD amount from a manifest without converting invalid values to zero.
     *
     * @param mixed $value Candidate price.
     * @return float|null
     */
    private static function validated_usd_value($value): ?float {
        if (!is_int($value) && !is_float($value) && !(is_string($value) && is_numeric(trim($value)))) {
            return null;
        }
        $amount = (float) $value;
        return is_finite($amount) && $amount >= 0 ? round($amount, 2) : null;
    }

    /**
     * Resolve the public acquisition metadata for the Plugins panel and spotlight.
     *
     * @param array|null $livefeed Current LMS Labs release manifest entry.
     * @param int|null $credits Validated credit price.
     * @return array
     */
    private static function acquisition_contract(?array $livefeed, ?int $credits): array {
        $livefeed = is_array($livefeed) ? $livefeed : [];
        $mode = $livefeed['acquisitionMode'] ?? null;
        $price = array_key_exists('acquisitionPriceUsd', $livefeed)
            ? self::validated_usd_value($livefeed['acquisitionPriceUsd']) : null;

        if ($mode === null || $mode === '') {
            $mode = $credits === 0 ? 'free' : ($credits !== null ? 'credit-unlock' : 'price-unavailable');
        }
        if ($mode === 'free') {
            $credits = 0;
            $price = 0.0;
        } else if ($mode === 'credit-unlock') {
            if ($credits === null || $credits <= 0) {
                $mode = 'price-unavailable';
                $price = null;
            } else if (array_key_exists('acquisitionPriceUsd', $livefeed) && $price === null) {
                $mode = 'price-unavailable';
            } else {
                $price = round($credits / self::CREDITS_PER_USD, 2);
            }
        } else if ($mode === 'usd-purchase') {
            if ($price === null || $price <= 0) {
                $mode = 'price-unavailable';
                $price = null;
            }
        } else {
            $mode = 'price-unavailable';
            $price = null;
        }

        $marketplaceprice = array_key_exists('marketplacePriceUsd', $livefeed)
            ? self::validated_usd_value($livefeed['marketplacePriceUsd']) : null;
        $marketplacestatus = in_array($livefeed['marketplacePricingStatus'] ?? '', ['priced', 'owner-decision-required'], true)
            ? $livefeed['marketplacePricingStatus'] : 'owner-decision-required';

        return [
            'mode' => $mode,
            'priceUsd' => $price,
            'marketplacePriceUsd' => $marketplaceprice,
            'marketplacePricingStatus' => $marketplacestatus,
        ];
    }

    /**
     * Is this plugin part of a standard Moodle install?
     *
     * Anything Moodle ships itself must never be offered for install or update by this
     * block, whatever the registry claims, because the updater overwrites the plugin
     * directory on disk.
     *
     * @param string $plugintype The Moodle plugin type, e.g. mod or block.
     * @param string $pluginname The plugin's short name.
     * @return bool True when Moodle ships this plugin as standard.
     */
    private static function is_moodle_standard_plugin(string $plugintype, string $pluginname): bool {
        $standard = \core_plugin_manager::standard_plugins_list($plugintype);
        return is_array($standard) && in_array($pluginname, $standard, true);
    }

    /**
     * Destination for the "Ask AI Support" card.
     *
     * When local_moodlesupport is installed the card goes to the on-site support
     * console, exactly as the old block's support button did. When it is not
     * installed the card falls back to the published documentation so it is never
     * a dead link.
     *
     * @param block_aiplugin_nav $block The block instance.
     * @return string
     */
    private static function build_support_url(block_aiplugin_nav $block): string {
        global $CFG;

        if ($block->is_plugin_installed('local', 'moodlesupport')) {
            return $CFG->wwwroot . '/local/moodlesupport/index.php';
        }
        return 'https://lms-labs.com/docs/ai-support';
    }

    // The "core" array — Moodle shortcuts, ported from get_site_links_registry().
    //
    // Two groups, in the order the old block showed them:
    // 'user'  — the personal destinations every logged-in user has (Dashboard, My
    // courses, Profile, Grades, Calendar, Messages, Badges, Private files,
    // Preferences). These are NOT admin-gated: a student sees this row.
    // 'admin' — site administration destinations, appended for admins only.
    //
    // The personal links carry no capability requirement in core Moodle — every
    // authenticated user can reach them — so they are gated on being logged in rather
    // than on moodle/site:config. Guests get nothing.

    /**
     * Build the Moodle core shortcut links.
     *
     * @param bool $isadmin Whether the viewer is a site administrator.
     * @return array The core link rows.
     */
    private static function build_core_links(bool $isadmin): array {
        global $CFG;

        if (!isloggedin() || isguestuser()) {
            return [];
        }

        $links = [
            ['name' => get_string('dashboard', 'block_aiplugin_nav'),
                'url' => $CFG->wwwroot . '/my/', 'icon' => 'home'],
            ['name' => get_string('my_courses', 'block_aiplugin_nav'),
                'url' => $CFG->wwwroot . '/my/courses.php', 'icon' => 'grad'],
            ['name' => get_string('my_profile', 'block_aiplugin_nav'),
                'url' => $CFG->wwwroot . '/user/profile.php', 'icon' => 'user'],
            ['name' => get_string('grades', 'block_aiplugin_nav'),
                'url' => $CFG->wwwroot . '/grade/report/overview/index.php', 'icon' => 'clipboard'],
            ['name' => get_string('calendar', 'block_aiplugin_nav'),
                'url' => $CFG->wwwroot . '/calendar/view.php', 'icon' => 'calendar'],
            ['name' => get_string('messages', 'block_aiplugin_nav'),
                'url' => $CFG->wwwroot . '/message/index.php', 'icon' => 'chat'],
        ];

        // Badges are a site-level switch; do not offer the link when they are off.
        if (!empty($CFG->enablebadges)) {
            $links[] = ['name' => get_string('my_badges', 'block_aiplugin_nav'),
                'url' => $CFG->wwwroot . '/badges/mybadges.php', 'icon' => 'award'];
        }

        $links[] = ['name' => get_string('private_files', 'block_aiplugin_nav'),
            'url' => $CFG->wwwroot . '/user/files.php', 'icon' => 'folder'];
        $links[] = ['name' => get_string('preferences', 'block_aiplugin_nav'),
            'url' => $CFG->wwwroot . '/user/preferences.php', 'icon' => 'cog'];

        if (!$isadmin) {
            return $links;
        }

        return array_merge($links, [
            ['name' => get_string('site_admin', 'block_aiplugin_nav'),
                'url' => $CFG->wwwroot . '/admin/search.php', 'icon' => 'sliders'],
            ['name' => get_string('manage_users', 'block_aiplugin_nav'),
                'url' => $CFG->wwwroot . '/admin/user.php', 'icon' => 'users'],
            ['name' => get_string('manage_courses', 'block_aiplugin_nav'),
                'url' => $CFG->wwwroot . '/course/management.php', 'icon' => 'book'],
            ['name' => get_string('cohorts', 'block_aiplugin_nav'),
                'url' => $CFG->wwwroot . '/cohort/index.php', 'icon' => 'group'],
            ['name' => get_string('reports', 'block_aiplugin_nav'),
                'url' => $CFG->wwwroot . '/admin/category.php?category=reports', 'icon' => 'chart'],
            ['name' => get_string('themes', 'block_aiplugin_nav'),
                'url' => $CFG->wwwroot . '/admin/themeselector.php', 'icon' => 'palette'],
        ]);
    }

    // The "custom" array — the user's own custom links, ported from get_custom_links().

    /**
     * The user's own report links, stored in the same shape as custom links.
     *
     * @param block_aiplugin_nav $block The block instance.
     * @return array
     */
    private static function build_custom_reports(block_aiplugin_nav $block): array {
        global $USER;
        $json = get_user_preferences('block_aiplugin_nav_custom_reports', '[]', $USER->id);
        $reports = json_decode($json, true);
        if (!is_array($reports)) {
            return [];
        }
        $out = [];
        foreach ($reports as $i => $report) {
            $out[] = [
                'id'   => $report['id'] ?? $i,
                'name' => $report['name'] ?? '',
                'url'  => $report['url'] ?? '',
                'icon' => $report['icon'] ?? 'chart',
            ];
        }
        return $out;
    }

    /**
     * Build the viewer's own saved custom links.
     *
     * @param block_aiplugin_nav $block The block instance.
     * @return array The custom link rows.
     */
    private static function build_custom_links(block_aiplugin_nav $block): array {
        global $USER;
        $linksjson = get_user_preferences('block_aiplugin_nav_custom_links', '[]', $USER->id);
        $links = json_decode($linksjson, true);
        if (!is_array($links)) {
            return [];
        }
        $out = [];
        foreach ($links as $i => $link) {
            $out[] = [
                'id'   => $link['id'] ?? $i,
                'name' => $link['name'] ?? '',
                'url'  => $link['url'] ?? '',
                'icon' => $link['icon'] ?? 'link',
            ];
        }
        return $out;
    }

    // The "products" array — LMS Labs' other products, ported from PRODUCTS in the mockup
    // (fam cards). Names/urls/kinds/descriptions/prices/colours are hardcoded content
    // (identical treatment to plugin names/descriptions in the existing registries — see
    // get_complete_plugin_registry(), which is likewise not routed through get_string()).

    /**
     * The starting state of hover help for a user who has not used the switch.
     *
     * @return string "1" when help tips start on, "0" when they start off.
     */
    private static function help_default(): string {
        return get_config('block_aiplugin_nav', 'helptips_default') ? '1' : '0';
    }


    /**
     * The "Video tutorials" header tile, with the YouTube channel's statistics.
     *
     * @return array
     */
    private static function build_tutorials(): array {
        $stats = \block_aiplugin_nav\local\live_feed::youtube();
        $a = (object) [
            'videos'      => self::compact_number($stats['videos']),
            'subscribers' => self::compact_number($stats['subscribers']),
            'views'       => self::compact_number($stats['views']),
        ];
        $exact = (object) [
            'videos'      => format_float($stats['videos'], 0, true),
            'subscribers' => format_float($stats['subscribers'], 0, true),
            'views'       => format_float($stats['views'], 0, true),
        ];
        return [
            'url'         => 'https://www.youtube.com/@LMSHostingServices/playlists',
            'videos'      => get_string('tutorials_videos', 'block_aiplugin_nav', $a->videos),
            'subscribers' => get_string('tutorials_subscribers', 'block_aiplugin_nav', $a->subscribers),
            'views'       => get_string('tutorials_views', 'block_aiplugin_nav', $a->views),
            'playlists'   => get_string('tutorials_playlists', 'block_aiplugin_nav'),
            'title'       => get_string('tutorials_title', 'block_aiplugin_nav', $exact),
        ];
    }

    /**
     * A short count for a small tile: 950, 4.1K, 891K, 1.2M.
     *
     * @param int $n
     * @return string
     */
    public static function compact_number(int $n): string {
        if ($n < 1000) {
            return (string) $n;
        }
        foreach ([1000000000 => 'B', 1000000 => 'M', 1000 => 'K'] as $size => $suffix) {
            if ($n >= $size) {
                $value = $n / $size;
                $decimals = $value < 10 ? 1 : 0;
                $text = format_float($value, $decimals, true);
                // 999.6K reads better as 1M.
                if ($suffix === 'K' && round($value, $decimals) >= 1000) {
                    return '1M';
                }
                if ($suffix === 'M' && round($value, $decimals) >= 1000) {
                    return '1B';
                }
                return preg_replace('/[.,]0$/', '', $text) . $suffix;
            }
        }
        return (string) $n;
    }
    /**
     * Build the LMS Labs product links shown on the home view.
     *
     * @return array The product rows.
     */
    private static function build_products(): array {
        return [
            [
                'name'   => 'Trainly',
                'url'    => 'https://trainlycrm.com',
                'kind'   => 'CRM',
                'desc'   => 'Connects CRM, course sales, delivery, finance, support and reporting around Moodle™.',
                'price'  => '$100 USD/month',
                'colour' => '#7F22FE',
                'logo'   => '<svg viewBox="0 0 180 180" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">'
                    . '<defs><linearGradient id="lg-trainly" x1="24" y1="18" x2="154" y2="166" gradientUnits="userSpaceOnUse">'
                    . '<stop stop-color="#2563EB"/><stop offset="1" stop-color="#1D4ED8"/></linearGradient></defs>'
                    . '<rect width="180" height="180" rx="42" fill="#0F172A"/>'
                    . '<rect x="12" y="12" width="156" height="156" rx="34" fill="url(#lg-trainly)"/>'
                    . '<path d="M42 48C42 43.582 45.582 40 50 40H130C134.418 40 138 43.582 138 48V58C138 62.418 134.418 66 130 ' .
                        '66H108V132'
                    . 'C108 136.418 104.418 140 100 140H80C75.582 140 72 136.418 72 132V66H50C45.582 66 42 62.418 42 58V48Z" fill' .
                        '="white"/>'
                    . '<path d="M121 121.5C121 116.253 125.253 112 130.5 112H138V132C138 136.418 134.418 140 130 140H121V121.5Z" ' .
                        'fill="#F97316"/>'
                    . '</svg>',
            ],
            [
                'name'   => 'VoxRefine',
                'url'    => 'https://voxrefine.app/',
                'kind'   => 'Audio',
                'desc'   => 'Reduces breaths in voiceovers using a sample of your own breathing, '
                    . 'without changing recording timing.',
                'price'  => '$10 USD per full WAV · Free 30-second preview',
                'colour' => '#E5583A',
                'logo'   => '<svg viewBox="0 0 64 64" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">'
                    . '<rect width="64" height="64" rx="12" fill="#1f2747"/>'
                    . '<g stroke-linecap="round" stroke-width="5">'
                    . '<path d="M14 26v12M22 20v24M30 14v36" stroke="#f6f1e7"/>'
                    . '<path d="M38 29v6" stroke="#e5583a"/>'
                    . '<path d="M46 20v24M54 26v12" stroke="#f6f1e7"/></g></svg>',
            ],
            [
                'name'   => 'SmartForm AI',
                'url'    => 'https://smartformai.app',
                'kind'   => 'Forms',
                'desc'   => 'Builds surveys, assessments and application forms from a plain-language prompt.',
                'price'  => '$30 AUD/month · 7-day trial',
                'colour' => '#3B82F6',
                'logo'   => '<svg viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">'
                    . '<defs><linearGradient id="lg-sfai" x1="0" y1="0" x2="32" y2="32" gradientUnits="userSpaceOnUse">'
                    . '<stop offset="0%" stop-color="#6366F1"/><stop offset="100%" stop-color="#8B5CF6"/></linearGradient></defs>'
                    . '<circle cx="16" cy="16" r="16" fill="url(#lg-sfai)"/>'
                    . '<rect x="8" y="9" width="16" height="14" rx="2" fill="white" fill-opacity="0.9"/>'
                    . '<rect x="10" y="12" width="8" height="1.5" rx="0.75" fill="#6366F1"/>'
                    . '<rect x="10" y="15" width="6" height="1.5" rx="0.75" fill="#6366F1"/>'
                    . '<rect x="10" y="18" width="10" height="1.5" rx="0.75" fill="#6366F1"/>'
                    . '<g transform="translate(20, 6)"><rect x="0" y="2" width="6" height="6" rx="2" fill="#F59E0B"/>'
                    . '<circle cx="1.5" cy="4" r="0.5" fill="white"/><circle cx="4.5" cy="4" r="0.5" fill="white"/>'
                    . '<rect x="2" y="5.5" width="2" height="0.5" rx="0.25" fill="white"/>'
                    . '<rect x="1" y="0" width="1" height="2" rx="0.5" fill="#F59E0B"/>'
                    . '<rect x="4" y="0" width="1" height="2" rx="0.5" fill="#F59E0B"/></g></svg>',
            ],
            [
                'name'   => 'LLND Check',
                'url'    => 'https://llndcheck.app',
                'kind'   => 'Assessment',
                'desc'   => "Australia's only behavioural LLND assessment measuring all ACSF and ADCF subcriteria, "
                    . 'with next-level strategies. ASQA Standards 2025 compliant.',
                'price'  => '$30 AUD/month · 7-day free trial',
                'colour' => '#3B82F6',
                // The approved mockup uses a base64-embedded raster logo for this card
                // (not an SVG like the other two products). A raster data: URI of that
                // size does not belong duplicated into PHP source, so a simple placeholder
                // SVG mark is used here instead — see payload_notes.md ("LLND Check logo").
                'logo'   => '<svg viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">'
                    . '<rect width="32" height="32" rx="8" fill="#3B82F6"/>'
                    . '<path d="M9 17l5 5 9-11" stroke="white" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>'
                    . '</svg>',
            ],
            [
                'name'   => 'Training Video Studio',
                'url'    => 'https://training-video-studio.com',
                'kind'   => 'Video',
                'desc'   => 'Turns a unit of competency, policy or procedure into a finished, narrated training video. '
                    . 'No filming, editing or voice talent.',
                'price'  => '$5 USD per finished minute · Drafts free',
                'colour' => '#E11D48',
                // Generic film-and-play mark.
                'logo'   => '<svg viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">'
                    . '<rect width="32" height="32" rx="8" fill="#E11D48"/>'
                    . '<rect x="7" y="9" width="18" height="14" rx="3" stroke="white" stroke-width="2"/>'
                    . '<path d="M14 13l5 3-5 3v-6z" fill="white"/>'
                    . '</svg>',
            ],
            [
                'name'   => 'Text 2 Scorm',
                'url'    => 'https://text2scorm.com',
                'kind'   => 'SCORM',
                'desc'   => 'Paste any text and get a narrated, interactive SCORM lesson with pictures and check questions, '
                    . 'ready for Moodle™.',
                'price'  => 'Try it free · All 8 formats',
                'colour' => '#4338CA',
                // Generic text-to-lesson mark.
                'logo'   => '<svg viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">'
                    . '<rect width="32" height="32" rx="8" fill="#4338CA"/>'
                    . '<path d="M8 10h9M8 14h7M8 18h9" stroke="white" stroke-width="2" stroke-linecap="round"/>'
                    . '<path d="M19 17l6 4-6 4v-8z" fill="#FBBF24"/>'
                    . '</svg>',
            ],
            [
                'name'   => 'Silica Training',
                'url'    => 'https://silicatraining.app',
                'kind'   => 'WHS',
                'desc'   => 'Silica safety learning for workers and supervisors, with every slide, attempt and practical '
                    . 'in one record for your RTO.',
                'price'  => '$50 + GST per learner, per unit',
                'colour' => '#D97706',
                // Generic hard-hat mark.
                'logo'   => '<svg viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">'
                    . '<rect width="32" height="32" rx="8" fill="#D97706"/>'
                    . '<path d="M8 20a8 8 0 0 1 16 0" fill="white"/>'
                    . '<rect x="6.5" y="20" width="19" height="3" rx="1.5" fill="white"/>'
                    . '<path d="M16 12v-2" stroke="#D97706" stroke-width="2" stroke-linecap="round"/>'
                    . '</svg>',
            ],
            [
                'name'   => 'Virtual Meeting',
                'url'    => 'https://virtual-meeting.app',
                'kind'   => 'Meetings',
                'desc'   => 'Browser video meetings with live translated captions, boards, polls, Q&A and AI summaries. '
                    . 'Nothing to install.',
                'price'  => '$0.05 USD per attendee-hour · 6 free hours',
                'colour' => '#4F46E5',
                // Generic video-call mark.
                'logo'   => '<svg viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">'
                    . '<rect width="32" height="32" rx="8" fill="#4F46E5"/>'
                    . '<rect x="6" y="11" width="14" height="10" rx="2.5" fill="white"/>'
                    . '<path d="M21 14.5l5-3v9l-5-3v-3z" fill="white"/>'
                    . '</svg>',
            ],
            [
                'name'   => 'Membership Portal',
                'url'    => 'https://www.lmshostingservices.com/membership-portal',
                'kind'   => 'Members',
                'desc'   => 'A branded member hub for associations and professional bodies: profiles, CPD tracking, '
                    . 'events, learning, community, mentoring and a job board in one place.',
                'price'  => '$100 USD/month · 7-day free trial',
                'colour' => '#0D9488',
                // Generic member-group mark.
                'logo'   => '<svg viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">'
                    . '<rect width="32" height="32" rx="8" fill="#0D9488"/>'
                    . '<circle cx="16" cy="12" r="3.6" fill="white"/>'
                    . '<path d="M9.5 23.5c0-3.6 2.9-6.1 6.5-6.1s6.5 2.5 6.5 6.1" stroke="white" stroke-width="2.2" '
                    . 'stroke-linecap="round"/>'
                    . '<circle cx="8.6" cy="14.2" r="2.2" fill="white" fill-opacity="0.75"/>'
                    . '<circle cx="23.4" cy="14.2" r="2.2" fill="white" fill-opacity="0.75"/>'
                    . '</svg>',
            ],
        ];
    }

    // The "help" array — the hover help cards, ported from HELP/TIPS in the mockup. Each card's
    // body/title/paragraphs/bullets/tip is user-facing UI copy, so every string is routed
    // through get_string(). See payload_notes.md for the full TODO_LANG key list with their
    // English fallback text (too long to repeat as inline comments here).

    /**
     * Build the hover help card copy.
     *
     * @return array The help cards, keyed by the data-help attribute value.
     */
    private static function build_help(): array {
        // Key => [paragraph count, bullet count].
        $cards = [
            'block'      => [2, 3],
            'credits'    => [2, 4],
            'search'     => [1, 2],
            'finder'     => [2, 3],
            'tutorials'  => [1, 2],
            'plugins'    => [2, 3],
            'settings'   => [1, 2],
            'manage'     => [1, 2],
            'reports'    => [1, 2],
            'support'    => [1, 2],
            'updates'    => [1, 2],
            'health'     => [1, 2],
            'core'       => [1, 2],
            'family'     => [1, 2],
            'savelayout' => [1, 2],
        ];

        $help = [];
        foreach ($cards as $key => [$pcount, $lcount]) {
            $p = [];
            for ($i = 1; $i <= $pcount; $i++) {
                $p[] = get_string("ainav2_help_{$key}_p{$i}", 'block_aiplugin_nav');
            }
            $l = [];
            for ($i = 1; $i <= $lcount; $i++) {
                $l[] = get_string("ainav2_help_{$key}_l{$i}", 'block_aiplugin_nav');
            }
            $help[$key] = [
                'b'   => get_string("ainav2_help_{$key}_b", 'block_aiplugin_nav'),
                't'   => get_string("ainav2_help_{$key}_t", 'block_aiplugin_nav'),
                'p'   => $p,
                'l'   => $l,
                'tip' => get_string("ainav2_help_{$key}_tip", 'block_aiplugin_nav'),
            ];
        }
        return $help;
    }

    // Ported private helpers from block_aiplugin_nav.php (minimum logic only — see class
    // docblock for why these are duplicated rather than reflected into).
}
