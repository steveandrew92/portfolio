@extends('layouts.site', ['title' => 'Sign in', 'noindex' => true])

@section('content')
<section class="wrap admin admin--narrow" aria-labelledby="admin-title">
    <p class="eyebrow">Admin</p>
    <h1 class="disp admin__title" id="admin-title">Sign in</h1>

    <form method="POST" action="{{ route('admin.login.submit') }}" class="admin__form">
        @csrf
        <label class="field">Password
            <input type="password" name="password" autocomplete="current-password" required autofocus>
        </label>
        @error('password')<p class="error">{{ $message }}</p>@enderror
        <button type="submit" class="pill">Sign in →</button>
    </form>
</section>
@endsection
