# auths

A framework-agnostic authentication core for PHP 8.3+. It answers one question — does this person own this address? —
and leaves accounts, sessions and texts to the application.

> In development, no release yet. Ready: codes sent to an address (`Otp`), OAuth and OpenID Connect (`OAuth`), and
> owners of addresses (`Identities`). Passwords and codes the user sends to us are still in the old `AuthService`, which
> is deprecated: do not use it.

## Sign in by a code

```php
$otp = new Otp(new ProviderType('email'), $sender, $challenges, $clock, $secret);
$identities = new Identities($identityRepository, $clock);
$signIn = new Action('sign-in');

// 1. The answer is the same for any address: "If the address is right, we have sent a code"
$started = $otp->start(new ChannelAddress('user@example.com'), $signIn);

// 2. A wrong, expired, used or unknown code: one VerificationFailedException for all
$proof = $otp->verify(new ChallengeId($idFromClient), $codeFromClient, $signIn);

// 3. Sign in, or register
$userId = $identities->ownerOf($proof);
```

To attach one more address to a signed-in user, start with them and give the proof to `attach()`:

```php
$started = $otp->start($address, new Action('attach'), $currentUserId);
$proof = $otp->verify($started->id, $code, new Action('attach'));
$result = $identities->attach($currentUserId, $proof); // Attached, AlreadyAttached or OwnedByAnother
```

To confirm an action, check whose the address is: `$identities->ownerOf($proof)` must be the current user. The proof
alone only says that the code came to the address it was sent to.

## Sign in by OAuth

The authorization code flow with PKCE, `state`, `nonce` and a tie to the browser that started it. Google, GitHub and
others are adapters: implement `OAuthProviderInterface`.

```php
$google = new OAuth(new ProviderType('google'), $googleProvider, $authorizations, $clock);

// 1. Keep the token in a cookie (HttpOnly, Secure, SameSite=Lax) and redirect
$started = $google->start($signIn, 'https://app.example/oauth/google');
// $started->browserToken, $started->url

// 2. On the return
$finished = $google->finish($query['state'], $query['code'], $cookie, $signIn);
$userId = $identities->ownerOf($finished->proof);
```

- **The proof is of the account at the provider, not of its email.** Do not sign in to an existing account because its
  email is the same as `$finished->account->email`: let its owner sign in first and attach the provider.
- **Give every provider a redirect URI of its own**, so that an answer of one is not taken for an answer of another.
- `AuthorizationRepositoryInterface::take()` must be atomic:

  ```sql
  DELETE FROM authorizations WHERE state_hash = :hash AND expires_at > :now RETURNING *;
  ```

## What the application does

- **Implements** `CodeSenderInterface`, `ChallengeRepositoryInterface` and `IdentityRepositoryInterface`, and what OAuth
  needs. The methods of the repositories must be atomic, or the limits can be passed by requests made at the same time:

  ```sql
  -- attempt(): no row returned means null
  UPDATE challenges SET attempts = attempts + 1
  WHERE id = :id AND consumed_at IS NULL AND expires_at > :now AND attempts < :max RETURNING *;

  -- consume(): true when one row was changed
  UPDATE challenges SET consumed_at = :now WHERE id = :id AND consumed_at IS NULL;

  -- claim(): true when one row was added; needs UNIQUE (type, address)
  INSERT INTO identities (type, address, user_id, created_at)
  VALUES (:type, :address, :user_id, :now) ON CONFLICT DO NOTHING;
  ```

  `add()` counts and inserts, so it needs a lock on the address (in PostgreSQL, `pg_advisory_xact_lock`).
- **Normalizes addresses** before `start()`: `A@example.com` and `a@example.com` are two addresses here.
- **Limits requests by IP**: the package limits them by address only.
- **Never tells that an address has an account**: no "unknown email" on sign-in, no "already registered" before the code
  is verified.
