# Development containers

The app runs in Docker on this server, for development only. You open it in the browser on your
PC; edits to PHP, Blade, CSS and JS files show without rebuilding anything.

Everything is defined in `compose.yaml` (services and settings) and `Dockerfile` (the image,
target `dev`). No `.env` file is used or created. The database in the containers is disposable.

Run every command below from the checkout you want to serve (the main checkout or a worktree).

## Start

```sh
docker compose up -d
```

This starts six containers: `app` (the site, FrankenPHP with PHP 8.4), `vite` (asset server with
hot reload), `queue`, `scheduler`, `mysql` and `redis`.

The first start is slow: it builds the image (10 minutes or more), then runs `composer install`,
`npm ci`, the storage link, the migrations and the development seeders. The seeders make a large
data set and take about 25 minutes on this server. Later starts skip the seeding and are ready
within a minute. `docker compose ps` shows `app` as `healthy` when the site is ready;
`docker compose logs -f app` shows the progress. `queue` and `scheduler` start once `app` is
healthy.

## Open the app

- Students and teachers: `http://<server address>:8080/login`
- Admins: `http://<server address>:8080/login/admin`

`<server address>` is the server's LAN address, its Tailscale address or name, or `localhost`
on the server itself. Assets and hot reload come from port 5173 on the same address, so both
ports must be reachable from your PC.

## Seeded accounts

| Role    | Login page    | Login id                                | Password   |
|---------|---------------|-----------------------------------------|------------|
| Admin   | `/login/admin`| `admin1@demo.test`                      | `admin1`   |
| Admin   | `/login/admin`| the e-mail of any other admin (random)  | `password` |
| Teacher | `/login`      | the teacher's NIP (random number)       | `password` |
| Student | `/login`      | the student's NIS (random number)       | `password` |

The seeders make 13 classrooms with students, 15 teachers and 5 admins with random numbers, so
look the login ids up:

```sh
docker compose exec mysql mysql -unicquiz -pnicquiz-dev nicquiz -e "select nis, name from students limit 5; select nip, name from teachers limit 5; select email from users where id in (select user_id from admins);"
```

## Connect a database tool (DBeaver)

MySQL is published on the server's own `127.0.0.1:3306`, so nothing on the network can reach
it directly. In DBeaver, switch on the SSH tunnel with your usual login to this server, then:

| Setting  | Value         |
|----------|---------------|
| Host     | `localhost`   |
| Port     | `3306`        |
| Database | `nicquiz`     |
| Username | `nicquiz`     |
| Password | `nicquiz-dev` |

Set the driver property `allowPublicKeyRetrieval` to `true`.

To connect without a tunnel, publish the port on one address of the server (LAN or Tailscale):

```sh
DB_BIND_ADDRESS=<server address> docker compose up -d mysql
```

Anyone who can reach that address can then log in with the password above; Docker bypasses ufw.
`DB_FORWARD_PORT` changes the port on the server (default 3306).

## Stop

```sh
docker compose stop      # stop, keep the database
docker compose down      # remove the containers, keep the database
docker compose down -v   # remove the containers and the database (the next start seeds again)
```

## Logs

```sh
docker compose logs -f app        # requests, PHP errors, first-start output
docker compose logs -f vite queue scheduler
```

Laravel also writes `storage/logs/laravel.log` in the checkout.

## Run the tests

```sh
docker compose exec app php artisan test
```

They run on an in-memory SQLite database, as outside the containers; the development database
is not touched.

To run them on MySQL instead, on the separate empty database `nicquiz_test`:

```sh
docker compose exec -e TEST_DB_DATABASE=nicquiz_test app php artisan test
```

## Wipe the database and seed it again

```sh
docker compose exec app nicquiz-prepare --fresh
```

This drops every table in the container database, migrates and seeds again (about 25 minutes).
If the first start stopped half-way through seeding, the next start notices and seeds again
from scratch.

## A second checkout beside the first

`compose.yaml` fixes the project name to `nicquiz`, so a plain `docker compose` in any checkout
means the same stack. A second checkout therefore needs its own project name and ports. In the
other checkout:

```sh
APP_PORT=8081 VITE_PORT=5174 DB_FORWARD_PORT=3307 docker compose -p nicquiz-other up -d
```

Use the same `-p` (and the same ports) for every later command of that checkout, for example
`APP_PORT=8081 VITE_PORT=5174 DB_FORWARD_PORT=3307 docker compose -p nicquiz-other down`. Each project has its own
database.

## Without an OpenAI key

Essay scoring calls OpenAI with the key from `OPEN_AI_API_KEY`. The containers take it from the
environment of the shell that runs `docker compose up`; if it is not set, the key is empty.

Everything else works without it. With an empty key, OpenAI answers the essay-scoring request
with an authentication error. When a teacher runs grading for an assignment that has essay
answers, the grading stops with an error (in development you see Laravel's error page) and no
scores of that assignment are saved, multiple-choice included. Assignments without essay
answers grade normally. To use a key for one session:

```sh
OPEN_AI_API_KEY=... docker compose up -d
```

## Notes

- Files written by the containers (`vendor/`, `node_modules/`, `public/hot`, `storage/`) are
  ignored by git. The start does not regenerate `_ide_helper*.php`.
- MySQL and Redis are not published on the server; reach them through the containers, for
  example `docker compose exec redis redis-cli`.
- After changing `Dockerfile`, rebuild with `docker compose up -d --build`.
