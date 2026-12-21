@if ($errors->any())
    <p class="a-error" role="alert">{{ $errors->first() }}</p>
@endif

<form method="POST" action="{{ route('decora.login.store') }}" novalidate>
    @csrf

    <div class="a-field">
        <label class="a-label" for="email">Email</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="{{ config('dekorasi.login_placeholder.email') }}" autocomplete="username" autofocus required>
    </div>

    <div class="a-field">
        <label class="a-label" for="password">Kata sandi</label>
        <input id="password" name="password" type="password" placeholder="{{ config('dekorasi.login_placeholder.password') }}" autocomplete="current-password" required>
    </div>

    <label class="a-check" for="remember">
        <input id="remember" name="remember" type="checkbox" value="1" @checked(old('remember'))>
        Ingat saya di perangkat ini
    </label>

    <button type="submit">Masuk</button>
</form>
