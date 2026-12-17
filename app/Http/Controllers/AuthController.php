<?php

namespace App\Http\Controllers;

use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check() && Auth::user()->canAccessAdminPanel()) {
            return redirect()->route('admin.dashboard');
        }

        return view('auth.login');
    }

    public function generateCaptcha()
    {
        $characters = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
        $maxIdx = strlen($characters) - 1;
        $captchaText = '';
        for ($i = 0; $i < 5; $i++) {
            $captchaText .= $characters[random_int(0, $maxIdx)];
        }

        session(['captcha_code' => strtolower($captchaText)]);

        $width = 140;
        $height = 42;
        $image = imagecreate($width, $height);

        imagecolorallocate($image, 243, 244, 246);
        $textColor = imagecolorallocate($image, 31, 41, 55);
        $lineColor = imagecolorallocate($image, 209, 213, 219);
        $dotColor = imagecolorallocate($image, 156, 163, 175);

        for ($i = 0; $i < 4; $i++) {
            imageline($image, random_int(0, $width), random_int(0, $height), random_int(0, $width), random_int(0, $height), $lineColor);
        }

        for ($i = 0; $i < 60; $i++) {
            imagesetpixel($image, random_int(0, $width), random_int(0, $height), $dotColor);
        }

        $x = 20;
        for ($i = 0; $i < strlen($captchaText); $i++) {
            $y = random_int(8, 14);
            imagestring($image, 5, $x, $y, $captchaText[$i], $textColor);
            $x += 22;
        }

        ob_start();
        imagepng($image);
        $imageData = ob_get_clean();
        imagedestroy($image);

        return response($imageData, 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ]);
    }

    public function login(Request $request)
    {
        $request->validate([
            'username' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
            'captcha' => ['required', 'string'],
        ], [
            'captcha.required' => 'Kode captcha wajib diisi.',
        ]);

        $expectedCaptcha = (string) session('captcha_code', '');
        session()->forget('captcha_code');

        if ($expectedCaptcha === '' || ! hash_equals($expectedCaptcha, strtolower(trim($request->captcha)))) {
            return back()
                ->withErrors(['captcha' => 'Kode captcha tidak sesuai. Silakan coba lagi.'])
                ->withInput($request->only('username'));
        }

        $loginInput = trim($request->username);
        $loginField = filter_var($loginInput, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        if (Auth::attempt([$loginField => $loginInput, 'password' => $request->password])) {
            $user = Auth::user();

            if (! $user->canAccessAdminPanel()) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()
                    ->withErrors(['username' => 'Akun Anda tidak memiliki akses ke Dashboard Admin. Silakan gunakan aplikasi mobile.'])
                    ->onlyInput('username');
            }

            $request->session()->regenerate();
            AuditLogService::record('web_login', 'auth', $user, null, ['role' => $user->canonicalRole()], $user->id);

            return redirect()->intended(route('admin.dashboard'));
        }

        return back()
            ->withErrors([
                'username' => 'Username/email atau password salah.',
            ])
            ->onlyInput('username');
    }

    public function logout(Request $request)
    {
        $user = Auth::user();
        if ($user) {
            AuditLogService::record('web_logout', 'auth', $user, null, null, $user->id);
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
