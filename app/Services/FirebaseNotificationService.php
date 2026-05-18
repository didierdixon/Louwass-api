<?php

namespace App\Services;

use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;
use Illuminate\Support\Facades\Log;

class FirebaseNotificationService
{
    protected $messaging;

    public function __construct()
    {
        $factory = (new Factory)->withServiceAccount(env('FIREBASE_CREDENTIALS'));
        $this->messaging = $factory->createMessaging();
    }

    public function sendToUser($fcmToken, $title, $body, $data = [])
    {
        try {
            $message = CloudMessage::new()
                ->toToken($fcmToken)
                ->withNotification(Notification::create($title, $body))
                ->withData($data);

            $this->messaging->send($message);
            Log::info("FCM notification sent to token: " . substr($fcmToken, 0, 20) . "...");
            return true;
        } catch (\Exception $e) {
            Log::error("FCM error: " . $e->getMessage());
            return false;
        }
    }

    public function sendToMultiple(array $fcmTokens, $title, $body, $data = [])
    {
        $sent = 0;
        foreach ($fcmTokens as $token) {
            if ($this->sendToUser($token, $title, $body, $data)) {
                $sent++;
            }
        }
        return $sent;
    }
}
