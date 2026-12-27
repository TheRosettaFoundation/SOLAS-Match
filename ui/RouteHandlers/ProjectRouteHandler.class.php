<?php

namespace SolasMatch\UI\RouteHandlers;

use \SolasMatch\UI\DAO as DAO;
use \SolasMatch\UI\Lib as Lib;
use \SolasMatch\Common as Common;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use \SolasMatch\API\Lib as LibAPI;

require_once __DIR__."/../../Common/Enums/TaskTypeEnum.class.php";
require_once __DIR__."/../../Common/Enums/TaskStatusEnum.class.php";
require_once __DIR__."/../../Common/lib/SolasMatchException.php";
require_once __DIR__ . '/../../api/lib/PDOWrapper.class.php';
require_once __DIR__ . '/../../Common/lib/Katong.class.php';

class ProjectRouteHandler
{
    public function init()
    {
        global $app;

        $app->map(['GET', 'POST'],
            '/project/{project_id}/view[/]',
            '\SolasMatch\UI\RouteHandlers\ProjectRouteHandler:projectView')
            ->add('\SolasMatch\UI\Lib\Middleware:authUserIsLoggedIn')
            ->setName('project-view');

        $app->map(['GET', 'POST'],
            '/project/{project_id}/t_project_view[/]',
            '\SolasMatch\UI\RouteHandlers\ProjectRouteHandler:t_project_view')
            ->setName('t_project_view');

        $app->map(['GET', 'POST'],
            '/{project_id}/change_owner[/]',
            '\SolasMatch\UI\RouteHandlers\ProjectRouteHandler:change_owner')
            ->add('\SolasMatch\UI\Lib\Middleware:authIsSiteAdmin_any')
            ->setName('change_owner');

        $app->map(['GET', 'POST'],
            '/project/{project_id}/alter[/]',
            '\SolasMatch\UI\RouteHandlers\ProjectRouteHandler:projectAlter')
            ->add('\SolasMatch\UI\Lib\Middleware:authUserForOrgProject')
            ->setName('project-alter');

        $app->map(['GET', 'POST'],
            '/project/{project_id}/t_alter[/]',
            '\SolasMatch\UI\RouteHandlers\ProjectRouteHandler:t_project_alter')
            ->setName('t_project_alter');

        $app->map(['GET', 'POST'],
            '/project/{org_id}/create[/]',
            '\SolasMatch\UI\RouteHandlers\ProjectRouteHandler:projectCreate')
            ->add('\SolasMatch\UI\Lib\Middleware:authUserForOrg')
            ->setName('project-create');

        $app->map(['GET', 'POST'],
            '/project/{org_id}/t_project_create[/]',
            '\SolasMatch\UI\RouteHandlers\ProjectRouteHandler:t_project_create')
            ->setName('t_project_create');

        $app->map(['GET', 'POST'],
            '/project/{org_id}/create_empty[/]',
            '\SolasMatch\UI\RouteHandlers\ProjectRouteHandler:project_create_empty')
            ->add('\SolasMatch\UI\Lib\Middleware:authUserForOrg')
            ->setName('project-create-empty');

        $app->map(['GET', 'POST'],
            '/project/{project_id}/add_shell_tasks[/]',
            '\SolasMatch\UI\RouteHandlers\ProjectRouteHandler:project_add_shell_tasks')
            ->add('\SolasMatch\UI\Lib\Middleware:authUserForOrgProject')
            ->setName('project-add-shell-tasks');

        $app->get(
            '/project/id/{project_id}/created[/]',
            '\SolasMatch\UI\RouteHandlers\ProjectRouteHandler:projectCreated')
            ->add('\SolasMatch\UI\Lib\Middleware:authUserForOrgProject')
            ->setName('project-created');

        $app->get(
            '/project/id/{project_id}/mark-archived/{sesskey}[/]',
            '\SolasMatch\UI\RouteHandlers\ProjectRouteHandler:archiveProject')
            ->add('\SolasMatch\UI\Lib\Middleware:authUserForOrgProject')
            ->setName('archive-project');

        $app->get(
            '/project/{project_id}/file[/]',
            '\SolasMatch\UI\RouteHandlers\ProjectRouteHandler:downloadProjectFile')
            ->add('\SolasMatch\UI\Lib\Middleware:authUserIsLoggedIn')
            ->setName('download-project-file');

        $app->get(
            '/project/{project_id}/image[/]',
            '\SolasMatch\UI\RouteHandlers\ProjectRouteHandler:downloadProjectImageFile')
            ->add('\SolasMatch\UI\Lib\Middleware:authUserForProjectImage')
            ->setName('download-project-image');

        $app->get(
            '/project_cron_1_minute',
            '\SolasMatch\UI\RouteHandlers\ProjectRouteHandler:project_cron_1_minute')
            ->setName('project_cron_1_minute');

        $app->get(
            '/task_cron_1_minute',
            '\SolasMatch\UI\RouteHandlers\ProjectRouteHandler:task_cron_1_minute')
            ->setName('task_cron_1_minute');

        $app->get(
            '/cron_every_hour',
            '\SolasMatch\UI\RouteHandlers\ProjectRouteHandler:cron_every_hour')
            ->setName('cron_every_hour');

        $app->get(
            '/project/{project_id}/getwordcount[/]',
            '\SolasMatch\UI\RouteHandlers\ProjectRouteHandler:project_get_wordcount')
            ->setName('project_get_wordcount');

        $app->map(['GET', 'POST'],
            '/memsource_hook',
            '\SolasMatch\UI\RouteHandlers\ProjectRouteHandler:memsourceHook')
            ->setName('memsource_hook');

        $app->post(
            '/katong_hook',
            '\SolasMatch\UI\RouteHandlers\ProjectRouteHandler:katongHook')
            ->setName('katong_hook');

        $app->get(
            '/katong_register_webhook',
            '\SolasMatch\UI\RouteHandlers\ProjectRouteHandler:katong_register_webhook')
            ->add('\SolasMatch\UI\Lib\Middleware:authIsSiteAdmin')
            ->setName('katong_register_webhook');
    }

    public function memsourceHook(Request $request)
    {
        global $app;
        if ($request->getHeaderLine('X-Memsource-Token') !== Common\Lib\Settings::get('memsource.X-Memsource-Token')) {
            error_log('X-Memsource-Token does not match!');
            die;
        }
        $body = (string)$request->getBody();
        $hook = json_decode($body, true);
        if (empty($hook)) {
            error_log("Hook not decoded: $body");
        }
        error_log($hook['event'] . ' ' . print_r(json_decode($body, true), true));

        switch ($hook['event']) {
            case 'PROJECT_CREATED':
                $this->create_project($hook);
                break;
            case 'PROJECT_DUE_DATE_CHANGED':
                $this->update_project_due_date($hook);
                break;
            case 'PROJECT_METADATA_UPDATED':
                $this->update_project_client($hook);
                break;
            case 'JOB_CREATED':
                $this->create_task($hook);
                break;
            case 'JOB_STATUS_CHANGED':
                $this->update_task_status($hook);
                break;
            case 'JOB_ASSIGNED':
                $this->job_assigned($hook);
                break;
            case 'JOB_DUE_DATE_CHANGED':
                $this->update_task_due_date($hook);
                break;
            case 'ANALYSIS_CREATED':
                $this->save_analysis($hook);
                break;
        }
        die;
    }

    // =====================================================================================
    // Katong TMS integration
    // A Katong job is one source file and all target languages of a TWB project.
    // Its tasks become TWB tasks through create_task() (the same code the Phrase JOB_CREATED hook uses),
    // with the fixed workflow levels 1 Translation (mt), 2 Revision (review), 3 SME Review (sme_review).
    // =====================================================================================

    private $katong_created_tasks = []; // Katong task uid => TWB task_id, filled by create_task()
    private $katong_source = [];        // Katong job uid (or project_id) => source file bytes
    private $katong_owner_id = 0;       // TWB user who created the project (owner of the copied source file)
    public  $katong_upload_error = '';  // Why create_katong_project() failed, for the user (e.g. a file type in a ZIP)

    private function katong_file_owner()
    {
        if ($this->katong_owner_id) return $this->katong_owner_id;
        $default_user_id = Common\Lib\Katong::default_user_id();
        return $default_user_id ? $default_user_id : 62927; // translators@translatorswithoutborders.org
    }

    /**
     * Source file of a Katong job. Each job's file is stored at its source_path (files of a ZIP are stored separately);
     * a job without one (a project from before several files per project) falls back to the project file.
     */
    private function katong_source_file($project_id, $job_uid = '')
    {
        $key = $job_uid ? $job_uid : $project_id;
        if (isset($this->katong_source[$key])) return $this->katong_source[$key];

        $bytes = '';
        $projectDao = new DAO\ProjectDao();
        $upload_path = Common\Lib\Settings::get('files.upload_path');
        $katong_project = $job_uid ? $projectDao->get_katong_job($job_uid) : $projectDao->get_katong_project($project_id);
        if (!empty($katong_project['source_path']) && is_file($upload_path . $katong_project['source_path'])) {
            $bytes = file_get_contents($upload_path . $katong_project['source_path']);
        } else {
            $candidates = [];
            if (!empty($katong_project['original_filename'])) $candidates[] = $upload_path . "proj-$project_id/" . $katong_project['original_filename'];
            foreach (glob($upload_path . "proj-$project_id/*") as $candidate) {
                if (is_file($candidate)) $candidates[] = $candidate;
            }
            foreach ($candidates as $candidate) {
                if (!is_file($candidate) || filesize($candidate) > 1000) continue; // Only small pointer files
                $pointer = trim(file_get_contents($candidate)); // Contains e.g. "files/proj-123/leaflet.docx"
                if (strpos($pointer, 'files/') === 0 && is_file($upload_path . $pointer)) {
                    $bytes = file_get_contents($upload_path . $pointer);
                    break;
                }
            }
        }
        $this->katong_source[$key] = $bytes;
        return $bytes;
    }

    /**
     * The files to send to Katong from an upload: the file itself, or each file of a ZIP.
     * Returns [[name, bytes], ...] or an error message (string).
     * ZIP rules: every file must be an allowed type; folders, __MACOSX and hidden files are skipped;
     * names are the path inside the ZIP with "/" replaced by "_"; at most 50 files of at most 20 MB each; no ZIP inside the ZIP.
     */
    public static function katong_files_from_upload($file_name, $bytes, $allowed = ['docx', 'xlsx', 'pptx', 'odt', 'txt', 'csv'])
    {
        $max_files = 50;
        $max_size  = 20*1024*1024;
        $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        if ($ext !== 'zip') return [[$file_name, $bytes]];

        if (!class_exists('\ZipArchive')) return 'ZIP files cannot be read on this server.';
        $tmp = tempnam(sys_get_temp_dir(), 'katongzip');
        file_put_contents($tmp, $bytes);
        $zip = new \ZipArchive();
        if ($zip->open($tmp) !== true) {
            unlink($tmp);
            return 'The ZIP file could not be opened.';
        }
        $files = [];
        $names = [];
        $error = '';
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            if ($stat === false) continue;
            $path = str_replace('\\', '/', $stat['name']);
            if (substr($path, -1) === '/') continue; // Folder
            $parts = explode('/', $path);
            $skip = false;
            foreach ($parts as $part) {
                if ($part === '__MACOSX' || $part === '' || $part[0] === '.') $skip = true; // macOS resource forks and hidden files
            }
            if ($skip) continue;
            $name = implode('_', $parts);
            $file_ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if ($file_ext === 'zip') { $error = "The ZIP file contains another ZIP file ($name), which is not allowed."; break; }
            if (!in_array($file_ext, $allowed)) { $error = "The ZIP file contains $name, but only " . strtoupper(implode(', ', $allowed)) . ' files are allowed.'; break; }
            if (count($files) >= $max_files) { $error = "The ZIP file contains more than $max_files files."; break; }
            if ($stat['size'] > $max_size) { $error = "$name in the ZIP file is larger than 20 MB."; break; }
            if ($stat['size'] == 0) { $error = "$name in the ZIP file is empty."; break; }
            if (isset($names[strtolower($name)])) { $error = "The ZIP file contains $name twice."; break; }
            $content = $zip->getFromIndex($i);
            if ($content === false || strlen($content) > $max_size) { $error = "$name in the ZIP file could not be read."; break; }
            $names[strtolower($name)] = 1;
            $files[] = [$name, $content];
        }
        $zip->close();
        unlink($tmp);
        if ($error) return $error;
        if (empty($files)) return 'The ZIP file does not contain any files to translate.';
        return $files;
    }

    /**
     * Create the Katong job for a TWB project (replaces UserDao::create_memsource_project() for orgs flagged for Katong).
     * Returns the MemsourceProjects row, or 0 on failure.
     */
    public function create_katong_project($post, $project, $file_name, $file, $user_id)
    {
        $projectDao = new DAO\ProjectDao();
        $project_id = $project->getId();

        if (!Common\Lib\Katong::configured()) {
            error_log('Katong is not configured ([katong] api_url and api_key in conf.ini)');
            return 0;
        }

        [$kp_language, $kp_country] = $projectDao->convert_selection_to_language_country($post['sourceLanguageSelect']);
        $sourceLang = $projectDao->convert_language_country_to_memsource($kp_language, $kp_country, 1);
        if (!$sourceLang) return 0;
        [$kp_language, $kp_country] = $projectDao->convert_memsource_to_language_country($sourceLang);
        $kp_source_language = "{$kp_language}-{$kp_country}";

        // Each target language has its own workflow: Translation (always, by MT), plus optional Revision, plus optional SME Review
        $target_langs = [];
        $review_langs = [];
        $sme_langs = [];
        $lang_map = []; // Katong code => memsource code
        $kp_target_languages = [];
        $targetCount = 0;
        while (!empty($post["target_language_$targetCount"])) {
            [$kp_language, $kp_country] = $projectDao->convert_selection_to_language_country($post["target_language_$targetCount"]);
            $lang = $projectDao->convert_language_country_to_memsource($kp_language, $kp_country, 1);
            if (!$lang) return 0;
            $katong_lang = $lang;
            if (isset($lang_map[$katong_lang])) {
                error_log("Katong: two target languages map to the same Katong language ($katong_lang) for project $project_id");
                return 0;
            }
            $lang_map[$katong_lang] = $lang;
            $target_langs[] = $katong_lang;
            // katong_workflow_N from the create form: 1 Translation only, 2 Translation and Revision, 3 Translation, Revision and SME Review
            if (isset($post["katong_workflow_$targetCount"])) $workflow = (int)$post["katong_workflow_$targetCount"];
            elseif (!empty($post["sme_$targetCount"]))        $workflow = 3;
            elseif (isset($post["proofreading_$targetCount"])) $workflow = empty($post["proofreading_$targetCount"]) ? 1 : 2;
            else                                               $workflow = 2; // Same default as Phrase (Translation and Revision)
            if ($workflow >= 2) $review_langs[] = $katong_lang; // SME Review always follows Revision
            if ($workflow >= 3) $sme_langs[] = $katong_lang;

            [$kp_language, $kp_country] = $projectDao->convert_memsource_to_language_country($lang);
            $kp_target_languages[] = "{$kp_language}-{$kp_country}";
            $targetCount++;
        }
        if (empty($target_langs)) return 0;

        // One Katong job per file: the uploaded file, or each file of a ZIP (all in the same Katong project)
        $files = self::katong_files_from_upload($file_name, $file);
        if (is_string($files)) {
            error_log("Katong project $project_id: $files");
            $this->katong_upload_error = $files;
            return 0;
        }
        $is_zip = strtolower(pathinfo($file_name, PATHINFO_EXTENSION)) === 'zip';
        $project_ref = Common\Lib\Katong::cfg('external_ref_prefix', 'twb-project-') . $project_id;
        $upload_path = Common\Lib\Settings::get('files.upload_path');

        $jobs = []; // file_index => [job, external_ref, name, source_path, bytes]
        foreach ($files as $file_index => [$name, $bytes]) {
            // Keep each job's own source file (for the TWB tasks' source file and later syncs)
            $source_path = "files/proj-$project_id/katong/$file_index/" . str_replace('/', '_', $name);
            if (!is_dir(dirname($upload_path . $source_path))) mkdir(dirname($upload_path . $source_path), 0755, true);
            file_put_contents($upload_path . $source_path, $bytes);

            $file_out = Common\Lib\Katong::upload_file($name, $bytes);
            $job = empty($file_out['id']) ? 0 : Common\Lib\Katong::create_job([
                'external_ref' => $is_zip ? "$project_ref-" . ($file_index + 1) : $project_ref,
                'partner_id'   => (string)$project->getOrganisationId(),
                'source_lang'  => $sourceLang,
                'target_langs' => $target_langs,
                'content_type' => Common\Lib\Katong::cfg('content_type', 'general'),
                'title'        => mb_substr($is_zip ? $post['project_title'] . " - $name" : $post['project_title'], 0, 500),
                'due_at'       => Common\Lib\Katong::iso_date($project->getDeadline()),
                'source'       => ['file_id' => $file_out['id']],
                'review_langs' => $review_langs,
                'sme_langs'    => $sme_langs,
                'brief'        => mb_substr($post['project_description'], 0, 20000),
                'sme_mode'     => 'edit',
                'project'      => [ // The TWB project the jobs belong to (one job per file)
                    'external_ref' => $project_ref,
                    'name'         => mb_substr($post['project_title'], 0, 500),
                    'url'          => Common\Lib\Settings::get('site.location') . "project/$project_id/view/",
                ],
            ]);
            if (empty($job['id'])) {
                error_log("Katong job create failed for project $project_id, file $name");
                foreach ($jobs as $made) Common\Lib\Katong::cancel_job($made[0]['id'], 'TWB project creation failed');
                $this->katong_upload_error = "Katong could not create a job for $name.";
                return 0;
            }
            $jobs[$file_index] = [$job, $is_zip ? "$project_ref-" . ($file_index + 1) : $project_ref, $name, $source_path, $bytes];
        }

        $projectDao->record_memsource_project_languages($project_id, $kp_source_language, implode(',', $kp_target_languages));
        // created_by_uid and owner_uid hold the TWB user_id (as for other non Phrase projects), so TaskDao::get_creator() works
        // memsource_project_uid holds the first job's id (a project level reference; the jobs are in katong_projects)
        $projectDao->set_memsource_project($project_id, $project_id, $jobs[0][0]['id'], (string)$user_id, (string)$user_id, Common\Lib\Katong::WORKFLOW_LEVELS);
        $projectDao->set_project_tms($project_id, Common\Lib\Katong::TMS_KATONG);
        $projectDao->update_project_owner_id($project_id, $user_id, 1);
        $projectDao->set_memsource_self_service_project($project_id, 0); // Same as Phrase projects created in TWB (published, deadlines per step), but no Phrase split
        $this->katong_owner_id = $user_id;

        foreach ($jobs as $file_index => [$job, $external_ref, $name, $source_path, $bytes]) {
            $projectDao->set_katong_project($project_id, $job['id'], $external_ref, $lang_map, $name, empty($job['deliverable_format']) ? '' : $job['deliverable_format'], empty($job['status']) ? '' : $job['status'], $file_index, $source_path);
            $this->katong_source[$job['id']] = $bytes;
        }
        foreach ($jobs as $file_index => [$job]) $this->katong_sync_job_tasks($project_id, $job['id'], $job);

        return $projectDao->get_memsource_project($project_id);
    }

    /**
     * Create TWB tasks for a Katong job's tasks not yet known, then bring statuses up to date.
     * A project has one job per file; with no $job_uid every job of the project is synced (e.g. the Sync button).
     */
    public function katong_sync_job_tasks($project_id, $job_uid = null, $job = null)
    {
error_log("katong_sync_job_tasks($project_id, $job_uid...)");
        $projectDao = new DAO\ProjectDao();
        $taskDao    = new DAO\TaskDao();
        if (empty($job_uid)) {
            $count = 0;
            foreach ($projectDao->get_katong_jobs($project_id) as $katong_job) $count += $this->katong_sync_job_tasks($project_id, $katong_job['job_uid']);
            return $count;
        }
        $katong_project = $projectDao->get_katong_job($job_uid);
        if (empty($katong_project) || $katong_project['project_id'] != $project_id) {
            error_log("katong_sync_job_tasks($project_id, $job_uid): not a Katong job of this project");
            return 0;
        }
        if (empty($job)) $job = Common\Lib\Katong::get_job($katong_project['job_uid']);
        if (empty($job['tasks'])) {
            error_log("katong_sync_job_tasks($project_id): no tasks");
            return 0;
        }
        $project = $projectDao->getProject($project_id);
        $lang_map = $katong_project['lang_map'];
        // internalId top level: one per file x language (file_index 0 gives 1..n as for a single file)
        $lang_top = [];
        foreach (array_keys($lang_map) as $i => $lang) $lang_top[$lang] = $katong_project['file_index']*count($lang_map) + $i + 1;

        if (!empty($job['deliverable_format']) && $job['deliverable_format'] != $katong_project['deliverable_format']) {
            $projectDao->set_katong_project($project_id, $katong_project['job_uid'], $katong_project['external_ref'], $lang_map, $katong_project['original_filename'], $job['deliverable_format'], empty($job['status']) ? '' : $job['status'], $katong_project['file_index'], $katong_project['source_path']);
        }

        // Which languages have which steps (for deadlines)
        $levels_for_lang = [];
        foreach ($job['tasks'] as $katong_task) {
            $levels_for_lang[$katong_task['target_lang']][Common\Lib\Katong::level_for_kind($katong_task['kind'])] = 1;
        }

        // Which languages have a human Translation step (no usable MT: Katong turned the mt task into a translate task, same id)
        [$kind_by_uid, $human_lang] = $this->katong_task_kinds($job);

        // When the Translation step's hook arrives (MT completed, or MT not possible) its word bands are known. Then, per language:
        //  - a human Translation task is split if its translation WWC is over 2000
        //  - the round 1 Revision task is split if its review WWC (from the same Translation step metrics) is over 2000
        // Katong only splits unstarted tasks, so this is done before TWB creates (and makes claimable) the new tasks.
        // Until then the language's Revision and SME Review tasks are held back.
        $mt_metrics = []; // target_lang => Translation step task metrics
        $deferred = [];   // target_lang => 1 if the Translation step's word bands are not ready yet
        $split_translation = []; // Katong task id of a split Translation part 1 => TWB task_id
        $split_done = false;
        foreach (array_keys($levels_for_lang) as $lang) {
            $translate_task = null;
            $review_task = null;
            foreach ($job['tasks'] as $katong_task) {
                if ($katong_task['target_lang'] !== $lang) continue;
                $unstarted = $katong_task['status'] === 'queued'
                    && (empty($katong_task['assignee_id']) || $katong_task['assignee_id'] == Common\Lib\Katong::default_user_id())
                    && (empty($katong_task['part']) ? 1 : $katong_task['part']) == 1
                    && !(isset($katong_task['seg_begin']) && $katong_task['seg_begin'] !== null) // Not already split
                    && (empty($katong_task['round']) ? 1 : $katong_task['round']) == 1;          // Round 1 only
                if (!$unstarted) continue;
                if ($katong_task['kind'] === 'translate') $translate_task = $katong_task;
                if ($katong_task['kind'] === 'review' && !$projectDao->get_memsource_task_by_memsource_uid($katong_task['id'])) $review_task = $katong_task;
            }
            if (!$translate_task && !$review_task) continue;

            $metrics = $this->katong_translation_step_metrics($job, $lang, $mt_metrics);
            if ($metrics === null) {
                error_log("Katong project $project_id, $lang: Translation step not ready (MT not completed, or word bands empty), Revision/SME deferred");
                $deferred[$lang] = 1;
                continue;
            }
            $by_band = ($metrics === false || empty($metrics['words']['by_band'])) ? [] : $metrics['words']['by_band']; // false: MT failed/cancelled => no split

            if ($translate_task) {
                $wwc = Common\Lib\Katong::weighted_word_count($by_band, Common\Lib\Katong::TRANSLATION_WWC_WEIGHTS);
                $n = Common\Lib\Katong::split_parts($wwc);
                error_log("Katong project $project_id, $lang: human Translation WWC $wwc " . json_encode($by_band) . " => $n part(s)");
                if ($n > 1) {
                    if (Common\Lib\Katong::split_task($translate_task['id'], $n)) {
                        $split_done = true;
                        if ($memsource_task = $projectDao->get_memsource_task_by_memsource_uid($translate_task['id'])) $split_translation[$translate_task['id']] = $memsource_task['task_id'];
                    } else error_log("Katong split of Translation {$translate_task['id']} into $n parts failed, left as one task");
                }
            }
            if ($review_task) {
                $wwc = Common\Lib\Katong::weighted_word_count($by_band, Common\Lib\Katong::REVIEW_WWC_WEIGHTS);
                $n = Common\Lib\Katong::split_parts($wwc);
                error_log("Katong project $project_id, $lang: Revision WWC $wwc " . json_encode($by_band) . " => $n part(s)");
                if ($n > 1) {
                    if (Common\Lib\Katong::split_task($review_task['id'], $n)) $split_done = true;
                    else error_log("Katong split of Revision {$review_task['id']} into $n parts failed, left as one task");
                }
            }
        }
        if ($split_done) {
            if ($new_job = Common\Lib\Katong::get_job($katong_project['job_uid'])) {
                $job = $new_job; // Now lists parts 2..n with seg_begin/seg_end
                [$kind_by_uid, $human_lang] = $this->katong_task_kinds($job); // Include the new parts' ids
            }
        }

        // A split Translation task keeps its id as part 1: update the existing TWB task (internalId "L.1", segment range, words)
        foreach ($job['tasks'] as $katong_task) {
            if (!empty($split_translation[$katong_task['id']])) $this->katong_update_split_part1($split_translation[$katong_task['id']], $katong_task, $lang_top[$katong_task['target_lang']], $katong_project['original_filename']);
        }

        $parts = [];
        foreach ($job['tasks'] as $katong_task) {
            $level = Common\Lib\Katong::level_for_kind($katong_task['kind']);
error_log("Katong task {$katong_task['id']} kind {$katong_task['kind']} level: $level");
            if (!$level) {
                error_log("Katong task {$katong_task['id']} kind {$katong_task['kind']} not supported");
                continue;
            }
            if ($projectDao->get_memsource_task_by_memsource_uid($katong_task['id'])) continue;
            if (in_array($katong_task['status'], ['cancelled', 'failed']) && $level > 1) continue;

            $lang = $katong_task['target_lang'];
            if (empty($lang_map[$lang])) {
                error_log("Katong task {$katong_task['id']}: target_lang {$katong_task['target_lang']} not in project $project_id");
                continue;
            }
            if ($level > 1 && !empty($deferred[$lang])) continue; // Created on a later sync, once the WWC is known
            $internalId = (string)$lang_top[$lang];
            $part_number = empty($katong_task['part']) ? 1 : $katong_task['part'];
            if ($part_number > 1 || isset($katong_task['seg_begin']) && $katong_task['seg_begin'] !== null) $internalId .= ".$part_number";

            $words = 0;
            $unsplit = !(isset($katong_task['seg_begin']) && $katong_task['seg_begin'] !== null);
            if ($level == 1 && $unsplit && !empty($mt_metrics[$lang])) $metrics = $mt_metrics[$lang]; // Whole language Translation step
            else $metrics = Common\Lib\Katong::get_task_metrics($katong_task['id']);                  // Own metrics (e.g. a split part)
            if ($metrics) {
                $words = empty($metrics['words']['total']) ? 0 : $metrics['words']['total'];
                if ($level == 1 && $unsplit) $mt_metrics[$lang] = $metrics;
            }

            $parts[] = [
                'uid'           => $katong_task['id'],
                'id'            => 0,
                'fileName'      => $katong_project['original_filename'],
                'project'       => ['id' => $project_id, 'lastWorkflowLevel' => max(array_keys($levels_for_lang[$lang]))],
                'targetLang'    => $lang_map[$lang],
                'task'          => $katong_task['target_lang'], // Katong language, used for the deliverable
                'katong_job_uid'=> $katong_project['job_uid'],  // The job (file) the task belongs to
                'internalId'    => $internalId,
                'workflowLevel' => $level,
                'beginIndex'    => isset($katong_task['seg_begin']) && $katong_task['seg_begin'] !== null ? $katong_task['seg_begin'] : 0,
                'endIndex'      => isset($katong_task['seg_end'])   && $katong_task['seg_end']   !== null ? $katong_task['seg_end']   : 999999,
                'wordsCount'    => $words,
                'dateDue'       => $this->katong_task_deadline($project, $level, !empty($levels_for_lang[$lang][3]), empty($katong_task['round']) ? 1 : $katong_task['round'], !empty($human_lang[$lang])),
            ];
        }
        usort($parts, function ($a, $b) { return [$a['internalId'], $a['workflowLevel']] <=> [$b['internalId'], $b['workflowLevel']]; });

        if (!empty($parts)) {
            $this->katong_created_tasks = [];
            $this->create_task(['jobParts' => $parts]);

            // Translation is done by MT: the default (non human) user is the translator for accounting
            $default_user_id = Common\Lib\Katong::default_user_id();
            foreach ($this->katong_created_tasks as $uid => $task_id) {
                $memsource_task = $projectDao->get_memsource_task($task_id);
                if ($memsource_task && $memsource_task['workflowLevel'] == 1) {
                    if (($kind_by_uid[$uid] ?? '') === 'mt') { // A human Translation task (kind translate) is left for linguists to claim
                        if ($default_user_id) {
                            if (!$taskDao->taskIsClaimed($task_id)) $taskDao->claimTaskAndDeny($task_id, $default_user_id, $memsource_task);
                        } else error_log('Katong: katong.default_user_id is not set, Translation task not claimed');
                    }

                    // Translation step metrics (word bands for the WWC), with the bands used for the split decision (a split part reads its own)
                    $lang = $memsource_task['task'];
                    $unsplit = $memsource_task['endIndex'] == 999999;
                    $this->katong_save_metrics($task_id, $memsource_task, ($unsplit && !empty($mt_metrics[$lang])) ? $mt_metrics[$lang] : null);
                }
            }
        }

        // Translation steps that Katong turned into human translation (no usable MT): unclaim the default user, mark no MT, human deadline
        foreach ($job['tasks'] as $katong_task) {
            if ($katong_task['kind'] !== 'translate') continue;
            $memsource_task = $projectDao->get_memsource_task_by_memsource_uid($katong_task['id']);
            if ($memsource_task && $memsource_task['mt_used'] != -1) $this->katong_make_human_translation($memsource_task, $project, !empty($levels_for_lang[$katong_task['target_lang']][3]));
        }

        // Bring statuses up to date (a hook may have arrived before the task existed in TWB)
        foreach ($job['tasks'] as $katong_task) {
            if ($memsource_task = $projectDao->get_memsource_task_by_memsource_uid($katong_task['id'])) {
                if (in_array($katong_task['status'], ['completed', 'delivered', 'cancelled'])) $this->katong_apply_status($memsource_task, $katong_task['status'], empty($katong_task['status_detail']) ? '' : $katong_task['status_detail']);
            }
        }
        return count($parts);
    }

    /**
     * Katong task id => kind, and the languages whose Translation step is human translation
     * (no usable MT: Katong turned the mt task into a translate task, same id)
     */
    private function katong_task_kinds($job)
    {
        $kind_by_uid = [];
        $human_lang = [];
        foreach ($job['tasks'] as $katong_task) {
            $kind_by_uid[$katong_task['id']] = $katong_task['kind'];
            if ($katong_task['kind'] === 'translate') $human_lang[$katong_task['target_lang']] = 1;
        }
        return [$kind_by_uid, $human_lang];
    }

    /**
     * Deadline for each step, up to the project deadline less a day for the project manager ($last):
     *   MT available:      Translation within an hour; Revision 60% of the time if there is SME Review (else $last); SME Review $last
     *   Human translation: Translation 50% of the time (40% with SME Review); Revision 80% with SME Review (else $last); SME Review $last
     */
    private function katong_task_deadline($project, $level, $has_sme, $round, $human_translation = false)
    {
        $deadline = strtotime($project->getDeadline());
        $now = time();
        if ($round > 1) $deadline = max($deadline, $now + 3*24*60*60); // Another round after a reopen
        $total = max(0, $deadline - $now);
        $last = $deadline - min(24*60*60, $total/7);
        $span = max(0, $last - $now);
        if ($human_translation) {
            if ($level == 1)                 $due = $now + $span*($has_sme ? 0.4 : 0.5);
            elseif ($level == 2 && $has_sme) $due = $now + $span*0.8;
            else                             $due = $last;
        } else {
            if ($level == 1)                 $due = min($now + 60*60, $last);
            elseif ($level == 2 && $has_sme) $due = $now + $span*0.6;
            else                             $due = $last;
        }
        return gmdate('Y-m-d\TH:i:s\Z', (int)$due);
    }

    private function katong_apply_status($memsource_task, $status, $detail = '')
    {
        $projectDao = new DAO\ProjectDao();
        $taskDao    = new DAO\TaskDao();
        $task_id = $memsource_task['task_id'];
        $taskDao->set_memsource_status($task_id, $memsource_task['memsource_task_uid'], $status);
        error_log("katong_apply_status task_id: $task_id, Katong task: {$memsource_task['memsource_task_uid']}, status: $status $detail");

        switch ($status) {
            case 'completed':
            case 'delivered':
                if (!$taskDao->taskIsClaimed($task_id)) {
                    $user_id = Common\Lib\Katong::default_user_id();
                    $taskDao->claimTask($task_id, $user_id ? $user_id : 62927);
                }
                if ($taskDao->getTaskStatus($task_id) != Common\Enums\TaskStatusEnum::COMPLETE) {
                    $taskDao->setTaskStatus($task_id, Common\Enums\TaskStatusEnum::COMPLETE);
                    $taskDao->sendTaskUploadNotifications($task_id, 1);
                    $taskDao->set_task_complete_date($task_id);
                    error_log("Katong completed task_id: $task_id");
                    $this->katong_save_metrics($task_id, $memsource_task); // Every step, including Translation (word bands)
                }
                break;
            case 'in_progress': // completed => in_progress after a task reopen (reason in $detail); metrics are read again when it completes again
            case 'needs_rework':
                if ($taskDao->getTaskStatus($task_id) == Common\Enums\TaskStatusEnum::COMPLETE) {
                    $taskDao->setTaskStatus($task_id, Common\Enums\TaskStatusEnum::IN_PROGRESS);
                    error_log("Katong task_id: $task_id reopened ($status): $detail");
                }
                break;
            case 'cancelled':
                $task = $taskDao->getTask($task_id);
                if (!$task->get_cancelled()) {
                    $memsource_project = $projectDao->get_memsource_project($task->getProjectId());
                    $userDao = new DAO\UserDao();
                    $userDao->propagate_cancelled(1, $memsource_project, $task_id, 'Hook from Katong' . ($detail ? ": $detail" : ''), 0, 1);
                }
                break;
            case 'failed':
                error_log("Katong task FAILED task_id: $task_id, {$memsource_task['memsource_task_uid']}: $detail");
                break;
        }
    }

    /**
     * Payable time and word counts by match band (the Katong equivalent of the Phrase post analysis)
     */
    public function katong_save_metrics($task_id, $memsource_task, $metrics = null)
    {
        $projectDao = new DAO\ProjectDao();
        $taskDao    = new DAO\TaskDao();
        if (empty($metrics)) $metrics = Common\Lib\Katong::get_task_metrics($memsource_task['memsource_task_uid']);
        if (empty($metrics)) return 0;
        $claimant_id = $projectDao->getUserClaimedTask($task_id);
        $projectDao->set_katong_task_metrics($task_id, $memsource_task['memsource_task_uid'], $claimant_id, $metrics);
        if ($memsource_task['workflowLevel'] == 1) return $metrics; // Translation step: word bands only, no post analysis (as for Phrase)
        $task = $taskDao->getTask($task_id);
        $memsource_project = $projectDao->get_memsource_project($task->getProjectId());
        $projectDao->insert_katong_post_analysis($task_id, $claimant_id, $memsource_project['memsource_project_uid'], $memsource_task['workflowLevel'], $metrics);
        return $metrics;
    }

    /**
     * Metrics of a language's Translation step (Katong mt or translate task, part 1), once its word bands are final:
     *  - mt: when MT has completed (before that, unmatched words may count as "new" rather than "mt")
     *  - translate (human translation, no usable MT): straight away
     * If the Translation task is already in TWB, its metrics are stored in katong_task_metrics and the returned
     * words.by_band is the stored words_by_band. $mt_metrics caches the metrics by language.
     * Returns the metrics, null if not ready (or the word bands are empty), or false if MT failed/was cancelled (no split).
     */
    private function katong_translation_step_metrics($job, $lang, &$mt_metrics)
    {
        if (!empty($mt_metrics[$lang])) return $mt_metrics[$lang];
        $projectDao = new DAO\ProjectDao();
        foreach ($job['tasks'] as $katong_task) {
            if (Common\Lib\Katong::level_for_kind($katong_task['kind']) != 1 || $katong_task['target_lang'] !== $lang) continue;
            if ((empty($katong_task['part']) ? 1 : $katong_task['part']) != 1) continue;

            if (in_array($katong_task['status'], ['failed', 'cancelled'])) {
                error_log("katong_translation_step_metrics: Translation step {$katong_task['id']} for $lang is {$katong_task['status']}, not split");
                return false;
            }
            if ($katong_task['kind'] === 'mt' && !in_array($katong_task['status'], ['completed', 'delivered'])) return null; // Wait for MT to finish

            $metrics = Common\Lib\Katong::get_task_metrics($katong_task['id']);
            if (empty($metrics['words']['total'])) return null;

            if ($memsource_task = $projectDao->get_memsource_task_by_memsource_uid($katong_task['id'])) {
                $this->katong_save_metrics($memsource_task['task_id'], $memsource_task, $metrics);
                $stored = $projectDao->get_katong_task_metrics($memsource_task['task_id']);
                if (!empty($stored['words_by_band'])) $metrics['words']['by_band'] = json_decode($stored['words_by_band'], true);
            }
            $mt_metrics[$lang] = $metrics;
            return $metrics;
        }
        error_log("katong_translation_step_metrics: no Translation step for $lang");
        return null;
    }

    /**
     * Katong turned this language's mt task into a human translate task (same id): it is no longer the default user's to do.
     * Unclaim it (back to Pending Claim for linguists), mark it as not using MT (mt_used -1, which also shows its Work URL),
     * and give it a human translation deadline. It is never marked complete here.
     */
    private function katong_make_human_translation($memsource_task, $project, $has_sme)
    {
        $projectDao = new DAO\ProjectDao();
        $taskDao    = new DAO\TaskDao();
        $task_id = $memsource_task['task_id'];
        $default_user_id = Common\Lib\Katong::default_user_id();
        if ($default_user_id && $taskDao->taskIsClaimed($task_id) && $projectDao->getUserClaimedTask($task_id) == $default_user_id) {
            $taskDao->unclaimTask($task_id, $default_user_id);
            error_log("Katong human translation: task_id $task_id unclaimed from default user $default_user_id");
        }
        LibAPI\PDOWrapper::call('update_mt_used', LibAPI\PDOWrapper::cleanse($task_id) . ',-1');
        $projectDao->update_task_due_date($task_id, Common\Lib\Katong::twb_date($this->katong_task_deadline($project, 1, $has_sme, 1, true)));
        if ($projectDao->is_task_claimable($task_id) && $taskDao->getTaskStatus($task_id) < Common\Enums\TaskStatusEnum::PENDING_CLAIM) $taskDao->setTaskStatus($task_id, Common\Enums\TaskStatusEnum::PENDING_CLAIM);
        error_log("Katong human translation: task_id $task_id, {$memsource_task['memsource_task_uid']}");
    }

    /**
     * A split Katong task becomes part 1 under the same id: update the existing TWB Translation task to match
     */
    private function katong_update_split_part1($task_id, $katong_task, $lang_number, $original_filename)
    {
        $projectDao = new DAO\ProjectDao();
        $taskDao    = new DAO\TaskDao();
        $memsource_task = $projectDao->get_memsource_task($task_id);
        $internalId = "$lang_number." . (empty($katong_task['part']) ? 1 : $katong_task['part']);
        $begin = isset($katong_task['seg_begin']) && $katong_task['seg_begin'] !== null ? $katong_task['seg_begin'] : 0;
        $end   = isset($katong_task['seg_end'])   && $katong_task['seg_end']   !== null ? $katong_task['seg_end']   : 999999;
        $projectDao->update_memsource_task($task_id, $memsource_task['memsource_task_id'], $memsource_task['task'], $internalId, $begin, $end);

        $task = $taskDao->getTask($task_id);
        $old_words = $task->getWordCount();
        $metrics = Common\Lib\Katong::get_task_metrics($katong_task['id']);
        $words = empty($metrics['words']['total']) ? 0 : $metrics['words']['total'];
        $task->setTitle(mb_substr("$internalId $original_filename", 0, 128));
        if ($words) {
            $task->setWordCount($words);
            $task->set_word_count_partner_weighted($words);
            $task->set_word_count_original($words);
            $task->set_source_quantity($words);
        }
        $taskDao->updateTask($task);
        if ($words && $old_words > 1 && $words != $old_words) $projectDao->increment_used_entitlement($task_id, 0, $words - $old_words); // Parts 2..n add their own words
        error_log("Katong split Translation part 1: task_id $task_id => $internalId, segments $begin-$end, words $old_words => $words");
    }

    public function katongHook(Request $request)
    {
        $body = (string)$request->getBody();
        if (!Common\Lib\Katong::verify_signature(Common\Lib\Katong::cfg('webhook_secret'), $request->getHeaderLine('X-Katong-Signature'), $body)) {
            error_log('Katong hook: bad or missing X-Katong-Signature');
            http_response_code(401);
            die;
        }
        $hook = json_decode($body, true);
        if (empty($hook['event'])) {
            error_log("Katong hook not decoded: $body");
            die;
        }
        $delivery_id = $request->getHeaderLine('X-Katong-Delivery');
        if (empty($delivery_id)) $delivery_id = empty($hook['id']) ? '' : $hook['id'];
        $projectDao = new DAO\ProjectDao();
        if ($delivery_id && !$projectDao->record_katong_delivery($delivery_id, $hook['event'])) {
            error_log("Katong hook repeat delivery ignored: $delivery_id");
            die;
        }
        error_log('Katong hook ' . $hook['event'] . ' ' . $body);

        $data = empty($hook['data']) ? [] : $hook['data'];
        $katong_project = empty($data['job_id']) ? 0 : $projectDao->get_katong_job($data['job_id']); // The job (file) of the event
        if (empty($katong_project)) {
            error_log('Katong hook for unknown job: ' . (empty($data['job_id']) ? '' : $data['job_id']));
            die;
        }
        $project_id = $katong_project['project_id'];
        $job_uid    = $katong_project['job_uid'];

        switch ($hook['event']) {
            case 'task.status_changed':
                $memsource_task = $projectDao->get_memsource_task_by_memsource_uid($data['task_id']);
                if (empty($memsource_task)) { // e.g. the first hook for the Translation (mt) step, create the task(s) "as normal"
                    $this->katong_sync_job_tasks($project_id, $job_uid);
                    $memsource_task = $projectDao->get_memsource_task_by_memsource_uid($data['task_id']);
                }
                if (empty($memsource_task)) {
                    error_log("Katong hook: can't find task for {$data['task_id']}");
                    break;
                }
                $this->katong_apply_status($memsource_task, $data['status'], empty($data['detail']) ? '' : $data['detail']);
                if ($memsource_task['workflowLevel'] == 1) {
                    if (((!empty($data['kind']) && $data['kind'] === 'translate') || !empty($data['human_translation'])) && $memsource_task['mt_used'] != -1)
                        error_log("Katong human translation hook for task_id {$memsource_task['task_id']}");
                    // MT completed, or MT not possible (human translation): split the Translation/Revision steps if needed and create the deferred tasks
                    $this->katong_sync_job_tasks($project_id, $job_uid);
                }
                break;
            case 'job.reopened': // Creates a round 2 review task per language: a new Revision task in TWB
                $this->katong_sync_job_tasks($project_id, $job_uid);
                break;
            case 'job.completed':
                $projectDao->update_katong_job_status($job_uid, 'completed');
                $this->katong_sync_job_tasks($project_id, $job_uid);
                break;
            case 'job.cancelled':
                $projectDao->update_katong_job_status($job_uid, 'cancelled');
                $this->katong_sync_job_tasks($project_id, $job_uid);
                break;
            case 'segment.flagged':
                break; // Logged above
        }
        die;
    }

    /**
     * Site admin: register this site's /katong_hook with Katong (once). The secret is shown once and must go in conf.ini [katong] webhook_secret
     */
    public function katong_register_webhook(Request $request, Response $response)
    {
        $adminDao = new DAO\AdminDao();
        if (!($adminDao->get_roles(Common\Lib\UserSession::getCurrentUserID()) & SITE_ADMIN)) {
            $response->getBody()->write('Not authorised');
            return $response->withStatus(403);
        }
        $url = Common\Lib\Settings::get('site.location') . 'katong_hook';
        foreach (Common\Lib\Katong::list_webhooks() as $webhook) {
            if (!empty($webhook['url']) && $webhook['url'] === $url) {
                $response->getBody()->write("A Katong webhook is already registered for $url (id {$webhook['id']}). Delete it in Katong first if you need a new secret.");
                return $response->withHeader('Content-Type', 'text/plain');
            }
        }
        $result = Common\Lib\Katong::register_webhook($url);
        if (empty($result['secret'])) {
            $response->getBody()->write("Katong webhook registration failed for $url, see the error log.");
            return $response->withHeader('Content-Type', 'text/plain');
        }
        $response->getBody()->write("Katong webhook {$result['id']} registered for $url\n\nPut this secret in conf.ini [katong] webhook_secret (it is shown only once):\n\n{$result['secret']}\n");
        return $response->withHeader('Content-Type', 'text/plain')->withHeader('Cache-Control', 'no-store');
    }

    private function create_project($hook)
    {
        $hook = $hook['project'];
        $project = new Common\Protobufs\Models\Project();
        $projectDao = new DAO\ProjectDao();
        if ($projectDao->get_memsource_project_by_memsource_id($hook['id']) || $projectDao->get_memsource_self_service_project($hook['id'])) {
            error_log("Self Service PROJECT_CREATED ignored: {$hook['id']}");
            return;
        }

        $project->setTitle(mb_substr($hook['name'], 0, 128));
        if (!empty($hook['note'])) $project->setDescription($this->truncate_note($hook['note']));
        else                       $project->setDescription('-');
        $project->setImpact('-');
        if (!empty($hook['dateDue'])) $project->setDeadline(substr($hook['dateDue'], 0, 10) . ' ' . substr($hook['dateDue'], 11, 8));
        else                          $project->setDeadline(gmdate('Y-m-d H:i:s', strtotime('25 days')));
        $project->setWordCount(1);
        list($trommons_source_language_code, $trommons_source_country_code) = $projectDao->convert_memsource_to_language_country($hook['sourceLang']);
        $source_language_pair = "{$trommons_source_language_code}-{$trommons_source_country_code}";
        $sourceLocale = new Common\Protobufs\Models\Locale();
        $sourceLocale->setCountryCode($trommons_source_country_code);
        $sourceLocale->setLanguageCode($trommons_source_language_code);
        $project->setSourceLocale($sourceLocale);

        if (empty($hook['client']['id'])) {
            error_log("No client id in new project: {$hook['name']}");
            $hook['client']['id'] = 0;
        }
        if ($hook['client']['id'] == 305070) {
            error_log('Testing Client (No KP link)');
            return;
        }
        $memsource_client = $projectDao->get_memsource_client_by_memsource_id($hook['client']['id']);
        if (empty($memsource_client)) {
            error_log("No MemsourceOrganisations record for new project: {$hook['name']}, client id: {$hook['client']['id']}");
            $memsource_client = ['org_id' => 790]; // SUPPORT TWB
        }
        $project->setOrganisationId($memsource_client['org_id']);

        if (!empty($hook['dateCreated'])) $project->setCreatedTime(substr($hook['dateCreated'], 0, 10) . ' ' . substr($hook['dateCreated'], 11, 8));
        else                              $project->setCreatedTime(gmdate('Y-m-d H:i:s'));

        $project = $projectDao->createProjectDirectly($project);
        error_log("Created Project (PROJECT_CREATED): {$hook['name']}");
        if (empty($project)) {
            error_log("Failed to create Project: {$hook['name']}");
            return;
        }

        $project_id = $project->getId();
        $destination = Common\Lib\Settings::get("files.upload_path") . "proj-$project_id/";
        mkdir($destination, 0755);

        $workflowLevels = ['', '', '', '', '', '', '', '', '', '', '', '']; // Will contain e.g. 'Translation' or 'Revision' for workflowLevel 1 possibly up to 12
        if (!empty($hook['workflowSteps'])) {
            foreach ($hook['workflowSteps'] as $step) {
                foreach ($workflowLevels as $i => $w) {
                    if ($step['workflowLevel'] == $i + 1) $workflowLevels[$i] = $step['name'];
                }
            }
        }

        $projectDao->set_memsource_project($project_id, $hook['id'], $hook['uid'],
            empty($hook['createdBy']['uid']) ? '' : $hook['createdBy']['uid'],
            empty($hook['owner']['uid']) ? '' : $hook['owner']['uid'],
            $workflowLevels);
        $projectDao->update_project_owner_id($project_id, empty($hook['owner']['uid']) ? 0 : $projectDao->get_user_id_from_memsource_user($hook['owner']['uid']), 0);

        $target_languages = '';
        if (!empty($hook['targetLangs'])) {
            foreach ($hook['targetLangs'] as $index => $value) {
                list($trommons_source_language_code, $trommons_source_country_code) = $projectDao->convert_memsource_to_language_country($value);
                $hook['targetLangs'][$index] = "{$trommons_source_language_code}-{$trommons_source_country_code}";
            }
            $target_languages = implode(',', $hook['targetLangs']);
            $projectDao->record_memsource_project_languages($project_id, $source_language_pair, $target_languages);
        }

        $org_id = $memsource_client['org_id'];
        if ($org_id != 790 && ($old_project_id = $projectDao->get_project_id_for_latest_org_image($org_id))) {
            $image_files = glob(Common\Lib\Settings::get('files.upload_path') . "proj-$old_project_id/image/image.*");
            if (!empty($image_files)) {
                $image_file = $image_files[0];
                $project_id = $project->getId();
                $destination = Common\Lib\Settings::get('files.upload_path') . "proj-$project_id/image";
                mkdir($destination, 0755);
                $ext = pathinfo($image_file, PATHINFO_EXTENSION);
                copy($image_file, "$destination/image.$ext");
                $projectDao->set_uploaded_approved($project_id);
            }
        }

        // Create a topic in the Community forum (Discourse)
        error_log("projectCreate create_discourse_topic($project_id, $target_languages)");
        try {
            $this->create_discourse_topic($project_id, $target_languages, ['owner_uid' => empty($hook['owner']['uid']) ? '' : $hook['owner']['uid']], 0, $hook['uid']);
        } catch (\Exception $e) {
            error_log('projectCreate create_discourse_topic Exception: ' . $e->getMessage());
        }
    }

    private function truncate_note($note)
    {
        if (mb_strlen($note) <= 12000) return $note;
        return mb_substr($note, 0, 12000 - 37) . ' THIS TEXT HAS BEEN EDITED FOR LENGTH';
    }

    private function update_project_due_date($hook)
    {
        $hook = $hook['project'];
        $projectDao = new DAO\ProjectDao();

        $memsource_project = $projectDao->get_memsource_project_by_memsource_id($hook['id']);
        if (empty($memsource_project)) {
            error_log("Can't find memsource_project for {$hook['id']} in event PROJECT_DUE_DATE_CHANGED");
            return;
        }
        if (!empty($hook['dateDue'])) $projectDao->update_project_due_date($memsource_project['project_id'], substr($hook['dateDue'], 0, 10) . ' ' . substr($hook['dateDue'], 11, 8));
        $projectDao->queue_asana_project($memsource_project['project_id']);
    }

    private function update_project_client($hook)
    {
        $hook = $hook['project'];
        $projectDao = new DAO\ProjectDao();

        $memsource_project = $projectDao->get_memsource_project_by_memsource_id($hook['id']);
        if (empty($memsource_project)) {
            error_log("Can't find memsource_project for {$hook['id']} in event PROJECT_METADATA_UPDATED");
            return;
        }

        if (!empty($hook['note'])) $projectDao->update_project_description($memsource_project['project_id'], $this->truncate_note($hook['note']));

        if (!empty($hook['workflowSteps'])) {
            $workflowLevels = ['', '', '', '', '', '', '', '', '', '', '', '']; // Will contain e.g. 'Translation' or 'Revision' for workflowLevel 1 possibly up to 12
            $found_something = 0;
            foreach ($hook['workflowSteps'] as $step) {
                foreach ($workflowLevels as $i => $w) {
                    if ($step['workflowLevel'] == $i + 1) {
                        $workflowLevels[$i] = $step['name'];
                        if (!empty($step['name'])) $found_something = 1;
                    }
                }
            }
            if ($found_something) $projectDao->update_memsource_project($memsource_project['project_id'], $workflowLevels);
        }

        if (!empty($hook['owner']['uid'])) {
            $projectDao->update_memsource_project_owner($memsource_project['project_id'], $hook['owner']['uid']);
            $projectDao->queue_asana_project($memsource_project['project_id']);
        }

        if (empty($hook['client']['id'])) return;
        $memsource_client = $projectDao->get_memsource_client_by_memsource_id($hook['client']['id']);
        if (empty($memsource_client)) {
            error_log("No MemsourceOrganisations record for project: {$hook['name']}, client id: {$hook['client']['id']} in event PROJECT_METADATA_UPDATED");
            return;
        }
        $projectDao->update_project_organisation($memsource_project['project_id'], $memsource_client['org_id']);
    }

    private function create_task($hook)
    {
        $hook = $hook['jobParts'];
        $projectDao = new DAO\ProjectDao();
        $taskDao    = new DAO\TaskDao();
        $memsource_project_sync = 0;
        $parent_tasks_filter = [];
        $split_uids_filter = [];

        // Katong: the parts of a split (internalId "L.n") all arrive in this one call. Their claimable check is deferred until
        // all of a language's parts exist, then that language's prerequisites are rebuilt from scratch (Phrase gets a clean
        // start because split tasks are deleted and recreated; a Katong split keeps part 1's task and its old links)
        $split_top_levels = [];
        foreach ($hook as $part) {
            if (!empty($part['internalId']) && strpos((string)$part['internalId'], '.') !== false) $split_top_levels[$projectDao->get_top_level($part['internalId'])] = 1;
        }
        $katong_deferred = []; // top level => [project_id, workflow_levels]

        foreach ($hook as $part) {
            $task = new Common\Protobufs\Models\Task();

            if (empty($part['fileName'])) {
                error_log("No fileName in new jobPart {$part['uid']}");
                continue;
            }
            if (empty($part['project']['id'])) {
                error_log("No project id in new jobPart {$part['uid']} for: {$part['fileName']}");
                continue;
            }
            $memsource_project = $projectDao->get_memsource_project_by_memsource_id($part['project']['id']);
            if (empty($memsource_project)) {
                error_log("Can't find memsource_project for {$part['project']['id']} in new jobPart {$part['uid']} for: {$part['fileName']}");
                continue;
            }
            $project_id = $memsource_project['project_id'];
            $task->setProjectId($project_id);
            $task->setTitle(mb_substr((empty($part['internalId']) ? '' : $part['internalId'] . ' ') . $part['fileName'], 0, 128));

            $project = $projectDao->getProject($project_id);
            $is_katong = $projectDao->is_katong_project($memsource_project);

            if ($projectDao->is_job_uid_already_processed($part['uid'])) {
                error_log("Job uid is a duplicate for {$part['project']['id']} in new jobPart {$part['uid']} for: {$part['fileName']}");
            //    if (!empty($part['wordsCount'])) $taskDao->updateWordCountForProject($memsource_project['project_id'], $part['wordsCount']);

            //    $projectDao->update_memsource_task($memsource_task['task_id'], !empty($part['id']) ? $part['id'] : 0, $part['task'],
            //        empty($part['internalId'])    ? 0 : $part['internalId'],
            //        empty($part['beginIndex'])    ? 0 : $part['beginIndex'],
            //        empty($part['endIndex'])      ? 0 : $part['endIndex']);
                continue;
            }

            $projectSourceLocale = $project->getSourceLocale();
            $taskSourceLocale = new Common\Protobufs\Models\Locale();
            $taskSourceLocale->setLanguageCode($projectSourceLocale->getLanguageCode());
            $taskSourceLocale->setCountryCode($projectSourceLocale->getCountryCode());
            $task->setSourceLocale($taskSourceLocale);
            $task->setTaskStatus(Common\Enums\TaskStatusEnum::WAITING_FOR_PREREQUISITES);

            $taskTargetLocale = new Common\Protobufs\Models\Locale();
            list($target_language, $target_country) = $projectDao->convert_memsource_to_language_country($part['targetLang']);
            $taskTargetLocale->setLanguageCode($target_language);
            $taskTargetLocale->setCountryCode($target_country);
            $task->setTargetLocale($taskTargetLocale);

            if (empty($part['workflowLevel'])) {
                error_log("Can't find workflowLevel in new jobPart {$part['uid']} for: {$part['fileName']}, assuming Translation");
                $taskType = Common\Enums\TaskTypeEnum::TRANSLATION;
            } elseif ($part['workflowLevel'] > 12) {
                error_log("Don't support workflowLevel > 12: {$part['workflowLevel']} in new jobPart {$part['uid']} for: {$part['fileName']}");
                continue;
            } else {
                $workflow_levels = [$memsource_project['workflow_level_1'], $memsource_project['workflow_level_2'], $memsource_project['workflow_level_3'], $memsource_project['workflow_level_4'], $memsource_project['workflow_level_5'], $memsource_project['workflow_level_6'], $memsource_project['workflow_level_7'], $memsource_project['workflow_level_8'], $memsource_project['workflow_level_9'], $memsource_project['workflow_level_10'], $memsource_project['workflow_level_11'], $memsource_project['workflow_level_12']];
                $taskType = $workflow_levels[$part['workflowLevel'] - 1];
                error_log("taskType: $taskType, workflowLevel: {$part['workflowLevel']}");
                if (!empty(Common\Enums\TaskTypeEnum::$task_type_to_enum[$taskType])) $taskType = Common\Enums\TaskTypeEnum::$task_type_to_enum[$taskType];
                elseif ($taskType == '' && $part['workflowLevel'] == 1) {
                    $taskType = Common\Enums\TaskTypeEnum::TRANSLATION;
                    $workflow_levels = ['Translation'];
                } else {
                    error_log("Can't find expected taskType ($taskType) in new jobPart {$part['uid']} for: {$part['fileName']}");
                    continue;
                }
            }
            if ($taskType == Common\Enums\TaskTypeEnum::SPOT_QUALITY_INSPECTION || $taskType == Common\Enums\TaskTypeEnum::QUALITY_EVALUATION) {
                error_log("Don't handle create_task hook for $taskType in new jobPart {$part['uid']} for: {$part['fileName']}");
                continue;
            }
            $task->setTaskType($taskType);

            if (!empty($part['wordsCount'])) {
                $task->setWordCount($part['wordsCount']);
                $task->set_word_count_partner_weighted($part['wordsCount']);
                $task->set_word_count_original($part['wordsCount']);
                $task->set_source_quantity($part['wordsCount']);
                $projectDao->queue_asana_project($project_id);
                if ($taskType == Common\Enums\TaskTypeEnum::TRANSLATION || $part['workflowLevel'] == 1) {
                    if (empty($part['internalId']) || (strpos($part['internalId'], '.') === false)) { // Only allow top level
                        $project_languages = $projectDao->get_memsource_project_languages($project_id);
error_log("Translation {$target_language}-{$target_country} vs first get_memsource_project_languages($project_id): {$project_languages['kp_target_language_pairs']} + {$part['wordsCount']}");//(**)
                        if (!empty($project_languages['kp_target_language_pairs'])) {
                            $project_languages = explode(',', $project_languages['kp_target_language_pairs']);
                            if ("{$target_language}-{$target_country}" === $project_languages[0]) {
error_log("Updating project_wordcount with {$part['wordsCount']}");//(**)
                                $projectDao->add_to_project_word_count($project_id, $part['wordsCount']);
                            }
                        }
                    }
                }
            } else {
                $task->setWordCount(1);
            }

            $self_service_project = $projectDao->get_memsource_self_service_project($part['project']['id']);
            if ($self_service_project) {
                $deadline = strtotime($project->getDeadline());
                $deadline_less_7_days = $deadline - 7*24*60*60; // 7-4 days Translation
                $deadline_less_4_days = $deadline - 4*24*60*60; // 4-1 days Revising
                $deadline_less_1_days = $deadline - 1*24*60*60; // 1 day for pm
                $now = time();
                $total = $deadline - $now;
                if ($total < 0) $total = 0;
                if ($deadline_less_7_days < $now) { // We are squashed for time
                    $deadline_less_4_days = $deadline - $total*4/7;
                    $deadline_less_1_days = $deadline - $total*1/7;
                }
                if ($self_service_project['split']) {
                    $deadline_less_4_days = $deadline - $total*45/100;
                    $deadline_less_1_days = $deadline - $total*5/100;
                }

                // If there is only 1 workflow, give all the time to that
                if (!empty($part['project']['lastWorkflowLevel']) && $part['project']['lastWorkflowLevel'] == 1) $deadline_less_4_days = $deadline_less_1_days;

                if ($is_katong && !empty($part['dateDue'])) { // Katong: deadline per step from katong_task_deadline(), sent to Katong on assign
                    $task->setDeadline(Common\Lib\Katong::twb_date($part['dateDue']));
                } else {
                if ($taskType == Common\Enums\TaskTypeEnum::TRANSLATION) $task->setDeadline(gmdate('Y-m-d H:i:s', $deadline_less_4_days));
                else                                                     $task->setDeadline(gmdate('Y-m-d H:i:s', $deadline_less_1_days));
                $projectDao->set_dateDue_in_memsource_when_new($memsource_project['memsource_project_uid'], $part['uid'], gmdate('Y-m-d H:i:s', $taskType == Common\Enums\TaskTypeEnum::TRANSLATION ? $deadline_less_4_days : $deadline_less_1_days));
                }

                $task->setPublished(1);
            } else {
                if (!empty($part['dateDue'])) $task->setDeadline(substr($part['dateDue'], 0, 10) . ' ' . substr($part['dateDue'], 11, 8));
                else                          $task->setDeadline($project->getDeadline());

                $task->setPublished(0);
            }

            $task_id = $taskDao->createTaskDirectly($task);
            if (!$task_id) {
                error_log("Failed to add task for new jobPart {$part['uid']} for: {$part['fileName']}");
                continue;
            }
            error_log("Added Task: $task_id for new jobPart {$part['uid']} for: {$part['fileName']}");

            $success = $projectDao->set_memsource_task($task_id, !empty($part['id']) ? $part['id'] : 0, $part['uid'], $part['task'], // note 'task' is for Language pair (independent of workflow step)
                empty($part['internalId'])    ? 0 : $part['internalId'],
                empty($part['workflowLevel']) ? 0 : $part['workflowLevel'],
                empty($part['beginIndex'])    ? 0 : $part['beginIndex'], // Begin Segment number
                empty($part['endIndex'])      ? 0 : $part['endIndex'],
                0);
error_log("set_memsource_task($task_id... {$part['uid']}...), success: $success");//(**)
            if (!$success) { // May be because of double hook?
                $projectDao->delete_task_directly($task_id);
                error_log("delete_task_directly($task_id) because of set_memsource_task fail");
                continue;
            }
            if ($taskType == Common\Enums\TaskTypeEnum::TRANSLATION && !empty($part['wordsCount'])) $projectDao->increment_used_entitlement($task_id, 0, $part['wordsCount']);
            if (!$is_katong) $projectDao->set_task_resource_info_trigger($task_id); // Phrase translationResources

            $forward_order = [];
            $reverse_order = [];
            foreach ($workflow_levels as $i => $workflow_level) {
                if (!empty(Common\Enums\TaskTypeEnum::$task_type_to_enum[$workflow_level])) {
                    $forward_order[Common\Enums\TaskTypeEnum::$task_type_to_enum[$workflow_level]] = ($i == 11 || empty(Common\Enums\TaskTypeEnum::$task_type_to_enum[$workflow_levels[$i + 1]])) ? 0 : Common\Enums\TaskTypeEnum::$task_type_to_enum[$workflow_levels[$i + 1]];
                    $reverse_order[Common\Enums\TaskTypeEnum::$task_type_to_enum[$workflow_level]] = ($i ==  0 || empty(Common\Enums\TaskTypeEnum::$task_type_to_enum[$workflow_levels[$i - 1]])) ? 0 : Common\Enums\TaskTypeEnum::$task_type_to_enum[$workflow_levels[$i - 1]];
                }
            }
            $top_level = $projectDao->get_top_level($part['internalId']);
            $project_tasks = $projectDao->get_tasks_for_project($project_id);
            foreach ($project_tasks as $project_task) {
                if ($top_level == $projectDao->get_top_level($project_task['internalId'])) {
                    if ($forward_order[$taskType]) {
                         if ($forward_order[$taskType] == $project_task['task-type_id'])
                             $projectDao->set_taskclaims_required_to_make_claimable($task_id, $project_task['task_id'], $project_id);
                    }
                    if ($reverse_order[$taskType] && $taskType != Common\Enums\TaskTypeEnum::SPOT_QUALITY_INSPECTION && $taskType != Common\Enums\TaskTypeEnum::QUALITY_EVALUATION) {
                         if ($reverse_order[$taskType] == $project_task['task-type_id'])
                             $projectDao->set_taskclaims_required_to_make_claimable($project_task['task_id'], $task_id, $project_id);
                    }
                }
            }

            if ($is_katong && isset($split_top_levels[$top_level])) {
                $katong_deferred[$top_level] = [$project_id, $workflow_levels]; // Wait for the language's other parts
            } else {
                if($projectDao->is_task_claimable($task_id)) $taskDao->setTaskStatus($task_id, Common\Enums\TaskStatusEnum::PENDING_CLAIM);
            }

            if ($self_service_project) {
                $creator = $taskDao->get_self_creator_from_project_file($project_id);
                error_log("Tracking for Self Service Creator: {$creator['id']}");
                $taskDao->trackTaskDirectly($creator['id'], $task_id);
            }

            $uploadFolder = Common\Lib\Settings::get('files.upload_path') . "proj-$project_id/task-$task_id/v-0";
            mkdir($uploadFolder, 0755, true);
            $filesFolder = Common\Lib\Settings::get('files.upload_path') . "files/proj-$project_id/task-$task_id/v-0";
            mkdir($filesFolder, 0755, true);

            $filename = str_replace('/', '_', $part['fileName']);
            if ($is_katong) {
                // Katong: TWB already has the source file, so copy it now (no cron copy from Phrase)
                // (same as task_cron_1_minute does for Phrase once it has fetched the original)
                $source_file = $this->katong_source_file($project_id, empty($part['katong_job_uid']) ? '' : $part['katong_job_uid']);
                if (!empty($part['katong_job_uid'])) $projectDao->set_katong_task_job($task_id, $part['katong_job_uid']);
                if ($source_file !== '') $projectDao->save_task_file($this->katong_file_owner(), $project_id, $task_id, $filename, $source_file);
                else error_log("Katong: no source file for project $project_id, task $task_id");
                LibAPI\PDOWrapper::call('update_mt_used', LibAPI\PDOWrapper::cleanse($task_id) . ',1'); // Every Katong job starts with MT
                $this->katong_created_tasks[$part['uid']] = $task_id;
            } else {
            file_put_contents("$filesFolder/$filename", ''); // Placeholder
            file_put_contents("$uploadFolder/$filename", "files/proj-$project_id/task-$task_id/v-0/$filename"); // Point to it

            if (mb_strlen($filename) <= 255) $projectDao->queue_copy_task_original_file($project_id, $task_id, $part['uid'], $filename); // cron will copy file from memsource
            }

            if (!$is_katong && $self_service_project && $self_service_project['split'] && $task->getWordCount() > 2000 && $task->getTaskType() == Common\Enums\TaskTypeEnum::TRANSLATION) {
                error_log("Splitting project_id: $project_id, task_id: $task_id");
                $uid = $part['uid'];
                $memsource_project_uid = $memsource_project['memsource_project_uid'];
                $ch = curl_init("https://cloud.memsource.com/web/api2/v1/projects/$memsource_project_uid/jobs/$uid/split");
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                $data = [
                    'partCount' => ceil($task->getWordCount()/2000.),
                ];
                $payload = json_encode($data);
                curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
                $authorization = 'Authorization: Bearer ' . Common\Lib\Settings::get('memsource.memsource_api_token');
                curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json', $authorization));
                $result_exec = curl_exec($ch);
                $responseCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);
                error_log("responseCode: $responseCode");
                if ($responseCode == 200) {
                    $result = json_decode($result_exec, true);
error_log(print_r($result, true));//(**)
                    $memsource_project_sync = $memsource_project;
                    // Add filters to manipulate only one language in Sync to stop possible race
                    $parent_tasks_filter[] = $task_id;
                    foreach ($result['jobs'] as $job) {
                        $split_uids_filter[] = $job['uid'];
                    }
                    $words_default = round($task->getWordCount()/$data['partCount']);
                }
            }
        }
        if ($memsource_project_sync) $projectDao->sync_split_jobs($memsource_project_sync, $split_uids_filter, $parent_tasks_filter, $words_default, 1);

        // Katong: all split parts are in, rebuild each split language's prerequisites and then check what is claimable
        foreach ($katong_deferred as $top_level => [$project_id, $workflow_levels]) {
            $this->katong_reapply_language_prerequisites($project_id, (string)$top_level, $workflow_levels);
        }
    }

    /**
     * Katong split: delete all taskclaims_required_to_make_claimable for one language (top level of internalId) of a project,
     * reapply them for every task of that language (same rules as create_task), then make claimable any task that now is
     */
    private function katong_reapply_language_prerequisites($project_id, $top_level, $workflow_levels)
    {
        $projectDao = new DAO\ProjectDao();
        $taskDao    = new DAO\TaskDao();
        $projectDao->delete_taskclaims_required_for_language($project_id, $top_level);

        $forward_order = [];
        $reverse_order = [];
        foreach ($workflow_levels as $i => $workflow_level) {
            if (!empty(Common\Enums\TaskTypeEnum::$task_type_to_enum[$workflow_level])) {
                $forward_order[Common\Enums\TaskTypeEnum::$task_type_to_enum[$workflow_level]] = ($i == 11 || empty(Common\Enums\TaskTypeEnum::$task_type_to_enum[$workflow_levels[$i + 1]])) ? 0 : Common\Enums\TaskTypeEnum::$task_type_to_enum[$workflow_levels[$i + 1]];
                $reverse_order[Common\Enums\TaskTypeEnum::$task_type_to_enum[$workflow_level]] = ($i ==  0 || empty(Common\Enums\TaskTypeEnum::$task_type_to_enum[$workflow_levels[$i - 1]])) ? 0 : Common\Enums\TaskTypeEnum::$task_type_to_enum[$workflow_levels[$i - 1]];
            }
        }

        $project_tasks = $projectDao->get_tasks_for_project($project_id);
        $language_tasks = [];
        foreach ($project_tasks as $project_task) {
            if ($top_level == $projectDao->get_top_level($project_task['internalId'])) $language_tasks[] = $project_task;
        }

        foreach ($language_tasks as $language_task) {
            $task_id  = $language_task['task_id'];
            $taskType = $language_task['task-type_id'];
            foreach ($language_tasks as $project_task) {
                if (!empty($forward_order[$taskType])) {
                     if ($forward_order[$taskType] == $project_task['task-type_id'])
                         $projectDao->set_taskclaims_required_to_make_claimable_ignore($task_id, $project_task['task_id'], $project_id);
                }
                if (!empty($reverse_order[$taskType]) && $taskType != Common\Enums\TaskTypeEnum::SPOT_QUALITY_INSPECTION && $taskType != Common\Enums\TaskTypeEnum::QUALITY_EVALUATION) {
                     if ($reverse_order[$taskType] == $project_task['task-type_id'])
                         $projectDao->set_taskclaims_required_to_make_claimable_ignore($project_task['task_id'], $task_id, $project_id);
                }
            }
        }

        foreach ($language_tasks as $language_task) {
            $task_id = $language_task['task_id'];
            if ($taskDao->getTaskStatus($task_id) < Common\Enums\TaskStatusEnum::PENDING_CLAIM && $projectDao->is_task_claimable($task_id)) $taskDao->setTaskStatus($task_id, Common\Enums\TaskStatusEnum::PENDING_CLAIM);
        }
        error_log("Katong prerequisites rebuilt for project $project_id, language $top_level (" . count($language_tasks) . ' tasks)');
    }

    private function update_task_status($hook)
    {
        $hook = $hook['jobParts'];
        $projectDao = new DAO\ProjectDao();
        $taskDao    = new DAO\TaskDao();
        foreach ($hook as $part) {
            $memsource_task = $projectDao->get_memsource_task_by_memsource_uid($part['uid']);
            if (empty($memsource_task)) {
                error_log("Can't find memsource_task for {$part['uid']} in event JOB_STATUS_CHANGED, jobPart status: {$part['status']}");
                continue;
            }
            $task_id = $memsource_task['task_id'];
            $projectDao->set_task_resource_info_trigger($task_id);

            $taskDao->set_memsource_status($task_id, $part['uid'], $part['status']);
error_log("task_id: $task_id, memsource_task for {$part['uid']} in event JOB_STATUS_CHANGED, jobPart status: {$part['status']}");//(**)

            if ($part['status'] == 'ASSIGNED') {
                if (!empty($part['assignedTo'][0]['linguist']['uid']) && count($part['assignedTo']) == 1) {
                    $user_id = $projectDao->get_user_id_from_memsource_user($part['assignedTo'][0]['linguist']['uid']);
                    if (!$user_id) {
                        error_log("Can't find user_id for {$part['assignedTo'][0]['linguist']['uid']} in event JOB_STATUS_CHANGED, jobPart status: ASSIGNED");
                        $user_id = 62927; // translators@translatorswithoutborders.org
//(**)dev server                        $user_id = 3297;
                    }

                    if (!$taskDao->taskIsClaimed($task_id)) {
                        $taskDao->claimTaskAndDeny($task_id, $user_id, $memsource_task);
                        error_log("JOB_STATUS_CHANGED ASSIGNED in memsource task_id: $task_id, user_id: $user_id, memsource job: {$part['uid']}, user: {$part['assignedTo'][0]['linguist']['uid']}");
                    } else { // Probably being set by admin in Memsource from COMPLETED_BY_LINGUIST back to ASSIGNED
                      if ($taskDao->getTaskStatus($task_id) == Common\Enums\TaskStatusEnum::COMPLETE) {
                        $taskDao->setTaskStatus($task_id, Common\Enums\TaskStatusEnum::IN_PROGRESS);
                        error_log("ASSIGNED task_id: $task_id, memsource: {$part['uid']}, reverting from COMPLETED_BY_LINGUIST");
                      }
                    }
                }
            }
            if ($part['status'] == 'COMPLETED_BY_LINGUIST' || $part['status'] == 'COMPLETED') {
                $type = $taskDao->get_task_type($task_id);
                if ($type == Common\Enums\TaskTypeEnum::SPOT_QUALITY_INSPECTION || $type == Common\Enums\TaskTypeEnum::QUALITY_EVALUATION) continue;

                if (!$taskDao->taskIsClaimed($task_id)) $taskDao->claimTask($task_id, 62927); // translators@translatorswithoutborders.org
//(**)dev server                if (!$taskDao->taskIsClaimed($task_id)) $taskDao->claimTask($task_id, 3297);

              if ($taskDao->getTaskStatus($task_id) != Common\Enums\TaskStatusEnum::COMPLETE) {
                $taskDao->setTaskStatus($task_id, Common\Enums\TaskStatusEnum::COMPLETE);
                $taskDao->sendTaskUploadNotifications($task_id, 1);
                $taskDao->set_task_complete_date($task_id);
                error_log("COMPLETED_BY_LINGUIST task_id: $task_id, memsource: {$part['uid']}");
              }
            }
            if ($part['status'] == 'DECLINED_BY_LINGUIST' || $part['status'] == 'NEW') {
                if ($taskDao->taskIsClaimed($task_id)) {
                    if (empty($part['project']['id'])) {
                        error_log("No project id in {$part['uid']} in event JOB_STATUS_CHANGED, jobPart status: DECLINED_BY_LINGUIST");
                        continue;
                    }
                    $memsource_project = $projectDao->get_memsource_project_by_memsource_id($part['project']['id']);
                    if (empty($memsource_project)) {
                        error_log("Can't find memsource_project for {$part['project']['id']} in {$part['uid']} in event JOB_STATUS_CHANGED, jobPart status: DECLINED_BY_LINGUIST");
                        continue;
                    }
                    $user_id = $projectDao->getUserClaimedTask($task_id);
                    if ($user_id) {
                        $taskDao->unclaimTask($task_id, $user_id);
                        $taskDao->sendOrgFeedbackDeclined($task_id, $user_id, $memsource_project);
                    }
                    error_log("JOB_STATUS_CHANGED DECLINED_BY_LINGUIST in memsource task_id: $task_id, user_id: $user_id, memsource job: {$part['uid']}");
                }
            }
            if ($part['status'] == 'CANCELLED') {
                if (empty($part['project']['id'])) {
                    error_log("No project id in {$part['uid']} in event JOB_STATUS_CHANGED, jobPart status: CANCELLED");
                    continue;
                }
                $memsource_project = $projectDao->get_memsource_project_by_memsource_id($part['project']['id']);
                if (empty($memsource_project)) {
                    error_log("Can't find memsource_project for {$part['project']['id']} in {$part['uid']} in event JOB_STATUS_CHANGED, jobPart status: CANCELLED");
                    continue;
                }
                $userDao = new DAO\UserDao();
                $userDao->propagate_cancelled(1, $memsource_project, $task_id, 'Hook from Phrase', 1, 1);
                error_log("JOB_STATUS_CHANGED CANCELLED in memsource task_id: $task_id, memsource job: {$part['uid']}");
            }
        }
    }

    private function job_assigned($hook)
    {
        $hook = $hook['jobParts'];
        $projectDao = new DAO\ProjectDao();
        $taskDao    = new DAO\TaskDao();
        foreach ($hook as $part) {
            if (!empty($part['assignedTo'][0]['linguist']['uid']) && count($part['assignedTo']) == 1) {
                $memsource_task = $projectDao->get_memsource_task_by_memsource_uid($part['uid']);
                if (empty($memsource_task)) {
                    error_log("Can't find memsource_task for {$part['uid']} in event JOB_ASSIGNED jobPart");
                    continue;
                }
                $task_id = $memsource_task['task_id'];
                $projectDao->set_task_resource_info_trigger($task_id);

                $user_id = $projectDao->get_user_id_from_memsource_user($part['assignedTo'][0]['linguist']['uid']);
                if (!$user_id) {
                    error_log("Can't find user_id for {$part['assignedTo'][0]['linguist']['uid']} in event JOB_ASSIGNED jobPart");
                    $user_id = 62927; // translators@translatorswithoutborders.org
//(**)dev server                    $user_id = 3297;
                }

                if (!empty($part['status']) && in_array($part['status'], ['NEW', 'EMAILED', 'DECLINED_BY_LINGUIST'])) continue;

                if (!$taskDao->taskIsClaimed($task_id)) {
                    $taskDao->claimTaskAndDeny($task_id, $user_id, $memsource_task);
                    error_log("JOB_ASSIGNED in memsource task_id: $task_id, user_id: $user_id, memsource job: {$part['uid']}, user: {$part['assignedTo'][0]['linguist']['uid']}");
                }
            }
        }
    }

    private function update_task_due_date($hook)
    {
        $hook = $hook['jobParts'];
        $projectDao = new DAO\ProjectDao();
        foreach ($hook as $part) {
            $memsource_task = $projectDao->get_memsource_task_by_memsource_uid($part['uid']);
            if (empty($memsource_task)) {
                error_log("Can't find memsource_task for {$part['uid']} in event JOB_DUE_DATE_CHANGED");
                continue;
            }
            if (!empty($part['dateDue'])) $projectDao->update_task_due_date($memsource_task['task_id'], substr($part['dateDue'], 0, 10) . ' ' . substr($part['dateDue'], 11, 8));
        }
    }

    private function save_analysis($hook)
    {
        $hook = $hook['analyse'];
        $projectDao = new DAO\ProjectDao();
        $taskDao = new DAO\TaskDao();
        if (!empty($hook['analyseLanguageParts'][0]['data']['repetitions']) && !empty($hook['analyseLanguageParts'][0]['jobs'][0]['uid'])) {
            $memsource_task = $projectDao->get_memsource_task_by_memsource_uid($hook['analyseLanguageParts'][0]['jobs'][0]['uid']);
            if ($memsource_task) {
                $task_id = $memsource_task['task_id'];
                $claimant_id = $projectDao->getUserClaimedTask($task_id);
                $analyse_uid = $hook['uid'];
                $analyse_id  = $hook['id'];
                if (!$projectDao->get_requested_analysis($analyse_id)) {
                    error_log("Not Requested analyse_id: $analyse_id ($analyse_uid)");
                    return;
                }
                $memsource_project_uid = $hook['project']['uid'];
                $task = $taskDao->getTask($task_id);
                list($translation_level, $revision_level) = $this->get_workflow_levels($task->getProjectId());
                $this_level = $memsource_task['workflowLevel'];
                $compare_workflow_level = $translation_level;
                if ($translation_level == $this_level) $compare_workflow_level = $revision_level;
                if ($hook['type'] == 'PostAnalyse') $projectDao->insert_post_analysis($task_id, $claimant_id, $analyse_uid, $memsource_project_uid, $this_level, $hook['analyseLanguageParts'][0]['data']);
                if ($hook['type'] == 'Compare')  $projectDao->insert_compare_analysis($task_id, $claimant_id, $analyse_uid, $memsource_project_uid, $this_level, $compare_workflow_level, $hook['analyseLanguageParts'][0]['data']);
            } else error_log('ANALYSIS_CREATED Bad job uid');
        } else error_log('ANALYSIS_CREATED Bad hook');
    }

    public function get_workflow_levels($project_id) {
        $projectDao = new DAO\ProjectDao();
        $memsource_project = $projectDao->get_memsource_project($project_id);
        $workflow_levels = [$memsource_project['workflow_level_1'], $memsource_project['workflow_level_2'], $memsource_project['workflow_level_3'], $memsource_project['workflow_level_4'], $memsource_project['workflow_level_5'], $memsource_project['workflow_level_6'], $memsource_project['workflow_level_7'], $memsource_project['workflow_level_8'], $memsource_project['workflow_level_9'], $memsource_project['workflow_level_10'], $memsource_project['workflow_level_11'], $memsource_project['workflow_level_12']];
        $translation_level = 0;
        $revision_level = 0;
        foreach ($workflow_levels as $level => $name) {
            if (!$translation_level && $name == 'Translation') $translation_level = $level + 1;
            if (!$revision_level    && $name == 'Revision'   ) $revision_level    = $level + 1;
        }
        return [$translation_level, $revision_level];
    }

    public function projectView(Request $request, Response $response, $args)
    {
        global $app, $template_data;
        $project_id = (int)$args['project_id'];
        $user_id = Common\Lib\UserSession::getCurrentUserID();
        $adminDao = new DAO\AdminDao();
        $projectDao = new DAO\ProjectDao();
        $taskDao = new DAO\TaskDao();
        $userDao = new DAO\UserDao();
        $orgDao = new DAO\OrganisationDao();

        $sesskey = Common\Lib\UserSession::getCSRFKey();

        $project = $projectDao->getProject($project_id);
        if (empty($project)) {
            UserRouteHandler::flash('error', 'That project does not exist!');
            return $response->withStatus(302)->withHeader('Location', $app->getRouteCollector()->getRouteParser()->urlFor('home'));
        }

        $org = $orgDao->getOrganisation($project->getOrganisationId());
        $project_tags = $projectDao->getProjectTags($project_id);
        $roles = $adminDao->get_roles($user_id, $project->getOrganisationId());

        if ($taskDao->isUserRestrictedFromProject($project_id, $user_id) || in_array($project_id, [36065, 36066, 36067, 36068, 36068, 36072, 36070, 36069, 36071, 36073, 36074, 36075, 36076, 36958, 36963])) { // or Moodle
            UserRouteHandler::flash('error', 'You cannot access this project!');
            return $response->withStatus(302)->withHeader('Location', $app->getRouteCollector()->getRouteParser()->urlFor('home'));
        }

        $memsource_project = $projectDao->get_memsource_project($project_id);

        $reload_for_wordcount = 0;
        if ($request->getMethod() === 'POST') {
            $post = $request->getParsedBody();
            if ($fail_CSRF = Common\Lib\UserSession::checkCSRFKey($post, 'projectView')) return $response->withStatus(302)->withHeader('Location', $fail_CSRF);

            if ($roles & (SITE_ADMIN | PROJECT_OFFICER | VOLUNTEER_PO | COMMUNITY_OFFICER | NGO_ADMIN | NGO_PROJECT_OFFICER)) {
                if (isset($post['translators_count'])) {
                    $response->getBody()->write(json_encode($taskDao->count_users_who_can_claim($post['translators_count'])));
                    return $response->withHeader('Content-Type', 'application/json');
                }

                if (isset($post['matching'])) {
                    error_log('updateRequiredTaskNativeMatching(' . $post['task_id'] . ', ' . $post['matching'] . "): $user_id");
                    $response->getBody()->write(json_encode($taskDao->updateRequiredTaskNativeMatching($post['task_id'], $post['matching'])));
                    return $response->withHeader('Content-Type', 'application/json');
                }
            }

            $task = null;
            if (isset($post['task_id'])) {
                $task = $taskDao->getTask($post['task_id']);
            } elseif (isset($post['revokeTaskId'])) {
                $task = $taskDao->getTask($post['revokeTaskId']);
            }

            if (($roles & (SITE_ADMIN | PROJECT_OFFICER | VOLUNTEER_PO | NGO_ADMIN | NGO_PROJECT_OFFICER)) && isset($post['publishedTask']) && isset($post['task_id'])) {
                if ($post['publishedTask']) {
                    $task->setPublished(true);
                    UserRouteHandler::flashNow("success", " Task published  ");

                } else {
                    $task->setPublished(false);
                    UserRouteHandler::flashNow("success", "Task unpublished");

                }
                error_log('projectView setPublished(' . $post['publishedTask'] . ') ' . $post['task_id'] . " by $user_id");
                $taskDao->updateTask($task);
            }

            if (isset($post['trackProject'])) {
                if ($post['trackProject']) {
                    $userTrackProject = $userDao->trackProject($user_id, $project->getId());
                    if ($roles & (SITE_ADMIN | PROJECT_OFFICER | VOLUNTEER_PO | COMMUNITY_OFFICER)) {
                        $projectDao->follow_asana_tasks($project->getId(), $user_id);
                    }
                    if ($userTrackProject) {
                        UserRouteHandler::flashNow("success", Lib\Localisation::getTranslation('project_view_7'));
                    } else {
                        UserRouteHandler::flashNow("error", Lib\Localisation::getTranslation('project_view_8'));
                    }
                } else {
                    $userUntrackProject = $userDao->untrackProject($user_id, $project->getId());
                    if ($roles & (SITE_ADMIN | PROJECT_OFFICER | VOLUNTEER_PO | COMMUNITY_OFFICER)) {
                        $projectDao->unfollow_asana_tasks($project->getId(), $user_id);
                    }
                    if ($userUntrackProject) {
                        UserRouteHandler::flashNow("success", Lib\Localisation::getTranslation('project_view_9'));
                    } else {
                        UserRouteHandler::flashNow("error", Lib\Localisation::getTranslation('project_view_10'));
                    }
                }
            } elseif (isset($post['trackTask'])) {
                if ($task && $task->getTitle() != "") {
                    $task_title = $task->getTitle();
                } else {
                    $task_title = "task {$task->getId()}";
                }

                if (!$post['trackTask']) {
                    $response_dao = $userDao->untrackTask($user_id, $task->getId());
                    if ($response_dao) {
                        UserRouteHandler::flashNow(
                            "success",
                            sprintf(Lib\Localisation::getTranslation('project_view_11'), $task_title)
                        );
                    } else {
                        UserRouteHandler::flashNow(
                            "error",
                            sprintf(Lib\Localisation::getTranslation('project_view_12'), $task_title)
                        );
                    }
                } else {
                    $response_dao = $userDao->trackTask($user_id, $post['task_id']);
                    if ($response_dao) {
                        UserRouteHandler::flashNow(
                            "success",
                            sprintf(Lib\Localisation::getTranslation('project_view_13'), $task_title)
                        );
                    } else {
                        UserRouteHandler::flashNow(
                            "error",
                            sprintf(Lib\Localisation::getTranslation('project_view_14'), $task_title)
                        );
                    }
                }
            }

            if ($roles & (SITE_ADMIN | PROJECT_OFFICER | VOLUNTEER_PO | NGO_ADMIN | NGO_PROJECT_OFFICER)) {
            if (isset($post['deleteTask'])) {
                $taskDao->deleteTask($post['task_id']);
                UserRouteHandler::flashNow(
                    "success",
                    sprintf(Lib\Localisation::getTranslation('project_view_15'), $task->getTitle())
                );
                error_log('deleteTask(): ' . $post['task_id'] . " by $user_id");
            }
            if (isset($post['archiveTask'])) {
                $taskDao->archiveTask($post['task_id'], $user_id);
                UserRouteHandler::flashNow(
                    "success",
                    sprintf(Lib\Localisation::getTranslation('project_view_16'), $task->getTitle())
                );
                error_log('archiveTask(): ' . $post['task_id'] . " by $user_id");
            }
            }

            if (isset($post['imageApprove'])) {
                if (!$post['imageApprove']) {
                    $project->setImageApproved(1);
                    $result = $projectDao->setProjectImageStatus($project_id, 1);
                    if ($result)
                    {
                        UserRouteHandler::flashNow(
                            "success",
                            Lib\Localisation::getTranslation('project_view_image_approve_success')
                        );
                    } else {
                        UserRouteHandler::flashNow(
                            "error",
                            Lib\Localisation::getTranslation('project_view_image_approve_failed')
                        );
                    }
                } else {
                    $project->setImageApproved(0);
                    $result = $projectDao->setProjectImageStatus($project_id, 0);
                    if ($result)
                    {
                        UserRouteHandler::flashNow(
                            "success",
                            Lib\Localisation::getTranslation('project_view_image_disapprove_success')
                        );
                    } else {
                        UserRouteHandler::flashNow(
                            "error",
                            Lib\Localisation::getTranslation('project_view_image_approve_failed')
                        );
                    }
                }
            }

            if (!empty($post['copyChunks']) && !empty($memsource_project)) {
                $error = $projectDao->sync_split_jobs($memsource_project);
                if ($error) UserRouteHandler::flashNow('error', $error);
                $reload_for_wordcount = 1;
            }
            if ($roles & (SITE_ADMIN | PROJECT_OFFICER | VOLUNTEER_PO | NGO_ADMIN | NGO_PROJECT_OFFICER)) {
                if (!empty($post['unpublish_selected_tasks']) || !empty($post['publish_selected_tasks'])) {
                    $tasks = [];
                    if (!empty($post['unpublish_selected_tasks'])) {
                        $task_ids = preg_split ("/\,/", $post['unpublish_selected_tasks']);
                        $published = false;
                        error_log("Tasks Marked Unpublished by $user_id, IDs: " . $post['unpublish_selected_tasks']);
                    }
                    if(!empty($post['publish_selected_tasks'])) {
                        $task_ids = preg_split ("/\,/", $post['publish_selected_tasks']);
                        $published = true;
                        error_log("Tasks Marked Published by $user_id, IDs: " . $post['publish_selected_tasks']);
                    }
                    
                    foreach ($task_ids as $id) {
                        $tasks[] = $taskDao->getTask($id);
                    }

                    // Unpublish selected tasks
                    if (!empty($tasks)) {
                        foreach ($tasks as $project_task) {
                            $project_task->setPublished($published);
                            $taskDao->updateTask($project_task);
                        }
                        UserRouteHandler::flashNow('success', count($tasks) . ' tasks now marked as published/unpublished.');
                    }
                }

                if (isset($post['cancelled'])) {
                    $comment = ($post['cancelled'] == 1) ? $post['cancel_task'] . ' - ' . $post['reason'] : 'Uncancelled';
                    $task_ids = preg_split ("/\,/", $post['cancel']);
                    $cancelled = $post['cancelled'] ? 1 : 0;
                    $number = 0;
                    foreach ($task_ids as $id) {
                        if ($id) $number += $userDao->propagate_cancelled($cancelled, $memsource_project, $id, $comment, empty($post['cancel_selected_only']) ? 1 : 0);
                    }
                    error_log("$number Tasks Marked Cancelled($cancelled) by $user_id, IDs: " . $post['cancel']);
                    UserRouteHandler::flashNow('success', $cancelled ? "$number tasks cancelled." : "$number tasks uncancelled.");
                }
                if (!empty($post['revoke_task_id_list']) && !empty($post['revoke_task_feedback'])) {
                    $task_ids = preg_split ("/\,/", $post['revoke_task_id_list']);
                    $number = 0;
                    foreach ($task_ids as $id) {
                        if ($details_claimant = $taskDao->getUserClaimedTask($id)) {
                            $number++;
                            $taskDao->sendOrgFeedback($id, $user_id, $details_claimant->getId(), $post['revoke_task_feedback']);
                            error_log("projectView revokeTask: $id");
                            $userDao->unclaimTask($details_claimant->getId(), $id, null, !empty($post['revoke_task_deny_user']));
                        }
                    }
                    error_log("$number Tasks Revoked by $user_id, IDs: " . $post['revoke_task_id_list']);
                    UserRouteHandler::flashNow('success', "$number tasks revoked.");
                }
            }
            if ($roles & (SITE_ADMIN | PROJECT_OFFICER | VOLUNTEER_PO) || in_array($project->getOrganisationId(), ORG_EXCEPTIONS) && $roles & (NGO_ADMIN + NGO_PROJECT_OFFICER)) {
                $number = 0;
                if (!empty($post['complete_selected_tasks'])) {
                    foreach (preg_split('/\,/', $post['complete_selected_tasks']) as $task_id) {
                        if (Common\Enums\TaskTypeEnum::$enum_to_UI[$taskDao->getTask($task_id)->getTaskType()]['shell_task'] && $taskDao->taskIsClaimed($task_id) && $taskDao->getTaskStatus($task_id) != Common\Enums\TaskStatusEnum::COMPLETE) {
                            $taskDao->setTaskStatus($task_id, Common\Enums\TaskStatusEnum::COMPLETE);
                           //$taskDao->sendTaskUploadNotifications($task_id, 1);
                           $taskDao->set_task_complete_date($task_id);
                           error_log("Shell Task Marked Completed task_id: $task_id, by $user_id");
                           $number++;
                        }
                    }
                    UserRouteHandler::flashNow('success', "$number in progress shell tasks now marked as complete.");
                }
                if (!empty($post['uncomplete_selected_tasks'])) {
                    foreach (preg_split('/\,/', $post['uncomplete_selected_tasks']) as $task_id) {
                        if (Common\Enums\TaskTypeEnum::$enum_to_UI[$taskDao->getTask($task_id)->getTaskType()]['shell_task'] && $taskDao->getTaskStatus($task_id) == Common\Enums\TaskStatusEnum::COMPLETE) {
                            $taskDao->setTaskStatus($task_id, Common\Enums\TaskStatusEnum::IN_PROGRESS);
                            error_log("Shell Task Marked UnCompleted task_id: $task_id, by $user_id");
                            $number++;
                        }
                    }
                    UserRouteHandler::flashNow('success', "$number completed shell tasks now marked as in progress.");
                }
            }
            if ($roles & (SITE_ADMIN | PROJECT_OFFICER)) {
                if (!empty($post['tasks_as_paid'])) {
                    $task_ids = preg_split ("/\,/", $post['tasks_as_paid']);
                    foreach ($task_ids as $id) {
                        $taskDao->set_paid_status($id);
                    }
                    UserRouteHandler::flashNow('success', count($task_ids) . ' tasks now marked as paid.');
                }

                if (!empty($post['tasks_as_unpaid'])) {
                    $task_ids = preg_split ("/\,/", $post['tasks_as_unpaid']);
                    foreach ($task_ids as $id) {
                        $taskDao->clear_paid_status($id);
                    }
                    UserRouteHandler::flashNow('success', count($task_ids) . ' tasks now marked as unpaid.');
                }
            }

            if ($roles & (SITE_ADMIN | PROJECT_OFFICER | VOLUNTEER_PO) || in_array($project->getOrganisationId(), ORG_EXCEPTIONS) && $roles & (NGO_ADMIN + NGO_PROJECT_OFFICER)) {
                if (!empty($post['status_as_unclaimed'])) {
                    $task_ids = preg_split ("/\,/", $post['status_as_unclaimed']);
                    foreach ($task_ids as $id) {
                        $project_task = $taskDao->getTask($id);
                        if ($project_task->getTaskStatus() == Common\Enums\TaskStatusEnum::WAITING_FOR_PREREQUISITES) {
                            $taskDao->setTaskStatus($id, Common\Enums\TaskStatusEnum::PENDING_CLAIM);
                        }
                    }
                    error_log("Tasks potentially Marked PENDING_CLAIM by $user_id, IDs: " . $post['status_as_unclaimed']);
                }

                if (!empty($post['status_as_waiting'])) {
                    $has_unclaimed_prerequisites = $projectDao->tasks_with_unclaimed_prerequisites($project_id);
                    $task_ids = preg_split ("/\,/", $post['status_as_waiting']);
                    foreach ($task_ids as $id) {
                        if (!empty($has_unclaimed_prerequisites[$id])) {
                            $project_task = $taskDao->getTask($id);
                            if ($project_task->getTaskStatus() == Common\Enums\TaskStatusEnum::PENDING_CLAIM) {
                                $taskDao->setTaskStatus($id, Common\Enums\TaskStatusEnum::WAITING_FOR_PREREQUISITES);
                            }
                        }
                    }
                    error_log("Tasks potentially Marked WAITING_FOR_PREREQUISITES by $user_id, IDs: " . $post['status_as_waiting']);
                }
            }

            if ($roles & (SITE_ADMIN | PROJECT_OFFICER | VOLUNTEER_PO)) {
                if (!empty($post['wordnum']) && !empty($post['word_count'])) {
                    $total_wordCount = $post['word_count'];
                    $task_ids = preg_split("/\,/", $post['wordnum']);
                    $task_count = count($task_ids);
                    $wordsPerTask = ceil($total_wordCount/$task_count);
                    $distribution = array_fill(0, $task_count, $wordsPerTask);
                    $totalDistributed = $wordsPerTask * $task_count;
                    if ($totalDistributed > $total_wordCount) {
                        $excess = $totalDistributed - $total_wordCount;
                        for ($i = 0; $i < $excess; $i++) {
                            $distribution[$i]-- ;
                        }
                    }
                    $taskDistribution = [];
                    for ($i = 0; $i < $task_count; $i++) {
                        $taskDistribution[$task_ids[$i]] = $distribution[$i];
                    }

                    foreach ($taskDistribution as $task_id => $wordCount) {
                        try {
                            $taskDao->setTaskWordCount($task_id, $wordCount);
                            UserRouteHandler::flashNow('success', 'Word Count Updated.');
                        } catch (\Throwable $th) {
                            UserRouteHandler::flashNow('error', 'Word Count failed to update');
                        }
                    }
                }
            }

            if ($roles & (SITE_ADMIN | PROJECT_OFFICER | VOLUNTEER_PO) && isset($post['request_quality_checks'])) {
                $number = $userDao->set_quality_checks($post['request_quality_checks']);
                UserRouteHandler::flashNow('success', "$number new languages in files now have quality checks requested, these will take a few minutes to appear.");
            }

            if ($roles & (SITE_ADMIN | PROJECT_OFFICER | VOLUNTEER_PO) || in_array($project->getOrganisationId(), ORG_EXCEPTIONS) && $roles & (NGO_ADMIN + NGO_PROJECT_OFFICER)) {
                if (!empty($post['complete_task'])) {
                    $task_id = $post['task_id'];
                    $taskDao->setTaskStatus($task_id, Common\Enums\TaskStatusEnum::COMPLETE);
                    //$taskDao->sendTaskUploadNotifications($task_id, 1);
                    $taskDao->set_task_complete_date($task_id);
                    error_log("Shell Task Marked Completed task_id: $task_id, by $user_id");
                    UserRouteHandler::flashNow('success', 'In progress shell task now marked as complete.');
                }
            }

            if ($roles & (SITE_ADMIN | PROJECT_OFFICER)) {
                if (!empty($post['close_budget']))  $projectDao->update_project_budget_closed($project_id, 1);
                if (!empty($post['reopen_budget'])) $projectDao->update_project_budget_closed($project_id, 0);
            }
        }

        $total_expected_cost = 0;
        $total_expected_price = 0;
        $total_expected_cost_waived = 0;
        $one_paid = 0;
        $payment_status_for_project = [];

        if ($roles & (SITE_ADMIN | PROJECT_OFFICER | VOLUNTEER_PO | COMMUNITY_OFFICER | NGO_ADMIN | NGO_PROJECT_OFFICER)) {
            $userSubscribedToProject = $userDao->isSubscribedToProject($user_id, $project_id);
            $taskMetaData = array();
            $project_tasks = $projectDao->getProjectTasks($project_id);
            $translations_not_all_complete = $projectDao->identify_claimed_but_not_yet_in_progress($project_id);
            $taskLanguageMap = array();
            $get_payment_status_for_project = [];
            if ($project_tasks) {
                $get_payment_status_for_project = $taskDao->get_payment_status_for_project($project_id);
                foreach ($project_tasks as $task) {
                    $task_id = $task->getId();
                    if (!empty($translations_not_all_complete[$task_id])) $task->setTaskStatus(Common\Enums\TaskStatusEnum::CLAIMED);
                    $targetLocale = $task->getTargetLocale();
                    $taskTargetLanguage = $targetLocale->getLanguageCode();
                    $taskTargetCountry = $targetLocale->getCountryCode();
                    $taskLanguageMap["$taskTargetLanguage,$taskTargetCountry"][] = $task;
                    $metaData = array();
                    $response_dao = $userDao->isSubscribedToTask($user_id, $task_id);
                    if ($response_dao == 1) {
                        $metaData['tracking'] = true;
                        $userSubscribedToProject = 1; // For self service projects, $userSubscribedToProject will not have been set (other projects are not initially tracked for creator)
                    } else {
                        $metaData['tracking'] = false;
                    }
                    $taskMetaData[$task_id] = $metaData;

                    $get_payment_status_for_project[$task_id]['target_codes'] = "$taskTargetLanguage,$taskTargetCountry";
                }
            }

          
            $extra_scripts  = "<script type=\"text/javascript\" src=\"{$app->getRouteCollector()->getRouteParser()->urlFor("home")}resources/bootstrap/js/bootstrap.min.js\"></script>";
            $extra_scripts .= "<script defer type=\"text/javascript\" src=\"{$app->getRouteCollector()->getRouteParser()->urlFor("home")}ui/js/taskRestrictions1.js\"></script>";
            $extra_scripts .= "<script defer type=\"text/javascript\" src=\"{$app->getRouteCollector()->getRouteParser()->urlFor("home")}ui/js/projectDescClean.js\"></script>";
            $extra_scripts .= '<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-validate/1.19.2/jquery.validate.min.js" type="text/javascript"></script>';
            $extra_scripts .= file_get_contents(__DIR__."/../js/project-view1.js");
            $extra_scripts .= file_get_contents(__DIR__."/../js/TaskView5.js");
            // Load Twitter JS asynch, see https://dev.twitter.com/web/javascript/loading
            $extra_scripts .= '<script>window.twttr = (function(d, s, id) { var js, fjs = d.getElementsByTagName(s)[0], t = window.twttr || {}; if (d.getElementById(id)) return t; js = d.createElement(s); js.id = id; js.src = "https://platform.twitter.com/widgets.js"; fjs.parentNode.insertBefore(js, fjs); t._e = []; t.ready = function(f) { t._e.push(f); }; return t; }(document, "script", "twitter-wjs"));</script>';

            $template_data = array_merge($template_data, array(
                    "org" => $org,
                    "extra_scripts" => $extra_scripts,
                    "projectTasks" => $project_tasks,
                    "taskMetaData" => $taskMetaData,
                    "userSubscribedToProject" => $userSubscribedToProject,
                    "project_tags" => $project_tags,
                    "taskLanguageMap" => $taskLanguageMap
            ));

            $sort = [];
            foreach ($get_payment_status_for_project as $t_id => $payment_status) {
                $total_expected_cost += $payment_status['total_expected_cost'];
                $total_expected_price += $payment_status['total_expected_price'];
                if (in_array($payment_status['payment_status'], ['In-kind', 'In-house', 'Waived'])) $total_expected_cost_waived += $payment_status['total_expected_cost'];
                if ($payment_status['payment_status']) $one_paid = 1;
                $sort[$payment_status['target_codes'] . $payment_status['type_enum'] . $t_id] = $t_id;
            }
            ksort($sort);
            foreach ($sort as $t_id) $payment_status_for_project[$t_id] = $get_payment_status_for_project[$t_id];
        } else {
            $project_tasks = $taskDao->getVolunteerProjectTasks($project_id, $user_id);
            $translations_not_all_complete = $projectDao->identify_claimed_but_not_yet_in_progress($project_id);
            $volunteerTaskLanguageMap = array();
            foreach ($project_tasks as $task) {
                if (!empty($translations_not_all_complete[$task['task_id']])) $task['status_id'] = Common\Enums\TaskStatusEnum::CLAIMED;
                $volunteerTaskLanguageMap[$task['target_language_code'] . ',' . $task['target_country_code']][] = $task;
            }

            $extra_scripts  = "<script type=\"text/javascript\" src=\"{$app->getRouteCollector()->getRouteParser()->urlFor("home")}resources/bootstrap/js/bootstrap.min.js\"></script>";
            $extra_scripts .= file_get_contents(__DIR__."/../js/TaskView5.js");
            // Load Twitter JS asynch, see https://dev.twitter.com/web/javascript/loading
            $extra_scripts .= '<script>window.twttr = (function(d, s, id) { var js, fjs = d.getElementsByTagName(s)[0], t = window.twttr || {}; if (d.getElementById(id)) return t; js = d.createElement(s); js.id = id; js.src = "https://platform.twitter.com/widgets.js"; fjs.parentNode.insertBefore(js, fjs); t._e = []; t.ready = function(f) { t._e.push(f); }; return t; }(document, "script", "twitter-wjs"));</script>';

            $template_data = array_merge($template_data, array(
                "extra_scripts" => $extra_scripts,
                "org" => $org,
                'volunteerTaskLanguageMap' => $volunteerTaskLanguageMap,
                "project_tags" => $project_tags
            ));
        }

        $preventImageCacheToken = time(); //see http://stackoverflow.com/questions/126772/how-to-force-a-web-browser-not-to-cache-images

        [$linguist_summary, $task_type_list] = $projectDao->get_linguist_project_tasksummary($project_id);

        $creator = $taskDao->get_creator($project_id, $memsource_project);
        $pm = $creator['email'];
        if (strpos($pm, '@translatorswithoutborders.org') === false && strpos($pm, '@clearglobal.org') === false) $pm = 'projects@translatorswithoutborders.org';

        if ($reload_for_wordcount) $project = $projectDao->getProject($project_id);

        $template_data = array_merge($template_data, array(
                'sesskey'       => $sesskey,
                'roles'         => $roles,
                "imgCacheToken" => $preventImageCacheToken,
                'discourse_slug' => $projectDao->discourse_parameterize($project),
                'memsource_project'   => $memsource_project,
                'matecat_analyze_url' => ($memsource_project && !preg_match('/^\d*$/', $memsource_project['memsource_project_uid'])) ? $taskDao->get_matecat_analyze_url($project_id, $memsource_project) : '',
                'pm' => $pm,
                'project' => $project,
                'get_paid_for_project' => $taskDao->get_paid_for_project($project_id),
                'get_payment_status_for_project' => $payment_status_for_project,
                'users_who_claimed' => $projectDao->get_users_who_claimed($project_id),
                'project_complete_date'        => $taskDao->get_project_complete_date($project_id),
                'total_expected_cost'          => $total_expected_cost,
                'total_expected_price'         => $total_expected_price,
                'total_expected_cost_waived'   => $total_expected_cost_waived,
                'one_paid'                     => $one_paid,
                'linguist_summary'             => $linguist_summary,
                'ngo_linguists_by_language_pair' => $projectDao->get_language_pairs_with_ngo_linguists($project_id),
                'disable_sync'                   => empty($projectDao->get_asana_quality_tasks_for_project($project_id)) ? 0 : 1,
                'task_type_list'               => $task_type_list
        ));

        return UserRouteHandler::render("project/project.view.tpl", $response);
    }

    public function t_project_view(Request $request, Response $response, $args)
    {
        $project_id = (int)$args['project_id'];

        $adminDao = new DAO\AdminDao();
        $projectDao = new DAO\ProjectDao();
        $taskDao = new DAO\TaskDao();

        $result = LibAPI\PDOWrapper::call('getProject', "$project_id,null,null,null,null,null,null,null,null,null,null,null,null");
        if (!empty($result)) {
            $project = $result[0];
            $project_obj = Common\Lib\ModelFactory::buildModel('Project', $project);
            $org_id = $project['organisationId'];

            if ($data = UserRouteHandler::t_validate($org_id)) {
                $user_id = $data['user']['id'];
                if (!$taskDao->isUserRestrictedFromProject($project_id, $user_id) && !in_array($project_id, [36065, 36066, 36067, 36068, 36068, 36072, 36070, 36069, 36071, 36073, 36074, 36075, 36076, 36958, 36963])) {
                    $roles = $adminDao->get_roles($user_id, $org_id);
                    $memsource_project = $projectDao->get_memsource_project($project_id);
                    $post = $request->getParsedBody();
                    if (isset($post['translators_count'])) {
                        $response->getBody()->write(json_encode($taskDao->count_users_who_can_claim($post['translators_count'])));
                        return $response->withHeader('Content-Type', 'application/json');
                    }
                    if (isset($post['matching'])) {
                        error_log('updateRequiredTaskNativeMatching(' . $post['task_id'] . ', ' . $post['matching'] . "): $user_id");
                        $response->getBody()->write(json_encode($taskDao->updateRequiredTaskNativeMatching($post['task_id'], $post['matching'])));
                        return $response->withHeader('Content-Type', 'application/json');
                    }
                    if (isset($post['publishedTask'])) {
                        $task_id = (int)$post['task_id'];
                        $pub = (int)$post['publishedTask'];
                        LibAPI\PDOWrapper::call('set_task_published', "$project_id,$task_id,$pub");
                        error_log("projectView set_task_published($project_id,$task_id,$pub) by $user_id");
                        return $response;
                    }
                    if (isset($post['trackProject'])) {
                        if ($post['trackProject']) LibAPI\PDOWrapper::call('userTrackProject', "$project_id,$user_id");
                        else LibAPI\PDOWrapper::call('userUnTrackProject', "$project_id,$user_id");
                        return $response;
                    }
                    if (isset($post['trackTask'])) {
                        $task_id = (int)$post['task_id'];
                        if ($post['trackTask']) LibAPI\PDOWrapper::call('track_task', "$user_id,$project_id,$task_id");
                        else                  LibAPI\PDOWrapper::call('untrack_task', "$user_id,$project_id,$task_id");
                        return $response;
                    }
                    if ($roles&(SITE_ADMIN | PROJECT_OFFICER | NGO_ADMIN | NGO_PROJECT_OFFICER)) {
                        if (isset($post['deleteTask'])) {
                            $task_id = (int)$post['task_id'];
                            $result = LibAPI\PDOWrapper::call('is_task_in_project', "$project_id,$task_id");
                            if ($result[0]['result']) LibAPI\PDOWrapper::call('deleteTask', "$task_id");
                            error_log("deleteTask(): $task_id BY $user_id");
                            return $response;
                        }
                        if (isset($post['cancelled'])) {
                            $task_id = (int)$post['task_id'];
                            $comment = ($post['cancelled'] == 1) ? $post['cancel_task'] . ' - ' . $post['reason'] : 'Uncancelled';
                            $cancelled = $post['cancelled'] ? 1 : 0;
                            $result = LibAPI\PDOWrapper::call('is_task_in_project', "$project_id,$task_id");
                            $number = 0;
                            $userDao = new DAO\UserDao();
                            if ($result[0]['result']) $number = $userDao->propagate_cancelled($cancelled, $memsource_project, $task_id, $comment, empty($post['cancel_selected_only']) ? 1 : 0);
                            error_log("$number Tasks Marked Cancelled($cancelled) by $user_id, ID: $task_id");
                            $response->getBody()->write(json_encode(['number'=> $number]));
                            return $response->withHeader('Content-Type', 'application/json');
                        }
                    }
                    $get_payment_status_for_project = [];

                    $result = LibAPI\PDOWrapper::call('userSubscribedToProject', "$user_id,$project_id");
                    $userSubscribedToProject = $result[0]['result'];
                    $taskMetaData = [];
                    $project_tasks = LibAPI\PDOWrapper::call('getTask', "null,$project_id,null,null,null,null,null,null,null,null,null,null,null,null");
                    $translations_not_all_complete = $projectDao->identify_claimed_but_not_yet_in_progress($project_id);
                    $taskLanguageMap = [];
                    if (!empty($project_tasks)) {
                        $get_payment_status_for_project = $taskDao->get_payment_status_for_project($project_id);
                        foreach ($project_tasks as $task) {
                            $task_obj = Common\Lib\ModelFactory::buildModel('Task', $task);
                            $task['target_language_and_country'] = Lib\TemplateHelper::getLanguageAndCountry($task_obj->getTargetLocale());
                            $task_id = $task['id'];
                            if (!empty($translations_not_all_complete[$task_id])) $task['taskStatus'] = Common\Enums\TaskStatusEnum::CLAIMED;
                            $taskLanguageMap[$task['targetLanguageCode'] . ',' . $task['targetCountryCode']][] = $task;
                            $metaData = [];
                            $result = LibAPI\PDOWrapper::call('userSubscribedToTask', "$user_id,$task_id");
                            if ($result[0]['result']) {
                                $metaData['tracking'] = true;
                                $userSubscribedToProject = 1; // For self service projects, $userSubscribedToProject will not have been set (other projects are not initially tracked for creator)
                            } else {
                                $metaData['tracking'] = false;
                            }
                            $taskMetaData[$task_id] = $metaData;
                        }
                    } else $project_tasks = [];

                    $creator = $taskDao->get_creator($project_id, $memsource_project);
                    $pm = $creator['email'];
                    if (strpos($pm, '@translatorswithoutborders.org') === false && strpos($pm, '@clearglobal.org') === false) $pm = 'projects@translatorswithoutborders.org';

                    $data['roles'] = $roles;
                    $data['org_name'] = $projectDao->get_project_org_name($project_id);
                    $data['projectTasks'] = $project_tasks;
                    $data['taskMetaData'] = $taskMetaData;
                    $data['userSubscribedToProject'] = (int)$userSubscribedToProject;
                    $data['taskLanguageMap'] = $taskLanguageMap;
                    $data['imgCacheToken'] = time();
                    $p = new Common\Protobufs\Models\Project();
                    $p->setId($project['id']);
                    $p->setTitle($project['title']);
                    $data['discourse_slug'] = $projectDao->discourse_parameterize($p);
                    $data['pm'] = $pm;
                    $data['project'] = $project;
                    $data['get_payment_status_for_project'] = $get_payment_status_for_project;
                    $data['users_who_claimed'] = $projectDao->get_users_who_claimed($project_id);
                    $data['ngo_linguists_by_language_pair'] = $projectDao->get_language_pairs_with_ngo_linguists($project_id);
                    $data['source_language_and_country'] = Lib\TemplateHelper::getLanguageAndCountry($project_obj->getSourceLocale());

                    $image_list = glob(Common\Lib\Settings::get('files.upload_path') . "proj-$project_id/image/image.*");
                    if (!empty($image_list)) $data['image'] = base64_encode(file_get_contents($image_list[0]));
                } else $data = [];
            }
        } else $data = [];
        $response->getBody()->write(json_encode($data));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function change_owner(Request $request, Response $response, $args)
    {
        global $app, $template_data;
        $project_id = (int)$args['project_id'];

        $projectDao = new DAO\ProjectDao();
        $adminDao = new DAO\AdminDao();

        $sesskey = Common\Lib\UserSession::getCSRFKey();

        $error = '';
        if ($request->getMethod() === 'POST' && sizeof($request->getParsedBody()) > 1) {
            $post = $request->getParsedBody();
            if ($fail_CSRF = Common\Lib\UserSession::checkCSRFKey($post, 'change_owner')) return $response->withStatus(302)->withHeader('Location', $fail_CSRF);

            if (!($error = $projectDao->change_owner($project_id, $post['owner_id']))) {
                UserRouteHandler::flashNow('success', '');
            } else {
                UserRouteHandler::flashNow('error', $error);
            }
        }
        if ($error) $template_data = array_merge($template_data, ['error' => $error]);
        $template_data = array_merge($template_data, ['project_id' => $project_id, 'admin_list' => $adminDao->getSiteAdmins(), 'sesskey' => $sesskey]);
        return UserRouteHandler::render('project/change_owner.tpl', $response);
    }

    public function projectAlter(Request $request, Response $response, $args)
    {
        global $app, $template_data;
        $project_id = (int)$args['project_id'];
        $user_id = Common\Lib\UserSession::getCurrentUserID();

        $projectDao = new DAO\ProjectDao();
        $taskDao    = new DAO\TaskDao();

        if (empty($_SESSION['SESSION_CSRF_KEY'])) {
            $_SESSION['SESSION_CSRF_KEY'] = $this->random_string(10);
        }
        $sesskey = $_SESSION['SESSION_CSRF_KEY']; // This is a check against CSRF (Posts should come back with same sesskey)

        $project = $projectDao->getProject($project_id);
        if (empty($project)) {
            UserRouteHandler::flash('error', 'That project does not exist!');
            return $response->withStatus(302)->withHeader('Location', $app->getRouteCollector()->getRouteParser()->urlFor('home'));
        }

        $memsource_project = $projectDao->get_memsource_project($project_id);

        if ($post = $request->getParsedBody()) {
            if (empty($post['sesskey']) || $post['sesskey'] !== $sesskey
                    || empty($post['project_title']) || empty($post['project_description']) || empty($post['project_impact'])
                    || empty($post['project_deadline'])
                    || !preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $post['project_deadline'])) {
                // Note the deadline date validation above is only partial (these checks have been done more rigorously on client size, if that is to be trusted)
                UserRouteHandler::flashNow('error', sprintf(Lib\Localisation::getTranslation('project_create_failed_to_create_project'), htmlspecialchars($post['project_title'], ENT_COMPAT, 'UTF-8')));
            } else {
                $sourceLocale = new Common\Protobufs\Models\Locale();

                $project->setTitle(mb_substr($post['project_title'], 0, 128));
                $project->setDescription($post['project_description']);
                $set_dateDue_in_memsource = $project->getDeadline() != $post['project_deadline'];
                $project->setDeadline($post['project_deadline']);
                $projectDao->queue_asana_project($project_id);
                $project->setImpact($post['project_impact']);
                $project->setReference($post['project_reference']);
                // Done by DAOupdateProjectWordCount(), which only saves it conditionally...
                // $project->setWordCount($post['wordCountInput']);

                $project->clearTag();
                if (!empty($post['tagList'])) {
                    $tagLabels = explode(' ', $post['tagList']);
                    foreach ($tagLabels as $tagLabel) {
                        $tagLabel = trim($tagLabel);
                        if (!empty($tagLabel)) {
                            $tag = new Common\Protobufs\Models\Tag();
                            $tag->setLabel($tagLabel);
                            $project->addTag($tag);
                        }
                    }
                }

                try {
                    error_log('projectAlter: ' . $project->getId());
                    $project = $projectDao->updateProjectDirectly($project);
                } catch (\Exception $e) {
                    $project = null;
                }
                if (empty($project) || $project->getId() <= 0) {
                    UserRouteHandler::flashNow('error', Lib\Localisation::getTranslation('project_create_title_conflict'));
                } else {
                    if (false) { // Code copied from Project Create
                    } else {
                        if (false) { // Code copied from Project Create
                        } else {
                            $image_failed = false;
                            if (!empty($_FILES['projectImageFile']['name'])) {
                                $projectImageFileName = $_FILES['projectImageFile']['name'];
                                $extensionStartIndex = strrpos($projectImageFileName, '.');
                                // Check that file has an extension
                                if ($extensionStartIndex > 0) {
                                    $extension = substr($projectImageFileName, $extensionStartIndex + 1);
                                    $extension = strtolower($extension);
                                    $projectImageFileName = substr($projectImageFileName, 0, $extensionStartIndex + 1) . $extension;

                                    // Check that the file extension is valid for an image
                                    if (!in_array($extension, explode(",", Common\Lib\Settings::get('projectImages.supported_formats')))) {
                                        $image_failed = true;
                                    }
                                } else {
                                    // File has no extension
                                    $image_failed = true;
                                }

                                if ($image_failed || !empty($_FILES['projectImageFile']['error']) || empty($_FILES['projectImageFile']['tmp_name'])
                                        ||(($data = file_get_contents($_FILES['projectImageFile']['tmp_name'])) === false)) {
                                    $image_failed = true;
                                } else {
                                    $imageMaxWidth  = Common\Lib\Settings::get('projectImages.max_width');
                                    $imageMaxHeight = Common\Lib\Settings::get('projectImages.max_height');
                                    list($width, $height) = getimagesize($_FILES['projectImageFile']['tmp_name']);

                                    if (empty($width) || empty($height) || (($width <= $imageMaxWidth) && ($height <= $imageMaxHeight))) {
                                        try {
                                            $projectDao->saveProjectImageFile($project, $user_id, $projectImageFileName, $data);
                                            $success = true;
                                        } catch (\Exception $e) {
                                            $success = false;
                                        }
                                    } else { // Resize the image
                                        $ratio = min($imageMaxWidth / $width, $imageMaxHeight / $height);
                                        $newWidth  = floor($width * $ratio);
                                        $newHeight = floor($height * $ratio);

                                        $img = '';
                                        if ($extension == 'gif') {
                                            $img = imagecreatefromgif($_FILES['projectImageFile']['tmp_name']);
                                            $projectImageFileName = substr($projectImageFileName, 0, $extensionStartIndex + 1) . 'jpg';
                                        } elseif ($extension == 'png') {
                                            $img = imagecreatefrompng($_FILES['projectImageFile']['tmp_name']);
                                            $projectImageFileName = substr($projectImageFileName, 0, $extensionStartIndex + 1) . 'jpg';
                                        } else {
                                            $img = imagecreatefromjpeg($_FILES['projectImageFile']['tmp_name']);
                                        }

                                        $tci = imagecreatetruecolor($newWidth, $newHeight);
                                        if (!empty($img) && $tci !== false) {
                                            if (imagecopyresampled($tci, $img, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height)) {
                                                imagejpeg($tci, $_FILES['projectImageFile']['tmp_name'], 100); // Overwrite
                                                // If we did not get this far, give up and use the un-resized image
                                            }
                                        }

                                        $data = file_get_contents($_FILES['projectImageFile']['tmp_name']);
                                        if ($data !== false) {
                                            try {
                                                $projectDao->saveProjectImageFile($project, $user_id, $projectImageFileName, $data);
                                                $success = true;
                                            } catch (\Exception $e) {
                                                $success = false;
                                            }
                                        } else {
                                            $success = false;
                                        }
                                    }
                                    if (!$success) {
                                        $image_failed = true;
                                    }
                                }
                            }
                            if ($image_failed) {
                                UserRouteHandler::flashNow('error', sprintf(Lib\Localisation::getTranslation('project_create_failed_upload_image'), htmlspecialchars($_FILES['projectImageFile']['name'], ENT_COMPAT, 'UTF-8')));
                            } else {
                                // Continue here whether there is, or is not, an image file uploaded as long as there was not an explicit failure
                                try {
                                     if ($set_dateDue_in_memsource) $projectDao->set_dateDue_in_memsource_for_project($memsource_project, $post['project_deadline']);

                                     if (!empty($post['project_hubspot']) && is_numeric($post['project_hubspot']) && ($post['project_hubspot'] = (int)$post['project_hubspot']) > 1) {
                                         if ($post['project_hubspot'] != $taskDao->get_project_complete_date($project_id)['deal_id']) $taskDao->update_project_deal_id($project_id, $post['project_hubspot']);
                                         if ($taskDao->update_hubspot_deals($post['project_hubspot']) != 1) UserRouteHandler::flash('error', 'Deal ID not found in HubSpot table');
                                     }
                                     if (!empty($post['project_allocated_budget']) && is_numeric($post['project_allocated_budget']) && $post['project_allocated_budget'] > 0) {
                                         if ($post['project_allocated_budget'] != $taskDao->get_project_complete_date($project_id)['allocated_budget']) $taskDao->update_project_allocated_budget($project_id, $post['project_allocated_budget']);
                                     }
                                     if (!empty($post['purchase_requisition'])) $post['purchase_requisition'] = trim($post['purchase_requisition']);
                                     if (!empty($post['purchase_requisition']) && $post['purchase_requisition'] != $taskDao->get_project_complete_date($project_id)['purchase_requisition']) {
                                         $taskDao->update_project_purchase_requisition($project_id, $post['purchase_requisition']);
                                     }
                                     return $response->withStatus(302)->withHeader('Location', $app->getRouteCollector()->getRouteParser()->urlFor('project-view', array('project_id' => $project->getId())));
                                } catch (\Exception $e) { // redirect throws \Slim\Exception\Stop
                                }
                            }
                        }
                    }
                }
            }
        }

        $langDao = new DAO\LanguageDao();
        $languages = $langDao->getLanguages();
        $countryDao = new DAO\CountryDao();
        $countries = $countryDao->getCountries();

        $month_list = array(
            1 => Lib\Localisation::getTranslation('common_january'),
            2 => Lib\Localisation::getTranslation('common_february'),
            3 => Lib\Localisation::getTranslation('common_march'),
            4 => Lib\Localisation::getTranslation('common_april'),
            5 => Lib\Localisation::getTranslation('common_may'),
            6 => Lib\Localisation::getTranslation('common_june'),
            7 => Lib\Localisation::getTranslation('common_july'),
            8 => Lib\Localisation::getTranslation('common_august'),
            9 => Lib\Localisation::getTranslation('common_september'),
            10 => Lib\Localisation::getTranslation('common_october'),
            11 => Lib\Localisation::getTranslation('common_november'),
            12 => Lib\Localisation::getTranslation('common_december'),
        );
        $hour_list = array();
        for ($i = 0; $i < 24; $i++) {
            $hour_list[$i] = $i;
        }
        $minute_list = array();
        $minutei = (int)date('Y');
        for ($i = 0; $i < 60; $i++) {
            $minute_list[$i] = $i;
        }

        $project = $projectDao->getProject($project_id);
        $deadline = $project->getDeadline();
        $selected_year   = (int)substr($deadline,  0, 4);
        $year_list = [];
        $yeari = (int)date('Y');
        if ($selected_year < $yeari) $year_list[$selected_year] = $selected_year;
        for ($i = 0; $i < 10; $i++) {
            $year_list[$yeari] = $yeari;
            $yeari++;
        }
        $selected_month  = (int)substr($deadline,  5, 2);
        $selected_day    = (int)substr($deadline,  8, 2);
        $selected_hour   = (int)substr($deadline, 11, 2); // These are UTC, they will be recalculated to local time by JavaScript (we do not what the local time zone is)
        $selected_minute = (int)substr($deadline, 14, 2);
        $deadline_timestamp = gmmktime($selected_hour, $selected_minute, 0, $selected_month, $selected_day, $selected_year);

        $sourceLocale = $project->getSourceLocale();
        $sourceCountrySelectCode  = $sourceLocale->getCountryCode();
        $sourceLanguageSelectCode = $sourceLocale->getLanguageCode();

        $project_tags_list = '';
        try {
            $project_tags = $projectDao->getProjectTags($project_id);
            if (!empty($project_tags)) {
                $separator = '';
                foreach ($project_tags as $project_tag) {
                    $project_tags_list .= $separator . $project_tag->getLabel();
                    $separator = ' ';
                }
            }
        } catch (\Exception $e) {
        }

        $adminDao = new DAO\AdminDao();
        $roles = $adminDao->get_roles($user_id, $project->getOrganisationId());

        $extraScripts  = "<script type=\"text/javascript\" src=\"{$app->getRouteCollector()->getRouteParser()->urlFor("home")}ui/js/Parameters.js\"></script>";
        $extraScripts .= "<script type=\"text/javascript\" src=\"{$app->getRouteCollector()->getRouteParser()->urlFor("home")}ui/js/ProjectAlter3.js\"></script>";
        $extraScripts .= '<script src="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.js"></script>';

        $template_data = array_merge($template_data, array(
            "siteLocation"          => Common\Lib\Settings::get('site.location'),
            "siteAPI"               => Common\Lib\Settings::get('site.api'),
            "maxFileSize"           => Lib\TemplateHelper::maxFileSizeBytes(),
            "imageMaxFileSize"      => Common\Lib\Settings::get('projectImages.max_image_size'),
            "supportedImageFormats" => Common\Lib\Settings::get('projectImages.supported_formats'),
            "project"        => $project,
            "project_tags"   => $project_tags_list,
            "project_id"     => $project_id,
            "org_id"         => $project->getOrganisationId(),
            "user_id"        => $user_id,
            "extra_scripts"  => $extraScripts,
            'deadline_timestamp' => $deadline_timestamp,
            'selected_day'   => $selected_day,
            'month_list'     => $month_list,
            'selected_month' => $selected_month,
            'year_list'      => $year_list,
            'selected_year'  => $selected_year,
            'hour_list'      => $hour_list,
            'selected_hour'  => $selected_hour,
            'minute_list'    => $minute_list,
            'selected_minute'=> $selected_minute,
            'languages'      => $languages,
            'countries'      => $countries,
            'sourceLanguageSelectCode' => $sourceLanguageSelectCode,
            'sourceCountrySelectCode'  => $sourceCountrySelectCode,
            'roles'             => $roles,
            'enter_analyse_url' => 0,
            'memsource_project' => $memsource_project,
            'project_complete_date' => $taskDao->get_project_complete_date($project_id),
            'sesskey'        => $sesskey,
        ));

        return UserRouteHandler::render("project/project.alter.tpl", $response);
    }

    public function t_project_alter(Request $request, Response $response, $args)
    {
        $project_id = (int)$args['project_id'];

        $projectDao = new DAO\ProjectDao();

        $result = LibAPI\PDOWrapper::call('getProject', "$project_id,null,null,null,null,null,null,null,null,null,null,null,null");
        if (!empty($result)) {
            $project = $result[0];
            $org_id = $project['organisationId'];

            if ($data = UserRouteHandler::t_validate($org_id)) {
                $user_id = $data['user']['id'];

                $memsource_project = $projectDao->get_memsource_project($project_id);

                if ($post = $request->getParsedBody()) {

                    if (isset($post['delete_image'])) {
                        $files = glob(Common\Lib\Settings::get('files.upload_path') . "proj-$project_id/image/image.*");
                        if (!empty($files)) {
                            $file = $files[0];
                            $name = pathinfo($file, PATHINFO_FILENAME);
                            $ext = pathinfo($file, PATHINFO_EXTENSION);
                            $dir = pathinfo($file, PATHINFO_DIRNAME);
                            $date = date('-d-m-Y-h-i-s-a', time());
                            rename($file, "$dir/$name$date.$ext");
                            $project['imageUploaded'] = 0;
                            $project['imageApproved'] = 0;
                            $projectDao->update_project_directly($project);

                            LibAPI\PDOWrapper::call('insert_queue_request', "3,30,0,0,0,$project_id,0,0,''"); // ProjectImageRemovedEmail
                        }
                        return $response;
                    }

                    if (empty($post['project_title']) || empty($post['project_description']) || empty($post['project_impact']) || empty($post['project_deadline']) || !preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $post['project_deadline'])) {
                        $response->getBody()->write(json_encode(['error' => 'Missing fields or bad date']));
                        return $response->withHeader('Content-Type', 'application/json');
                    }
                    $set_dateDue_in_memsource = $project['deadline'] != $post['project_deadline'];
                    $projectDao->queue_asana_project($project_id);

                    $project['title'] = mb_substr($post['project_title'], 0, 128);
                    $project['description'] = $post['project_description'];
                    $project['impact'] = $post['project_impact'];
                    $project['deadline'] = $post['project_deadline'];
                    $project['reference'] = $post['project_reference'];
                    error_log("UPDATED NGO ($org_id, $user_id) Project: $project_id, {$post['project_title']}");
                    $projectDao->update_project_directly($project);

                    $image_failed = false;
                    if (!empty($_FILES['projectImageFile']['name'])) {
                        $filename = $_FILES['projectImageFile']['name'];
                        $ext_index = strrpos($filename, '.');
                        $ext = substr($filename, $ext_index + 1);
                        $ext = strtolower($ext);
                        $filename = substr($filename, 0, $ext_index + 1) . $ext;

                        if ($ext_index <= 0 || !in_array($ext, explode(',', Common\Lib\Settings::get('projectImages.supported_formats'))) || !empty($_FILES['projectImageFile']['error']) || empty($_FILES['projectImageFile']['tmp_name']) ||(($image = file_get_contents($_FILES['projectImageFile']['tmp_name'])) === false)) {
                            $image_failed = true;
                        } else {
                            $imageMaxWidth  = Common\Lib\Settings::get('projectImages.max_width');
                            $imageMaxHeight = Common\Lib\Settings::get('projectImages.max_height');
                            list($width, $height) = getimagesize($_FILES['projectImageFile']['tmp_name']);

                            if (empty($width) || empty($height) || (($width <= $imageMaxWidth) && ($height <= $imageMaxHeight))) {
                                $projectDao->save_image($project_id, $filename, $image);
                                $success = true;
                            } else { // Resize the image
                                $ratio = min($imageMaxWidth / $width, $imageMaxHeight / $height);
                                $newWidth  = floor($width * $ratio);
                                $newHeight = floor($height * $ratio);

                                if ($ext == 'png') {
                                    $img = imagecreatefrompng($_FILES['projectImageFile']['tmp_name']);
                                    $filename = substr($filename, 0, $ext_index + 1) . 'jpg';
                                } else {
                                    $img = imagecreatefromjpeg($_FILES['projectImageFile']['tmp_name']);
                                }

                                $tci = imagecreatetruecolor($newWidth, $newHeight);
                                if (!empty($img) && $tci !== false) {
                                    if (imagecopyresampled($tci, $img, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height)) {
                                        imagejpeg($tci, $_FILES['projectImageFile']['tmp_name'], 100); // Overwrite
                                        // If we did not get this far, give up and use the un-resized image
                                    }
                                }

                                $success = false;
                                $image = file_get_contents($_FILES['projectImageFile']['tmp_name']);
                                if ($image !== false) {
                                    $projectDao->save_image($project_id, $filename, $image);
                                    $success = true;
                                }
                            }
                            if (!$success) $image_failed = true;
                        }
                    }
                    if ($image_failed) {
                        $response->getBody()->write(json_encode(['error' => 'Project image failed to upload']));
                        return $response->withHeader('Content-Type', 'application/json');
                    }

                    if ($set_dateDue_in_memsource) $projectDao->set_dateDue_in_memsource_for_project($memsource_project, $post['project_deadline']);

                    $response->getBody()->write(json_encode(['project_id' => $project_id]));
                    return $response->withHeader('Content-Type', 'application/json');
                }
                $data['project'] = $project;
                $image_list = glob(Common\Lib\Settings::get('files.upload_path') . "proj-$project_id/image/image.*");
                if (!empty($image_list)) $data['image'] = base64_encode(file_get_contents($image_list[0]));
            }
        } else $data = [];
        $response->getBody()->write(json_encode($data));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function projectCreate(Request $request, Response $response, $args)
    {
        global $app, $template_data;
        $org_id = (int)$args['org_id'];

        $user_id = Common\Lib\UserSession::getCurrentUserID();

        $adminDao = new DAO\AdminDao();
        $projectDao = new DAO\ProjectDao();
        $orgDao = new DAO\OrganisationDao();
        $taskDao = new DAO\TaskDao();
        $userDao = new DAO\UserDao();

        $allowed = 1;
        if (!($adminDao->get_roles($user_id, $org_id)&(SITE_ADMIN | PROJECT_OFFICER | VOLUNTEER_PO | COMMUNITY_OFFICER)) && !$projectDao->get_entitlement_remaining($org_id, 0)) $allowed = 0;

        if (empty($_SESSION['SESSION_CSRF_KEY'])) {
            $_SESSION['SESSION_CSRF_KEY'] = $this->random_string(10);
        }
        $sesskey = $_SESSION['SESSION_CSRF_KEY']; // This is a check against CSRF (Posts should come back with same sesskey)

        $create_memsource = 1; // This org uses memsource
        $create_katong = $projectDao->get_katong_for_org($org_id); // ... or Katong instead of Phrase (set by a site admin on the organisation page)

        if ($post = $request->getParsedBody()) {
            if (empty($post['sesskey']) || $post['sesskey'] !== $sesskey
                    || empty($post['project_title']) || empty($post['project_description']) || empty($post['project_impact'])
                    || empty($post['sourceLanguageSelect']) || empty($post['project_deadline'])
                    || !preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $post['project_deadline'])
                    ) {
                // Note the deadline date validation above is only partial (these checks have been done more rigorously on client size, if that is to be trusted)
                UserRouteHandler::flashNow('error', sprintf(Lib\Localisation::getTranslation('project_create_failed_to_create_project'), htmlspecialchars($post['project_title'], ENT_COMPAT, 'UTF-8')));
            } else {
                $sourceLocale = new Common\Protobufs\Models\Locale();
                $project = new Common\Protobufs\Models\Project();

                $project->setTitle(mb_substr($post['project_title'], 0, 128));
                $project->setDescription($post['project_description']);
                $project->setDeadline($post['project_deadline']);
                $project->setImpact($post['project_impact']);
                $project->setReference($post['project_reference']);
                $project->setWordCount(1); // Code in taskInsertAndUpdate() does not support 0, so use 1 as placeholder

                list($trommons_source_language_code, $trommons_source_country_code) = $projectDao->convert_selection_to_language_country($post['sourceLanguageSelect']);
                $sourceLocale->setCountryCode($trommons_source_country_code);
                $sourceLocale->setLanguageCode($trommons_source_language_code);
                $project->setSourceLocale($sourceLocale);

                $project->setOrganisationId($org_id);
                $project->setCreatedTime(gmdate('Y-m-d H:i:s'));

                if (!empty($post['earthquake'])) {
                    $tag = new Common\Protobufs\Models\Tag();
                    $tag->setLabel('2023-turkeysyria');
                    $project->addTag($tag);
                }

                try {
                    $project = $projectDao->createProjectDirectly($project);
                    error_log('Created Project: ' . $post['project_title']);
                } catch (\Exception $e) {
                    $project = null;
                }
                if (empty($project) || $project->getId() <= 0) {
                    UserRouteHandler::flashNow('error', Lib\Localisation::getTranslation('project_create_title_conflict'));
                } else {
                    if (empty($_FILES['projectFile']['name']) || !empty($_FILES['projectFile']['error']) || empty($_FILES['projectFile']['tmp_name'])
                            || (($data = file_get_contents($_FILES['projectFile']['tmp_name'])) === false)) {
                        UserRouteHandler::flashNow('error', sprintf(Lib\Localisation::getTranslation('project_create_failed_upload_file'), Lib\Localisation::getTranslation('common_project'), htmlspecialchars($_FILES['projectFile']['name'], ENT_COMPAT, 'UTF-8')));
                        error_log('Project Upload Error: ' . $post['project_title']);
                        try {
                            $projectDao->deleteProject($project->getId());
                        } catch (\Exception $e) {
                        }
                    } else {
                        $success = true;
                        $projectFileName = $_FILES['projectFile']['name'];
                        $extensionStartIndex = strrpos($projectFileName, '.');
                        // Check that file has an extension
                        if ($extensionStartIndex > 0) {
                             $extension = substr($projectFileName, $extensionStartIndex + 1);
                             $extension = strtolower($extension);
                             $projectFileName = substr($projectFileName, 0, $extensionStartIndex + 1) . $extension;
                            if (!in_array($extension, $create_katong ? ['docx', 'xlsx', 'pptx', 'odt', 'txt', 'csv', 'zip'] : ['docx', 'xlsx', 'pptx', 'odt', 'txt', 'csv'])) { // Katong: a ZIP of those types, one job per file
                                error_log("Project File wrong extension $projectFileName ($user_id): " . $post['project_title']);
                                $success = false;
                            }
                        }
                        if ($success) {
                        try {
                            $projectDao->saveProjectFile($project, $user_id, $projectFileName, $data);
                            error_log("Project File Saved($user_id): " . $post['project_title']);
                            if ($create_katong) {
                                $memsource_project = $this->create_katong_project($post, $project, $projectFileName, $data, $user_id);
                                if (!$memsource_project) $success = false;
                            } elseif ($create_memsource) {
                                $memsource_project = $userDao->create_memsource_project($post, $project, $projectFileName, $data, $user_id);
                                if (!$memsource_project) $success = false;
                            } else $memsource_project = 0;
                        } catch (\Exception $e) {
                            error_log("Project File Save Error($user_id): " . $post['project_title'] . ' ' . $e->getMessage());
                            $success = false;
                        }
                        }
                        if (!$success) {
                            if ($this->katong_upload_error) UserRouteHandler::flashNow('error', htmlspecialchars($this->katong_upload_error, ENT_COMPAT, 'UTF-8'));
                            else UserRouteHandler::flashNow('error', 'File upload stopped by extension, only DOCX, XLSX, PPTX, ODT, TXT and CSV file types are allowed' . ($create_katong ? ' (or a ZIP file containing only those types).' : '.'));
                            try {
                                $projectDao->deleteProject($project->getId());
                            } catch (\Exception $e) {
                            }
                        } else {
                            $image_failed = false;
                            if (!empty($_FILES['projectImageFile']['name'])) {
                                $projectImageFileName = $_FILES['projectImageFile']['name'];
                                $extensionStartIndex = strrpos($projectImageFileName, '.');
                                // Check that file has an extension
                                if ($extensionStartIndex > 0) {
                                    $extension = substr($projectImageFileName, $extensionStartIndex + 1);
                                    $extension = strtolower($extension);
                                    $projectImageFileName = substr($projectImageFileName, 0, $extensionStartIndex + 1) . $extension;

                                    // Check that the file extension is valid for an image
                                    if (!in_array($extension, explode(",", Common\Lib\Settings::get('projectImages.supported_formats')))) {
                                        $image_failed = true;
                                    }
                                } else {
                                    // File has no extension
                                    $image_failed = true;
                                }

                                if ($image_failed || !empty($_FILES['projectImageFile']['error']) || empty($_FILES['projectImageFile']['tmp_name'])
                                        ||(($data = file_get_contents($_FILES['projectImageFile']['tmp_name'])) === false)) {
                                    $image_failed = true;
                                } else {
                                    $imageMaxWidth  = Common\Lib\Settings::get('projectImages.max_width');
                                    $imageMaxHeight = Common\Lib\Settings::get('projectImages.max_height');
                                    list($width, $height) = getimagesize($_FILES['projectImageFile']['tmp_name']);

                                    if (empty($width) || empty($height) || (($width <= $imageMaxWidth) && ($height <= $imageMaxHeight))) {
                                        try {
                                            $projectDao->saveProjectImageFile($project, $user_id, $projectImageFileName, $data);
                                            $success = true;
                                        } catch (\Exception $e) {
                                            $success = false;
                                        }
                                    } else { // Resize the image
                                        $ratio = min($imageMaxWidth / $width, $imageMaxHeight / $height);
                                        $newWidth  = floor($width * $ratio);
                                        $newHeight = floor($height * $ratio);

                                        $img = '';
                                        if ($extension == 'gif') {
                                            $img = imagecreatefromgif($_FILES['projectImageFile']['tmp_name']);
                                            $projectImageFileName = substr($projectImageFileName, 0, $extensionStartIndex + 1) . 'jpg';
                                        } elseif ($extension == 'png') {
                                            $img = imagecreatefrompng($_FILES['projectImageFile']['tmp_name']);
                                            $projectImageFileName = substr($projectImageFileName, 0, $extensionStartIndex + 1) . 'jpg';
                                        } else {
                                            $img = imagecreatefromjpeg($_FILES['projectImageFile']['tmp_name']);
                                        }

                                        $tci = imagecreatetruecolor($newWidth, $newHeight);
                                        if (!empty($img) && $tci !== false) {
                                            if (imagecopyresampled($tci, $img, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height)) {
                                                imagejpeg($tci, $_FILES['projectImageFile']['tmp_name'], 100); // Overwrite
                                                // If we did not get this far, give up and use the un-resized image
                                            }
                                        }

                                        $data = file_get_contents($_FILES['projectImageFile']['tmp_name']);
                                        if ($data !== false) {
                                            try {
                                                $projectDao->saveProjectImageFile($project, $user_id, $projectImageFileName, $data);
                                                $success = true;
                                            } catch (\Exception $e) {
                                                $success = false;
                                            }
                                        } else {
                                            $success = false;
                                        }
                                    }
                                    if (!$success) {
                                        $image_failed = true;
                                    }
                                }
                            } else { // If no image uploaded, copy an old one
                                if ($old_project_id = $projectDao->get_project_id_for_latest_org_image($org_id)) {
                                    $image_files = glob(Common\Lib\Settings::get('files.upload_path') . "proj-$old_project_id/image/image.*");
                                    if (!empty($image_files)) {
                                        $image_file = $image_files[0];
                                        $project_id = $project->getId();
                                        $destination = Common\Lib\Settings::get('files.upload_path') . "proj-$project_id/image";
                                        mkdir($destination, 0755);
                                        $ext = pathinfo($image_file, PATHINFO_EXTENSION);
                                        copy($image_file, "$destination/image.$ext");
                                        $projectDao->set_uploaded_approved($project_id);
                                    }
                                }
                            }
                            if ($image_failed) {
                                UserRouteHandler::flashNow('error', sprintf(Lib\Localisation::getTranslation('project_create_failed_upload_image'), htmlspecialchars($_FILES['projectImageFile']['name'], ENT_COMPAT, 'UTF-8')));
                                try {
                                    $projectDao->deleteProject($project->getId());
                                } catch (\Exception $e) {
                                }
                            } else {
                                // Continue here whether there is, or is not, an image file uploaded as long as there was not an explicit failure
                                    try {
                                        $target_languages = '';
                                        $targetCount = 0;
                                        $ngo_list = [];
                                        if (!empty($post["target_language_$targetCount"])) {
                                            list($trommons_language_code, $trommons_country_code) = $projectDao->convert_selection_to_language_country($post["target_language_$targetCount"]);
                                            $target_languages = $trommons_language_code . '-' . $trommons_country_code;

                                            if (!empty($post["translation_sourcing_$targetCount"])) $ngo_list[] = '"' . $post['sourceLanguageSelect'] . '|' . $post["target_language_$targetCount"] . '|2"';
                                            if (!empty($post["revision_sourcing_$targetCount"]))    $ngo_list[] = '"' . $post['sourceLanguageSelect'] . '|' . $post["target_language_$targetCount"] . '|3"';
                                        }
                                        $targetCount++;
                                        while (!empty($post["target_language_$targetCount"])) {
                                            list($trommons_language_code, $trommons_country_code) = $projectDao->convert_selection_to_language_country($post["target_language_$targetCount"]);
                                            $target_languages .= ',' . $trommons_language_code . '-' . $trommons_country_code;

                                            if (!empty($post["translation_sourcing_$targetCount"])) $ngo_list[] = '"' . $post['sourceLanguageSelect'] . '|' . $post["target_language_$targetCount"] . '|2"';
                                            if (!empty($post["revision_sourcing_$targetCount"]))    $ngo_list[] = '"' . $post['sourceLanguageSelect'] . '|' . $post["target_language_$targetCount"] . '|3"';
                                            $targetCount++;
                                        }

                                        if (!empty($ngo_list)) $projectDao->update_project_restriction_JSON($project->getId(), !empty($post['incremental_sourcing']) ? 1 : 0, '[' . implode(',', $ngo_list) . ']');

                                        // Create a topic in the Community forum (Discourse)
                                        error_log('projectCreate create_discourse_topic(' . $project->getId() . ", $target_languages)");
                                        try {
                                           $this->create_discourse_topic($project->getId(), $target_languages, 0, !empty($post['earthquake']), empty($memsource_project['memsource_project_uid']) ? '' : $memsource_project['memsource_project_uid']);
                                        } catch (\Exception $e) {
                                            error_log('projectCreate create_discourse_topic Exception: ' . $e->getMessage());
                                        }
                                        try {
                                            UserRouteHandler::flash('success', 'It may take a while for all Tasks to appear below, please refresh the page until they all appear');
                                            return $response->withStatus(302)->withHeader('Location', $app->getRouteCollector()->getRouteParser()->urlFor('project-view', array('project_id' => $project->getId())));
                                        } catch (\Exception $e) { // redirect throws \Slim\Exception\Stop
                                        }
                                    } catch (\Exception $e) {
                                        UserRouteHandler::flashNow('error', sprintf(Lib\Localisation::getTranslation('project_create_failed_upload_file'), Lib\Localisation::getTranslation('common_project'), htmlspecialchars($_FILES['projectFile']['name'], ENT_COMPAT, 'UTF-8')));
                                        try {
                                            error_log('projectCreate deleteProject(' . $project->getId() . ")");
                                            $projectDao->deleteProject($project->getId());
                                        } catch (\Exception $e) {
                                        }
                                    }
                            }
                        }
                    }
                }
            }
        }

        $month_list = array(
            1 => Lib\Localisation::getTranslation('common_january'),
            2 => Lib\Localisation::getTranslation('common_february'),
            3 => Lib\Localisation::getTranslation('common_march'),
            4 => Lib\Localisation::getTranslation('common_april'),
            5 => Lib\Localisation::getTranslation('common_may'),
            6 => Lib\Localisation::getTranslation('common_june'),
            7 => Lib\Localisation::getTranslation('common_july'),
            8 => Lib\Localisation::getTranslation('common_august'),
            9 => Lib\Localisation::getTranslation('common_september'),
            10 => Lib\Localisation::getTranslation('common_october'),
            11 => Lib\Localisation::getTranslation('common_november'),
            12 => Lib\Localisation::getTranslation('common_december'),
        );

        $year_list = array();
        $yeari = (int)date('Y');
        for ($i = 0; $i < 10; $i++) {
            $year_list[$yeari] = $yeari;
            $yeari++;
        }
        $hour_list = array();
        for ($i = 0; $i < 24; $i++) {
            $hour_list[$i] = $i;
        }
        $minute_list = array();
        $minutei = (int)date('Y');
        for ($i = 0; $i < 60; $i++) {
            $minute_list[$i] = $i;
        }
        $week = strtotime('+1 week');
        $selected_year   = (int)date('Y', $week);
        $selected_month  = (int)date('n', $week);
        $selected_day    = (int)date('j', $week);
        $selected_hour   = (int)date('G', $week); // These are UTC, they will be recalculated to local time by JavaScript (we do not know what the local time zone is)
        $selected_minute = 0;
        $deadline_timestamp = gmmktime($selected_hour, $selected_minute, 0, $selected_month, $selected_day, $selected_year);

        $extraScripts  = "<script type=\"text/javascript\" src=\"{$app->getRouteCollector()->getRouteParser()->urlFor("home")}ui/js/Parameters.js\"></script>";
        $extraScripts .= "<script type=\"text/javascript\" src=\"{$app->getRouteCollector()->getRouteParser()->urlFor("home")}ui/js/ProjectCreate15.js\"></script>";

        $template_data = array_merge($template_data, array(
            "siteLocation"          => Common\Lib\Settings::get('site.location'),
            "siteAPI"               => Common\Lib\Settings::get('site.api'),
            "maxFileSize"           => Lib\TemplateHelper::maxFileSizeBytes(),
            "imageMaxFileSize"      => Common\Lib\Settings::get('projectImages.max_image_size'),
            "supportedImageFormats" => Common\Lib\Settings::get('projectImages.supported_formats'),
            "org_id"         => $org_id,
            "user_id"        => $user_id,
            "extra_scripts"  => $extraScripts,
            'extra_styles'   => "<link rel=\"stylesheet\" href=\"{$app->getRouteCollector()->getRouteParser()->urlFor("home")}resources/css/project_create_styles.css\" />",
            'deadline_timestamp' => $deadline_timestamp,
            'selected_day'   => $selected_day,
            'month_list'     => $month_list,
            'selected_month' => $selected_month,
            'year_list'      => $year_list,
            'selected_year'  => $selected_year,
            'hour_list'      => $hour_list,
            'selected_hour'  => $selected_hour,
            'minute_list'    => $minute_list,
            'selected_minute'=> $selected_minute,
            'create_memsource'=> $create_memsource,
            'create_katong'  => $create_katong,
            'languages'      => $projectDao->generate_language_selection($create_memsource),
            'ngo_linguists_by_language_pair' => $projectDao->ngo_linguists_by_language_pair($org_id),
            'roles'          => $adminDao->get_roles($user_id, $org_id),
            'sesskey'        => $sesskey,
            'template1'      => '{"source": "en-GB", "targets": ["zh-CN", "zh-TW", "th-TH", "vi-VN", "id-ID", "tl-PH", "ko-KR", "ja-JP", "ms-MY", "my-MM", "hi-IN", "bn-IN"]}',
            'template2'      => '{"source": "en-GB", "targets": ["ar-SA", "hi-IN", "swh-KE", "fr-FR", "es-49", "pt-BR"]}',
            'allowed'        => $allowed,
        ));
        return UserRouteHandler::render("project/project.create.tpl", $response);
    }

    public function t_project_create(Request $request, Response $response, $args)
    {
        $org_id = (int)$args['org_id'];

        $userDao = new DAO\UserDao();
        $projectDao = new DAO\ProjectDao();

        if ($data = UserRouteHandler::t_validate($org_id)) {
            $user_id = $data['user']['id'];

            if ($post = $request->getParsedBody()) {
                if (empty($post['project_title']) || empty($post['project_description']) || empty($post['project_impact']) || empty($post['sourceLanguageSelect']) || empty($post['project_deadline']) || !preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $post['project_deadline'])) {
                    $response->getBody()->write(json_encode(['error' => 'Missing fields or bad date']));
                    return $response->withHeader('Content-Type', 'application/json');
                }
                $sourceLocale = new Common\Protobufs\Models\Locale();
                $project = new Common\Protobufs\Models\Project();
                $project->setTitle(mb_substr($post['project_title'], 0, 128));
                $project->setDescription($post['project_description']);
                $project->setDeadline($post['project_deadline']);
                $project->setImpact($post['project_impact']);
                $project->setReference($post['project_reference']);
                $project->setWordCount(1); // Code in taskInsertAndUpdate() does not support 0, so use 1 as placeholder

                list($trommons_source_language_code, $trommons_source_country_code) = $projectDao->convert_selection_to_language_country($post['sourceLanguageSelect']);
                $sourceLocale->setCountryCode($trommons_source_country_code);
                $sourceLocale->setLanguageCode($trommons_source_language_code);
                $project->setSourceLocale($sourceLocale);

                $project->setOrganisationId($org_id);
                $project->setCreatedTime(gmdate('Y-m-d H:i:s'));

                $project = $projectDao->createProjectDirectly($project);
                $project_id = $project->getId();
                error_log("Created NGO ($org_id, $user_id) Project: $project_id, " . $post['project_title']);

                if (empty($_FILES['projectFile']['name']) || !empty($_FILES['projectFile']['error']) || empty($_FILES['projectFile']['tmp_name']) || (($file = file_get_contents($_FILES['projectFile']['tmp_name'])) === false)) {
                    error_log('Project file failed to upload');
                    LibAPI\PDOWrapper::call('deleteProject', "$project_id");
                    $response->getBody()->write(json_encode(['error' => 'Project file failed to upload']));
                    return $response->withHeader('Content-Type', 'application/json');
                }
                $filename = $_FILES['projectFile']['name'];
                $ext_index = strrpos($filename, '.');
                $ext = substr($filename, $ext_index + 1);
                $ext = strtolower($ext);
                $filename = substr($filename, 0, $ext_index + 1) . $ext;
                $allowed = $projectDao->get_katong_for_org($org_id) ? ['docx', 'xlsx', 'pptx', 'odt', 'txt', 'csv', 'zip'] : ['docx', 'xlsx', 'pptx', 'odt', 'txt', 'csv']; // Katong: a ZIP, one job per file
                if ($ext_index <= 0 || !in_array($ext, $allowed)) {
                    LibAPI\PDOWrapper::call('deleteProject', "$project_id");
                    $response->getBody()->write(json_encode(['error' => 'File extension not allowed']));
                    return $response->withHeader('Content-Type', 'application/json');
                }
                $destination = Common\Lib\Settings::get('files.upload_path') . "proj-$project_id/";
                if (!file_exists($destination)) mkdir($destination, 0755);
                $mimes = ['docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation', 'odt' => 'application/vnd.oasis.opendocument.text', 'csv' => 'text/csv'];
                $mime = !empty($mimes[$ext]) ? $mimes[$ext] : 'text/plain';
                LibAPI\PDOWrapper::call('addProjectFile', "$project_id,$user_id," . LibAPI\PDOWrapper::cleanseNullOrWrapStr($filename) . ',' . LibAPI\PDOWrapper::cleanseNullOrWrapStr($filename) . ",'$mime'");

                $dir_pointer = "files/proj-$project_id";
                $physical_pointer = "$dir_pointer/$filename";
                mkdir(Common\Lib\Settings::get('files.upload_path') . $dir_pointer, 0755);
                file_put_contents(Common\Lib\Settings::get('files.upload_path') . $physical_pointer, $file);
                error_log("Save path: $destination$filename");
                file_put_contents("$destination$filename", $physical_pointer);

                if ($projectDao->get_katong_for_org($org_id)) $memsource_project = $this->create_katong_project($post, $project, $filename, $file, $user_id);
                else                                          $memsource_project = $userDao->create_memsource_project($post, $project, $filename, $file, $user_id);
                if (!$memsource_project) {
                    LibAPI\PDOWrapper::call('deleteProject', "$project_id");
                    $response->getBody()->write(json_encode(['error' => $this->katong_upload_error ? $this->katong_upload_error : 'TMS project not created']));
                    return $response->withHeader('Content-Type', 'application/json');
                }
                $image_failed = false;
                if (!empty($_FILES['projectImageFile']['name'])) {
                    $filename = $_FILES['projectImageFile']['name'];
                    $ext_index = strrpos($filename, '.');
                    $ext = substr($filename, $ext_index + 1);
                    $ext = strtolower($ext);
                    $filename = substr($filename, 0, $ext_index + 1) . $ext;

                    if ($ext_index <= 0 || !in_array($ext, explode(',', Common\Lib\Settings::get('projectImages.supported_formats'))) || !empty($_FILES['projectImageFile']['error']) || empty($_FILES['projectImageFile']['tmp_name']) ||(($image = file_get_contents($_FILES['projectImageFile']['tmp_name'])) === false)) {
                        $image_failed = true;
                    } else {
                        $imageMaxWidth  = Common\Lib\Settings::get('projectImages.max_width');
                        $imageMaxHeight = Common\Lib\Settings::get('projectImages.max_height');
                        list($width, $height) = getimagesize($_FILES['projectImageFile']['tmp_name']);

                        if (empty($width) || empty($height) || (($width <= $imageMaxWidth) && ($height <= $imageMaxHeight))) {
                            $projectDao->save_image($project_id, $filename, $image);
                            $success = true;
                        } else { // Resize the image
                            $ratio = min($imageMaxWidth / $width, $imageMaxHeight / $height);
                            $newWidth  = floor($width * $ratio);
                            $newHeight = floor($height * $ratio);

                            if ($ext == 'png') {
                                $img = imagecreatefrompng($_FILES['projectImageFile']['tmp_name']);
                                $filename = substr($filename, 0, $ext_index + 1) . 'jpg';
                            } else {
                                $img = imagecreatefromjpeg($_FILES['projectImageFile']['tmp_name']);
                            }

                            $tci = imagecreatetruecolor($newWidth, $newHeight);
                            if (!empty($img) && $tci !== false) {
                                if (imagecopyresampled($tci, $img, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height)) {
                                    imagejpeg($tci, $_FILES['projectImageFile']['tmp_name'], 100); // Overwrite
                                    // If we did not get this far, give up and use the un-resized image
                                }
                            }

                            $success = false;
                            $image = file_get_contents($_FILES['projectImageFile']['tmp_name']);
                            if ($image !== false) {
                                $projectDao->save_image($project_id, $filename, $image);
                                $success = true;
                            }
                        }
                        if (!$success) $image_failed = true;
                    }
                } else { // If no image uploaded, copy an old one
                    if ($old_project_id = $projectDao->get_project_id_for_latest_org_image($org_id)) {
                        $images = glob(Common\Lib\Settings::get('files.upload_path') . "proj-$old_project_id/image/image.*");
                        if (!empty($images)) {
                            $name = $images[0];
                            $destination = Common\Lib\Settings::get('files.upload_path') . "proj-$project_id/image";
                            mkdir($destination, 0755);
                            $ext = pathinfo($name, PATHINFO_EXTENSION);
                            copy($name, "$destination/image.$ext");
                            $projectDao->set_uploaded_approved($project_id);
                        }
                    }
                }
                if ($image_failed) {
                    LibAPI\PDOWrapper::call('deleteProject', "$project_id");
                    $response->getBody()->write(json_encode(['error' => 'Project image failed to upload']));
                    return $response->withHeader('Content-Type', 'application/json');
                }
                // Continue here whether there is, or is not, an image file uploaded as long as there was not an explicit failure
                $target_languages = '';
                $targetCount = 0;
                $ngo_list = [];
                if (!empty($post["target_language_$targetCount"])) {
                    list($trommons_language_code, $trommons_country_code) = $projectDao->convert_selection_to_language_country($post["target_language_$targetCount"]);
                    $target_languages = $trommons_language_code . '-' . $trommons_country_code;

                    if (!empty($post["translation_sourcing_$targetCount"])) $ngo_list[] = '"' . $post['sourceLanguageSelect'] . '|' . $post["target_language_$targetCount"] . '|2"';
                    if (!empty($post["revision_sourcing_$targetCount"]))    $ngo_list[] = '"' . $post['sourceLanguageSelect'] . '|' . $post["target_language_$targetCount"] . '|3"';
                }
                $targetCount++;
                while (!empty($post["target_language_$targetCount"])) {
                    list($trommons_language_code, $trommons_country_code) = $projectDao->convert_selection_to_language_country($post["target_language_$targetCount"]);
                    $target_languages .= ',' . $trommons_language_code . '-' . $trommons_country_code;

                    if (!empty($post["translation_sourcing_$targetCount"])) $ngo_list[] = '"' . $post['sourceLanguageSelect'] . '|' . $post["target_language_$targetCount"] . '|2"';
                    if (!empty($post["revision_sourcing_$targetCount"]))    $ngo_list[] = '"' . $post['sourceLanguageSelect'] . '|' . $post["target_language_$targetCount"] . '|3"';
                    $targetCount++;
                }

                if (!empty($ngo_list)) $projectDao->update_project_restriction_JSON($project_id, !empty($post['incremental_sourcing']) ? 1 : 0, '[' . implode(',', $ngo_list) . ']');

                // Create a topic in the Community forum (Discourse)
                error_log("projectCreate create_discourse_topic($project_id, $target_languages)");
                $this->create_discourse_topic($project_id, $target_languages, 0, !empty($post['earthquake']), empty($memsource_project['memsource_project_uid']) ? '' : $memsource_project['memsource_project_uid']);

                $response->getBody()->write(json_encode(['project_id' => $project_id]));
                return $response->withHeader('Content-Type', 'application/json');
            }
            $data['languages'] = $projectDao->t_generate_language_selection();
            $data['ngo_linguists_by_language_pair'] = $projectDao->t_ngo_linguists_by_language_pair($org_id);
            $data['allowed'] = $projectDao->get_entitlement_remaining($org_id, 0) ? 1 : 0;
            $data['create_katong'] = $projectDao->get_katong_for_org($org_id);
        }
        $response->getBody()->write(json_encode($data));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function project_create_empty(Request $request, Response $response, $args)
    {
        global $app, $template_data;
        $org_id = (int)$args['org_id'];

        $user_id = Common\Lib\UserSession::getCurrentUserID();

        $adminDao = new DAO\AdminDao();
        $projectDao = new DAO\ProjectDao();
        $taskDao = new DAO\TaskDao();
        $userDao = new DAO\UserDao();

        $sesskey = Common\Lib\UserSession::getCSRFKey();

        if ($post = $request->getParsedBody()) {
            if ($fail_CSRF = Common\Lib\UserSession::checkCSRFKey($post, 'project_create_empty')) return $response->withStatus(302)->withHeader('Location', $fail_CSRF);

            if (empty($post['project_title']) || empty($post['project_description']) || empty($post['project_impact']) || empty($post['sourceLanguageSelect']) || empty($post['project_deadline']) ||
                !preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $post['project_deadline'])) {
                // Note the deadline date validation above is only partial (these checks have been done more rigorously on client size, if that is to be trusted)
                UserRouteHandler::flashNow('error', sprintf(Lib\Localisation::getTranslation('project_create_failed_to_create_project'), htmlspecialchars($post['project_title'], ENT_COMPAT, 'UTF-8')));
            } else {
                $sourceLocale = new Common\Protobufs\Models\Locale();
                $project = new Common\Protobufs\Models\Project();

                $project->setTitle(mb_substr($post['project_title'], 0, 128));
                $project->setDescription($post['project_description']);
                $project->setDeadline($post['project_deadline']);
                $project->setImpact($post['project_impact']);
                $project->setReference($post['project_reference']);
                $project->setWordCount(1); // Code in taskInsertAndUpdate() does not support 0, so use 1 as placeholder

                list($trommons_source_language_code, $trommons_source_country_code) = $projectDao->convert_selection_to_language_country($post['sourceLanguageSelect']);
                $sourceLocale->setCountryCode($trommons_source_country_code);
                $sourceLocale->setLanguageCode($trommons_source_language_code);
                $project->setSourceLocale($sourceLocale);

                $project->setOrganisationId($org_id);
                $project->setCreatedTime(gmdate('Y-m-d H:i:s'));

                if (!empty($post['earthquake'])) {
                    $tag = new Common\Protobufs\Models\Tag();
                    $tag->setLabel('2023-turkeysyria');
                    $project->addTag($tag);
                }

                try {
                    $project = $projectDao->createProjectDirectly($project);
                    error_log('Created Project Empty: ' . $post['project_title']);
                } catch (\Exception $e) {
                    $project = null;
                }
                if (empty($project) || $project->getId() <= 0) {
                    UserRouteHandler::flashNow('error', Lib\Localisation::getTranslation('project_create_title_conflict'));
                } else {
                    $project_id = $project->getId();
                    mkdir(Common\Lib\Settings::get("files.upload_path") . "proj-$project_id/", 0755);

                    $projectDao->set_memsource_project($project_id, $project_id, $project_id, $user_id, $user_id, ['', '', '', '', '', '', '', '', '', '', '', '']);
                    $projectDao->update_project_owner_id($project_id, $user_id, 2);
                    $memsource_project = $projectDao->get_memsource_project($project_id);

                    $image_failed = false;
                    if (!empty($_FILES['projectImageFile']['name'])) {
                        $projectImageFileName = $_FILES['projectImageFile']['name'];
                        $extensionStartIndex = strrpos($projectImageFileName, '.');
                        // Check that file has an extension
                        if ($extensionStartIndex > 0) {
                            $extension = substr($projectImageFileName, $extensionStartIndex + 1);
                            $extension = strtolower($extension);
                            $projectImageFileName = substr($projectImageFileName, 0, $extensionStartIndex + 1) . $extension;

                            // Check that the file extension is valid for an image
                            if (!in_array($extension, explode(",", Common\Lib\Settings::get('projectImages.supported_formats')))) {
                                $image_failed = true;
                            }
                        } else {
                            // File has no extension
                            $image_failed = true;
                        }

                        if ($image_failed || !empty($_FILES['projectImageFile']['error']) || empty($_FILES['projectImageFile']['tmp_name'])
                                ||(($data = file_get_contents($_FILES['projectImageFile']['tmp_name'])) === false)) {
                            $image_failed = true;
                        } else {
                            $imageMaxWidth  = Common\Lib\Settings::get('projectImages.max_width');
                            $imageMaxHeight = Common\Lib\Settings::get('projectImages.max_height');
                            list($width, $height) = getimagesize($_FILES['projectImageFile']['tmp_name']);

                            if (empty($width) || empty($height) || (($width <= $imageMaxWidth) && ($height <= $imageMaxHeight))) {
                                try {
                                    $projectDao->saveProjectImageFile($project, $user_id, $projectImageFileName, $data);
                                    $success = true;
                                } catch (\Exception $e) {
                                    $success = false;
                                }
                            } else { // Resize the image
                                $ratio = min($imageMaxWidth / $width, $imageMaxHeight / $height);
                                $newWidth  = floor($width * $ratio);
                                $newHeight = floor($height * $ratio);

                                $img = '';
                                if ($extension == 'gif') {
                                    $img = imagecreatefromgif($_FILES['projectImageFile']['tmp_name']);
                                    $projectImageFileName = substr($projectImageFileName, 0, $extensionStartIndex + 1) . 'jpg';
                                } elseif ($extension == 'png') {
                                    $img = imagecreatefrompng($_FILES['projectImageFile']['tmp_name']);
                                    $projectImageFileName = substr($projectImageFileName, 0, $extensionStartIndex + 1) . 'jpg';
                                } else {
                                    $img = imagecreatefromjpeg($_FILES['projectImageFile']['tmp_name']);
                                }

                                $tci = imagecreatetruecolor($newWidth, $newHeight);
                                if (!empty($img) && $tci !== false) {
                                    if (imagecopyresampled($tci, $img, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height)) {
                                        imagejpeg($tci, $_FILES['projectImageFile']['tmp_name'], 100); // Overwrite
                                        // If we did not get this far, give up and use the un-resized image
                                    }
                                }

                                $data = file_get_contents($_FILES['projectImageFile']['tmp_name']);
                                if ($data !== false) {
                                    try {
                                        $projectDao->saveProjectImageFile($project, $user_id, $projectImageFileName, $data);
                                        $success = true;
                                    } catch (\Exception $e) {
                                        $success = false;
                                    }
                                } else {
                                    $success = false;
                                }
                            }
                            if (!$success) {
                                $image_failed = true;
                            }
                        }
                    } else { // If no image uploaded, copy an old one
                        if ($old_project_id = $projectDao->get_project_id_for_latest_org_image($org_id)) {
                            $image_files = glob(Common\Lib\Settings::get('files.upload_path') . "proj-$old_project_id/image/image.*");
                            if (!empty($image_files)) {
                                $image_file = $image_files[0];
                                $destination = Common\Lib\Settings::get('files.upload_path') . "proj-$project_id/image";
                                mkdir($destination, 0755);
                                $ext = pathinfo($image_file, PATHINFO_EXTENSION);
                                copy($image_file, "$destination/image.$ext");
                                $projectDao->set_uploaded_approved($project_id);
                            }
                        }
                    }
                    if ($image_failed) {
                        UserRouteHandler::flashNow('error', sprintf(Lib\Localisation::getTranslation('project_create_failed_upload_image'), htmlspecialchars($_FILES['projectImageFile']['name'], ENT_COMPAT, 'UTF-8')));
                        try {
                            $projectDao->deleteProject($project_id);
                        } catch (\Exception $e) {
                        }
                    } else {
                        // Continue here whether there is, or is not, an image file uploaded as long as there was not an explicit failure
                        try {
                            // Create a topic in the Community forum (Discourse)
                            error_log("projectCreate create_discourse_topic($project_id ...)");
                            try {
                               $this->create_discourse_topic($project_id, '', ['owner_uid' => $user_id], !empty($post['earthquake']));
                            } catch (\Exception $e) {
                                error_log('projectCreate create_discourse_topic Exception: ' . $e->getMessage());
                            }
                            try {
                                UserRouteHandler::flash('success', 'Project Created');
                                return $response->withStatus(302)->withHeader('Location', $app->getRouteCollector()->getRouteParser()->urlFor('project-view', array('project_id' => $project_id)));
                            } catch (\Exception $e) { // redirect throws \Slim\Exception\Stop
                            }
                        } catch (\Exception $e) {
                            UserRouteHandler::flashNow('error', sprintf(Lib\Localisation::getTranslation('project_create_failed_upload_file'), Lib\Localisation::getTranslation('common_project'), htmlspecialchars($_FILES['projectFile']['name'], ENT_COMPAT, 'UTF-8')));
                            try {
                                error_log('projectCreate deleteProject(' . $project_id . ")");
                                $projectDao->deleteProject($project_id);
                            } catch (\Exception $e) {
                            }
                        }
                    }
                }
            }
        }

        $month_list = array(
            1 => Lib\Localisation::getTranslation('common_january'),
            2 => Lib\Localisation::getTranslation('common_february'),
            3 => Lib\Localisation::getTranslation('common_march'),
            4 => Lib\Localisation::getTranslation('common_april'),
            5 => Lib\Localisation::getTranslation('common_may'),
            6 => Lib\Localisation::getTranslation('common_june'),
            7 => Lib\Localisation::getTranslation('common_july'),
            8 => Lib\Localisation::getTranslation('common_august'),
            9 => Lib\Localisation::getTranslation('common_september'),
            10 => Lib\Localisation::getTranslation('common_october'),
            11 => Lib\Localisation::getTranslation('common_november'),
            12 => Lib\Localisation::getTranslation('common_december'),
        );

        $year_list = array();
        $yeari = (int)date('Y');
        for ($i = 0; $i < 10; $i++) {
            $year_list[$yeari] = $yeari;
            $yeari++;
        }
        $hour_list = array();
        for ($i = 0; $i < 24; $i++) {
            $hour_list[$i] = $i;
        }
        $minute_list = array();
        $minutei = (int)date('Y');
        for ($i = 0; $i < 60; $i++) {
            $minute_list[$i] = $i;
        }
        $week = strtotime('+1 week');
        $selected_year   = (int)date('Y', $week);
        $selected_month  = (int)date('n', $week);
        $selected_day    = (int)date('j', $week);
        $selected_hour   = (int)date('G', $week); // These are UTC, they will be recalculated to local time by JavaScript (we do not know what the local time zone is)
        $selected_minute = 0;
        $deadline_timestamp = gmmktime($selected_hour, $selected_minute, 0, $selected_month, $selected_day, $selected_year);

        $extraScripts  = "<script type=\"text/javascript\" src=\"{$app->getRouteCollector()->getRouteParser()->urlFor("home")}ui/js/Parameters.js\"></script>";
        $extraScripts .= "<script type=\"text/javascript\" src=\"{$app->getRouteCollector()->getRouteParser()->urlFor("home")}ui/js/project_create_empty1.js\"></script>";

        $template_data = array_merge($template_data, [
            "siteLocation"          => Common\Lib\Settings::get('site.location'),
            "siteAPI"               => Common\Lib\Settings::get('site.api'),
            "imageMaxFileSize"      => Common\Lib\Settings::get('projectImages.max_image_size'),
            "supportedImageFormats" => Common\Lib\Settings::get('projectImages.supported_formats'),
            "org_id"         => $org_id,
            "user_id"        => $user_id,
            "extra_scripts"  => $extraScripts,
            'extra_styles'   => "<link rel=\"stylesheet\" href=\"{$app->getRouteCollector()->getRouteParser()->urlFor("home")}resources/css/project_create_styles.css\" />",
            'deadline_timestamp' => $deadline_timestamp,
            'selected_day'   => $selected_day,
            'month_list'     => $month_list,
            'selected_month' => $selected_month,
            'year_list'      => $year_list,
            'selected_year'  => $selected_year,
            'hour_list'      => $hour_list,
            'selected_hour'  => $selected_hour,
            'minute_list'    => $minute_list,
            'selected_minute'=> $selected_minute,
            'languages'      => $projectDao->generate_language_selection(1),
            'roles'          => $adminDao->get_roles($user_id, $org_id),
            'sesskey'        => $sesskey,
        ]);
        return UserRouteHandler::render('project/project.create.empty.tpl', $response);
    }

    public function project_add_shell_tasks(Request $request, Response $response, $args)
    {
        global $app, $template_data;
        $project_id = (int)$args['project_id'];

        $projectDao = new DAO\ProjectDao();
        $taskDao = new DAO\TaskDao();

        $project = $projectDao->getProject($project_id);
        $memsource_project = $projectDao->get_memsource_project($project_id);

        $sesskey = Common\Lib\UserSession::getCSRFKey();

        if ($post = $request->getParsedBody()) {
            if ($fail_CSRF = Common\Lib\UserSession::checkCSRFKey($post, 'project_add_shell_tasks')) return $response->withStatus(302)->withHeader('Location', $fail_CSRF);
            $selections = $projectDao->generate_language_selection();
            $number = 0;
            for ($count = 0; $count < 20; $count++) {
                if (!empty($post["task_type_$count"])) {
                    $task_type = (int)$post["task_type_$count"];
                    $quantity = (int)$post["quantity_$count"];
                    $source_quantity = (int)$post["source_quantity_$count"];
                    $target_language = $post["target_language_$count"];
                    if (empty(Common\Enums\TaskTypeEnum::$enum_to_UI[$task_type]) || $quantity <= 1 || $source_quantity < 1 || empty($selections[$target_language])) continue;

                    list($target_language, $target_country) = $projectDao->convert_selection_to_language_country($target_language);

                    $task = new Common\Protobufs\Models\Task();
                    $task->setProjectId($project_id);
                    if (empty($post["title_$count"])) $task->setTitle($project->getTitle());
                    else                              $task->setTitle($post["title_$count"]);
                    $projectSourceLocale = $project->getSourceLocale();

                    $taskSourceLocale = new Common\Protobufs\Models\Locale();
                    $taskSourceLocale->setLanguageCode($projectSourceLocale->getLanguageCode());
                    $taskSourceLocale->setCountryCode($projectSourceLocale->getCountryCode());
                    $task->setSourceLocale($taskSourceLocale);

                    $task->setTaskStatus(Common\Enums\TaskStatusEnum::PENDING_CLAIM);

                    $taskTargetLocale = new Common\Protobufs\Models\Locale();
                    $taskTargetLocale->setLanguageCode($target_language);
                    $taskTargetLocale->setCountryCode($target_country);
                    $task->setTargetLocale($taskTargetLocale);

                    $task->setTaskType($task_type);
                    $task->setWordCount($quantity);
                    $task->set_word_count_partner_weighted($quantity);
                    $task->set_word_count_original($quantity);
                    $task->set_source_quantity($source_quantity);

                    $task->setDeadline($project->getDeadline());
                    $task->setPublished(0);

                    $projectDao->queue_asana_project($project_id);

                    $task_id = $taskDao->createTaskDirectly($task);
                    if (!$task_id) {
                        error_log('Failed to add Shell Task');
                        continue;
                    }
                    error_log("Added Shell Task: $task_id");

                    if (!empty($post["comment_$count"])) {
                        $url = $post["comment_$count"];
                        if (!preg_match('#^(http|https)://#i', $url)) $url = "https://$url";
                        $taskDao->insert_task_url($task_id, $url);
                    }
                    $projectDao->set_memsource_task($task_id, 0, $task_id, '', 0, 0, 0, 0, 0);
                    $taskDao->setTaskStatus($task_id, Common\Enums\TaskStatusEnum::PENDING_CLAIM);
                    $number++;
                }
            }
            UserRouteHandler::flash('success', "$number Shell Tasks Added");
            return $response->withStatus(302)->withHeader('Location', $app->getRouteCollector()->getRouteParser()->urlFor('project-view', ['project_id' => $project_id]));
        }
        $template_data = array_merge($template_data, [
            'siteLocation'   => Common\Lib\Settings::get('site.location'),
            'project_id'     => $project_id,
            'project'        => $project,
            'languages'      => $projectDao->generate_language_selection(),
            'sesskey'        => $sesskey,
        ]);
        return UserRouteHandler::render('project/project.add.shell.tasks.tpl', $response);
    }

    /**
     * Generate and return a random string of the specified length.
     *
     * @param int $length The length of the string to be created.
     * @return string
     */
    private function random_string($length=15) {
        $pool  = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $pool .= 'abcdefghijklmnopqrstuvwxyz';
        $pool .= '0123456789';
        $poollen = strlen($pool);
        $string = '';
        for ($i = 0; $i < $length; $i++) {
            $string .= substr($pool, (mt_rand()%($poollen)), 1);
        }
        return $string;
    }

    public function projectCreated(Request $request, Response $response, $args)
    {
        global $app, $template_data;
        $project_id = (int)$args['project_id'];

        $projectDao = new DAO\ProjectDao();
        $project = $projectDao->getProject($project_id);
        $org_id = $project->getOrganisationId();

        $template_data = array_merge($template_data, array(
                "org_id" => $org_id,
                "project_id" => $project_id
        ));

        return UserRouteHandler::render("project/project.created.tpl", $response);
    }

    public function archiveProject(Request $request, Response $response, $args)
    {
        global $app;
        $project_id = (int)$args['project_id'];
        $sesskey    = $args['sesskey'];

        $projectDao = new DAO\ProjectDao();

        if ($fail_CSRF = Common\Lib\UserSession::checkCSRFKey($sesskey, 'archiveProject')) return $response->withStatus(302)->withHeader('Location', $fail_CSRF);

        $project = $projectDao->getProject($project_id);
        $user_id = Common\Lib\UserSession::getCurrentUserID();
        $archivedProject = $projectDao->archiveProject($project_id, $user_id);

        if ($archivedProject) {
            UserRouteHandler::flash(
                "success",
                sprintf(Lib\Localisation::getTranslation('org_dashboard_9'), $project->getTitle())
            );
        } else {
            UserRouteHandler::flash(
                "error",
                sprintf(Lib\Localisation::getTranslation('org_dashboard_10'), $project->getTitle())
            );
        }

        return $response->withStatus(302)->withHeader('Location', $request->getHeaderLine('REFERER'));
    }

    public function downloadProjectFile(Request $request, Response $response, $args)
    {
        global $app;
        $projectId = (int)$args['project_id'];

        $projectDao = new DAO\ProjectDao();
        $taskDao = new DAO\TaskDao();

        if ($taskDao->isUserRestrictedFromProject($projectId, Common\Lib\UserSession::getCurrentUserID())) {
            UserRouteHandler::flash('error', 'You cannot access this project!');
            return $response->withStatus(302)->withHeader('Location', $app->getRouteCollector()->getRouteParser()->urlFor('home'));
        }

        $project_tasks = $projectDao->get_tasks_for_project($projectId); // Is a memsource project if any memsource jobs
        try {
            if ($project_tasks) {
                $task_id = 0;
                $unitary = 1;
                foreach ($project_tasks as $project_task) {
                    $title = substr($project_task['title'], strlen($project_task['internalId']) + 1);
                    if (!$task_id) { // First time through
                        $task_id = $project_task['id'];
                        $title_0 = $title;
                    }
                    if ($title_0 !== $title) $unitary = 0; // Not a unitary project with a single source file (1 => probably it is)
                }
                if (!$unitary) {
                    UserRouteHandler::flash('error', 'We could not find a matching file.');
                    return $response->withStatus(302)->withHeader('Location', $app->getRouteCollector()->getRouteParser()->urlFor('home'));
                }
                $headArr = $taskDao->downloadTaskVersion($task_id, 0); // Download an original Task file as "Project" file
            } else {
            $headArr = $projectDao->downloadProjectFile($projectId);
            }
            //Convert header data to array and set headers appropriately
            if (!empty($headArr)) {
                $headArr = unserialize($headArr);
                foreach ($headArr as $key => $val) {
                    if (!empty($val)) $response = $response->withHeader($key, $val);
                }
            }
            return $response;
        } catch (Common\Exceptions\SolasMatchException $e) {
            UserRouteHandler::flash(
                "error",
                sprintf(
                    Lib\Localisation::getTranslation('common_error_file_not_found'),
                    Lib\Localisation::getTranslation('common_original_project_file'),
                    Common\Lib\Settings::get("site.system_email_address")
                )
            );
            return $response->withStatus(302)->withHeader('Location', $app->getRouteCollector()->getRouteParser()->urlFor('home'));
        }
    }

    public function downloadProjectImageFile(Request $request, Response $response, $args)
    {
        global $app;
        $projectId = (int)$args['project_id'];

        $projectDao = new DAO\ProjectDao();

        try {
            $headArr = $projectDao->downloadProjectImageFile($projectId);
            //Convert header data to array and set headers appropriately
            if (!empty($headArr)) {
                $headArr = unserialize($headArr);
                foreach ($headArr as $key => $val) {
                    if (!empty($val)) $response = $response->withHeader($key, $val);
                }
            }
            return $response;
        } catch (Common\Exceptions\SolasMatchException $e) {
            UserRouteHandler::flash(
                "error",
                sprintf(
                    Lib\Localisation::getTranslation('common_error_file_not_found'),
                    Lib\Localisation::getTranslation('common_project_image_file'),
                    Common\Lib\Settings::get("site.system_email_address")
                )
            );
            return $response->withStatus(302)->withHeader('Location', $app->getRouteCollector()->getRouteParser()->urlFor('home'));
        }
    }

    public function create_discourse_topic($projectId, $targetlanguages, $memsource_project = 0, $earthquake = 0, $memsource_project_uid = '')
    {
        global $app;
        $projectDao = new DAO\ProjectDao();
        $taskDao = new DAO\TaskDao();
        $userDao = new DAO\UserDao();
        $project = $projectDao->getProject($projectId);
        $org_id = $project->getOrganisationId();
        $orgDao = new DAO\OrganisationDao();
        $org = $orgDao->getOrganisation($org_id);
        $org_name = $org->getName();

        $selections = $projectDao->generate_language_selection();
        $langcodearray = explode(',', $targetlanguages);
        $languages = array();
        foreach($langcodearray as $langcode){
            if (!empty($langcode) && !empty($selections[$langcode])) {
                $languages[] = $selections[$langcode];
            }
        }

        $creator = $taskDao->get_creator($projectId, $memsource_project);
        $pm = $creator['email'];
        if (strpos($pm, '@translatorswithoutborders.org') === false && strpos($pm, '@clearglobal.org') === false) $pm = 'projects@translatorswithoutborders.org';

        $title = str_replace(array('\r\n', '\n', '\r', '\t'), ' ', $project->getTitle() . " $projectId"); // Discourse does not like duplicates
        $discourseapiparams = array(
            'category' => '7',
            'title' => $title,
            'raw' => "Partner: $org_name. Project Manager: $pm URL: /"."/".$_SERVER['SERVER_NAME']."/project/$projectId/view ".str_replace(array('\r\n', '\n', '\r', '\t'), ' ', strip_tags($project->getDescription())),
        );
        $fields = '';
        foreach($discourseapiparams as $name => $value){
            $fields .= urlencode($name).'='.urlencode($value).'&';
        }
        $fields .= 'tags[]=' . urlencode($org_name);
        $language_count = 0;
        foreach($languages as $language){
            // We cannot pass the post fields as array because multiple languages mean duplicate tags[] keys
            $fields .= '&tags[]=' . urlencode($language);
            if (++$language_count == 4) break; // Limit in Discourse on number of tags?
        }
error_log("fields: $fields targetlanguages: $targetlanguages");//(**)

        $re = curl_init(Common\Lib\Settings::get('discourse.url').'/posts');
        curl_setopt($re, CURLOPT_POSTFIELDS, $fields);
        curl_setopt($re, CURLOPT_CUSTOMREQUEST, 'POST');
        curl_setopt($re, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($re, CURLOPT_HTTPHEADER, ['Api-Key: ' . Common\Lib\Settings::get('discourse.api_key'), 'Api-Username: ' . Common\Lib\Settings::get('discourse.api_username')]);

        $res = curl_exec($re);
        if ($error_number = curl_errno($re)) {
          error_log("Discourse API error ($error_number): " . curl_error($re));
        } else {
            $response_data = json_decode($res, true);
            if (!empty($response_data['topic_id'])) {
                $topic_id = $response_data['topic_id'];
                $projectDao->set_discourse_id($projectId, $topic_id);
            } else {
                error_log('Discourse API error: No topic_id returned');
                error_log($res);
            }
        }
        curl_close($re);

        if ($memsource_project_uid) {
            $userDao->update_phrase_field($memsource_project_uid, 'project_url', "https://twbplatform.org/project/$projectId/view", 0);
            $userDao->update_phrase_field($memsource_project_uid, 'community_url', 'https://community.translatorswb.org/t/' . $projectDao->discourse_parameterize($project), 0);
            $userDao->update_phrase_field($memsource_project_uid, 'monitoring_dashboard_url', "https://twbplatform.org/metabase/projectdash.php?projectid=$projectId", 0);

            if (empty($memsource_project)) $asana_board = '778921846018141'; // 0 => Self Service (if there is a UID)
            else                           $asana_board = (string)$userDao->get_asana_board_for_org($org_id)['asana_board'];
            if ($asana_board) $userDao->update_phrase_field($memsource_project_uid, 'asana_partner_board_url', "https://app.asana.com/0/$asana_board", 0);
        }
    }

    public function project_cron_1_minute(Request $request)
    {
      $fp_for_lock = fopen(__DIR__ . '/project_cron_1_minute_lock.txt', 'r');
      if (flock($fp_for_lock, LOCK_EX | LOCK_NB)) { // Acquire an exclusive lock, if possible, if not we will wait for next time
        $projectDao = new DAO\ProjectDao();
        $possible_completes = $projectDao->get_possible_completes();
        foreach ($possible_completes as $possible_complete) {
            $translations_not_all_complete = $projectDao->identify_claimed_but_not_yet_in_progress($possible_complete['project_id']);
            foreach ($translations_not_all_complete as $task_id => $task_item) {
                $projectDao->update_tasks_status_conditionally($task_id, $task_item ? Common\Enums\TaskStatusEnum::CLAIMED : Common\Enums\TaskStatusEnum::IN_PROGRESS);
            }
        }
        flock($fp_for_lock, LOCK_UN); // Release the lock
      }
      fclose($fp_for_lock);

      if (strpos((string)$request->getUri(), '/getwordcount')) return;
      die;
    }

    public function task_cron_1_minute()
    {
        $projectDao = new DAO\ProjectDao();
        $taskDao = new DAO\TaskDao();
        $orgDao = new DAO\OrganisationDao();
        $userDao = new DAO\UserDao();
        $memsourceApiToken = Common\Lib\Settings::get('memsource.memsource_api_token');

        $fp_for_lock = fopen(__DIR__ . '/task_cron_1_minute_lock.txt', 'r');
        if (flock($fp_for_lock, LOCK_EX | LOCK_NB)) { // Acquire an exclusive lock, if possible, if not we will wait for next time
            $queue_copy_task_original_files = $projectDao->get_queue_copy_task_original_files();
            $count = 0;
            foreach ($queue_copy_task_original_files as $queue_copy_task_original_file) {
                if (++$count > 4) break; // Limit number done at one time, just in case

                $project_id         = $queue_copy_task_original_file['project_id'];
                $task_id            = $queue_copy_task_original_file['task_id'];
                $memsource_task_uid = $queue_copy_task_original_file['memsource_task_uid'];
                $filename           = $queue_copy_task_original_file['filename'];

                $memsource_project = $projectDao->get_memsource_project($project_id);
                $memsource_project_uid = $memsource_project['memsource_project_uid'];
                $owner_uid             = $memsource_project['owner_uid'];
                $user_id = $projectDao->get_user_id_from_memsource_user($owner_uid);
                if (!$user_id) $user_id = 62927; // translators@translatorswithoutborders.org
//(**)dev server                if (!$user_id) $user_id = 3297;

                $memsourceApiV1 = Common\Lib\Settings::get("memsource.api_url_v1");                    
                $url = "{$memsourceApiV1}projects/$memsource_project_uid/jobs/$memsource_task_uid/original";

                $re = curl_init($url);
                $httpHeaders = ["Authorization: Bearer $memsourceApiToken"];
                curl_setopt($re, CURLOPT_HTTPHEADER, $httpHeaders);
                curl_setopt($re, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($re, CURLOPT_TIMEOUT, 300); // Just so it does not hang forever and block because of file lock

                $res = curl_exec($re);
                if ($error_number = curl_errno($re)) {
                    error_log("task_cron ($task_id) Curl error ($error_number): " . curl_error($re)); 
                }

                $responseCode = curl_getinfo($re, CURLINFO_HTTP_CODE);

                curl_close($re);

                if ($responseCode == 200) {
                    if (strlen($res) <= 100000000) {
                        $projectDao->save_task_file($user_id, $project_id, $task_id, $filename, $res);
                    } else {
                        error_log('File too big: ' . strlen($res));
                    }
                    error_log("dequeue_copy_task_original_file() task_id: $task_id Removing");
                    $projectDao->dequeue_copy_task_original_file($task_id);
                } else {
                    if (in_array($responseCode,[400,401,403,404,405,410,415,501,202])) {
                        $projectDao->dequeue_copy_task_original_file($task_id);
                    }
                    error_log("task_cron ERROR ($task_id) responseCode: $responseCode");
                }
            }

            if (($task_id = $projectDao->get_task_analysis_trigger()) && ($memsource_task = $projectDao->get_memsource_task($task_id)) && !preg_match('/^\d*$/', $memsource_task_uid = $memsource_task['memsource_task_uid']) && !$projectDao->is_katong_task($task_id)) { // Katong analysis comes from task metrics (katong_save_metrics)
                $task = $taskDao->getTask($task_id);
                if ($task->getTaskStatus() == Common\Enums\TaskStatusEnum::COMPLETE) {
                    list($translation_level, $revision_level) = $this->get_workflow_levels($task->getProjectId());
                    $this_level = $memsource_task['workflowLevel'];
                    $this->insert_analysis_request($task_id, ['jobs' => [['uid' => $memsource_task_uid]], 'type' => 'PostAnalyse', 'transMemoryPostEditing' => true, 'nonTranslatablePostEditing' => true, 'machineTranslatePostEditing' => true, 'name' => $task->getTitle()]);

                    if ($task->getTaskType() == Common\Enums\TaskTypeEnum::PROOFREADING) {
                        if ($translation_level) {
                            $this->insert_analysis_request($task_id, ['jobs' => [['uid' => $memsource_task_uid]], 'type' => 'Compare', 'compareWorkflowLevel' => $translation_level, 'name' => "Compare R{$memsource_task['internalId']} to T"]);

                            // Find all Translation(s) which overlap with this Revision
                            $top_level = $projectDao->get_top_level($memsource_task['internalId']);
                            $project_tasks = $projectDao->get_tasks_for_project($task->getProjectId());
                            foreach ($project_tasks as $project_task) {
                                if ($top_level == $projectDao->get_top_level($project_task['internalId'])) {
                                    if ($project_task['workflowLevel'] == $translation_level) {
                                        if (($memsource_task['beginIndex'] <= $project_task['endIndex']) && ($project_task['beginIndex'] <= $memsource_task['endIndex'])) { // Overlap
                                            if (($memsource_task['beginIndex'] != $project_task['beginIndex']) || ($memsource_task['endIndex'] != $project_task['endIndex'])) // Not identical
                                                $this->insert_analysis_request($project_task['task_id'], ['jobs' => [['uid' => $project_task['memsource_task_uid']]], 'type' => 'Compare', 'compareWorkflowLevel' => $memsource_task['workflowLevel'], 'name' => "Compare T{$project_task['internalId']} to R"]);
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }

            $count = 0;
            while ($task_id = $projectDao->get_task_resource_info_trigger()) {
                $task = $taskDao->getTask($task_id);
                $task_id = $task->getId();
                $memsource_task = $projectDao->get_memsource_task($task_id);
                $memsource_project = $projectDao->get_memsource_project($task->getProjectId());
                $memsource_task_uid = $memsource_task['memsource_task_uid'];
                $memsource_project_uid = $memsource_project['memsource_project_uid'];
                if ($projectDao->is_katong_project($memsource_project)) {
                    if (++$count >= 20) break;
                    continue; // No Phrase translationResources for Katong
                }

                $url = "https://cloud.memsource.com/web/api2/v1/projects/$memsource_project_uid/jobs/$memsource_task_uid/translationResources";
                $ch = curl_init($url);
                curl_setopt($ch, CURLOPT_HTTPHEADER, ["Authorization: Bearer $memsourceApiToken"]);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_TIMEOUT, 300); // Just so it does not hang forever and block because of file lock
                $result = curl_exec($ch);
                $responseCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);
                if ($responseCode == 200) {
                    $resultset = json_decode($result, true);
                    $MT_name = '';
                    $MT_id = 0;
                    $MT_uid = '';
                    $MT_type = '';
                    if (!empty($resultset['machineTranslateSettings'])) {
                        $MT_name = !empty($resultset['machineTranslateSettings']['name']) ? mb_substr($resultset['machineTranslateSettings']['name'], 0, 128) : '';
                        $MT_id   = !empty($resultset['machineTranslateSettings']['id'])   ?           $resultset['machineTranslateSettings']['id']            : 0;
                        $MT_uid  = !empty($resultset['machineTranslateSettings']['uid'])  ?           $resultset['machineTranslateSettings']['uid']           : '';
                        $MT_type = !empty($resultset['machineTranslateSettings']['type']) ? mb_substr($resultset['machineTranslateSettings']['type'], 0, 128) : '';
                    }
                        $task_resource_TBs = [];
                        if (empty($resultset['termBases'])) $resultset['termBases'] = [];
                        foreach ($resultset['termBases'] as $item) {
                            list($language_code, $country_code) = $projectDao->convert_memsource_to_language_country($item['targetLang']);
                            $task_resource_TBs[] = [
                                'name'       => !empty($item['name']) ? mb_substr($item['name'], 0, 128) : '',
                                'readMode'   => !empty($item['readMode']) ? $item['readMode'] : 0,
                                'writeMode'  => !empty($item['writeMode']) ? $item['writeMode'] : 0,
                                'targetLang' => "{$language_code}-{$country_code}"
                            ];
                        }
                        $task_resource_TMs = [];
                        if (empty($resultset['translationMemories'])) $resultset['translationMemories'] = [];
                        foreach ($resultset['translationMemories'] as $item) {
                            list($language_code, $country_code) = $projectDao->convert_memsource_to_language_country($item['targetLang']);
                            $task_resource_TMs[] = [
                                'name'       => !empty($item['name']) ? mb_substr($item['name'], 0, 128) : '',
                                'readMode'   => !empty($item['readMode']) ? $item['readMode'] : 0,
                                'writeMode'  => !empty($item['writeMode']) ? $item['writeMode'] : 0,
                                'penalty'    => $item['penalty'],
                                'targetLang' => "{$language_code}-{$country_code}"
                            ];
                        }
                        $projectDao->update_task_resource_info($task_id, $MT_name, $MT_id, $MT_uid, $MT_type, $task_resource_TBs, $task_resource_TMs, $url);
                } else error_log("$task_id $url responseCode: $responseCode $result");
                if (++$count >= 20) break;
            }

            $queue_asana_projects = $projectDao->get_queue_asana_projects();
            $count = 0;
            foreach ($queue_asana_projects as $queue_asana_project) {
                if (++$count > 4) break; // Limit number done at one time, just in case
                $projectId = $queue_asana_project['project_id'];
                if ($projectId < 28433) { // Before cutover
                    $projectDao->dequeue_asana_project($projectId);
                    break;
                }
error_log("get_queue_asana_projects: $projectId");//(**)
                $project = $projectDao->getProject($projectId);
                $org_id = $project->getOrganisationId();
                $org = $orgDao->getOrganisation($org_id);
                $org_name = $org->getName();
                $project_name = $project->getTitle();
                $project_url = 'https://' . $_SERVER['SERVER_NAME'] . "/project/$projectId/view/";
                $objDateTime = new \DateTime($project->getDeadline());
                $sourceLocale_code = $project->getSourceLocale()->getLanguageCode() .  '-'  . $project->getSourceLocale()->getCountryCode();
                $sourceLocale      = $project->getSourceLocale()->getLanguageName() . ' - ' . $project->getSourceLocale()->getCountryName();
                $selections = $projectDao->generate_language_selection();
                $source_name_asana = $sourceLocale;
                if (!empty($selections[$sourceLocale_code])) $source_name_asana = $selections[$sourceLocale_code];
                $source_code_asana = str_replace('---', '', $sourceLocale_code);

                $memsource_project = $projectDao->get_memsource_project($projectId);
                $creator = $taskDao->get_creator($projectId, $memsource_project);
                $pm = $creator['email'];
                $memsource_project_id = $memsource_project['memsource_project_id'];
                $self_service = (strpos($pm, '@translatorswithoutborders.org') === false && strpos($pm, '@clearglobal.org') === false) || $projectDao->get_memsource_self_service_project($memsource_project_id);
                if ($self_service) $asana_project = '778921846018141';
                else               $asana_project = '1200067882657242';
                $tasks = $projectDao->getProjectTasksArray($projectId);
                $asana_task_splits = [];
                foreach ($tasks as $task) {
                    $targetLanguageCode = $task['targetLanguageCode'] .  '-'  . $task['targetCountryCode'];
                    $asana_task_split_key = "$targetLanguageCode:" . Common\Enums\TaskTypeEnum::$enum_to_UI[$task['taskType']]['type_category'];
                    $targetLanguageName = $task['targetLanguageName'] . ' - ' . $task['targetCountryName'];
                    if (empty($asana_task_splits[$asana_task_split_key])) {
                        $asana_task_splits[$asana_task_split_key] = [
                            'targetLanguageCode' => $targetLanguageCode,
                            'targetLanguageName' => $targetLanguageName,
                            'type_category'      => Common\Enums\TaskTypeEnum::$enum_to_UI[$task['taskType']]['type_category'],
                            'type_category_text' => Common\Enums\TaskTypeEnum::$enum_to_UI[$task['taskType']]['type_category_text'],
                            'quantities'         => ''];
                        foreach (Common\Enums\TaskTypeEnum::$task_type_to_enum as $to_enum) $asana_task_splits[$asana_task_split_key][$to_enum] = 0;
                    }
                    foreach (Common\Enums\TaskTypeEnum::$task_type_to_enum as $to_enum) if ($task['taskType'] == $to_enum) $asana_task_splits[$asana_task_split_key][$to_enum] += $task['wordCount'];
                    $source_quantity_text = $task['source_quantity'] . ' ' . Common\Enums\TaskTypeEnum::$enum_to_UI[$task['taskType']]['source_unit_for_later_stats'];
                    $wordCount_text       = $task['wordCount']       . ' ' . Common\Enums\TaskTypeEnum::$enum_to_UI[$task['taskType']]['pricing_and_recognition_unit_text'];
                    $full_line = Common\Enums\TaskTypeEnum::$enum_to_UI[$task['taskType']]['type_text'] . ': ' . $source_quantity_text;
                    if ($source_quantity_text != $wordCount_text) $full_line .= ', ' . $wordCount_text;
                    $full_line .= "\n";
                    $asana_task_splits[$asana_task_split_key]['quantities'] .= $full_line;
                }

                $asana_tasks = $projectDao->get_asana_tasks($projectId);
                $dequeue = true;
                foreach ($asana_task_splits as $key => $asana_task_split) {
                    if (empty($asana_tasks[$key])) {
                        $create = true;
                        $url = 'https://app.asana.com/api/1.0/tasks';
                    } else {
                        $create = false;
                        $url = 'https://app.asana.com/api/1.0/tasks/' . $asana_tasks[$key]['asana_task_id'];
                        error_log('Updating Asana task: ' . $asana_tasks[$key]['asana_task_id']);
                    }
                    $targetLocale =       $asana_task_split['targetLanguageName'];
                    $targetLocale_code =  $asana_task_split['targetLanguageCode'];
                    $type_category =      $asana_task_split['type_category'];
                    $type_category_text = $asana_task_split['type_category_text'];
                    $quantities =         $asana_task_split['quantities'];

                    $ch = curl_init($url);

                    $wordCount = 0; // Pick the first nonzero wordcount for type_enum (but use zero wordcount if not a Phrase type)...
                    foreach (Common\Enums\TaskTypeEnum::$task_type_to_enum as $to_enum) if ($wordCount == 0 && Common\Enums\TaskTypeEnum::$enum_to_UI[$to_enum]['type_category'] == 1) $wordCount = $asana_task_split[$to_enum];

                    // https://developers.asana.com/docs/create-a-task
                    // https://developers.asana.com/docs/update-a-task
                    if ($create) {
                        $target_name_asana = $targetLocale;
                        if (!empty($selections[$targetLocale_code])) $target_name_asana = $selections[$targetLocale_code];
                        $target_code_asana = str_replace('---', '', $targetLocale_code);
                        $data = array('data' => array(
                            "name" => $project_name,
                            "projects" => array(
                                $asana_project
                            ),
                            "custom_fields" => array(
                                "1200067882657247" => $wordCount,
                                "1200067882657245" => $org_name,
                                "1200068101079960" => $source_name_asana,
                                "1200269602122253" => $source_code_asana,
                                "1200067882657251" => $target_name_asana,
                                "1200269602122255" => $target_code_asana,
                                '1204581772156605' => $type_category_text,
                                '1204581656972591' => $quantities,
                                "1200226775862070" => $project_url,
                                '1202126000618445' => ($memsource_project && !preg_match('/^\d*$/', $memsource_project['memsource_project_uid'])) ? $taskDao->get_matecat_analyze_url($projectId, $memsource_project) : '',
                                "1200269602122257" => "$projectId"
                            ),
                            "due_at" => $objDateTime->format('c'),
                            'notes' => "TWB Platform details for Task area/language pair, Project ID: $projectId. See Project Dashboard: https://twbplatform.org/metabase/projectdash.php?projectid=$projectId",
                            ));
                            if (!$self_service) $data['data']['assignee'] = $pm;
                    } else {
                        $data = array('data' => array(
                            "custom_fields" => array(
                                "1200067882657247" => $wordCount,
                                "1200067882657245" => $org_name,
                                '1204581656972591' => $quantities,
                            ),
                            "due_at" => $objDateTime->format('c'),
                            ));
                        if (!$self_service) $data['data']['assignee'] = $pm;
                    }
                    $payload = json_encode($data);
                    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
                    if ($create) curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
                    else         curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
                    $authorization = "Authorization: Bearer ". Common\Lib\Settings::get('asana.api_key6');
                    curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type:application/json', $authorization));
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($ch, CURLOPT_TIMEOUT, 300); // Just so it does not hang forever and block because of file lock
                    $result = curl_exec($ch);
                    curl_close($ch);
                    error_log("POST/PUT Asana task ($targetLocale_code, $type_category_text), result: $result");

                    $asana_task_details = json_decode($result, true);
                    if (!empty($asana_task_details['errors'][0]['message'])) {
                      if (strpos($asana_task_details['errors'][0]['message'], 'Not a user in Organization') !== false) {
                        unset($data['data']['assignee']);
                        $ch = curl_init($url);
                        $payload = json_encode($data);
                        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
                        if ($create) curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
                        else         curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
                        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type:application/json', $authorization));
                        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                        curl_setopt($ch, CURLOPT_TIMEOUT, 300); // Just so it does not hang forever and block because of file lock
                        $result = curl_exec($ch);
                        curl_close($ch);
                        error_log("POST/PUT Asana task ($targetLocale_code, $type_category_text), result: $result");
                      } elseif (strpos($asana_task_details['errors'][0]['message'], 'Usually waiting and then retrying') !== false) {
                        $dequeue = false;
                      }
                    }

                    if ($create) {
                        $asana_task_details = json_decode($result, true);
                        if (!empty($asana_task_details['data']['gid'])) {
                            $asana_task_id = $asana_task_details['data']['gid'];
                            $projectDao->set_asana_task($projectId, $sourceLocale_code, $targetLocale_code, $type_category, $asana_task_id);

                            if (!$self_service) {
                                $asana_board_for_org = $userDao->get_asana_board_for_org($org_id);
                                if (!empty($asana_board_for_org['asana_board'])) {
                                    $asana_board_for_org = (string)$asana_board_for_org['asana_board'];
                                    error_log("Moving $asana_task_id to board for $org_id: $asana_board_for_org");
                                    $move_result = $projectDao->executeCurl("https://app.asana.com/api/1.0/tasks/$asana_task_id/addProject", 'POST', ['data' => ['project' => $asana_board_for_org]], 1);
                                    if (isset($move_result['data'])) $projectDao->executeCurl("https://app.asana.com/api/1.0/tasks/$asana_task_id/removeProject", 'POST', ['data' => ['project' => $asana_project]], 1);
                                    else error_log('Failed: ' . print_r($move_result, 1));
                                }
                            }
                        }
                    }
                }

                if ($dequeue) {
                error_log("dequeue_asana_project() project_id: $projectId Removing");
                $projectDao->dequeue_asana_project($projectId);
                }
            }

            $projectDao->delete_not_accepted_user();

            $taskDao->update_native_matching();

            $projectDao->poll_sun();

            $userDao->handle_quality_task_creation();

            flock($fp_for_lock, LOCK_UN); // Release the lock
        }
        fclose($fp_for_lock);

        die;
    }

    public function cron_every_hour(Request $request)
    {
        $projectDao = new DAO\ProjectDao();
        $projectDao->moodle_db();
        die;
    }

    public function insert_analysis_request($task_id, $data)
    {
        $projectDao = new DAO\ProjectDao();
        $memsourceApiToken = Common\Lib\Settings::get('memsource.memsource_api_token');
        $ch = curl_init('https://cloud.memsource.com/web/api2/v1/analyses/byProviders');
        $payload = json_encode($data);
        error_log("analyses/byProviders ($task_id) payload: $payload");
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json', "Authorization: Bearer $memsourceApiToken"]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 300);
        $result = curl_exec($ch);
        if ($error_number = curl_errno($ch)) error_log("analyses/byProviders ($task_id) Curl error ($error_number): " . curl_error($ch));
        else {
            $responseCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $resultset = json_decode($result, true);
            if (!empty($resultset['analyses'][0]['analyse']['id'])) $projectDao->insert_requested_analysis($task_id, $resultset['analyses'][0]['analyse']['id']);
            error_log("analyses/byProviders ($task_id) responseCode: $responseCode");
            error_log(print_r($resultset, true));
        }
        curl_close($ch);
    }

    public function project_get_wordcount(Request $request, Response $response, $args)
    {
        $project_id = (int)$args['project_id'];

        $projectDao = new DAO\ProjectDao();
        $project = $projectDao->getProject($project_id);

        if (!empty($project)) {
        $this->project_cron_1_minute($request); // Trigger update

        $word_count = $project->getWordCount();
        }
        if (empty($word_count) || $word_count == 1) $word_count = '-';

        $response->getBody()->write((string)$word_count);
        return $response->withHeader('Content-Type', 'text/html;charset=UTF-8');
    }
}

$route_handler = new ProjectRouteHandler();
$route_handler->init();
unset ($route_handler);
