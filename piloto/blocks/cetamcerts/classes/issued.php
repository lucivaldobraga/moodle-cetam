<?php
namespace block_cetamcerts;

defined('MOODLE_INTERNAL') || die();

final class issued {
    /** Find issued PDFs belonging to the signed-in student. */
    public static function for_user(int $userid, int $limit = 0, int $issueid = 0): array {
        global $DB;
        $params = ['userid' => $userid, 'component' => 'mod_simplecertificate', 'filearea' => 'issues'];
        $filter = '';
        if ($issueid) {
            $filter = 'AND i.id = :issueid';
            $params['issueid'] = $issueid;
        }
        return $DB->get_records_sql(
            "SELECT i.id, i.coursename, i.certificatename, i.timecreated, f.id AS fileid
               FROM {simplecertificate_issues} i
               JOIN {files} f ON f.pathnamehash = i.pathnamehash AND f.itemid = i.id AND f.userid = i.userid
              WHERE i.userid = :userid AND COALESCE(i.timedeleted, 0) = 0
                AND f.component = :component AND f.filearea = :filearea AND f.filename <> '.'
                $filter
           ORDER BY i.timecreated DESC, i.id DESC",
            $params,
            0,
            $limit
        );
    }

    public static function download_url(int $id): \moodle_url {
        return new \moodle_url('/local/cetam-certificados.php', ['emissao' => $id, 'sesskey' => sesskey()]);
    }
}
