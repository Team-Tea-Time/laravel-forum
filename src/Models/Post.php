<?php

namespace TeamTeaTime\Forum\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User;
use TeamTeaTime\Forum\Models\Traits\HasApproval;
use TeamTeaTime\Forum\Models\Traits\HasAuthor;
use TeamTeaTime\Forum\Models\Traits\HasSoftDeletion;
use TeamTeaTime\Forum\Support\Frontend\Forum;

class Post extends BaseModel
{
    use SoftDeletes;
    use HasApproval, HasAuthor, HasSoftDeletion;

    protected $table = 'forum_posts';
    protected $dates = ['deleted_at'];
    protected $fillable = [
        'thread_id',
        'author_id',
        'post_id',
        'sequence',
        'content',
        'approved_at',
    ];
    protected $appends = ['route'];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->perPage = config('forum.general.pagination.posts');
    }

    public function thread(): BelongsTo
    {
        return $this->belongsTo(Thread::class)->withTrashed();
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Post::class, 'post_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Post::class, 'post_id')->withTrashed();
    }

    public function scopeRecent(Builder $query): Builder
    {
        $age = strtotime(config('forum.general.old_thread_threshold'), 0);
        $cutoff = time() - $age;

        return $query->where('updated_at', '>', date('Y-m-d H:i:s', $cutoff))->orderBy('updated_at', 'desc');
    }

    public function scopeFirstInThread(Builder $query): Builder
    {
        return $query->where('sequence', 1);
    }

    public function scopeNotFirstInThread(Builder $query): Builder
    {
        return $query->where('sequence', '!=', 1);
    }

    public function scopeApprovalVisibleTo(Builder $query, ?User $user): Builder
    {
        if ($user !== null && $user->can('approvePosts')) {
            // Note: access to posts returned by the query still needs to be checked via isAccessibleTo
            return $query;
        }

        $globallyEnabled = config('forum.general.content_approval.posts.enable_globally');

        return $query->where(function (Builder $q) use ($user, $globallyEnabled) {
            $q->approved();

            if (!$globallyEnabled) {
                $q->orWhereHas('thread.category', fn ($c) => $c->where('post_approval_enabled', false));
            }

            if ($user !== null) {
                $q->orWhere('author_id', $user->getKey());
            }
        });
    }

    public function getPage(): int
    {
        return ceil($this->sequence / $this->getPerPage());
    }

    protected function route(): Attribute
    {
        return new Attribute(
            get: fn() => Forum::route('thread.show', $this),
        );
    }

    public function isAccessibleTo(?User $user): bool
    {
        if (!$this->thread->isAccessibleTo($user)) {
            return false;
        }

        if ($this->thread->category->requiresPostApproval() && !$this->isApproved) {
            $isAuthor = $user != null && $this->author_id == $user->getKey();
            $canApprovePosts = $user != null
                && $user->can('approvePosts')
                && $user->can('approvePosts', $this->thread);

            if (!$isAuthor && !$canApprovePosts) return false;
        }

        return true;
    }
}
