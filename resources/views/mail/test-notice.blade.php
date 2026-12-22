{{-- Email de teste dos avisos. Estilos embutidos: clientes de email ignoram folhas de estilo. --}}
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <title>{{ __('notices.test.subject') }}</title>
</head>
<body style="margin: 0; padding: 24px 12px; background: #f1f3f5; font-family: Arial, Helvetica, sans-serif; color: #1c2530;">
    <div style="max-width: 600px; margin: 0 auto; padding: 28px; background: #ffffff; border-radius: 12px;">
        <p style="margin: 0 0 6px; font-size: 13px; color: #5b6776;">{{ $siteName }}</p>
        <p style="margin: 0; font-size: 16px; line-height: 1.5;">{{ __('notices.test.message') }}</p>
    </div>
</body>
</html>
