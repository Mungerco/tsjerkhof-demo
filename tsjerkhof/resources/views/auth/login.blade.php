<x-layouts.kaal titel="Inloggen">
    <h1 class="mb-6 text-2xl font-semibold">Inloggen</h1>
    @if (session('status'))
        <p class="mb-4 rounded bg-emerald-50 p-3 text-sm text-emerald-800">{{ session('status') }}</p>
    @endif
    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf
        <label class="block text-sm font-medium">E-mailadres
            <input name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                   class="mt-1 block w-full rounded border border-slate-300 px-3 py-2">
        </label>
        <label class="block text-sm font-medium">Wachtwoord
            <input name="password" type="password" required autocomplete="current-password"
                   class="mt-1 block w-full rounded border border-slate-300 px-3 py-2">
        </label>
        @error('email') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember"> Ingelogd blijven</label>
        <button class="w-full rounded bg-slate-900 px-4 py-2 font-medium text-white">Inloggen</button>
    </form>
    <p class="mt-6 text-sm"><a class="underline" href="{{ route('password.request') }}">Wachtwoord vergeten?</a></p>
</x-layouts.kaal>
