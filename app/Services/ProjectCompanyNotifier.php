<?php

namespace App\Services;

use App\Models\Project;
use App\Models\User;
use App\Notifications\ProjectCompanyAlertNotification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class ProjectCompanyNotifier
{
    public function notifyIfEmployee(Project $project, string $title, string $body): void
    {
        $actor = Auth::user();
        if (!$actor || $actor->type === 'company') {
            return;
        }

        try {
            $ownerId = $project->created_by;
            $users = User::where('type', 'company')
                ->where(function ($query) use ($ownerId) {
                    $query->where('id', $ownerId)->orWhere('created_by', $ownerId);
                })
                ->where('id', '!=', $actor->id)
                ->get();

            if ($users->isEmpty()) {
                return;
            }

            $url = route('projects.show', $project->id);
            foreach ($users as $user) {
                $user->notify(new ProjectCompanyAlertNotification($title, $body, $url));
            }

            app(FcmPushService::class)->sendToUsers(
                $users->pluck('id')->all(),
                $title,
                $body,
                [
                    'type' => 'project_activity',
                    'url' => $url,
                    'project_id' => (string) $project->id,
                ]
            );
        } catch (\Throwable $e) {
            Log::warning('Project company notification failed: ' . $e->getMessage());
        }
    }
}
