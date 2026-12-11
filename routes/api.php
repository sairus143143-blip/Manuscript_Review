<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/Support/HttpResponse.php';
require_once dirname(__DIR__) . '/app/Support/SmtpMailer.php';
require_once dirname(__DIR__) . '/app/Models/Database.php';
require_once dirname(__DIR__) . '/app/Models/ManuscriptModel.php';
require_once dirname(__DIR__) . '/app/Models/NotificationModel.php';
require_once dirname(__DIR__) . '/app/Models/UserModel.php';
require_once dirname(__DIR__) . '/app/Controllers/ApiController.php';

(new \App\Controllers\ApiController())->handle();
