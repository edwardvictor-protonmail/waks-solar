<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <style>
        @page { size: A4 landscape; margin: 0; }
        * { box-sizing: border-box; }
        body { margin: 0; padding: 24px; background: #f7f5f0; color: #24231f; font-family: DejaVu Sans, sans-serif; }
        .frame { height: 548px; border: 3px double #a8874f; padding: 26px 34px; position: relative; }
        .inner { height: 100%; border: 1px solid #d5c49f; padding: 20px 28px; position: relative; text-align: center; }
        .logo { max-height: 58px; max-width: 180px; margin: 0 auto 8px; }
        .company { color: #25241f; font-size: 15px; font-weight: bold; letter-spacing: 3px; text-transform: uppercase; }
        .kicker { margin-top: 16px; color: #8a6c38; font-size: 9px; font-weight: bold; letter-spacing: 3px; }
        h1 { margin: 5px 0 0; color: #21201d; font-family: DejaVu Serif, serif; font-size: 35px; font-weight: normal; }
        .intro { margin-top: 7px; color: #77736b; font-size: 10px; }
        .shareholder { margin-top: 12px; color: #2b2924; font-family: DejaVu Serif, serif; font-size: 26px; }
        .shareholder-id { margin-top: 3px; color: #77736b; font-size: 9px; letter-spacing: 1px; }
        .department { margin-top: 16px; color: #25241f; font-family: DejaVu Serif, serif; font-size: 21px; }
        .level { margin-top: 4px; color: #77736b; font-size: 10px; }
        .details { width: 82%; margin: 20px auto 0; border-top: 1px solid #d5c49f; border-bottom: 1px solid #d5c49f; padding: 13px 0; }
        .detail { display: inline-block; width: 31%; vertical-align: top; }
        .label { color: #77736b; font-size: 8px; font-weight: bold; letter-spacing: 1px; text-transform: uppercase; }
        .value { margin-top: 5px; color: #24231f; font-size: 12px; font-weight: bold; }
        .certificate-number { margin-top: 15px; color: #77736b; font-size: 8px; letter-spacing: 1px; }
        .issued { margin-top: 4px; color: #77736b; font-size: 9px; }
        .qr { position: absolute; right: 24px; bottom: 17px; width: 78px; height: 78px; }
        .qr-caption { position: absolute; right: 16px; bottom: 6px; width: 94px; color: #77736b; font-size: 7px; text-align: center; }
        .signature { position: absolute; left: 25px; bottom: 19px; width: 165px; text-align: left; }
        .signature-image { display: block; max-width: 145px; max-height: 35px; margin-bottom: 4px; }
        .signature-rule { width: 145px; border-top: 1px solid #a8874f; }
        .signatory { margin-top: 4px; color: #77736b; font-size: 8px; }
        .note { position: absolute; bottom: 11px; left: 195px; right: 130px; color: #77736b; font-size: 7px; text-align: center; }
    </style>
</head>
<body>
    <div class="frame">
        <div class="inner">
            <img class="logo" src="{{ $logoDataUri }}" alt="">
            <div class="company">{{ $companyName }}</div>
            <div class="kicker">Official shareholder record</div>
            <h1>Ownership Certificate</h1>
            <p class="intro">This certifies the approved ownership record of</p>
            <div class="shareholder">{{ $application->applicant_name_snapshot }}</div>
            <div class="shareholder-id">SHAREHOLDER ID · {{ $application->shareholder_number_snapshot }}</div>
            <div class="department">{{ $application->department->name }}</div>
            <div class="level">{{ $application->shareholderLevel->name }}</div>
            <div class="details">
                <div class="detail">
                    <div class="label">Verified contribution</div>
                    <div class="value">{{ $contributionAmount }}</div>
                </div>
                @if($ownershipRecord->ownership_units !== null)
                    <div class="detail">
                        <div class="label">Approved ownership units</div>
                        <div class="value">{{ $ownershipRecord->ownership_units }}</div>
                    </div>
                @endif
                @if($ownershipRecord->ownership_percentage !== null)
                    <div class="detail">
                        <div class="label">Approved ownership interest</div>
                        <div class="value">{{ $ownershipRecord->ownership_percentage }}%</div>
                    </div>
                @endif
            </div>
            <div class="certificate-number">CERTIFICATE NO. · {{ $certificate->certificate_number }}</div>
            <div class="issued">Issued {{ $certificate->issued_at?->format('j F Y') ?? now()->format('j F Y') }}</div>
            <div class="note">Verify this certificate using the QR code. Public verification confirms status only and does not display shareholder details.</div>
            @if($signatureDataUri)
                <div class="signature">
                    <img class="signature-image" src="{{ $signatureDataUri }}" alt="">
                    <div class="signature-rule"></div>
                    @if($signatoryName)
                        <div class="signatory">{{ $signatoryName }}</div>
                    @endif
                </div>
            @endif
            <img class="qr" src="{{ $qrCodeDataUri }}" alt="Certificate verification QR code">
            <div class="qr-caption">Scan to verify authenticity</div>
        </div>
    </div>
</body>
</html>
