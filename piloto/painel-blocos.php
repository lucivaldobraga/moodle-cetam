<?php
defined('MOODLE_INTERNAL') || die();

/** Repair only the shared CETAM shortcuts and banners, without resetting personal dashboards. */
function cetam_repair_dashboard_blocks(): void {
    global $DB;
    $system = context_system::instance();
    foreach ($DB->get_records_select('block_instances', 'pagetypepattern LIKE ?', ['my%']) as $instance) {
        if ($instance->blockname !== 'html') {
            continue;
        }
        $config = $instance->configdata
            ? unserialize(base64_decode($instance->configdata), ['allowed_classes' => [stdClass::class]]) : null;
        if (is_string($config->text ?? null) && str_contains($config->text, 'cetam-dashboard-links')) {
            $instance->blockname = 'cetamquicklinks';
            $instance->configdata = '';
            $DB->update_record('block_instances', $instance);
        }
    }
    foreach (['cetambanners' => -20, 'cetamquicklinks' => -15] as $name => $weight) {
        $shared = $DB->get_records('block_instances', [
            'blockname' => $name, 'parentcontextid' => $system->id, 'pagetypepattern' => 'my-index',
        ], 'id');
        if (!$shared) {
            $page = new moodle_page();
            $page->set_context($system);
            $page->set_url('/my/index.php');
            $page->set_pagelayout('mydashboard');
            $page->set_pagetype('my-index');
            $page->blocks->add_region('content');
            $block = $page->blocks->add_block($name, 'content', $weight, true, 'my-index');
            $shared = [$block->instance];
        }
        foreach ($shared as $instance) {
            // An inherited block must match every personal dashboard subpage.
            $instance->subpagepattern = null;
            $instance->showinsubcontexts = 1;
            $instance->defaultregion = 'content';
            $instance->defaultweight = $weight;
            $DB->update_record('block_instances', $instance);
        }
        foreach ($DB->get_records_select('block_instances', 'blockname = ? AND pagetypepattern LIKE ?', [$name, 'my%']) as $instance) {
            foreach ($DB->get_records('block_positions', ['blockinstanceid' => $instance->id]) as $position) {
                // Earlier moves saved unavailable side-pre regions for some users.
                $position->visible = 1;
                $position->region = 'content';
                $position->weight = $weight;
                $DB->update_record('block_positions', $position);
            }
        }
    }
}
