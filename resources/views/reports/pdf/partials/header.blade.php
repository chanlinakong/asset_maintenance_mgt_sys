@php
    $organization = $report['organization'] ?? [];
    $customer = $report['customer'] ?? [];
    $record = $report['maintenance_record'];
    $vehicle = $report['vehicle'] ?? $record->vehicle;
    $logoPath = !empty($organization['logo'])
        ? public_path($organization['logo'])
        : null;
    $typeValue = is_object($record->type)
        ? ($record->type->value ?? '')
        : $record->type;

    $statusValue = is_object($record->status)
        ? ($record->status->value ?? '')
        : $record->status;
@endphp

<table class="header-table">
    <tr>
        <td class="logo-cell">
            @if ($logoPath && file_exists($logoPath))
                <img src="{{ $logoPath }}" class="organization-logo" alt="Logo">
            @endif
        </td>

        <td class="organization-cell">
            <div class="organization-name">
                {{ $organization['name'] ?? 'Organization Name' }}
            </div>

            <div>{{ $organization['address'] ?? '' }}</div>

            @if (!empty($organization['phone']))
                <div>{{ $organization['phone'] }}</div>
            @endif
        </td>

        <td class="customer-cell">
            {{ $customer['name'] ?? '' }}
        </td>
    </tr>
</table>

<div class="report-heading">
    <div class="report-title">{{ $title }}</div>
    @if (!empty($subtitle))
        <div class="report-subtitle">{{ $subtitle }}</div>
    @endif
</div>

<table class="info-table">
    <tr>
        <td>
            <strong>លេខរបាយការណ៍៖</strong>
            {{ $report['report_number'] ?? '' }}
        </td>
        <td>
            <strong>កាលបរិច្ឆេទ៖</strong>
            {{ $record->reported_at?->format('d/m/Y') ?? $record->created_at?->format('d/m/Y') ?? '' }}
        </td>
    </tr>
    <tr>
        <td>
            <strong>លេខកូដយានយន្ត៖</strong>
            {{ $vehicle?->vehicle_code ?? '' }}
        </td>
        <td>
            <strong>ឈ្មោះយានយន្ត៖</strong>
            {{ $vehicle?->vehicle_name ?? $vehicle?->name ?? '' }}
        </td>
    </tr>
    <tr>
        <td>
            <strong>ប្រភេទការថែទាំ៖</strong>
            {{ $typeValue ?? '' }}
        </td>
        <td>
            <strong>ស្ថានភាព៖</strong>
            {{ $statusValue ?? '' }}
        </td>
    </tr>
</table>