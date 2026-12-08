<x-mail::message>
# {{ $mensagem->saudacao }}

@foreach ($mensagem->linhas as $linha)
{{ $linha }}

@endforeach
@if ($mensagem->accaoUrl)
<x-mail::button :url="$mensagem->accaoUrl">
{{ $mensagem->accaoTexto }}
</x-mail::button>
@endif

Obrigado,<br>
{{ config('app.name') }}

<small>{{ $mensagem->rodape ?? 'Recebe esta mensagem porque tem uma consulta marcada através da SobaCare. Pode escolher os canais em Definições → Notificações.' }}</small>
</x-mail::message>
