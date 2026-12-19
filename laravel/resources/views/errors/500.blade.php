<CodeBlock language="html" editable>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>500 - Sentapera</title>
        <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/bootstrap.min.css') }}">
    </head>
    <body class="bg-light">
        <div class="container min-vh-100
        d-flex align-items-center justify-content-center">
            <div class="text-center">
                <h1 class="display-1 fw-bold text-danger">
                    500
                </h1>
                <h3>Terjadi Kesalahan Sistem</h3>
                <p class="text-secondary">
                    Sistem mengalami kendala saat memproses
                    permintaan Anda.
                </p>
                <a href="{{ url('/') }}" class="btn btn-dark">
                    Kembali ke Dashboard
                </a>
            </div>
        </div>
    </body>
    </html>
</CodeBlock>
