<?php

namespace App\Services\Communication;

use App\Models\Announcement;
use App\Models\InternalMessage;
use App\Models\MessageRecipient;
use App\Models\NotificationLog;
use App\Models\User;
use App\Services\Security\AuditService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CommunicationService
{
    public function __construct(private readonly AuditService $audit) {}

    public function publishAnnouncement(array $data): Announcement
    {
        return DB::transaction(function () use ($data) {
            $announcement = Announcement::create([
                'title' => $data['title'],
                'body' => $data['body'],
                'audience_type' => $data['audience_type'],
                'target_ref_id' => $data['target_ref_id'] ?? null,
                'priority' => $data['priority'] ?? 'normal',
                'published_at' => now(),
                'expires_at' => $data['expires_at'] ?? null,
                'created_by' => Auth::id(),
            ]);

            $users = $this->resolveAudienceUsers($announcement->audience_type, $announcement->target_ref_id);
            foreach ($users as $u) {
                $announcement->recipients()->attach($u->id);
                NotificationLog::create([
                    'user_id' => $u->id,
                    'title' => "[{$announcement->priority}] {$announcement->title}",
                    'body' => str($announcement->body)->limit(180),
                    'category' => 'announcement',
                    'link_url' => route('communications.index'),
                    'is_read' => false,
                    'created_at' => now(),
                ]);
            }

            $this->audit->log('communications', 'publish_announcement', "Published announcement '{$announcement->title}' to {$users->count()} user(s)", $announcement);
            return $announcement;
        });
    }

    public function sendInternalMessage(array $recipientIds, string $subject, string $body): InternalMessage
    {
        return DB::transaction(function () use ($recipientIds, $subject, $body) {
            $msg = InternalMessage::create([
                'sender_id' => Auth::id(),
                'subject' => $subject,
                'body' => $body,
                'sent_at' => now(),
            ]);

            foreach (array_unique($recipientIds) as $rid) {
                MessageRecipient::create([
                    'internal_message_id' => $msg->id,
                    'recipient_id' => $rid,
                    'is_read' => false,
                ]);
                NotificationLog::create([
                    'user_id' => $rid,
                    'title' => "Message: {$subject}",
                    'body' => str($body)->limit(150),
                    'category' => 'message',
                    'link_url' => route('communications.index', ['tab' => 'messages']),
                    'is_read' => false,
                    'created_at' => now(),
                ]);
            }

            return $msg;
        });
    }

    /**
     * @return Collection<int, User>
     */
    private function resolveAudienceUsers(string $audienceType, ?int $targetRefId): Collection
    {
        $query = User::where('is_active', true);

        return match ($audienceType) {
            'teachers' => $query->whereHas('roles', fn ($q) => $q->whereIn('slug', ['class_teacher', 'subject_teacher']))->get(),
            'parents' => $query->whereHas('roles', fn ($q) => $q->where('slug', 'parent'))->get(),
            'students' => $query->whereHas('roles', fn ($q) => $q->where('slug', 'student'))->get(),
            'staff' => $query->whereHas('roles', fn ($q) => $q->whereNotIn('slug', ['parent', 'student']))->get(),
            'department' => $targetRefId
                ? $query->whereHas('departments', fn ($q) => $q->where('departments.id', $targetRefId))->get()
                : $query->get(),
            default => $query->get(),
        };
    }
}
