<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Relatório de Consumo</title>
    <style>
        body { font-family: sans-serif; font-size: 12px; color: #333; }
        .header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #04750e; padding-bottom: 10px; }
        .footer { position: fixed; bottom: 0; width: 100%; text-align: right; font-size: 10px; color: #666; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th { background-color: #04750e; color: white; padding: 10px; text-align: left; }
        td { padding: 8px; border-bottom: 1px solid #ddd; }
        .zebra tbody tr:nth-child(even) { background-color: #f2f2f2; }
        .text-right { text-align: right; }
        
        .header-logo { text-align: center; }
        .header-logo img { width: 220px; height: 150px; object-fit: contain; }
        .header-logo h1 { font-size: 20px; font-weight: bold; color: #04750e; margin: 10px 0 5px; }
        .header-logo p { font-size: 12px; color: #04750e; margin: 0; }

        /* Estilização das linhas de total/contador no tfoot */
        .total-row td {
            background-color: #e6f4ea !important;
            color: #04750e;
            font-weight: bold;
            font-size: 13px;
            text-align: center;
            padding: 10px;
            border-bottom: 1px solid #b7dfc1; /* Divisória suave entre as duas linhas */
        }

        /* Borda reforçada no topo da primeira linha de total */
        .total-row:first-child td {
            border-top: 2px solid #04750e;
        }

        /* Borda reforçada na base da última linha de total */
        .total-row:last-child td {
            border-bottom: 2px solid #04750e;
            background-color: #d7eedd !important; /* Tom levemente mais forte na última linha para hierarquia */
        }

        .total-badge {
            display: inline-block;
            background-color: #04750e;
            color: #ffffff;
            padding: 3px 10px;
            border-radius: 4px;
            margin-left: 8px;
            font-size: 13px;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-logo">
            @php
                $path = public_path('images/log-final.jpeg');
                $type = pathinfo($path, PATHINFO_EXTENSION);
                $dataLogo = file_get_contents($path);
                $base64 = 'data:image/' . $type . ';base64,' . base64_encode($dataLogo);
            @endphp

            <img src="{{ $base64 }}" alt="Realiza Informática">
            <h1>Realiza Informática - {{ $title }}</h1>
            <p>Período: {{ $startDate }} a {{ $endDate }}</p> 
        </div>
    </div>

    <table class="zebra">
        <thead>
            <tr>
                @foreach($headings as $heading)
                    <th>{{ $heading }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach($data as $item)
                <tr>
                    @foreach($headings as $key => $heading)
                        <td>{{ $item[$key] }}</td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>

        @if(($contador ?? null) !== null || ($total ?? null) !== null)
        <tfoot>
            @if(($contador ?? null) !== null)
            <tr class="total-row">
                <td colspan="{{ count($headings) }}">
                    {{ $titleContador }}: <span class="total-badge">{{ $contador }}</span>
                </td>
            </tr>
            @endif

            @if(($total ?? null) !== null)
            <tr class="total-row">
                <td colspan="{{ count($headings) }}">
                    {{ $titleTotal }}: <span class="total-badge">{{ $total }}</span>
                </td>
            </tr>
            @endif
        </tfoot>
        @endif
    </table>

    <div class="footer">
        Gerado em {{ date('d/m/Y H:i') }}
    </div>
</body>
</html>