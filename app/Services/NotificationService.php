<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\Shipment;
use App\Models\User;

class NotificationService
{
    public function notify(
        User $recipient,
        string $type,
        string $title,
        string $message,
        ?Shipment $shipment = null
    ): AppNotification {
        return AppNotification::create([
            'user_id' => $recipient->id,
            'shipment_id' => $shipment?->id,
            'type' => $type,
            'title' => $title,
            'message' => $message,
        ]);
    }

    public function notifyOperations(
        string $type,
        string $title,
        string $message,
        ?Shipment $shipment = null
    ): void {
        $recipients = User::query()
            ->whereIn('role', [User::ROLE_ADMIN, User::ROLE_OPERATOR])
            ->where('is_active', true)
            ->get();

        foreach ($recipients as $recipient) {
            $this->notify($recipient, $type, $title, $message, $shipment);
        }
    }
}
