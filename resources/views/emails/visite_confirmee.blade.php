<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; background: #f9fafb; }
        .container { max-width: 600px; margin: 40px auto; background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 2px 12px rgba(0,0,0,.08); }
        .header { background: #10B981; padding: 32px; text-align: center; }
        .header h1 { color: white; margin: 0; font-size: 24px; }
        .body { padding: 32px; }
        .body h2 { color: #1B2F6E; }
        .body p { color: #6B7280; line-height: 1.7; }
        .card { background: #D1FAE5; border-radius: 10px; padding: 20px; margin: 20px 0; }
        .card p { margin: 6px 0; color: #065F46; }
        .btn { display: inline-block; background: #1B2F6E; color: white; padding: 14px 32px; border-radius: 8px; text-decoration: none; font-weight: bold; }
        .footer { background: #f3f4f6; padding: 20px; text-align: center; color: #9CA3AF; font-size: 12px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>✅ Visite confirmée !</h1>
        </div>
        <div class="body">
            <h2>Bonne nouvelle {{ $visite->locataire->prenom }} !</h2>
            <p>Votre demande de visite a été <strong>confirmée</strong> par le propriétaire.</p>

            <div class="card">
                <p><strong>🏠 Bien :</strong> {{ $visite->annonce->titre }}</p>
                <p><strong>📍 Adresse :</strong> {{ $visite->annonce->adresse ?? $visite->annonce->quartier?->nom }}, {{ $visite->annonce->ville }}</p>
                <p><strong>📅 Date :</strong> {{ $visite->date_souhaitee->format('d/m/Y') }}</p>
                <p><strong>🕐 Heure :</strong> {{ $visite->heure_souhaitee }}</p>
                <p><strong>📞 Contact :</strong> {{ $visite->annonce->telephone_contact }}</p>
            </div>

            <p>Pensez à être ponctuel et à apporter une pièce d'identité.</p>
            <a href="{{ env('FRONTEND_URL') }}/visites" class="btn">Voir mes visites</a>
        </div>
        <div class="footer">© {{ date('Y') }} Louwass — Dakar, Sénégal</div>
    </div>
</body>
</html>