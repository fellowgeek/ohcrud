GET {{base}}/login/
HTTP 200
[Captures]
csrf: regex /__CSRF__ = '(.*?)'/

POST {{base}}/ohcrud/users/login/
Content-Type: application/json
{"CSRF":"{{csrf}}","USERNAME":"testadmin","PASSWORD":"Test-password-42!"}
HTTP 200

GET {{base}}/?action=server
HTTP 200
[Asserts]
body contains "ohCRUD Admin - Server"
body contains "data-name=\"server\""
body contains "Server Details"
body not contains "data-name=\"tables\""
body contains "<div class=\"block-header\">SERVER</div>"
body contains "href=\"/?action=authentication\""
body not contains "<div class=\"card-header\">Authentication</div>"

GET {{base}}/?action=authentication
HTTP 200
[Asserts]
body contains "ohCRUD Admin - Authentication"
body contains "data-name=\"authentication\""
body contains "Apply the database migrations to configure passkey sign-in."
body not contains "data-name=\"tables\""

POST {{base}}/ohcrud/admin/setPasskeyPolicy/
Content-Type: application/json
{"ENABLED":true}
HTTP 400

GET {{base}}/?action=users&table=Pages
HTTP 200
[Asserts]
body contains "name=\"TABLE\" value=\"Users\""
body contains "id=\"userPasskeys\""
body not contains "Admin view not found."

POST {{base}}/ohcrud/admin/getUserPasskeys/
Content-Type: application/json
{"USER_ID":3}
HTTP 400

POST {{base}}/ohcrud/admin/manageUserPasskey/
Content-Type: application/json
{"USER_ID":3,"ACTION":"delete"}
HTTP 400

# The installation has not provisioned passkey storage.
POST {{base}}/ohcrud/admin/getUserPasskeys/
Content-Type: application/json
{"CSRF":"{{csrf}}","USER_ID":3}
HTTP 403

POST {{base}}/ohcrud/users/logout/
Content-Type: application/json
{"CSRF":"{{csrf}}"}
HTTP 200

GET {{base}}/?action=server
HTTP 200
[Asserts]
body not contains "Server Details"
body not contains "data-name=\"server\""

GET {{base}}/?action=authentication
HTTP 200
[Asserts]
body not contains "data-name=\"authentication\""
body not contains "href=\"/?action=authentication\""

POST {{base}}/ohcrud/admin/setPasskeyPolicy/
Content-Type: application/json
{"CSRF":"{{csrf}}","ENABLED":true}
HTTP 401

POST {{base}}/ohcrud/admin/getUserPasskeys/
Content-Type: application/json
{"CSRF":"{{csrf}}","USER_ID":3}
HTTP 401

POST {{base}}/ohcrud/admin/manageUserPasskey/
Content-Type: application/json
{"CSRF":"{{csrf}}","USER_ID":3,"ACTION":"disable"}
HTTP 401

POST {{base}}/ohcrud/users/login/
Content-Type: application/json
{"CSRF":"{{csrf}}","USERNAME":"testreader","PASSWORD":"Test-password-42!"}
HTTP 200
[Asserts]
jsonpath "$.data.loggedIn" == true

GET {{base}}/?action=authentication
HTTP 200
[Asserts]
body not contains "data-name=\"authentication\""
body not contains "href=\"/?action=authentication\""

POST {{base}}/ohcrud/admin/setPasskeyPolicy/
Content-Type: application/json
{"CSRF":"{{csrf}}","ENABLED":true}
HTTP 403

POST {{base}}/ohcrud/admin/getUserPasskeys/
Content-Type: application/json
{"CSRF":"{{csrf}}","USER_ID":1}
HTTP 403

POST {{base}}/ohcrud/admin/manageUserPasskey/
Content-Type: application/json
{"CSRF":"{{csrf}}","USER_ID":1,"ACTION":"enable"}
HTTP 403
