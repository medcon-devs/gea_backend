<p>Hello {{ $user->first_name ?? $user->name ?? 'Doctor' }},</p>

<p>You are registered for: <strong>{{ $live->title }}</strong></p>

<p>Join link:</p>
<p><a href="{{ $join_url }}">{{ $join_url }}</a></p>

<p>Start: {{ optional($live->start_at)->format('Y-m-d H:i') }}</p>

<p>Thanks,<br/>GEA-CME</p>
