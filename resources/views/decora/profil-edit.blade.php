@extends('decora.layouts.profil')

@section('title', 'Edit Profil')
@section('crumb')Profil › <b>Edit</b>@endsection

@section('content')
    <style>
        .pp-form { max-width: 560px; border-radius: 18px; background: var(--pp-card); box-shadow: var(--pp-shadow); padding: 20px; display: grid; gap: 14px; }
        .pp-form label { display: grid; gap: 6px; font-size: 13px; font-weight: 600; color: var(--pp-ink-2); }
        .pp-form input { min-height: 42px; padding: 8px 12px; border-radius: 12px; border: 1px solid var(--pp-border); background: var(--pp-page); color: var(--pp-ink); font: inherit; font-weight: 400; }
        .pp-form .pp-hint { font-size: 12px; color: var(--pp-muted); font-weight: 400; }
        .pp-form .pp-err { font-size: 12px; color: var(--pp-bad); font-weight: 400; }
        .pp-form h2 { margin: 8px 0 0; font-size: 1rem; }
        .pp-btn-save { justify-self: start; min-height: 42px; padding: 10px 18px; border-radius: 999px; border: 0; background: var(--pp-side); color: var(--pp-side-ink); font: inherit; font-size: 13px; cursor: pointer; }
        .pp-flash { max-width: 560px; margin-bottom: 14px; padding: 10px 14px; border-radius: 12px; background: var(--pp-mint); font-size: 13px; }
        .pp-flash--error { background: var(--pp-rose); }
    </style>

    <h1 style="margin:0 0 18px;font-size:1.5rem;font-weight:700">Edit Profil</h1>

    @if (session('status'))
        <div class="pp-flash">{{ session('status') }}</div>
    @endif

    <form method="post" action="{{ route('decora.profil.update') }}" class="pp-form">
        @csrf
        @method('put')

        <label>Nama lengkap
            <input name="name" value="{{ old('name', $user->name) }}" required>
            @error('name')<span class="pp-err">{{ $message }}</span>@enderror
        </label>

        <label>Alamat email
            <input type="email" name="email" value="{{ old('email', $user->email) }}" required>
            @error('email')<span class="pp-err">{{ $message }}</span>@enderror
        </label>

        <h2>Ganti kata sandi</h2>
        <p class="pp-hint" style="margin:0">Kosongkan jika tidak ingin mengganti kata sandi.</p>

        <label>Kata sandi saat ini
            <input type="password" name="current_password" autocomplete="current-password">
            @error('current_password')<span class="pp-err">{{ $message }}</span>@enderror
        </label>

        <label>Kata sandi baru
            <input type="password" name="password" autocomplete="new-password">
            <span class="pp-hint">Minimal 8 karakter.</span>
            @error('password')<span class="pp-err">{{ $message }}</span>@enderror
        </label>

        <label>Ulangi kata sandi baru
            <input type="password" name="password_confirmation" autocomplete="new-password">
        </label>

        <button type="submit" class="pp-btn-save">Simpan perubahan</button>
    </form>
@endsection
