# The CRM

A Laravel 13 API with a small CRM core and a separate Tickets module that sells event tickets and reports every paid order to an external fiscalization service in the background.

## Start

You need only Docker with Compose v2. On Windows, clone the project and run everything inside WSL.

```bash
./setup.sh
```

The first run takes 5 to 10 minutes, because it builds the PHP image. The script is safe to run again.

- App: http://localhost:8000
- Login: `test@example.com` / `password`
- Reports received by the fiscalization mock: http://localhost:8001/reports

**Ports.** The app uses 8000, the mock 8001 and MySQL 3306. To change them before the first run, copy `.env.example` to `.env` and edit it. The variables are `APP_PORT` (change `APP_URL` to match), `FISCALIZATION_MOCK_PORT` and `FORWARD_DB_PORT`. The last one is not in the file, so add it. On a running project, edit `.env` and run `./vendor/bin/sail up -d`. The addresses at the top of `demo.http` must match.

**Stop and reset.**

```bash
./vendor/bin/sail stop                          # stop, start again with "sail up -d"
./vendor/bin/sail artisan migrate:fresh --seed  # back to the seeded data
rm -f fiscalization-mock/data/reports.json      # empty the mock's list of reports
./vendor/bin/sail down -v                       # remove containers and the database, then run setup.sh
```

## Try it

Open `demo.http` in PhpStorm and run the requests from top to bottom. The token and the IDs are saved for the next requests. It needs fresh data, because the last ticket can be bought only once. While `APP_DEBUG=true`, which is the default, 404 and 409 responses also contain a stack trace.

| Seeded event | What it is for |
|---|---|
| Summer Music Festival | A normal purchase, with plenty of tickets |
| Laravel Conference | Gives Ana Horvat a second order, so her profile shows more than one |
| Chamber Concert | One ticket left: the first purchase works, the second returns 409 |
| Stand-up Night | Sold out: always 409 |
| Opening Gala | Already started: 422 |

**Module flag.** Set `MODULE_TICKETS_ENABLED=false` in `.env`. The development server restarts by itself. The `/api/tickets` routes now return 404 and `modules` on the profile is empty. Set it back to `true` and the same orders are there again.

**Failed fiscalization.** By default, the mock answers at random: 60% success, 20% error, 20% too slow.

1. Set `FISCALIZATION_MOCK_MODE=error` in `.env` and run `./vendor/bin/sail up -d`.
2. Buy a ticket. The order is paid and its fiscalization is `pending`.
3. Wait about 4 minutes for all 5 attempts. The fiscalization is now `failed` and the order is still `paid`.
4. Set the mode to `success` and run `./vendor/bin/sail up -d` again.
5. Run `./vendor/bin/sail artisan tickets:retry-fiscalizations`, or add an order ID to retry only that one. A few seconds later the fiscalization is `confirmed`.

## How it is built

- **Core** (`app/`): employees who log in (`User`), customers, and the customer profile.
- **Tickets module** (`modules/Tickets`): events, orders, tickets and fiscalization, with its own routes, migrations, seeder and tests.
- **Mock** (`fiscalization-mock/`): a separate service in `compose.yaml` that stands in for the external one.

Dependencies point one way, from the module to the core. Only `config/modules.php` names modules, and a test fails if `app/`, `database/`, `routes/` or `tests/` contain the `Modules\` namespace. The core offers two places to plug in: profile sections and seeders, both collected through container tags.

To add a module:

1. Create `modules/<Name>` with a service provider in the namespace `Modules\<Name>`. It is autoloaded.
2. In the provider, load the migrations and tag the seeder with `DatabaseSeeder::MODULE_SEEDERS`.
3. To appear on the profile, implement `App\Profile\ProfileSection` and tag the class with `ProfileSection::class`.
4. Register the routes and tag the profile section only when `config('modules.<name>.enabled')` is true.
5. Add the provider and the `enabled` flag to `config/modules.php`.
6. Put tests in `modules/<Name>/tests`. They run with the others.

## Key decisions

- **`User` and `Customer` are separate.** Employees log in and customers do not, so a customer needs no password or access rights. I rejected one table with a role column, because every query and permission check would have to tell the two apart.
- **Tickets are reserved with one conditional `UPDATE`.** The check and the change are a single statement, so two buyers cannot both take the last ticket. I rejected reading the count and then saving it, because another buyer can get in between the two steps.
- **The `pending` fiscalization is saved in the same transaction as the order.** Every paid order therefore has a visible status, even if its job never reaches the queue. I rejected creating the record inside the job, because a lost job would leave no trace.
- **Every attempt sends the same idempotency key, the order ID.** After a timeout we cannot know whether the report was recorded, and a repeated key makes the retry safe. I rejected a new key per attempt, because the service would record the order twice.
- **A lost job is found by comparing records with the queue.** Every minute, a command dispatches a new job for each `pending` record that is over a minute old and has no row in the `jobs` table. I rejected dispatching again by age alone, because that would duplicate jobs that are only waiting for their next attempt.

## Open questions

**What happens to orders and tickets when the module is disabled?**
Nothing is deleted. The API routes and the profile section disappear, and everything comes back when the module is enabled again. Orders that are already paid are still reported to the fiscalization service.

**What if an order is cancelled while it is still being reported?**
Not implemented. I would let the report finish, because after a timeout we cannot know whether it was recorded. Then I would send a separate cancellation to the service. The tickets would go back on sale as soon as the order is cancelled.

## Assumptions

- Employees buy on behalf of customers.
- Events come from the seeder. There is no endpoint for creating them.
- All prices are in euros. They are stored as whole cents, and no currency is stored.
- An order has at most 10 tickets, all for one event.
- Payment is simulated and always succeeds. We only handle the fiscalization.
- The external service honours the idempotency key: a repeated key returns the original confirmation number. Without this, a retry after a timeout could report an order twice.

## Known limitations

- A double-clicked purchase creates two orders, because the purchase endpoint does not recognise a repeated request.
- Finding lost jobs works only with the `database` queue connection, for simplicity.
- The profile returns all orders of a customer at once, without pagination.
- There are no roles: every employee can do everything.

## Next steps

Besides fixing the limitations above:

1. Cancellation, with its own report to the fiscalization service
2. An alert when a fiscalization fails
3. A production web server and a CI pipeline

## Tests

```bash
./vendor/bin/sail test                           # everything
./vendor/bin/sail test --filter=LastTicketTest   # one file
./vendor/bin/sail pint --test                    # code style
./vendor/bin/sail php vendor/bin/phpstan analyse # static analysis
```

Tests use a separate MySQL database, `testing`. The containers must be running.

- **`LastTicketTest`** starts five real PHP processes that try to buy the last ticket at the same moment. Exactly one succeeds and four get a conflict. This proves that overselling is prevented between processes, not only inside one.
- **`DoubleReportingTest`** sends real requests to the mock. The first report is recorded but times out on our side, and the retry succeeds. The mock then holds exactly one report for the order, and we hold its original confirmation number. It leaves that one report in the mock's list on every run.
