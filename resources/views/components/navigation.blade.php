<nav>
    @auth
        {{-- keep your existing task links here --}}
        <div class="nav-link">{{ auth()->user()->name }}</div>
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <x-button type="submit" variant="outline">Log out</x-button>
        </form>
    @endauth

    @guest
        <a href="{{ route('login') }}" class="nav-link">Log in</a>
        <a href="{{ route('register') }}" class="nav-link">Register</a>
    @endguest
</nav>