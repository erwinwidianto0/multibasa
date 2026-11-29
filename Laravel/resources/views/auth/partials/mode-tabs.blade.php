@props(['active' => 'login'])

<nav class="hm-auth-mode-tabs" aria-label="{{ __('auth.aside_eyebrow') }}">
    <a href="{{ lroute('login') }}"
       class="hm-auth-mode-tab"
       data-active="{{ $active === 'login' ? 'true' : 'false' }}"
       {!! $active === 'login' ? 'aria-current="page"' : '' !!}>
        {{ __('auth.tab_login') }}
    </a>
    <a href="{{ lroute('register') }}"
       class="hm-auth-mode-tab"
       data-active="{{ $active === 'register' ? 'true' : 'false' }}"
       {!! $active === 'register' ? 'aria-current="page"' : '' !!}>
        {{ __('auth.tab_register') }}
    </a>
</nav>
