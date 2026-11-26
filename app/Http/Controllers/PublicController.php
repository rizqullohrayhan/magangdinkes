<?php

namespace App\Http\Controllers;

use App\Services\CaptchaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PublicController extends Controller
{
    public function apply(Request $request, CaptchaService $captcha): RedirectResponse
    {
        $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'address' => ['required', 'string'],
            'institution_name' => ['required', 'string', 'max:255'],
            'major' => ['required', 'string', 'max:255'],
            'preferred_division_id' => ['required'],
            'requested_start_date' => ['required', 'date'],
            'requested_end_date' => ['required', 'date', 'after:requested_start_date'],
            'letter' => ['required', 'file', 'mimes:pdf', 'max:2048'],
            $captcha->fieldName() => $captcha->rules(),
        ]);

        // Integrasi penyimpanan pengajuan ke DB & private storage dikerjakan pada tahap berikutnya.
        return redirect()->route('status')->with('status', 'Pengajuan terkirim. Kode: PKL-2026-0148');
    }

    public function status(Request $request, CaptchaService $captcha): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'string', 'max:60'],
            $captcha->fieldName() => $captcha->rules(),
        ]);

        return back()->withInput()->with('result', [
            'code' => $request->code,
            'status' => 'Menunggu verifikasi',
            'steps' => [
                'Diajukan' => true,
                'Berkas diterima' => true,
                'Verifikasi SDMK' => false,
                'Penempatan' => false,
            ],
        ]);
    }

    public function verify(Request $request, CaptchaService $captcha): RedirectResponse
    {
        $request->validate([
            'number' => ['required', 'string', 'max:60'],
            $captcha->fieldName() => $captcha->rules(),
        ]);

        return back()->withInput()->with('cert', [
            'number' => $request->number,
            'name' => 'Rayhan Pratama',
            'field' => 'Data & Informasi',
            'period' => '1 Sep – 30 Nov 2026',
            'valid' => true,
        ]);
    }
}
