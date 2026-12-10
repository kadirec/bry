<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AntiSpam
{
    public function handle(Request $request, Closure $next): Response
    {
        // 1) Honeypot: bu alan görünmez, insanlar doldurmaz — botlar doldurur
        if ($request->filled('website_url')) {
            // Spam bot — sessizce başarılı gibi davran
            return back()->with('contact_status', 'Mesajınız iletildi.');
        }

        // 2) Zaman damgası: form en az 3 saniyede doldurulmalı
        $formLoadedAt = (int) $request->input('_form_token', 0);
        if ($formLoadedAt > 0) {
            $elapsed = time() - $formLoadedAt;
            if ($elapsed < 3) {
                return back()
                    ->withInput()
                    ->withErrors(['_spam' => 'Form çok hızlı gönderildi. Lütfen tekrar deneyin.']);
            }
        }

        return $next($request);
    }
}
