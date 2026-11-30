<?php

namespace App\Notifications;

use App\Models\Approval;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ReviewDecided extends Notification
{
    public function __construct(public Approval $approval, public bool $approved) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return config('workflow.mail_notifications') ? ['database', 'mail'] : ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => $this->approved ? 'approved' : 'changes_requested',
            'approval_id' => $this->approval->id,
            'title' => $this->approval->approvableTitle(),
            'type' => $this->approval->approvableType(),
            'by' => ($this->approved ? $this->approval->approvedBy : $this->approval->rejectedBy)?->name,
            'reason' => $this->approved ? null : $this->approval->rejection_reason,
            'url' => route('admin.approvals.show', $this->approval, false),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $data = $this->toArray($notifiable);
        $mail = (new MailMessage)->subject(($this->approved ? 'Approved: ' : 'Changes requested: ').$data['title']);

        if ($this->approved) {
            $mail->line("{$data['by']} approved {$data['title']}. It is ready to publish.");
        } else {
            $mail->line("{$data['by']} asked for changes to {$data['title']}:")->line((string) $data['reason']);
        }

        return $mail->action('Open it', url($data['url']));
    }
}
