<?php

namespace App\Http\Controllers;

use App\Models\CorporateLead;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CorporateLeadController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:120'],
            'email'       => ['required', 'email', 'max:160'],
            'company'     => ['required', 'string', 'max:160'],
            'phone'       => ['required', 'string', 'max:32', 'regex:/^[0-9 +()\-]{7,}$/'],
            'program'     => ['nullable', 'string', 'max:160'],
            'kvkk'        => ['accepted'],
            'captcha'     => ['required', 'string'],
            'website_url' => ['exclude'],
            '_form_token' => ['exclude'],
        ], [
            'kvkk.accepted'    => 'Teklif gönderebilmek için KVKK aydınlatma metnini kabul etmeniz gerekir.',
            'phone.regex'      => 'Geçerli bir telefon numarası giriniz.',
            'captcha.required' => 'Güvenlik sorusunu cevaplayınız.',
        ]);

        // Captcha doğrulama
        $expected = (string) $request->session()->get('form_captcha');
        $request->session()->forget(['form_captcha', 'form_captcha_q']);
        if ($expected === '' || trim($data['captcha']) !== $expected) {
            throw ValidationException::withMessages([
                'captcha' => 'Güvenlik sorusunun cevabı hatalı. Lütfen tekrar deneyin.',
            ]);
        }

        CorporateLead::create([
            'name'          => $data['name'],
            'email'         => $data['email'],
            'company'       => $data['company'],
            'phone'         => $data['phone'],
            'program'       => $data['program'] ?? null,
            'kvkk_accepted' => true,
            'status'        => 'new',
            'ip'            => $request->ip(),
            'user_agent'    => substr((string) $request->userAgent(), 0, 255),
        ]);

        return redirect()
            ->to(url()->previous() . '#cta-kur')
            ->with('lead_status', 'Teklif talebiniz alındı. En kısa sürede dönüş yapacağız.');
    }
}
