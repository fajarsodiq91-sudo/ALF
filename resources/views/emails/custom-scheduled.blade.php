<x-mail::message>
{!! str_replace(["\r\n", "\n"], '', nl2br(e(trim($body)))) !!}
</x-mail::message>
