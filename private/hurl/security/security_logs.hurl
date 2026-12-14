# Read the mixed-format fixture only as an authenticated administrator.
GET {{base}}/login/
HTTP 200
[Captures]
csrf: regex /__CSRF__ = '(.*?)'/

POST {{base}}/ohcrud/admin/getLogData/
Content-Type: application/json
{"CSRF":"{{csrf}}","LOG":"mixed.log","PAGE":1,"LIMIT":1}
HTTP 401

POST {{base}}/ohcrud/users/login/
Content-Type: application/json
{"CSRF":"{{csrf}}","USERNAME":"testadmin","PASSWORD":"Test-password-42!"}
HTTP 200

GET {{base}}/?action=logs&log=mixed.log
HTTP 200
[Asserts]
body contains "id=\"logDetails\""
body contains "value=\"mixed.log\""

POST {{base}}/ohcrud/admin/getLogData/
Content-Type: application/json
{"LOG":"mixed.log","PAGE":1,"LIMIT":1}
HTTP 400

POST {{base}}/ohcrud/admin/getLogData/
Content-Type: application/json
{"CSRF":"{{csrf}}","LOG":"settings.php","PAGE":1,"LIMIT":1}
HTTP 404

POST {{base}}/ohcrud/admin/getLogData/
Content-Type: application/json
{"CSRF":"{{csrf}}","LOG":"mixed.log","PAGE":1,"LIMIT":2}
HTTP 200
[Asserts]
jsonpath "$.data" count == 2
jsonpath "$.data[0].message" == "200 GET /example HTTP/1.1"
jsonpath "$.data[0].context.status" == 200
jsonpath "$.data[1].message" == "Worker ready"
jsonpath "$.pagination.totalRecords" == 2

POST {{base}}/ohcrud/users/logout/
Content-Type: application/json
{"CSRF":"{{csrf}}"}
HTTP 200

POST {{base}}/ohcrud/users/login/
Content-Type: application/json
{"CSRF":"{{csrf}}","USERNAME":"testreader","PASSWORD":"Test-password-42!"}
HTTP 200

POST {{base}}/ohcrud/admin/getLogData/
Content-Type: application/json
{"CSRF":"{{csrf}}","LOG":"mixed.log","PAGE":1,"LIMIT":1}
HTTP 403
