<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 28px; }
        body { color: #20201D; font-family: DejaVu Sans, sans-serif; font-size: 9px; }
        h1 { color: #11110F; font-size: 20px; margin: 0 0 5px; }
        p { color: #77736B; margin: 4px 0; }
        table { border-collapse: collapse; margin-top: 16px; width: 100%; }
        thead { display: table-header-group; }
        th, td { border-bottom: 1px solid #E7E1D6; padding: 6px 5px; text-align: left; vertical-align: top; }
        th { background: #F7F5F0; color: #6D5B3D; font-size: 8px; text-transform: uppercase; }
        .confidential { color: #806840; font-size: 8px; font-weight: bold; }
    </style>
</head>
<body>
    <p>WAKS SOLAR · ADMINISTRATIVE EXPORT</p>
    <h1>Shareholder register</h1>
    <p class="confidential">Confidential · Authorized administration use only</p>
    <p>Generated {{ $generatedAt->format('j M Y, H:i') }}</p>

    <table>
        <thead>
            <tr>
                <th>Shareholder ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Account status</th>
                <th>Phone verified</th>
                <th>Email verified</th>
            </tr>
        </thead>
        <tbody>
            @forelse($shareholders as $profile)
                <tr>
                    <td>{{ $profile->shareholder_number }}</td>
                    <td>{{ $profile->user?->name ?? 'Unavailable' }}</td>
                    <td>{{ $profile->user?->email ?? 'Unavailable' }}</td>
                    <td>{{ $profile->phone_number ?? 'Not supplied' }}</td>
                    <td>{{ \Illuminate\Support\Str::headline($profile->status) }}</td>
                    <td>{{ $profile->phone_verified_at ? 'Yes' : 'No' }}</td>
                    <td>{{ $profile->user?->hasVerifiedEmail() ? 'Yes' : 'No' }}</td>
                </tr>
            @empty
                <tr><td colspan="7">No shareholder records match these filters.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
