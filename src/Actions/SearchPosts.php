<?php

namespace TeamTeaTime\Forum\Actions;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use TeamTeaTime\Forum\Models\Category;
use TeamTeaTime\Forum\Models\Post;
use TeamTeaTime\Forum\Support\Access\CategoryAccess;

class SearchPosts extends BaseAction
{
    private ?Category $category;
    private string $term;
    private ?User $user;

    public function __construct(?Category $category, string $term, ?User $user = null)
    {
        $this->category = $category;
        $this->term = $term;
        $this->user = $user;
    }

    protected function transact()
    {
        $user = $this->user ?? Auth::user();

        $accessibleCategoryIds = CategoryAccess::getFilteredIdsFor($user);
        $gate = Gate::forUser($user);

        $posts = Post::orderBy('created_at', 'DESC')
            ->with('thread', 'thread.category')
            ->whereHas('thread', function (Builder $query) use ($accessibleCategoryIds) {
                $query->withTrashed()
                    ->whereIn('category_id', $accessibleCategoryIds);

                if ($this->category !== null) {
                    $query->where('category_id', $this->category->id);
                }
            })
            ->where('content', 'like', "%{$this->term}%")
            ->paginate();

        $threadIds = $posts->getCollection()->pluck('thread')->filter(function ($thread) use ($gate) {
            return $gate->allows('view', $thread);
        })->pluck('id')->unique();

        $posts->setCollection($posts->getCollection()->filter(function ($post) use ($threadIds) {
            return $threadIds->contains($post->thread->id);
        }));

        return $posts;
    }
}
