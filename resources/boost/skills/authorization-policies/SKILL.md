---
name: authorization-policies
description: Writes, invokes and tests Laravel policies and gates so that every denial returns a translated message and a machine-readable code. Use when the user asks to "add a policy", "authorize this endpoint", "restrict access", "only the owner may", "add a permission check", "return a 403" or "add a gate", when a route, form request, controller or Livewire component must check what the user is allowed to do, and whenever a class in app/Policies or tests/Policies is created or edited. Do not use for authentication (login, tokens, guards) or for input validation.
---

# Authorization with Policies

Every authorization rule lives in a policy. A denial always tells the client two things: a translated message for the user and a stable code the client can branch on.

```json
{
    "code": "belongs_to_other_user",
    "message": "You can not delete a review of someone else."
}
```

## Critical rules

1. A policy method returns `Response|bool` and never a bare `false`. Deny with `$this->deny($message, $code)`, and end with `return $this->allow();`.
2. The message is a translation: `__('policies.{model}.{ability}.{reason}')`. The code is the `{reason}` part, in snake_case.
3. The rule itself (ownership, permission, state of the model) is only written in the policy. Never in a controller, form request, action or Livewire component.
4. Guard a request with `Gate::authorize()` in a form request or `$this->authorize()` in a controller. Never with `->can()` on the route, `$user->can()`, `Gate::allows()` or `abort(403)`: those throw away the message and the code, and spread the checks over several places. (`@can` in Blade is fine for showing or hiding an element.)
5. Every policy ability has its own test class with real gate checks. Endpoint tests only prove the policy is wired, with a mocked policy.

## Step 1: Choose the right tool

| The check is about | Use |
|---|---|
| A model, or creating a model (owner, tenant, role) | A policy method |
| The state of the model: it has linked records, it already exists, it has the wrong type | A policy method with its own reason. Not a closure in `after()` of a form request, and not a boolean in `authorize()` |
| Access to a tool or area without a model (Horizon, Swagger UI, the back office) | A gate, see "Gates" below |
| A precondition for a whole group of routes (profile completed, active subscription) | A middleware that throws an `AuthorizationException` with a code, see `references/error-contract.md` |

## Step 2: Write the policy method

```php
namespace App\Policies;

use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Auth\Access\Response;

class ReviewPolicy
{
    use HandlesAuthorization;

    public function create(User $user, Product $product): Response|bool
    {
        if ($product->reviews()->where('user_id', $user->id)->exists()) {
            return $this->deny(__('policies.review.create.already_reviewed'), 'already_reviewed');
        }

        return $this->allow();
    }

    public function delete(User $user, Review $review): Response|bool
    {
        if ($user->id !== $review->user_id) {
            return $this->deny(__('policies.review.delete.belongs_to_other_user'), 'belongs_to_other_user');
        }

        return $this->allow();
    }
}
```

- Location and name: `app/Policies/{Model}Policy.php`. Laravel discovers it by that name.
- One policy per model. An ability about a child model goes in the policy of the child: `TaskCommentPolicy::update(User $user, TaskComment $comment)`, not `TaskPolicy::updateComment(User $user, Task $task, TaskComment $comment)`.
- The class uses the `HandlesAuthorization` trait.
- One `if` per reason to deny, each returning early. Do not combine reasons with `||`: every reason needs its own message and code.
- Use the standard ability names where they fit: `viewAny`, `view`, `create`, `update`, `delete`. Any other ability is a verb: `report`, `complete`, `accept`.
- An ability for creating a child of a parent receives the parent: `create(User $user, Product $product)`.
- When the model that is checked is also a user, name the first argument `$authUser` and the second `$user`.
- Check a permission through the permission enum of the project: `$authUser->hasPermission(Permission::DeleteAnyUser)`.

## Step 3: Add the translations

Add a key per reason in `lang/{locale}/policies.php`, for every locale of the project. The structure is model, ability, reason, all in snake_case.

```php
return [
    'review' => [
        'create' => [
            'already_reviewed' => 'You have already written a review for this product.',
        ],
        'delete' => [
            'belongs_to_other_user' => 'You can not delete a review of someone else.',
        ],
    ],
];
```

Reuse the same reason name for the same situation across policies: `belongs_to_other_user`, `no_permission`, `own_user`.

## Step 4: Invoke the policy

**The route has a form request:** authorize in the form request. Return the result of `Gate::authorize()`; the return type is `Illuminate\Auth\Access\Response`.

```php
public function authorize(): Response
{
    return Gate::authorize('update', $this->route('review'));
}
```

For an ability that receives a parent, pass the model class and the parent:

```php
return Gate::authorize('create', [Review::class, $this->route('product')]);
```

**The route has no form request:** do not create one only to authorize. Authorize as the first statement of the controller method.

```php
public function destroy(Review $review): Response
{
    $this->authorize('delete', $review);

    // ...
}
```

`$this->authorize()` needs the `AuthorizesRequests` trait on the base controller. When the base controller does not use it, call `Gate::authorize('delete', $review)` instead.

**A Livewire component:** authorize the page in `boot()`, so it runs on every request, and authorize again at the top of every action method with the ability of that action.

**The route needs no authorization:** remove the `authorize()` method from the form request.

## Step 5: Test

1. Create `tests/Policies/{Model}/{Ability}{Model}PolicyTest.php` with one test per path through the method.
2. Add two tests to the end of the test class of every endpoint that invokes the ability:
   `it_returns_successful_response_if_allowed_by_policy` and `it_returns_unauthorized_response_if_denied_by_policy`.

Consult `references/testing.md` for the exact shape of both, for permission-based policies and for Livewire components.

## Gates

Use a gate for access that is not tied to a model.

- Define gates in a `configureGates()` method of `AuthServiceProvider`.
- Name: `view{Tool}`, for example `viewHorizon`, `viewSwaggerUI`, `viewPulse`.
- The gate checks one case of the permission enum.
- Apply it to a route with `->can('viewApplicationHealth')`.

```php
Gate::define('viewSwaggerUI', function (User $user) {
    return $user->hasPermission(Permission::ViewSwaggerUI);
});
```

## One model, different rules per API

When the application serves more than one audience (a public API, a partner API, an admin dashboard) and the same model needs different rules for each, consult `references/multiple-contexts.md` before adding a second policy for a model.

## Examples

### Example 1: "Only the author may delete a comment"

Actions:

1. Add `delete(User $user, Comment $comment): Response|bool` to `CommentPolicy` with a `belongs_to_other_user` denial.
2. Add `policies.comment.delete.belongs_to_other_user` to every locale.
3. `CommentController@destroy` has no form request: add `$this->authorize('delete', $comment);` as its first statement.
4. Create `tests/Policies/Comment/DeleteCommentPolicyTest.php` with an allow test and a deny test.
5. Add the two mocked policy tests to `DestroyCommentTest`.

Result: another user gets a 403 with `code: belongs_to_other_user`.

### Example 2: "An artist with artworks can not be deleted"

The current code checks this in the `after()` method of a `DestroyArtistRequest` with empty rules.

Actions:

1. Add the check to `ArtistPolicy::delete()` as a second denial, after the permission check: `$this->deny(__('policies.artist.delete.has_linked_records'), 'has_linked_records')`.
2. Delete `DestroyArtistRequest`: a form request that only authorizes is not needed.
3. Add `$this->authorize('delete', $artist);` as the first statement of `ArtistController@destroy`.
4. Add the translation and a deny test to `DeleteArtistPolicyTest`.

Result: the rule and its message live in one place, and the client gets a 403 with `code: has_linked_records`.

### Example 3: "A user can only review a product once"

This is a rule about what the user may do, not about the shape of the input, so it is a policy rule and not a validation rule.

Actions:

1. Add `create(User $user, Product $product)` to `ReviewPolicy` with an `already_reviewed` denial.
2. Invoke it with `Gate::authorize('create', [Review::class, $this->route('product')])` in `StoreProductReviewRequest`.
3. Add the translations and the tests as in Example 1.

## Common mistakes

### The 403 response says "This action is unauthorized." and `code` is 0

Cause: the policy returned `false`, or the form request returned a boolean from `authorize()` (for example `$this->user()->can(...)`).
Solution: return `$this->deny($message, $code)` in the policy and `Gate::authorize(...)` in the form request.

### The `code` key is missing from the response

Cause: the application does not add the exception code to JSON error responses yet.
Solution: see `references/error-contract.md`.

### The policy is never called

Cause: the policy does not follow the `App\Policies\{Model}Policy` name, or it belongs to another context that is not being served.
Solution: register it with `Gate::policy()`, or see `references/multiple-contexts.md`.

### A test fails with a missing translation exception

Cause: the `policies.…` key does not exist in the locale used by the tests.
Solution: add the key to every locale. Do not replace the translation by a hard-coded string.

### The endpoint test passes but another user can still access the record

Cause: the endpoint tests mock the policy, so they do not test the rule.
Solution: add the missing case to the policy test class of that ability.
