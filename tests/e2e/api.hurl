# E2E tests against a running HovelAPI server.
# Usage: hurl --test --variable base_url=http://localhost:8080 tests/e2e/api.hurl

# Returns user JSON with valid credentials
GET {{base_url}}/api/v1/users/7
[BasicAuth]
test: test
HTTP 200
[Asserts]
jsonpath "$.id" == 7
jsonpath "$.name" == "Morgan"

# Returns Undefined for unknown user id
GET {{base_url}}/api/v1/users/999
[BasicAuth]
test: test
HTTP 200
[Asserts]
jsonpath "$.id" == 999
jsonpath "$.name" == "Undefined"

# Returns 404 for non-numeric user id
GET {{base_url}}/api/v1/users/abc
[BasicAuth]
test: test
HTTP 404

# Returns 404 for unknown route
GET {{base_url}}/api/v1/unknown
[BasicAuth]
test: test
HTTP 404

# Rejects request without credentials
GET {{base_url}}/api/v1/users/7
HTTP 401
[Asserts]
header "WWW-Authenticate" startsWith "Basic"
body == "You must be logged in to view this page."

# Rejects request with wrong password
GET {{base_url}}/api/v1/users/7
[BasicAuth]
test: wrong
HTTP 401
[Asserts]
body == "You must be logged in to view this page."

# Rejects request with unknown user
GET {{base_url}}/api/v1/users/7
[BasicAuth]
nobody: test
HTTP 401
[Asserts]
body == "You must be logged in to view this page."

# Uses the primary language of a regional tag (ja-JP -> ja)
GET {{base_url}}/api/v1/users/7
Accept-Language: ja-JP
HTTP 401
[Asserts]
body == "このページを見るにはログインが必要です。"

# Unregistered languages fall back to English
GET {{base_url}}/api/v1/users/7
Accept-Language: fr-FR,ja;q=0.8
HTTP 401
[Asserts]
body == "You must be logged in to view this page."

# Returns Japanese message for Accept-Language: ja
GET {{base_url}}/api/v1/users/7
Accept-Language: ja,en;q=0.8
HTTP 401
[Asserts]
body == "このページを見るにはログインが必要です。"
