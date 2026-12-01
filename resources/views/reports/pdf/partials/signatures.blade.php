@php
    $signatures = $report['signatures'] ?? [];
@endphp

<table class="signature-table">
    <tr>
        <td>
            <strong>{{ $signatures['requested_by'] ?? 'Requested By' }}</strong>
            <div class="signature-space"></div>
            <div>ឈ្មោះ និងហត្ថលេខា</div>
        </td>
        <td>
            <strong>{{ $signatures['prepared_by'] ?? 'Prepared By' }}</strong>
            <div class="signature-space"></div>
            <div>ឈ្មោះ និងហត្ថលេខា</div>
        </td>
        <td>
            <strong>{{ $signatures['checked_by'] ?? 'Checked By' }}</strong>
            <div class="signature-space"></div>
            <div>ឈ្មោះ និងហត្ថលេខា</div>
        </td>
        <td>
            <strong>{{ $signatures['approved_by'] ?? 'Approved By' }}</strong>
            <div class="signature-space"></div>
            <div>ឈ្មោះ និងហត្ថលេខា</div>
        </td>
    </tr>
</table>