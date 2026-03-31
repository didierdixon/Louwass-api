<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; background: #f9fafb; }
        .container { max-width: 600px; margin: 40px auto; background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 2px 12px rgba(0,0,0,.08); }
        .header { background: #EF4444; padding: 32px; text-align: center; }
        .header h1 { color: white; margin: 0; font-size: 24px; }
        .body { padding: 32px; }
        .body h2 { color: #1B2F6E; }
        .body p { color: #6B7280; line-height: 1.7; }
        .card { background: #FEE2E2; border-radius: 10px; padding: 20px; margin: 20px 0; }
        .card p { margin: 6px 0; color: #991B1B; }
        .btn { display: inline-block; background: #1B2F6E; color: white; padding: 14px 32px; border-radius: 8px; text-decoration: none; font-weight: bold; }
        .footer { background: #f3f4f6; padding: 20px; text-align: center; color: #9CA3AF; font-size: 12px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🚫 Annonce rejetée</h1>
        </div>
        <div class="body">
            <h2>Bonjour {{ $annonce->user->prenom }},</h2>
            <p>Votre annonce n'a pas pu être publiée. Voici les détails :</p>

            <div class="card">
                <p><strong>🏠 Annonce :</strong> {{ $annonce->titre }}</p>
                <p><strong>❌ Motif :</strong> {{ $motif }}</p>
            </div>

            <p>Vous pouvez modifier votre annonce et la soumettre à nouveau en tenant compte du motif ci-dessus.</p>
            <a href="{{ env('FRONTEND_URL') }}/dashboard" class="btn">Modifier mon annonce</a>
        </div>
        <div class="footer">© {{ date('Y') }} Louwass — Dakar, Sénégal</div>
    </div>
</body>
</html>