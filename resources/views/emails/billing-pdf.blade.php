<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Invoice</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@100..900&display=swap" rel="stylesheet">
    <style type="text/css">
        body {
            margin: 0;
            padding: 0;
            font-family: "Outfit", sans-serif;
        }

        /* Critical for multi-page PDFs */
        table {
            page-break-inside: auto;
        }

        tr {
            page-break-inside: avoid;
            page-break-after: auto;
        }

        thead {
            display: table-header-group;
        }

        tfoot {
            display: table-footer-group;
        }

        /* Prevent content from being cut off */
        .service-row {
            page-break-inside: avoid;
        }
    </style>
</head>

<body>
    <div style="padding: 20px;">
        <!-- Header Section -->
        <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom: 20px;">
            <tr>
                <td width="50%" valign="center" align="left">
                    <img src="{{ public_path('assets/images/invoicelogo.png') }}" height="100" alt="logo" />
                </td>
                <td width="50%" valign="center" align="right">
                    <span style="font-size: 26px; color: #1F234E;">
                        <strong>Invoice</strong> - {{ $invoice_number }}
                    </span><br />
                    <span style="font-size: 14px;">
                        <strong>Invoice Date</strong>: {{ $billingDate }}
                    </span>
                </td>
            </tr>
            <tr>
                <td colspan="2" style="padding-top:10px;">
                    <hr style="border: 1px solid #1F234E;" />
                </td>
            </tr>
        </table>

        <!-- Patient Details Section -->
        <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom: 20px;">
            <tr>
                <td colspan="2">
                    <h3 style="margin:0; padding-bottom:10px; color:#1F234E; font-size:20px; font-weight:normal;">
                        Patient Details
                    </h3>
                </td>
            </tr>
            <tr>
                <td width="70%" valign="top">
                    <p style="margin:0; margin-bottom: 5px;">
                        <span style="color:#000; font-size:18px;">
                            {{ $patient->patient_name ?? 'N/A' }}
                        </span>
                    </p>
                </td>
                <td width="30%" valign="top" align="right">
                    @if ($user->first_name)
                        <p style="margin:0;">
                            <span style="color:#000; font-size:16px;">
                                <strong>Dr. {{ $user->first_name ?? 'N/A' }}</strong>
                            </span>
                        </p>
                    @endif
                </td>
            </tr>
            <tr>
                <td colspan="2">
                    <p style="margin:0; margin-bottom: 3px;">
                        <span style="color:#000; font-size:14px;">
                            <strong>Medicare Number:</strong> {{ $patient->medicare_number ?? 'N/A' }}
                        </span>
                    </p>
                    <p style="margin:0; margin-bottom: 3px;">
                        <span style="color:#000; font-size:14px;">
                            <strong>Health Fund:</strong> {{ $patient->health_fund ?? 'N/A' }}
                        </span>
                    </p>
                    <p style="margin:0; margin-bottom: 3px;">
                        <span style="color:#000; font-size:14px;">
                            <strong>Health Fund Membership Number:</strong> {{ $patient->health_fund_membership_number ?? 'N/A' }}
                        </span>
                    </p>
                    <p style="margin:0; margin-bottom: 3px;">
                        <span style="color:#000; font-size:14px;">
                            {{-- <strong>DOB:</strong> {{ $patient->dob ?? 'N/A' }} --}}
                            <strong>DOB:</strong>
                            {{ $patient->dob ? \Carbon\Carbon::parse($patient->dob)->format('d/m/Y') : 'N/A' }}
                        </span>
                    </p>
                    {{-- <p style="margin:0; margin-bottom: 3px;">
                        <span style="color:#000; font-size:14px;">
                            <strong>Hospital UR Number:</strong> {{ $patient->hospital_ur_number ?? 'N/A' }}
                        </span>
                    </p> --}}
                    @if ($patient->location)
                        <p style="margin:0; margin-bottom: 3px;">
                            <span style="color:#000; font-size:14px;">
                                <strong>Hospital:</strong> {{ $patient->location }}
                            </span>
                        </p>
                    @endif
                </td>
            </tr>
        </table>

        <!-- Services Table -->
        <table width="100%" border="1" cellpadding="8" cellspacing="0" style="border-collapse: collapse; margin-top: 20px;">
            <thead>
                <tr>
                    <th style="border:solid 1px #1F234E; width: 100px;" align="left" bgcolor="#F9F3C8">
                        <span style="color: #1F234E; font-weight: medium; font-size:14px;">Date</span>
                    </th>
                    <th style="border:solid 1px #1F234E;" align="left" bgcolor="#F9F3C8">
                        <span style="color: #1F234E; font-weight: medium; font-size:14px;">Service Description</span>
                    </th>
                    <th style="border:solid 1px #1F234E; width: 60px;" align="left" bgcolor="#F9F3C8">
                        <span style="color: #1F234E; font-weight: medium; font-size:14px;">Item No.</span>
                    </th>
                    <th style="border:solid 1px #1F234E; width: 50px;" align="right" bgcolor="#F9F3C8">
                        <span style="color: #1F234E; font-weight: medium; font-size:14px;">Qty</span>
                    </th>
                    <th style="border:solid 1px #1F234E; width: 100px;" align="right" bgcolor="#F9F3C8">
                        <span style="color: #1F234E; font-weight: medium; font-size:14px;">MBS Rate ($)</span>
                    </th>
                </tr>
            </thead>
            <tbody>
                @foreach ($services as $service)
                    <tr class="service-row">
                        <td style="border:solid 1px #1F234E;">
                            <span style="color: #171717; font-size: 14px;">
                              {{ $service['date'] ?? '' }}
                            </span>
                        </td>
                        <td style="border:solid 1px #1F234E;">
                            {{-- <strong style="color: #171717; font-size: 14px; font-weight: normal;">
                                {{ $service['service_name'] ?? 'N/A' }}
                            </strong> --}}
                            @if (!empty($service['description']))
                                <p style="font-size:11px; color: #707070; margin:5px 0 0 0;">
                                    {{-- {{ $service['description'] }} --}}
                                   {{ \Illuminate\Support\Str::words(strip_tags($service['description']), 15, '') }}
                                </p>
                            @endif
                        </td>
                        <td style="border:solid 1px #1F234E;">
                            <span style="color: #171717; font-size: 14px;">
                                {{ $service['service_code'] ?? 'N/A' }}
                            </span>
                        </td>
                        <td style="border:solid 1px #1F234E;" align="right">
                            <span style="color: #171717; font-size: 14px;">
                                {{ $service['quantity'] ?? 1 }}
                            </span>
                        </td>
                        <td style="border:solid 1px #1F234E;" align="right">
                            <span style="color: #171717; font-size: 14px;">
                                {{ number_format($service['mbs_price'] ?? 0, 2) }}
                            </span>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <!-- Notes Section -->
        @if (!empty($service['notes']))
            <div style="margin-top: 20px;">
                <p style="margin: 0; font-size: 14px; color: #000;">
                    <strong>Notes:</strong><br />
                    {{ $service['notes'] }}
                </p>
            </div>
        @endif
    </div>
</body>

</html>
