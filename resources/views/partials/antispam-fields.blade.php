{{-- Anti-spam: honeypot + zaman damgası --}}
<div aria-hidden="true" style="position:absolute;left:-9999px;top:-9999px;height:0;width:0;overflow:hidden;">
    <label for="website_url_{{ $formId ?? 'default' }}">Website'nizi girin</label>
    <input type="text" name="website_url" id="website_url_{{ $formId ?? 'default' }}" value="" tabindex="-1" autocomplete="off" />
</div>
<input type="hidden" name="_form_token" value="{{ time() }}" />
