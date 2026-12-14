# Run with python3 private/tests/http_tests.py; never uses the developer database.
GET {{base}}/login/?redirect=/%22%3E%3Cscript%3Ewindow.audit=1%3C/script%3E
HTTP 200
[Captures]
csrf: regex /__CSRF__ = '(.*?)'/
[Asserts]
body not contains "<script>window.audit=1</script>"
body contains "&quot;&gt;&lt;script&gt;"
body not contains "Sign in with a passkey"
body contains "data-name=\"login\""

GET {{base}}/login/?redirect=//example.invalid/
HTTP 200
[Asserts]
body contains "name=\"REDIRECT_FULL\" value=\"/\""
xpath "string(//nav/a[@id='btnLoginCancel']/@href)" == "/"
xpath "string(//div[contains(@class, 'card-totp')]//nav/a/@href)" == "/login/?redirect=%2F"

# The passkey endpoints fail closed on an installation without an enabled policy.
POST {{base}}/ohcrud/users/passkeyLoginOptions/
Content-Type: application/json
{"CSRF":"{{csrf}}"}
HTTP 403

POST {{base}}/ohcrud/users/loginPasskey/
Content-Type: application/json
{"CSRF":"{{csrf}}","CREDENTIAL":{}}
HTTP 401

POST {{base}}/ohcrud/users/passkeyLoginOptions/
Content-Type: application/json
{}
HTTP 400

POST {{base}}/ohcrud/users/login/
Content-Type: application/json
{"CSRF":"{{csrf}}","USERNAME":"testadmin","PASSWORD":"Test-password-42!","REDIRECT":"https://example.invalid/"}
HTTP 200
[Asserts]
jsonpath "$.success" == true
jsonpath "$.data.REDIRECT" == "/"

GET {{base}}/login/?redirect=//example.invalid/
HTTP 200
[Asserts]
body contains "data-name=\"security\""
body contains "Account security"
body not contains "Manage users"
body contains "id=\"securityLogout\""
xpath "string(//nav/a[@href='/?action=tables']//strong)" == "testadmin"
body contains "id=\"passwordForm\""
body not contains "id=\"loginForm\""
body not contains "id=\"btnCMSEdit\""
body not contains "example.invalid"

GET {{base}}/security/
HTTP 200
[Asserts]
body contains "Signed in as"
xpath "string(//nav/a[@href='/?action=tables']//strong)" == "testadmin"
body not contains "Manage users"
