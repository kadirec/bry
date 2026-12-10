{{-- Matematik captcha alanı --}}
<div class="captcha-field" style="display:flex; align-items:flex-end; gap:12px; flex-wrap:wrap;">
    <div style="flex:1; min-width:180px;">
        <label for="captcha_{{ $formId ?? 'default' }}">Güvenlik Sorusu — <strong>{{ $formCaptchaQuestion }}</strong></label>
        <input id="captcha_{{ $formId ?? 'default' }}" type="text" name="captcha" autocomplete="off" inputmode="numeric" maxlength="3" placeholder="Cevabı yazın" required style="width:100%;" />
    </div>
</div>
@error('captcha') <div style="color:#C1121F; font-size:13px; margin-top:4px;">{{ $message }}</div> @enderror
