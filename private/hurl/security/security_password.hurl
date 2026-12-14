GET {{base}}/login/
HTTP 200
[Captures]
csrf: regex /__CSRF__ = '(.*?)'/

POST {{base}}/ohcrud/users/changePassword/
Content-Type: application/json
{"CSRF":"{{csrf}}","PASSWORD":"Test-password-42!","NEW_PASSWORD":"Changed-password-42!"}
HTTP 401

POST {{base}}/ohcrud/users/login/
Content-Type: application/json
{"CSRF":"{{csrf}}","USERNAME":"testreader","PASSWORD":"Test-password-42!"}
HTTP 200

POST {{base}}/ohcrud/users/changePassword/
Content-Type: application/json
{"PASSWORD":"Test-password-42!","NEW_PASSWORD":"Changed-password-42!"}
HTTP 400

POST {{base}}/ohcrud/users/changePassword/
Content-Type: application/json
{"CSRF":"{{csrf}}","PASSWORD":"wrong","NEW_PASSWORD":"Changed-password-42!"}
HTTP 403

POST {{base}}/ohcrud/users/changePassword/
Content-Type: application/json
{"CSRF":"{{csrf}}","PASSWORD":"Test-password-42!","NEW_PASSWORD":"weak"}
HTTP 400

POST {{base}}/ohcrud/users/changePassword/
Content-Type: application/json
{"CSRF":"{{csrf}}","PASSWORD":"Test-password-42!","NEW_PASSWORD":"Test-password-42!"}
HTTP 400

# A supplied user ID must never select another account.
POST {{base}}/ohcrud/users/changePassword/
Content-Type: application/json
{"CSRF":"{{csrf}}","ID":1,"PASSWORD":"Test-password-42!","NEW_PASSWORD":"Changed-password-42!"}
HTTP 200
[Asserts]
jsonpath "$.data" == true
body not contains "Changed-password"

GET {{base}}/login/
HTTP 200
[Asserts]
body contains "Signed in as"
xpath "string(//nav/span//strong)" == "testreader"
body not contains "href=\"/?action=tables\""
body not contains "Manage users"

POST {{base}}/ohcrud/users/logout/
Content-Type: application/json
{"CSRF":"{{csrf}}"}
HTTP 200

POST {{base}}/ohcrud/users/login/
Content-Type: application/json
{"CSRF":"{{csrf}}","USERNAME":"testreader","PASSWORD":"Test-password-42!"}
HTTP 401

POST {{base}}/ohcrud/users/login/
Content-Type: application/json
{"CSRF":"{{csrf}}","USERNAME":"testreader","PASSWORD":"Changed-password-42!"}
HTTP 200
[Asserts]
jsonpath "$.data.loggedIn" == true

POST {{base}}/ohcrud/users/login/
Content-Type: application/json
{"CSRF":"{{csrf}}","USERNAME":"testadmin","PASSWORD":"Test-password-42!"}
HTTP 200
[Asserts]
jsonpath "$.data.loggedIn" == true
