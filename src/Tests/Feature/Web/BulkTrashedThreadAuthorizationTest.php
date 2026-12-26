<?php

namespace TeamTeaTime\Forum\Tests\Feature\Web;

use Carbon\Carbon;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Gate;
use Orchestra\Testbench\Factories\UserFactory;
use PHPUnit\Framework\Attributes\Test;
use TeamTeaTime\Forum\Database\Factories\CategoryFactory;
use TeamTeaTime\Forum\Database\Factories\PostFactory;
use TeamTeaTime\Forum\Database\Factories\ThreadFactory;
use TeamTeaTime\Forum\Models\Category;
use TeamTeaTime\Forum\Models\Post;
use TeamTeaTime\Forum\Models\Thread;
use TeamTeaTime\Forum\Support\Frontend\Forum;
use TeamTeaTime\Forum\Tests\FeatureTestCase;

class BulkTrashedThreadAuthorizationTest extends FeatureTestCase
{
    private Category $category;
    private User $author;
    private User $otherUser;
    private Thread $trashedThread;

    protected function setUp(): void
    {
        parent::setUp();

        $this->author = UserFactory::new()->createOne();
        $this->otherUser = UserFactory::new()->createOne();
        $this->category = CategoryFactory::new()->createOne();

        $this->trashedThread = ThreadFactory::new()->createOne([
            'author_id' => $this->author->getKey(),
            'category_id' => $this->category->getKey(),
            'deleted_at' => Carbon::now(),
        ]);
        PostFactory::new()->createOne([
            'thread_id' => $this->trashedThread->getKey(),
            'author_id' => $this->author->getKey(),
        ]);
    }

    #[Test]
    public function should_not_bulk_restore_threads_by_another_user()
    {
        $response = $this->actingAs($this->otherUser)
            ->post(Forum::route('forum.bulk.thread.restore'), [
                'threads' => [$this->trashedThread->getKey()],
            ]);

        $response->assertForbidden();
        $this->assertTrue(Thread::withTrashed()->find($this->trashedThread->getKey())->trashed());
    }

    #[Test]
    public function should_bulk_restore_own_threads()
    {
        $response = $this->actingAs($this->author)
            ->post(Forum::route('forum.bulk.thread.restore'), [
                'threads' => [$this->trashedThread->getKey()],
            ]);

        $response->assertRedirect();
        $this->assertFalse(Thread::withTrashed()->find($this->trashedThread->getKey())->trashed());
    }

    #[Test]
    public function should_not_bulk_perma_delete_trashed_threads_by_another_user()
    {
        $ownThread = ThreadFactory::new()->createOne([
            'author_id' => $this->otherUser->getKey(),
            'category_id' => $this->category->getKey(),
        ]);

        $response = $this->actingAs($this->otherUser)
            ->delete(Forum::route('forum.bulk.thread.delete'), [
                'threads' => [$ownThread->getKey(), $this->trashedThread->getKey()],
                'permadelete' => true,
            ]);

        $response->assertForbidden();
        $this->assertEquals(1, Post::withTrashed()->where('thread_id', $this->trashedThread->getKey())->count());
    }

    #[Test]
    public function should_not_bulk_approve_trashed_threads_in_restricted_category()
    {
        $thread = ThreadFactory::new()->createOne([
            'author_id' => $this->author->getKey(),
            'category_id' => $this->category->getKey(),
            'approved_at' => null,
            'deleted_at' => Carbon::now(),
        ]);

        Gate::before(function ($user, $ability, $arguments) {
            if ($ability === 'approveThreads' && ($arguments[0] ?? null) instanceof Category) {
                return false;
            }
        });

        $response = $this->actingAs($this->otherUser)
            ->post(Forum::route('forum.bulk.thread.approve'), [
                'threads' => [$thread->getKey()],
            ]);

        $response->assertForbidden();
        $this->assertNull(Thread::withTrashed()->find($thread->getKey())->approved_at);
    }
}
