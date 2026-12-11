<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/Models/PageModel.php';
require_once dirname(__DIR__) . '/app/Controllers/HomeController.php';

(new \App\Controllers\HomeController())->index();
