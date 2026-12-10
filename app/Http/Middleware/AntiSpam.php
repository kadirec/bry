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
            return back()->with('contact_status', 'Mesajınız iletildi.');
        }

        // 2) Zaman damgası: form en az 3 saniyede doldurulmalı
        $formLoadedAt = (int) $request->input('_form_token', 0);
        if ($formLoadedAt > 0 && (time() - $formLoadedAt) < 3) {
            return back()
                ->withInput()
                ->withErrors(['_spam' => 'Form çok hızlı gönderildi. Lütfen tekrar deneyin.']);
        }

        // 3) İçerik bazlı spam tespiti — name veya message içinde spam varsa sessizce engelle
        $fieldsToCheck = implode(' ', array_filter([
            $request->input('name', ''),
            $request->input('message', ''),
            $request->input('subject', ''),
        ]));

        if ($this->looksLikeSpam($fieldsToCheck)) {
            return back()->with('contact_status', 'Mesajınız iletildi.');
        }

        // 4) E-posta alan adı MX kaydı kontrolü — sahte domainleri engelle
        $email = $request->input('email', '');
        if ($email && ! $this->hasValidMailDomain($email)) {
            return back()->with('contact_status', 'Mesajınız iletildi.');
        }

        return $next($request);
    }

    protected function looksLikeSpam(string $text): bool
    {
        // URL içeren isim/mesaj
        if (preg_match('/(https?:\/\/|www\.)/i', $text)) {
            return true;
        }

        // Spam anahtar kelimeler
        $spamPatterns = [
            '/\$\d{1,3}(,\d{3})*\s*(bonus|reward|prize)/i',
            '/promo\s*code/i',
            '/click\s*here/i',
            '/tap\s*here/i',
            '/act\s*fast/i',
            '/hurry\s*up/i',
            '/claim\s*your/i',
            '/get\s*your.*bonus/i',
            '/casino|poker|betting|lottery/i',
            '/\b(viagra|cialis|pharmacy)\b/i',
            '/cryptocurrency|bitcoin|crypto\s*wallet/i',
        ];

        foreach ($spamPatterns as $pattern) {
            if (preg_match($pattern, $text)) {
                return true;
            }
        }

        // Çok fazla emoji (3+)
        if (preg_match_all('/[\x{1F300}-\x{1F9FF}]/u', $text) >= 3) {
            return true;
        }

        return false;
    }

    protected function hasValidMailDomain(string $email): bool
    {
        $domain = substr(strrchr($email, '@'), 1);
        if (! $domain) {
            return false;
        }

        // Bilinen disposable e-posta domainleri
        $disposable = ['1win.xyz', 'guerrillamail.com', 'tempmail.com', 'throwaway.email', 'yopmail.com', 'mailinator.com', 'trashmail.com'];
        if (in_array(strtolower($domain), $disposable, true)) {
            return false;
        }

        // MX kaydı kontrolü — geçersiz domain
        return checkdnsrr($domain, 'MX') || checkdnsrr($domain, 'A');
    }
}
