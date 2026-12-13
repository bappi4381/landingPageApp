<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/sellpage.css') }}?v={{ @filemtime(public_path('css/sellpage.css')) }}">
</head>
<body class="bg-canvas min-h-screen grid place-items-center font-sans antialiased">
<form method="POST" action="{{ route('admin.login.post') }}" class="w-full max-w-sm rounded-2xl bg-white border border-brand-100 p-8 shadow-sm">
    @csrf
    <div class="flex items-center gap-2 mb-6">
        <span class="grid place-items-center w-9 h-9 rounded-xl bg-brand text-white font-bold">S</span>
        <span class="text-lg font-bold">{{ config('app.name') }}</span>
    </div>
    @if ($errors->any())<p class="mb-4 rounded-lg bg-red-50 text-red-700 text-sm px-3 py-2">{{ $errors->first() }}</p>@endif
    <label class="block text-sm font-medium mb-1">Email</label>
    <input type="email" name="email" value="{{ old('email') }}" required autofocus class="w-full rounded-xl border border-gray-200 px-3 py-2.5 mb-4 outline-none focus:border-brand">
    <label class="block text-sm font-medium mb-1">Password</label>
    <input type="password" name="password" required class="w-full rounded-xl border border-gray-200 px-3 py-2.5 mb-4 outline-none focus:border-brand">
    <label class="flex items-center gap-2 text-sm text-gray-500 mb-5"><input type="checkbox" name="remember"> Remember me</label>
    <button class="w-full rounded-xl bg-brand text-white font-medium py-2.5 hover:opacity-90">Log in</button>
    <p class="mt-4 text-xs text-gray-400 text-center">Demo: admin@sellpage.test / password</p>
</form>
</body>
</html>
