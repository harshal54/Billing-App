<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Bill Photos</title>
    <style type="text/css">
        @page { margin: 24px 28px; }
        body { margin: 0; padding: 0; font-family: DejaVu Sans, sans-serif; color: #222; }
        .page { page-break-after: always; }
        .page:last-child { page-break-after: auto; }
        .header { border-bottom: 1px solid #ccc; padding-bottom: 6px; margin-bottom: 12px; font-size: 12px; }
        .header .name { font-size: 15px; font-weight: bold; }
        .header .meta { color: #666; float: right; padding-top: 3px; }
        /* Photo box 730×1000px; exact size + top offset come from BillPhotoService::fitOnPage() */
        .photo { text-align: center; line-height: 0; }
        .photo img { display: block; margin-left: auto; margin-right: auto; }
    </style>
</head>
<body>
    @foreach ($photos as $i => $photo)
        <div class="page">
            <div class="header">
                <span class="meta">
                    @if (!empty($billingDate))
                        {{ \Carbon\Carbon::parse($billingDate)->format('d/m/Y') }} &nbsp;·&nbsp;
                    @endif
                    Photo {{ $i + 1 }} of {{ count($photos) }}
                </span>
                <span class="name">{{ $patientName ?: 'Patient' }}</span>
            </div>
            <div class="photo" style="padding-top: {{ $photo['top'] }}px;">
                <img src="{{ $photo['src'] }}" width="{{ $photo['width'] }}" height="{{ $photo['height'] }}"
                     style="width: {{ $photo['width'] }}px; height: {{ $photo['height'] }}px;" alt="Photo {{ $i + 1 }}">
            </div>
        </div>
    @endforeach
</body>
</html>
