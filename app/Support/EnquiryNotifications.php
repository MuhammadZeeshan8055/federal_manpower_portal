<?php

namespace App\Support;

use App\Models\User;
use App\Models\UserNotification;
use App\Models\WebsiteEnquiry;

class EnquiryNotifications
{
    public static function received(WebsiteEnquiry $enquiry): void
    {
        $title = 'New website enquiry';
        $body = $enquiry->name;

        if ($enquiry->enquiry_type) {
            $body .= ' · '.$enquiry->enquiry_type;
        }

        $users = User::query()->officeUsers()->get();

        foreach ($users as $user) {
            if (! $user->canView('visitors', 'list') && ! $user->canManage('visitors', 'list')) {
                continue;
            }

            UserNotification::query()->create([
                'user_id' => $user->id,
                'type' => 'website_enquiry',
                'title' => $title,
                'body' => $body,
                'module_key' => 'visitors',
                'feature_key' => (string) $enquiry->id,
                'read_at' => null,
            ]);
        }
    }
}
