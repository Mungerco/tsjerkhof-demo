<x-layouts.kaal titel="Geen toegang">
    <h1 class="mb-4 text-2xl font-semibold">{{ $exception->getMessage() ?: 'Geen toegang' }}</h1>
    <p class="text-slate-600">U bent ingelogd, maar niet als gebruiker van deze begraafplaats.</p>
    <p class="mt-6"><a class="underline" href="{{ url('/') }}">Naar uw begraafplaatsen</a></p>
</x-layouts.kaal>
