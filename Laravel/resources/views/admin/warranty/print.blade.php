
<!DOCTYPE html>
<html lang="az">
<head>
    <meta charset="utf-8" />
    <title>Zemanet Senedi</title>
    <link rel="icon" href="/favicon.ico?v=3" sizes="48x48" />

    <style>

        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 14px;
            color: #000;
            margin: 35px;
        }

        .header {
            width: 100%;
            border-bottom: 2px solid #000;
            padding-bottom: 15px;
            margin-bottom: 25px;
        }

        .logo {
            float: left;
        }

            .logo img {
                height: 70px;
            }

        .service-info {
            float: right;
            text-align: right;
        }

            .service-info h1 {
                margin: 0;
                font-size: 24px;
            }

            .service-info p {
                margin: 2px 0;
                font-size: 12px;
            }

        .clear {
            clear: both;
        }

        h2 {
            text-align: center;
            margin-top: 30px;
            margin-bottom: 30px;
            font-size: 24px;
        }

        .info {
            margin-bottom: 20px;
        }

            .info p {
                margin: 6px 0;
            }

        table {
            width: 100%;
            border-collapse: collapse;
        }

            table th,
            table td {
                border: 1px solid #000;
                padding: 10px;
            }

            table th {
                background: #f2f2f2;
                text-align: left;
            }

        .terms {
            margin-top: 25px;
        }

            .terms p {
                line-height: 1.6;
            }

        .footer {
            margin-top: 50px;
            border-top: 1px solid #ccc;
            padding-top: 10px;
            text-align: center;
            font-size: 11px;
        }

    </style>
</head>

<body>

    <!-- HEADER -->
    <div class="header">

        <div class="logo">
            <img src="{{ ($pdf ?? false) ? public_path('assets/img/el.png') : '/assets/img/el.png' }}" />
        </div>

        <div class="service-info">
            <h1>DOCTOR ENGINE</h1>
            <p>Avtomobil Təmir Mərkəzi</p>
            <p>Tel: +994 77 305 13 19</p>
            <p>Bakı, Azərbaycan</p>
        </div>

        <div class="clear"></div>

    </div>

    <!-- TITLE -->
    <h2>ZƏMANƏT SƏNƏDİ</h2>

    <!-- CUSTOMER INFO -->
    <div class="info">

        <p>
            <strong>Müştəri:</strong>
            {{ $Model->CustomerFullName }}
        </p>

        <p>
            <strong>Avtomobil:</strong>
            {{ $Model->VehicleModel }}
        </p>

        <p>
            <strong>İl:</strong>
            {{ $Model->VehicleYear }}
        </p>

        <p>
            <strong>Tarix:</strong>
            {{ fmt($Model->CreatedDate, 'd.m.Y') }}
        </p>

        @if (!blank($Model->Vin))
            <p>
                <strong>VIN:</strong>
                {{ $Model->Vin }}
            </p>
        @endif

    </div>

    {{--  Rəqəmsal zəmanət kartı: QR kodu DoctorEngine tətbiqi və ya saytı ilə açmaq olar  --}}
    @if (!blank($Model->Code))
        @php $qrText = \App\Services\WarrantyCards::qrText(config('app.url') ?: 'https://doctorengine.az', $Model->Code); @endphp
        <table style="margin:6px 0 14px 0; border:none;">
            <tr>
                <td style="width:130px; border:none; padding:0;">
                    <img src="{{ (new \chillerlan\QRCode\QRCode(new \chillerlan\QRCode\QROptions(['outputType' => ($pdf ?? false) ? 'png' : 'svg', 'eccLevel' => \chillerlan\QRCode\Common\EccLevel::M, 'addQuietzone' => true])))->render($qrText) }}" style="width:120px; height:120px;" alt="QR" />
                </td>
                <td style="border:none; vertical-align:middle; font-size:13px;">
                    <strong>Rəqəmsal zəmanət kartı</strong><br />
                    Kod: <strong style="letter-spacing:2px;">{{ $Model->Code }}</strong><br />
                    QR kodu DoctorEngine tətbiqində skan edin — kart telefonunuza əlavə olunacaq
                    və müddəti bitməyə yaxın xatırlatma alacaqsınız.
                </td>
            </tr>
        </table>
    @endif

    <!-- TABLE -->
    <table>

        <thead>
            <tr>
                <th>Detal</th>
                <th>Zəmanət</th>
            </tr>
        </thead>

        <tbody>

            @if ($Model->Items != null && !empty($Model->Items))
                @foreach ($Model->Items as $item)
                    <tr>
                        <td>{{ $item->PartName }}</td>
                        <td>{{ $item->WarrantyMonth }} ay</td>
                    </tr>
                @endforeach
            @endif

        </tbody>

    </table>

    <!-- TERMS -->
    <div class="terms">

        <p>
            <strong>Zəmanət şərtləri:</strong>
        </p>

        <p>
            {{ $Model->Terms }}
        </p>

    </div>

    <!-- FOOTER -->
    <div class="footer">
        Bu sənəd DoctorEngine.Az Service tərəfindən təqdim edilmişdir.
    </div>
</body>
</html>
