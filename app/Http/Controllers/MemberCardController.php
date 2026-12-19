<?php

namespace App\Http\Controllers;

use App\Models\SystemSetting;
use App\Models\User;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Response;

class MemberCardController extends Controller
{
    public function __invoke(User $member): Response
    {
        abort_unless($member->canUseCard(), 404);

        $code = $member->memberCode();
        $writer = new Writer(new ImageRenderer(new RendererStyle(396, 4), new SvgImageBackEnd));
        $svg = $writer->writeString($code, ecLevel: ErrorCorrectionLevel::H());
        $settings = SystemSetting::allGrouped();

        return response()->view('pages.member-card', [
            'member' => $member,
            'code' => $code,
            'qr' => 'data:image/svg+xml;base64,'.base64_encode($svg),
            'gym' => $settings['system_name'] ?? 'Gym',
            'logo' => $settings['system_logo'] ?? '',
            'phone' => $settings['phone'] ?? '',
            'color' => preg_match('/^#[0-9a-f]{6}$/iD', $settings['system_color'] ?? '') ? $settings['system_color'] : '#1d4ed8',
        ])->header('Cache-Control', 'private, no-store');
    }
}
