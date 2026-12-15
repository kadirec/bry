<?php

namespace App\Http\Controllers;

use App\Mail\CorporateLeadNotifyAdmin;
use App\Models\CorporateLead;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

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
            'website_url' => ['exclude'],
            '_form_token' => ['exclude'],
        ], [
            'kvkk.accepted'    => 'Teklif gönderebilmek için KVKK aydınlatma metnini kabul etmeniz gerekir.',
            'phone.regex'      => 'Geçerli bir telefon numarası giriniz.',
        ]);

        $lead = CorporateLead::create([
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

        $this->notifyAdmin($lead);

        return redirect()
            ->to(url()->previous() . '#cta-kur')
            ->with('lead_status', 'Teklif talebiniz alındı. En kısa sürede dönüş yapacağız.');
    }

    protected function notifyAdmin(CorporateLead $lead): void
    {
        $settings = Setting::allKeyed();

        if (($settings['mail_enabled'] ?? '1') !== '1' || empty($settings['mail_from_address'])) {
            return;
        }

        try {
            config([
                'mail.default'                  => 'smtp',
                'mail.mailers.smtp.host'        => $settings['mail_host']       ?? config('mail.mailers.smtp.host'),
                'mail.mailers.smtp.port'        => (int) ($settings['mail_port'] ?? config('mail.mailers.smtp.port')),
                'mail.mailers.smtp.username'    => $settings['mail_username']   ?? null,
                'mail.mailers.smtp.password'    => $settings['mail_password']   ?? null,
                'mail.mailers.smtp.encryption'  => $settings['mail_encryption'] ?: null,
                'mail.from.address'             => $settings['mail_from_address'],
                'mail.from.name'                => $settings['mail_from_name'] ?? ($settings['site_name'] ?? 'Bilinçli Ritmik Yaşam'),
            ]);

            $adminEmail = $settings['email'] ?? $settings['mail_reply_to'] ?? $settings['mail_from_address'];

            $mailable = new CorporateLeadNotifyAdmin($lead);

            $fromAddress = $settings['mail_from_address'];
            $domain = substr(strrchr($fromAddress, '@'), 1);
            if ($domain) {
                $mailable->withSymfonyMessage(function (\Symfony\Component\Mime\Email $msg) use ($domain) {
                    $msg->returnPath('noreply@' . $domain);
                });
            }

            Mail::to($adminEmail)->send($mailable);
        } catch (\Throwable $e) {
            Log::warning('Corporate lead admin notification failed', [
                'lead_id' => $lead->id,
                'error'   => $e->getMessage(),
            ]);
        }
    }
}
