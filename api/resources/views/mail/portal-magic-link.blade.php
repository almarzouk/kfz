Hallo,

@if ($purpose === 'invite')
Sie wurden eingeladen, das Kundenportal von {{ $companyName }} zu nutzen.
@else
Hier ist Ihr Anmeldelink für das Kundenportal von {{ $companyName }}.
@endif

Link (gültig für kurze Zeit):
{{ $url }}

Falls Sie diese Anfrage nicht gestellt haben, können Sie diese E-Mail ignorieren.
