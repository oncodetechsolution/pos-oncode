@component('mail::message')
# Welcome {{ $user->name }}

Your account is now approved.

**Email:** {{ $user->email }}  
**Password:** {{ $password }}

@component('mail::button', ['url' => url('/login')])
Login Now
@endcomponent

Please change your password once logged in.  
Thanks,<br>
{{ config('app.name') }}
@endcomponent
