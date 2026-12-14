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
body contains "href=\"/?action=settings\""
body contains "CLEAR CACHE"

POST {{base}}/ohcrud/admin/clearCache/
Content-Type: application/json
{}
HTTP 400

POST {{base}}/ohcrud/admin/clearCache/
Content-Type: application/json
{"CSRF":"{{csrf}}"}
HTTP 200
[Asserts]
jsonpath "$.success" == true
jsonpath "$.data.cleared" >= 0

GET {{base}}/?action=settings
HTTP 200
[Asserts]
body contains "ohCRUD Admin - Settings"
body contains "data-name=\"settings\""
body contains "Debug mode"
body contains "Database connection"
body contains "role=\"switch\""
body not contains "isolated-test-secret"
body not contains "MYSQL_HOST"
body contains "Apply the database migrations to configure passkey sign-in."
body not contains "data-name=\"tables\""

# Existing administrator bookmarks open the new settings page.
GET {{base}}/?action=authentication
HTTP 200
[Asserts]
body contains "ohCRUD Admin - Settings"

POST {{base}}/ohcrud/admin/saveSettings/
Content-Type: application/json
{"SETTINGS":{"CMS_LAZY_LOAD_IMAGES":true}}
HTTP 400

# Reject the whole request if any key is protected, malformed or unavailable.
POST {{base}}/ohcrud/admin/saveSettings/
Content-Type: application/json
{"CSRF":"{{csrf}}","SETTINGS":{"CMS_LAZY_LOAD_IMAGES":true,"ADMIN_ENABLE_SQL_EXECUTION":true}}
HTTP 403

POST {{base}}/ohcrud/admin/saveSettings/
Content-Type: application/json
{"CSRF":"{{csrf}}","SETTINGS":{"DB_CONFIG":false}}
HTTP 403

POST {{base}}/ohcrud/admin/saveSettings/
Content-Type: application/json
{"CSRF":"{{csrf}}","SETTINGS":{"DEBUG_MODE":"false"}}
HTTP 403

POST {{base}}/ohcrud/admin/saveSettings/
Content-Type: application/json
{"CSRF":"{{csrf}}","SETTINGS":{"PASSKEY_ENABLED":true}}
HTTP 403

GET {{base}}/?action=settings
HTTP 200
[Asserts]
body contains "const __OHCRUD_CMS_LAZY_LOAD_IMAGES__ = false"

POST {{base}}/ohcrud/admin/saveSettings/
Content-Type: application/json
{"CSRF":"{{csrf}}","SETTINGS":{"CMS_LAZY_LOAD_IMAGES":true,"DEBUG_MODE":true}}
HTTP 200

GET {{base}}/?action=settings
HTTP 200
[Asserts]
body contains "const __OHCRUD_CMS_LAZY_LOAD_IMAGES__ = true"
body contains "const __OHCRUD_DEBUG_MODE__ = true"

POST {{base}}/ohcrud/admin/saveSettings/
Content-Type: application/json
{"CSRF":"{{csrf}}","SETTINGS":{"CMS_LAZY_LOAD_IMAGES":false,"DEBUG_MODE":false}}
HTTP 200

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

GET {{base}}/?action=settings
HTTP 200
[Asserts]
body not contains "data-name=\"settings\""
body not contains "href=\"/?action=settings\""
body not contains "CLEAR CACHE"

POST {{base}}/ohcrud/admin/clearCache/
Content-Type: application/json
{"CSRF":"{{csrf}}"}
HTTP 401

POST {{base}}/ohcrud/admin/saveSettings/
Content-Type: application/json
{"CSRF":"{{csrf}}","SETTINGS":{"DEBUG_MODE":true}}
HTTP 401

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

GET {{base}}/?action=settings
HTTP 200
[Asserts]
body not contains "data-name=\"settings\""
body not contains "href=\"/?action=settings\""
body not contains "CLEAR CACHE"

POST {{base}}/ohcrud/admin/clearCache/
Content-Type: application/json
{"CSRF":"{{csrf}}"}
HTTP 403

POST {{base}}/ohcrud/admin/saveSettings/
Content-Type: application/json
{"CSRF":"{{csrf}}","SETTINGS":{"DEBUG_MODE":true}}
HTTP 403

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
