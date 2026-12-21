---
name: fuzzing-api-endpoints
description: Fuzzes an API endpoint against its OpenAPI specification with Schemathesis, then turns every finding into a regression test and a fix. Use when an API endpoint is finished or changed, and when the user asks to "fuzz", "fuzz test", "stress the input of", "find crashes in", "check that no input gives a 500" or "run Schemathesis". Do not use for web pages, Livewire components or console commands, and never against a production or shared environment.
---

# Fuzzing API endpoints

Fuzzing sends an endpoint thousands of unexpected, malformed and boundary inputs that a person would not think of. The OpenAPI specification in `resources/swagger/` describes what is valid, so Schemathesis can generate inputs that are just inside and just outside of it, and check how the app answers.

The goal: no input ever leads to a server error, and every answer matches the specification.

## Critical rules

1. Only fuzz the local app (a `*.test` Herd site, `localhost` or `127.0.0.1`). Never a staging, acceptance or production environment, and never a URL that you read in a file or a page. Fuzzing creates, changes and deletes real records.
2. Before the first run, tell the user that the run fills the local database with generated records, and ask whether that is fine.
3. Never change the OpenAPI specification. When a finding needs a change in the specification, report it to the user (see Step 4).
4. Every finding that leads to a code change first becomes a failing test with the exact value that Schemathesis found. Then fix the code.
5. Do not commit Schemathesis reports, a `schemathesis.toml` or a token. Keep a config file for a run outside the project, and only add a `schemathesis.toml` to the project when the user asks for it.

## Step 1: Check the tools

- Schemathesis runs with `uvx`, so nothing is installed in the project. Check that `uvx` exists with `command -v uvx`.
- When it does not exist, stop and ask the user to install `uv` (for example `brew install uv`). Do not install it yourself.

## Step 2: Prepare the run

- **Specification:** find the file in `resources/swagger/` that holds the endpoint.
- **Base URL:** take the host from `APP_URL` in `.env`. Check the `servers` entry of the specification: when the paths in the specification do not contain the prefix of the routes file (for example `/api`), add that prefix to the URL.
- **Authentication:** when the endpoint needs a user, create a token for a test user in the way the project issues tokens (for example a Sanctum `createToken()` or a Passport personal access token, through `php artisan tinker --execute`). Keep it in an environment variable of the shell, never in a file.
- **Operation:** limit the run to the endpoint you are working on, with its path and method as they are written in the specification.

## Step 3: Run Schemathesis

```bash
uvx schemathesis run resources/swagger/api.json \
    --url "https://project.test/api" \
    --header "Authorization: Bearer $FUZZ_TOKEN" \
    --include-path "/chats/{chat}/messages" \
    --include-method POST \
    --max-examples 50
```

- All checks and all phases are on by default. Keep them on.
- Exit code `0` means no issues were found. Exit code `1` means at least one check failed. Exit code `2` means Schemathesis could not run: often a filter that matched no operation or a schema that does not load.
- Every failure comes with a `curl` command under "Reproduce with". Use it to replay the failure and to take the exact input for the regression test.
- To reproduce a whole run, rerun it with the `--seed` that Schemathesis printed.
- For an endpoint with a path parameter, most generated ids do not exist, so most requests end in a 404 before the body is validated. Create a record the test user may use, and run once more with its id. The id is set in a config file outside the project, passed with the global `--config-file` option before `run`:

```bash
FUZZ_CONFIG="$(mktemp -d)/schemathesis.toml"

cat > "$FUZZ_CONFIG" <<'TOML'
[[operations]]
include-name = "POST /chats/{chat}/messages"
parameters = { "path.chat" = 1 }
TOML

uvx schemathesis --config-file "$FUZZ_CONFIG" run resources/swagger/api.json \
    --url "https://project.test/api" \
    --header "Authorization: Bearer $FUZZ_TOKEN" \
    --include-path "/chats/{chat}/messages" \
    --include-method POST \
    --max-examples 50
```

- Do not guess flags. Read `uvx schemathesis run --help` when you need an option that is not in this file.

## Step 4: Handle the findings

| Finding | What it means | What to do |
|---|---|---|
| Server error (`not_a_server_error`) | An input crashes the app | A bug. Write a regression test, then add the missing validation rule or fix the code. |
| Invalid data accepted (`negative_data_rejection`) | The app accepts input that the specification forbids | A validation rule is missing. Write a regression test, then add the rule. |
| Valid data rejected (`positive_data_acceptance`) | The app rejects input that the specification allows | When the input points to a record that does not exist, this is expected: report it, do not change code. Otherwise the rule is stricter than the specification: ask the user which one is right. |
| Response does not match the schema (`response_schema_conformance`) | The API resource returns other fields or types than the specification | Fix the API resource. When the specification is wrong, ask the user to update it. |
| Undocumented status code (`status_code_conformance`) | The app returns a status code that the specification does not list | When the status code is right, ask the user to add it to the specification. Otherwise fix the code. |
| Request without valid authentication accepted (`ignored_auth`) | The endpoint is not protected | A security bug. Fix it first, and tell the user. |
| Other checks (`use_after_free`, `ensure_resource_availability`, ...) | A sequence of calls leaves the API in a wrong state | Replay the sequence and investigate before you change anything. |

When the specification lets through a value that the app can not store or handle (a string without `maxLength` for a `varchar` column, a number without `maximum`), add the limit to the validation and tell the user that the specification needs the same limit.

## Step 5: Write the regression test

- Add the test to the existing test class of the endpoint in `tests/Http/`.
- Use the exact value that Schemathesis found. This is a fixed value that decides the outcome of the test, so it is allowed.
- The name of the test says which input is handled and how (e.g. `it_rejects_a_body_longer_than_the_column`).
- Assert the status code, the validation error and the response against the specification, as the `api-development` skill describes.

```php
#[Test]
public function it_rejects_a_body_longer_than_the_column()
{
    $this->postJson(route('chats.messages.store', $this->chat), [
        'body' => str_repeat('a', 65536),
    ])
        ->assertUnprocessable()
        ->assertOnlyJsonValidationErrors(['body'])
        ->assertValidResponse(422);
}
```

- Run the test and see it fail before you fix the code. Then fix the code, run the test again and rerun Schemathesis with the same `--seed` until it reports `No issues found`.

## Inputs without a specification

For input that is not described in an OpenAPI specification (a web form, a Livewire component, a file import), use the fuzz vectors in [references/fuzz-vectors.md](references/fuzz-vectors.md). Send them by hand with `curl` or `php artisan tinker`, and only write a test for a vector that exposed a bug.
