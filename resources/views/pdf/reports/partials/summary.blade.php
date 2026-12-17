<table class="summary">
    <tr>
        @foreach ($summary as $label => $value)
            <td>
                <div class="summary-label">{{ $label }}</div>
                <div class="summary-value">{{ $value }}</div>
            </td>
        @endforeach
    </tr>
</table>
