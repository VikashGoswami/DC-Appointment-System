@if (filament()->auth()->check())
    @php
        $user = filament()->auth()->user();
    @endphp
    <div style="margin-top:auto;padding:0.875rem 1rem;border-top:1px solid rgba(148,163,184,0.25);">
        <div style="margin-bottom:0.625rem;">
            <div style="font-size:0.8125rem;font-weight:600;line-height:1.25;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                {{ $user?->name }}
            </div>
            @if (isset($user?->role))
                <div style="font-size:0.75rem;opacity:0.7;margin-top:0.125rem;">
                    {{ $user->role->label('en') }}
                </div>
            @endif
        </div>

        <form method="POST" action="{{ filament()->getLogoutUrl() }}">
            @csrf
            <button type="submit"
                    style="width:100%;display:inline-flex;align-items:center;justify-content:center;gap:0.5rem;padding:0.5rem 0.75rem;border-radius:0.5rem;border:1px solid rgba(220,38,38,0.35);background:rgba(220,38,38,0.08);color:#dc2626;font-size:0.8125rem;font-weight:600;cursor:pointer;">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" style="width:1rem;height:1rem;flex-shrink:0;" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                </svg>
                <span>Sign out</span>
            </button>
        </form>
    </div>
@endif
