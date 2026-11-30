$r = Invoke-WebRequest -Uri 'http://localhost:8000/api/login' -Method POST -Headers @{'Content-Type'='application/json'} -Body '{"email":"test@example.com","password":"password123"}' -UseBasicParsing -SessionVariable sess
$r.Content
$r.Headers