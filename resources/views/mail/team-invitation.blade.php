<x-mail::message>
# Rejoignez l’équipe {{ $teamName }}

Vous êtes invité à rejoindre l’équipe **{{ $teamName }}** sur {{ config('app.name') }} avec le rôle **{{ $roleLabel }}**.

<x-mail::button :url="$url">
Voir l’invitation
</x-mail::button>

Ce lien fonctionne une seule fois et expire le {{ $expiresOn }}. Si vous n’attendiez pas ce message, ignorez-le.
</x-mail::message>
