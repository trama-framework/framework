# Recorded answers of GitHub

The tests of the panel over GitHub never ask GitHub. They run over the files
in `recordings/`, each one answer of the API, written by hand in the shape its
documentation gives, with invented data: the account, the organisation, the
repositories and the people are of Acme, and none exists.

Each file returns an array:

| Key | Is |
|---|---|
| `documented_at` | The page of the documentation of GitHub the shape came from |
| `request` | The method, the address and the query the answer is for |
| `status`, `headers`, `body` | The answer |

Of a record, the fields this application reads are all there, with the ones
that say what the record is. The many address fields of the documented shape
(`*_url`) are left out: nothing reads them.

`bin/github-shapes.php` asks the real API and compares the shape of what it
answers with these files. It runs on a schedule, never in the tests.
