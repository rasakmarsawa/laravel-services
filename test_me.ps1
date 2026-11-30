$r = Invoke-WebRequest -Uri 'http://localhost:8000/api/me' -Method GET -Headers @{'Accept'='application/json'} -WebSession $sess -UseBasicParsing
$r.Content