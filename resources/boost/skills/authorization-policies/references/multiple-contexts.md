# Policies per context

An application can serve several audiences with different rules for the same model: an end user may delete their own review through the API, while an administrator may delete any review in the admin dashboard. Each audience is a context with its own set of policies.

## When to use

Use this only when the application has more than one audience with its own routes (for example `routes/api.php`, `routes/partner-api.php` and an admin dashboard in `routes/web.php`) and a model needs different rules in each. With one audience, a single `App\Policies\{Model}Policy` is enough.

Before creating anything, look for an existing context: a sub-folder of `app/Policies`, a `Serving…` event in `app/Events` and a `…ServiceProvider` that listens to it. Extend what exists.

## Structure

| Piece | Location | Example |
|---|---|---|
| Policies of the default API | `app/Policies` | `App\Policies\ReviewPolicy` |
| Policies of another context | `app/Policies/{Context}` | `App\Policies\AdminDashboard\ReviewPolicy` |
| Event that marks the context as active | `app/Events/Serving{Context}.php` | `ServingAdminDashboard` |
| Middleware that fires the event | `app/Http/Middleware/DispatchServing{Context}Event.php` | `DispatchServingAdminDashboardEvent` |
| Provider that registers the policies | `app/Providers/{Context}ServiceProvider.php` | `AdminDashboardServiceProvider` |

The policies of the default API are discovered by Laravel. The policies of another context are only registered when its event fires, and then replace the default ones for that request.

```php
namespace App\Providers;

class AdminDashboardServiceProvider extends ServiceProvider
{
    protected array $policies = [
        Review::class => ReviewPolicy::class,
        User::class => UserPolicy::class,
    ];

    public function boot(): void
    {
        Event::listen(function (ServingAdminDashboard $event) {
            foreach ($this->policies as $model => $policy) {
                Gate::policy($model, $policy);
            }
        });
    }
}
```

```php
namespace App\Http\Middleware;

class DispatchServingAdminDashboardEvent
{
    public function handle(Request $request, Closure $next): Response
    {
        event(new ServingAdminDashboard($request));

        return $next($request);
    }
}
```

## Rules

- Add the middleware to the middleware group or route group of the context, so it runs on every request of that context and on no other.
- For a Livewire-based context, also register the middleware with `Livewire::addPersistentMiddleware([...])`, otherwise the policies are not registered on Livewire update requests.
- Add a new policy of the context to the `$policies` array of its provider. Without it, the default policy of the model is used silently.
- Translation keys get the context as first segment: `policies.admin_dashboard.review.delete.no_permission`.
- Policies of a staff context are usually permission-based: `$authUser->hasPermission(Permission::DeleteAnyReview)`. Name permissions `{Verb}{Any|Own}{Subject}`.
- Tests of a context policy go in `tests/Policies/{Context}/{Model}/` and must fire the event themselves (see `testing.md`).
