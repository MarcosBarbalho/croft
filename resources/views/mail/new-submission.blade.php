{{-- Email de novo pedido. Estilos embutidos: clientes de email ignoram folhas de estilo. --}}
@use('App\Filament\Resources\FormSubmissions\Schemas\FormSubmissionInfolist')
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
</head>
<body style="margin: 0; padding: 24px 12px; background: #f1f3f5; font-family: Arial, Helvetica, sans-serif; color: #1c2530;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 12px;">
        <tr>
            <td style="padding: 28px 28px 8px;">
                <p style="margin: 0 0 6px; font-size: 13px; color: #5b6776;">{{ $siteName }}</p>
                <h1 style="margin: 0; font-size: 22px; line-height: 1.3;">{{ $title }}</h1>
                <p style="margin: 6px 0 0; font-size: 13px; color: #5b6776;">{{ $submission->created_at?->format('d/m/Y H:i') }}</p>
            </td>
        </tr>
        <tr>
            <td style="padding: 8px 28px;">
                @foreach ($submission->data as $answer)
                    @php $text = FormSubmissionInfolist::answer($answer['value']); @endphp
                    <p style="margin: 14px 0 2px; font-size: 13px; color: #5b6776;">{{ $answer['label'] }}</p>
                    <p style="margin: 0; font-size: 15px; line-height: 1.5; white-space: pre-line;">{{ $text === '' ? '—' : $text }}</p>
                @endforeach
            </td>
        </tr>
        <tr>
            <td style="padding: 20px 28px 28px;">
                <a href="{{ $url }}" style="display: inline-block; padding: 12px 20px; border-radius: 8px; background: #24405c; color: #ffffff; font-size: 15px; font-weight: bold; text-decoration: none;">{{ __('notices.message.open') }}</a>
                @if ($submission->contactEmail() !== null)
                    <p style="margin: 16px 0 0; font-size: 13px; color: #5b6776;">{{ __('notices.message.reply') }}</p>
                @endif
            </td>
        </tr>
    </table>
</body>
</html>
