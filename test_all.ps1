$r = Invoke-WebRequest -Uri 'http://localhost:8000/api/login' -Method POST -Headers @{'Content-Type'='application/json'} -Body '{"email":"test@example.com","password":"password123"}' -UseBasicParsing -SessionVariable sess
Write-Host "Login: " $r.Content

$r = Invoke-WebRequest -Uri 'http://localhost:8000/api/me' -Method GET -Headers @{'Accept'='application/json'} -WebSession $sess -UseBasicParsing
Write-Host "Me: " $r.Content

$r = Invoke-WebRequest -Uri 'http://localhost:8000/api/stats' -Method GET -Headers @{'Accept'='application/json'} -WebSession $sess -UseBasicParsing
Write-Host "Stats: " $r.Content

$r = Invoke-WebRequest -Uri 'http://localhost:8000/api/profile' -Method PUT -Headers @{'Content-Type'='application/json'; 'Accept'='application/json'} -Body '{"name":"Updated Name","address":"New Address","phone_number":"555-1234"}' -WebSession $sess -UseBasicParsing
Write-Host "Update Profile: " $r.Content