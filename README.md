# auths

A framework-agnostic authentication core for PHP 8.3+. It answers one question — does this person own this address? —
and leaves accounts, sessions and texts to the application.

```shell
composer require eugene-erg/auths
```

| The user… | Class | Gives |
|---|---|---|
| enters a code sent to their address | `Otp` | `Proof` |
| comes back from Google, GitHub… | `OAuth` | `Proof` and the account there |
| sends a code from the site to a bot | `InboundCode` | `Proof` |
| enters a login and a password | `Password` | `UserId` |

A `Proof` says who owns an address; `Identities` tells which user has it, or attaches it to one. Until 1.0 a minor
version may change what is public.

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

`of()` lists what a user can sign in by. `detach()` takes an address away from its owner; check first that something is
left: another address, or a password.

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

## Sign in by a message to a bot

```php
$telegram = new InboundCode(new ProviderType('telegram'), $requests, $clock);

// 1. On the site: keep the token in a cookie, show the code or a link https://t.me/your_bot?start=<code>
$started = $telegram->start($signIn, origin: 'Chrome, Berlin');

// 2. In the bot: say what is asked for and where from, with buttons "Yes, it is me" and "No"
$pending = $telegram->find($codeFromMessage); // null: wrong or expired
// …and after "Yes"
$telegram->approve($code, new ChannelAddress($telegramUserId));

// 3. On the site, every few seconds: null until it is approved
$proof = $telegram->finish($cookie, $signIn);
```

- **Always ask before `approve()`.** Somebody can start a sign-in at home and talk a user into sending the code: by
  approving, the user lets them in. The question, with the place, is what stops it.
- **Never put the browser's own words into `origin`.** The one who starts a sign-in writes the `User-Agent` header: shown
  as it is, it may say "You have won! Press Yes". Choose the name out of those you know (Chrome, Firefox…) and check
  that the address is an address.
- **Check that the webhook comes from the messenger** (in Telegram, the header `X-Telegram-Bot-Api-Secret-Token`).
- **Not for SMS or email**: the sender of those is easy to forge. Use `Otp` there.
- `approve()` and `remove()` of the repository must be atomic:

  ```sql
  UPDATE inbound_requests SET approved_by = :sender
  WHERE code_hash = :hash AND approved_by IS NULL AND expires_at > :now;

  DELETE FROM inbound_requests WHERE browser_token_hash = :hash;
  ```

## Sign in by a password

The package stores no passwords. The application keeps the hash, where it keeps its users, and gives it by
`PasswordRepositoryInterface`.

```php
$hasher = new PasswordHasher();
$password = new Password($passwordRepository, $attempts, $hasher, $clock);

$hash = $hasher->hash($newPassword); // store it; UnacceptablePasswordException when it is too short or too long
$userId = $password->verify($login, $enteredPassword);
```

- An unknown login and a wrong password are one `VerificationFailedException`, and take the same time. After 10 wrong
  passwords in 15 minutes the login gets `TooManyAttemptsException`, whether there is such a user or not.
- Hashes made by `password_hash()` before go on working, and are made anew with the settings of today on sign-in. Until
  then a login with an old hash may answer in another time than an unknown one.
- To reset a password, prove the address by `Otp` with an action of its own, find the user by `Identities::ownerOf()`
  and store a new hash.
- Bring logins to one form before you store and check them. Passwords with accents or "й" can be typed in two forms of
  Unicode: normalize them to NFC, always or never.
- Refusing passwords known from leaks is up to the application.

## What the application does

- **Implements** `CodeSenderInterface`, `ChallengeRepositoryInterface` and `IdentityRepositoryInterface`, and the
  repositories of the other ways you use. Their methods must be atomic, or the limits can be passed by requests made
  at the same time:

  ```sql
  -- attempt(): no row returned means null
  UPDATE challenges SET attempts = attempts + 1
  WHERE id = :id AND consumed_at IS NULL AND expires_at > :now AND attempts < :max RETURNING *;

  -- consume(): true when one row was changed
  UPDATE challenges SET consumed_at = :now WHERE id = :id AND consumed_at IS NULL;

  -- claim(): true when one row was added; needs UNIQUE (type, address)
  INSERT INTO identities (type, address, user_id, created_at)
  VALUES (:type, :address, :user_id, :now) ON CONFLICT DO NOTHING;

  -- release(): true when one row was removed
  DELETE FROM identities WHERE type = :type AND address = :address AND user_id = :user_id;
  ```

  `add()` of challenges and of attempts counts and inserts, so it needs a lock on the address or
  the key (in PostgreSQL, `pg_advisory_xact_lock`).
- **Checks its repositories.** They are easy to write almost right. The traits of `EugeneErg\Auths\Testing` hold the tests
  of what they promise for PHPUnit, use them in tests of your own:

  | Trait | Checks |
  |---|---|
  | `ChallengePromises` | `Otp\ChallengeRepositoryInterface` |
  | `AuthorizationPromises` | `OAuth\AuthorizationRepositoryInterface` |
  | `InboundRequestPromises` | `Inbound\InboundRequestRepositoryInterface` |
  | `AttemptPromises`, `PasswordPromises` | `Password\AttemptRepositoryInterface`, `Password\PasswordRepositoryInterface` |
  | `IdentityPromises` | `Identity\IdentityRepositoryInterface` |

  ```php
  final class DatabaseChallengesTest extends TestCase
  {
      use ChallengePromises;

      protected function challenges(): ChallengeRepositoryInterface
      {
          return new DatabaseChallenges($this->connection); // an empty table for every test
      }
  }
  ```

  What two processes do at the same moment they cannot check: try that by yourself.
- **Normalizes addresses** before `start()`: `A@example.com` and `a@example.com` are two addresses here.
- **Limits requests by IP**: the package limits them by address only.
- **Never tells that an address has an account**: no "unknown email" on sign-in, no "already registered" before the code
  is verified.
