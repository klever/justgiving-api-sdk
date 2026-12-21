<?php

namespace Konsulting\JustGivingApiSdk\ResourceClients;

class ImagesClient extends BaseClient
{
    protected $aliases = [
        'upload' => 'UploadImageWithoutPage',
    ];

    public function upload($filename, $imageContentType, $timeout = null)
    {
        return $this->postFile('images/upload', $filename, $imageContentType, $timeout);
    }
}
