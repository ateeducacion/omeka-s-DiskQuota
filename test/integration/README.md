Run this regression only in a disposable Omeka installation with DiskQuota active
and an administrator `admin@example.com`. It creates sites, items and uploaded
media and requires the real core API, database and HTTP upload handling.

CI runs it automatically on PHP 8.3 and SQLite in the `sqlite_integration` job
of `.github/workflows/ci.yml`. The job takes the official Omeka S 4.2.1 release,
unmodified, and [mysql-shim](https://github.com/erseco/mysql-shim) 0.2.0, which
runs Omeka's MySQL code on a SQLite file. Omeka CLI 0.18.0 installs Omeka and
activates this module. The three downloads are verified against their published
SHA256. No production data or GitHub secrets are used.
`url-ingestion.php` downloads its fixtures from the loopback address, which Omeka S
4.3 refuses: it needs another way to serve them before the job can use that version.
The disposable instance accepts `image/png`, `text/plain` and `application/octet-stream`
for the generated `.txt` fixture, whose detected MIME type varies by libmagic
version; Omeka's file validation remains enabled.

To run the same job locally, download the three releases as the job does, unpack
the two ZIP files, then run:

```sh
bash test/integration/run-sqlite.sh /path/to/disposable/omeka-s /path/to/omeka-s-cli.phar /path/to/mysql-shim-0.2.0
```

PHP needs `pdo_sqlite` and Omeka's required extensions, including `pdo_mysql` and `fileinfo`;
ImageMagick's `convert` command must also be available, as in the CI job.

The runner executes five HTTP regressions, printing their checks and failing on
any HTTP error or missing `AUDIT_RESULT=PASS`. Both PHP servers and the temporary database/uploads are removed
on exit. Installed Omeka data remains in the disposable checkout.

- `contradictory-item.php`: explicit item overrides and pending site assignments.
- `pending-uploads.php`: the selected multipart file, aggregate user/site quotas,
  failed item creation/update cleanup, retry, exact limits and final media ownership.
- `site-assignment.php`: adding an existing item to a site, alone and together
  with a new upload in the same update, against the site's remaining quota.
- `site-resources.php`: the real site admin > Resources action, dispatched as an
  author with site admin permission, with private items of another owner in the
  pool and core's `UpdateSiteItems` job run synchronously.
- `url-ingestion.php`: real local HTTP downloads without multipart data, unknown
  and forged sizes, user/site limits, unlimited quotas, `store_original=false`
  and removal of real thumbnails after rejecting a batch.

The second server serves generated download fixtures on loopback port 8766;
the application test server listens on 8765. The runner collects failures across
all scripts. Use it once against a clean disposable installation.

Quota enforcement runs on `media.ingest_file.pre`, after Omeka has the real
temporary file and has resolved its owner/item, and before permanent storage.
Pending originals are counted separately from persisted media. Failed hydration
removes only new files using Omeka's original/thumbnail deletion routine;
shutdown cleanup also removes tracked files that were never persisted, including
thumbnail-only media that do not consume the original-file quota.
Usage query errors propagate rather than being treated as zero usage.

Scope: request-local pending files and ingesters using Omeka's TempFile pipeline.
Parallel PHP requests, mutable ingester updates and reassigning existing media
to another owner/site still need separate accounting. Quotas count originals,
matching the module's existing usage queries; temporary files and thumbnails
are not included.

For manual testing against an already installed disposable instance:

Inside the isolated container, with this repository mounted at `/module`:

```sh
cd /var/www/html
php -r 'file_put_contents("/tmp/full.txt", str_repeat("x\n", 524288)); file_put_contents("/tmp/new.txt", str_repeat("x\n", 512));'
DISKQUOTA_TEST_ROOT=/var/www/html php -S 127.0.0.1:8765 /module/test/integration/contradictory-item.php
```

In another shell in that container:

```sh
curl --fail-with-body -F 'file[]=@/tmp/full.txt' -F 'file[]=@/tmp/new.txt' -F 'file[]=@/tmp/new.txt' http://127.0.0.1:8765/
```

Run once per clean SQLite/MariaDB database. Expect four `PASS` lines and
`AUDIT_RESULT=PASS`. The original PR commit `72de488` fails the first case. The
last case guards against querying stale site assignments when the explicit
`o:item` matches the parent currently being hydrated.
