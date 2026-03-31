<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; background: #f9fafb; margin: 0; padding: 0; }
        .container { max-width: 600px; margin: 40px auto; background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 2px 12px rgba(0,0,0,.08); }
        .header { background: #1B2F6E; padding: 32px; text-align: center; }
        .header h1 { color: white; margin: 0; font-size: 28px; }
        .header span { color: #D4A017; }
        .body { padding: 32px; }
        .body h2 { color: #1B2F6E; }
        .body p { color: #6B7280; line-height: 1.7; }
        .btn { display: inline-block; background: #1B2F6E; color: white; padding: 14px 32px; border-radius: 8px; text-decoration: none; font-weight: bold; margin: 20px 0; }
        .footer { background: #f3f4f6; padding: 20px; text-align: center; color: #9CA3AF; font-size: 12px; }
        .role { display: inline-block; background: #EEF2FF; color: #1B2F6E; padding: 4px 14px; border-radius: 20px; font-weight: bold; font-size: 13px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Louw<span>ass</span></h1>
        </div>
        <div class="body">
            <h2>Bienvenue {{ $user->prenom }} ! 🎉</h2>
            <p>Votre compte <span class="role">{{ $user->role }}</span> a été créé avec succès sur Louwass, la plateforme immobilière de référence à Dakar.</p>

            @if($user->role === 'locataire')
            <p>Vous pouvez maintenant :</p>
            <ul style="color:#6B7280; line-height:2">
                <li>Rechercher des logements à Dakar</li>
                <li>Sauvegarder vos annonces favorites</li>
                <li>Demander des visites directement aux propriétaires</li>
                <li>Créer des alertes pour être notifié des nouvelles annonces</li>
            </ul>
            @else
            <p>Vous pouvez maintenant :</p>
            <ul style="color:#6B7280; line-height:2">
                <li>Publier vos annonces immobilières</li>
                <li>Ajouter des photos et vidéos de vos biens</li>
                <li>Gérer les demandes de visite</li>
                <li>Suivre les statistiques de vos annonces</li>
            </ul>
            @endif

            <a href="{{ env('FRONTEND_URL') }}" class="btn">Accéder à Louwass</a>

            <p style="font-size:13px; color:#9CA3AF;">Si vous n'avez pas créé ce compte, ignorez cet email.</p>
        </div>
        <div class="footer">
            © {{ date('Y') }} Louwass — Dakar, Sénégal<br>
            <a href="{{ env('FRONTEND_URL') }}/legal/confidentialite" style="color:#9CA3AF;">Politique de confidentialité</a>
        </div>
    </div>
</body>
</html>