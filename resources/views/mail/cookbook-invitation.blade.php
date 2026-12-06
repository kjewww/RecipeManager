<x-mail::message>
# {{ __('You have been invited to the cookbook ":name"', ['name' => $cookbook]) }}

@if ($invitedBy)
{{ __(':name would like to share a cookbook with you.', ['name' => $invitedBy]) }}
@else
{{ __('Someone would like to share a cookbook with you.') }}
@endif

<x-mail::button :url="$url" align="left">
{{ __('Accept invitation') }}
</x-mail::button>

<p class="sub" style="color: #56617a;">{{ __('The invitation is valid until :date.', ['date' => $expiresAt->isoFormat('LLL')]) }}</p>

<p class="sub" style="color: #56617a;">{{ __('If you did not expect this invitation, you can ignore this email.') }}</p>
</x-mail::message>
