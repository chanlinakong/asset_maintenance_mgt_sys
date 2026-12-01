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
            margin: 12mm 10mm;
        }

        body {
            font-family: 'Khmer', sans-serif;
            font-size: 10px;
            line-height: 1.6;
            color: #222;
        }

        .header-table,
        .info-table,
        .data-table,
        .signature-table {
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
            font-size: 9px;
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

        .section-title {
            font-weight: bold;
            font-size: 11px;
            margin: 10px 0 5px;
        }

        .data-table {
            table-layout: fixed;
            margin-bottom: 10px;
        }

        .data-table th,
        .data-table td {
            border: 1px solid #555;
            padding: 5px 4px;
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

        .work-table .number {
            width: 7%;
        }

        .work-table .description {
            width: 37%;
        }

        .work-table .before-text,
        .work-table .after-text {
            width: 18%;
        }

        .work-table .remarks {
            width: 20%;
        }

        .photo-table .number {
            width: 7%;
        }

        .photo-table .visit {
            width: 13%;
        }

        .photo-table .photo-cell {
            width: 26.66%;
        }

        .photo-grid {
            text-align: center;
        }

        .photo-item {
            display: inline-block;
            width: 46%;
            margin: 2px 1%;
            vertical-align: top;
        }

        .evidence-photo {
            width: 100%;
            height: 105px;
            object-fit: contain;
        }

        .photo-name {
            font-size: 7px;
            word-wrap: break-word;
        }

        .empty-photo {
            height: 105px;
            line-height: 105px;
            color: #888;
            text-align: center;
        }

        .signature-table {
            margin-top: 24px;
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

        .page-break {
            page-break-before: always;
        }
    </style>
</head>

<body>
    @include('reports.pdf.partials.header', [
        'title' => 'របាយការណ៍ការងារថែទាំ និងរូបថតជាភស្តុតាង',
        'subtitle' => 'Maintenance Work and Photographic Evidence Report',
    ])

    <div class="section-title">
        ក. ព័ត៌មានលម្អិតអំពីការងារថែទាំ
    </div>

    <table class="data-table work-table">
        <thead>
            <tr>
                <th class="number">ល.រ</th>
                <th class="description">ការងារដែលបានអនុវត្ត</th>
                <th class="before-text">មុនពេលជួសជុល</th>
                <th class="after-text">ក្រោយពេលជួសជុល</th>
                <th class="remarks">កំណត់សម្គាល់</th>
            </tr>
        </thead>

        <tbody>
            @forelse (($report['work_rows'] ?? []) as $index => $row)
                <tr>
                    <td class="center">{{ $index + 1 }}</td>

                    <td>
                        {{ $row['work_description'] ?? '' }}

                        @if (!empty($row['defect']))
                            <div class="muted">
                                {{ $row['defect'] }}
                            </div>
                        @endif
                    </td>

                    {{-- No separate before/after text fields exist in the current database. --}}
                    <td></td>
                    <td></td>

                    <td>{{ $row['remarks'] ?? '' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="center">
                        មិនមានទិន្នន័យការងារជួសជុល
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="section-title">
        ខ. រូបថតបង្ហាញពីសកម្មភាពការងារ
    </div>

    <table class="data-table photo-table">
        <thead>
            <tr>
                <th class="number">ល.រ</th>
                <th class="visit">វគ្គការងារ</th>
                <th class="photo-cell">មុនពេលជួសជុល</th>
                <th class="photo-cell">កំពុងជួសជុល</th>
                <th class="photo-cell">ក្រោយពេលជួសជុល</th>
            </tr>
        </thead>

        <tbody>
            @forelse (($report['photo_rows'] ?? []) as $index => $photoRow)
                <tr>
                    <td class="center">{{ (int) $index + 1 }}</td>

                    <td>
                        <strong>Visit {{ $photoRow['visit_number'] ?? (int) $index + 1 }}</strong>

                        @if (!empty($photoRow['date']))
                            <div class="muted">{{ $photoRow['date'] }}</div>
                        @endif

                        @if (!empty($photoRow['technician']))
                            <div class="muted">{{ $photoRow['technician'] }}</div>
                        @endif
                    </td>

                    @foreach (['before', 'during', 'after'] as $stage)
                        <td>
                            @php
                                $photos = $photoRow[$stage] ?? [];
                            @endphp

                            @if (count($photos))
                                <div class="photo-grid">
                                    @foreach ($photos as $photo)
                                        @if (!empty($photo['path']) && file_exists($photo['path']))
                                            <div class="photo-item">
                                                <img
                                                    src="{{ $photo['path'] }}"
                                                    class="evidence-photo"
                                                >

                                                <div class="photo-name">
                                                    {{ $photo['file_name'] ?? '' }}
                                                </div>
                                            </div>
                                        @endif
                                    @endforeach
                                </div>
                            @else
                                <div class="empty-photo">-</div>
                            @endif
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="center">
                        មិនមានរូបថតភស្តុតាង
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @if (!empty($report['general_photos']))
        <div class="section-title">
            គ. រូបថតភស្តុតាងទូទៅ
        </div>

        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 10%">ល.រ</th>
                    <th style="width: 25%">ប្រភេទរូបថត</th>
                    <th>រូបថត</th>
                </tr>
            </thead>

            <tbody>
                @foreach ($report['general_photos'] as $index => $photo)
                    <tr>
                        <td class="center">{{ (int) $index + 1 }}</td>
                        <td>{{ ucfirst($photo['attachment_type'] ?? 'Evidence') }}</td>
                        <td class="center">
                            @if (!empty($photo['path']) && file_exists($photo['path']))
                                <img
                                    src="{{ $photo['path'] }}"
                                    style="max-width: 180px; max-height: 120px;"
                                >
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @include('reports.pdf.partials.signatures', ['report' => $report])
</body>
</html>