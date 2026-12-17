<x-emails.process-notification :title="$title" :subtitle="$intro" :message="$message">
    @if($highlightLabel)
        <div class="highlight">
            <div class="label">{{ $highlightLabel }}</div>
            <div class="value">{{ $highlightValue }}</div>
        </div>
    @endif

    @foreach($paragraphs as $paragraph)
        <p>{{ $paragraph }}</p>
    @endforeach

    @foreach($sections as $section)
        @if(!empty($section['heading']))
            <h2>{{ $section['heading'] }}</h2>
        @endif
        @if(!empty($section['rows']))
            <table class="details">
                @foreach($section['rows'] as $label => $value)
                    <tr>
                        <td>{{ $label }}</td>
                        <td>{{ $value ?: 'N/A' }}</td>
                    </tr>
                @endforeach
            </table>
        @endif
    @endforeach

    @if($actionUrl)
        <p style="margin-top: 20px;">
            <a href="{{ $actionUrl }}" class="button">{{ $actionLabel ?: 'Open Portal' }}</a>
        </p>
    @endif
</x-emails.process-notification>
