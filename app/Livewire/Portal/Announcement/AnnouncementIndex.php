<?php

namespace App\Livewire\Portal\Announcement;

use App\Domain\Announcement\Models\Announcement;
use Livewire\Component;

class AnnouncementIndex extends Component
{
    public string $title = '';

    public string $body = '';

    public string $priority = 'normal';

    public string $expiresAt = '';

    public function create(): void
    {
        abort_unless(auth()->user()->can('pengumuman.manage'), 403);

        $data = $this->validate([
            'title' => 'required|string|max:255',
            'body' => 'required|string|max:5000',
            'priority' => 'required|string|max:20',
            'expiresAt' => 'nullable|date|after:today',
        ]);

        Announcement::create([
            'title' => $data['title'],
            'body' => $data['body'],
            'priority' => $data['priority'],
            'publish_at' => now(),
            'expires_at' => $data['expiresAt'] ?: null,
            'created_by' => auth()->user()->getKey(),
        ]);

        $this->reset('title', 'body', 'expiresAt');
    }

    public function render()
    {
        abort_unless(auth()->user()->can('pengumuman.view'), 403);

        return view('livewire.portal.announcement.announcement-index', [
            'announcements' => Announcement::query()
                ->where('publish_at', '<=', now())
                ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>=', now()))
                ->latest('publish_at')
                ->limit(50)
                ->get(),
        ])->layout('components.layouts.portal', ['title' => 'Pengumuman']);
    }
}
