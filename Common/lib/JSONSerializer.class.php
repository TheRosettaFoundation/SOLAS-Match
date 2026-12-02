<?php

namespace SolasMatch\Common\Lib;

require_once __DIR__."/Serializer.class.php";

class JSONSerializer extends Serializer
{
    public function __construct()
    {
        $this->format = ".json";
    }

    // Use PHP serialize() to replace Protobufs
    public function serialize($data)
    {
        if (is_object($data) || is_array($data)) return serialize($data);
        return $data;
    }

    // Used for AMQPMessage to backend
    public function serializeToString($data)
    {
        return json_encode($data);
    }

    // Use PHP unserialize() to replace Protobufs
    public function deserialize($data, $type)
    {
        if ($data == null || $data == '') return null;
        if (is_null($type)) return $data;
        return unserialize($data, ['allowed_classes' => [
            'SolasMatch\Common\Protobufs\Models\Task',
            'SolasMatch\Common\Protobufs\Models\Project',
            'SolasMatch\Common\Protobufs\Models\Organisation',
            'SolasMatch\Common\Protobufs\Models\User',
            'SolasMatch\Common\Protobufs\Models\UserPersonalInformation',
            'SolasMatch\Common\Protobufs\Models\UserTaskStreamNotification',
            'SolasMatch\Common\Protobufs\Models\Badge',
            'SolasMatch\Common\Protobufs\Emails\OrgFeedback',
            'SolasMatch\Common\Protobufs\Models\Tag',
            'SolasMatch\Common\Protobufs\Models\BannedUser',
            'SolasMatch\Common\Protobufs\Models\BannedOrganisation',
            'SolasMatch\Common\Protobufs\Models\Locale',
            'SolasMatch\Common\Protobufs\Models\Language',
            'SolasMatch\Common\Protobufs\Models\Country',
            'SolasMatch\Common\Protobufs\Models\TaskMetadata',
            'SolasMatch\Common\Protobufs\Models\ProjectFile',
            'SolasMatch\Common\Protobufs\Models\TaskMetadata',
            'SolasMatch\Common\Protobufs\Models\TaskReview',
            'SolasMatch\Common\Protobufs\Models\Statistic',
            'SolasMatch\Common\Protobufs\Models\ArchivedTask']]);
    }
    
    public function getContentType()
    {
        return 'application/json; charset=utf-8';
    }
}
