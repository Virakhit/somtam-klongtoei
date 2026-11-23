<x-back-office-layout :title="$title" body-class="sign-in-page">
    <main class="sign-in" aria-labelledby="account-title">
        <header class="sign-in__heading">
            <img src="{{ asset('images/somtam-jim-jum-mark.webp') }}" width="72" height="72" alt="">
            <h1 id="account-title">{{ $title }}</h1>
        </header>

        @if (session('status'))
            <p role="status">{{ session('status') }}</p>
        @endif
        @yield('content')
    </main>
</x-back-office-layout>
