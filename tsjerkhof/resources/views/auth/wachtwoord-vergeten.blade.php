<x-layouts.kaal titel="Wachtwoord vergeten">
    <h1 class="mb-6 text-2xl font-semibold">Wachtwoord vergeten</h1>
    @if (session('status'))
        <p class="mb-4 rounded bg-emerald-50 p-3 text-sm text-emerald-800">{{ session('status') }}</p>
    @endif
    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf
        <label class="block text-sm font-medium">E-mailadres
            <input name="email" type="email" value="{{ old('email') }}" required autofocus class="mt-1 block w-full rounded border border-slate-300 px-3 py-2">
        </label>
        @error('email') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
        <button class="w-full rounded bg-slate-900 px-4 py-2 font-medium text-white">Stuur een herstellink</button>
    </form>
</x-layouts.kaal>
