<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\PageModel;

final class HomeController
{
    public function index(): void
    {
        $scriptDirectory = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
        $publicDirectory = basename($scriptDirectory) === 'public'
            ? $scriptDirectory
            : $scriptDirectory . '/public';
        $assetBase = rtrim($publicDirectory, '/') . '/assets';
        $page = (new PageModel())->landingPage($assetBase);

        require dirname(__DIR__) . '/Views/landing.php';
    }
}
