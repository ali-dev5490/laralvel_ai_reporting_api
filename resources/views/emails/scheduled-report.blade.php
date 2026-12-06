<x-mail::message>
# {{ $report->title }}

@if($report->summary)
{{ $report->summary }}
@endif

**Rows:** {{ count($payload['rows'] ?? []) }}

@if(count($topRows) > 0)
| @foreach(array_keys($topRows[0]) as $h) {{ $h }} | @endforeach
| @foreach(array_keys($topRows[0]) as $h) --- | @endforeach
@foreach($topRows as $row)
| @foreach($row as $cell) {{ $cell }} | @endforeach
@endforeach
@endif

<x-mail::button :url="$downloadUrl">
Download full report
</x-mail::button>

[Unsubscribe]({{ $unsubscribeUrl }})
</x-mail::message>