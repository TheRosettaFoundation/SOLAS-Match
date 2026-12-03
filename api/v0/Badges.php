<?php

namespace SolasMatch\API\V0;

use \SolasMatch\Common as Common;
use \SolasMatch\API\DAO as DAO;
use \SolasMatch\API\Dispatcher;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

require_once __DIR__."/../DataAccessObjects/BadgeDao.class.php";

class Badges
{
    public static function init()
    {
        global $app;

        $app->get(
            '/api/v0/badges/',
            '\SolasMatch\API\V0\Badges:getBadges')
            ->add('\SolasMatch\API\Lib\Middleware:isloggedIn');
    }

    public static function getBadges(Request $request, Response $response)
    {
        return Dispatcher::sendResponse($response, DAO\BadgeDao::getBadges(), null);
    }
}

Badges::init();
