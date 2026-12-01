<!DOCTYPE html>
<html lang="km">

<head>
    <meta charset="UTF-8">

    <style>
        @font-face {
            font-family: 'Khmer';
            src: url('{{ storage_path('fonts/NotoSansKhmer-Regular.ttf') }}') format('truetype');
            font-weight: normal;
        }

        @font-face {
            font-family: 'Khmer';
            src: url('{{ storage_path('fonts/NotoSansKhmer-Bold.ttf') }}') format('truetype');
            font-weight: bold;
        }

        @page {
            size: A4 portrait;
            margin: 12mm 9mm;
        }

        body {
            font-family: 'Khmer', sans-serif;
            font-size: 9px;
            line-height: 1.6;
            color: #222;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        .header-table {
            margin-bottom: 8px;
        }

        .header-table td {
            vertical-align: middle;
        }

        .logo-cell {
            width: 18%;
        }

        .organization-logo {
            max-width: 75px;
            max-height: 75px;
        }

        .organization-cell {
            width: 62%;
            text-align: center;
            font-size: 9px;
        }

        .organization-name {
            font-size: 13px;
            font-weight: bold;
        }

        .customer-cell {
            width: 20%;
            text-align: right;
        }

        .report-heading {
            text-align: center;
            margin: 10px 0;
        }

        .report-title {
            font-size: 15px;
            font-weight: bold;
        }

        .report-subtitle {
            font-size: 10px;
        }

        .info-table {
            margin-bottom: 12px;
        }

        .info-table td {
            width: 50%;
            padding: 4px 5px;
            border: 1px solid #777;
        }

        .data-table {
            table-layout: fixed;
            margin-top: 8px;
        }

        .data-table th,
        .data-table td {
            border: 1px solid #555;
            padding: 5px 3px;
            vertical-align: middle;
            word-wrap: break-word;
        }

        .data-table th {
            text-align: center;
            font-weight: bold;
            background: #f0f0f0;
        }

        .center {
            text-align: center;
        }

        .right {
            text-align: right;
        }

        .total-row td {
            font-weight: bold;
        }

        .signature-table {
            margin-top: 28px;
            page-break-inside: avoid;
        }

        .signature-table td {
            width: 25%;
            text-align: center;
            vertical-align: top;
            padding: 5px;
        }

        .signature-space {
            height: 65px;
        }

        .muted {
            color: #777;
            font-size: 8px;
        }

        .description-cell {
            font-size: 8px;
        }
    </style>
</head>

<body>
    <!-- @php
        $record = $report['maintenance_record'];
    @endphp -->

    @include('reports.pdf.partials.header', [
        'title' => 'របាយការណ៍គ្រឿងបន្លាស់ និងការងារជួសជុល',
        'subtitle' => 'Spare Parts and Repair Work Report',
    ])

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 5%">ល.រ</th>
                <th style="width: 25%">ការងារជួសជុល / បរិយាយ</th>
                <th style="width: 20%">ឈ្មោះគ្រឿងបន្លាស់</th>
                <th style="width: 10%">លេខកូដ</th>
                <th style="width: 8%">បរិមាណ</th>
                <th style="width: 8%">ឯកតា</th>
                <th style="width: 11%">តម្លៃឯកតា</th>
                <th style="width: 13%">តម្លៃសរុប</th>
            </tr>
        </thead>

        <tbody>
            @forelse (($report['rows'] ?? []) as $index => $row)
                <tr>
                    <td class="center">{{ $index + 1 }}</td>

                    <td class="description-cell">
                        {{ $row['work_description'] ?? '' }}

                        @if (!empty($row['defect_type']))
                            <div class="muted">
                                {{ $row['defect_type'] }}
                            </div>
                        @endif

                        @if (!empty($row['visit_number']))
                            <div class="muted">
                                Visit {{ $row['visit_number'] }}
                            </div>
                        @endif
                    </td>

                    <td>{{ $row['part_name'] ?? '—' }}</td>
                    <td class="center">{{ $row['part_code'] ?? '—' }}</td>

                    <td class="center">
                        {{ isset($row['quantity']) ? number_format((float) $row['quantity'], 3) : '—' }}
                    </td>

                    <td class="center">{{ $row['unit'] ?? '—' }}</td>

                    <td class="right">
                        {{ isset($row['unit_cost']) ? number_format((float) $row['unit_cost'], 2) : '—' }}
                    </td>

                    <td class="right">
                        {{ isset($row['total_cost']) ? number_format((float) $row['total_cost'], 2) : '—' }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="center">
                        មិនមានទិន្នន័យគ្រឿងបន្លាស់ ឬការងារជួសជុល
                    </td>
                </tr>
            @endforelse

            <tr class="total-row">
                <td colspan="7" class="right">
                    តម្លៃសរុប
                </td>
                <td class="right">
                    {{ number_format((float) ($report['total'] ?? 0), 2) }}
                </td>
            </tr>
        </tbody>
    </table>

    <div style="margin-top: 10px;">
        <strong>កំណត់សម្គាល់៖</strong>
        {{ $record->notes ?? '' }}
    </div>

    @include('reports.pdf.partials.signatures', ['report' => $report])
</body>

</html>