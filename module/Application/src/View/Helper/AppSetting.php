<?php

namespace Application\View\Helper;

use Laminas\View\Helper\AbstractHelper;

class AppSetting extends AbstractHelper
{
    public function __invoke($key = null, $default = null)
    {
        return $default;
    }
}