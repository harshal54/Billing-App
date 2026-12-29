<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@100..900&display=swap" rel="stylesheet">
    <style type="text/css">
        body {
            margin: 0;
            padding: 0;
            font-family: "Outfit", sans-serif;
        }
    </style>
</head>

<body>

    <Table width="100%" align="center" cellpadding="6" cellspacing="0" border="0">
        <tr>
            <td>
                <Table width="100%" align="center" cellpadding="0" cellspacing="0" border="0">
                    <thead>
                        <tr>
                            <td valign="center" align="left"><img
                                    src="{{ public_path('assets/images/invoicelogo.png') }}" height="100"
                                    alt="logo" /></td>
                            <td valign="center" align="right"><span
                                    style="font-size: 26px; color: #1F234E;"><strong>Invoice</strong> -
                                    {{ $invoice_number }}</span><br /><span style="font-size: 14px;"><strong>Invoice
                                        Date</strong> : {{ $billingDate }}</span></td>
                        </tr>
                        <tr>
                            <th colspan="2" style="padding-top:10px; padding-bottom:5px;">
                                <hr />
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td colspan="2">
                                <table width="100%">
                                    <tr>
                                        <td>
                                            <table width="100%" border="0" cellpadding="0" cellspacing="0">
                                                <tr>
                                                    <td>
                                                        <h3
                                                            style="margin: 0; padding-bottom: 10px; color: #1F234E; font-size: 20px; font-weight: normal;">
                                                            Patient Details</h3>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td>
                                                        <p style="margin:0;"><span
                                                                style="color: #000; font-size: 18px;">{{ $patient->patient_name ?? 'N/A' }}</span>
                                                        </p>
                                                        <p style="margin:0;"><span
                                                                style="color: #000; font-size: 14px;"><strong>Medicare
                                                                    Number:</strong>
                                                                {{ $patient->medicare_number ?? 'N/A' }}</span></p>
                                                        <p style="margin:0;"><span
                                                                style="color: #000; font-size: 14px;"><strong>Health
                                                                    Fund:</strong>
                                                                {{ $patient->health_fund ?? 'N/A' }}</span></p>
                                                        <p style="margin:0;"><span
                                                                style="color: #000; font-size: 14px;"><strong>Health
                                                                    Fund membership number:</strong>
                                                                {{ $patient->health_fund_membership_number ?? 'N/A' }}</span>
                                                        </p>
                                                        {{-- <p style="margin:0;"><span style="color: #000; font-size: 14px;"><strong>DOB:</strong> {{ $patient->dob ? \Carbon\Carbon::parse($patient->dob)->format('d-m-Y') : 'N/A' }}</span></p> --}}
                                                        <p style="margin:0;">
                                                            <span style="color: #000; font-size: 14px;">
                                                                <strong>DOB:</strong>
                                                                @if ($patient->dob)
                                                                    @php
                                                                        /*$dob = $patient->dob;
                                                                        // Check if still encrypted and decrypt if needed
                                                                        if (str_starts_with($dob, 'U2FsdGVk')) {
                                                                            $dob = decryptAES($dob
                                                                        }
                                                                        echo \Carbon\Carbon::parse($dob)->format(
                                                                            'd-m-Y',
                                                                        );*/
																		echo "teest";
                                                                    @endphp
                                                                @else
                                                                    N/A
                                                                @endif
                                                            </span>
                                                        </p>
                                                        <p style="margin:0;"><span
                                                                style="color: #000; font-size: 14px;"><strong>Hospital
                                                                    UR Number:</strong>
                                                                {{ $patient->hospital_ur_number ?? 'N/A' }}</span></p>
                                                    </td>
                                                </tr>
                                            </table>
                                        </td>
                                    </tr>

                                    <tr>
                                        <td style="padding-top:20px; padding-bottom:20px;">
                                            <table width="100%" border="1" cellpadding="8" cellspacing="0"
                                                style="border-collapse: collapse">
                                                <thead>
                                                    <tr>
                                                        <th style="border:solid 1px #1F234E; max-width:100px;"
                                                            width="100" align="left" bgcolor="#F9F3C8"><span
                                                                style="color: #1F234E; font-weight: medium; font-size:14px;">Date</span>
                                                        </th>
                                                        <th style="border:solid 1px #1F234E;" align="left"
                                                            bgcolor="#F9F3C8"><span
                                                                style="color: #1F234E; font-weight: medium; font-size:14px;">Service
                                                                Name</span></th>
                                                        <th style="border:solid 1px #1F234E;  max-width:60px;"
                                                            width="60" align="left" bgcolor="#F9F3C8"><span
                                                                style="color: #1F234E; font-weight: medium; font-size:14px;">Item
                                                                No.</span></th>
                                                        <th style="border:solid 1px #1F234E;" align="right"
                                                            bgcolor="#F9F3C8"><span
                                                                style="color: #1F234E; font-weight: medium; font-size:14px;">Qty</span>
                                                        </th>
                                                        <th style="border:solid 1px #1F234E;  max-width:120px;"
                                                            width="120" align="right" bgcolor="#F9F3C8"><span
                                                                style="color: #1F234E; font-weight: medium; font-size:14px;">MBS
                                                                Rate (AU$)</span></th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach ($services as $service)
                                                        <tr>
                                                            <td style="border:solid 1px #1F234E;">
															{{-- <span
                                                                    style="color: #171717; font-size: 14px;">{{ $service->date ? \Carbon\Carbon::parse($service->date)->format('d M, Y,') : '' }}<br />{{ $service->time ?? '' }}
																	</span> --}}
                                                            </td>
                                                            <td style="border:solid 1px #1F234E;"><strong
                                                                    style="color: #171717; font-size: 14px; font-weight: normal;">{{ $service->service_name ?? 'N/A' }}</strong>
                                                                <p
                                                                    style="font-size:11px; color: #707070; margin:5px 0 0 0;">
                                                                    {{ $service->description ?? '' }}</p>
                                                            </td>
                                                            <td style="border:solid 1px #1F234E;"><span
                                                                    style="color: #171717; font-size: 14px;">{{ $service->service_code ?? 'N/A' }}</span>
                                                            </td>
                                                            <td style="border:solid 1px #1F234E;" align="right"><span
                                                                    style="color: #171717; font-size: 14px;">{{ $service->quantity ?? 1 }}</span>
                                                            </td>
                                                            <td style="border:solid 1px #1F234E;" align="right"><span
                                                                    style="color: #171717; font-size: 14px;">{{ number_format($service->mbs_price ?? 0, 2) }}</span>
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </td>
                                    </tr>

                                    <tr>
                                        <td>
                                            <p style="margin: 0; font-size: 14px; color: #000;"><strong>Notes:</strong>
                                                <br />{{ $service->notes }}</p>
                                        </td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                    </tbody>
                </Table>
            </td>
        </tr>
    </Table>

</body>

</html>
