{{--
    RELAY — Welcome page
    The root route (/) in web.php already redirects to /login or /conversations.
    This view is never actually shown, but Laravel requires it to exist.
--}}
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="refresh" content="0;url={{ url('/') }}">
    <title>RELAY</title>
</head>
<body>
    <p>Redirection en cours… <a href="{{ url('/') }}">Cliquez ici</a></p>
</body>
</html>
