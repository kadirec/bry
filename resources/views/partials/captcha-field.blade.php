{{-- Matematik captcha — kompakt, yan yana --}}
@php
    if (! session()->has('form_captcha')) {
        $a = random_int(2, 9);
        $b = random_int(2, 9);
        session(['form_captcha'   => (string) ($a + $b)]);
        session(['form_captcha_q' => "$a + $b = ?"]);
    }
    $captchaQ = session('form_captcha_q');
@endphp
<div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap; margin:6px 0;">
    <span style="font-size:14px; white-space:nowrap;"><strong>{{ $captchaQ }}</strong></span>
    <input type="text" name="captcha" id="captcha_{{ $formId ?? 'default' }}" autocomplete="off" inputmode="numeric" maxlength="3" placeholder="?" required style="width:60px; text-align:center; padding:6px 8px; font-size:15px; border-radius:6px; border:1px solid rgba(128,128,128,0.4);" />
    @error('captcha') <span style="color:#C1121F; font-size:13px;">{{ $message }}</span> @enderror
</div>
