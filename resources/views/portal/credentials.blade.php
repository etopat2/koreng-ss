<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><title>Account slips</title><style>body{font:14px Arial,sans-serif;margin:20px}.slip{border:1px solid #555;padding:18px;margin:0 0 16px;max-width:600px;break-inside:avoid}h1{font-size:18px}@media print{button{display:none}.slip{page-break-inside:avoid}}</style></head>
<body><button onclick="window.print()">Print account slips</button>
@foreach($users as $user)<section class="slip"><h1>Koreng Secondary School — Account details</h1><p>Name: {{ $user->name }}</p><p>Username: {{ $user->username }}</p><p>Temporary password: {{ $passwords[$user->id] }}</p><p>Change this password the first time you sign in.</p></section>@endforeach
</body></html>
