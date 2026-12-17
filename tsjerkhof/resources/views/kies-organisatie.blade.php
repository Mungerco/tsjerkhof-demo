<x-layouts.kaal titel="Kies een begraafplaats">
    <h1 class="mb-6 text-2xl font-semibold">Kies een begraafplaats</h1>
    <ul class="divide-y divide-slate-200 rounded border border-slate-200 bg-white">
        @forelse ($organisaties as $o)
            <li><a class="block px-4 py-3 hover:bg-slate-50" href="{{ url($o->slug) }}">{{ $o->naam }}</a></li>
        @empty
            <li class="px-4 py-3 text-slate-600">U bent nog niet aan een begraafplaats gekoppeld.</li>
        @endforelse
    </ul>
    <form method="POST" action="{{ route('logout') }}" class="mt-6">@csrf<button class="text-sm underline">Uitloggen</button></form>
</x-layouts.kaal>
