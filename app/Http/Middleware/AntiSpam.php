<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class AntiSpam
{
    public function handle(Request $request, Closure $next): Response
    {
        // 1) Honeypot: bu alan görünmez, insanlar doldurmaz — botlar doldurur
        if ($request->filled('website_url')) {
            Log::info('AntiSpam: honeypot tetiklendi', ['ip' => $request->ip()]);
            return $this->silentSuccess();
        }

        // 2) Zaman damgası: form en az 5 saniyede doldurulmalı
        $formLoadedAt = (int) $request->input('_form_token', 0);
        if ($formLoadedAt > 0 && (time() - $formLoadedAt) < 5) {
            return back()
                ->withInput()
                ->withErrors(['_spam' => 'Form çok hızlı gönderildi. Lütfen tekrar deneyin.']);
        }

        // 3) Cloudflare Turnstile doğrulama
        $turnstileResponse = $request->input('cf-turnstile-response');
        if (! $turnstileResponse || ! $this->verifyTurnstile($turnstileResponse, $request->ip())) {
            Log::info('AntiSpam: Turnstile doğrulama başarısız', ['ip' => $request->ip()]);
            return back()
                ->withInput()
                ->withErrors(['cf-turnstile-response' => 'Güvenlik doğrulaması başarısız. Lütfen tekrar deneyin.']);
        }

        // 4) İçerik bazlı spam tespiti
        $fieldsToCheck = implode(' ', array_filter([
            $request->input('name', ''),
            $request->input('message', ''),
            $request->input('subject', ''),
        ]));

        if ($this->looksLikeSpam($fieldsToCheck)) {
            Log::info('AntiSpam: içerik spam tespit edildi', ['ip' => $request->ip()]);
            return $this->silentSuccess();
        }

        // 5) E-posta alan adı doğrulama
        $email = $request->input('email', '');
        if ($email && ! $this->hasValidMailDomain($email)) {
            Log::info('AntiSpam: geçersiz mail domain', ['ip' => $request->ip(), 'email' => $email]);
            return $this->silentSuccess();
        }

        // 5b) Şüpheli e-posta pattern tespiti (rastgele karakter dizileri)
        if ($email && $this->looksLikeSuspiciousEmail($email)) {
            Log::info('AntiSpam: şüpheli email pattern', ['ip' => $request->ip(), 'email' => $email]);
            return $this->silentSuccess();
        }

        // 6) IP bazlı günlük limit — aynı IP'den günde en fazla 3 form
        $ip = $request->ip();
        $ipKey = 'antispam:ip:' . md5($ip) . ':' . now()->format('Y-m-d');
        $ipCount = (int) Cache::get($ipKey, 0);
        if ($ipCount >= 3) {
            Log::info('AntiSpam: IP günlük limit aşıldı', ['ip' => $ip]);
            return $this->silentSuccess();
        }
        Cache::put($ipKey, $ipCount + 1, now()->endOfDay());

        // 6b) Saatlik global limit — tüm IP'ler toplamda saatte en fazla 20 form
        $hourKey = 'antispam:global:' . now()->format('Y-m-d-H');
        $hourCount = (int) Cache::get($hourKey, 0);
        if ($hourCount >= 20) {
            Log::warning('AntiSpam: saatlik global limit aşıldı', ['count' => $hourCount]);
            return $this->silentSuccess();
        }
        Cache::put($hourKey, $hourCount + 1, now()->addHour());

        // 7) Aynı e-posta günlük limit — aynı e-posta max 2 mesaj/gün
        if ($email) {
            $emailKey = 'antispam:email:' . md5(strtolower($email)) . ':' . now()->format('Y-m-d');
            $emailCount = (int) Cache::get($emailKey, 0);
            if ($emailCount >= 2) {
                Log::info('AntiSpam: email günlük limit aşıldı', ['email' => $email]);
                return $this->silentSuccess();
            }
            Cache::put($emailKey, $emailCount + 1, now()->endOfDay());
        }

        // 7b) Telefon bazlı günlük limit — aynı telefon max 2 mesaj/gün
        $phone = preg_replace('/\D/', '', $request->input('phone', ''));
        if ($phone) {
            $phoneKey = 'antispam:phone:' . md5($phone) . ':' . now()->format('Y-m-d');
            $phoneCount = (int) Cache::get($phoneKey, 0);
            if ($phoneCount >= 2) {
                Log::info('AntiSpam: telefon günlük limit aşıldı', ['ip' => $ip]);
                return $this->silentSuccess();
            }
            Cache::put($phoneKey, $phoneCount + 1, now()->endOfDay());
        }

        // 8) İsim doğrulama — sadece harf ve boşluk (Türkçe karakterler dahil)
        $name = $request->input('name', '');
        if ($name && ! preg_match('/^[\p{L}\s.\'-]{2,}$/u', $name)) {
            Log::info('AntiSpam: geçersiz isim formatı', ['ip' => $ip, 'name' => $name]);
            return $this->silentSuccess();
        }

        return $next($request);
    }

    protected function verifyTurnstile(string $token, ?string $ip): bool
    {
        $secret = config('services.turnstile.secret_key');
        if (! $secret) {
            return app()->environment('local', 'testing');
        }

        try {
            $response = Http::timeout(5)->asForm()->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                'secret'   => $secret,
                'response' => $token,
                'remoteip' => $ip,
            ]);

            return $response->successful() && $response->json('success') === true;
        } catch (\Throwable $e) {
            Log::warning('Turnstile API hatası', ['error' => $e->getMessage()]);
            return false; // API erişilemezse formu reddet — spam'a kapı açmamak için
        }
    }

    protected function looksLikeSpam(string $text): bool
    {
        // URL içeren isim/mesaj
        if (preg_match('/(https?:\/\/|www\.|\.com\/|\.net\/|\.org\/|bit\.ly|tinyurl)/i', $text)) {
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
            '/casino|poker|betting|lottery|slot\s*machine/i',
            '/\b(viagra|cialis|pharmacy|pills)\b/i',
            '/cryptocurrency|bitcoin|crypto\s*wallet|ethereum|nft/i',
            '/\b(seo|backlink|ranking|traffic)\s+(service|offer|package)/i',
            '/\b(cheap|discount|free)\s+(offer|deal|price)/i',
            '/make\s*money\s*(fast|online|now)/i',
            '/work\s*from\s*home/i',
            '/\b(loan|credit|mortgage)\s*(offer|approval|rate)/i',
            '/\b(weight\s*loss|diet\s*pill|slim)/i',
            '/\bunsubscribe\b/i',
            '/\b(dear\s+(sir|madam|friend|customer))/i',
            '/\b(investment|opportunity)\s+(of\s+a\s+lifetime|guaranteed)/i',
            '/\b(congratulations|winner|selected|lucky)\b.*\b(prize|reward|won)\b/i',
            '/\b(whatsapp|telegram|signal)\s*[\+:]?\s*\+?\d{5,}/i',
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

        // Tamamen büyük harf (10+ karakter uzunluğundaki metinlerde)
        $stripped = preg_replace('/\s+/', '', $text);
        if (mb_strlen($stripped) > 10 && $stripped === mb_strtoupper($stripped) && preg_match('/[A-Z]/', $stripped)) {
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

        $domain = strtolower($domain);

        // Bilinen disposable e-posta domainleri
        $disposable = [
            '1win.xyz', 'guerrillamail.com', 'tempmail.com', 'throwaway.email',
            'yopmail.com', 'mailinator.com', 'trashmail.com', 'sharklasers.com',
            'guerrillamailblock.com', 'grr.la', 'dispostable.com', 'maildrop.cc',
            'mailnesia.com', 'mintemail.com', 'temp-mail.org', 'fakeinbox.com',
            'emailondeck.com', 'tempail.com', 'binkmail.com', 'safetymail.info',
            'filzmail.com', 'trashmail.me', 'trashmail.net', 'harakirimail.com',
            'crazymailing.com', 'mailcatch.com', 'mfsa.info', 'mfsa.ru',
            'inboxbear.com', 'spamgourmet.com', 'nospam.ze.tc', 'mailexpire.com',
            'tempinbox.com', 'discard.email', 'discardmail.com', 'discardmail.de',
            'emailfake.com', 'emkei.cz', 'getairmail.com', 'guerrillamail.de',
            'guerrillamail.info', 'guerrillamail.net', 'guerrillamail.org',
            'mailforspam.com', 'mytemp.email', 'throwam.com', 'trash-mail.com',
            'yopmail.fr', 'yopmail.net', 'cool.fr.nf', 'jetable.fr.nf',
            'courriel.fr.nf', 'moncourrier.fr.nf', 'speed.1s.fr',
            'zetmail.com', 'byom.de', 'mohmal.com',
        ];

        if (in_array($domain, $disposable, true)) {
            return false;
        }

        // MX kaydı kontrolü — geçersiz domain
        return checkdnsrr($domain, 'MX') || checkdnsrr($domain, 'A');
    }

    protected function looksLikeSuspiciousEmail(string $email): bool
    {
        $local = strtolower(explode('@', $email)[0] ?? '');
        if (! $local) {
            return false;
        }

        // Çok uzun local part (>40 karakter)
        if (strlen($local) > 40) {
            return true;
        }

        // Rastgele karakter dizisi tespiti: harf+rakam karışımı ve çok az sesli harf
        // Örn: r01234794, xk8m2nq9, a1b2c3d4e5
        $alphaOnly = preg_replace('/[^a-z]/', '', $local);
        $digitOnly = preg_replace('/[^0-9]/', '', $local);

        // Hem harf hem rakam var ve rakam oranı yüksek (>%50) ve local 6+ karakter
        if (strlen($local) >= 6 && strlen($digitOnly) > 0 && strlen($alphaOnly) > 0) {
            $digitRatio = strlen($digitOnly) / strlen($local);
            if ($digitRatio > 0.5) {
                return true;
            }
        }

        // Peş peşe 5+ rakam (spam pattern)
        if (preg_match('/\d{5,}/', $local)) {
            return true;
        }

        // Sesli harf oranı çok düşük (rastgele harf dizisi): en az 8 harf olmalı
        if (strlen($alphaOnly) >= 8) {
            $vowels = preg_match_all('/[aeiouy]/', $alphaOnly);
            $vowelRatio = $vowels / strlen($alphaOnly);
            if ($vowelRatio < 0.1) {
                return true;
            }
        }

        return false;
    }

    protected function silentSuccess(): Response
    {
        return back()->with('contact_status', 'Mesajınız iletildi.');
    }
}
