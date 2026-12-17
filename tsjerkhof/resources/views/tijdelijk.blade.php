<x-layouts.kaal :titel="$organisatie->naam">
    <h1 class="text-2xl font-semibold">{{ $organisatie->naam }}</h1>
    @isset($plek) <p>{{ $plek->code }}</p> @endisset
</x-layouts.kaal>
