<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\Annonce;
use App\Services\FirebaseNotificationService;
use Illuminate\Console\Command;

class EnvoyerNotificationsPush extends Command
{
    protected $signature = 'push:envoyer {type} {user_id?} {--message=} {--titre=}';
    protected $description = 'Envoyer une notification push à un utilisateur';

    public function handle()
    {
        $type = $this->argument('type');
        $userId = $this->argument('user_id');

        $firebase = new FirebaseNotificationService();

        switch ($type) {
            case 'custom':
                $user = User::find($userId);
                if ($user && $user->fcm_token) {
                    $firebase->sendToUser(
                        $user->fcm_token,
                        $this->option('titre') ?? 'Louwass',
                        $this->option('message') ?? 'Vous avez une notification',
                    );
                    $this->info("Notification envoyée à {$user->nom}");
                }
                break;

            case 'all':
                $users = User::whereNotNull('fcm_token')->get();
                foreach ($users as $user) {
                    $firebase->sendToUser(
                        $user->fcm_token,
                        $this->option('titre') ?? 'Louwass',
                        $this->option('message') ?? 'Vous avez une notification',
                    );
                }
                $this->info("Notification envoyée à {$users->count()} utilisateurs");
                break;
        }
    }
}
