<?php

namespace TeamTeaTime\Forum\Support\Authorization;

use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Collection;
use TeamTeaTime\Forum\Models\{Category, Thread};
use TeamTeaTime\Forum\Support\Access\CategoryAccess;

/**
 * ThreadAuthorization provides utilities for authorizing thread requests.
 */
class ThreadAuthorization
{
    public static function approve(User $user, Thread $thread): bool
    {
        return $thread->isAccessibleTo($user)
            && $user->can('approveThreads')
            && $user->can('approveThreads', $thread->category);
    }

    public static function delete(User $user, Thread $thread): bool
    {
        return $thread->isAccessibleTo($user)
            && $user->can('deleteThreads', $thread->category)
            && $user->can('delete', $thread);
    }

    public static function restore(User $user, Thread $thread): bool
    {
        return $thread->isAccessibleTo($user)
            && $user->can('restoreThreads', $thread->category)
            && $user->can('restore', $thread);
    }

    public static function reply(User $user, Thread $thread): bool
    {
        if (!$thread->isAccessibleTo($user)) {
            return false;
        }

        if (!$thread->isApproved) {
            return $user->can('replyWithoutApproval', $thread);
        }

        return $user->can('reply', $thread);
    }

    public static function rename(User $user, Thread $thread): bool
    {
        return $thread->isAccessibleTo($user) && $user->can('rename', $thread);
    }

    public static function bulkMove(User $user, Collection $sourceCategories, Category $destinationCategory): bool
    {
        $accessibleCategoryIds = CategoryAccess::getFilteredIdsFor($user);

        if (!$accessibleCategoryIds->contains($destinationCategory->id) || !$user->can('moveThreadsTo', $destinationCategory)) {
            return false;
        }

        foreach ($sourceCategories as $category) {
            if (!$accessibleCategoryIds->contains($category->id) || !$user->can('moveThreadsFrom', $category)) {
                return false;
            }
        }

        return true;
    }

    public static function bulkApprove(User $user, array $threadIds): bool
    {
        if (!$user->can('approveThreads')) {
            return false;
        }

        $threads = Thread::whereIn('id', $threadIds)->with('category')->withTrashed()->get();
        $accessibleCategoryIds = CategoryAccess::getFilteredIdsFor($user);

        foreach ($threads as $thread) {
            $canView = $accessibleCategoryIds->contains($thread->category_id) && $user->can('view', $thread);
            $canApprove = $user->can('approveThreads', $thread->category);

            if (!($canView && $canApprove)) {
                return false;
            }
        }

        return true;
    }

    public static function bulkDelete(User $user, array $threadIds): bool
    {
        $query = Thread::whereIn('id', $threadIds);

        if ($user->can('viewTrashedThreads')) {
            $query = $query->withTrashed();
        }

        $threads = $query->with('category')->get();
        $accessibleCategoryIds = CategoryAccess::getFilteredIdsFor($user);

        foreach ($threads as $thread) {
            $canView = $accessibleCategoryIds->contains($thread->category_id) && $user->can('view', $thread);
            $canDelete = $user->can('deleteThreads', $thread->category) && $user->can('delete', $thread);

            if (!($canView && $canDelete)) {
                return false;
            }
        }

        return true;
    }

    public static function bulkLock(User $user, array $threadIds): bool
    {
        $query = Thread::whereIn('id', $threadIds);

        if ($user->can('viewTrashedThreads')) {
            $query = $query->withTrashed();
        }

        $categoryIds = $query->select('category_id')->distinct()->pluck('category_id');
        if ($categoryIds->isEmpty()) return false;

        $accessibleCategoryIds = CategoryAccess::getFilteredIdsFor($user);
        if ($accessibleCategoryIds->isEmpty()) return false;

        foreach (Category::whereIn('id', $categoryIds)->get() as $category) {
            if (!$accessibleCategoryIds->contains($category->id) || !$user->can('lockThreads', $category)) {
                return false;
            }
        }

        return true;
    }

    public static function bulkPin(User $user, array $threadIds): bool
    {
        $query = Thread::whereIn('id', $threadIds);

        if ($user->can('viewTrashedThreads')) {
            $query = $query->withTrashed();
        }

        $categoryIds = $query->select('category_id')->distinct()->pluck('category_id');
        if ($categoryIds->isEmpty()) return false;

        $accessibleCategoryIds = CategoryAccess::getFilteredIdsFor($user);
        if ($accessibleCategoryIds->isEmpty()) return false;

        foreach (Category::whereIn('id', $categoryIds)->get() as $category) {
            if (!$accessibleCategoryIds->contains($category->id) || !$user->can('pinThreads', $category)) {
                return false;
            }
        }

        return true;
    }

    public static function bulkRestore(User $user, array $threadIds): bool
    {
        if (!$user->can('viewTrashedThreads')) {
            return false;
        }

        $threads = Thread::whereIn('id', $threadIds)->with('category')->onlyTrashed()->get();
        foreach ($threads as $thread) {
            if (!$thread->isAccessibleTo($user)
                || !($user->can('restoreThreads', $thread->category) && $user->can('restore', $thread))) {
                return false;
            }
        }

        return true;
    }
}
