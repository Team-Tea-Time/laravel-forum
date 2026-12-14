<div class="card mb-2" style="border-color: #eee;">
    <div class="card-body">
        <div class="mb-2">
            <span class="float-end">
                <a href="{{ Forum::route('thread.show', $post) }}" class="text-muted">#{{ $post->sequence }}</a>
            </span>
            <strong v-pre>{{ $post->authorName }}</strong> <span class="text-muted">{{ $post->posted }}</span>
        </div>
        {!! Forum::render(\Illuminate\Support\Str::limit($post->content)) !!}
    </div>
</div>
