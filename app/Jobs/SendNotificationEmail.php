<?php

namespace App\Jobs;

use App\Models\Notification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendNotificationEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public Notification $notification)
    {
    }

    public function handle(): void
    {
        $user = $this->notification->user;
        
        if ($user && $user->email) {
            // In a real implementation, you would send an email here
            // Mail::to($user->email)->send(new NotificationMail($this->notification));
            
            // For now, we'll just log it
            \Log::info("Notification email would be sent to {$user->email}: {$this->notification->title}");
        }
    }
}

