@php
    /*
    | REPORT INFORMATION
    */

    $vehicle = $report['vehicle'] ?? null;

    $reportNumber = $report['report_number'] ?? '—';

    $registrationNumber = data_get($vehicle, 'registration_number', '—');
    $vehicleType = data_get($vehicle, 'type.value')
        ?? data_get($vehicle, 'type')
        ?? '—';

    $customerData = $report['customer'] ?? null;

    $customer = data_get($customerData, 'name')
        ?? (is_string($customerData) ? $customerData : null)
        ?? data_get($vehicle, 'customer.name')
        ?? '—';

    $startDate = $report['start_date'] ?? null;
    $endDate = $report['end_date'] ?? null;

    /*
    | DATE FORMAT
    */

    $formatDate = function ($date) {
        if (empty($date)) {
            return '—';
        }

        try {
            return $date instanceof \DateTimeInterface
                ? $date->format('d/m/Y')
                : \Carbon\Carbon::parse($date)->format('d/m/Y');
        } catch (\Throwable $e) {
            return (string) $date;
        }
    };

    /*
    | TABLE DATA
    */

    $rows = collect($report['rows'] ?? [])->values();

    $formatQuantity = function ($quantity) {
        if ($quantity === null || $quantity === '') {
            return '';
        }

        return is_numeric($quantity)
            ? number_format((float) $quantity, 1)
            : $quantity;
    };

    $fontData = function (string $file) {
        $path = public_path('fonts/' . $file);

        return is_file($path)
            ? 'data:font/ttf;base64,' . base64_encode(file_get_contents($path))
            : '';
    };

    /*
    | COMPANY INFORMATION
    */

    $companyName = 'ផត អេឃ្វីបមុិន ឯ.ក';

    $companyAddress = 'អាស័យដ្ឋាន: អាគាលេខ៦៤៩ តិរវិថីព្រះស៊ីសុវត្ថិ សង្កាត់ស្រះចក ខណ្ឌដូនពេញ រាជធានីភ្នំពេញ';

    $companyPhone = '+855 61 444 555 / 70 465 659';
@endphp

<!DOCTYPE html>
<html lang="km">

<head>
    <meta charset="UTF-8">

    <title>របាយការណ៍សេវាកម្ម - {{ $reportNumber }}</title>

    <style>
        /*
        |
        | A4 portrait with 17mm printable white space on every side.
        | Do not add another page wrapper margin.
        |
        */

        @page {
            size: A4 portrait;
            margin: 17mm 17mm 17mm 17mm;
        }

        * {
            box-sizing: border-box;
        }

        html,
        body {
            margin: 0;
            padding: 0;
            background: #FFFFFF;
        }

        body {
            font-family: "Battambang", sans-serif;
            font-size: 8.5pt;
            line-height: 1.5;
            color: #000000;
        }

        /*

        | FONTS

        */

        @font-face {
            font-family: "Battambang";
            font-style: normal;
            font-weight: normal;
            src: url("{{ $fontData('Battambang-Regular.ttf') }}") format("truetype");
        }

        @font-face {
            font-family: "Battambang";
            font-style: normal;
            font-weight: bold;
            src: url("{{ $fontData('Battambang-Bold.ttf') }}") format("truetype");
        }

        @font-face {
            font-family: "Moul";
            font-style: normal;
            font-weight: normal;
            src: url("{{ $fontData('Moul-Regular.ttf') }}") format("truetype");
        }

        @font-face {
            font-family: "Inter";
            font-style: normal;
            font-weight: normal;
            src: url("{{ $fontData('Inter-Regular.ttf') }}") format("truetype");
        }

        .latin {
            font-family: "Inter", Arial, sans-serif;
        }

        /*

        | PAGE CONTENT

        */

        .report-page {
            width: 100%;
            margin: 0;
            padding: 0;
            /* border: 1px dashed red; */
        }

        /*

        | COMPANY HEADER

        */

        .header {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 1pt solid #000000;
            margin: 0 0 10px;
        }

        .header td {
            vertical-align: middle;
            padding: 0 3px 7px;
        }

        .header-left {
            width: 32%;
            text-align: left;
        }

        .header-center {
            width: 32%;
            text-align: center;
        }

        .header-right {
            width: 36%;
            text-align: right;
            font-size: 7pt;
            line-height: 1.6;
            color: #000000;
        }

        .company-name {
            color: #000000;
            font-family: "Moul", "Battambang", sans-serif;
            font-size: 10pt;
            line-height: 1.7;
        }

        .company-subtitle {
            margin-top: 2px;
            color: #000000;
            font-family: "Inter", Arial, sans-serif;
            font-size: 5.5pt;
        }

        .report-title {
            color: #000000;
            font-family: "Moul", "Battambang", sans-serif;
            font-size: 12pt;
            line-height: 1.7;
        }

        /*
        | CUSTOMER AND VEHICLE INFORMATION
        | No outer border.
        | No internal divider.
        | No background color.
        */

        .info-table {
            width: 100%;
            border-collapse: collapse;
            border: none;
            margin: 0 0 12px;
            padding: 0;
            background: #FFFFFF;
        }

        .info-table td {
            width: 50%;
            padding: 2px 5px 2px 0;
            vertical-align: top;
            border: none;
        }

        .info-line {
            margin: 1px 0;
            line-height: 1.8;
        }

        .info-label {
            color: #000000;
            font-weight: bold;
        }

        .info-value {
            color: #000000;
        }

        .report-number {
            font-family: "Inter", Arial, sans-serif;
            font-weight: bold;
            color: #000000;
        }

        /*

        | SECTION HEADING

        */

        .section-heading {
            margin: 5px 0 6px;
            padding: 0;
            border: none;
            color: #000000;
            font-size: 9pt;
            font-weight: bold;
            line-height: 1.6;
        }

        /*
        | REPAIR TABLE
        */

        .repair-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            font-size: 7.5pt;
            line-height: 1.4;
        }

        .repair-table thead {
            display: table-header-group;
        }

        .repair-table tr {
            page-break-inside: avoid;
        }

        .repair-table th {
            padding: 5px 3px;
            background: #FFFFFF;
            color: #000000;
            font-weight: bold;
            text-align: center;
            vertical-align: middle;
            border: 0.7pt solid #000000;
        }

        .repair-table td {
            padding: 4px;
            background: #FFFFFF;
            border: 0.5pt solid #000000;
            vertical-align: middle;
            color: #000000;
            word-wrap: break-word;
        }

        .repair-table .number,
        .repair-table .quantity {
            text-align: center;
            font-family: "Inter", Arial, sans-serif;
        }

        /*
        | COMMENTS
        | Text only. No outer border, no writing lines.
        */

        .comments-section {
            margin-top: 10px;
            page-break-inside: avoid;
        }

        .comments-title {
            margin-bottom: 3px;
            color: #000000;
            font-weight: bold;
            font-size: 8.5pt;
        }

        .comments-box {
            min-height: 15mm;
            border: none;
            padding: 0;
            background: #FFFFFF;
        }

        /*
        | SIGNATURES
        */

        .signature-section {
            margin-top: 8px;
            page-break-inside: avoid;
        }

        .signature-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .signature-table td {
            width: 33.333%;
            padding: 0 7px;
            text-align: center;
            vertical-align: top;
            font-size: 7.5pt;
            line-height: 1.6;
        }

        .signature-title {
            color: #000000;
            font-weight: bold;
            font-size: 8.5pt;
        }

        .signature-space {
            height: 12mm;
        }

        .signature-line {
            height: 2px;
            margin: 0 12px 3px;
            border-bottom: 0.5pt dotted #000000;
        }

        .signature-caption {
            color: #000000;
            font-size: 7pt;
        }
    </style>
</head>

<body>

    <div class="report-page">

        {{-- COMPANY HEADER --}}

        <table class="header">
            <tr>
                <td class="header-left">
                    <div class="company-name">
                        {{ $companyName }}
                    </div>

                    <div class="company-subtitle">
                        SERVICE & MAINTENANCE
                    </div>
                </td>

                <td class="header-center">
                    <div class="report-title">
                        របាយការណ៍សេវាកម្ម
                    </div>
                </td>

                <td class="header-right">
                    <div>
                        {{ $companyAddress }}
                    </div>

                    <div>
                        ទំនាក់ទំនង:
                        <span class="latin">{{ $companyPhone }}</span>
                    </div>
                </td>
            </tr>
        </table>

        {{-- CUSTOMER AND VEHICLE INFORMATION --}}

        <table class="info-table">
            <tr>
                <td>
                    <div class="info-line">
                        <span class="info-label">អតិថិជន :</span>
                        <span class="info-value">{{ $customer }}</span>
                    </div>

                    <div class="info-line">
                        <span class="info-label">ប្រភេទគ្រឿងចក្រ/រថយន្ត :</span>
                        <span class="info-value">{{ $vehicleType }}</span>
                    </div>

                    <div class="info-line">
                        <span class="info-label">ស្លាកលេខគ្រឿងចក្រ/រថយន្ត :</span>
                        <span class="info-value latin">{{ $registrationNumber }}</span>
                    </div>
                </td>

                <td>
                    <div class="info-line">
                        <span class="info-label">របាយការណ៍លេខ :</span>
                        <span class="report-number">{{ $reportNumber }}</span>
                    </div>

                    <div class="info-line">
                        <span class="info-label">កាលបរិច្ឆេទចាប់ផ្តើម :</span>
                        <span class="info-value latin">{{ $formatDate($startDate) }}</span>
                    </div>

                    <div class="info-line">
                        <span class="info-label">កាលបរិច្ឆេទបញ្ចប់ :</span>
                        <span class="info-value latin">{{ $formatDate($endDate) }}</span>
                    </div>
                </td>
            </tr>
        </table>

        {{-- SECTION HEADING --}}

        <div class="section-heading">
            ការអនុវត្តការងារជួសជុល
        </div>

        {{-- REPAIR TABLE --}}

        <table class="repair-table">

            <colgroup>
                <col style="width: 6%">
                <col style="width: 18%">
                <col style="width: 24%">
                <col style="width: 16%">
                <col style="width: 9%">
                <col style="width: 13%">
                <col style="width: 14%">
            </colgroup>

            <thead>
                <tr>
                    <th>ល.រ</th>
                    <th>ប្រភេទកំហូច</th>
                    <th>ការអនុវត្តការងារជួសជុល</th>
                    <th>សម្ភារៈផ្លាស់ប្តូរ</th>
                    <th>បរិមាណ</th>
                    <th>ប្រភពសម្ភារៈ</th>
                    <th>ចំណាំ</th>
                </tr>
            </thead>

            <tbody>

                @forelse ($rows as $rowIndex => $row)

                    <tr>
                        <td class="number">
                            {{ $rowIndex + 1 }}
                        </td>

                        <td>
                            {{ $row['defect_title'] ?? '' }}
                        </td>

                        <td>
                            {{ $row['work_description'] ?? '' }}
                        </td>

                        <td>
                            {{ $row['part_name'] ?? '' }}
                        </td>

                        <td class="quantity">
                            {{ $formatQuantity($row['quantity'] ?? '') }}
                        </td>

                        <td>
                            {{ $row['part_resource'] ?? '' }}
                        </td>

                        <td>
                            {{ $row['note'] ?? '' }}
                        </td>
                    </tr>

                @empty

                    <tr>
                        <td colspan="7" style="text-align: center; padding: 8px;">
                            មិនមានទិន្នន័យជួសជុល
                        </td>
                    </tr>

                @endforelse

            </tbody>
        </table>

        {{-- COMMENTS --}}

        <div class="comments-section">
            <div class="comments-title">
                មតិយោបល់ :
            </div>

            <div class="comments-box"></div>
        </div>

        {{-- SIGNATURES --}}

        <div class="signature-section">

            <table class="signature-table">
                <tr>
                    <td>
                        <div class="signature-title">
                            ជួសជុលដោយ
                        </div>

                        <div class="signature-space"></div>

                        <div class="signature-line"></div>

                        <div class="signature-caption">
                            ហត្ថលេខា
                        </div>

                        <div>
                            ឈ្មោះ: សាន បុរី
                        </div>

                        <div>
                            តួនាទី: បច្ចេកទេស
                        </div>
                    </td>

                    <td>
                        <div class="signature-title">
                            ត្រួតពិនិត្យដោយ
                        </div>

                        <div class="signature-space"></div>

                        <div class="signature-line"></div>

                        <div class="signature-caption">
                            ហត្ថលេខា
                        </div>

                        <div>
                            ឈ្មោះ:
                        </div>

                        <div>
                            តួនាទី:
                        </div>
                    </td>

                    <td>
                        <div class="signature-title">
                            អ្នកបើកបរ
                        </div>

                        <div class="signature-space"></div>

                        <div class="signature-line"></div>

                        <div class="signature-caption">
                            ហត្ថលេខា
                        </div>

                        <div>
                            ឈ្មោះ:
                        </div>

                        <div>
                            លេខទូរសព្ទ:
                        </div>
                    </td>
                </tr>
            </table>

        </div>

    </div>

</body>

</html>