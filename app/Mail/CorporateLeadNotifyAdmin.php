<?php

namespace App\Mail;

use App\Models\CorporateLead;
use App\Models\Setting;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CorporateLeadNotifyAdmin extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public CorporateLead $lead)
    {
    }

    public function envelope(): Envelope
    {
        $settings    = Setting::allKeyed();
        $fromAddress = $settings['mail_from_address'] ?? config('mail.from.address');
        $fromName    = $settings['mail_from_name'] ?? ($settings['site_name'] ?? config('mail.from.name'));

        return new Envelope(
            from: new Address($fromAddress, $fromName),
            subject: 'Yeni Kurumsal Teklif Talebi — ' . $this->lead->company,
        );
    }

    public function content(): Content
    {
        $settings = Setting::allKeyed();
        $logo     = $settings['logo_dark'] ?? $settings['logo_light'] ?? 'assets/logo.png';
        $logoUrl  = filter_var($logo, FILTER_VALIDATE_URL) ? $logo : asset($logo);

        return new Content(
            view: 'emails.corporate-lead-notify-admin',
            with: [
                'lead'     => $this->lead,
                'siteName' => $settings['site_name'] ?? 'Bilinçli Ritmik Yaşam',
                'siteUrl'  => $settings['site_url'] ?? config('app.url'),
                'logoUrl'  => $logoUrl,
                'adminUrl' => rtrim($settings['site_url'] ?? config('app.url'), '/') . '/admin/corporate-leads/' . $this->lead->id,
            ],
        );
    }
}
