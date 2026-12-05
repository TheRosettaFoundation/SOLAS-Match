<?php

namespace SolasMatch\UI\DAO;

use \SolasMatch\API\Lib as LibAPI;

use \SolasMatch\Common as Common;

require_once __DIR__."/../../Common/lib/APIHelper.class.php";
require_once __DIR__."/BaseDao.php";
require_once __DIR__.'/../../api/lib/PDOWrapper.class.php';

class BadgeDao extends BaseDao
{
    public function __construct()
    {
        $this->client = new Common\Lib\APIHelper(Common\Lib\Settings::get("ui.api_format"));
        $this->siteApi = Common\Lib\Settings::get("site.api");
    }

    public function getBadges()
    {
        $request = "{$this->siteApi}v0/badges";
        $response = $this->client->call(array("\SolasMatch\Common\Protobufs\Models\Badge"), $request);
        return $response;
    }
}
