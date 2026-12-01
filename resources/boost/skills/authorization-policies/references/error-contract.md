# Error contract: `code` in every JSON error

Clients (mobile apps, front ends) decide what to show based on the `code` of an error response, not on the message. The message is translated and may change; the code is stable.

```json
{
    "code": "belongs_to_other_user",
    "message": "You can not delete a review of someone else."
}
```

## How the code reaches the response

The second argument of `$this->deny($message, $code)` becomes the code of the `AuthorizationException`. A hook in `bootstrap/app.php` copies the exception code into every JSON error response:

```php
->withExceptions(function (Exceptions $exceptions) {
    $exceptions->respond(function (Response $response, Throwable $exception) {
        if (! $response instanceof JsonResponse) {
            return $response;
        }

        return tap($response)->setData(array_merge([
            'code' => (match (true) {
                $exception->getCode() === 0 => $exception->getPrevious()?->getCode(),
                default => $exception->getCode(),
            }) ?? 0,
        ], $response->getData(true)));
    });
})
```

`Response` is `Symfony\Component\HttpFoundation\Response` and `JsonResponse` is `Illuminate\Http\JsonResponse`.

Check that `bootstrap/app.php` contains this hook before relying on codes. If it is missing, tell the user and ask before adding it: it changes the body of every JSON error response of the application.

When no code is given, `code` is `0`. A 403 with `code: 0` in an API response means a denial without a reason: fix the policy.

## Denials outside a policy

A precondition that applies to a group of routes is checked in a middleware. Throw the same exception a policy would produce, so the response has the same shape:

```php
use Illuminate\Auth\Access\AuthorizationException;

if ($request->user()->isNotCompleted()) {
    throw new AuthorizationException(
        __('middleware.ensure_user_is_complete.not_completed'),
        'not_completed',
    );
}
```

- The translation key is `middleware.{middleware_snake}.{reason}`.
- Do not use `abort(403, ...)`: it has no code.

## OpenAPI

When the project has an OpenAPI specification, the 403 response of an endpoint must be defined in it with `message` and `code`. Do not change the specification yourself; ask the user to add the response when it is missing.

## Codes are part of the API

- Never rename a code that is already released: clients depend on it.
- Adding a new reason to an existing ability is a new code. Mention it to the user so the client team can handle it.
