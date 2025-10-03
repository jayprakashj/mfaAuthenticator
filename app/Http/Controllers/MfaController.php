<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use PragmaRX\Google2FA\Google2FA;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\Auth;

class MfaController extends Controller
{
    public function index()
    {
        $google2fa = new Google2FA();

        if(Auth::user()->google2fa_secret) {
            $secret = Auth::user()->google2fa_secret;
        } else {
            $secret = $google2fa->generateSecretKey();
            Auth::user()->update(['google2fa_secret' => $secret]);
        }
    
        // Generate QR Code
        $qrCodeUrl = $google2fa->getQRCodeUrl(
            'Localhost:8080',
            Auth::user()->email,
            $secret
        );
    
        // Render QR Code
        $renderer = new ImageRenderer(
            new RendererStyle(200),
            new SvgImageBackEnd()
        );
        $writer = new Writer($renderer);
        $qrCodeSvg = $writer->writeString($qrCodeUrl);

        return view('mfa.index', compact('qrCodeSvg', 'secret'));
    }

    public function verify2fa(Request $request)
    {
        $google2fa = new Google2FA();
        
        // Check if user has a valid secret key
        $secret = Auth::user()->google2fa_secret;
        
        if (!$secret || strlen($secret) < 16) {
            dd('MFA is not set up for your account. Please set it up first.');
        }
        
        $valid = $google2fa->verifyKey(
            $secret,
            $request->input('otp')
        );
    
        if ($valid) {
            dd('MFA verified successfully!');
        }
    
        dd('Invalid verification code. Please try again.');
    }
}
