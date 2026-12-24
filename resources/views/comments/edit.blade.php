<x-layout title="Editar comentario">
    <section class="reading">
        <p><a href="{{ $comment->answer_id ? route('answers.show', [$post, $comment->answer_id]) : route('posts.show', $post) }}#comentarios">Volver a los comentarios</a></p>
        <h1>Editar comentario</h1>
        <form method="post" action="{{ route('comments.update', [$post, $comment]) }}" class="form-stack">
            @csrf @method('PATCH')
            <div>
                <label for="comment-body">Tu comentario</label>
                <textarea name="body" id="comment-body" maxlength="1000" rows="4" required data-autosize>{{ old('body', $comment->body) }}</textarea>
            </div>
            <button class="primary" type="submit">Guardar comentario</button>
        </form>
    </section>
</x-layout>
