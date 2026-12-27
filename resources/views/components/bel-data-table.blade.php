@props([
    'headers' => [],
])

<div {{ $attributes->merge(['class' => 'bel-table-wrap']) }}>
    <table class="bel-table">
        @if (! empty($headers))
            <thead>
                <tr>
                    @foreach ($headers as $header)
                        <th scope="col">{{ $header }}</th>
                    @endforeach
                </tr>
            </thead>
        @endif
        <tbody>
            {{ $slot }}
        </tbody>
    </table>
</div>
