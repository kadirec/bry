<?php

namespace App\Mail;

use App\Models\ContactMessage;
use App\Models\Setting;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ContactNotifyAdmin extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public ContactMessage $contact)
    {
    }

    public function envelope(): Envelope
    {
        $settings    = Setting::allKeyed();
        $fromAddress = $settings['mail_from_address'] ?? config('mail.from.address');
        $fromName    = $settings['mail_from_name'] ?? ($settings['site_name'] ?? config('mail.from.name'));

        return new Envelope(
            from: new Address($fromAddress, $fromName),
            subject: 'Yeni İletişim Formu — ' . $this->contact->name,
        );
    }

    public function content(): Content
    {
        $settings = Setting::allKeyed();
        $logo     = $settings['logo_dark'] ?? $settings['logo_light'] ?? 'assets/logo.png';
        $logoUrl  = filter_var($logo, FILTER_VALIDATE_URL) ? $logo : asset($logo);

        return new Content(
            view: 'emails.contact-notify-admin',
            with: [
                'contact'  => $this->contact,
                'siteName' => $settings['site_name'] ?? 'Bilinçli Ritmik Yaşam',
                'siteUrl'  => $settings['site_url'] ?? config('app.url'),
                'logoUrl'  => $logoUrl,
                'adminUrl' => rtrim($settings['site_url'] ?? config('app.url'), '/') . '/admin/contact-messages/' . $this->contact->id,
            ],
        );
    }
}
