<x-layout title="Editar respuesta">
    <section class="reading">
        <p><a href="{{ route('answers.show', [$post, $answer]) }}">Volver a la respuesta</a></p>
        <h1>Editar respuesta</h1>
        <form method="post" action="{{ route('answers.update', [$post, $answer]) }}" class="form-stack">
            @csrf @method('PATCH')
            <x-editor :document="$answer->document" :answer-id="$answer->id" />
            <button class="primary" type="submit">Guardar respuesta</button>
        </form>
    </section>
</x-layout>
