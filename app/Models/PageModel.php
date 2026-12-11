<?php
declare(strict_types=1);

namespace App\Models;

final class PageModel
{
    public function landingPage(string $assetBase): array
    {
        return [
            'title' => 'NEMSU Manuscript Review',
            'description' => 'A clear, collaborative workspace for NEMSU research manuscript review and revision tracking.',
            'assetBase' => $assetBase,
            'assetVersion' => '51',
        ];
    }
}
