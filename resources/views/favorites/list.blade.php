@if ($songs->isEmpty())
    <x-empty-state title="No saved songs found" message="The songs you saved may have been removed. Save another from any song page." />
@else
    <ul class="md:grid md:grid-cols-2 md:gap-x-10">
        @foreach ($songs as $song)
            <x-song-row :song="$song" />
        @endforeach
    </ul>
@endif
