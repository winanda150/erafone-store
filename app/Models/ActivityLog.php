<?php

namespace App\Models;

use Carbon\Carbon;

/**
 * Firestore-backed operational and authentication audit log model.
 */
class ActivityLog extends FirestoreModel
{
    public const COLLECTION = 'activity_logs';
    public const PRIMARY_KEY = 'id';

    protected function defaults(): array
    {
        return [
            'id' => '',
            'title' => '',
            'description' => '',
            'module' => '',
            'actor_nip' => '',
            'created_at' => null,
            'time_ago' => 'Baru saja',
        ];
    }

    public function resolveTimeAgo(): string
    {
        $raw = (string) $this->getAttribute('created_at', '');
        if ($raw === '') {
            return 'Baru saja';
        }

        try {
            return Carbon::parse($raw)->diffForHumans();
        } catch (\Throwable) {
            return 'Baru saja';
        }
    }
}
