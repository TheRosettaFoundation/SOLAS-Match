<?php

namespace SolasMatch\UI\RouteHandlers;

use \SolasMatch\UI\DAO as DAO;
use \SolasMatch\UI\Lib as Lib;
use \SolasMatch\Common as Common;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use \SolasMatch\API\Lib as LibAPI;
use Smarty\Smarty;

require_once __DIR__ . "/../DataAccessObjects/UserDao.class.php";
require_once __DIR__ . "/../../Common/protobufs/models/Locale.php";
require_once __DIR__ . '/../../api/lib/PDOWrapper.class.php';

class UserRouteHandler
{
    public function init()
    {
        global $app;

        $app->map(['GET'],
            '[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:home')
            ->setName('home');

        $app->get(
            '/org/{org_id}/home_ngo[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:home_ngo')
            ->add('\SolasMatch\UI\Lib\Middleware:authUserForOrg_incl_community_officer')
            ->setName('home_ngo');

        $app->get(
            '/org/{org_id}/t_home_ngo[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:t_home_ngo')
            ->setName('t_home_ngo');

        $app->get(
            '/org/t_home_options[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:t_home_options')
            ->setName('t_home_options');

        $app->get(
            '/task_type_details[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:task_type_details')
            ->setName('task_type_details');

        $app->get(
            '/org/{org_id}/ngo_projects[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:ngo_projects')
            ->add('\SolasMatch\UI\Lib\Middleware:authUserForOrg_incl_community_officer')
            ->setName('ngo_projects');

        $app->get(
            '/org/{org_id}/t_ngo_projects[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:t_ngo_projects')
            ->setName('t_ngo_projects');

        $app->map(['GET', 'POST'],
            '/org/{org_id}/t_org_profile[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:t_org_profile')
            ->setName('t_org_profile');

        $app->get(
            '/org/{org_id}/user/{user_id}/t_user_tasks[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:t_user_tasks');

        $app->map(['GET', 'POST'],
            '/task_stream[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:task_stream')
            ->add('\SolasMatch\UI\Lib\Middleware:authUserIsLoggedIn')
            ->setName('task_stream');

        $app->map(['GET', 'POST'],
            '/paged/{page_no}/tt/{tt}/sl/{sl}/tl/{tl}[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:task_stream_AJAX')
            ->setName('task_stream_AJAX');

        $app->map(['GET', 'POST'],
            '/register[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:register')
            ->setName('register');

        $app->map(['GET', 'POST'],
            '/register_track/{track_code}[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:register')
            ->setName('register_track');

        $app->map(['GET', 'POST'],
            '/special_registration/{reg_data}[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:register')
            ->setName('special_registration');

        $app->map(['GET', 'POST'],
            '/{user_id}/change_email[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:changeEmail')
            ->add('\SolasMatch\UI\Lib\Middleware:authIsSiteAdmin_any')
            ->setName('change-email');

        $app->map(['GET', 'POST'],
            '/user/{uuid}/verification[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:emailVerification')
            ->setName('email-verification');

        $app->get(
            '/logout[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:logout')
            ->setName('logout');

        $app->map(['GET', 'POST'],
            '/login[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:login')
            ->setName('login');

        $app->map(['GET', 'POST'],
            '/{user_id}/profile[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:userPublicProfile')
            ->add('\SolasMatch\UI\Lib\Middleware:authUserIsLoggedIn')
            ->setName('user-public-profile');

        $app->get(
            '/{key}/key[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:profile_shared_with_key')
            ->setName('shared_with_key');

        $app->get(
            '/{key}/bkey[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:badge_shared_with_key')
            ->setName('badge_shared_with_key');

        $app->map(['GET', 'POST'],
            '/set_paid_eligible_pair/{user_id}/sl/{sl}/sc/{sc}/tl/{tl}/tc/{tc}/eligible/{eligible}[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:set_paid_eligible_pair')
            ->add('\SolasMatch\UI\Lib\Middleware:authIsSiteAdmin_or_COMMUNITY')
            ->setName('set_paid_eligible_pair');

        $app->map(['GET', 'POST'],
            '/set_user_type/{user_id}/type/{type}[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:set_user_type')
            ->add('\SolasMatch\UI\Lib\Middleware:authIsSiteAdmin_any')
            ->setName('set_user_type');

        $app->map(['GET', 'POST'],
            '/{user_id}/privateProfile[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:userPrivateProfile')
            ->add('\SolasMatch\UI\Lib\Middleware:authUserIsLoggedInNoProfile')
            ->setName('user-private-profile');

        $app->map(['GET', 'POST'],
            '/{user_id}/user_rate_pairs[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:user_rate_pairs')
            ->add('\SolasMatch\UI\Lib\Middleware:authIsSiteAdmin_any')
            ->setName('user_rate_pairs');

        $app->map(['GET', 'POST'],
            '/{user_id}/googleregister[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:googleregister')
            ->add('\SolasMatch\UI\Lib\Middleware:authUserIsLoggedInNoProfile')
            ->setName('googleregister');

        $app->map(['GET', 'POST'],
            '/{user_id}/user-admin-profile[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:userCodeOfConduct')
            ->add('\SolasMatch\UI\Lib\Middleware:authUserIsLoggedIn')
            ->setName('user-code-of-conduct');

        $app->map(['GET', 'POST'],
        '/invoice/{invoice_number}[/]',
        '\SolasMatch\UI\RouteHandlers\UserRouteHandler:getInvoice')
        ->add('\SolasMatch\UI\Lib\Middleware:authUserIsLoggedIn')
        ->setName('get-invoice');

        $app->map(['GET', 'POST'],
            '/{user_id}/user-uploads/{cert_id}[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:userUploads')
            ->add('\SolasMatch\UI\Lib\Middleware:authUserIsLoggedInNoProfile')
            ->setName('user-uploads');

        $app->get(
            '/{id}/user-download[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:userDownload')
            ->add('\SolasMatch\UI\Lib\Middleware:authUserIsLoggedIn')
            ->setName('user-download');

        $app->get(
            '/users_review[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:users_review')
            ->add('\SolasMatch\UI\Lib\Middleware:authIsSiteAdmin_any')
            ->setName('users_review');

        $app->map(['GET', 'POST'],
            '/add_tracking_code[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:add_tracking_code')
            ->add('\SolasMatch\UI\Lib\Middleware:authIsSiteAdmin_any')
            ->setName('add_tracking_code');

        $app->map(['GET', 'POST'],
            '/{user_id}/notification/stream[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:editTaskStreamNotification')
            ->add('\SolasMatch\UI\Lib\Middleware:authUserIsLoggedIn')
            ->setName('stream-notification-edit');

        $app->map(['GET', 'POST'],
            '/user/task/{task_id}/reviews[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:userTaskReviews')
            ->add('\SolasMatch\UI\Lib\Middleware:authenticateUserForTask')
            ->setName('user-task-reviews');

        $app->get(
            '/native_languages/{term}/search[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:native_languages')
            ->setName('native_languages');

        $app->map(['GET', 'POST'],
            '/{user_id}/{request_type}/printrequest[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:userPrintRequest')
            ->add('\SolasMatch\UI\Lib\Middleware:authIsSiteAdmin_any')
            ->setName('user-print-request');

        $app->map(['GET', 'POST'],
            '/{valid_key}/generatevolunteercertificate[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:generatevolunteercertificate')
            ->add('\SolasMatch\UI\Lib\Middleware:authIsSiteAdmin_any')
            ->setName('user-print-certificate');

            $app->map(['GET', 'POST'],
            '/{valid_key}/downloadletter[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:downloadletter')
            ->add('\SolasMatch\UI\Lib\Middleware:authIsSiteAdmin_any')
            ->setName('downloadletter');

        $app->get(
            '/download_certificate/{type}[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:download_certificate')
            ->add('\SolasMatch\UI\Lib\Middleware:authUserIsLoggedIn')
            ->setName('download_certificate');

            $app->map(['GET', 'POST'],
            '/{filename}/download[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:download')
            ->add('\SolasMatch\UI\Lib\Middleware:authIsSiteAdmin_any')
            ->setName('download');

            $app->map(['GET', 'POST'],
            '/{org_id}/invite_admins[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:invite_admins')
            ->add('\SolasMatch\UI\Lib\Middleware:authUserForOrg_incl_community_officer')
            ->setName('invite_admins');

            $app->map(['GET', 'POST'],
            '/invite_site_admins[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:invite_site_admins')
            ->add('\SolasMatch\UI\Lib\Middleware:authIsSiteAdmin')
            ->setName('invite_site_admins');

            $app->map(['GET', 'POST'],
            '/docusign_redirect_uri',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:docusign_redirect_uri')
            ->setName('docusign_redirect_uri');

            $app->map(['GET', 'POST'],
            '/docusign_hook',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:docusign_hook')
            ->setName('docusign_hook');

        $app->map(['GET', 'POST'],
            '/content_item/{content_id}/org/{org_id}[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:content_item')
            ->add('\SolasMatch\UI\Lib\Middleware:authUserForOrg_incl_community_officer')
            ->setName('content_item_org');

        $app->map(['GET', 'POST'],
            '/content_item/{content_id}[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:content_item')
            ->add('\SolasMatch\UI\Lib\Middleware:authIsSiteAdmin_any')
            ->setName('content_item');

        $app->map(['GET', 'POST'],
            '/content_item_increment_views/{id}[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:content_item_increment_views')
            ->setName('content_item_increment_views');

        $app->map(['GET', 'POST'],
            '/content_item_increment_views_t/{id}[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:content_item_increment_views_t')
            ->setName('content_item_increment_views_t');

        $app->get(
            '/download_attachment/{content_id}/is_image/{is_image}/sorting_order/{sorting_order}/org/{org_id}[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:download_attachment')
            ->add('\SolasMatch\UI\Lib\Middleware:authUserForOrg_incl_community_officer')
            ->setName('download_attachment_org');

        $app->get(
            '/download_attachment/{content_id}/is_image/{is_image}/sorting_order/{sorting_order}[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:download_attachment')
            ->add('\SolasMatch\UI\Lib\Middleware:authIsSiteAdmin_any')
            ->setName('download_attachment');

        $app->get(
            '/content_items/org/{org_id}[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:content_items')
//(**)incl NGO:            ->add('\SolasMatch\UI\Lib\Middleware:authUserForOrg_incl_community_officer')
            ->add('\SolasMatch\UI\Lib\Middleware:authIsSiteAdmin_any')
            ->setName('content_items_org');

        $app->get(
            '/content_items[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:content_items')
            ->add('\SolasMatch\UI\Lib\Middleware:authIsSiteAdmin_any')
            ->setName('content_items');

        $app->map(['GET'],
            '/content_list/{type}[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:content_list')
            ->add('\SolasMatch\UI\Lib\Middleware:authUserIsLoggedIn')
            ->setName('content_list');

        $app->map(['GET'],
            '/content_display/{item_id}[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:content_display')
            ->add('\SolasMatch\UI\Lib\Middleware:authUserIsLoggedIn')
            ->setName('content_display');

        $app->map(['GET'],
            '/content_list_t/{type}[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:content_list_t')
            ->setName('content_list_t');

        $app->map(['GET'],
            '/content_display_t/{item_id}[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:content_display_t')
            ->setName('content_display_t');

        $app->map(['GET', 'POST'],
            '/org/{org_id}/t_private[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:t_private')
            ->setName('t_private');

        $app->map(['DELETE'],
            '/user/{user_id}[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:delete_user')
            ->setName('delete_user');

        $app->map(['GET', 'POST'],
            '/org/t_create_org[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:t_create_org');

        $app->map(['GET', 'POST'],
            '/org/t_give_org_role[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:t_give_org_role');

        $app->get(
            '/org/{org_id}/t_download_community[/]',
            '\SolasMatch\UI\RouteHandlers\UserRouteHandler:t_download_community');
    }

    public function home(Request $request, Response $response, $args = [])
    {
        global $app, $template_data;

        $user_id = Common\Lib\UserSession::getCurrentUserID();
        $org_id = $args ? (int)$args['org_id'] : 0;

        $template_data = array_merge($template_data, ['current_page' => 'home']);
        if (empty($user_id)) return UserRouteHandler::render('index-home.tpl', $response);

        $userDao = new DAO\UserDao();
        $projectDao = new DAO\ProjectDao();
        $orgDao = new DAO\OrganisationDao();
        $adminDao = new DAO\AdminDao();

        if (!empty($template_data['ngo_orgs'])) {
            if ($org_id) {
                if ($template_data['ngo_orgs'][0]['organisation_id'] != $org_id) {
                    $projectDao->set_org_default_for_user($user_id, $org_id);
                    $template_data['ngo_orgs'] = $adminDao->get_orgs_if_ngo($user_id);
                }
            } else $org_id = $template_data['ngo_orgs'][0]['organisation_id'];
        }

        $claimed_tasks = $userDao->getFilteredUserClaimedTasks($user_id, 2, 4, 0, 0, 3);
        if (empty($claimed_tasks)) $claimed_tasks = [];

        $deadline_timestamps = [];
        $matecat_urls = [];
        $orgs = [];
        $org_names = [];
        $org_images = [];
        foreach ($claimed_tasks as $task) {
            $task_id = $task->getId();
            $deadline = $task->getDeadline();
            $selected_year   = (int)substr($deadline,  0, 4);
            $selected_month  = (int)substr($deadline,  5, 2);
            $selected_day    = (int)substr($deadline,  8, 2);
            $selected_hour   = (int)substr($deadline, 11, 2); // These are UTC, they will be recalculated to local time by JavaScript (we do not what the local time zone is)
            $selected_minute = (int)substr($deadline, 14, 2);
            $deadline_timestamps[$task_id] = gmmktime($selected_hour, $selected_minute, 0, $selected_month, $selected_day, $selected_year);

            if (!$projectDao->are_translations_not_all_complete($task, $projectDao->get_memsource_task($task_id))) $matecat_urls[$task_id] = 1;

            $project = $projectDao->getProject($task->getProjectId());
            $orgs[$task_id] = $project->getOrganisationId();
            $org_names[$task_id] = $orgDao->getOrganisation($orgs[$task_id])->getName();
            $org_images[$task_id] = $userDao->get_org_image($orgs[$task_id]);
        }

        $tasks = $userDao->getUserPageTasks($user_id, 4, 0, NULL, NULL, NULL);
        if (empty($tasks)) $tasks = [];
        $task_ids = [];
        foreach ($tasks as $task) {
            $task_id = $task->getId();
            array_push($task_ids, $task_id);
            $deadline = $task->getDeadline();
            $selected_year   = (int)substr($deadline,  0, 4);
            $selected_month  = (int)substr($deadline,  5, 2);
            $selected_day    = (int)substr($deadline,  8, 2);
            $selected_hour   = (int)substr($deadline, 11, 2); // These are UTC, they will be recalculated to local time by JavaScript (we do not what the local time zone is)
            $selected_minute = (int)substr($deadline, 14, 2);
            $deadline_timestamps[$task_id] = gmmktime($selected_hour, $selected_minute, 0, $selected_month, $selected_day, $selected_year);

            $project = $projectDao->getProject($task->getProjectId());
            $orgs[$task_id] = $project->getOrganisationId();
            $org_names[$task_id] = $orgDao->getOrganisation($orgs[$task_id])->getName();
            $org_images[$task_id] = $userDao->get_org_image($orgs[$task_id]);
        }
        $chunks = $userDao->getUserTaskChunks(...$task_ids);

        $extra_scripts  = "<script type=\"text/javascript\" src=\"{$app->getRouteCollector()->getRouteParser()->urlFor("home")}ui/js/Parameters.js\"></script>";
        $extra_scripts .= "<script type=\"text/javascript\" src=\"{$app->getRouteCollector()->getRouteParser()->urlFor("home")}ui/js/Home5.js\" async></script>";

        $extra_styles = "<link rel=\"stylesheet\" href=\"https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css\" /><link rel=\"stylesheet\" href=\"{$app->getRouteCollector()->getRouteParser()->urlFor("home")}resources/css/home_styles3.css\" />";

        $template_data = array_merge($template_data, [
            'user_id'       => $user_id,
            'org_id'        => $org_id,
            'roles'         => $org_id ? $adminDao->get_roles($user_id, $org_id) : 0,
            'siteLocation'  => Common\Lib\Settings::get('site.location'),
            'extra_scripts' => $extra_scripts,
            'extra_styles'  => $extra_styles,
            'claimed_tasks' => $claimed_tasks,
            'matecat_urls'  => $matecat_urls,
            'deadline_timestamps' => $deadline_timestamps,
            'tasks' => $tasks,
            'chunks' => $chunks,
            'org_images' => $org_images,
            'orgs' => $orgs,
            'org_names' => $org_names,
            'current_projects' => $org_id ? $projectDao->get_org_current_projects($org_id) : [],
            'completed_files'  => $org_id ? $projectDao->get_org_completed_files($org_id, 6) : [],
            'news' => $userDao->get_content_items(null, 1, null, 1, 1, null, null, null, 0, 0),
            'resources' => $org_id ? $userDao->get_content_items(null, 7, null, 1, 1, null, null, null, 0, 0) : $userDao->get_content_items(null, 2, null, 1, 1, null, null, null, 0, 0),
            'sesskey' => Common\Lib\UserSession::getCSRFKey(),
            ]);

        return UserRouteHandler::render('home_mariam.tpl', $response);
    }

    public function home_ngo(Request $request, Response $response, $args)
    {
        return $this->home($request, $response, $args);
    }

    public function t_home_ngo(Request $request, Response $response, $args)
    {
        $org_id = (int)$args['org_id'];

        $userDao = new DAO\UserDao();
        $projectDao = new DAO\ProjectDao();

        if ($data = self::t_validate($org_id)) {
            $user_id = $data['user']['id'];
            if (!empty($data['user_has_active_tasks'])) $claimed_tasks = LibAPI\PDOWrapper::call('getFilteredUserClaimedTasks', "$user_id,4,0,0,3,2");
            if (empty($claimed_tasks)) $claimed_tasks = [];

            $deadline_timestamps = [];
            $matecat_urls = [];
            $orgs = [];
            $org_names = [];
            $org_images = [];
            foreach ($claimed_tasks as $task) {
                $task_id = $task['id'];
                $deadline = $task['deadline'];
                $selected_year   = (int)substr($deadline,  0, 4);
                $selected_month  = (int)substr($deadline,  5, 2);
                $selected_day    = (int)substr($deadline,  8, 2);
                $selected_hour   = (int)substr($deadline, 11, 2); // These are UTC, they will be recalculated to local time by JavaScript (we do not what the local time zone is)
                $selected_minute = (int)substr($deadline, 14, 2);
                $deadline_timestamps[$task_id] = gmmktime($selected_hour, $selected_minute, 0, $selected_month, $selected_day, $selected_year);

                $task_model = new Common\Protobufs\Models\Task();
                $task_model->setProjectId($task['projectId']);
                $task_model->setTaskType($task['taskType']);
                if (!$projectDao->are_translations_not_all_complete($task_model, $projectDao->get_memsource_task($task_id))) $matecat_urls[$task_id] = 1;

                $result = LibAPI\PDOWrapper::call('getProject', $task['projectId'] . ',null,null,null,null,null,null,null,null,null,null,null,null');
                $project = $result[0];
                $orgs[$task_id] = $project['organisationId'];
                $result = LibAPI\PDOWrapper::call('getOrg', $orgs[$task_id] . ',null,null,null,null,null,null,null,null');
                $org_names[$task_id] = $result[0]['name'];
                $org_images[$task_id] = $userDao->get_org_image($orgs[$task_id]);
            }

            $tasks = LibAPI\PDOWrapper::call('getUserTopTasks', "$user_id,0,4,0,null,null,null");
            if (empty($tasks)) $tasks = [];
            $task_ids = [];
            foreach ($tasks as $task) {
                $task_id = $task['id'];
                array_push($task_ids, $task_id);
                $deadline = $task['deadline'];
                $selected_year   = (int)substr($deadline,  0, 4);
                $selected_month  = (int)substr($deadline,  5, 2);
                $selected_day    = (int)substr($deadline,  8, 2);
                $selected_hour   = (int)substr($deadline, 11, 2); // These are UTC, they will be recalculated to local time by JavaScript (we do not what the local time zone is)
                $selected_minute = (int)substr($deadline, 14, 2);
                $deadline_timestamps[$task_id] = gmmktime($selected_hour, $selected_minute, 0, $selected_month, $selected_day, $selected_year);

                $result = LibAPI\PDOWrapper::call('getProject', $task['projectId'] . ',null,null,null,null,null,null,null,null,null,null,null,null');
                $project = $result[0];
                $orgs[$task_id] = $project['organisationId'];
                $result = LibAPI\PDOWrapper::call('getOrg', $orgs[$task_id] . ',null,null,null,null,null,null,null,null');
                $org_names[$task_id] = $result[0]['name'];
                $org_images[$task_id] = $userDao->get_org_image($orgs[$task_id]);
            }
            $chunks = $userDao->getUserTaskChunks(...$task_ids);

            $data['current_projects'] = $projectDao->get_org_current_projects($org_id);
            $data['completed_files'] = $projectDao->get_org_completed_files($org_id, 6);
            $data['claimed_tasks'] = $claimed_tasks;
            $data['matecat_urls'] = $matecat_urls;
            $data['deadline_timestamps'] = $deadline_timestamps;
            $data['tasks'] = $tasks;
            $data['chunks'] = $chunks;
            $data['org_images'] = $org_images;
            $data['orgs'] = $orgs;
            $data['org_names'] = $org_names;
            $data['news']      = $userDao->get_content_items(null, 1, null, 1, 1, null, null, null, 0, 0);
            $data['resources'] = $userDao->get_content_items(null, 7, null, 1, 1, null, null, null, 0, 0);
        }
        $response->getBody()->write(json_encode($data));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function ngo_projects(Request $request, Response $response, $args)
    {
        global $app, $template_data;

        $user_id = Common\Lib\UserSession::getCurrentUserID();
        $org_id = (int)$args['org_id'];

        $template_data = array_merge($template_data, ['current_page' => 'ngo_projects']);

        $projectDao = new DAO\ProjectDao();
        $adminDao = new DAO\AdminDao();

        $extra_scripts  = "<script type=\"text/javascript\" src=\"{$app->getRouteCollector()->getRouteParser()->urlFor("home")}ui/js/Parameters.js\"></script>";
        $extra_scripts .= "<script type=\"text/javascript\" src=\"{$app->getRouteCollector()->getRouteParser()->urlFor("home")}ui/js/Home5.js\" async></script>";

        $extra_styles = "<link rel=\"stylesheet\" href=\"https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css\" /><link rel=\"stylesheet\" href=\"{$app->getRouteCollector()->getRouteParser()->urlFor("home")}resources/css/home_styles3.css\" />";

        $template_data = array_merge($template_data, [
            'siteLocation'  => Common\Lib\Settings::get('site.location'),
            'org_id'        => $org_id,
            'roles'         => $adminDao->get_roles($user_id, $org_id),
            'extra_scripts' => $extra_scripts,
            'extra_styles'  => $extra_styles,
            'current_projects' => $projectDao->get_org_current_projects($org_id, 1),
            'completed_files'  => $projectDao->get_org_completed_files($org_id, 500),
            'sesskey' => Common\Lib\UserSession::getCSRFKey(),
            ]);

        return UserRouteHandler::render('ngo_projects.tpl', $response);
    }

    public function t_ngo_projects(Request $request, Response $response, $args)
    {
        $org_id = (int)$args['org_id'];

        $projectDao = new DAO\ProjectDao();

        if ($data = self::t_validate($org_id)) {
            $data['current_page'] = 'ngo_projects';//(**)remove if new menu behaves differently
            $data['current_projects'] = $projectDao->get_org_current_projects($org_id, 1);
            $data['completed_files'] = $projectDao->get_org_completed_files($org_id, 500);
        }
        $response->getBody()->write(json_encode($data));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public static function t_validate($org_id)
    {
        $projectDao = new DAO\ProjectDao();
        $adminDao = new DAO\AdminDao();

        if ($_SERVER['HTTP_TWBKEY'] == Common\Lib\Settings::get('tarjimly.twb_key')) {
            $user_id = $_SERVER['HTTP_TWBID'];
            $roles = $adminDao->get_roles($user_id, $org_id);
            if ($roles&(SITE_ADMIN | PROJECT_OFFICER | COMMUNITY_OFFICER | NGO_ADMIN | NGO_PROJECT_OFFICER)) {
                $result = LibAPI\PDOWrapper::call('getUser', "$user_id,null,null,null,null,null,null,null,null");
                $user = $result[0];
                unset($user['password'], $user[3], $user['nonce'], $user[9]);
                $ngo_orgs = ($orgs = $adminDao->get_orgs_if_ngo($user_id)) ? $orgs : [];
                if (!empty($ngo_orgs)) {
                    if ($ngo_orgs[0]['organisation_id'] != $org_id) {
                        $projectDao->set_org_default_for_user($user_id, $org_id);
                        $ngo_orgs = $adminDao->get_orgs_if_ngo($user_id);
                    }
                }
                $all_claimed_tasks = LibAPI\PDOWrapper::call('getFilteredUserClaimedTasks', "$user_id,4,0,0,0,2");
                return ['user' => $user, 'user_has_active_tasks' => !empty($all_claimed_tasks), 'ngo_orgs' => $ngo_orgs, 'roles' => $roles, 'org_id' => $org_id];
            }
        }
        return [];
    }

    public function t_home_options(Request $request, Response $response)
    {
        $adminDao = new DAO\AdminDao();

        $data = [];
        if ($ngo_orgs = $adminDao->get_orgs_if_ngo($_SERVER['HTTP_TWBID'])) $data = ['ngo_orgs' => $ngo_orgs];
        $response->getBody()->write(json_encode($data));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function task_type_details(Request $request, Response $response)
    {
        $response->getBody()->write(json_encode(Common\Enums\TaskTypeEnum::$enum_to_UI));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function t_org_profile(Request $request, Response $response, $args)
    {
        $org_id = (int)$args['org_id'];

        $adminDao = new DAO\AdminDao();
        $projectDao = new DAO\ProjectDao();
        $userDao = new DAO\UserDao();

        if ($data = UserRouteHandler::t_validate($org_id)) {
            $current_user_id = $data['user']['id'];
            $roles = $adminDao->get_roles($current_user_id, $org_id);

            $result = LibAPI\PDOWrapper::call('getOrg', "$org_id,null,null,null,null,null,null,null,null");
            $org = $result[0];

            $post = $request->getParsedBody();

            if ($roles&(SITE_ADMIN | PROJECT_OFFICER | COMMUNITY_OFFICER | NGO_ADMIN)) {
                if (isset($post['revokeUser'])) {
                    $user_id = (int)$post['revokeUser'];
                    $adminDao->adjust_org_admin($user_id, $org_id, NGO_ADMIN | NGO_PROJECT_OFFICER | NGO_LINGUIST, 0, 1);
                    $adminDao->adjust_org_admin($user_id, 0, 0, LINGUIST);
                    error_log("t revokeUser($user_id, $org_id) by $current_user_id");
                    return $response;
                } elseif (isset($post['revokeOrgAdmin'])) {
                    $user_id = (int)$post['revokeOrgAdmin'];
                    $adminDao->adjust_org_admin($user_id, $org_id, NGO_ADMIN, NGO_PROJECT_OFFICER, 1);
                    error_log("t revokeOrgAdmin($user_id, $org_id) by $current_user_id");
                    return $response;
                } elseif (isset($post['revokeOrgPO'])) {
                    $user_id = (int)$post['revokeOrgPO'];
                    $adminDao->adjust_org_admin($user_id, $org_id, NGO_PROJECT_OFFICER, NGO_LINGUIST);
                    error_log("t revokeOrgPO($user_id, $org_id) by $current_user_id");
                    return $response;
                } elseif (isset($post['makeOrgAdmin'])) {
                    $user_id = (int)$post['makeOrgAdmin'];
                    $adminDao->adjust_org_admin($user_id, $org_id, 0, NGO_ADMIN, 1);
                    error_log("t makeOrgAdmin($user_id, $org_id) by $current_user_id");
                    return $response;
                } elseif (isset($post['makeOrgPO'])) {
                    $user_id = (int)$post['makeOrgPO'];
                    $adminDao->adjust_org_admin($user_id, $org_id, 0, NGO_PROJECT_OFFICER);
                    error_log("t makeOrgPO($user_id, $org_id) by $current_user_id");
                    return $response;
                } elseif (isset($post['emails'])) {
                    $not_verified = 0;
                    $number = 0;
                    $emails = explode(',', $post['emails']);
                    foreach ($emails as $email) {
                        $email = trim($email);
                        if (Lib\Validator::validateEmail($email)) {
                            $result = LibAPI\PDOWrapper::call('getUser', 'null,null,' . LibAPI\PDOWrapper::cleanseWrapStr($email) . ',null,null,null,null,null,null');
                            if (!empty($result)) {
                                $user_id = $result[0]['id'];
                                if ($userDao->isUserVerified($user_id)) {
                                    $adminDao->adjust_org_admin($user_id, $org_id, 0, 2, 2);
                                    $adminDao->adjust_org_admin_source_of_user($user_id, $org_id, 1, $current_user_id);
                                    $number++;
                                } else $not_verified++;
                            } else {
                                $adminDao->insert_special_registration($post['role'], $email, $org_id, $current_user_id);
                                $number++;
                            }
                        }
                    }
                    $data = ['number'=> $number];
                    if ($not_verified) $data['warning'] = 'At least one email was not verified and must be verified before inviting';
                    $response->getBody()->write(json_encode($data));
                    return $response->withHeader('Content-Type', 'application/json');
                }
            }
            $data['roles'] = $roles;
            $data['current_page'] = 'org-public-profile';//(**)remove if new menu behaves differently
            $data['org'] = $org;
            $oms = $adminDao->getOrgMembers($org_id);
            foreach ($oms as $key => $om) unset($oms[$key]['password'], $oms[$key][3], $oms[$key]['nonce'], $oms[$key][9]);
            $data['orgMembers'] = $oms;
            $data['entitlements'] = $projectDao->get_entitlements($org_id);
            $data['org_image'] = $userDao->get_org_image($org_id);
            $data['invites'] = $adminDao->get_special_registration_records($org_id);
            $data['ngo_reg_link'] = $userDao->get_ngo_reg_link("$org_id");
        }
        $response->getBody()->write(json_encode($data));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function t_user_tasks(Request $request, Response $response, $args)
    {
        $org_id = (int)$args['org_id'];
        $user_id = (int)$args['user_id'];

        if ($data = UserRouteHandler::t_validate($org_id)) {
            $result = LibAPI\PDOWrapper::call('get_user_tasks', "$org_id,$user_id");
            if (empty($result)) $result = [];
            $data['user_tasks'] = $result;
        }
        $response->getBody()->write(json_encode($data));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function task_stream(Request $request, Response $response)
    {
        global $app, $template_data;
        $selectedTaskType           = 0;
        $selectedSourceLanguageCode = 0;

        $user_id = Common\Lib\UserSession::getCurrentUserID();
        $userDao = new DAO\UserDao();
        $orgDao = new DAO\OrganisationDao();
        $projectDao = new DAO\ProjectDao();
        $taskDao = new DAO\TaskDao();
        $adminDao = new DAO\AdminDao();

        $siteLocation = Common\Lib\Settings::get('site.location');
        $itemsPerScrollPage = 6;
        $offset = 0;
        $topTasksCount = 0;
        $topTasks = [];

        if ($request->getMethod() === 'POST') {
            $post = $request->getParsedBody();

            if (isset($post['taskTypes'])) {
                $selectedTaskType = $post['taskTypes'];
            }
            if (isset($post['sourceLanguage'])) {
                $selectedSourceLanguageCode = $post['sourceLanguage'];
            }
        }

         // Post or route handler may return '0', need an explicit zero
         $selectedTaskType = (int)$selectedTaskType;
         if ($selectedSourceLanguageCode === '0') $selectedSourceLanguageCode = 0;

         $filter_type   = NULL;
         $filter_source = NULL;
         $filter_target = NULL;
         // Identity tests (also in template) because a language code string evaluates to zero; (we use '0' because URLs look better that way)
         if ($selectedTaskType           !== 0) $filter_type = $selectedTaskType;
         if ($selectedSourceLanguageCode !== 0) {
             $codes = explode('_', $selectedSourceLanguageCode);
             $filter_source = $codes[0];
             $filter_target = $codes[1];
         }

         try {
             if ($user_id) {
                 $topTasks      = $userDao->getUserPageTasks($user_id, $itemsPerScrollPage, $offset, $filter_type, $filter_source, $filter_target);
                 $topTasksCount = intval($userDao->getUserPageTasksCount($user_id, $filter_type, $filter_source, $filter_target));
             }
         } catch (\Exception $e) {
             $topTasks = [];
             $topTasksCount = 0;
         }

        $deadline_timestamps = array();
        $projectAndOrgs = array();
        $taskImages = array();
        $tasksIds = array();
        $max_translation_deadlines = [];

        $pages = ceil($topTasksCount/6);
            foreach ($topTasks as $topTask) {
                $taskId = $topTask->getId();
                array_push($tasksIds,$taskId);
                $project = $projectDao->getProject($topTask->getProjectId());
                $org_id = $project->getOrganisationId();
                $org = $orgDao->getOrganisation($org_id);
                $deadline = $topTask->getDeadline();
                $selected_year   = (int)substr($deadline,  0, 4);
                $selected_month  = (int)substr($deadline,  5, 2);
                $selected_day    = (int)substr($deadline,  8, 2);
                $selected_hour   = (int)substr($deadline, 11, 2); // These are UTC, they will be recalculated to local time by JavaScript (we do not what the local time zone is)
                $selected_minute = (int)substr($deadline, 14, 2);
                $deadline_timestamps[$taskId] = gmmktime($selected_hour, $selected_minute, 0, $selected_month, $selected_day, $selected_year);

                $projectUri = "{$siteLocation}project/{$project->getId()}/view";
                $projectName = $project->getTitle();
                $orgUri = "{$siteLocation}org/{$org_id}/profile";
                $orgName = $org->getName();
                $projectAndOrgs[$taskId] = sprintf(
                    Lib\Localisation::getTranslation('common_part_of_for'),
                    $projectUri,
                    htmlspecialchars($projectName, ENT_COMPAT, 'UTF-8'),
                    $orgUri,
                    htmlspecialchars($orgName, ENT_COMPAT, 'UTF-8')
                );

                $taskImages[$taskId] = '';
                if ($project->getImageApproved() && $project->getImageUploaded()) {
                    $taskImages[$taskId] = "{$siteLocation}project/{$project->getId()}/image";
                }
                $max_translation_deadlines[$taskId] = $projectDao->max_translation_deadline($topTask);
            }

        $extra_scripts  = "<script type=\"text/javascript\" src=\"{$app->getRouteCollector()->getRouteParser()->urlFor("home")}ui/js/Parameters.js\"></script>";
        $extra_scripts .= "<script type=\"text/javascript\" src=\"{$app->getRouteCollector()->getRouteParser()->urlFor("home")}ui/js/Home5.js\" async></script>";
        $extra_scripts .= "<script type=\"text/javascript\"  src=\"{$app->getRouteCollector()->getRouteParser()->urlFor("home")}ui/js/pagination_task_stream.js\" defer ></script>";

        $org_admin = false;
        if (empty($topTasks) && !empty($user_id)) {
            $org_admin = $adminDao->isSiteAdmin_any_or_org_admin_any_for_any_org($user_id);
        }

        $chunks = [];
        if (!empty($user_id)) {
            $chunks = $userDao->getUserTaskChunks(...$tasksIds);
        }

        $template_data = array_merge($template_data, array(
            'siteLocation' => $siteLocation,
            'active_languages' => !empty($user_id) ? $taskDao->get_active_languages($user_id) : [],
            'selectedTaskType' => $selectedTaskType,
            'selectedSourceLanguageCode' => $selectedSourceLanguageCode,
            'selectedTargetLanguageCode' => 0,
            'topTasks' => $topTasks,
            'chunks' => $chunks,
            'deadline_timestamps' => $deadline_timestamps,
            'projectAndOrgs' => $projectAndOrgs,
            'taskImages' => $taskImages,
            'itemsPerScrollPage' => min($itemsPerScrollPage, $topTasksCount),
            'extra_scripts' => $extra_scripts,
            'user_id' => $user_id,
            'org_admin' => $org_admin,
            'page_count' => $pages,
            'roles' => !empty($user_id) ? $adminDao->get_roles($user_id) : 0,
            'max_translation_deadlines' => $max_translation_deadlines,
        ));
        return UserRouteHandler::render('task_stream.tpl', $response);
    }

    public function task_stream_AJAX(Request $request, Response $response, $args)
    {
        $currentScrollPage          = !empty($args['page_no']) ? (int)$args['page_no'] : 1;
        $selectedTaskType           = !empty($args['tt'])      ? (int)$args['tt'] : NULL;
        $selectedSourceLanguageCode = !empty($args['sl'])      ? (int)$args['sl'] : NULL;
        $selectedTargetLanguageCode = !empty($args['tl'])      ? (int)$args['tl'] : NULL;

        $user_id = Common\Lib\UserSession::getCurrentUserID();
        $userDao = new DAO\UserDao();
        $orgDao = new DAO\OrganisationDao();
        $projectDao = new DAO\ProjectDao();

        $siteLocation = Common\Lib\Settings::get('site.location');
        $itemsPerScrollPage = 6;
        $offset = ($currentScrollPage - 1) * $itemsPerScrollPage;
        $topTasks = [];

        $selectedTaskType = (int)$selectedTaskType;
        $filter_source = NULL;
        $filter_target = NULL;
        if (!is_null($selectedSourceLanguageCode)) {
         
            $filter_source = $selectedSourceLanguageCode;           
        }

        if (!is_null($selectedTargetLanguageCode)) {        
           
            $filter_target = $selectedTargetLanguageCode;
        }

        try {
            if ($user_id) {
                $topTasks = $userDao->getUserPageTasks($user_id, $itemsPerScrollPage, $offset, $selectedTaskType, $filter_source, $filter_target);
            }
        } catch (\Exception $e) {
            $topTasks = [];
        }

        $projectAndOrgs = [];
        $taskImages = [];
        $tasksIds = [];
        $max_translation_deadlines = [];
        foreach ($topTasks as $topTask) {
            $topTask->setTitle(Lib\TemplateHelper::uiCleanseHTMLNewlineAndTabs($topTask->getTitle()));
            $topTask->getSourceLocale()->setLanguageName(Lib\TemplateHelper::getLanguageAndCountryNoCodes($topTask->getSourceLocale()));
            $topTask->getTargetLocale()->setLanguageName(Lib\TemplateHelper::getLanguageAndCountryNoCodes($topTask->getTargetLocale()));
            $taskId = $topTask->getId();
            array_push($tasksIds,$taskId);
            $project = $projectDao->getProject($topTask->getProjectId());
            $org_id = $project->getOrganisationId();
            $org = $orgDao->getOrganisation($org_id);
            $projectUri = "{$siteLocation}project/{$project->getId()}/view";
            $projectName = $project->getTitle();
            $orgUri = "{$siteLocation}org/{$org_id}/profile";
            $orgName = $org->getName();

            $projectAndOrgs[$taskId] = sprintf(
                Lib\Localisation::getTranslation('common_part_of_for'),
                $projectUri,
                htmlspecialchars($projectName, ENT_COMPAT, 'UTF-8'),
                $orgUri,
                htmlspecialchars($orgName, ENT_COMPAT, 'UTF-8')
            );

            $taskImages[$taskId] = '';
            if ($project->getImageApproved() && $project->getImageUploaded()) {
                $taskImages[$taskId] = "{$siteLocation}project/{$project->getId()}/image";
            }
            $max_translation_deadlines[$taskId] = $projectDao->max_translation_deadline($topTask);
        }
        $chunks =  $userDao->getUserTaskChunks(...$tasksIds);
 
        $results = json_encode(['tasks' => $topTasks, 'images' => $taskImages, 'projects' => $projectAndOrgs, 'chunks' => $chunks, 'max_translation_deadlines' => $max_translation_deadlines]);
        $response->getBody()->write($results);
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function register(Request $request, Response $response, $args)
    {
        global $app, $template_data;

        $userDao = new DAO\UserDao();
        $langDao = new DAO\LanguageDao();
        $adminDao = new DAO\AdminDao();

        if (!empty($_GET['language'])) $_SESSION['siteLanguage'] = $_GET['language'];
        if (!empty($args['track_code'])) $_SESSION['track_code'] = $args['track_code'];
        $email = '';
        $error = null;
        if (!empty($args['reg_data'])) {
            $_SESSION['reg_data'] = $args['reg_data'];
            [$email, $error] = $adminDao->get_special_registration();
            if ($error) {
                UserRouteHandler::flashNow('error', $error);
                $template_data = array_merge($template_data, ['disabled' => 1]);
            }
        }
        $google_site_key = Common\Lib\Settings::get('google.captcha_site_key');
        $google_secret_key = Common\Lib\Settings::get('google.captcha_secret_key');

        $extra_scripts  = '<script src="https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/2.3.2/js/bootstrap.min.js" type="text/javascript"></script>';
        $extra_scripts .= '<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-validate/1.19.2/jquery.validate.min.js" type="text/javascript"></script>';
        $extra_scripts .= '<script src="https://www.google.com/recaptcha/api.js?render=' . $google_site_key . '" type="text/javascript"></script>';
        $extra_scripts .= '<script type="text/javascript">
        $().ready(function() {
            $("#registerform").validate({
                rules: {
                    first_name: "required",
                    last_name: "required",
                    password: {
                        required: true,
                        minlength: 5
                    },
                    confirm_password: {
                        required: true,
                        minlength: 5,
                        equalTo: "#password"
                    },
                    email: {
                        required: true,
                        email: true
                    },
                    age_consent: "required",
                    conduct_consent: "required",
                   
                },
                messages: {
                    first_name: "Please enter your First name",
                    last_name: "Please enter your Last name",
                    password: {
                        required: "Please provide a password",
                        minlength: "Your password must be at least 5 characters long"
                    },
                    confirm_password: {
                        required: "Please provide a password",
                        minlength: "Your password must be at least 5 characters long",
                        equalTo: "Please enter the same password as above"
                    },
                    email: "Please enter a valid email address",
                    age_consent: "Please ensure you are above 18 years of age",
                    conduct_consent: "You need to agree to this to proceed",
                }
            });
            $("#tool").tooltip();
        });
        </script>';
        $extra_scripts .= '<script type="text/javascript">
        grecaptcha.ready(function () {
            grecaptcha.execute("' . $google_site_key . '", { action: "kp_registration"}).then(function (token) {
                document.getElementById("g_response").value = token;
            });
        });
        </script>';
        $template_data = array_merge($template_data, array('extra_scripts' => $extra_scripts));

        $sesskey = Common\Lib\UserSession::getCSRFKey();

        if ($request->getMethod() === 'POST' && sizeof($request->getParsedBody()) > 2 && !$error) {
            $post = $request->getParsedBody();
            if ($fail_CSRF = Common\Lib\UserSession::checkCSRFKey($post, 'register')) return $response->withStatus(302)->withHeader('Location', $fail_CSRF);
            $ip = $_SERVER['REMOTE_ADDR'];
            // post request to Google recaptcha server
            $data = array('secret' => $google_secret_key, 'response' => $post['g-recaptcha-response']);
            $options = array(
                'http' => array(
                    'header'  => "Content-type: application/x-www-form-urlencoded\r\n",
                    'method'  => 'POST',
                    'content' => http_build_query($data)
                )
            );
            $context = stream_context_create($options);
            $google_response = file_get_contents('https://www.google.com/recaptcha/api/siteverify', false, $context);
            if (!empty($google_response)) {
                $response_keys = json_decode($google_response, true);
                if($response_keys['success'] != 1) {
                    $error = 'Oops! something went wrong, please try again.';
                    // Get exact response message why it has been flagged as spam
                    $g_response = $response_keys['error-codes'][0];
                    error_log("$error: $ip Google_response: $g_response");
                }
            } else {
                error_log("Spam response from Google empty ip: $ip");
            }

            Common\Lib\UserSession::clearCurrentUserID();
            if (!Lib\Validator::validateEmail($post['email']) || ($email && $post['email'] != $email)) {
                $error = Lib\Localisation::getTranslation('register_1');
            } elseif (!Lib\TemplateHelper::isValidPassword($post['password'])) {
                $error = Lib\Localisation::getTranslation('register_2');
            } elseif ($user = $userDao->getUserByEmail($post['email'])) {
                if ($userDao->isUserVerified($user->getId())) {
                    $error = sprintf(Lib\Localisation::getTranslation('register_3'), $app->getRouteCollector()->getRouteParser()->urlFor('login'));
                } else {
                    $error = 'User is not verified, check your email and click on the verification link.';
                }
            } elseif (empty($post['first_name'])) {
                $error = 'You did not enter First name';
            } elseif (empty($post['last_name'])) {
                $error = 'You did not enter Last name';
            }

            if (is_null($error)) {
                $email = $post['email'];
                $first_name = $post['first_name'];
                $last_name = $post['last_name'];
                array_key_exists('newsletter_consent', $post) ? $communications_consent = 1 : $communications_consent = 0;

                $ch = curl_init(Common\Lib\Settings::get('tarjimly.url') . '/api/v3/admins/users?email=' . urlencode($email));
                curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . Common\Lib\Settings::get('tarjimly.api_key')]);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                $result_json = curl_exec($ch);
                $errno = curl_errno($ch);
                $responseCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                error_log("un/pw register errno: $errno, responseCode: $responseCode");
                $json = 0;
                if ($responseCode == 200) $json = json_decode($result_json, true);
                if ($errno || $responseCode != 200) UserRouteHandler::flashNow('error', 'Connection to Tarjimly failed, please try again.');
                elseif (!empty($json)) {
                    UserRouteHandler::flashNow('error', 'TWB and Tarjimly recently merged. You already have an account, please log in <a href="' . $app->getRouteCollector()->getRouteParser()->urlFor('login') . '">here</a>');
                } else {
                    // Create a new User
                    $nonce = Common\Lib\Authentication::generateNonce();
                    $password = Common\Lib\Authentication::hashPassword($post['password'], $nonce);
                    $result = LibAPI\PDOWrapper::call('userInsertAndUpdate', LibAPI\PDOWrapper::cleanseWrapStr($email) . ",$nonce," . LibAPI\PDOWrapper::cleanseNullOrWrapStr($password) . ',null,null,null,null,null');
                    $user_id = $result[0]['id'];
                    LibAPI\PDOWrapper::call('create_empty_role', LibAPI\PDOWrapper::cleanse($user_id));
                    LibAPI\PDOWrapper::call('insert_communications_consent', LibAPI\PDOWrapper::cleanse($user_id) . ',' . LibAPI\PDOWrapper::cleanse($communications_consent));
                    LibAPI\PDOWrapper::call('userPersonalInfoInsertAndUpdate', 'null,' . LibAPI\PDOWrapper::cleanse($user_id) . ',' . LibAPI\PDOWrapper::cleanseNullOrWrapStr($first_name) . ',' . LibAPI\PDOWrapper::cleanseNullOrWrapStr($last_name) . ',null,null,1786,null,null,null,null,0');
                    LibAPI\PDOWrapper::call('registerUser', LibAPI\PDOWrapper::cleanseNull($user_id) . ',' . LibAPI\PDOWrapper::cleanseWrapStr(md5(uniqid(rand()))));
                    LibAPI\PDOWrapper::call('insert_queue_request', '3,13,' . LibAPI\PDOWrapper::cleanse($user_id) . ",0,0,0,0,0,''");
                    UserRouteHandler::flashNow('success', sprintf(Lib\Localisation::getTranslation('register_4'), $app->getRouteCollector()->getRouteParser()->urlFor('login')));
                }
            } else {
                if ($error === 'Oops! something went wrong, please try again.') {
                    $template_data = array_merge($template_data, ['first_name' => $post['first_name'], 'last_name' => $post['last_name'], 'email' => $post['email']]);
                    UserRouteHandler::flashNow('error', $error);
                }
            }
        } else {
            if ($email) $template_data = array_merge($template_data, ['email' => $email]);
        }
        if ($error) $template_data = array_merge($template_data, ['error' => $error]);
        $template_data = array_merge($template_data, [
            'siteLocation' => Common\Lib\Settings::get('site.location'),
            'tarjimly' => Common\Lib\Settings::get('tarjimly.url'),
            'sesskey' => $sesskey,
        ]);
        return UserRouteHandler::render('user/register.tpl', $response);
    }

    public function changeEmail(Request $request, Response $response, $args)
    {
        global $app, $template_data;
        $user_id = (int)$args['user_id'];

        $userDao = new DAO\UserDao();
        $adminDao = new DAO\AdminDao();
        $loggedInUserId = Common\Lib\UserSession::getCurrentUserID();

        $sesskey = Common\Lib\UserSession::getCSRFKey();

        $error = '';
        if ($request->getMethod() === 'POST' && sizeof($request->getParsedBody()) > 1) {
            $post = $request->getParsedBody();
            if ($fail_CSRF = Common\Lib\UserSession::checkCSRFKey($post, 'changeEmail')) return $response->withStatus(302)->withHeader('Location', $fail_CSRF);

            if (!Lib\Validator::validateEmail($post['email'])) {
                $error = Lib\Localisation::getTranslation('register_1');
            } elseif ($userDao->getUserByEmail($post['email'])) {
                $error = Lib\Localisation::getTranslation('common_new_email_already_used');
            }

            if (!$error && ($adminDao->get_roles($loggedInUserId) & (SITE_ADMIN | PROJECT_OFFICER | COMMUNITY_OFFICER))) {
                $user = $userDao->getUser($user_id);
                if (!($success = $userDao->changeEmail($user_id, $post['email'], $user->getEmail()))) {
                    UserRouteHandler::flashNow('success', '');
                } else {
                    UserRouteHandler::flashNow('success', $success);
                }
            }
        }
        if ($error) $template_data = array_merge($template_data, ['error' => $error]);
        $template_data = array_merge($template_data, ['user_id' => $user_id, 'sesskey' => $sesskey]);
        return UserRouteHandler::render('user/change-email.tpl', $response);
    }

    public function emailVerification(Request $request, Response $response, $args)
    {
        global $app, $template_data;
        $uuid = $args['uuid'];

        $userDao = new DAO\UserDao();

        $result = LibAPI\PDOWrapper::call('getRegisteredUser', LibAPI\PDOWrapper::cleanseWrapStr($uuid));
        if (empty($result)) {
            UserRouteHandler::flash('error', Lib\Localisation::getTranslation('email_verification_7'));
            return $response->withStatus(302)->withHeader('Location', $app->getRouteCollector()->getRouteParser()->urlFor('home'));
        }
        $user = $result[0];
        $email = $user['email'];

        $sesskey = Common\Lib\UserSession::getCSRFKey();

        if ($request->getMethod() === 'POST') {
            $post = $request->getParsedBody();
            if ($fail_CSRF = Common\Lib\UserSession::checkCSRFKey($post, 'emailVerification')) return $response->withStatus(302)->withHeader('Location', $fail_CSRF);
            if (isset($post['verify'])) {
                $ch = curl_init(Common\Lib\Settings::get('tarjimly.url') . '/api/v3/admins/users?email=' . urlencode($email));
                curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . Common\Lib\Settings::get('tarjimly.api_key')]);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                $result_json = curl_exec($ch);
                $errno = curl_errno($ch);
                $responseCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                error_log("un/pw verification errno: $errno, responseCode: $responseCode");
                $json = 0;
                if ($responseCode == 200) $json = json_decode($result_json, true);
                if (!$errno && $responseCode == 200) {
                    if (!empty($json)) {
                        UserRouteHandler::flash('error', 'TWB and Tarjimly recently merged. You already have an account, please log in.');
                        return $response->withStatus(302)->withHeader('Location', $app->getRouteCollector()->getRouteParser()->urlFor('login'));
                    }

                    $user_id = $user['id'];
                    $result = LibAPI\PDOWrapper::call('getUserPersonalInfo', 'null,' . LibAPI\PDOWrapper::cleanse($user_id) . ',null,null,null,null,null,null,null,null,null,null');
                    $info = $result[0];

                    [$t_role, $org_id, $o_role] = $this->get_requested_t_role($user_id, $email);
                    $data = [[
                        'firstName' => $info['firstName'],
                        'lastName' => $info['lastName'],
                        'role' => $t_role,
                        'email' => $email,
                        'consentToEmail' => $userDao->get_communications_consent($user_id) ? true : false,
                        'password' => $user['password'],
                        'nonce' => "{$user['nonce']}",
                        'emailVerified' => true,
                        'twbId' => "$user_id"]];
                    if ($org_id) {
                        $result = LibAPI\PDOWrapper::call('get_t_org_id', LibAPI\PDOWrapper::cleanse($org_id));
                        if (!empty($result)) {
                          $data[0]['organizationId'] = "{$result[0]['t_org_id']}";
                          if (!empty($o_role)) $data[0]['orgRole'] = $o_role;
                        }
                    }
                    $ch = curl_init(Common\Lib\Settings::get('tarjimly.url') . '/api/v3/admins/users/bulk-create');
                    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
                    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json', 'Authorization: Bearer ' . Common\Lib\Settings::get('tarjimly.api_key')]);
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                    $result_json = curl_exec($ch);
                    $errno = curl_errno($ch);
                    $responseCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                    error_log("un/pw verification bulk-create errno: $errno, responseCode: $responseCode");
                    $json = 0;
                    if ($responseCode == 200) $json = json_decode($result_json, true);
                    if (!$errno && !empty($json)) {
                        if ($userDao->finishRegistration($uuid)) {
                            error_log("email verification, Login: $email");
                            return $this->set_session_redirect($response, 0, $user);
                        } else {
                            UserRouteHandler::flash('error', 'Failed to finish registration.');
                        }
                        return $response->withStatus(302)->withHeader('Location', $app->getRouteCollector()->getRouteParser()->urlFor('login'));
                    } else {
                        UserRouteHandler::flashNow('error', 'Connection to Tarjimly failed, please try again.');
                    }
                } else {
                    UserRouteHandler::flashNow('error', 'Connection to Tarjimly failed, please try again.');
                }
            }
        }

        $template_data = array_merge($template_data, ['uuid' => $uuid, 'sesskey' => $sesskey]);

        return UserRouteHandler::render('user/email.verification.tpl', $response);
    }

    public function set_session_redirect(Response $response, $login, $user, $aidworker = 0)
    {
        global $app;

        $adminDao = new DAO\AdminDao();
        $userDao = new DAO\UserDao();

        $user_id = $user['id'];
        Common\Lib\UserSession::setSession($user_id);

        $iv = openssl_random_pseudo_bytes(16);
        $ciphertext_raw = openssl_encrypt("$iv$user_id;" . time(), 'aes-256-cbc', base64_decode(Common\Lib\Settings::get('badge.key')), OPENSSL_RAW_DATA, $iv);
        $hmac = hash_hmac('sha256', $ciphertext_raw, base64_decode(Common\Lib\Settings::get('badge.key')), true);
        Common\Lib\UserSession::setAccessToken(bin2hex("$iv$hmac$ciphertext_raw"));

        $request_url = null;
        if ($login) {
            $request_url = Common\Lib\UserSession::getReferer();
            Common\Lib\UserSession::clearReferer();

            // Check have we previously been redirected from SAML to do login, if so get return address so we can redirect to it below
            if (!$request_url) {
                if (!empty($_SESSION['return_to_SAML_url'])) {
                    $request_url = $_SESSION['return_to_SAML_url'];
                }
            }
            unset($_SESSION['return_to_SAML_url']);
        }
        if (!empty($_SESSION['siteLanguage'])) Common\Lib\UserSession::setUserLanguage($_SESSION['siteLanguage']);
        else Common\Lib\UserSession::setUserLanguage('en');
        $userDao->setRequiredProfileCompletedinSESSION($user_id);

        if ($request_url) {
            return $response->withStatus(302)->withHeader('Location', $request_url); // Redirect to homepage, or the page the page user was previously on e.g. if their session timed out and they are logging in again.
        } else {
            $terms_accepted = $userDao->terms_accepted($user_id);
            if ($terms_accepted < 2) {
                $message = $adminDao->copy_roles_from_special_registration($user_id, $user['email'], $aidworker);
                if ($message) UserRouteHandler::flash('error', $message);
            }
            if ($adminDao->isSiteAdmin_any_or_org_admin_any_for_any_org($user_id)) {
                if ($terms_accepted == 1) return $response->withStatus(302)->withHeader('Location', $app->getRouteCollector()->getRouteParser()->urlFor('googleregister', ['user_id' => $user_id]));
                if ($terms_accepted  < 3) $userDao->update_terms_accepted($user_id, 3);
                $orgs = $adminDao->get_orgs_if_ngo($user_id);
                if (!empty($orgs)) {
                    $result = LibAPI\PDOWrapper::call('get_ngo_on_tarjimly', "$user_id");
                    if (!empty($result)) return $response->withStatus(302)->withHeader('Location', Common\Lib\Settings::get('tarjimly.web') . '/login?twb=1');
                    return $response->withStatus(302)->withHeader('Location', $app->getRouteCollector()->getRouteParser()->urlFor('home_ngo', ['org_id' => $orgs[0]['organisation_id']]));
                }
                return $response->withStatus(302)->withHeader('Location', $app->getRouteCollector()->getRouteParser()->urlFor('home'));
            } else {
                if ($user['languageCode']) {
                    if ($message = $userDao->get_post_login_message($user_id)) {
                        UserRouteHandler::flash('error', $message);
                        return $response->withStatus(302)->withHeader('Location', $app->getRouteCollector()->getRouteParser()->urlFor('user-private-profile', ['user_id' => $user_id]));
                    }
                    if (!$userDao->seen_tutorial($user_id)) return $response->withStatus(302)->withHeader('Location', Common\Lib\Settings::get('site.location') . 'virtual-tour.html');
                    return $response->withStatus(302)->withHeader('Location', $app->getRouteCollector()->getRouteParser()->urlFor('home'));
                } else {
                    if ($terms_accepted == 1) {
                        // Since they are logged in (via Google)...
                        return $response->withStatus(302)->withHeader('Location', $app->getRouteCollector()->getRouteParser()->urlFor('googleregister', ['user_id' => $user_id]));
                    }
                    return $response->withStatus(302)->withHeader('Location', $app->getRouteCollector()->getRouteParser()->urlFor('user-private-profile', ['user_id' => $user_id]));
                }
            }
        }
    }

    public function get_requested_t_role($user_id, $email) {
        $adminDao = new DAO\AdminDao();

        if (!empty($_SESSION['track_code']) && substr($_SESSION['track_code'], 0, 8) === 'org_ling') {
            if ($org_id = $adminDao->decode_ngo_reg_link(substr($_SESSION['track_code'], 8))) return ['translator', $org_id, ''];
            return ['translator', 0, ''];
        }
        if (empty($_SESSION['reg_data'])) return ['translator', 0, ''];
        $result = LibAPI\PDOWrapper::call('get_special_registration', LibAPI\PDOWrapper::cleanseWrapStr($_SESSION['reg_data']) . ',' . LibAPI\PDOWrapper::cleanseWrapStr(Common\Lib\Settings::get('site.reg_key')) . ',' . LibAPI\PDOWrapper::cleanse($user_id) . ',' . LibAPI\PDOWrapper::cleanseWrapStr($email));
        if (empty($result)) return ['translator', 0, ''];
        $special_registration = $result[0];
        $roles = $special_registration['roles'];
        $org_id = $special_registration['org_id'];
        if ($special_registration['mismatch']) return ['translator', 0, ''];

        if ($roles == NGO_LINGUIST || $roles == (NGO_LINGUIST | LINGUIST)) return ['translator', $org_id, ''];
        if ($roles == LINGUIST) return ['translator', 0, ''];
        if ($roles&(SITE_ADMIN | PROJECT_OFFICER | COMMUNITY_OFFICER | FINANCE | AIDWORKER)) return ['aidworker', 0, ''];
        if ($roles&NGO_ADMIN) return ['aidworker', $org_id, 'admin'];
        return ['aidworker', $org_id, ''];
    }

    public function invite_admins(Request $request, Response $response, $args)
    {
        global $app, $template_data;

        $adminDao = new DAO\AdminDao();
        $userDao = new DAO\UserDao();
        $orgDao = new DAO\OrganisationDao();      
        $org_id = (int)$args['org_id'];
        $org = $orgDao->getOrganisation($org_id);
        $admin_id = Common\Lib\UserSession::getCurrentUserID();
        $roles = $adminDao->get_roles($admin_id, $org_id);

        $sesskey = Common\Lib\UserSession::getCSRFKey();

        if ($request->getMethod() === 'POST') {
            $post = $request->getParsedBody();
            if ($fail_CSRF = Common\Lib\UserSession::checkCSRFKey($post, 'invite_admins')) return $response->withStatus(302)->withHeader('Location', $fail_CSRF);
            $email = $post['email'];
            if (in_array($post['role'], [2, 3, 4, 8]) && ($roles&(SITE_ADMIN | PROJECT_OFFICER | VOLUNTEER_PO | COMMUNITY_OFFICER | NGO_ADMIN) || ($roles&NGO_PROJECT_OFFICER && ($post['role'] != NGO_ADMIN))) && Lib\Validator::validateEmail($email)) {
                $userExist = $userDao->getUserByEmail($email);
                if ($userExist) {
                    if ($userDao->isUserVerified($userExist->getId())) {
                        if ($adminDao->get_roles($userExist->getId(), $org_id)&(NGO_ADMIN | NGO_PROJECT_OFFICER | NGO_LINGUIST)) UserRouteHandler::flashNow('error', 'A user with this email is already in this organization.');
                        else {
                            $adminDao->adjust_org_admin($userExist->getId(), $org_id, 0, $post['role']&~LINGUIST, 2);
                            $adminDao->adjust_org_admin_source_of_user($userExist->getId(), $org_id, 1, $admin_id);
                            UserRouteHandler::flashNow('success', 'A user with this email already exists and they have now been given the requested role.');
                        }
                    } else {
                        UserRouteHandler::flashNow('error', 'This user is not verified, please verify them first, if you trust them.');
                    }
                } else {
                    $adminDao->insert_special_registration($post['role'], $email, $org_id, $admin_id);
                    UserRouteHandler::flashNow('success', 'This user has been sent an email to invite them to register.');
                }
            } else UserRouteHandler::flashNow('error', 'That is not a valid email.');
        }

        $template_data = array_merge($template_data, [
            'sent' => $adminDao->get_special_registration_records($org_id),
            'orgName' => $org->name,
            'org_id' => $org_id,
            'roles' => $roles,
            'ngo_reg_link' => $userDao->get_ngo_reg_link("$org_id"),
            'sesskey' => $sesskey,
            ]);
        return UserRouteHandler::render('user/invite-admin.tpl', $response);
    }

    public function invite_site_admins(Request $request, Response $response)
    {
        global $app, $template_data;

        $adminDao = new DAO\AdminDao();
        $userDao = new DAO\UserDao();
        $admin_id = Common\Lib\UserSession::getCurrentUserID();

        $sesskey = Common\Lib\UserSession::getCSRFKey();

        if ($request->getMethod() === 'POST') {
            $post = $request->getParsedBody();
            if ($fail_CSRF = Common\Lib\UserSession::checkCSRFKey($post, 'invite_site_admins')) return $response->withStatus(302)->withHeader('Location', $fail_CSRF);
            $email = $post['email'];
            if (($post['role'] == PROJECT_OFFICER || $post['role'] == COMMUNITY_OFFICER) && Lib\Validator::validateEmail($email)) {
                $userExist = $userDao->getUserByEmail($email);
                if ($userExist) {
                    if ($userDao->isUserVerified($userExist->getId())) {
                        $adminDao->adjust_org_admin($userExist->getId(), 0, 0, $post['role']);
                        UserRouteHandler::flashNow('success', 'A user with this email already exists and they have now been given the requested role.');
                    } else {
                        UserRouteHandler::flashNow('error', 'This user is not verified, please verify them first, if you trust them.');
                    }
                } else {
                    $adminDao->insert_special_registration($post['role'], $email, 0, $admin_id);
                    UserRouteHandler::flashNow('success', 'This user has been sent an email to invite them to register.');
                }
            } else UserRouteHandler::flashNow('error', 'That is not a valid email.');
        }

        $template_data = array_merge($template_data, [
            'sent' => $adminDao->get_special_registration_records(0),
            'sesskey' => $sesskey,
            ]);
        return UserRouteHandler::render('user/invite-site-admin.tpl', $response);
    }

    public function logout(Request $request, Response $response)
    {
        global $app;

        Common\Lib\UserSession::destroySession();
        return $response->withStatus(302)->withHeader('Location', $app->getRouteCollector()->getRouteParser()->urlFor("home"));
    }

    public function login(Request $request, Response $response)
    {
        global $app, $template_data;

        $sesskey = Common\Lib\UserSession::getCSRFKey();

        $error = null;
        if ($request->getMethod() === 'POST') {
            $post = $request->getParsedBody();
            if ($fail_CSRF = Common\Lib\UserSession::checkCSRFKey($post, 'login')) return $response->withStatus(302)->withHeader('Location', $fail_CSRF);

            if (isset($post['login']) && !empty($post['email'] && !empty($post['password']))) {
                $user = 0;
                $email = $post['email'];

                $ch = curl_init(Common\Lib\Settings::get('tarjimly.url') . '/api/v3/auth/login');
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['email' => $email, 'password' => $post['password']]));
                curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json', 'Authorization: Bearer ' . Common\Lib\Settings::get('tarjimly.api_key')]);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                $result_json = curl_exec($ch);
                $errno = curl_errno($ch);
                $responseCode = curl_getinfo($ch, CURLINFO_HTTP_CODE); // 401 would be fail
                error_log("un/pw login errno: $errno, responseCode: $responseCode");
                if (!$errno && $responseCode == 200) $json = json_decode($result_json, true);
                if ($errno) UserRouteHandler::flashNow('error', 'Connection to Tarjimly failed, please try again.');
                elseif ($responseCode != 200) {
                    $error = sprintf(Lib\Localisation::getTranslation('login_1'), $app->getRouteCollector()->getRouteParser()->urlFor('login'), $app->getRouteCollector()->getRouteParser()->urlFor('register'), '(If you have an account on Tarjimly, please use that password.)');
                    UserRouteHandler::flashNow('error', $error);
                } elseif (empty($json['user']['emailVerified'])) {
                    UserRouteHandler::flashNow('error', 'TWB and Tarjimly recently merged. You already have an unverified account on Tarjimly. Please try to login <a href="https://app.tarjimly.org/login">here</a> and you will be guided to verify your email. Then come back to TWB to log in.');
                } else {
                    error_log('un/pw login got json');
                    $user = $this->create_user_or_login($json['user'], $email, 0); // un/pw Login
                }
                if ($user) {
                    error_log("Password, Login: {$post['email']}");
                    LibAPI\PDOWrapper::call('userLoginInsert', LibAPI\PDOWrapper::cleanse($user['id']) . ',' . LibAPI\PDOWrapper::cleanseWrapStr($email) . ',1');
                    return $this->set_session_redirect($response, 1, $user, !empty($json['user']['role']) && $json['user']['role'] == 'aidworker');
                }
                LibAPI\PDOWrapper::call('userLoginInsert', 'null,' . LibAPI\PDOWrapper::cleanseWrapStr($email) . ',0');
            }
        } else {
            $parms = $request->getQueryParams();
            if (isset($parms['code'])) { // Return from Google sign in on Tarjimly
                $ch = curl_init(Common\Lib\Settings::get('tarjimly.url') . '/api/v3/admins/auth/profile?code=' . urlencode($parms['code']));
                curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . Common\Lib\Settings::get('tarjimly.api_key')]);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                $result_json = curl_exec($ch);
                $errno = curl_errno($ch);
                $responseCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                error_log("Google login errno: $errno, responseCode: $responseCode");
                $json = 0;
                if ($responseCode == 200) $json = json_decode($result_json, true);
                if ($errno || $responseCode != 200 || empty($json)) {
                    UserRouteHandler::flash('error', '<p>An error occurred while trying to sign in with Google. <a href="' . $app->getRouteCollector()->getRouteParser()->urlFor('login') . '">Try logging in again</a> or <a href="' . $app->getRouteCollector()->getRouteParser()->urlFor('register') . '">register</a> for an account.</p>');
                    return $response->withStatus(302)->withHeader('Location', $app->getRouteCollector()->getRouteParser()->urlFor('home'));
                } else {
                    $json = json_decode($result_json, true);
                    $email = $json['email'];
                    $user = $this->create_user_or_login($json, $email, 1); // Google Login
                    error_log("Google Sign-In, Login: $email");
                    LibAPI\PDOWrapper::call('userLoginInsert', LibAPI\PDOWrapper::cleanse($user['id']) . ',' . LibAPI\PDOWrapper::cleanseWrapStr($email) . ',1');
                    return $this->set_session_redirect($response, 1, $user, !empty($json['role']) && $json['role'] == 'aidworker');
                }
            }

            $return_to_SAML_url = !empty($parms['ReturnTo']) ? $parms['ReturnTo'] : null;
            if (!empty($return_to_SAML_url)) {
                $_SESSION['return_to_SAML_url'] = $return_to_SAML_url;
            }
        }

        $template_data = array_merge($template_data, [
            'siteLocation' => Common\Lib\Settings::get('site.location'),
            'tarjimly' => Common\Lib\Settings::get('tarjimly.url'),
            'sesskey' => $sesskey,
        ]);
        return UserRouteHandler::render('user/login.tpl', $response);
    }

    public function create_user_or_login($json, $email, $google_login)
    {
        $userDao = new DAO\UserDao();
        $adminDao = new DAO\AdminDao();
        $orgDao = new DAO\OrganisationDao();
        $projectDao = new DAO\ProjectDao();

        $first_name = empty($json['firstName']) ? '' : $json['firstName'];
        $last_name  = empty($json['lastName']) ? '' : $json['lastName'];
        $uid = $json['uid'];

        $result = LibAPI\PDOWrapper::call('getUser', 'null,null,' . LibAPI\PDOWrapper::cleanseWrapStr($email) . ',null,null,null,null,null,null');
        if (empty($result)) {
            $nonce = Common\Lib\Authentication::generateNonce();
            $password = Common\Lib\Authentication::hashPassword(bin2hex(random_bytes(10)), $nonce);
            $result = LibAPI\PDOWrapper::call('userInsertAndUpdate', LibAPI\PDOWrapper::cleanseWrapStr($email) . ",$nonce," . LibAPI\PDOWrapper::cleanseNullOrWrapStr($password) . ',null,null,null,null,null');
            $user_id = $result[0]['id'];
            $result = LibAPI\PDOWrapper::call('getUser', "$user_id,null,null,null,null,null,null,null,null");
            $user = $result[0];
            LibAPI\PDOWrapper::call('create_empty_role', LibAPI\PDOWrapper::cleanse($user_id));
            LibAPI\PDOWrapper::call('userPersonalInfoInsertAndUpdate', 'null,' . LibAPI\PDOWrapper::cleanse($user_id) . ',' . LibAPI\PDOWrapper::cleanseNullOrWrapStr($first_name) . ',' . LibAPI\PDOWrapper::cleanseNullOrWrapStr($last_name) . ',null,null,1786,null,null,null,null,0');
            LibAPI\PDOWrapper::call('userTaskStreamNotificationInsertAndUpdate', LibAPI\PDOWrapper::cleanse($user_id) . ',2,1');

            $data = ['twbId' => "$user_id"];
            if (empty($json['role'])) {
                if ($google_login) {
                    [$t_role, $org_id, $o_role] = $this->get_requested_t_role($user_id, $email);
                    $data['role'] = $t_role;
                    if ($org_id) {
                        $result = LibAPI\PDOWrapper::call('get_t_org_id', LibAPI\PDOWrapper::cleanse($org_id));
                        if (!empty($result)) {
                            $data['organizationId'] = "{$result[0]['t_org_id']}";
                            if (!empty($o_role)) $data['orgRole'] = $o_role;
                        }
                    }
                }
            } else {
                $ch = curl_init(Common\Lib\Settings::get('tarjimly.url') . "/api/v3/admins/users/$uid");
                curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . Common\Lib\Settings::get('tarjimly.api_key')]);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                $result_json_full = curl_exec($ch);
                $errno = curl_errno($ch);
                $responseCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                error_log("Get full user errno: $errno, responseCode: $responseCode");
                $json_full = 0;
                if ($responseCode == 200) $json_full = json_decode($result_json_full, true);
                if ($errno || $responseCode != 200 || empty($json_full['organizations'])) {
                    if     ($json['role'] == 'translator') $adminDao->adjust_org_admin($user_id, 0, 0, LINGUIST);
                    elseif ($json['role'] == 'aidworker')  $adminDao->adjust_org_admin($user_id, 0, 0, AIDWORKER);
                } else {
                  foreach ($json_full['organizations'] as $organization) {
                    $t_org_id = $organization['id'];
                    error_log("t_org_id: $t_org_id");
                    $result = LibAPI\PDOWrapper::call('get_twb_org_id', LibAPI\PDOWrapper::cleanse($t_org_id));
                    if (!empty($result)) {
                        $org_id = $result[0]['org_id'];
                        $update_twb_roles = !$google_login;
                    } else {
                        $update_twb_roles = 1;

                        $org_name = "Tarjimly Org $t_org_id " . time();
                        $result = LibAPI\PDOWrapper::call('organisationInsertAndUpdate', 'NULL,NULL,' . LibAPI\PDOWrapper::cleanseWrapStr($org_name) .  ',NULL,NULL,NULL,NULL,NULL,NULL');
                        $org_id = $result[0]['id'];

                        $ch = curl_init(Common\Lib\Settings::get('memsource.api_url_v1') . 'clients');
                        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['name' => $org_name]));
                        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type:application/json', 'Authorization: Bearer ' . Common\Lib\Settings::get('memsource.memsource_api_token')));
                        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                        $result = curl_exec($ch);
                        $res = json_decode($result, true);
                        $projectDao->set_memsource_client($org_id, $res['id'], $res['uid']);

                        $ch = curl_init(Common\Lib\Settings::get('tarjimly.url') . "/api/v3/admins/organizations/$t_org_id");
                        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['twbOrgId' => "$org_id"]));
                        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PATCH');
                        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json', 'Authorization: Bearer ' . Common\Lib\Settings::get('tarjimly.api_key')]);
                        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                        $dummy = curl_exec($ch);
                        LibAPI\PDOWrapper::call('set_organisation_map', LibAPI\PDOWrapper::cleanse($org_id) . ',' . LibAPI\PDOWrapper::cleanse($t_org_id));
                    }
                    if ($org_id && $update_twb_roles) {
                        if ($json['role'] == 'translator') {
                            $adminDao->adjust_org_admin($user_id, 0, 0, LINGUIST);
                            $adminDao->adjust_org_admin($user_id, $org_id, 0, NGO_LINGUIST);
                        } elseif ($json['role'] == 'aidworker')  {
                            $adminDao->adjust_org_admin($user_id, $org_id, 0, NGO_PROJECT_OFFICER);
                        }
                    }
                  }
                }
            }
            $ch = curl_init(Common\Lib\Settings::get('tarjimly.url') . "/api/v3/admins/users/$uid");
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json', 'Authorization: Bearer ' . Common\Lib\Settings::get('tarjimly.api_key')]);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            $dummy = curl_exec($ch);
            $userDao->update_terms_accepted($user_id, 1); // Will be redirected to googleregister
        } else {
            $user = $result[0];
            $user_id = $user['id'];
            LibAPI\PDOWrapper::call('finishRegistration', "$user_id");
            $userinfo = $userDao->getUserPersonalInformation($user_id);
            if ($userinfo->firstName != $first_name || $userinfo->lastName != $last_name) {
                if (!empty($first_name)) $userinfo->setFirstName($first_name);
                if (!empty($last_name))  $userinfo->setLastName($last_name);
                $userDao->saveUserPersonalInformation($userinfo);
            }
        }
        return $user;
    }

    public function googleregister(Request $request, Response $response, $args)
    {
        global $app, $template_data;
        $user_id = (int)$args['user_id'];

        $userDao = new DAO\UserDao();
        $adminDao = new DAO\AdminDao();

        if ($user_id != Common\Lib\UserSession::getCurrentUserID()) {
            UserRouteHandler::flash('error', Lib\Localisation::getTranslation('common_login_required_to_access_page'));
            return $response->withStatus(302)->withHeader('Location', $app->getRouteCollector()->getRouteParser()->urlFor('login'));
        }

        $user_info = $userDao->getUser($user_id);
        $user_personal_info = $userDao->getUserPersonalInformation($user_id);
        $firstName = $user_personal_info->firstName;
        $lastName = $user_personal_info->lastName;

        $sesskey = Common\Lib\UserSession::getCSRFKey();

        if ($request->getMethod() === 'POST') {
            $post = $request->getParsedBody();
            if ($fail_CSRF = Common\Lib\UserSession::checkCSRFKey($post, 'googleregister')) return $response->withStatus(302)->withHeader('Location', $fail_CSRF);

            $user_personal_info->setFirstName($post['first_name']);
            $user_personal_info->setLastName($post['last_name']);
            $userDao->saveUserPersonalInformation($user_personal_info);
            array_key_exists('newsletter_consent', $post) ? $userDao->insert_communications_consent($user_id, 1) : $userDao->insert_communications_consent($user_id, 0);
            if ($userDao->terms_accepted($user_id) < 2) $userDao->update_terms_accepted($user_id, 2);

            if ($adminDao->isSiteAdmin_any_or_org_admin_any_for_any_org($user_id)) {
                $userDao->update_terms_accepted($user_id, 3);
                $orgs = $adminDao->get_orgs_if_ngo($user_id);
                if (!empty($orgs)) {
                    $result = LibAPI\PDOWrapper::call('get_ngo_on_tarjimly', "$user_id");
                    if (!empty($result)) return $response->withStatus(302)->withHeader('Location', Common\Lib\Settings::get('tarjimly.web') . '/login?twb=1');
                    return $response->withStatus(302)->withHeader('Location', $app->getRouteCollector()->getRouteParser()->urlFor('home_ngo', ['org_id' => $orgs[0]['organisation_id']]));
                }
                return $response->withStatus(302)->withHeader('Location', $app->getRouteCollector()->getRouteParser()->urlFor('home'));
            }
            return $response->withStatus(302)->withHeader('Location', $app->getRouteCollector()->getRouteParser()->urlFor('user-private-profile', array('user_id' => $user_id)));
        } else {
            $extra_scripts  = '<script src="https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/2.3.2/js/bootstrap.min.js" type="text/javascript"></script> ';
            $extra_scripts .= '<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-validate/1.19.2/jquery.validate.min.js" type="text/javascript"></script> ';
            $extra_scripts .= '<script type="text/javascript">
            $().ready(function() {
            $("#gregisterform").validate({
                rules: {
                    first_name: "required",
                    last_name: "required",
                    age_consent: "required",
                    conduct_consent: "required"
                },
                messages: {
                    first_name: "Please enter your First name",
                    last_name: "Please enter your Last name",
                    age_consent: "Please ensure you are above 18 years of age",
                    conduct_consent: "You need to agree to this to proceed",
                }
            });
            $("#tool").tooltip();
            $(".profile").hide();
            $(".logout").hide();
        });
            </script>';
            $template_data = array_merge($template_data, array("extra_scripts" => $extra_scripts));
            $template_data = array_merge($template_data, array('firstname' => $firstName, 'lastname' => $lastName, 'user_id' => $user_id, 'sesskey' => $sesskey));
            return UserRouteHandler::render('user/googleregister.tpl', $response);
        }
    }

    public function set_paid_eligible_pair(Request $request, Response $response, $args)
    {
        $taskDao = new DAO\TaskDao();

        $result = 1;
        if (Common\Lib\UserSession::checkCSRFKey($request->getParsedBody(), 'set_paid_eligible_pair')) $result = 0;
        if ($result) {
            if ($args['eligible'] > 0) $taskDao->create_user_paid_eligible_pair((int)$args['user_id'], (int)$args['sl'], (int)$args['sc'], (int)$args['tl'], (int)$args['tc'], (int)$args['eligible']);
            else                       $taskDao->remove_user_paid_eligible_pair((int)$args['user_id'], (int)$args['sl'], (int)$args['sc'], (int)$args['tl'], (int)$args['tc']);
        }
        $results = json_encode(['result'=> $result]);
        $response->getBody()->write($results);
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function set_user_type(Request $request, Response $response, $args)
    {
        $taskDao = new DAO\TaskDao();

        $result = 1;
        if (Common\Lib\UserSession::checkCSRFKey($request->getParsedBody(), 'set_user_type')) $result = 0;
        if ($result) {
            if ($args['type']) $taskDao->set_user_type((int)$args['user_id'], (int)$args['type']);
            else               $taskDao->remove_user_type((int)$args['user_id']);
        }
        $results = json_encode(['result'=> $result]);
        $response->getBody()->write($results);
        return $response->withHeader('Content-Type', 'application/json');
    }

    public static function userPrivateProfile(Request $request, Response $response, $args)
    {
        global $app, $template_data;
        $user_id = (int)$args['user_id'];

        $userDao = new DAO\UserDao();
        $adminDao = new DAO\AdminDao();
        $langDao = new DAO\LanguageDao();
        $countryDao = new DAO\CountryDao();
        $projectDao = new DAO\projectDao();
        $taskDao = new DAO\TaskDao();

        $loggedInUserId = Common\Lib\UserSession::getCurrentUserID();
        $roles = $adminDao->get_roles($loggedInUserId);
        if (!($user_id == $loggedInUserId || ($roles & (SITE_ADMIN | PROJECT_OFFICER | COMMUNITY_OFFICER)))) {
            UserRouteHandler::flash('error', 'You do not have rights to edit this user');
            return $response->withStatus(302)->withHeader('Location', $app->getRouteCollector()->getRouteParser()->urlFor('home'));
        }

        if (!empty($_SESSION['track_code'])) {
            $userDao->insert_tracked_registration($user_id, $_SESSION['track_code']);
            unset($_SESSION['track_code']);
        }

        if (empty($_SESSION['SESSION_CSRF_KEY'])) {
            $_SESSION['SESSION_CSRF_KEY'] = UserRouteHandler::random_string(10);
        }
        $sesskey = $_SESSION['SESSION_CSRF_KEY']; // This is a check against CSRF (Posts should come back with same sesskey)

        $user = $userDao->getUser($user_id);
        Common\Lib\CacheHelper::unCache(Common\Lib\CacheHelper::GET_USER . $user_id);

        if (!is_object($user)) {
            UserRouteHandler::flash("error", Lib\Localisation::getTranslation('common_login_required_to_access_page'));
            return $response->withStatus(302)->withHeader('Location', $app->getRouteCollector()->getRouteParser()->urlFor("login"));
        }

        $userPersonalInfo = null;
        try {
            $userPersonalInfo = $userDao->getUserPersonalInformation($user_id);
        } catch (Common\Exceptions\SolasMatchException $e) {
        }

        $user_task_limitation_current_user = $taskDao->get_user_task_limitation($loggedInUserId);

        $languages = $langDao->getLanguages();
        $languages_array = [];
        foreach ($languages as $language) {
            $languages_array[$language->getCode()] = $language->getName();
        }
        $countries = $countryDao->getCountries();
        $language_selection = $projectDao->generate_language_selection();

        $nativeLocale = $user->getNativeLocale();
        if ($nativeLocale) {
            $nativeLanguageSelectCode = $nativeLocale->getLanguageCode();
            $nativeLanguageSelectName = $nativeLocale->getLanguageName();
            $nativeCountrySelectCode = $nativeLocale->getCountryCode();
        } else {
            $nativeLanguageSelectCode = '999999999';
            $nativeLanguageSelectName = '999999999';
            $nativeCountrySelectCode = '999999999';
        }

        $userQualifiedPairs = $userDao->getUserQualifiedPairs($user_id);
        $url_list           = $userDao->getURLList($user_id);
        $capability_list    = $userDao->getCapabilityList($user_id);
        $expertise_list     = $userDao->getExpertiseList($user_id);
        $howheard_list      = $userDao->getHowheardList($user_id);
        $certification_list = $userDao->getCertificationList($user_id);

        if ($post = $request->getParsedBody()) {
            if (empty($post['sesskey']) || $post['sesskey'] !== $sesskey || empty($post['displayName'])) {
                UserRouteHandler::flashNow('error', Lib\Localisation::getTranslation('user_private_profile_2'));
            } else {
                $user->setDisplayName($post['displayName']);
                $user->setBiography($post['biography']);

                if (!empty($post['nativeLanguageSelect'])) {
                    if (empty($post['nativeCountrySelect'])) $post['nativeCountrySelect'] = '--';
                    $locale = new Common\Protobufs\Models\Locale();
                    $locale->setLanguageCode($post['nativeLanguageSelect']);
                    $locale->setCountryCode($post['nativeCountrySelect']);
                    foreach ($languages as $language) {
                        if ($language->getCode() == $post['nativeLanguageSelect']) {
                            $locale->setLanguageName($language->getName());
                        }
                    }
                    foreach ($countries as $country) {
                        if ($country->getCode() == $post['nativeCountrySelect']) {
                            $locale->setCountryName($country->getName());
                        }
                    }
                    $user->setNativeLocale($locale);
                }

                $userPersonalInfo->setFirstName($post['firstName']);
                $userPersonalInfo->setLastName($post['lastName']);
                $userPersonalInfo->setCity($post['city']);
                $userPersonalInfo->setCountry($post['country']);

                if (!empty($post['receiveCredit'])) {
                    $userPersonalInfo->setReceiveCredit(true);
                } else {
                    $userPersonalInfo->setReceiveCredit(false);
                }

                try {
                    $count_pairs = count($userQualifiedPairs);
                    for ($i = 0; $i < 121; $i++) {
                      if (!empty($post["language_code_source_$i"]) && !empty($post["language_code_target_$i"])) {
                        list($language_code_source, $country_code_source) = $projectDao->convert_selection_to_language_country($post["language_code_source_$i"]);
                        list($language_code_target, $country_code_target) = $projectDao->convert_selection_to_language_country($post["language_code_target_$i"]);
                        if (empty($post["qualification_level_$i"])) $post["qualification_level_$i"] = 1;

                        $language_code_source = strtolower($language_code_source); // Just in case browser is manipulated...
                        $language_code_target = strtolower($language_code_target);
                        $country_code_source  = strtoupper($country_code_source);
                        $country_code_target  = strtoupper($country_code_target);
                        if ($country_code_source == '') $country_code_source = '--'; // Any Language
                        if ($country_code_target == '') $country_code_target = '--';

                        $found = false;
                        foreach ($userQualifiedPairs as $userQualifiedPair) {
                            if (($language_code_source == $userQualifiedPair['language_code_source']) &&
                                ($country_code_source  == $userQualifiedPair['country_code_source'])  &&
                                ($language_code_target == $userQualifiedPair['language_code_target']) &&
                                ($country_code_target  == $userQualifiedPair['country_code_target'])
                            ) {
                                $found = true;

                                if (($roles & (SITE_ADMIN | PROJECT_OFFICER | COMMUNITY_OFFICER)) && ($post["qualification_level_$i"] != $userQualifiedPair['qualification_level'])) {
                                    $userDao->updateUserQualifiedPair(
                                        $user_id,
                                        $language_code_source,
                                        $country_code_source,
                                        $language_code_target,
                                        $country_code_target,
                                        $post["qualification_level_$i"]
                                    );
                                }
                            }
                        }
                        if (!$found) {
                            if (!($roles & (SITE_ADMIN | PROJECT_OFFICER | COMMUNITY_OFFICER))) $post["qualification_level_$i"] = 1;

                            if (!($roles & (SITE_ADMIN | PROJECT_OFFICER | COMMUNITY_OFFICER)) && empty($userQualifiedPairs)) { // First time through here for ordinary registrant
                                if ($userDao->get_tracked_registration_for_verified($user_id)) {
                                    if (!empty($post['nativeLanguageSelect']) && ($language_code_target === $post['nativeLanguageSelect'])) { // Only make verified if target matches native language 
                                        $post["qualification_level_$i"] = 2; // Verified Translator
                                    }
                                }
                            }
                            $count_pairs++;
                            $userDao->createUserQualifiedPair(
                                $user_id,
                                $language_code_source,
                                $country_code_source,
                                $language_code_target,
                                $country_code_target,
                                $post["qualification_level_$i"]
                            );
                        }
                      }
                    }

                    foreach ($userQualifiedPairs as $userQualifiedPair) {
                        $found = false;
                        for ($i = 0; $i < 121; $i++) {
                          if (!empty($post["language_code_source_$i"]) && !empty($post["language_code_target_$i"])) {
                            list($language_code_source, $country_code_source) = $projectDao->convert_selection_to_language_country($post["language_code_source_$i"]);
                            list($language_code_target, $country_code_target) = $projectDao->convert_selection_to_language_country($post["language_code_target_$i"]);

                            if (($language_code_source == $userQualifiedPair['language_code_source']) &&
                                ($country_code_source  == $userQualifiedPair['country_code_source'])  &&
                                ($language_code_target == $userQualifiedPair['language_code_target']) &&
                                ($country_code_target  == $userQualifiedPair['country_code_target'])
                            ) {
                                $found = true;
                            }
                          }
                        }
                        if (!$found && !$user_task_limitation_current_user['limit_profile_changes']) {
                            $count_pairs--;
                            $userDao->removeUserQualifiedPair(
                                $user_id,
                                $userQualifiedPair['language_code_source'],
                                $userQualifiedPair['country_code_source'],
                                $userQualifiedPair['language_code_target'],
                                $userQualifiedPair['country_code_target']
                            );
                        }
                    }

                    foreach ($url_list as $name => $url) {
                        if ($post[$name] != $url['state']) $userDao->insertUserURL($user_id, $name, $post[$name]);
                    }

                    $userDao->updateUser($user);
                    $userDao->saveUserPersonalInformation($userPersonalInfo);

                    if (isset($post['interval'])) {
                        if ($post['interval'] == 0 || $post['interval'] == 10) {
                            $userDao->removeTaskStreamNotification($user_id);
                            if ($post['interval'] == 10 && ($roles & (SITE_ADMIN | PROJECT_OFFICER | COMMUNITY_OFFICER))) $userDao->set_special_translator($user_id, 1);
                        } else {
                            $notifData = new Common\Protobufs\Models\UserTaskStreamNotification();
                            $notifData->setUserId($user_id);
                            $notifData->setInterval($post['interval']);
                            $notifData->setStrict(true);
                            $userDao->requestTaskStreamNotification($notifData);
                            if ($roles & (SITE_ADMIN | PROJECT_OFFICER | COMMUNITY_OFFICER)) $userDao->set_special_translator($user_id, 0);
                        }
                    }

                    foreach ($capability_list as $name => $capability) {
                        if ($capability['state'] && empty($post[$name])) {
                            $userDao->remove_user_service($user_id, $capability['id']);
                        } elseif (!$capability['state'] && !empty($post[$name])) {
                            $userDao->add_user_service($user_id, $capability['id']);
                        }
                    }

                    foreach ($expertise_list as $name => $expertise) {
                        if ($expertise['state'] && empty($post[$name])) {
                            $userDao->removeUserExpertise($user_id, $name);
                        } elseif (!$expertise['state'] && !empty($post[$name])) {
                            $userDao->addUserExpertise($user_id, $name);
                        }
                    }

                    if (!empty($post['howheard'])) $userDao->insertUserHowheard($user_id, $post['howheard']);
                    else                           $userDao->insertUserHowheard($user_id, 'Other');

                    if (!empty($post['communications_consent'])) $userDao->insert_communications_consent($user_id, 1);
                    else                                         $userDao->insert_communications_consent($user_id, 0);

                    if ($count_pairs == 0) {
                        error_log("Redirecting to edit profile because $user_id has no count_pairs");
                        UserRouteHandler::flash('error', 'You must enter at least one language "I can translate from"/"To", but first click "next" to get to second tab');
                        return $response->withStatus(302)->withHeader('Location', $app->getRouteCollector()->getRouteParser()->urlFor('user-private-profile', ['user_id' => $user_id]));
                    }
                    $notify = $userDao->terms_accepted($user_id) < 3;
                    $userDao->update_terms_accepted($user_id, 3);
                    if ($notify) $userDao->NotifyRegistered($user_id);

                    $userDao->update_post_login_message($user_id);

                    if (!$userDao->seen_tutorial($user_id)) return $response->withStatus(302)->withHeader('Location', Common\Lib\Settings::get('site.location') . 'virtual-tour.html');
                    return $response->withStatus(302)->withHeader('Location', $app->getRouteCollector()->getRouteParser()->urlFor('user-public-profile', array('user_id' => $user_id)));
                } catch (\Exception $e) {
                    UserRouteHandler::flashNow('error', 'Failed to Update');
                }
            }
        }

        $notifData = $userDao->getUserTaskStreamNotification($user_id);
        if ($notifData) {
            $template_data = array_merge($template_data, array(
                'intervalId' => $notifData->getInterval(),
            ));
        }

        foreach ($userQualifiedPairs as $index => $userQualifiedPair) {
            $userQualifiedPairs[$index]['language_code_source'] = $userQualifiedPair['language_code_source'] . '-' . $userQualifiedPair['country_code_source'];
            $userQualifiedPairs[$index]['language_code_target'] = $userQualifiedPair['language_code_target'] . '-' . $userQualifiedPair['country_code_target'];
            if (empty($language_selection[$userQualifiedPairs[$index]['language_code_source']])) $language_selection[$userQualifiedPairs[$index]['language_code_source']] = $languages_array[$userQualifiedPair['language_code_source']] . ($userQualifiedPair['country_code_source'] === '--' ? '' : ('-' . $userQualifiedPair['country_code_source']));
            if (empty($language_selection[$userQualifiedPairs[$index]['language_code_target']])) $language_selection[$userQualifiedPairs[$index]['language_code_target']] = $languages_array[$userQualifiedPair['language_code_target']] . ($userQualifiedPair['country_code_target'] === '--' ? '' : ('-' . $userQualifiedPair['country_code_target']));
        }
        if (empty($userQualifiedPairs)) {
            $userQualifiedPairs[] = array('language_code_source' => '', 'language_code_target' => '', 'qualification_level' => 1);
        }

        $source_lang = '';
        $target_lang = '';
        foreach ($language_selection as $key => $language) {
            $source_lang .= "<option value=$key>$language</option>";
            $target_lang .= "<option value=$key>$language</option>";
        }
        $qualification_levels = [
            1 => 'TWB Translator',
            2 => 'TWB Verified Translator',
            3 => 'TWB Senior Translator'
        ];
        $qualification_level = '';
        foreach ($qualification_levels as $key => $qualification) {
            $qualification_level .= "<option value=$key>$qualification</option>";
        }

        $extra_scripts  = '<link href="' . $app->getRouteCollector()->getRouteParser()->urlFor('home') . 'resources/css/home_styles3.css" rel="stylesheet" />';
        $extra_scripts .= '<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-validate/1.19.2/jquery.validate.min.js" type="text/javascript"></script> ';
        $extra_scripts .= '<script src="' . $app->getRouteCollector()->getRouteParser()->urlFor('home') . 'ui/js/additional-methods.min.js"></script>';
        $extra_scripts .= "<script type=\"text/javascript\" src=\"{$app->getRouteCollector()->getRouteParser()->urlFor("home")}ui/js/Parameters.js\"></script>";
        $extra_scripts .= '<link href="'  . $app->getRouteCollector()->getRouteParser()->urlFor('home') . 'resources/css/select2.min.css" rel="stylesheet" />';
        $extra_scripts .= '<script src="' . $app->getRouteCollector()->getRouteParser()->urlFor('home') . 'ui/js/select2.min.js"></script>';
        $extra_scripts .= "<script type=\"text/javascript\" src=\"{$app->getRouteCollector()->getRouteParser()->urlFor("home")}ui/js/UserPrivateProfile6.js\"></script>";
        $extra_scripts .= '<script type="text/javascript">
        function showTab(tabId) {
            bootstrap.Tab.getOrCreateInstance(document.getElementById(tabId)).show();
        }

        $(document).ready(function() {
            //Admin
            var admin = "' . (($roles & (SITE_ADMIN | PROJECT_OFFICER | COMMUNITY_OFFICER)) ? 1 : 0) . '";
            $.validator.addMethod( "notEqualTo", function( value, element, param ) {
                return this.optional( element ) || !$.validator.methods.equalTo.call( this, value, element, param );
            }, "Please enter a different value, values must not be the same." );

            var validator = $("#userprofile").validate({
                // Do not skip Select2-backed / inactive-tab fields, otherwise
                // required rules (e.g. nativeLanguageSelect, which lives on a
                // non-active tab at submit time) are silently ignored.
                ignore: ":hidden:not(select)",
                rules: {
                    firstName: "required",
                    lastName: "required",
                    nativeLanguageSelect: "required",
                    displayName: {
                        required: true,
                        minlength: 2
                    },
                    nativeCountrySelect: "required",
                },
                // When validation fails on submit, reveal the tab holding the
                // first invalid field so the user can see and fix it.
                invalidHandler: function(event, validator) {
                    if (validator.errorList.length) {
                        var tabPane = $(validator.errorList[0].element).closest(".tab-pane");
                        if (tabPane.length && !tabPane.hasClass("active")) {
                            showTab(tabPane.attr("aria-labelledby"));
                        }
                    }
                },
                success: function(label,element) {
                    label.parent().removeClass("error");
                    label.remove();
                },
                messages: {
                    firstName: "Please enter your First name",
                    lastName: "Please enter your Last name",
                    nativeLanguageSelect: "Please select your Native language",
                    nativeCountrySelect:"Please select your variant",
                    displayName: {
                        required: "Please enter a username",
                        minlength: "Your username must consist of at least 2 characters"
                    },
                }
            });

            // Update tab counter via BS5 shown.bs.tab events
            document.getElementById("home-tab").addEventListener("shown.bs.tab", function() {
                $(".tabcounter").text("1/3");
            });
            document.getElementById("profile-tab").addEventListener("shown.bs.tab", function() {
                $(".tabcounter").text("2/3");
            });
            document.getElementById("verifications-tab").addEventListener("shown.bs.tab", function() {
                $(".tabcounter").text("3/3");
            });
            $(".tabcounter").text("1/3");

            $(".nexttab").click(function() {
                var valid = true;
                $("#home input").each(function() {
                    if (!validator.element(this) && valid) valid = false;
                });
                $("#home select").each(function() {
                    if (!validator.element(this) && valid) valid = false;
                });
                if (valid) {
                    localStorage.setItem("selected_native_lang", $("#nativeLanguageSelect").val());
                    showTab("profile-tab");
                }
            });

            $(".nexttab1").click(function() {
                var valid = true;
                if ($(".capabilities:checked").length === 0) {
                    $("#ch1").text("Please check at least one");
                    valid = false;
                }
                if ($(".expertise:checked").length === 0) {
                    $("#ch").text("Please check at least one");
                    valid = false;
                }
                if (valid) {
                    if (localStorage.getItem("selected_native_lang") != null) {
                        $("#deleteBtn").show();
                    } else {
                        $("#deleteBtn").hide();
                    }
                    showTab("verifications-tab");
                }
            });

            $(".country").select2({
                placeholder: "Select a country"
            });
            $(".nativeLanguageSelect").select2({
                ajax: {
                    url: function (params) {
                        return getSetting("siteLocation") + "native_languages/" + params.term + "/search/";
                    },
                    dataType: "json",
                },
                placeholder: "Select a native language",
                minimumInputLength: 2,
                width: "100%",
            });
            $(".variant").select2({
                placeholder: "Select a variant",
                width: "100%",
            });

            if (!' . $user_task_limitation_current_user['limit_profile_changes'] . ') {
            var userQualifiedPairsCount = parseInt(getSetting("userQualifiedPairsCount"));
            for (var select_count = 0; select_count < userQualifiedPairsCount; select_count++) {
                Count();

                if($("#btnclick").text() >= parseInt(getSetting("userQualifiedPairsLimit"))) {
                  $("#add").hide();
                } else {
                  $("#add").show();
                }

                var fieldWrapper = $("<div class=\"row g-2 align-items-center mb-2\" id=\"field" + select_count + "\"/>");
                fieldWrapper.data("idx", select_count);
                var fName = $("<div class=\"col-md-5\"><select name=\"language_code_source_" + select_count + "\" id=\"language_code_source_" + select_count + "\" class=\"form-select fieldtype_from\"><option value>--' . Lib\Localisation::getTranslation('ff_I_can_trans') . '--</option>' . $source_lang . '</select></div>");
                var fType = $("<div class=\"col-md-4\"><select name=\"language_code_target_" + select_count + "\" id=\"language_code_target_" + select_count + "\" class=\"form-select fieldtype_to\"><option value>--' . Lib\Localisation::getTranslation('ff_to_lang') . '--</option>' . $target_lang . '</select></div>");
                var fTypee = $("<div class=\"col-md-2\"><select name=\"qualification_level_" + select_count + "\" id=\"qualification_level_" + select_count + "\" class=\"form-select fieldtype_level\"><option value>--Select--</option>' . $qualification_level . '</select></div>");

                fieldWrapper.append(fName);
                fieldWrapper.append(fType);

                if (admin == "1") {
                    fieldWrapper.append(fTypee);
                }

                if (select_count == 0) {
                    var addButton = $("<div class=\"col-md-1\"><input type=\"button\" class=\"add btn btn-sm btn-outline-primary\" id=\"add\" value=\"+\" title=\"Add another translation pair.\" /></div>");
                    fieldWrapper.append(addButton);
                } else {
                    var removeButton = $("<div class=\"col-md-1\"><input type=\"button\" class=\"remove btn btn-sm btn-outline-danger\" value=\"-\" /></div>");
                    removeButton.click(function() {
                        Count1();
                        if ($("#btnclick").text() <= parseInt(getSetting("userQualifiedPairsLimit"))) {
                            $("#add").show();
                        } else {
                            $("#add").hide();
                        }
                        $(this).parent().remove();
                    });
                    fieldWrapper.append(removeButton);
                }
                $("#buildyourform").append(fieldWrapper);
                $(".fieldtype_from").select2({
                    placeholder: "--' . Lib\Localisation::getTranslation('ff_I_can_trans') . '--",
                    width: "100%",
                });
                $(".fieldtype_to").select2({
                    placeholder: "--' . Lib\Localisation::getTranslation('ff_to_lang') . '--",
                    width: "100%",
                });
                $(".fieldtype_level").select2({
                    placeholder: "--Select--",
                    width: "100%",
                });
                if (getSetting("userQualifiedPairLanguageCodeSource_" + select_count) != "") {
                    $("#language_code_source_" + select_count).val(getSetting("userQualifiedPairLanguageCodeSource_" + select_count)).trigger("change");
                    $("#language_code_target_" + select_count).val(getSetting("userQualifiedPairLanguageCodeTarget_" + select_count)).trigger("change");
                    $("#qualification_level_"  + select_count).val(getSetting("userQualifiedPairQualificationLevel_" + select_count)).trigger("change");
                }
            }
            $("#language_code_source_0").rules("add", { required: true, notEqualTo:"#language_code_target_0"});
            $("#language_code_target_0").rules("add", { required: true, notEqualTo:"#language_code_source_0" });
            }
        });

        var count = 0;
        function Count() {
            count++;
            $("#btnclick").text(count);
            return false;
        }

        function Count1() {
            count--;
            $("#btnclick").text(count);
            return false;
        }

        // Build language input fields
        if (!' . $user_task_limitation_current_user['limit_profile_changes'] . ') $(document).on("click", "#add", function(e) {
            var select_count = $("#btnclick").text();
            Count();

            if ($("#btnclick").text() == parseInt(getSetting("userQualifiedPairsLimit"))) {
              $("#add").hide();
            } else {
              $("#add").show();
            }
            e.preventDefault();
            var lastField = $("#buildyourform div:last");

            var intId = (lastField && lastField.length && lastField.data("idx") + 1) || 1;

            var fieldWrapper = $("<div class=\"row g-2 align-items-center mb-2\" id=\"field" + intId + "\"/>");
            fieldWrapper.data("idx", intId);

            var fName = $("<div class=\"col-md-5\"><select name=\"language_code_source_" + select_count + "\" id=\"language_code_source_" + select_count + "\" class=\"form-select fieldtype_from\" required=\"required\"><option value>--' . Lib\Localisation::getTranslation('ff_I_can_trans') . '--</option>' . $source_lang . '</select></div>");
            var fType = $("<div class=\"col-md-4\"><select name=\"language_code_target_" + select_count + "\" id=\"language_code_target_" + select_count + "\" class=\"form-select fieldtype_to\" required=\"required\"><option value>--' . Lib\Localisation::getTranslation('ff_to_lang') . '--</option>' . $target_lang . '</select></div>");
            var fTypee = $("<div class=\"col-md-2\"><select name=\"qualification_level_" + select_count + "\" id=\"qualification_level_" + select_count + "\" class=\"form-select fieldtype_level\"><option value>--Select--</option>' . $qualification_level . '</select></div>");
            var removeButton = $("<div class=\"col-md-1\"><input type=\"button\" class=\"remove btn btn-sm btn-outline-danger\" value=\"-\" /></div>");

            removeButton.click(function() {
                Count1();
                if ($("#btnclick").text() <= parseInt(getSetting("userQualifiedPairsLimit"))) {
                    $("#add").show();
                } else {
                    $("#add").hide();
                }
                // console.log($(this));
                $(this).parent().remove();
            });

            fieldWrapper.append(fName);
            fieldWrapper.append(fType);
            var admin = "' . (($roles & (SITE_ADMIN | PROJECT_OFFICER | COMMUNITY_OFFICER)) ? 1 : 0) . '";

            if (admin == "1") {
                fieldWrapper.append(fTypee);
            }
            fieldWrapper.append(removeButton);
         
            $("#language_code_source_"+ select_count).rules("add", { required: true, notEqualTo: "#language_code_target_"+ select_count });
            $("#language_code_target_"+ select_count).rules("add", { required: true, notEqualTo: "#language_code_source_"+ select_count  });

            $("#buildyourform").append(fieldWrapper);
            $(".fieldtype_from").select2({
                placeholder: "--' . Lib\Localisation::getTranslation('ff_I_can_trans') . '--",
                width: "100%",
            });
            $(".fieldtype_to").select2({
                placeholder: "--' . Lib\Localisation::getTranslation('ff_to_lang') . '--",
                width: "100%",
            });
            $(".fieldtype_level").select2({
                placeholder: "--Select--",
                width: "100%"
            });
        });

        $(document).ready(function() {
        $(".capabilities").change(function() {
            if($(this).is(":checked")) {
                $("#ch1").hide();
            }
            else {
                $("#ch1").show(); 
            }
        });

        $(".capabilities").on("change", function() {
            var capabilities_no = $("input.capabilities:checked").length;
            if(capabilities_no == 0){
                $("#ch1").show();
            }else{
                $("#ch1").hide();
            }
        });

        $(".expertise").on("change", function() {
            var expertise_no = $("input.expertise:checked").length;
            if(expertise_no == 0){
                $("#ch").show();
            }else{
                $("#ch").hide();
            }
        });

        $("#nativeLanguageSelect").change(function(){
            $(this).valid();
        });
        $("#nativeCountrySelect").change(function(){
            $(this).valid();
        });
        $("#nativeCountrySelect").change(function(){
            $(this).valid();
        });

        if (!' . $user_task_limitation_current_user['limit_profile_changes'] . ') {
        $("#language_code_source_0").change(function(){
            $(this).valid();
        });
        $(document).on("change", "#language_code_source_1", function(){
            $("#language_code_source_1").rules("add", { notEqualTo: "#language_code_target_1" });
            $(this).valid();
            
        });
        $(document).on("change", "#language_code_source_2", function(){
            $("#language_code_source_2").rules("add", { notEqualTo: "#language_code_target_2" });
            $(this).valid();
        });
        $(document).on("change", "#language_code_source_3", function(){
            $("#language_code_source_3").rules("add", { notEqualTo: "#language_code_target_3" });
            $(this).valid();
        });
        $(document).on("change", "#language_code_source_4", function(){
            $("#language_code_source_4").rules("add", { notEqualTo: "#language_code_target_4" });
            $(this).valid();
        });
        $(document).on("change", "#language_code_source_5", function(){
            $("#language_code_source_5").rules("add", { notEqualTo: "#language_code_target_5" });
            $(this).valid();
        });

        $("#language_code_target_0").change(function(){
            $(this).valid();
        });
        $(document).on("change", "#language_code_target_1", function(){
            $("#language_code_target_1").rules("add", { notEqualTo: "#language_code_source_1" });
            $(this).valid();
            
        });
        $(document).on("change", "#language_code_target_2", function(){
            $("#language_code_target_2").rules("add", { notEqualTo: "#language_code_source_2" });
            $(this).valid();
        });
        $(document).on("change", "#language_code_target_3", function(){
            $("#language_code_target_3").rules("add", { notEqualTo: "#language_code_source_3" });
            $(this).valid();
        });
        $(document).on("change", "#language_code_target_4", function(){
            $("#language_code_target_4").rules("add", { notEqualTo: "#language_code_source_4" });
            $(this).valid();
        });
        $(document).on("change", "#language_code_target_5", function(){
            $("#language_code_target_5").rules("add", { notEqualTo: "#language_code_source_5" });
            $(this).valid();
        });
        }
    });        
        </script>';

        $template_data = array_merge($template_data, array(
            'siteLocation'     => Common\Lib\Settings::get('site.location'),
            'siteAPI'          => Common\Lib\Settings::get('site.api'),
            'roles'            => $roles,
            'user'             => $user,
            'user_id'          => $user_id,
            'userPersonalInfo' => $userPersonalInfo,
            'countries' => $countries,
            'language_selection' => $language_selection,
            'nativeLanguageSelectCode' => $nativeLanguageSelectCode,
            'nativeLanguageSelectName' => $nativeLanguageSelectName,
            'nativeCountrySelectCode'  => $nativeCountrySelectCode,
            'userQualifiedPairs'       => $userQualifiedPairs,
            'userQualifiedPairsLimit'  => ($roles & (SITE_ADMIN | PROJECT_OFFICER | COMMUNITY_OFFICER)) ? 120 : max(6, count($userQualifiedPairs)),
            'userQualifiedPairsCount'  => count($userQualifiedPairs),
            'url_list'          => $url_list,
            'capability_list'   => $capability_list,
            'capabilityCount'   => count($capability_list),
            'expertise_list'    => $expertise_list,
            'expertiseCount'    => count($expertise_list),
            'howheard_list'     => $howheard_list,
            'certification_list' => $certification_list,
            'in_kind'           => $userDao->get_special_translator($user_id),
            'communications_consent' => $userDao->get_communications_consent($user_id),
            'user_task_limitation_current_user' => $user_task_limitation_current_user,
            'extra_scripts' => $extra_scripts,
            'sesskey'       => $sesskey,
        ));

        return UserRouteHandler::render('user/user-private-profile.tpl', $response);
    }

    public static function user_rate_pairs(Request $request, Response $response, $args)
    {
        global $app, $template_data;
        $user_id = (int)$args['user_id'];

        $userDao = new DAO\UserDao();

        $sesskey = Common\Lib\UserSession::getCSRFKey();

        $user = $userDao->getUser($user_id);
        if (!is_object($user)) {
            UserRouteHandler::flash("error", Lib\Localisation::getTranslation('common_login_required_to_access_page'));
            return $response->withStatus(302)->withHeader('Location', $app->getRouteCollector()->getRouteParser()->urlFor("login"));
        }

        list($source_options, $target_options) = $userDao->generate_user_rate_pair_selections();
        $user_rate_pairs = $userDao->get_user_rate_pairs($user_id);

        if ($post = $request->getParsedBody()) {
            if ($fail_CSRF = Common\Lib\UserSession::checkCSRFKey($post, 'user_rate_pairs')) return $response->withStatus(302)->withHeader('Location', $fail_CSRF);
            for ($i = 0; $i < 121; $i++) {
                if (!empty($post["language_id_source_$i"]) && !empty($post["language_country_id_target_$i"]) && !empty($post["task_type_$i"]) && !empty($post["unit_rate_$i"]) && is_numeric($post["unit_rate_$i"])) {
                    $target = explode('-', $post["language_country_id_target_$i"]);
                    $post["unit_rate_$i"] = (float)$post["unit_rate_$i"];
                    $found = false;
                    foreach ($user_rate_pairs as $user_rate_pair) {
                        if (($post["language_id_source_$i"] == $user_rate_pair['language_id_source']) &&
                            ($target[0] == $user_rate_pair['language_id_target']) &&
                            ($target[1] == $user_rate_pair['country_id_target']) &&
                            ($post["task_type_$i"] == $user_rate_pair['task_type'])
                        ) {
                            $found = true;
                            if ($post["unit_rate_$i"] != $user_rate_pair['unit_rate']) {
                                $userDao->update_user_rate_pair(
                                    $user_id,
                                    $post["task_type_$i"],
                                    $post["language_id_source_$i"],
                                    $target[0],
                                    $target[1],
                                    $post["unit_rate_$i"]
                                );
                            }
                        }
                    }
                    if (!$found) {
                        $userDao->create_user_rate_pair(
                            $user_id,
                            $post["task_type_$i"],
                            $post["language_id_source_$i"],
                            $target[0],
                            $target[1],
                            $post["unit_rate_$i"]
                        );
                    }
                }
            }
            foreach ($user_rate_pairs as $user_rate_pair) {
                $found = false;
                for ($i = 0; $i < 121; $i++) {
                    if (!empty($post["language_id_source_$i"]) && !empty($post["language_country_id_target_$i"]) && !empty($post["task_type_$i"]) && !empty($post["unit_rate_$i"]) && is_numeric($post["unit_rate_$i"])) {
                        $target = explode('-', $post["language_country_id_target_$i"]);
                        if (($post["language_id_source_$i"] == $user_rate_pair['language_id_source']) &&
                            ($target[0] == $user_rate_pair['language_id_target']) &&
                            ($target[1] == $user_rate_pair['country_id_target']) &&
                            ($post["task_type_$i"] == $user_rate_pair['task_type'])
                        ) {
                            $found = true;
                        }
                    }
                }
                if (!$found) {
                     $userDao->remove_user_rate_pair(
                        $user_id,
                        $user_rate_pair['task_type'],
                        $user_rate_pair['language_id_source'],
                        $user_rate_pair['language_id_target'],
                        $user_rate_pair['country_id_target']
                    );
                }
            }
            return $response->withStatus(302)->withHeader('Location', $app->getRouteCollector()->getRouteParser()->urlFor('user-public-profile', array('user_id' => $user_id)));
        }
        if (empty($user_rate_pairs)) {
            $user_rate_pairs = [['task_type' => '', 'language_id_source' => '', 'language_country_id_target' => '', 'unit_rate' => '']];
        }

        $task_type = '';
        $source_lang = '';
        $target_lang = '';
        foreach (Common\Enums\TaskTypeEnum::$enum_to_UI as $key => $ui) {
            if ($ui['enabled']) $task_type .= "<option value=$key>{$ui['type_text']}</option>";
        }
        foreach ($source_options as $key => $language) {
            $source_lang .= "<option value=$key>$language</option>";
        }
        foreach ($target_options as $key => $language) {
            $target_lang .= "<option value=$key>$language</option>";
        }

        $extra_scripts  = '<script src="https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/2.3.2/js/bootstrap.min.js" type="text/javascript"></script> ';
        $extra_scripts .= "<script type=\"text/javascript\" src=\"{$app->getRouteCollector()->getRouteParser()->urlFor("home")}ui/js/Parameters.js\"></script>";
        $extra_scripts .= '<link href="'  . $app->getRouteCollector()->getRouteParser()->urlFor('home') . 'resources/css/select2.min.css" rel="stylesheet" />';
        $extra_scripts .= '<script src="' . $app->getRouteCollector()->getRouteParser()->urlFor('home') . 'ui/js/select2.min.js"></script>';
        $extra_scripts .= "<script type=\"text/javascript\" src=\"{$app->getRouteCollector()->getRouteParser()->urlFor("home")}ui/js/UserPrivateProfile6.js\"></script>";
        $extra_scripts .= '<script type="text/javascript">
        var row_count = 0;

        $(document).ready(function() {
            $("#tool_type").tooltip();
            $("#tool_source").tooltip();
            $("#tool_target").tooltip();
            $("#tool_rate").tooltip();

            row_count = parseInt(getSetting("user_rate_pairs_count"));
            for (let row = 0 ; row < row_count; row++) {
                add_row(row);
                if (getSetting("user_rate_pair_language_id_source_" + row) != "") {
                    $("#task_type_"                  + row).select2().val(getSetting("user_rate_pair_task_type_"                  + row)).trigger("change");
                    $("#language_id_source_"         + row).select2().val(getSetting("user_rate_pair_language_id_source_"         + row)).trigger("change");
                    $("#language_country_id_target_" + row).select2().val(getSetting("user_rate_pair_language_country_id_target_" + row)).trigger("change");
                    $("#unit_rate_"                  + row).val(getSetting("user_rate_pair_unit_rate_" + row));
                }
            }
        });

        function add_row(row) {
            var fieldWrapper = $("<div class=\"row-fluid\" id=\"field" + row + "\"/>");
            var f_task_type  = $("<div class=\"span3\"><select name=\"task_type_"                  + row + "\" id=\"task_type_"                  + row + "\" class=\"field_select_type\"><option value>--Select a task type--</option>' . $task_type   . '</select></div>");
            f_task_type.change(function () {
                var type = $("#task_type_" + row).select2().val();
                $("#unit_rate_" + row).val(        $("#default_unit_rate_"                       + type).html());
                $("#unit_text_" + row).html("$/" + $("#pricing_and_recognition_unit_text_hours_" + type).html());
            });
            var f_source     = $("<div class=\"span3\"><select name=\"language_id_source_"         + row + "\" id=\"language_id_source_"         + row + "\" class=\"field_select_lang\"><option value>--Select a language--</option>'  . $source_lang . '</select></div>");
            var f_target     = $("<div class=\"span3\"><select name=\"language_country_id_target_" + row + "\" id=\"language_country_id_target_" + row + "\" class=\"field_select_lang\"><option value>--Select a language--</option>'  . $target_lang . '</select></div>");
            var f_unit_rate  = $("<div class=\"span2\"><input  name=\"unit_rate_"                  + row + "\" id=\"unit_rate_"                  + row + "\" class=\"field_unit_rate\" type=\"text\" value=\"\" style=\"width: 50%\" /><br /><div id=\"unit_text_" + row +  "\"></div></div>");
            fieldWrapper.append(f_task_type);
            fieldWrapper.append(f_source);
            fieldWrapper.append(f_target);
            fieldWrapper.append(f_unit_rate);

            if (row == 0) {
                var addButton = $("<div class=\"span1\" style=\"\"><input type=\"button\" class=\"add\" id=\"add\" value=\"+\" title=\"Add another rate pair.\" /><div>");
                fieldWrapper.append(addButton);
            } else {
                var removeButton = $("<div class=\"span1\" style=\"\"><input type=\"button\" class=\"remove\" value=\"-\" /><div>");
                removeButton.click(function() {
                    row_count--;
                    $(this).parent().remove();
                });
                fieldWrapper.append(removeButton);
            }
            $("#buildyourform").append(fieldWrapper);
            $(".field_select_lang").select2({
                placeholder: "--Select a language--",
            });
            $(".field_select_type").select2({
                placeholder: "--Select a task type--",
            });
        }

        $(document).on("click", "#add", function(e) {
            e.preventDefault();
            add_row(row_count++);
        });
        </script>';

        $template_data = array_merge($template_data, array(
            'siteLocation'     => Common\Lib\Settings::get('site.location'),
            'siteAPI'          => Common\Lib\Settings::get('site.api'),
            'user'             => $user,
            'user_id'          => $user_id,
            'user_rate_pairs'       => $user_rate_pairs,
            'user_rate_pairs_count' => count($user_rate_pairs),
            'extra_scripts' => $extra_scripts,
            'sesskey'       => $sesskey,
        ));

        return UserRouteHandler::render('user/user_rate_pairs.tpl', $response);
    }

    public function native_languages(Request $request, Response $response, $args)
    {
        $term = $args['term'];

        $langDao = new DAO\LanguageDao();
        $languages = $langDao->getLanguages();

        $results = [];
        foreach ($languages as $language) {
            $name = $language->getName();
            if (mb_stripos($name, $term) !== false) $results[] = ['id' => $language->getCode(), 'text' => $name];
        }
        header('Content-Type: application/json');
        echo json_encode(['results' => $results]);
        die;
    }

    public static function userCodeOfConduct(Request $request, Response $response, $args)
    {
        global $app, $template_data;
        $user_id = (int)$args['user_id'];

        $userDao = new DAO\UserDao();
        $adminDao = new DAO\AdminDao();

        $loggedInUserId = Common\Lib\UserSession::getCurrentUserID();
        $roles = $adminDao->get_roles($loggedInUserId);
        if (!($user_id == $loggedInUserId || ($roles & (SITE_ADMIN | PROJECT_OFFICER | COMMUNITY_OFFICER)))) {
            UserRouteHandler::flash('error', 'You do not have rights to edit this user');
            return $response->withStatus(302)->withHeader('Location', $app->getRouteCollector()->getRouteParser()->urlFor('home'));
        }

        if (!$adminDao->isSiteAdmin_any_or_org_admin_any_for_any_org($user_id)) {
            return $response->withStatus(302)->withHeader('Location', $app->getRouteCollector()->getRouteParser()->urlFor('user-private-profile', ['user_id' => $user_id]));
        }

        if (empty($_SESSION['SESSION_CSRF_KEY'])) {
            $_SESSION['SESSION_CSRF_KEY'] = UserRouteHandler::random_string(10);
        }
        $sesskey = $_SESSION['SESSION_CSRF_KEY']; // This is a check against CSRF (Posts should come back with same sesskey)

        $user = $userDao->getUser($user_id);
        Common\Lib\CacheHelper::unCache(Common\Lib\CacheHelper::GET_USER . $user_id);

        if (!is_object($user)) {
            UserRouteHandler::flash("error", Lib\Localisation::getTranslation('common_login_required_to_access_page'));
            return $response->withStatus(302)->withHeader('Location', $app->getRouteCollector()->getRouteParser()->urlFor('login'));
        }

        $userPersonalInfo = null;
        try {
            $userPersonalInfo = $userDao->getUserPersonalInformation($user_id);
        } catch (Common\Exceptions\SolasMatchException $e) {
        }

        if ($post = $request->getParsedBody()) {
            if (empty($post['sesskey']) || $post['sesskey'] !== $sesskey || empty($post['displayName'])) {
                UserRouteHandler::flashNow('error', Lib\Localisation::getTranslation('user_private_profile_2'));
            } else {
                $user->setDisplayName($post['displayName']);
                $userPersonalInfo->setFirstName($post['firstName']);
                $userPersonalInfo->setLastName($post['lastName']);

                try {
                    $userDao->updateUser($user);
                    $userDao->saveUserPersonalInformation($userPersonalInfo);

                    if (!empty($post['communications_consent'])) $userDao->insert_communications_consent($user_id, 1);
                    else                                         $userDao->insert_communications_consent($user_id, 0);

                    return $response->withStatus(302)->withHeader('Location', $app->getRouteCollector()->getRouteParser()->urlFor('user-public-profile', ['user_id' => $user_id]));
                } catch (\Exception $e) {
                    UserRouteHandler::flashNow('error', 'Failed to Update');
                }
            }
        }

        $extra_scripts  = "<script type=\"text/javascript\" src=\"{$app->getRouteCollector()->getRouteParser()->urlFor("home")}ui/js/Parameters.js\"></script>";
        $extra_scripts .= "<script type=\"text/javascript\" src=\"{$app->getRouteCollector()->getRouteParser()->urlFor("home")}ui/js/user-code-of-conduct.js\"></script>";

        $template_data = array_merge($template_data, array(
            'siteLocation'      => Common\Lib\Settings::get('site.location'),
            'siteAPI'           => Common\Lib\Settings::get('site.api'),
            'user'              => $user,
            'user_id'           => $user_id,
            'userPersonalInfo'  => $userPersonalInfo,
            'communications_consent' => $userDao->get_communications_consent($user_id),
            'extra_scripts'     => $extra_scripts,
            'sesskey'           => $sesskey,
        ));

        return UserRouteHandler::render('user/user-code-of-conduct.tpl', $response);
    }

    public static function userUploads(Request $request, Response $response, $args)
    {
        global $app, $template_data;
        $user_id = (int)$args['user_id'];
        $cert_id = $args['cert_id'];

        $userDao = new DAO\UserDao();
        $adminDao = new DAO\AdminDao();

        if (empty($_SESSION['SESSION_CSRF_KEY'])) {
            $_SESSION['SESSION_CSRF_KEY'] = UserRouteHandler::random_string(10);
        }
        $sesskey = $_SESSION['SESSION_CSRF_KEY']; // This is a check against CSRF (Posts should come back with same sesskey)

        $loggedInUserId = Common\Lib\UserSession::getCurrentUserID();
        if ($user_id != $loggedInUserId && !($adminDao->get_roles($loggedInUserId) & (SITE_ADMIN | PROJECT_OFFICER | COMMUNITY_OFFICER))) return $response;

        $user = $userDao->getUser($user_id);

        $extra_scripts = '';

        $upload_pending = 1;
        if ($post = $request->getParsedBody()) {
            if (
                empty($post['sesskey']) || $post['sesskey'] !== $sesskey || empty($post['note']) || empty($_FILES['userFile']['name']) || !empty($_FILES['userFile']['error'])
                || (($data = file_get_contents($_FILES['userFile']['tmp_name'])) === false)
            ) {
                UserRouteHandler::flashNow('error', 'Could not upload file, you must specify a file and a note');
            } else {
                $userFileName = $_FILES['userFile']['name'];
                $extensionStartIndex = strrpos($userFileName, '.');
                if ($extensionStartIndex > 0) {
                    $extension = substr($userFileName, $extensionStartIndex + 1);
                    $extension = strtolower($extension);
                    $userFileName = substr($userFileName, 0, $extensionStartIndex + 1) . $extension;
                }
                $userDao->saveUserFile($user_id, $cert_id, $post['note'], $userFileName, $data);
                $upload_pending = 0;
                // UserRouteHandler::flashNow('success', 'Certificate uploaded sucessfully, please click <a href="javascript:window.close();">Close Window</a>');
                UserRouteHandler::flashNow('success', 'Certificate uploaded sucessfully, please close this window to get back to your profile page');
            }
        }

        $certification_list = $userDao->getCertificationList($user_id);

        $template_data = array_merge($template_data, array(
            'user'          => $user,
            'user_id'       => $user_id,
            'cert_id'       => $cert_id,
            'desc'          => empty($certification_list[$cert_id]['desc']) ? '' : $certification_list[$cert_id]['desc'],
            'upload_pending' => $upload_pending,
            'sesskey'       => $sesskey,
        ));

        return UserRouteHandler::render('user/user-uploads.tpl', $response);
    }

    public static function userDownload(Request $request, Response $response, $args)
    {
        $id = (int)$args['id'];

        $userDao = new DAO\UserDao();
        $adminDao = new DAO\AdminDao();

        $certification = $userDao->getUserCertificationByID($id);

        $loggedInUserId = Common\Lib\UserSession::getCurrentUserID();
        if (empty($certification) || ($certification['user_id'] != $loggedInUserId && !($adminDao->get_roles($loggedInUserId) & (SITE_ADMIN | PROJECT_OFFICER | COMMUNITY_OFFICER)))) return $response;

        $destination = Common\Lib\Settings::get('files.upload_path') . "certs/{$certification['user_id']}/{$certification['certification_key']}/{$certification['vid']}/{$certification['filename']}";

        header('Content-type: ' . $certification['mimetype']);
        header("Content-Disposition: attachment; filename=\"" . trim($certification['filename'], '"') . "\"");
        header('Content-length: ' . filesize($destination));
        header('X-Frame-Options: ALLOWALL');
        header('Pragma: no-cache');
        header('Cache-control: no-cache, must-revalidate, no-transform');
        header('X-Sendfile: ' . realpath($destination));
        die;
    }


    public function users_review(Request $request, Response $response)
    {
        global $app, $template_data;
        $userDao = new DAO\UserDao();

        $all_users = $userDao->users_review();

        $template_data = array_merge($template_data, array('all_users' => $all_users));
        return UserRouteHandler::render('user/users_review.tpl', $response);
    }

    public function add_tracking_code(Request $request, Response $response)
    {
        global $app, $template_data;
        $userDao = new DAO\UserDao();

        $sesskey = Common\Lib\UserSession::getCSRFKey();

        if ($request->getMethod() === 'POST') {
            $post = $request->getParsedBody();
            if ($fail_CSRF = Common\Lib\UserSession::checkCSRFKey($post, 'add_tracking_code')) return $response->withStatus(302)->withHeader('Location', $fail_CSRF);

            if (!empty($post['tracking_code'])) {
                $url = $userDao->record_referer($post['tracking_code']);
                UserRouteHandler::flashNow('success', "Added Tracking Code (if not already present), URL: $url");
            }
        }
        $referers = $userDao->get_referers();
        foreach ($referers as $i => $referer) {
            $referers[$i] = ['referer' => $referer, 'url' => $userDao->get_referer_link($referer)];
        }
        $template_data = array_merge($template_data, array(
            'sesskey'  => $sesskey,
            'referers' => $referers,
        ));
        return UserRouteHandler::render('user/add_tracking_code.tpl', $response);
    }

    /**
     * Generate and return a random string of the specified length.
     *
     * @param int $length The length of the string to be created.
     * @return string
     */
    private static function random_string($length = 15)
    {
        $pool  = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $pool .= 'abcdefghijklmnopqrstuvwxyz';
        $pool .= '0123456789';
        $poollen = strlen($pool);
        $string = '';
        for ($i = 0; $i < $length; $i++) {
            $string .= substr($pool, (mt_rand() % ($poollen)), 1);
        }
        return $string;
    }

    public static function userPublicProfile(Request $request, Response $response, $args)
    {
        global $app, $template_data;
        $user_id = (int)$args['user_id'];

        $userDao = new DAO\UserDao();
        $orgDao = new DAO\OrganisationDao();
        $adminDao = new DAO\AdminDao();
        $langDao = new DAO\LanguageDao();
        $projectDao = new DAO\ProjectDao();
        $taskDao = new DAO\TaskDao();
        $countryDao = new DAO\CountryDao();
        $loggedInUserId = Common\Lib\UserSession::getCurrentUserID();
        $roles = $adminDao->get_roles($loggedInUserId);

        $sesskey = Common\Lib\UserSession::getCSRFKey();

        $private_access = 0;
        if ($loggedInUserId == $user_id) $private_access = 1;

        $user = null;
        try {
            Common\Lib\CacheHelper::unCache(Common\Lib\CacheHelper::GET_USER . $user_id);
            $user = $userDao->getUser($user_id);
        } catch (Common\Exceptions\SolasMatchException $e) {
            UserRouteHandler::flash('error', Lib\Localisation::getTranslation('common_login_required_to_access_page'));
            return $response->withStatus(302)->withHeader('Location', $app->getRouteCollector()->getRouteParser()->urlFor('login'));
        }
        $userPersonalInfo = null;
        $receive_credit = 0;
        try {
            $userPersonalInfo = $userDao->getUserPersonalInformation($user_id);
            if ($userPersonalInfo && $userPersonalInfo->getReceiveCredit()) $receive_credit = 1;
        } catch (Common\Exceptions\SolasMatchException $e) {
        }

        $testing_center_projects_by_code = [];
        $testing_center_projects = $projectDao->get_testing_center_projects($user_id, $testing_center_projects_by_code);
        $supported_ngos_paid = $userDao->supported_ngos_paid($user_id);

        $show_create_memsource_user = ($roles & SITE_ADMIN) && !$userDao->get_memsource_user($user_id) && ($adminDao->get_roles($user_id) & (SITE_ADMIN | PROJECT_OFFICER | VOLUNTEER_PO | COMMUNITY_OFFICER));
        if (!$show_create_memsource_user && ($roles & (SITE_ADMIN | PROJECT_OFFICER | VOLUNTEER_PO | COMMUNITY_OFFICER)) && !$userDao->get_memsource_user($user_id) && in_array($adminDao->get_roles($user_id), [LINGUIST, NGO_LINGUIST, LINGUIST | NGO_LINGUIST]))
            $show_create_memsource_user = 2;

        $user_orgs = $userDao->find_all_orgs_for_user($user_id);
        $linguist_orgs_for_admin = [];
        if ($user_orgs) {
            $logged_in_user_orgs = $userDao->find_all_orgs_for_user($loggedInUserId);
            $admin_orgs = [];
            foreach ($logged_in_user_orgs as $logged_in_user_org)
               if ($logged_in_user_org['roles']&(NGO_ADMIN | NGO_PROJECT_OFFICER)) $admin_orgs[$logged_in_user_org['id']] = 1;
            foreach ($user_orgs as $user_org)
                if (!empty($admin_orgs[$user_org['id']])) $linguist_orgs_for_admin[] = $user_org['id'];
        }

        if ($request->getMethod() === 'POST') {
            $post = $request->getParsedBody();
            if ($fail_CSRF = Common\Lib\UserSession::checkCSRFKey($post, 'userPublicProfile')) return $response->withStatus(302)->withHeader('Location', $fail_CSRF);

            if (isset($post['revokeBadge']) && isset($post['badge_id']) && $post['badge_id'] != "" && ($private_access || $roles&(SITE_ADMIN | PROJECT_OFFICER | COMMUNITY_OFFICER))) {
                $badge_id = (int)$post['badge_id'];
                $userDao->removeUserBadge($user_id, $badge_id);
            }

            if (isset($post['revoke'])) {
                $org_id = (int)$post['org_id'];
              if ($private_access || $roles&(SITE_ADMIN | PROJECT_OFFICER | COMMUNITY_OFFICER) || in_array($org_id, $linguist_orgs_for_admin)) {
                $adminDao->adjust_org_admin($user_id, $org_id, NGO_ADMIN | NGO_PROJECT_OFFICER | NGO_LINGUIST, 0);
                $adminDao->adjust_org_admin($user_id, 0, 0, LINGUIST);
                error_log("$user_id Leave Organisation $org_id (by $loggedInUserId)");
              }
            }

            if (isset($post['referenceRequest']) && $private_access) {
                $userDao->requestReferenceEmail($user_id);
                $template_data = array_merge($template_data, array("requestSuccess" => true));
            }

            if (($roles & (SITE_ADMIN | PROJECT_OFFICER | COMMUNITY_OFFICER)) && isset($post['requestDocuments'])) {
                $ch = curl_init('https://app.asana.com/api/1.0/tasks');
                $pm = $userDao->getUser($loggedInUserId);
                $pm_info = $userDao->getUserPersonalInformation($loggedInUserId);
                $full_name = !empty($userPersonalInfo) ? $userPersonalInfo->getFirstName() . ' ' . $userPersonalInfo->getLastName() : '';
                $paid_work = "\n";
                foreach ($supported_ngos_paid as $ngo) {
                    $paid_work .= $ngo['org_name'] . "\n";
                }
                $objDateTime = new \DateTime();
                $objDateTime->add(\DateInterval::createFromDateString('3 day'));
                $data = ['data' => [
                    'name' => "Documentation for $full_name",
                    'projects' => ['1201514646699532'],
                    'due_at' => $objDateTime->format('c'),
                    'notes' =>
                        'PM: ' . $pm_info->getFirstName() . ' ' . $pm_info->getLastName() . ' - ' . $pm->getEmail() . "\n" .
                        "Paid work: $paid_work" .
                        "Linguist: $full_name - " . $user->getEmail() . " - https://twbplatform.org/$user_id/profile/"
                ]];
                $payload = json_encode($data);
                curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
                curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
                curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json', 'Authorization: Bearer ' . Common\Lib\Settings::get('asana.api_key6')]);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                $result = curl_exec($ch);
                curl_close($ch);
                UserRouteHandler::flashNow('success', 'Posted to Asana');
            }

            if ((isset($post['PrintRequest']) || isset($post['PrintRequestLetter'])) && $roles&(SITE_ADMIN | COMMUNITY_OFFICER)) {
                $request_type = 0;
                if (isset($post['PrintRequestLetter'])) $request_type = 1;
                $userDao->insert_print_request($user_id, $request_type, $loggedInUserId);
                UserRouteHandler::flashNow('success', 'Print request made for user');
            }

            if (($roles & (SITE_ADMIN | PROJECT_OFFICER | VOLUNTEER_PO | COMMUNITY_OFFICER)) && !empty($post['admin_comment'])) {
                if (empty($post['comment']) || (int)$post['work_again'] < 1 || (int)$post['work_again'] > 5) {
                    UserRouteHandler::flashNow('error', 'You must enter a comment and a score between 1 and 5');
                } else {
                    $userDao->insert_admin_comment($user_id, $loggedInUserId, (int)$post['work_again'], $post['comment']);
                }
            }

            if (($roles & (SITE_ADMIN | PROJECT_OFFICER | VOLUNTEER_PO | COMMUNITY_OFFICER)) && !empty($post['mark_comment_delete'])) {
                $userDao->delete_admin_comment($post['comment_id']);
            }

            if (($roles & (SITE_ADMIN | PROJECT_OFFICER | COMMUNITY_OFFICER)) && !empty($post['mark_adjust_points'])) {
                if (empty($post['comment']) || !is_numeric($post['points'])) {
                    UserRouteHandler::flashNow('error', 'You must enter a comment and integer points');
                } else {
                    $userDao->insert_adjust_points($user_id, $loggedInUserId, (int)$post['points'], $post['comment']);
                }
            }

            if (($roles & (SITE_ADMIN | PROJECT_OFFICER | COMMUNITY_OFFICER)) && !empty($post['mark_points_delete'])) {
                $userDao->delete_adjust_points($post['comment_id']);
            }

            if (($roles & (SITE_ADMIN | PROJECT_OFFICER | COMMUNITY_OFFICER)) && !empty($post['mark_adjust_points_strategic'])) {
                if (empty($post['comment']) || !is_numeric($post['points'])) {
                    UserRouteHandler::flashNow('error', 'You must enter a comment and integer points');
                } else {
                    $userDao->insert_adjust_points_strategic($user_id, $loggedInUserId, (int)$post['points'], $post['comment']);
                }
            }

            if (($roles & (SITE_ADMIN | PROJECT_OFFICER | COMMUNITY_OFFICER)) && !empty($post['mark_points_delete_strategic'])) {
                $userDao->delete_adjust_points_strategic($post['comment_id']);
            }

            if (($roles & (SITE_ADMIN | PROJECT_OFFICER | COMMUNITY_OFFICER)) && !empty($post['mark_reviewed'])) {
                $userDao->updateUserHowheard($user_id, 1);
            }

            if ($show_create_memsource_user && !empty($post['mark_create_memsource_user'])) {
                if ($memsource_user_uid = $userDao->create_memsource_user($user_id, $show_create_memsource_user)) {
                    UserRouteHandler::flashNow('success', "Memsource user $memsource_user_uid created");
                    $show_create_memsource_user = 0;
                } else UserRouteHandler::flashNow('error', "Unable to create Memsource user for $user_id");
            }

            if (($roles & (SITE_ADMIN | PROJECT_OFFICER | COMMUNITY_OFFICER)) && !empty($post['mark_certification_reviewed'])) {
                $userDao->updateCertification($post['certification_id'], 1);
            }

            if (($roles & (SITE_ADMIN | PROJECT_OFFICER | COMMUNITY_OFFICER)) && !empty($post['mark_certification_delete'])) {
                $userDao->deleteCertification($post['certification_id']);
            }

            if (($roles & (SITE_ADMIN | PROJECT_OFFICER | VOLUNTEER_PO | COMMUNITY_OFFICER)) && !empty($post['mark_user_task_limitation'])) {
                if (!preg_match('/^[0-9]*$/', $post['max_not_comlete_tasks']) || !strlen($post['max_not_comlete_tasks']) ||
                    !preg_match('/^[,0-9]*$/', $post['allowed_types']) || $post['allowed_types'] === '0' ||
                    !preg_match('/^[,0-9]*$/', $post['excluded_orgs']) ||
                    !preg_match('/^[0-9]*$/', $post['limit_profile_changes']) || !strlen($post['limit_profile_changes'])
                ) UserRouteHandler::flashNow('error', 'You must enter the correct format for values');
                else {
                    $taskDao->insert_update_user_task_limitation($user_id, $loggedInUserId, $post['max_not_comlete_tasks'], $post['allowed_types'], $post['excluded_orgs'], $post['limit_profile_changes']);
                    UserRouteHandler::flashNow('success', 'Success');
                }
            }

            if (($roles & (SITE_ADMIN | PROJECT_OFFICER | COMMUNITY_OFFICER)) && !empty($post['mark_linguist_payment_information'])) {
                if (!empty($post['linguist_t_code'])) $post['linguist_t_code'] = trim($post['linguist_t_code']);
                if (empty($post['country_id'])) UserRouteHandler::flashNow('error', 'You must enter a valid Country');
                elseif (empty($post['linguist_name'])) UserRouteHandler::flashNow('error', 'You must enter an Official Name');
                elseif (substr($post['google_drive_link'], 0, 25) != 'https://drive.google.com/') UserRouteHandler::flashNow('error', 'You must enter a valid Google Drive Folder Link');
                else {
                    $taskDao->insert_update_linguist_payment_information($user_id, $loggedInUserId, $post['country_id'], preg_replace('/\?.*/', '', $post['google_drive_link']), $post['linguist_name'], $post['linguist_t_code']);
                    UserRouteHandler::flashNow('success', 'Success');
                }
            }

            if (($roles & (SITE_ADMIN | COMMUNITY_OFFICER)) && !empty($post['send_contract'])) {
                if ($userDao->insert_sent_contract($user, $userPersonalInfo, $loggedInUserId)) UserRouteHandler::flash('error', 'Connection to Docusign Failed');
                else                                                                           UserRouteHandler::flash('success', 'Success');
                return $response->withStatus(302)->withHeader('Location', $app->getRouteCollector()->getRouteParser()->urlFor('user-public-profile', ['user_id' => $user_id]));
            }
        }

        $archivedJobs = $userDao->getUserArchivedTasks($user_id, 0, 10);
        $user_tags = $userDao->getUserTags($user_id);
        $badges = $userDao->getUserBadges($user_id);
        $userQualifiedPairs = $userDao->getUserQualifiedPairs($user_id);

        $orgList = array();
        if ($badges) {
            foreach ($badges as $index => $badge) {
                if ($badge->getOwnerId() != null) {
                    $org = $orgDao->getOrganisation($badge->getOwnerId());
                    $orgList[$badge->getOwnerId()] = $org;
                } else {
                    unset($badges[$index]);
                }
            }
        }

        $extra_scripts = "<script type=\"text/javascript\" src=\"{$app->getRouteCollector()->getRouteParser()->urlFor("home")}";
        $extra_scripts .= "resources/bootstrap/js/confirm-remove-badge.js\"></script>";
        $extra_scripts .= "<script type=\"text/javascript\"  src=\"{$app->getRouteCollector()->getRouteParser()->urlFor("home")}ui/js/eligible.js\" defer ></script>";
        $extra_scripts .= "<script type=\"text/javascript\"  src=\"{$app->getRouteCollector()->getRouteParser()->urlFor("home")}ui/js/user_type.js\" defer ></script>";
        $extra_scripts .= file_get_contents(__DIR__ . "/../js/profile.js");
        $extra_scripts .= "<script type=\"text/javascript\" src=\"https://cdn.datatables.net/1.13.1/js/jquery.dataTables.min.js\"></script>";
        $extra_scripts .= '<script type="text/javascript">
        $(document).ready(function() {
            $("#printrequest").DataTable({
                "ajax": {
                    "url": "/'.$user_id.'/0/printrequest",
                    "dataSrc": "",
                    "type": "GET",
                    "datatype": "json"
                },
                columns: [
                    { data: "date_of_request" },
                    { data: "request_by" },
                    { data: "word_count" },
                    { data: "hours_donated_for_cert" },
                    { data: "valid_key",
                        "render": function ( data, type, row, meta ) {
                            return data;
                        }
                    },
                ],
                order: [[0, "desc"]],
            });

            $("#printrequestletter").DataTable({
                "ajax": {
                    "url": "/'.$user_id.'/1/printrequest",
                    "dataSrc": "",
                    "type": "GET",
                    "datatype": "json"
                },
                columns: [
                    { data: "date_of_request" },
                    { data: "request_by" },
                    { data: "word_count" },
                    { data: "hours_donated_for_cert" },
                    { data: "valid_key",
                        "render": function ( data, type, row, meta ) {
                            return data;
                        }
                    },
                ],
                order: [[0, "desc"]],
            });

            $("body").on("click", ".download-cert", function(e) {
                e.preventDefault();
                var valid_key = $(this).data("id");
                $.ajax({
                    type: "POST",
                    url: "/"+valid_key+"/generatevolunteercertificate",
                    data: {
                        valid_key: valid_key
                    },
                    dataType: "json"
                }).done(function(response) {
                    setTimeout(function() {
                        window.open("/"+response.file_name+"/generatevolunteercertificate", "_blank");
                    }, 2000);
                });
            });
        });
        </script>';
        $extra_styles = "<link rel=\"stylesheet\" href=\"https://cdn.datatables.net/1.13.1/css/jquery.dataTables.min.css\"/>";

        if (isset($userPersonalInfo)) {
            $langPref = $langDao->getLanguage($userPersonalInfo->getLanguagePreference());
            $langPrefName = $langPref->getName();
        } else {
            $langPrefName = '';
        }

        $template_data = array_merge($template_data, array(
            'sesskey' => $sesskey,
            "badges" => $badges,
            "orgList" => $orgList,
            "user_orgs" => $user_orgs,
            "current_page" => "user-profile",
            "archivedJobs" => $archivedJobs,
            "user_tags" => $user_tags,
            "this_user" => $user,
            "extra_scripts" => $extra_scripts,
            'extra_styles' => $extra_styles,
            "userPersonalInfo" => $userPersonalInfo,
            "langPrefName" => $langPrefName,
            "userQualifiedPairs" => $userQualifiedPairs,
            'user_rate_pairs'    => ($roles & (SITE_ADMIN | PROJECT_OFFICER | COMMUNITY_OFFICER)) ? $userDao->get_user_rate_pairs($user_id) : 0,
        ));

        if ($private_access || ($roles & (SITE_ADMIN | PROJECT_OFFICER | VOLUNTEER_PO | COMMUNITY_OFFICER))) {
            $notifData = $userDao->getUserTaskStreamNotification($user_id);
            $interval = null;
            $lastSent = null;
            $strict = null;

            if ($notifData) {
                $interval = $notifData->getInterval();
                switch ($interval) {
                    case Common\Enums\NotificationIntervalEnum::DAILY:
                        $interval = Lib\Localisation::getTranslation('user_task_stream_notification_edit_daily');
                        break;
                    case Common\Enums\NotificationIntervalEnum::WEEKLY:
                        $interval = Lib\Localisation::getTranslation('user_task_stream_notification_edit_weekly');
                        break;
                    case Common\Enums\NotificationIntervalEnum::MONTHLY:
                        $interval = Lib\Localisation::getTranslation('user_task_stream_notification_edit_monthly');
                        break;
                }

                if ($notifData->getLastSent() != null) {
                    $lastSent = date(Common\Lib\Settings::get("ui.date_format"), strtotime($notifData->getLastSent()));
                }

                $strict = $notifData->getStrict();
            }
            $template_data = array_merge($template_data, array(
                "interval"       => $interval,
                "lastSent"       => $lastSent,
                "strict"         => $strict,
            ));
        }

        $euser_id = $user_id + 999999; // Ensure we don't use identical (shared profile) key as word count badge (for a bit of extra security)
        $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length('aes-256-cbc'));
        $encrypted = openssl_encrypt("$euser_id", 'aes-256-cbc', base64_decode(Common\Lib\Settings::get('badge.key')), 0, $iv);
        $key = bin2hex("$encrypted::$iv");
        $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length('aes-256-cbc'));
        $encrypted = openssl_encrypt("$user_id", 'aes-256-cbc', base64_decode(Common\Lib\Settings::get('badge.key')), 0, $iv);
        $bkey = bin2hex("$encrypted::$iv");
        $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length('aes-256-cbc'));
        $encrypted = openssl_encrypt("-$user_id", 'aes-256-cbc', base64_decode(Common\Lib\Settings::get('badge.key')), 0, $iv);
        $hourkey = bin2hex("$encrypted::$iv");

        $howheard = $userDao->getUserHowheards($user_id);
        if (empty($howheard)) {
            $howheard = ['reviewed' => 1, 'howheard_key' => ''];
        } else {
            $howheard = $howheard[0];
        }

        $valid_key_certificate = $userDao->get_print_request_valid_key_for_user($user_id, 0);
        $valid_key_reference_letter = $userDao->get_print_request_valid_key_for_user($user_id, 1);

        $template_data = array_merge($template_data, array(
            'user_has_strategic_languages' => $userDao->user_has_strategic_languages($user_id),
            'roles'                  => $roles,
            'user_badges'            => $userDao->get_points_for_badges($user_id),
            'user_badge_name'        => !empty($userPersonalInfo) ? wordwrap($userPersonalInfo->getFirstName() . ' ' . $userPersonalInfo->getLastName(), 20, '\n') : '',
            'key'                    => $key,
            'bkey'                   => $bkey,
            'hourkey'                => $hourkey,
            'private_access'         => $private_access,
            'receive_credit'         => $receive_credit,
            'howheard'               => $howheard,
            'url_list'               => $userDao->getURLList($user_id),
            'expertise_list'         => $userDao->getExpertiseList($user_id),
            'capability_list'        => $userDao->getCapabilityList($user_id),
            'supported_ngos'         => $userDao->supported_ngos($user_id),
            'supported_ngos_paid'    => $supported_ngos_paid,
            'quality_score'          => $userDao->quality_score($user_id),
            'admin_comments'         => $userDao->admin_comments($user_id),
            'admin_comments_average' => $userDao->admin_comments_average($user_id),
            'adjust_points'          => $userDao->adjust_points($user_id),
            'adjust_points_strategic'=> $userDao->adjust_points_strategic($user_id),
            'certifications'         => $userDao->getUserCertifications($user_id),
            'tracked_registration'   => $userDao->get_tracked_registration($user_id),
            'testing_center_projects_by_code' => $testing_center_projects_by_code,
            'show_create_memsource_user'      => $show_create_memsource_user,
            'valid_key_certificate' => $valid_key_certificate,
            'valid_key_reference_letter' => $valid_key_reference_letter,
            'admin_role' => $adminDao->isSiteAdmin_any_or_org_admin_any_or_linguist_for_any_org($user_id),
            'user_task_limitation' => $taskDao->get_user_task_limitation($user_id),
            'linguist_payment_information' => $taskDao->get_linguist_payment_information($user_id),
            'countries' => $countryDao->getCountries(),
            'user_task_limitation_current_user' => $taskDao->get_user_task_limitation($loggedInUserId),
            'sent_contracts' => $userDao->get_sent_contracts($user_id),
            'user_invoices'  => $userDao->getUserInvoices($user_id),
            'moodle_datas'   => $userDao->get_moodle_data_for_user($user_id),
            'linguist_orgs_for_admin' => $linguist_orgs_for_admin,
            'get_user_type' => $taskDao->get_user_type($user_id),
            'user_verified' => $userDao->isUserVerified($user_id),
            'terms_accepted' => $userDao->terms_accepted($user_id),
        ));
        return UserRouteHandler::render("user/user-public-profile.tpl", $response);
    }

    public static function userPrintRequest(Request $request, Response $response, $args)
    {
        $user_id = (int)$args['user_id'];
        $request_type = (int)$args['request_type'];
        $userDao = new DAO\UserDao();
        $print_data = $userDao->get_print_request_by_user($user_id, $request_type);
        $print_data_val = [];
        foreach ($print_data as $key => $value) {
            $user_personal_info = $userDao->getUserPersonalInformation($print_data[$key]['request_by']);
            $firstName = $user_personal_info->firstName;
            array_push($print_data_val, [
                'date_of_request' => $print_data[$key]['date_of_request'],
                'request_by' => '<a href="/' . $print_data[$key]['request_by'] . '/profile" target="_blank">' . $firstName . '</a>',
                'word_count' => $print_data[$key]['word_count'],
                'hours_donated_for_cert' => $print_data[$key]['hours_donated_for_cert'],
                'valid_key' =>  $print_data[$key]['valid_key']
            ]);
        }
        echo json_encode($print_data_val);
        die();
    }

    public static function generatevolunteercertificate(Request $request, Response $response, $args)
    {
        require_once 'resources/TCPDF-main/examples/tcpdf_include.php';
        $valid_key = $args['valid_key'];
        $userDao = new DAO\UserDao();
        $print_data_by_key = $userDao->get_print_request_by_valid_key($valid_key); 
        $user_id = $print_data_by_key[0]['user_id'];
        $user = $userDao->getUser($user_id);
        $userinfo = $userDao->getUserPersonalInformation($user_id);
        $name = $userinfo->firstName . ' ' . $userinfo->lastName;
        $firstName = $userinfo->firstName;
        $lastName = $userinfo->lastName;
        $words_total = $print_data_by_key[0]['word_count'];
        $words_donated = $print_data_by_key[0]['words_donated'];
        $words_paid = $words_total - $words_donated;
        $hours_donated = $print_data_by_key[0]['hours_donated'];
        $hours_paid = $print_data_by_key[0]['hours_paid'];
        $word_words = [];
        if ($words_donated || $hours_donated) {
            $donated = [];
            if ($words_donated) $donated[] = "$words_donated words";
            if ($hours_donated) $donated[] = "$hours_donated hours";
            $word_words[] = implode(' and ', $donated) . ' in volunteer tasks';
        }
        if ($words_paid || $hours_paid) {
            $paid = [];
            if ($words_paid) $paid[] = "$words_paid words";
            if ($hours_paid) $paid[] = "$hours_paid hours";
            $word_words[] = implode(' and ', $paid) . ' in paid tasks';
        }
        $word_words = implode(' and ', $word_words);

        $hours_words = '';
        $hours_donated_for_cert = $print_data_by_key[0]['hours_donated_for_cert'];
        if ($hours_donated_for_cert) $hours_words = "In total, $firstName contributed $hours_donated_for_cert hours to TWB / CLEAR Global.";
        $user_tasks = $userDao->get_user_tasks($user_id, 1000000, 0);

        $languages = [];
        foreach ($user_tasks as $item) {
            if ($item['taskType'] == 29) continue;
            $languages[$item['sourceLanguageName'] . ' to ' . $item['targetLanguageName']] = $item['sourceLanguageName'] . ' to ' . $item['targetLanguageName'] . ', ';
        }
        asort($languages);
        $languages = UserRouteHandler::join_with_and($languages, ',', ', and');

        $createdtime = $user->getCreatedTime();
        $datetime = new \DateTime($createdtime);
        $since = $datetime->format('F') . ' ' . $datetime->format('Y');

        $pdf = new \TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
        $pdf->SetCreator(PDF_CREATOR);
        $pdf->SetAuthor('TWB Platform');
        $pdf->SetTitle("Volunteer Certificate - $name");
        $pdf->SetSubject('Generate Certificate');
        $pdf->SetKeywords('TWB Platform,Volunteer Certificate');
        $pdf->SetHeaderData(PDF_HEADER_LOGO, PDF_HEADER_LOGO_WIDTH, PDF_HEADER_TITLE . ' 001', PDF_HEADER_STRING, [0, 64, 255], [0, 64, 128]);
        $pdf->setFooterData([0, 64, 0], [0, 64, 128]);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);
        $pdf->SetMargins(PDF_MARGIN_LEFT, PDF_MARGIN_TOP, PDF_MARGIN_RIGHT);
        $pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
        $pdf->SetFooterMargin(PDF_MARGIN_FOOTER);
        $pdf->SetAutoPageBreak(TRUE, PDF_MARGIN_BOTTOM);
        $pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);

        if (@file_exists(dirname(__FILE__).'/lang/eng.php')) {
            require_once(dirname(__FILE__).'/lang/eng.php');
            $pdf->setLanguageArray($l);
        }

        $pdf->setFontSubsetting(true);
        $pdf->SetFont('dejavusans', '', 9, '', false);
        $pdf->AddPage('L');
        $pdf->SetLineStyle(['width' => 5, 'color' => [232, 153, 28]]);
        $pdf->Line(0, 0, $pdf->getPageWidth(), 0);
        $pdf->Line($pdf->getPageWidth(), 0, $pdf->getPageWidth(), $pdf->getPageHeight());
        $pdf->Line(0, $pdf->getPageHeight(), $pdf->getPageWidth(), $pdf->getPageHeight());
        $pdf->Line(0, 0, 0, $pdf->getPageHeight());

$html = <<<EOF
        <style>
        div.test {
            color: #000000;
            font-size: 13pt;
            border-style: solid solid solid solid;
            border-width: 8px 8px 8px 8px;
            border-color: #FFFFFF;
            text-align: center;
            margin: 50px auto;
        }
        .uppercase {
            text-transform: uppercase;
            font-weight:bold;
        }
        .footer {
            text-align: center;
            font-size: 11pt;
        }
        .footer-main {
            text-align:center;
        }
        </style>
        <table width="100%" cellspacing="0" cellpadding="55%">
        <tr valign="bottom">
              <td class="header1" rowspan="2" align="left" valign="middle"
                    width="33%"><br/><img width="240"  style="text-align:left;" alt="TWB logo"  class="clearlogo" src="/ui/img/cropped-TWB_Logo_horizontal_primary_RGB-1-1.png"></td>
              <td width="35%"></td>
              <td class="header1" rowspan="2" align="right" valign="middle"
                    width="25%"><br/><br/><img width="140"  style="text-align:right;" alt="CLEAR Global logo" data-src="/ui/img/CG_Logo_horizontal_primary_RGB.svg" class="clearlogo" src="/ui/img/CG_Logo_horizontal_primary_RGB.svg"></td>
        </tr></table>
        <div class="test">
        <br /><br />This is to certify that
        <br /><br /><br /><span class="uppercase">$name</span>
        <br /><br />is a volunteer with Translators without Borders (TWB) / CLEAR Global since $since.
        <br />$firstName has contributed $word_words providing language services for: $languages.
        <br />$hours_words
        <br /><br />Translators without Borders is part of CLEAR Global, a nonprofit helping people get vital information and be
        <br/>heard, whatever language they speak. We do this through language support, training, data, and technology.
        </div>
        <div class="footer-main">
        <img  src="/ui/img/aimee_sign.png" />
        </div>
        <hr style="height: 1px; border: 0px solid #D6D6D6; border-top-width: 1px;" />
        <div class="footer-main">
        <span>Aimee Ansari, CEO, CLEAR Global / TWB</span>
        </div>
EOF;
    $pdf->writeHTML($html, true, false, true, false, '');
    $pdf->Cell(20, 10, "Issued on " . date("d F Y"), 0, false, 'L', 0, '', 0, false, 'T', 'M');
    $pdf->Cell(0, 9, "Ref: $valid_key", 0, false, 'R', 0, '', 0, false, 'T', 'M' );
    $pdf->lastPage();

    $file_name = 'Certificate_' . $firstName . '_' .$lastName . '_' . date('Y-m-d') . '.pdf';
    $pdf->Output($file_name, 'I');
    exit;
    }

public static function downloadletter(Request $request, Response $response, $args)
{
        require_once 'resources/TCPDF-main/examples/tcpdf_custom.php';
        
        $valid_key = $args['valid_key'];
        $userDao = new DAO\UserDao();
        $projectDao = new DAO\ProjectDao();
        $print_data_by_key = $userDao->get_print_request_by_valid_key($valid_key); 
        $user_id = $print_data_by_key[0]['user_id'];
        $user = $userDao->getUser($user_id);
        $userinfo = $userDao->getUserPersonalInformation($user_id);
        $name = $userinfo->firstName . ' ' . $userinfo->lastName;
        $firstName = $userinfo->firstName;
        $firstName = $userinfo->firstName;
        $lastName = $userinfo->lastName;
        $words_total = $print_data_by_key[0]['word_count'];
        $words_donated = $print_data_by_key[0]['words_donated'];
        $words_paid = $words_total - $words_donated;
        $hours_donated = $print_data_by_key[0]['hours_donated'];
        $hours_paid = $print_data_by_key[0]['hours_paid'];
        $word_words = [];
        if ($words_donated || $hours_donated) {
            $donated = [];
            if ($words_donated) $donated[] = "$words_donated words";
            if ($hours_donated) $donated[] = "$hours_donated hours";
            $word_words[] = implode(' and ', $donated) . ' in volunteer tasks';
        }
        if ($words_paid || $hours_paid) {
            $paid = [];
            if ($words_paid) $paid[] = "$words_paid words";
            if ($hours_paid) $paid[] = "$hours_paid hours";
            $word_words[] = implode(' and ', $paid) . ' in paid tasks';
        }
        $word_words = implode(' and ', $word_words);

        $hours_words = '';
        $hours_donated_for_cert = $print_data_by_key[0]['hours_donated_for_cert'];
        if ($hours_donated_for_cert) $hours_words = "In total, $firstName contributed $hours_donated_for_cert hours to TWB / CLEAR Global. ";
        $user_tasks = $userDao->get_user_tasks($user_id, 1000000, 0);

        $languages = [];
        $types = [];
        foreach ($user_tasks as $item) {
            if ($item['taskType'] == 29) continue;
            $languages[$item['sourceLanguageName'] . ' to ' . $item['targetLanguageName']] = '<li>' . $item['sourceLanguageName'] . ' to ' . $item['targetLanguageName'] . ',</li>';
            $types[$item['taskType']] = Common\Enums\TaskTypeEnum::$enum_to_UI[$item['taskType']]['type_text'] . ', ';
        }
        asort($languages);
        ksort($types);
        $languages = UserRouteHandler::join_with_and($languages, '</li>', ' and</li>');
        $types = UserRouteHandler::join_with_and($types, ',', ', and');

        $orgs = [];
        foreach ($user_tasks as $item) {
            if ($item['taskType'] == 29) continue;
            $org_name = $projectDao->get_project_org_name($item['projectId']);
            $orgs[$org_name] = "<li>$org_name,</li>";
        }
        asort($orgs);
        $orgs = UserRouteHandler::join_with_and($orgs, '</li>', ' and</li>');

        $createdtime = $user->getCreatedTime();
        $datetime = new \DateTime($createdtime);
        $since = $datetime->format('F') . ' ' . $datetime->format('Y');
        $today = date('d F Y');
        $pageDimension = ['500,300'];

        $pdf = new \MYPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
        $pdf->SetCreator(PDF_CREATOR);
        $pdf->SetAuthor('TWB Platform');
        $pdf->SetTitle("Volunteer Letter - $name");
        $pdf->SetSubject('Generate Certificate');
        $pdf->SetKeywords('TWB Platform,Volunteer Certificate');
        $pdf->SetHeaderData(PDF_HEADER_LOGO, PDF_HEADER_LOGO_WIDTH, PDF_HEADER_TITLE . ' 001', PDF_HEADER_STRING, [0, 64, 255], [0, 64, 128]);
        $pdf->setFooterData([0, 64, 0], [0, 64, 128]);
        $pdf->setPrintHeader(true);
        $pdf->setPrintFooter(true);
        $pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);
        $pdf->SetMargins(PDF_MARGIN_LEFT, PDF_MARGIN_TOP, PDF_MARGIN_RIGHT);
        $pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
        $pdf->SetFooterMargin(60);
        $pdf->CustomKey = $valid_key;
        $pdf->SetAutoPageBreak(TRUE, 50);
        $pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);

        if (@file_exists(dirname(__FILE__).'/lang/eng.php')) {
            require_once(dirname(__FILE__).'/lang/eng.php');
            $pdf->setLanguageArray($l);
        }

        $pdf->setFontSubsetting(true);
        $pdf->SetFont('dejavusans', '', 8, '', false);
        $pdf->AddPage();
$html = <<<EOF
<style>
div.test {
    color: #000000;
    
    font-size: 12pt;
    border-style: solid solid solid solid;
    border-width: 8px 8px 8px 8px;
    border-color: #FFFFFF;
    text-align: center;
    
}
.uppercase {
    text-transform: uppercase;
    font-weight:bold;
}
.footer {
    text-align: right;
    font-size: 10pt;
}
.footer-clear{
    border: 0px solid #f89406;
    font-size:10pt; 
}
.footer-address{
    font-size:10pt; 
}
</style>

<div class="test">
<br/><br/><span style="text-align:left">$today</span>
<br/><br/><span style="text-align:left">This letter is to confirm that $name is a volunteer with Translators without Borders (TWB) / CLEAR Global. </span>
<br/><br/><span style="text-align:left">Since $firstName joined in $since, $firstName has contributed $word_words by completing $types tasks. $hours_words$firstName has delivered work in the following language combination[s]:
<ul>$languages</ul>
Thereby, $firstName has provided linguistic support to the following nonprofit partners:
<ul>
$orgs
</ul>
</div>
EOF;

        $pdf->writeHTML($html, true, false, true, false, '');
        $pdf->lastPage();
        $file_name = 'Reference_' . $firstName . '_' .$lastName . '_'. date('Y-m-d') . '.pdf';
        $pdf->Output($file_name, 'I');
        exit;
    }

    public static function download_certificate(Request $request, Response $response, $args)
    {
        $type = (int)$args['type'];

        $userDao = new DAO\UserDao();
        $user_id = Common\Lib\UserSession::getCurrentUserID();

        if ($userDao->get_points_for_badges($user_id)['recognition_points'] < ($type ? 15000 : 5000)) exit;

        $userDao->insert_print_request($user_id, $type, $user_id);
        $args['valid_key'] = $userDao->get_print_request_by_user($user_id, $type)[0]['valid_key'];
        if ($type) self::downloadletter($request, $response, $args);
        else       self::generatevolunteercertificate($request, $response, $args);
    }

    public static function join_with_and($array, $sub, $with) {
        $n = count($array);
        if ($n > 1) $array[array_keys($array)[$n - 2]] = str_replace(       $sub,    $with, $array[array_keys($array)[$n - 2]]);
        if ($n)     $array[array_keys($array)[$n - 1]] = str_replace([', ', ','], ['', ''], $array[array_keys($array)[$n - 1]]);
        return implode('', $array);
    }

    public static function profile_shared_with_key(Request $request, Response $response, $args)
    {
        global $app, $template_data;
        $key = $args['key'];

        $key = hex2bin($key);
        $iv = substr($key, -16);
        $encrypted = substr($key, 0, -18);
        $user_id = (int)openssl_decrypt($encrypted, 'aes-256-cbc', base64_decode(Common\Lib\Settings::get('badge.key')), 0, $iv);
        $user_id -= 999999; // Ensure we don't use identical key to word count badge

        $userDao = new DAO\UserDao();

        $user = $userDao->getUser($user_id);
        $userPersonalInfo = $userDao->getUserPersonalInformation($user_id);
        $userQualifiedPairs = $userDao->getUserQualifiedPairs($user_id);

        $template_data = array_merge($template_data, array(
            'current_page' => 'user-profile',
            'this_user' => $user,
            'userPersonalInfo' => $userPersonalInfo,
            'userQualifiedPairs' => $userQualifiedPairs,
            'user_has_strategic_languages' => 0,
            'user_badges'            => $userDao->get_points_for_badges($user_id),
            'user_badge_name'        => wordwrap($userPersonalInfo->getFirstName() . ' ' . $userPersonalInfo->getLastName(), 20, '\n'),
            'roles'                  => 0,
            'private_access'         => 0,
            'receive_credit'         => 1,
            'no_header'              => 1,
            'url_list'               => $userDao->getURLList($user_id),
            'expertise_list'         => $userDao->getExpertiseList($user_id),
            'capability_list'        => $userDao->getCapabilityList($user_id),
            'supported_ngos'         => $userDao->supported_ngos($user_id),
            'supported_ngos_paid'    => [],
            'quality_score'          => $userDao->quality_score($user_id),
            'certifications'         => $userDao->getUserCertifications($user_id),
            'show_create_memsource_user' => 0,
            'moodle_datas' => $userDao->get_moodle_data_for_user($user_id),
        ));

        return UserRouteHandler::render('user/user-public-profile.tpl', $response);
    }

    public static function badge_shared_with_key(Request $request, Response $response, $args)
    {
        $key = $args['key'];

        $key = hex2bin($key);
        $iv = substr($key, -16);
        $encrypted = substr($key, 0, -18);
        $user_id = (int)openssl_decrypt($encrypted, 'aes-256-cbc', base64_decode(Common\Lib\Settings::get('badge.key')), 0, $iv);
        if ($user_id > 0) {
            $badge_title = 'WORDS DONATED';
        } else {
            $badge_title = 'HOURS DONATED';
            $user_id = -$user_id;
        }
        $userDao = new DAO\UserDao();
        $user_badges = $userDao->get_points_for_badges($user_id);
        if ($badge_title == 'WORDS DONATED') {
            $badge_quantity = $user_badges['words_donated'];
        } else {
            $badge_quantity = $user_badges['hours_donated'];
        }

        header('Content-type: image/png');
        header('X-Frame-Options: ALLOWALL');
        header('Expires: ' . gmdate('D, d M Y H:i:s \G\M\T', time() + (20*60*60)));

        $logo = imagecreatefrompng('/repo/SOLAS-Match/ui/img/badge.png');
        $size = 60;
        $angle = 0;
        $left = 50;
        $top = 740;
        $color = imagecolorallocate($logo, 232, 153, 28);
        $font_path = '/repo/SOLAS-Match/ui/img/font.ttf';
        imagettftext($logo, $size, $angle, $left, $top, $color, $font_path, $badge_quantity);
        $left = 50;
        $top = 840;
        $color = imagecolorallocate($logo, 0, 0, 0);
        imagettftext($logo, $size, $angle, $left, $top, $color, $font_path, $badge_title);
        $size = 70;
        $left = 50;
        $top = 522;
        $color = imagecolorallocate($logo, 0, 0, 0);
        imagettftext($logo, $size, $angle, $left, $top, $color, $font_path, mb_strtoupper(wordwrap($user_badges['name'], 20, "\n")));

        imagepng($logo);
        imagedestroy($logo);
        die;
    }

    public function editTaskStreamNotification(Request $request, Response $response, $args)
    {
        global $app, $template_data;
        $userId = (int)$args['user_id'];

        $userDao = new DAO\UserDao();
        $taskDao = new DAO\TaskDao();
        if ($taskDao->get_user_task_limitation(Common\Lib\UserSession::getCurrentUserID())['limit_profile_changes']) return $response->withStatus(302)->withHeader('Location', $app->getRouteCollector()->getRouteParser()->urlFor("user-public-profile", array("user_id" => $userId)));

        $sesskey = Common\Lib\UserSession::getCSRFKey();

        $user = $userDao->getUser($userId);

        if ($request->getMethod() === 'POST') {
            $post = $request->getParsedBody();
            if ($fail_CSRF = Common\Lib\UserSession::checkCSRFKey($post, 'editTaskStreamNotification')) return $response->withStatus(302)->withHeader('Location', $fail_CSRF);

            if (isset($post['interval'])) {
                $success = false;
                if ($post['interval'] == 0) {
                    $success = $userDao->removeTaskStreamNotification($userId);
                } else {
                    $notifData = new Common\Protobufs\Models\UserTaskStreamNotification();
                    $notifData->setUserId($userId);
                    $notifData->setInterval($post['interval']);
                    $notifData->setStrict(true);
                    $success = $userDao->requestTaskStreamNotification($notifData);
                }

                UserRouteHandler::flash("success", Lib\Localisation::getTranslation('user_public_profile_17'));
                return $response->withStatus(302)->withHeader('Location', $app->getRouteCollector()->getRouteParser()->urlFor("user-public-profile", array("user_id" => $userId)));
            }
        }

        $notifData = $userDao->getUserTaskStreamNotification($userId);
        $interval = null;
        $lastSent = null;
        if ($notifData) {
            $interval = $notifData->getInterval();
            switch ($interval) {
                case Common\Enums\NotificationIntervalEnum::DAILY:
                    $interval = "daily";
                    break;
                case Common\Enums\NotificationIntervalEnum::WEEKLY:
                    $interval = "weekly";
                    break;
                case Common\Enums\NotificationIntervalEnum::MONTHLY:
                    $interval = "monthly";
                    break;
            }

            if ($notifData->getLastSent() != null) {
                $lastSent = date(Common\Lib\Settings::get("ui.date_format"), strtotime($notifData->getLastSent()));
            }

            $strict = $notifData->getStrict();

            $template_data = array_merge($template_data, array(
                "interval"  => $interval,
                "intervalId" => $notifData->getInterval(),
                "lastSent"  => $lastSent,
                'strict'    => $strict
            ));
        }

        $template_data = array_merge($template_data, array(
            'sesskey' => $sesskey,
            "user" => $user
        ));

        return UserRouteHandler::render("user/user.task-stream-notification-edit.tpl", $response);
    }

    public function userTaskReviews(Request $request, Response $response, $args)
    {
        global $app, $template_data;
        $taskId = (int)$args['task_id'];

        $taskDao = new DAO\TaskDao();
        $projectDao = new DAO\ProjectDao();
        $adminDao = new DAO\AdminDao();

        $loggedInUserId = Common\Lib\UserSession::getCurrentUserID();
        $task = $taskDao->getTask($taskId);
        $project = $projectDao->getProject($task->getProjectId());
        $roles = $adminDao->get_roles($loggedInUserId, $project->getOrganisationId());

        $sesskey = Common\Lib\UserSession::getCSRFKey();
        if (($roles & (SITE_ADMIN | PROJECT_OFFICER | COMMUNITY_OFFICER | NGO_ADMIN | NGO_PROJECT_OFFICER)) && $request->getMethod() === 'POST') {
            $post = $request->getParsedBody();
            if ($fail_CSRF = Common\Lib\UserSession::checkCSRFKey($post, 'userTaskReviews')) return $response->withStatus(302)->withHeader('Location', $fail_CSRF);
            if (!empty($post['user_id'])) $taskDao->delete_review($taskId, $post['user_id']);
        }

        $task = $taskDao->getTask($taskId);
        $reviews = $taskDao->getTaskReviews($taskId);

        $extra_scripts = "";
        $extra_scripts .= "<link rel=\"stylesheet\" href=\"{$app->getRouteCollector()->getRouteParser()->urlFor("home")}ui/js/RateIt/src/rateit.css\"/>";
        $extra_scripts .= "<script>" . file_get_contents(__DIR__ . "/../js/RateIt/src/jquery.rateit.min.js") . "</script>";

        $template_data = array_merge($template_data, array(
            'task'          => $task,
            'reviews'       => $reviews,
            'roles'         => $roles,
            'sesskey'       => $sesskey,
            'extra_scripts' => $extra_scripts
        ));

        return UserRouteHandler::render("user/user.task-reviews.tpl", $response);
    }

    public function docusign_redirect_uri()
    {
        die;
    }

    public function docusign_hook(Request $request)
    {
        $userDao = new DAO\UserDao();

        $body = (string)$request->getBody();
        $docusign_hook = json_decode($body, 1);
        if (!empty($docusign_hook['data']['envelopeId']) && !empty($docusign_hook['event']) && ($docusign_hook['event'] == 'envelope-completed' || (!empty($docusign_hook['data']['recipientId']) && $docusign_hook['data']['recipientId'] == 1)))
            $userDao->update_sent_contract($docusign_hook['event'], $docusign_hook['data']['envelopeId']);
        die;
    }

    public function getInvoice(Request $request, Response $response, $args)
    {
        [$filename, $file] = $this->get_invoice_pdf((int)$args['invoice_number']);
        $response->getBody()->write($file);
        return $response->withHeader('Content-Type', 'application/pdf')->withHeader('Content-Disposition', 'inline; filename="' . $filename . '"');
    }

    public function get_invoice_pdf($invoice_number)
    {
        require_once 'resources/TCPDF-main/examples/tcpdf_include.php';
       
        $userDao = new DAO\UserDao();
        $adminDao = new DAO\AdminDao();

        $rows = $userDao->getInvoice($invoice_number);
        if (empty($rows)) return ['none.pdf', 'Not Found'];
        $invoice = $rows[0];

        $user_id = Common\Lib\UserSession::getCurrentUserID();
        $roles = $adminDao->get_roles($user_id);
        if (!(($user_id == $invoice['linguist_id']) || ($roles & (SITE_ADMIN | PROJECT_OFFICER | COMMUNITY_OFFICER | FINANCE)))) return ['none.pdf', 'Not Allowed'];

        $invoice_number = 'TWB-' . str_pad($invoice_number, 4, '0', STR_PAD_LEFT);

        $name = $invoice['linguist_name'];
        if (!empty($invoice['linguist_t_code'])) $name .= " ({$invoice['linguist_t_code']})";

        $status = $invoice['status'];
        $paid = $status&2 ? 'PAID' : '';
        $draft_message = $status == 1 ? 'After review, please download and send invoice to <a href="mailto:linguistinvoices@clearglobal.org?subject=' . rawurlencode('Invoice to Clear Global') . '" target="_blank">linguistinvoices@clearglobal.org</a>' : '';
        if ($status&4) $paid = 'BOUNCED';

        $email = $invoice['email'];
        $country = $invoice['country'];
        $date = date("Y-m-d" , strtotime($invoice['invoice_date']));
        $paid_date = date("Y-m-d" , strtotime($invoice['invoice_paid_date']));
        $amount = '$' . round($invoice['amount'], 2);

        $header = array('S/N', 'Description', 'PO', 'Quantity', 'Unit Price','Amount');

        $pdf = new \TCPDF('P', PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
        $pdf->SetCreator(PDF_CREATOR);
        $pdf->SetAuthor('TWB Platform');
        $pdf->SetTitle("Invoice");
        $pdf->SetSubject('Generate Linguist Invoice');
        $pdf->SetKeywords('TWB Platform,Linguist Invoice');
        $pdf->SetHeaderData(PDF_HEADER_LOGO, PDF_HEADER_LOGO_WIDTH, PDF_HEADER_TITLE . ' 001', PDF_HEADER_STRING, [0, 64, 255], [0, 64, 128]);
        $pdf->setFooterData([0, 64, 0], [0, 64, 128]);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);
        $pdf->SetMargins(PDF_MARGIN_LEFT, PDF_MARGIN_TOP, PDF_MARGIN_RIGHT);
        $pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
        $pdf->SetFooterMargin(PDF_MARGIN_FOOTER);
        $pdf->SetAutoPageBreak(TRUE, PDF_MARGIN_BOTTOM);
        $pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);
        $pdf->setFontSubsetting(true);
        $pdf->SetFont('dejavusans', '', 9, '', false);
        $pdf->AddPage('P');
        $pdf->SetLineStyle(['width' => 5, 'color' => [232, 153, 28]]);
        $pdf->Line(0, 0, $pdf->getPageWidth(), 0);
        $pdf->Line($pdf->getPageWidth(), 0, $pdf->getPageWidth(), $pdf->getPageHeight());
        $pdf->Line(0, $pdf->getPageHeight(), $pdf->getPageWidth(), $pdf->getPageHeight());
        $pdf->Line(0, 0, 0, $pdf->getPageHeight());
$html = <<<EOF
        <table width="100%" cellspacing="0" cellpadding="55%">
        <tr valign="bottom">
            <td class="header1" rowspan="2" align="left" valign="middle" width="55%">$draft_message</td>
            <td width="10%"></td>
            <td class="header1" rowspan="2" align="left" valign="middle" width="35%">
                <div style="font-weight:bold; float:left ; font-size:26px; text-transform:uppercase">INVOICE</div>
            </td>
        </tr>
        <br/>
        <br/>
        </table>
EOF;

$badge = <<<EOF
        <table width="100%" cellspacing="0" cellpadding="55%">
        <tr valign="bottom">
            <td class="header1" rowspan="2" align="left" valign="middle" width="33%"></td>
            <td width="35%"></td>
            <td class="header1" rowspan="2" align="left" valign="middle" width="25%">
                <div style="font-size: 12px; font-weight:bold ; border: 1px solid red; color:red; width: 20px; height: 50px; display: inline-block; padding: 5px; border-radius: 5px; text-align:left ;">
                    $paid ($paid_date)
                </div>
                <br/>
            </td>
        </tr>
        </table>
EOF;
    $pdf->writeHTML($html, true, false, true, false, '');
    if ($paid) $pdf->writeHTML($badge, true, false, true, false, '');
    $html1 = <<<EOF
<table width="100%" cellspacing="0" cellpadding="5%">  <tr valign="bottom">
        <td class="header1" rowspan="2" align="left" valign="middle" width="33%">
            <div><span style="font-weight:bold;">From</span><br/>$name<br/>$email<br/>$country<br/></div>
        </td>
        <td width="35%"></td>
        <td class="header1" rowspan="2" align="left" valign="middle" width="33%">  <div>Invoice No: $invoice_number<br/>$date</div>
            <br/><br/>
        </td>
    </tr>
</table>
<div style="margin-top:20px;">
    <br/>
    <div><span style="font-weight:bold;">To</span><br/>CLEAR Global Inc.<br/>9169 W State St #83714<br/>+1 (203) 794-6698</div>
</div>
<br/>
EOF;
    $pdf->writeHTML($html1, true, false, true, false, '');
        $tbl = <<<EOF
        <table border="1" cellpadding="2" cellspacing="2">
        <thead>
        <tr style="background-color:#FAFAFA;color:black;">
        <td width="30" align="center"><b>S/N</b></td>
        <td width="250" style="padding-right:10px;"><b>Description</b></td>
        <td width="80" align="center"><b>PO</b></td>
        <td width="80" align="center"> <b>Quantity</b></td>
        <td width="80" align="center"><b>Unit Price</b></td>
        <td width="80" align="center"><b>Amount</b></td>
        </tr>
        </thead>
        EOF;

foreach ($rows as $index => $row) {
    $purchase_order = $row['purchase_order'];
    if (!empty($row['purchase_requisition'])) $purchase_order .= " ({$row['purchase_requisition']})";
    $deal_id = $row['deal_id'];
    if (!empty($row['project_t_code'])) $deal_id .= " ({$row['project_t_code']})";
    $description = "{$row['title']} ({$row['task_id']})";
    $type = $row['type_text'];
    $language = $row['language_pair_name'];
    $project = $row['project_title'];
    $org = $row['name'];
    $row_amount = '$' . round($row['row_amount'], 2);
    $unit = $row['pricing_and_recognition_unit_text_hours'];
    $unit_rate = '$' . $row['unit_rate'];
    $quantity = round($row['quantity'], 2);
    $number = $index + 1;

    $tbl .= <<<EOF
    <tr>
    <td width="30" align="center"><b>$number</b></td>
    <td width="250"  style="padding-right:10px; padding-top:10px;">$description<br /><span style="font-weight:bold;">$project</span><br />$org<br />$language<br />$type</td>
    <td width="80" align="center">$purchase_order<br /><br />$deal_id</td>
    <td width="80" align="center"> $quantity $unit</td>
    <td width="80" align="center">$unit_rate</td>
    <td align="center" width="80">$row_amount</td>
    </tr>
    EOF;
}
    $tbl .= <<<EOF
    <tr>
    <td colspan="5" style="font-weight:bold;"> Total</td>
    <td width="80" align="center"> $amount</td>
    </tr>
    </table>
    EOF;
    $pdf->writeHTML($tbl, true, false, false, false, '');
    $pdf->lastPage();

    return [$invoice['filename'], $pdf->Output($invoice['filename'], 'S')];
    }

    public function content_item(Request $request, Response $response, $args)
    {
        global $app, $template_data;
        $userDao = new DAO\UserDao();
        $projectDao = new DAO\ProjectDao();
        $orgDao = new DAO\OrganisationDao();
        $adminDao = new DAO\AdminDao();

        $content_id = !empty($args['content_id']) ? (int)$args['content_id'] : 0;
        $org_id = !empty($args['org_id']) ? (int)$args['org_id'] : 0;

        $sesskey = Common\Lib\UserSession::getCSRFKey();

        if ($request->getMethod() === 'POST') {
            $post = $request->getParsedBody();
            if ($fail_CSRF = Common\Lib\UserSession::checkCSRFKey($post, 'content_item')) return $response->withStatus(302)->withHeader('Location', $fail_CSRF);
            $size = 0;
            for ($i = 0; $i < 20; $i++) {
                if (!empty($_FILES['image']['size'][$i]))       $size += $_FILES['image']['size'][$i];
                if (!empty($_FILES['attachments']['size'][$i])) $size += $_FILES['attachments']['size'][$i];
            }
            if ($size > 10000000) {
                UserRouteHandler::flash('error', 'Total file size must be less than 10MB.');
                if ($org_id) return $response->withStatus(302)->withHeader('Location', $app->getRouteCollector()->getRouteParser()->urlFor('content_items_org', ['org_id' => $org_id]));
                else         return $response->withStatus(302)->withHeader('Location', $app->getRouteCollector()->getRouteParser()->urlFor('content_items'));
            }
            if (empty($post['content_id'])) $post['content_id'] = null;
            if (empty($post['scope'])) $post['scope'] = $post['type'];
            if (empty($post['highlight'])) $post['highlight'] = 0;
            if (empty($post['title'])) $post['title'] = '';
            if (empty($post['snippet'])) $post['snippet'] = '';
            if (empty($post['body'])) $post['body'] = '';
            if (empty($post['external_link'])) $post['external_link'] = '';
            $admin_id = Common\Lib\UserSession::getCurrentUserID();

            if (empty($post['languages'])) {
                $language_code_target_JSON = '[]';
                $language_pair_target_JSON = '[]';
            } else {
                $langs = [];
                $pairs = [];
                foreach ($post['languages'] as $codes) {
                    [$kp_language, $x] = $projectDao->convert_selection_to_language_country($codes);
                    $langs[] = "\"$kp_language\"";
                    $pairs[] = "\"$codes\"";
                }
                $language_code_target_JSON = '[' . implode(',', $langs) . ']';
                $language_pair_target_JSON = '[' . implode(',', $pairs) . ']';
            }
            if (empty($post['services'])) $selected_service_JSON = '[]';
            else                          $selected_service_JSON = '[' . implode(',', $post['services']) . ']';
            $content_id = $userDao->insert_update_content_item($post['content_id'], $post['type'], $post['scope'], $post['highlight'], $post['published'], $post['sorting_order'], $post['title'], $post['snippet'], $post['body'], $language_code_target_JSON, $language_pair_target_JSON, $selected_service_JSON, $post['external_link'], $org_id, $admin_id);

            for ($i = 0; $i < 20; $i++) {
                if (!empty($_FILES['image']['name'][$i]) && empty($_FILES['image']['error'][$i]) && !empty($_FILES['image']['tmp_name'][$i]) && (($data = file_get_contents($_FILES['image']['tmp_name'][$i])) !== false)) {
                  if (in_array($_FILES['image']['type'][$i], ['image/jpeg', 'image/png', 'image/webp'])) {
                    list($width, $height) = getimagesize($_FILES['image']['tmp_name'][$i]);
                    $ratio = min(702/$width, 468/$height);
                    $new_width  = floor($width*$ratio);
                    $new_height = floor($height*$ratio);
                    $img = imagecreatefromjpeg($_FILES['image']['tmp_name'][$i]);
                    $tci = imagecreatetruecolor($new_width, $new_height);
                    if (!empty($img) && $tci !== false) {
                        if (imagecopyresampled($tci, $img, 0, 0, 0, 0, $new_width, $new_height, $width, $height)) imagejpeg($tci, $_FILES['image']['tmp_name'][$i], 100);
                    }
                    if (($data = file_get_contents($_FILES['image']['tmp_name'][$i])) !== false) $userDao->add_content_item_attachment($content_id, 1, $_FILES['image']['name'][$i], $_FILES['image']['type'][$i], $data, $admin_id);
                  }
                }
                if (!empty($_FILES['attachments']['name'][$i]) && empty($_FILES['attachments']['error'][$i]) && !empty($_FILES['attachments']['tmp_name'][$i]) && (($data = file_get_contents($_FILES['attachments']['tmp_name'][$i])) !== false)) {
                    $userDao->add_content_item_attachment($content_id, 0, $_FILES['attachments']['name'][$i], $_FILES['attachments']['type'][$i], $data, $admin_id);
                }
            }
            if (!empty($post['previous_images']))      foreach ($post['previous_images']      as $sorting_order) $userDao->remove_content_item_attachment($content_id, 1, $sorting_order);
            if (!empty($post['previous_attachments'])) foreach ($post['previous_attachments'] as $sorting_order) $userDao->remove_content_item_attachment($content_id, 0, $sorting_order);

            if ($org_id) {
                $previous_projects = [];
                $projects = $userDao->get_content_items($content_id, null, null, null, null, null, null, null, null, null);
                foreach ($projects as $row) if ($row['project_id']) $previous_projects[$row['project_id']] = $row['project_id'];

                if (!empty($post['projects'])) {
                    foreach ($post['projects'] as $project_id) {
                        if (empty($previous_projects[$project_id])) $userDao->add_content_item_to_project($project_id, $content_id);
                        else unset($previous_projects[$project_id]);
                    }
                }
                foreach ($previous_projects as $project_id) $userDao->remove_content_item_from_project($project_id, $content_id);

                return $response->withStatus(302)->withHeader('Location', $app->getRouteCollector()->getRouteParser()->urlFor('content_items_org', ['org_id' => $org_id]));
            }
            return $response->withStatus(302)->withHeader('Location', $app->getRouteCollector()->getRouteParser()->urlFor('content_items'));
        }

        if ($content_id) {
            $content = $userDao->get_content_items($content_id, null, null, null, null, null, null, null, null, 0);
            $projects = $userDao->get_content_items($content_id, null, null, null, null, null, null, null, null, null);

            if (empty($content)) {
                UserRouteHandler::flash('error', 'Content not found.');
                return $response->withStatus(302)->withHeader('Location', $app->getRouteCollector()->getRouteParser()->urlFor('home'));
            }
            if ($org_id && $org_id != $content[0]['owner_org_id']) {
                UserRouteHandler::flash('error', 'You can only edit content for the specified organisation.');
                return $response->withStatus(302)->withHeader('Location', $app->getRouteCollector()->getRouteParser()->urlFor('home'));
            }
            if (!$org_id && $content[0]['owner_org_id']) $org_id = $content[0]['owner_org_id'];
        } else {
            $content = [];
            $projects = [];
        }

        $template_data = array_merge($template_data, [
            'content' => $content,
            'projects' => $projects,
            'org_id' => $org_id,
            'org' => $org_id ? $orgDao->getOrganisation($org_id) : 0,
            'project_selection' => $projectDao->get_all_projects($org_id),
            'language_selection' => $projectDao->generate_language_selection(),
            'service_selection' => $userDao->get_user_services(0),
            'previous_images' => $content_id ? $userDao->get_content_item_attachments($content_id, 1, null) : [],
            'previous_attachments' => $content_id ? $userDao->get_content_item_attachments($content_id, 0, null) : [],
            'sesskey' => $sesskey,
        ]);

        return UserRouteHandler::render('user/insert_update_content_item.tpl', $response);
    }

    public static function download_attachment(Request $request, Response $response, $args)
    {
        $userDao = new DAO\UserDao();

        $attachments = $userDao->get_content_item_attachments((int)$args['content_id'], (int)$args['is_image'], (int)$args['sorting_order']);
        if (empty($attachments)) return $response;

        header('Content-type: ' . $attachments[0]['mimetype']);
        header('Content-Disposition: attachment; filename="' . trim($attachments[0]['filename'], '"') . '"');
        header('Content-length: ' . strlen($attachments[0]['attachment']));
        header('X-Frame-Options: ALLOWALL');
        header('Pragma: no-cache');
        header('Cache-control: no-cache, must-revalidate, no-transform');
        echo $attachments[0]['attachment'];
        die;
    }

    public function content_items(Request $request, Response $response, $args)
    {
        global $template_data;
        $userDao = new DAO\UserDao();

        $org_id = !empty($args['org_id']) ? (int)$args['org_id'] : 0;

        $template_data = array_merge($template_data, ['items' => $userDao->get_all_content_items($org_id), 'org_id' => $org_id]);
        return UserRouteHandler::render('user/content_items.tpl', $response);
    }

    public function content_list(Request $request, Response $response, $args)
    {
        global $app, $template_data;

        $userDao = new DAO\UserDao();

        $news = $userDao->get_content_items(null, (int)$args['type'], null, null, 1, null, null, null, 0, 0);
        $images = [];
        foreach ($news as $new) {
            if ($new['number_images']) {
                $result = $userDao->get_content_item_attachments($new['id'], 1, null);
                if ($result) $images[$new['id']] = base64_encode($result[0]['attachment']);
            }
        }

        $extra_scripts  = "<script type=\"text/javascript\" src=\"{$app->getRouteCollector()->getRouteParser()->urlFor("home")}ui/js/Parameters.js\"></script>";
        $extra_scripts .= "<script type=\"text/javascript\" src=\"{$app->getRouteCollector()->getRouteParser()->urlFor("home")}ui/js/Home5.js\" async></script>";
        $extra_styles = "<link rel=\"stylesheet\" href=\"{$app->getRouteCollector()->getRouteParser()->urlFor("home")}resources/css/home_styles3.css\" />";

        $template_data = array_merge($template_data, [
            'siteLocation'  => Common\Lib\Settings::get('site.location'),
            'extra_scripts' => $extra_scripts,
            'extra_styles'  => $extra_styles,
            'news'   => $news,
            'images' => $images,
            'type'   => (int)$args['type'],
            'sesskey' => Common\Lib\UserSession::getCSRFKey(),
            ]);

        return UserRouteHandler::render('content_list.tpl', $response);
    }

    public function content_display(Request $request, Response $response, $args)
    {
        global $app, $template_data;

        $userDao = new DAO\UserDao();
        $adminDao = new DAO\AdminDao();

        $new = $userDao->get_content_items((int)$args['item_id'], null, null, null, ($adminDao->get_roles(Common\Lib\UserSession::getCurrentUserID())&(SITE_ADMIN | PROJECT_OFFICER | COMMUNITY_OFFICER)) ? null : 1, null, null, null, 0, 0);
        if (!empty($new)) $new = $new[0]; else $new = [];
        $image = '';
        if (!empty($new['number_images'])) {
            $result = $userDao->get_content_item_attachments($new['id'], 1, null);
            if ($result) $image = base64_encode($result[0]['attachment']);
        }

        $userDao->increment_content_item_views((int)$args['item_id']);

        $extra_scripts  = "<script type=\"text/javascript\" src=\"{$app->getRouteCollector()->getRouteParser()->urlFor("home")}ui/js/Parameters.js\"></script>";
        $extra_scripts .= "<script type=\"text/javascript\" src=\"{$app->getRouteCollector()->getRouteParser()->urlFor("home")}ui/js/Home5.js\" async></script>";
        $extra_styles = "<link rel=\"stylesheet\" href=\"{$app->getRouteCollector()->getRouteParser()->urlFor("home")}resources/css/home_styles3.css\" />";

        $template_data = array_merge($template_data, [
            'siteLocation'  => Common\Lib\Settings::get('site.location'),
            'extra_scripts' => $extra_scripts,
            'extra_styles'  => $extra_styles,
            'new'   => $new,
            'image' => $image,
            ]);

        return UserRouteHandler::render('content_display.tpl', $response);
    }

    public function content_item_increment_views(Request $request, Response $response, $args)
    {
        $userDao = new DAO\UserDao();

        $result = 1;
        if (Common\Lib\UserSession::checkCSRFKey($request->getParsedBody(), 'content_item_increment_views')) $result = 0;
        if ($result) $userDao->increment_content_item_views((int)$args['id']);
        $results = json_encode(['result'=> $result]);
        $response->getBody()->write($results);
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function content_item_increment_views_t(Request $request, Response $response, $args)
    {
        $userDao = new DAO\UserDao();

        if ($_SERVER['HTTP_TWBKEY'] == Common\Lib\Settings::get('tarjimly.twb_key')) $userDao->increment_content_item_views((int)$args['id']);
        $response->getBody()->write(json_encode(['result' => 1]));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function content_list_t(Request $request, Response $response, $args)
    {
        $type = (int)$args['type'];

        $userDao = new DAO\UserDao();

        if ($data = self::t_validate_user()) {
            $news = $userDao->get_content_items(null, $type, null, null, 1, null, null, null, 0, 0);
            foreach ($news as $i => $new) {
                if ($new['number_images']) {
                    $result = $userDao->get_content_item_attachments($new['id'], 1, null);
                    if ($result) $news[$i]['image'] = base64_encode($result[0]['attachment']);
                }
            }
            $data['news'] = $news;
            $data['type'] = $type;
        }
        $response->getBody()->write(json_encode($data));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function content_display_t(Request $request, Response $response, $args)
    {
        $item_id = (int)$args['item_id'];

        $userDao = new DAO\UserDao();
        $adminDao = new DAO\AdminDao();

        if ($data = self::t_validate_user()) {
            $news = $userDao->get_content_items($item_id, null, null, null, ($adminDao->get_roles($_SERVER['HTTP_TWBID'])&(SITE_ADMIN | PROJECT_OFFICER | COMMUNITY_OFFICER)) ? null : 1, null, null, null, 0, 0);
            if (!empty($news)) $news = $news[0]; else $news = [];
            if (!empty($news['number_images'])) {
                $result = $userDao->get_content_item_attachments($news['id'], 1, null);
                if ($result) $news['image'] = base64_encode($result[0]['attachment']);
            }
            $userDao->increment_content_item_views($item_id);
            $data['news'] = $news;
        }
        $response->getBody()->write(json_encode($data));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public static function t_validate_user()
    {
        $adminDao = new DAO\AdminDao();

        if ($_SERVER['HTTP_TWBKEY'] == Common\Lib\Settings::get('tarjimly.twb_key')) {
            $user_id = $_SERVER['HTTP_TWBID'];
            $result = LibAPI\PDOWrapper::call('getUser', "$user_id,null,null,null,null,null,null,null,null");
            $user = $result[0];
            unset($user['password'], $user[3], $user['nonce'], $user[9]);
            $ngo_orgs = ($orgs = $adminDao->get_orgs_if_ngo($user_id)) ? $orgs : [];
            return ['user' => $user, 'ngo_orgs' => $ngo_orgs];
        }
        return [];
    }

    public function t_private(Request $request, Response $response, $args)
    {
        $org_id = (int)$args['org_id'];

        if ($data = UserRouteHandler::t_validate($org_id)) {
            $result = LibAPI\PDOWrapper::call('getOrg', "$org_id,null,null,null,null,null,null,null,null");
            $org = $result[0];

            $org['facebook'] = $org['address'];
            $org['linkedin'] = $org['city'];
            $org['twitter'] = $org['regionalFocus'];

            if ($request->getMethod() === 'POST') {
                $post = $request->getParsedBody();
                if (!empty($post['name']) && !empty($post['biography']) && !empty($post['email']) && Lib\Validator::validateEmail($post['email'])) {
                    $post['name'] = mb_substr(str_replace(['<', '>', '"', '&'], ' ', $post['name']), 0, 128);
                    $post['homepage'] = mb_substr($post['homepage'], 0, 120);
                    $post['facebook'] = mb_substr($post['facebook'], 0, 120);
                    $post['linkedin'] = mb_substr($post['linkedin'], 0, 120);
                    $post['twitter'] = mb_substr($post['twitter'], 0, 120);
                    LibAPI\PDOWrapper::call('organisationInsertAndUpdate', "$org_id," .
                        LibAPI\PDOWrapper::cleanseWrapStr(Lib\Validator::validateURL($post['homepage']) ? Lib\Validator::addhttp($post['homepage']) : '') . ',' .
                        LibAPI\PDOWrapper::cleanseWrapStr($post['name']) . ',' .
                        LibAPI\PDOWrapper::cleanseWrapStr(mb_substr($post['biography'], 0, 4096)) . ',' .
                        LibAPI\PDOWrapper::cleanseWrapStr(mb_substr($post['email'], 0, 128)) . ',' .
                        LibAPI\PDOWrapper::cleanseWrapStr(Lib\Validator::validateURL($post['facebook']) ? Lib\Validator::addhttp($post['facebook']) : '') . ',' .
                        LibAPI\PDOWrapper::cleanseWrapStr(Lib\Validator::validateURL($post['linkedin']) ? Lib\Validator::addhttp($post['linkedin']) : '') . ',' .
                        LibAPI\PDOWrapper::cleanseWrapStr(mb_substr($post['country'], 0, 128)) . ',' .
                        LibAPI\PDOWrapper::cleanseWrapStr(Lib\Validator::validateURL($post['twitter']) ? Lib\Validator::addhttp($post['twitter']) : ''));
                    $result = LibAPI\PDOWrapper::call('get_t_org_id', LibAPI\PDOWrapper::cleanse($org_id));
                    if (!empty($result)) {
                        $t_org_id = $result[0]['t_org_id'];
                        $ch = curl_init(Common\Lib\Settings::get('tarjimly.url') . "/api/v3/admins/organizations/$t_org_id");
                        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['email' => $post['email'], 'name' => $post['name']]));
                        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PATCH');
                        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json', 'Authorization: Bearer ' . Common\Lib\Settings::get('tarjimly.api_key')]);
                        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                        $result_json = curl_exec($ch);
                    }
                    $response->getBody()->write(json_encode(['success' => 1]));
                    return $response->withHeader('Content-Type', 'application/json');
                } else {
                    $response->getBody()->write(json_encode(['error' => 'Missing fields, bad name or email']));
                    return $response->withHeader('Content-Type', 'application/json');
                }
            }
            $data['org'] = $org;
        }
        $response->getBody()->write(json_encode($data));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function delete_user(Request $request, Response $response, $args)
    {
        $user_id = (int)$args['user_id'];
        if ($user_id != $_SERVER['HTTP_TWBID']) return $response;

        $userDao = new DAO\UserDao();

        if (self::t_validate_user()) $userDao->delete_user($user_id);
        return $response;
    }

    public function t_create_org(Request $request, Response $response)
    {
        $projectDao = new DAO\ProjectDao();

        if ($request->getMethod() === 'POST' && $_SERVER['HTTP_TWBKEY'] == Common\Lib\Settings::get('tarjimly.twb_key')) {
            $body = (string)$request->getBody();
            error_log("t_create_org: $body");
            $post = json_decode($body, true);
            if (!empty($post['name'])) $post['name'] = mb_substr(str_replace(['<', '>', '"', '&'], ' ', $post['name']), 0, 128);
            $result = LibAPI\PDOWrapper::call('getOrg', 'null,' . LibAPI\PDOWrapper::cleanseWrapStr($post['name']) . ',null,null,null,null,null,null,null');
            if (empty($result)) { // Not duplicate (e.g. because echo from createOrg)
                if (!empty($post['description'])) $post['description'] = mb_substr($post['description'], 0, 4096);
                if (!empty($post['email'])) $post['email'] = mb_substr($post['email'], 0, 128);
                if (!empty($post['address'])) $post['address'] = mb_substr($post['address'], 0, 128);
                if (!empty($post['homepage'])) $post['homepage'] = mb_substr($post['homepage'], 0, 128);
                if (!empty($post['facebook'])) $post['facebook'] = mb_substr($post['facebook'], 0, 128);
                if (!empty($post['linkedin'])) $post['linkedin'] = mb_substr($post['linkedin'], 0, 128);
                if (!empty($post['twitter'])) $post['twitter'] = mb_substr($post['twitter'], 0, 128);
                $result = LibAPI\PDOWrapper::call('organisationInsertAndUpdate', 'null,' .
                    LibAPI\PDOWrapper::cleanseNullOrWrapStr($post['homepage']) . ',' .
                    LibAPI\PDOWrapper::cleanseWrapStr($post['name']) . ',' .
                    LibAPI\PDOWrapper::cleanseNullOrWrapStr($post['description']) . ',' .
                    LibAPI\PDOWrapper::cleanseNullOrWrapStr($post['email']) . ',' .
                    LibAPI\PDOWrapper::cleanseNullOrWrapStr($post['facebook']) . ',' .
                    LibAPI\PDOWrapper::cleanseNullOrWrapStr($post['linkedin']) . ',' .
                    LibAPI\PDOWrapper::cleanseNullOrWrapStr($post['address']) . ',' .
                    LibAPI\PDOWrapper::cleanseNullOrWrapStr($post['twitter']));
                if (!empty($result)) {
                    $org_id = $result[0]['id'];
                    $t_org_id = (int)$post['id'];
                    LibAPI\PDOWrapper::call('set_organisation_map', "$org_id,$t_org_id");

                    $ch = curl_init(Common\Lib\Settings::get('tarjimly.url') . "/api/v3/admins/organizations/$t_org_id");
                    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['twbOrgId' => "$org_id"]));
                    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PATCH');
                    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json', 'Authorization: Bearer ' . Common\Lib\Settings::get('tarjimly.api_key')]);
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                    $result_json = curl_exec($ch);

                    $data = ['name' => $post['name']];
                    if (!empty($post['description'])) {
                        $data['note'] = $post['description'];
                        $data['displayNoteInProject'] = true;
                    }
                    $ch = curl_init(Common\Lib\Settings::get('memsource.api_url_v1') . 'clients');
                    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
                    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json', 'Authorization: Bearer ' . Common\Lib\Settings::get('memsource.memsource_api_token')]);
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                    $result = curl_exec($ch);
                    $res = json_decode($result, true);
                    $projectDao->set_memsource_client($org_id, $res['id'], $res['uid']);
                }
            }
        }
        return $response;
    }

    public function t_give_org_role(Request $request, Response $response)
    {
        $adminDao = new DAO\AdminDao();
        $userDao = new DAO\UserDao();

        if ($request->getMethod() === 'POST' && $_SERVER['HTTP_TWBKEY'] == Common\Lib\Settings::get('tarjimly.twb_key')) {
            $body = (string)$request->getBody();
            $post = json_decode($body, true);
            if (empty($post['twbId'])) {
                $nonce = Common\Lib\Authentication::generateNonce();
                $password = Common\Lib\Authentication::hashPassword(bin2hex(random_bytes(10)), $nonce);
                $result = LibAPI\PDOWrapper::call('userInsertAndUpdate', LibAPI\PDOWrapper::cleanseWrapStr($post['email']) . ",$nonce," . LibAPI\PDOWrapper::cleanseNullOrWrapStr($password) . ',null,null,null,null,null');
                $user_id = $result[0]['id'];
                LibAPI\PDOWrapper::call('create_empty_role', LibAPI\PDOWrapper::cleanse($user_id));
                LibAPI\PDOWrapper::call('userPersonalInfoInsertAndUpdate', 'null,' . LibAPI\PDOWrapper::cleanse($user_id) . ',' . LibAPI\PDOWrapper::cleanseWrapStr(empty($post['firstName']) ? '' : $post['firstName']) . ',' . LibAPI\PDOWrapper::cleanseWrapStr(empty($post['lastName']) ? '' : $post['lastName']) . ',null,null,1786,null,null,null,null,0');
                LibAPI\PDOWrapper::call('userTaskStreamNotificationInsertAndUpdate', LibAPI\PDOWrapper::cleanse($user_id) . ',2,1');

                $ch = curl_init(Common\Lib\Settings::get('tarjimly.url') . '/api/v3/admins/users/' . $post['tarjimly_id']);
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['twbId' => "$user_id"]));
                curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
                curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json', 'Authorization: Bearer ' . Common\Lib\Settings::get('tarjimly.api_key')]);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                $dummy = curl_exec($ch);

                if ($post['twb_roles'] >= 4) $userDao->update_terms_accepted($user_id, 3);
                else                         $userDao->update_terms_accepted($user_id, 2);
            } else $user_id = (int)$post['twbId'];
            $result = LibAPI\PDOWrapper::call('get_twb_org_id', $post['organizationId']);
            if (!empty($result)) {
                if ($post['twb_roles'] < 4) $adminDao->adjust_org_admin($user_id, 0, 0, LINGUIST);
                $adminDao->adjust_org_admin($user_id, $result[0]['org_id'], 0, $post['twb_roles']);
            }
        }
        return $response;
    }

    public function t_download_community(Request $request, Response $response, $args)
    {
        $org_id = (string)(int)$args['org_id'];

        $adminDao = new DAO\AdminDao();

        if (self::t_validate($org_id)) {
            $org_members = $adminDao->getOrgMembers((int)$args['org_id']);
            $file = "\xEF\xBB\xBF" . '"user_id","Given Name/Display Name","Family Name","email","Roles","Language Pairs"' . "\n";
            foreach ($org_members as $om) {
                if (strpos($om['roles_text'], 'NGO Linguist') !== false) {
                    if ($om['source_of_user']) $file .= '"' . $om['id'] . '","' . $om['first_name'] . '","' . $om['last_name'] . '","' . $om['email'] . '","' . $om['roles_text'] . '","' . $om['language_pairs'] . '"' . "\n";
                    else                       $file .= '"' . $om['id'] . '","' . $om['display_name'] . '","","","' . $om['roles_text'] . '","' . $om['language_pairs'] . '"' . "\n";
                }
            }
            $response->getBody()->write(json_encode(['mime' => 'text/csv', 'file_name' => 'community.csv', 'size' => strlen($file), 'file' => base64_encode($file)]));
            return $response->withHeader('Content-Type', 'application/json');
        }
        $response->getBody()->write(json_encode(['error' => 'Not found or no rights']));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public static function flash($key, $value)
    {
        global $flash_messages;
        $flash_messages['next'][$key] = $value;
    }

    public static function flashNow($key, $value)
    {
        global $flash_messages;
        $flash_messages['now'][$key] = $value;
    }

    public static function flashKeep()
    {
        global $flash_messages;
        foreach ($flash_messages['prev'] as $key => $val) {
            $flash_messages['next'][$key] = $val;
        }
    }

    public static function render($template, Response $response) {
        global $template_data, $flash_messages;

        $smarty = new Smarty();
        $smarty->setTemplateDir('/repo/SOLAS-Match/ui/templating/templates');
        $smarty->setCompileDir('/repo/SOLAS-Match/ui/templating/templates_compiled');
        $smarty->setCacheDir('/repo/SOLAS-Match/ui/templating/cache');
        $smarty->registerClass('Settings',                 '\SolasMatch\Common\Lib\Settings');
        $smarty->registerClass('UserSession',              '\SolasMatch\Common\Lib\UserSession');
        $smarty->registerClass('TemplateHelper',           '\SolasMatch\UI\Lib\TemplateHelper');
        $smarty->registerClass('Localisation',             '\SolasMatch\UI\Lib\Localisation');
        $smarty->registerClass('TaskTypeEnum',             '\SolasMatch\Common\Enums\TaskTypeEnum');
        $smarty->registerClass('TaskStatusEnum',           '\SolasMatch\Common\Enums\TaskStatusEnum');
        $smarty->registerClass('NotificationIntervalEnum', '\SolasMatch\Common\Enums\NotificationIntervalEnum');
        $smarty->registerClass('BanTypeEnum',              '\SolasMatch\Common\Enums\BanTypeEnum');
        $smarty->registerPlugin('function', 'urlFor', 'SolasMatch\UI\RouteHandlers\smarty_function_urlFor');

        $smarty->registerPlugin('modifier', 'trim', 'trim');
        $smarty->registerPlugin('modifier', 'strtolower', 'strtolower');
        $smarty->registerPlugin('modifier', 'md5', 'md5');
        $smarty->registerPlugin('modifier', 'urlencode', 'urlencode');
        $smarty->registerPlugin('modifier', 'substr', 'substr');
        $smarty->registerPlugin('modifier', 'strpos', 'strpos');
        $smarty->registerPlugin('modifier', 'str_pad', 'str_pad');
        $smarty->registerPlugin('modifier', 'strstr', 'strstr');
        $smarty->registerPlugin('modifier', 'is_null', 'is_null');
        $smarty->registerPlugin('modifier', 'mb_substr', 'mb_substr');
        $smarty->registerPlugin('modifier', 'in_array', 'in_array');
        $smarty->registerPlugin('modifier', 'count', 'count');
        $smarty->registerPlugin('modifier', 'round', 'round');
        $smarty->registerPlugin('modifier', 'preg_match', 'preg_match');
        $smarty->registerPlugin('modifier', 'str_replace', 'str_replace');
        $smarty->registerPlugin('modifier', 'mb_strlen', 'mb_strlen');
        $smarty->registerPlugin('modifier', 'intdiv', 'intdiv');
        $smarty->registerPlugin('modifier', 'rawurlencode', 'rawurlencode');
        $smarty->registerPlugin('modifier', 'explode', 'explode');
        $smarty->registerPlugin('modifier', 'gmdate', 'gmdate');
        $smarty->registerPlugin('modifier', 'date', 'date');
        $smarty->registerPlugin('modifier', 'strtotime', 'strtotime');
        $smarty->registerPlugin('modifier', 'sprintf', 'sprintf');

        foreach ($template_data as $key => $item) $smarty->assign($key, $item);
        $smarty->assign('VOLUNTEER_PO',      512);
        $smarty->assign('SITE_ADMIN',         64);
        $smarty->assign('PROJECT_OFFICER',    32);
        $smarty->assign('COMMUNITY_OFFICER',  16);
        $smarty->assign('NGO_ADMIN',           8);
        $smarty->assign('NGO_PROJECT_OFFICER', 4);
        $smarty->assign('NGO_LINGUIST',        2);
        $smarty->assign('LINGUIST',            1);
        $smarty->assign('ORG_EXCEPTIONS', ORG_EXCEPTIONS);

        $smarty->assign('flash', array_merge($flash_messages['prev'], $flash_messages['now']));

        $response->getBody()->write($smarty->fetch($template));
        return $response->withHeader('Content-Type', 'text/html;charset=UTF-8');
    }
}

$route_handler = new UserRouteHandler();
$route_handler->init();
unset($route_handler);

function smarty_function_urlFor($params, $template)
{
    global $app;

    $name = isset($params['name']) ? $params['name'] : '';

    if (isset($params['options'])) {
        $options = explode('|', $params['options']);
        $options_array = [];
        foreach ($options as $option) {
            list($key, $value) = explode('.', $option);
            $options_array[$key] = $value;
        }
        $url = $app->getRouteCollector()->getRouteParser()->urlFor($name, $options_array);
    } else {
        $url = $app->getRouteCollector()->getRouteParser()->urlFor($name);
    }
    return $url;
}
