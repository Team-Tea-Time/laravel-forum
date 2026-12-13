<?php

namespace TeamTeaTime\Forum\Http\Livewire\Pages;

use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\View as ViewFactory;
use Illuminate\View\View;
use Livewire\Component;
use TeamTeaTime\Forum\{
    Events\UserMarkedThreadsAsRead,
    Events\UserViewingUnread,
    Http\Livewire\Traits\CreatesAlerts,
    Http\Livewire\Traits\UpdatesContent,
    Models\Thread,
};

class UnreadThreads extends Component
{
    use CreatesAlerts, UpdatesContent;

    protected Collection $threads;

    protected function getThreads(Request $request): Collection
    {
        $threads = Thread::recent()->approved()->with('category', 'author', 'lastPost', 'lastPost.author', 'lastPost.thread');

        return $threads->get()->filter(function ($thread) use ($request) {
            return $thread->userReadStatus !== null
                && $thread->isAccessibleTo($request->user());
        });
    }

    public function mount(Request $request)
    {
        $this->touchUpdateKey();
    }

    public function markAsRead(Request $request): array
    {
        $threads = $this->getThreads($request);
        $threads->each(function ($thread) use ($request) {
            $thread->markAsRead($request->user());
        });

        $this->touchUpdateKey();

        UserMarkedThreadsAsRead::dispatch($request->user(), null, $threads);

        return $this->alert('threads.marked_read')->toLivewire();
    }

    public function render(Request $request): View
    {
        $threads = $this->getThreads($request);

        UserViewingUnread::dispatch($request->user(), $threads);

        return ViewFactory::make('forum::pages.thread.unread', [
            'threads' => $threads,
        ])->layout('forum::layouts.main');
    }
}
