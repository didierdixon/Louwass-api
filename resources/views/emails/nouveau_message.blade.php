<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; background: #f9fafb; }
        .container { max-width: 600px; margin: 40px auto; background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 2px 12px rgba(0,0,0,.08); }
        .header { background: #1B2F6E; padding: 32px; text-align: center; }
        .header h1 { color: white; margin: 0; font-size: 24px; }
        .body { padding: 32px; }
        .body h2 { color: #1B2F6E; }
        .body p { color: #6B7280; line-height: 1.7; }
        .message-box { background: #F3F4F6; border-left: 4px solid #1B2F6E; padding: 16px 20px; border-radius: 0 8px 8px 0; margin: 20px 0; }
        .message-box p { color: #374151; margin: 0; }
        .btn { display: inline-block; background: #1B2F6E; color: white; padding: 14px 32px; border-radius: 8px; text-decoration: none; font-weight: bold; }
        .footer { background: #f3f4f6; padding: 20px; text-align: center; color: #9CA3AF; font-size: 12px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>💬 Nouveau message</h1>
        </div>
        <div class="body">
            <h2>Vous avez reçu un message !</h2>
            <p><strong>{{ $nomExpediteur }}</strong> vous a envoyé un message concernant :</p>
            <p><strong>🏠 {{ $message->conversation->annonce?->titre ?? 'une annonce' }}</strong></p>

            <div class="message-box">
                <p>{{ $message->contenu }}</p>
            </div>

            <a href="{{ env('FRONTEND_URL') }}/messages" class="btn">Répondre</a>
        </div>
        <div class="footer">© {{ date('Y') }} Louwass — Dakar, Sénégal</div>
    </div>
</body>
</html>