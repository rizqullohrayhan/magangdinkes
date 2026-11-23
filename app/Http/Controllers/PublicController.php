<?php

namespace App\Http\Controllers;

use App\Rules\CaptchaRule;
use Illuminate\Http\Request;

class PublicController extends Controller
{
    public function login(Request $r)
    {
        $d = $r->validate(['email' => 'required|email', 'password' => 'required', 'role' => 'required|in:hr_admin,supervisor,intern,executive', 'captcha' => ['required', new CaptchaRule]]);
        // TODO: Auth::attempt() + redirect berdasarkan peran pengguna. Untuk demo, peran dipilih di form.
        return redirect()->route(config('demo.roles')[$d['role']][1]);
    }

    public function apply(Request $r)
    {
        $r->validate(['name' => 'required', 'email' => 'required|email', 'institution' => 'required', 'field' => 'required', 'start_date' => 'required|date', 'end_date' => 'required|date|after:start_date', 'letter' => 'required|file|mimes:pdf|max:2048', 'captcha' => ['required', new CaptchaRule]]);
        // TODO: simpan ke tabel applications + upload surat pengantar.
        return redirect()->route('status')->with('status', 'Pengajuan terkirim. Kode: PKL-2026-0148');
    }

    public function status(Request $r)
    {
        $r->validate(['code' => 'required', 'captcha' => ['required', new CaptchaRule]]);
        return back()->withInput()->with('result', ['code' => $r->code, 'status' => 'Menunggu verifikasi', 'steps' => ['Diajukan' => true, 'Berkas diterima' => true, 'Verifikasi SDMK' => false, 'Penempatan' => false]]);
    }

    public function verify(Request $r)
    {
        $r->validate(['number' => 'required', 'captcha' => ['required', new CaptchaRule]]);
        // TODO: cari certificates.number; tampilkan data minimum saja.
        return back()->withInput()->with('cert', ['number' => $r->number, 'name' => 'Rayhan Pratama', 'field' => 'Data & Informasi', 'period' => '1 Sep – 30 Nov 2026', 'valid' => true]);
    }
}
