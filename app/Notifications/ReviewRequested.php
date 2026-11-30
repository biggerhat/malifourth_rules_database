<?php

namespace App\Notifications;

use App\Models\Approval;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ReviewRequested extends Notification
{
    public function __construct(public Approval $approval) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return config('workflow.mail_notifications') ? ['database', 'mail'] : ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'review_requested',
            'approval_id' => $this->approval->id,
            'title' => $this->approval->approvableTitle(),
            'type' => $this->approval->approvableType(),
            'by' => $this->approval->initiatedBy?->name,
            'url' => route('admin.approvals.show', $this->approval, false),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $data = $this->toArray($notifiable);

        return (new MailMessage)
            ->subject("Review requested: {$data['title']}")
            ->line("{$data['by']} submitted a {$data['type']} change for review: {$data['title']}")
            ->action('Review it', url($data['url']));
    }
}
