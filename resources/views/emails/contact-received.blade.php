<!DOCTYPE html>
<html lang="tr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>BRY — Formunuz Bize Ulaştı</title>
</head>
<body style="margin:0; padding:0; background:#F5EFE3; font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; color:#1F2A24; -webkit-font-smoothing: antialiased;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#F5EFE3; padding: 40px 16px;">
    <tr>
      <td align="center">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:600px; background:#FFFFFF; border-radius:14px; overflow:hidden; box-shadow: 0 6px 30px -8px rgba(31,42,36,0.18);">

          {{-- Header / Brand --}}
          <tr>
            <td style="background:#FAF6EC; padding: 40px 36px 36px; text-align:center; border-bottom:1px solid #E8DFC9;">
              @if(!empty($logoUrl))
                <img src="{{ $logoUrl }}" alt="{{ $siteName ?? 'Bilinçli Ritmik Yaşam' }}" height="46" style="display:inline-block; height:46px; width:auto; max-width:180px; margin-bottom:14px;">
              @endif
              <div style="color:#7E5C13; font-size:12px; letter-spacing:0.18em; text-transform:uppercase; margin-bottom:8px;">BRY Online Akademi</div>
              <h1 style="margin:0; color:#3B2568; font-size:26px; font-weight:600; letter-spacing:-0.01em; line-height:1.25;">
                Formunuz Bize Ulaştı
              </h1>
            </td>
          </tr>

          {{-- Body --}}
          <tr>
            <td style="padding: 36px 36px 8px;">
              <p style="margin:0 0 18px; font-size:16px; line-height:1.65; color:#1F2A24;">
                Merhaba <strong>{{ $contact->name }}</strong>,
              </p>
              <p style="margin:0 0 16px; font-size:15.5px; line-height:1.7; color:#3F4A44;">
                Bizimle iletişime geçtiğiniz için teşekkür ederiz. Talebiniz ekibimize iletildi.
              </p>
              <p style="margin:0 0 22px; font-size:15.5px; line-height:1.7; color:#3F4A44;">
                Size en uygun yönlendirmeyi yapabilmek için en kısa sürede dönüş sağlanacaktır.
              </p>
            </td>
          </tr>

          {{-- CTA: Web sitesi --}}
          <tr>
            <td style="padding: 0 36px 28px; text-align:center;">
              <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin: 0 auto;">
                <tr>
                  <td style="border-radius:10px; background:#3B2568;">
                    <a href="{{ $siteUrl ?? 'https://www.bilincliritmikyasam.com' }}" target="_blank" rel="noopener" style="display:inline-block; background:#3B2568; color:#FFFFFF; text-decoration:none; padding:15px 28px; border-radius:10px; font-size:15.5px; font-weight:600; letter-spacing:0.01em;">
                      Web Sitemizi Ziyaret Edin
                    </a>
                  </td>
                </tr>
              </table>
            </td>
          </tr>

          {{-- Signature --}}
          <tr>
            <td style="padding: 0 36px 32px;">
              <p style="margin:0 0 4px; font-size:14.5px; color:#3F4A44; line-height:1.6;">
                Sağlıcakla ve huzurla kalın,
              </p>
              <p style="margin:0; font-size:15px; color:#1F2A24; line-height:1.6;">
                <strong>BRY Destek Ekibi</strong>
              </p>
            </td>
          </tr>

          {{-- Footer --}}
          <tr>
            <td style="background:#14191A; padding: 22px 36px; text-align:center;">
              <p style="margin:0 0 8px; font-size:12.5px; color:#C8C2B5; line-height:1.6;">
                Bilinçli Ritmik Yaşam (BRY) Metodu ile ilgili bilgilendirme e-postalarını almaktasınız. Bu e-postalar, kendinizi bütünsel olarak tanımanıza ve yaşamınızı daha bilinçli seçimlerle yönlendirebilmenize destek olmak amacıyla gönderilmektedir.
              </p>
              <p style="margin:0; font-size:12px; color:#8A8276;">
                © {{ date('Y') }} {{ $siteName ?? 'Bilinçli Ritmik Yaşam' }}
              </p>
            </td>
          </tr>

        </table>
      </td>
    </tr>
  </table>
</body>
</html>
