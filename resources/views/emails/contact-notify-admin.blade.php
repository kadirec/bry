<!DOCTYPE html>
<html lang="tr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Yeni İletişim Formu</title>
</head>
<body style="margin:0; padding:0; background:#F5EFE3; font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; color:#1F2A24; -webkit-font-smoothing: antialiased;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#F5EFE3; padding: 40px 16px;">
    <tr>
      <td align="center">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:600px; background:#FFFFFF; border-radius:14px; overflow:hidden; box-shadow: 0 6px 30px -8px rgba(31,42,36,0.18);">

          {{-- Header --}}
          <tr>
            <td style="background:#FAF6EC; padding: 40px 36px 36px; text-align:center; border-bottom:1px solid #E8DFC9;">
              @if(!empty($logoUrl))
                <img src="{{ $logoUrl }}" alt="{{ $siteName }}" height="46" style="display:inline-block; height:46px; width:auto; max-width:180px; margin-bottom:14px;">
              @endif
              <div style="color:#7E5C13; font-size:12px; letter-spacing:0.18em; text-transform:uppercase; margin-bottom:8px;">Yeni Form Bildirimi</div>
              <h1 style="margin:0; color:#3B2568; font-size:24px; font-weight:600; letter-spacing:-0.01em; line-height:1.25;">
                Yeni Bir İletişim Formunuz Var
              </h1>
            </td>
          </tr>

          {{-- Form Details --}}
          <tr>
            <td style="padding: 36px 36px 8px;">
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size:15px; line-height:1.7; color:#3F4A44;">
                <tr>
                  <td style="padding:8px 0; border-bottom:1px solid #F0EBE0; font-weight:600; color:#1F2A24; width:120px; vertical-align:top;">Ad Soyad</td>
                  <td style="padding:8px 0; border-bottom:1px solid #F0EBE0;">{{ $contact->name }}</td>
                </tr>
                <tr>
                  <td style="padding:8px 0; border-bottom:1px solid #F0EBE0; font-weight:600; color:#1F2A24; vertical-align:top;">E-posta</td>
                  <td style="padding:8px 0; border-bottom:1px solid #F0EBE0;">
                    <a href="mailto:{{ $contact->email }}" style="color:#3B2568; text-decoration:none;">{{ $contact->email }}</a>
                  </td>
                </tr>
                <tr>
                  <td style="padding:8px 0; border-bottom:1px solid #F0EBE0; font-weight:600; color:#1F2A24; vertical-align:top;">Telefon</td>
                  <td style="padding:8px 0; border-bottom:1px solid #F0EBE0;">{{ $contact->phone }}</td>
                </tr>
                @if($contact->subject)
                <tr>
                  <td style="padding:8px 0; border-bottom:1px solid #F0EBE0; font-weight:600; color:#1F2A24; vertical-align:top;">Konu</td>
                  <td style="padding:8px 0; border-bottom:1px solid #F0EBE0;">{{ $contact->subject }}</td>
                </tr>
                @endif
                @if($contact->message)
                <tr>
                  <td style="padding:8px 0; border-bottom:1px solid #F0EBE0; font-weight:600; color:#1F2A24; vertical-align:top;">Mesaj</td>
                  <td style="padding:8px 0; border-bottom:1px solid #F0EBE0;">{{ $contact->message }}</td>
                </tr>
                @endif
                @if($contact->source_label || $contact->source_url)
                <tr>
                  <td style="padding:8px 0; border-bottom:1px solid #F0EBE0; font-weight:600; color:#1F2A24; vertical-align:top;">Kaynak</td>
                  <td style="padding:8px 0; border-bottom:1px solid #F0EBE0;">{{ $contact->source_label ?? $contact->source_url }}</td>
                </tr>
                @endif
                <tr>
                  <td style="padding:8px 0; font-weight:600; color:#1F2A24; vertical-align:top;">Tarih</td>
                  <td style="padding:8px 0;">{{ $contact->created_at->format('d.m.Y H:i') }}</td>
                </tr>
              </table>
            </td>
          </tr>

          {{-- CTA: Admin panel --}}
          <tr>
            <td style="padding: 24px 36px 28px; text-align:center;">
              <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin: 0 auto;">
                <tr>
                  <td style="border-radius:10px; background:#3B2568;">
                    <a href="{{ $adminUrl }}" target="_blank" rel="noopener" style="display:inline-block; background:#3B2568; color:#FFFFFF; text-decoration:none; padding:15px 28px; border-radius:10px; font-size:15.5px; font-weight:600; letter-spacing:0.01em;">
                      Panelde Goruntule
                    </a>
                  </td>
                </tr>
              </table>
            </td>
          </tr>

          {{-- Footer --}}
          <tr>
            <td style="background:#14191A; padding: 22px 36px; text-align:center;">
              <p style="margin:0; font-size:12px; color:#8A8276;">
                Bu e-posta {{ $siteName }} iletisim formundan otomatik olarak gonderilmistir.
              </p>
            </td>
          </tr>

        </table>
      </td>
    </tr>
  </table>
</body>
</html>
