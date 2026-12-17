<x-layouts.kaal titel="Wachtwoord instellen">
    <h1 class="mb-6 text-2xl font-semibold">Wachtwoord instellen</h1>
    <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <label class="block text-sm font-medium">E-mailadres
            <input name="email" type="email" value="{{ old('email', $request->email) }}" required class="mt-1 block w-full rounded border border-slate-300 px-3 py-2">
        </label>
        <label class="block text-sm font-medium">Nieuw wachtwoord
            <input name="password" type="password" required autocomplete="new-password" class="mt-1 block w-full rounded border border-slate-300 px-3 py-2">
        </label>
        <label class="block text-sm font-medium">Herhaal wachtwoord
            <input name="password_confirmation" type="password" required autocomplete="new-password" class="mt-1 block w-full rounded border border-slate-300 px-3 py-2">
        </label>
        @if ($errors->any()) <p class="text-sm text-red-700">{{ $errors->first() }}</p> @endif
        <button class="w-full rounded bg-slate-900 px-4 py-2 font-medium text-white">Opslaan en inloggen</button>
    </form>
</x-layouts.kaal>
