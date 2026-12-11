{{-- Cloudflare Turnstile --}}
<div class="cf-turnstile" data-sitekey="{{ config('services.turnstile.site_key') }}" data-theme="light"></div>
@error('cf-turnstile-response') <span style="color:#C1121F; font-size:13px;">{{ $message }}</span> @enderror
