<div style="display:flex;flex-direction:column;gap:0.5rem;">
    <span style="font-size:0.875rem;font-weight:500;">
        Security Verification <span style="color:#dc2626;">*</span>
    </span>
    <div style="display:flex;flex-wrap:wrap;align-items:center;gap:0.625rem;">
        <img src="{{ route('captcha.image', ['scope' => 'admin_login', 'v' => $seed]) }}"
             alt="Numeric security captcha image"
             style="height:2.75rem;width:auto;border-radius:0.5rem;border:1px solid #d4d4d8;background:#e8eef7;">
        <button type="button"
                wire:click="refreshCaptcha"
                style="min-height:2.5rem;padding:0.375rem 0.75rem;border-radius:0.5rem;border:1px solid #12305A;color:#12305A;background:#ffffff;font-size:0.75rem;font-weight:600;cursor:pointer;">
            Refresh Code
        </button>
    </div>
</div>
