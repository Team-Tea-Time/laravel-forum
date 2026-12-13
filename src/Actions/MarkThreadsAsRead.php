<?php

namespace TeamTeaTime\Forum\Actions;

use Illuminate\Foundation\Auth\User;
use TeamTeaTime\Forum\Models\Category;
use TeamTeaTime\Forum\Models\Thread;

class MarkThreadsAsRead extends BaseAction
{
    private User $user;
    private ?Category $category;

    public function __construct(User $user, ?Category $category)
    {
        $this->user = $user;
        $this->category = $category;
    }

    protected function transact()
    {
        $threads = Thread::recent();

        if ($this->category !== null) {
            $threads = $threads->where('category_id', $this->category->id);
        }

        $threads = $threads->get()->filter(function ($thread) {
            return $thread->userReadStatus != null
                && $thread->isAccessibleTo($this->user);
        });

        foreach ($threads as $thread) {
            $thread->markAsRead($this->user);
        }

        return $threads;
    }
}
